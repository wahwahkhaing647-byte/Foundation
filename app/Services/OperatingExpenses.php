<?php

namespace App\Services;

use App\Contracts\OperatingExpenseInterface;
use App\Contracts\OperatingExpensePaymentInterface;
use App\Models\MasterDataItem;
use App\Models\Media;
use App\Models\OperatingExpense;
use App\Models\OperatingExpensePayment;
use App\Models\OperatingExpenseReview;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class OperatingExpenses
{
    public function __construct(
        private readonly OperatingExpenseInterface $expenses,
        private readonly OperatingExpensePaymentInterface $payments,
        private readonly GeneralSupportFundTotals $fundTotals,
        private readonly ActivityLogService $activityLogs,
        private readonly NotificationRecipientService $notificationRecipients
    ) {}

    public function notificationActionDestination(
        User $recipient,
        OperatingExpense $expense,
        mixed $activeRoleId,
        string $action
    ): ?string {
        if (! in_array($action, ['view', 'review'], true) || ! is_numeric($activeRoleId)) {
            return null;
        }

        $activeRole = $recipient->roles()
            ->where('guard_name', 'web')
            ->whereKey((int) $activeRoleId)
            ->with('permissions')
            ->first();

        if (! $activeRole) {
            return null;
        }

        $permissions = $activeRole->permissions
            ->where('guard_name', 'web')
            ->pluck('name');
        $required = $action === 'review'
            ? ['view operating expenses', 'review operating expenses']
            : ['view operating expenses'];

        if ($permissions->intersect($required)->count() !== count($required)) {
            return null;
        }

        $viewer = Gate::forUser($recipient);
        $actionAllowed = $viewer->allows($action, $expense);
        $reviewTargetIsViewable = $action === 'review' && $viewer->allows('view', $expense);

        if (! $actionAllowed && ! $reviewTargetIsViewable) {
            return null;
        }

        return route('role.operating-expenses.show', [
            'roleSlug' => AdminDashboardAccess::slugFor($activeRole),
            'operatingExpense' => $expense->getKey(),
        ]);
    }

    public function indexData(array $filters): array
    {
        Gate::authorize('view operating expenses');

        return [
            'expenses' => $this->expenses->search($filters),
            'categories' => $this->expenses->categoryOptions(),
            'summary' => $this->expenses->summary(),
            'statuses' => ['draft', 'pending', 'approved', 'rejected', 'paid', 'cancelled'],
            'filters' => [
                'search' => is_string($filters['search'] ?? null) ? trim($filters['search']) : '',
                'category_id' => filled($filters['category_id'] ?? null) ? (int) $filters['category_id'] : null,
                'status' => is_string($filters['status'] ?? null) ? $filters['status'] : '',
            ],
        ];
    }

    public function findForView(int $id): OperatingExpense
    {
        Gate::authorize('view operating expenses');

        return $this->expenses->findForReview($id);
    }

    public function createData(): array
    {
        return [
            'categories' => $this->expenses->categoryOptions(),
            'fundSummary' => $this->fundTotals->currentBalances(),
        ];
    }

    public function editData(int $id): array
    {
        return [
            'expense' => $this->findForView($id),
            'categories' => $this->expenses->categoryOptions(),
            'fundSummary' => $this->fundTotals->currentBalances(),
        ];
    }

    public function findSupportingDocumentForDownload(
        OperatingExpense $expense,
        Media $document
    ): Media {
        Gate::authorize('view', $expense);

        return $expense->media()->whereKey($document->getKey())->firstOrFail();
    }

    public function detailData(int $id): array
    {
        $expense = $this->findForView($id);
        $fundSummary = $this->fundTotals->currentBalances();
        $amountCents = $this->toCents($expense->amount);
        $availableCents = $fundSummary['available_to_approve_cents'];

        return [
            'expense' => $expense,
            'fundSummary' => $fundSummary,
            'expenseFinancials' => [
                'amount' => $this->fromCents($amountCents),
                'remaining' => $this->fromCents($availableCents - $amountCents),
                'sufficient' => $amountCents <= $availableCents,
                'payment_sufficient' => $availableCents >= 0,
            ],
        ];
    }

    public function create(User $creator, array $data): OperatingExpense
    {
        Gate::forUser($creator)->authorize('create operating expenses');

        return $this->withMediaRollback(function (array &$storedPaths) use ($creator, $data): OperatingExpense {
            return DB::transaction(function () use ($creator, $data, &$storedPaths): OperatingExpense {
                $this->ensureExpenseCategory((int) $data['category_id']);
                $expense = $this->expenses->create([
                    'category_id' => (int) $data['category_id'],
                    'status_id' => $this->expenses->statusId('draft'),
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'amount' => $this->wholeMmkAmount($data['amount']),
                    'expense_date' => $data['expense_date'],
                    'payee_name' => trim($data['payee_name']),
                    'payee_reference' => filled($data['payee_reference'] ?? null)
                        ? trim($data['payee_reference'])
                        : null,
                    'created_by' => $creator->getKey(),
                ]);

                $this->storeSupportingDocuments($expense, $data['supporting_documents'] ?? [], $storedPaths);

                $this->activityLogs->record(
                    'Created',
                    'Operating Expense',
                    'Operating expense draft created.',
                    $expense,
                    [
                        'expense_code' => $expense->expense_code,
                        'amount' => $expense->amount,
                        'category_id' => $expense->category_id,
                        'new_status' => 'draft',
                    ],
                    $creator
                );

                return $expense->load(['category', 'status', 'creator', 'media']);
            });
        });
    }

    public function update(int $id, User $actor, array $data): OperatingExpense
    {
        $removedPaths = [];
        $expense = $this->withMediaRollback(function (array &$storedPaths) use (
            $id,
            $actor,
            $data,
            &$removedPaths
        ): OperatingExpense {
            return DB::transaction(function () use (
                $id,
                $actor,
                $data,
                &$storedPaths,
                &$removedPaths
            ): OperatingExpense {
                $expense = $this->expenses->findForUpdate($id);
                Gate::forUser($actor)->authorize('edit operating expenses');
                Gate::forUser($actor)->authorize('update', $expense);
                $this->ensureExpenseCategory((int) $data['category_id']);

                $previousStatus = $expense->status?->key;
                $expense = $this->expenses->update($id, [
                    'category_id' => (int) $data['category_id'],
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'amount' => $this->wholeMmkAmount($data['amount']),
                    'expense_date' => $data['expense_date'],
                    'payee_name' => trim($data['payee_name']),
                    'payee_reference' => filled($data['payee_reference'] ?? null)
                        ? trim($data['payee_reference'])
                        : null,
                ]);

                $removedPaths = $this->expenses->removeSupportingDocuments(
                    $expense,
                    $data['remove_supporting_documents'] ?? []
                );
                $this->storeSupportingDocuments($expense, $data['supporting_documents'] ?? [], $storedPaths);

                $this->activityLogs->record(
                    'Updated',
                    'Operating Expense',
                    'Operating expense updated.',
                    $expense,
                    [
                        'expense_code' => $expense->expense_code,
                        'amount' => $expense->amount,
                        'category_id' => $expense->category_id,
                        'previous_status' => $previousStatus,
                        'new_status' => $previousStatus,
                    ],
                    $actor
                );

                return $this->expenses->findForReview($id);
            });
        });

        $this->deleteUnreferencedMediaFiles($removedPaths);

        return $expense;
    }

    public function submit(int $id, User $actor): OperatingExpense
    {
        Gate::forUser($actor)->authorize('create operating expenses');

        return DB::transaction(function () use ($id, $actor): OperatingExpense {
            $this->expenses->lockFundWorkflow();
            $expense = $this->expenses->findForUpdate($id);
            Gate::forUser($actor)->authorize('submit', $expense);

            if ($expense->status?->key !== 'draft') {
                throw ValidationException::withMessages([
                    'expense' => 'Only draft expenses can be submitted.',
                ]);
            }

            $this->ensureAffordable(
                $this->toCents($expense->amount),
                $this->fundTotals->currentBalances()['available_to_approve_cents']
            );

            $expense = $this->expenses->update($id, [
                'status_id' => $this->expenses->statusId('pending'),
                'submitted_by' => $actor->getKey(),
                'submitted_at' => now(),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_note' => null,
            ]);

            $this->activityLogs->record(
                'Submitted',
                'Operating Expense',
                'Operating expense submitted for approval.',
                $expense,
                [
                    'expense_code' => $expense->expense_code,
                    'amount' => $expense->amount,
                    'category_id' => $expense->category_id,
                    'previous_status' => 'draft',
                    'new_status' => 'pending',
                ],
                $actor
            );

            $this->notifyReviewers($expense, $actor);

            return $this->expenses->findForReview($id);
        });
    }

    public function review(
        int $id,
        User $reviewer,
        string $decision,
        ?string $note = null
    ): OperatingExpense {
        Gate::forUser($reviewer)->authorize('review operating expenses');

        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages(['decision' => 'The review decision is invalid.']);
        }

        if ($decision === 'rejected' && blank($note)) {
            throw ValidationException::withMessages([
                'review_note' => 'A rejection reason is required.',
            ]);
        }

        return DB::transaction(function () use ($id, $reviewer, $decision, $note): OperatingExpense {
            $this->expenses->lockFundWorkflow();
            $expense = $this->expenses->findForUpdate($id);
            Gate::forUser($reviewer)->authorize('review', $expense);

            if ($expense->status?->key !== 'pending') {
                throw ValidationException::withMessages([
                    'expense' => 'Only pending expenses can be reviewed.',
                ]);
            }

            if ((int) $expense->created_by === (int) $reviewer->getKey()) {
                throw ValidationException::withMessages([
                    'expense' => 'The expense creator cannot approve or reject their own expense.',
                ]);
            }

            if ($decision === 'approved') {
                $this->ensureAffordable(
                    $this->toCents($expense->amount),
                    $this->fundTotals->currentBalances()['available_to_approve_cents']
                );
            }

            $reviewedAt = now();
            $expense = $this->expenses->update($id, [
                'status_id' => $this->expenses->statusId($decision),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => $reviewedAt,
                'review_note' => filled($note) ? trim($note) : null,
            ]);

            $expense->reviews()->create([
                'reviewed_by' => $reviewer->getKey(),
                'decision' => $decision,
                'review_note' => filled($note) ? trim($note) : null,
                'reviewed_at' => $reviewedAt,
            ]);

            $action = $decision === 'approved' ? 'Approved' : 'Rejected';
            $this->activityLogs->record(
                $action,
                'Operating Expense',
                "Operating expense {$decision}.",
                $expense,
                [
                    'expense_code' => $expense->expense_code,
                    'amount' => $expense->amount,
                    'category_id' => $expense->category_id,
                    'previous_status' => 'pending',
                    'new_status' => $decision,
                    'review_note' => filled($note) ? trim($note) : null,
                ],
                $reviewer
            );

            $this->notificationRecipients->notifyAfterCommit(
                $expense->creator,
                new AdminResponseNotification(
                    "Operating expense {$decision}",
                    "Expense {$expense->expense_code} was {$decision}.",
                    $this->safeExpenseActionUrl(
                        $expense->creator,
                        $expense
                    ),
                    "operating_expense.{$decision}",
                    $expense->getKey()
                )
            );

            return $this->expenses->findForReview($id);
        });
    }

    public function cancel(int $id, User $actor, ?string $note = null): OperatingExpense
    {
        return DB::transaction(function () use ($id, $actor, $note): OperatingExpense {
            $this->expenses->lockFundWorkflow();
            $expense = $this->expenses->findForUpdate($id);
            Gate::forUser($actor)->authorize('cancel', $expense);

            if (! in_array($expense->status?->key, ['draft', 'pending', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'expense' => 'Only draft, pending, or approved expenses can be cancelled.',
                ]);
            }

            $previousStatus = $expense->status?->key;
            $expense = $this->expenses->update($id, [
                'status_id' => $this->expenses->statusId('cancelled'),
                'reviewed_by' => $expense->reviewed_by,
                'reviewed_at' => $expense->reviewed_at,
                'review_note' => $expense->review_note,
            ]);

            if ($previousStatus === 'approved') {
                $cancelledAt = now();
                $expense->reviews()->create([
                    'reviewed_by' => $actor->getKey(),
                    'decision' => OperatingExpenseReview::DECISION_CANCELLED,
                    'review_note' => filled($note) ? trim($note) : null,
                    'reviewed_at' => $cancelledAt,
                ]);
            }

            $this->activityLogs->record(
                'Cancelled',
                'Operating Expense',
                'Operating expense cancelled.',
                $expense,
                [
                    'expense_code' => $expense->expense_code,
                    'amount' => $expense->amount,
                    'category_id' => $expense->category_id,
                    'previous_status' => $previousStatus,
                    'new_status' => 'cancelled',
                    'review_note' => filled($note) ? trim($note) : null,
                ],
                $actor
            );

            return $this->expenses->findForReview($id);
        });
    }

    public function recordPayment(int $id, User $recorder, array $data): OperatingExpense
    {
        Gate::forUser($recorder)->authorize('record operating expense payments');
        $proof = $data['payment_proof'] ?? null;

        if (! $this->isValidPaymentProof($proof)) {
            throw ValidationException::withMessages([
                'payment_proof' => 'A valid payment proof is required.',
            ]);
        }

        return $this->withMediaRollback(function (array &$storedPaths) use ($id, $recorder, $data): OperatingExpense {
            return DB::transaction(function () use ($id, $recorder, $data, &$storedPaths): OperatingExpense {
                $this->expenses->lockFundWorkflow();
                $expense = $this->expenses->findForUpdate($id);
                Gate::forUser($recorder)->authorize('recordPayment', $expense);
                $expense->loadMissing('status');

                if ($expense->status?->key !== 'approved') {
                    throw ValidationException::withMessages([
                        'expense' => 'Only approved expenses can be paid.',
                    ]);
                }

                if ($this->payments->hasPayment($id)) {
                    throw ValidationException::withMessages([
                        'payment' => 'This expense already has a recorded payment.',
                    ]);
                }

                $availableCents = $this->fundTotals->currentBalances()['available_to_approve_cents'];
                if ($availableCents < 0) {
                    $shortfall = $this->formatCents(abs($availableCents));

                    throw ValidationException::withMessages([
                        'expense' => "Insufficient General Support Funds. Approved unpaid expenses exceed available funds by MMK {$shortfall}. Please wait for additional donations before recording a payment.",
                    ]);
                }

                $paidCents = $this->toCents($data['amount']);
                $approvedCents = $this->toCents($expense->amount);
                if ($paidCents !== $approvedCents) {
                    throw ValidationException::withMessages([
                        'amount' => 'The actual paid amount must equal the approved expense amount.',
                    ]);
                }

                $payment = $this->payments->createForExpense($id, [
                    'amount' => $this->wholeMmkAmount($data['amount']),
                    'payment_method' => $data['payment_method'],
                    'transaction_reference' => filled($data['transaction_reference'] ?? null)
                        ? trim($data['transaction_reference'])
                        : null,
                    'payment_provider' => filled($data['payment_provider'] ?? null)
                        ? trim($data['payment_provider'])
                        : null,
                    'payment_date' => $data['payment_date'],
                    'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
                    'recorded_by' => $recorder->getKey(),
                ]);

                if (($data['payment_proof'] ?? null) instanceof UploadedFile) {
                    $this->storePaymentProof($payment, $data['payment_proof'], $storedPaths);
                }

                $expense = $this->expenses->update($id, [
                    'status_id' => $this->expenses->statusId('paid'),
                ]);

                $this->activityLogs->record(
                    'Paid',
                    'Operating Expense',
                    'Operating expense payment recorded.',
                    $expense,
                    [
                        'expense_code' => $expense->expense_code,
                        'amount' => $payment->amount,
                        'category_id' => $expense->category_id,
                        'previous_status' => 'approved',
                        'new_status' => 'paid',
                        'payment_method' => $payment->payment_method,
                        'transaction_reference' => $payment->transaction_reference,
                        'paid_at' => $payment->payment_date?->toDateString(),
                    ],
                    $recorder
                );

                $this->notificationRecipients->notifyAfterCommit(
                    $expense->creator,
                    new AdminResponseNotification(
                        'Operating expense paid',
                        "Expense {$expense->expense_code} payment has been recorded.",
                        $this->safeExpenseActionUrl(
                            $expense->creator,
                            $expense
                        ),
                        'operating_expense.paid',
                        $expense->getKey()
                    )
                );

                return $this->expenses->findForReview($id);
            });
        });
    }

    public function toCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    private function ensureAffordable(int $amountCents, int $availableCents): void
    {
        if ($amountCents > $availableCents) {
            $this->throwInsufficientFunds($amountCents - $availableCents);
        }
    }

    private function throwInsufficientFunds(int $shortfallCents): never
    {
        $formatted = $this->formatCents($shortfallCents);

        throw ValidationException::withMessages([
            'expense' => "Insufficient General Support Funds. Your expense exceeds the available balance by MMK {$formatted}. Please wait for additional donations or reduce the expense amount.",
        ]);
    }

    private function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    private function formatCents(int $cents): string
    {
        $whole = number_format(intdiv($cents, 100));
        $fraction = $cents % 100;

        return $fraction === 0 ? $whole : $whole.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }

    private function ensureExpenseCategory(int $categoryId): void
    {
        $valid = MasterDataItem::query()
            ->whereKey($categoryId)
            ->where('is_active', true)
            ->whereHas('category', static fn ($category) => $category
                ->where('key', 'operating-expense-category')
                ->where('is_active', true))
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'category_id' => 'The selected operating expense category is invalid.',
            ]);
        }
    }

    private function wholeMmkAmount(int|float|string $amount): string
    {
        $value = round((float) $amount, 2);
        if (abs($value - round($value)) > 0.00001) {
            throw ValidationException::withMessages([
                'amount' => 'The operating expense amount must be a whole MMK amount.',
            ]);
        }

        $wholeAmount = (int) round($value);
        if ($wholeAmount < 1000 || $wholeAmount % 1000 !== 0) {
            throw ValidationException::withMessages([
                'amount' => 'The operating expense amount must be at least MMK 1,000 and use 1,000 MMK increments.',
            ]);
        }

        return number_format($wholeAmount, 2, '.', '');
    }

    private function notifyReviewers(OperatingExpense $expense, User $actor): void
    {
        $this->notificationRecipients->notifyUsersWithPermission(
            'review operating expenses',
            fn (User $recipient): AdminResponseNotification => new AdminResponseNotification(
                'Operating expense submitted',
                "Expense {$expense->expense_code} is awaiting review.",
                $this->reviewActionUrl($recipient, $expense),
                'operating_expense.pending',
                $expense->getKey()
            ),
            $actor,
            fn (User $recipient): bool => Gate::forUser($recipient)->allows('review', $expense)
                && $this->reviewWorkspaceRole($recipient) !== null
        );
    }

    private function reviewWorkspaceRole(User $recipient): ?Role
    {
        return $recipient->roles()
            ->where('guard_name', 'web')
            ->with('permissions')
            ->get()
            ->first(static function (Role $role): bool {
                $permissions = $role->permissions
                    ->where('guard_name', 'web')
                    ->pluck('name');

                return $permissions->contains('view operating expenses')
                    && $permissions->contains('review operating expenses');
            });
    }

    private function reviewActionUrl(User $recipient, OperatingExpense $expense): ?string
    {
        if (
            ! Gate::forUser($recipient)->allows('review', $expense)
            || $this->reviewWorkspaceRole($recipient) === null
        ) {
            return null;
        }

        return URL::signedRoute('operating-expense-notifications.action', [
            'recipient' => $recipient->getKey(),
            'operatingExpense' => $expense->getKey(),
            'action' => 'review',
        ]);
    }

    private function safeExpenseActionUrl(User $recipient, OperatingExpense $expense): ?string
    {
        try {
            $hasViewRole = $recipient->roles()
                ->where('guard_name', 'web')
                ->whereHas('permissions', static fn ($query) => $query
                    ->where('guard_name', 'web')
                    ->where('name', 'view operating expenses'))
                ->exists();

            if (! $hasViewRole || ! Gate::forUser($recipient)->allows('view', $expense)) {
                return null;
            }

            return URL::signedRoute('operating-expense-notifications.action', [
                'recipient' => $recipient->getKey(),
                'operatingExpense' => $expense->getKey(),
                'action' => 'view',
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    private function isValidPaymentProof(mixed $proof): bool
    {
        if (! $proof instanceof UploadedFile || ! $proof->isValid()) {
            return false;
        }

        if ($proof->getSize() > 5242880) {
            return false;
        }

        $extension = strtolower((string) $proof->getClientOriginalExtension());
        $allowedMimeTypes = [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
        ];

        if (! array_key_exists($extension, $allowedMimeTypes)) {
            return false;
        }

        $actualMimeType = $proof->getMimeType();

        return is_string($actualMimeType)
            && in_array(strtolower($actualMimeType), $allowedMimeTypes[$extension], true);
    }

    private function storeSupportingDocuments(
        OperatingExpense $expense,
        mixed $documents,
        array &$storedPaths
    ): void {
        if (! is_array($documents)) {
            return;
        }

        foreach ($documents as $document) {
            if ($document instanceof UploadedFile) {
                $this->storeExpenseMedia($expense, $document, $storedPaths);
            }
        }
    }

    private function storeExpenseMedia(
        OperatingExpense $expense,
        UploadedFile $file,
        array &$storedPaths
    ): void {
        $path = $file->store('operating-expenses', 'private');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The supporting document could not be stored.');
        }
        $storedPaths[] = $path;

        $expense->media()->create([
            'url' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?? 0,
            'uploaded_at' => now(),
        ]);
    }

    private function storePaymentProof(
        OperatingExpensePayment $payment,
        UploadedFile $file,
        array &$storedPaths
    ): void {
        $path = $file->store('operating-expense-payments', 'private');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The payment proof could not be stored.');
        }
        $storedPaths[] = $path;

        $payment->media()->create([
            'url' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?? 0,
            'uploaded_at' => now(),
        ]);
    }

    private function withMediaRollback(callable $operation): mixed
    {
        $storedPaths = [];

        try {
            return $operation($storedPaths);
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($storedPaths);
            throw $exception;
        }
    }

    private function deleteStoredFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        foreach ($paths as $path) {
            if (! Storage::disk('private')->delete($path)) {
                report(new RuntimeException("Operating expense file could not be removed: {$path}"));
            }
        }
    }

    private function deleteUnreferencedMediaFiles(array $paths): void
    {
        $disk = Storage::disk('private');

        foreach (array_unique($paths) as $path) {
            if (! is_string($path) || $path === '' || Media::query()->where('url', $path)->exists()) {
                continue;
            }

            if ($disk->exists($path) && ! $disk->delete($path)) {
                report(new RuntimeException("Operating expense file could not be removed: {$path}"));
            }
        }
    }
}
