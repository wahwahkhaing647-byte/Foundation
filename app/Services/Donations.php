<?php

namespace App\Services;

use App\Contracts\DonationInterface;
use App\Contracts\DonationPaymentInterface;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReview;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class Donations extends Common
{
    public function __construct(
        private readonly DonationInterface $donations,
        private readonly DonationPaymentInterface $payments,
        private readonly ActivityLogService $activityLogs,
        private readonly DonationCertificateService $certificates,
        private readonly ProjectFundTotals $fundTotals,
        private readonly NotificationRecipientService $notificationRecipients,
        private readonly GeneralSupportSettings $generalSupportSettings,
        private readonly DonationAllocationCalculator $allocationCalculator
    ) {
        parent::__construct($donations);
    }

    public function search(array $filters): LengthAwarePaginator
    {
        return $this->donations->search($filters);
    }

    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        return $this->donations->search(request()->query());
    }

    public function getIndexData(): array
    {
        $filters = request()->query();
        $summary = $this->donations->indexSummary();
        $summary['funds_received'] = (float) $this->fundTotals->globalSummary()['income'];

        return [
            'summary' => $summary,
            'paymentMethods' => DonationPayment::METHODS,
            'filters' => [
                'search' => is_string($filters['search'] ?? null) ? $filters['search'] : '',
                'method' => is_string($filters['method'] ?? null)
                    && array_key_exists($filters['method'], DonationPayment::METHODS)
                        ? $filters['method']
                        : '',
                'status' => in_array($filters['status'] ?? null, ['received', 'pending'], true)
                    ? $filters['status']
                    : '',
                'legacy_missing_payment' => ($filters['legacy_missing_payment'] ?? null) === '1' ? '1' : '',
            ],
        ];
    }

    public function paymentVerificationData(array $filters): array
    {
        Gate::authorize('verify payments');
        Gate::authorize('view payments');

        $status = in_array($filters['status'] ?? null, ['pending', 'verified', 'rejected', 'all'], true)
            ? $filters['status']
            : 'pending';
        $method = is_string($filters['method'] ?? null)
            && array_key_exists($filters['method'], DonationPayment::METHODS)
                ? $filters['method']
                : '';
        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';

        return [
            'payments' => $this->payments->searchForVerification([
                'status' => $status,
                'method' => $method,
                'search' => $search,
            ]),
            'summary' => $this->payments->verificationSummary(),
            'filters' => [
                'status' => $status,
                'method' => $method,
                'search' => $search,
            ],
        ];
    }

    public function findPaymentForReview(int $paymentId): DonationPayment
    {
        Gate::authorize('verify payments');
        Gate::authorize('view payments');

        return $this->payments->findForReview($paymentId);
    }

    public function verifiedPaymentAmountForDonation(int $donationId): float
    {
        return (float) $this->payments->verifiedPaymentsBetween(null, null)
            ->where('donation_id', $donationId)
            ->sum('amount');
    }

    public function exportCsv(array $filters): StreamedResponse
    {
        $query = $this->donations->exportQuery($filters);
        $safeCsvText = static fn (?string $value): string => $value !== null
            && preg_match('/^[=+\-@]/', $value) === 1
                ? "'".$value
                : ($value ?? '');

        return response()->streamDownload(static function () use ($query, $safeCsvText): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Donation Code',
                'Donor',
                'Email',
                'Project',
                'Amount',
                'Payment Method',
                'Payment Status',
                'Donation Status',
                'Date',
                'Transaction Reference',
            ]);

            $query->chunkById(500, static function ($donations) use ($output, $safeCsvText): void {
                foreach ($donations as $donation) {
                    $donationStatus = $donation->status?->key === 'received'
                        ? ($donation->status?->label ?? $donation->status?->value ?? 'Received')
                        : 'Pending';

                    fputcsv($output, [
                        $safeCsvText($donation->donation_code),
                        $safeCsvText($donation->user?->name),
                        $safeCsvText($donation->user?->email),
                        $safeCsvText($donation->project?->name),
                        $donation->amount,
                        $safeCsvText($donation->latestPayment?->method_label),
                        $safeCsvText($donation->latestPayment?->status_label),
                        $safeCsvText($donationStatus),
                        $donation->donated_at?->format('Y-m-d H:i:s') ?? '',
                        $safeCsvText($donation->latestPayment?->transaction_reference),
                    ]);
                }
            });

            fclose($output);
        }, 'donations-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function forUser(User $user): LengthAwarePaginator
    {
        abort_if(AdminDashboardAccess::isStaffRole($user), 403);

        return $this->donations->forUser((int) $user->id);
    }

    public function findForReview(int $id): Donation
    {
        return $this->donations->findForReview($id);
    }

    public function findById(int $id): Donation
    {
        return $this->donations->findForReview($id);
    }

    public function store(User $user, Project $project, array $data): Donation
    {
        abort_if(AdminDashboardAccess::isStaffRole($user), 403);

        return $this->withScreenshotRollback(function (array &$storedPaths) use ($user, $project, $data): Donation {
            return DB::transaction(function () use ($user, $project, $data, &$storedPaths): Donation {
                $project = Project::query()
                    ->lockForUpdate()
                    ->findOrFail($project->getKey());

                abort_unless($project->isDonationOpen(), 403, 'Donations are closed for this project.');

                if ($this->fundTotals->targetReached($project)) {
                    throw ValidationException::withMessages([
                        'project' => 'This project has reached its fundraising target. New donations are closed.',
                    ]);
                }

                $donation = $this->donations->create([
                    'user_id' => $user->id,
                    'project_id' => $project->id,
                    'amount' => $data['amount'],
                    'status_id' => $this->donations->statusId('pending'),
                    'donated_at' => now(),
                ]);

                $payment = $this->payments->create([
                    'donation_id' => $donation->id,
                    ...$this->paymentAttributes($data),
                ]);

                if (($data['payment_screenshot'] ?? null) instanceof UploadedFile) {
                    $this->storePaymentScreenshot($payment, $data['payment_screenshot'], $storedPaths);
                }

                $donation = $donation->refresh()->load(['user', 'project', 'status', 'payments.status', 'payments.media']);
                $payment = $donation->payments->firstOrFail();
                $this->activityLogs->record(
                    'Created',
                    'Donation',
                    'Donation created.',
                    $donation,
                    ['amount' => $donation->amount, 'project_id' => $project->getKey()]
                );
                $this->activityLogs->record(
                    'Submitted',
                    'Donation Payment',
                    'Donation payment submitted.',
                    $payment,
                    [
                        'amount' => $payment->amount,
                        'new_status' => $data['payment_method'] === DonationPayment::METHOD_CASH
                            ? 'awaiting_collection'
                            : 'submitted',
                        'project_id' => $project->getKey(),
                    ]
                );

                $this->notifyPaymentReviewers($payment, $user);

                return $donation;
            });
        });
    }

    public function resubmit(Donation $donation, array $data): Donation
    {
        $actor = auth()->user();
        abort_if($actor instanceof User && AdminDashboardAccess::isStaffRole($actor), 403);

        return $this->withScreenshotRollback(function (array &$storedPaths) use ($donation, $data, $actor): Donation {
            return DB::transaction(function () use ($donation, $data, $actor, &$storedPaths): Donation {
                $donation = $this->donations->findForUpdate($donation->id);
                $this->ensureRejected($donation);

                $payment = $this->payments->create([
                    'donation_id' => $donation->id,
                    ...$this->paymentAttributes($data),
                ]);

                $this->donations->update($donation->id, [
                    'amount' => $data['amount'],
                    'status_id' => $this->donations->statusId('pending'),
                    'confirmed_at' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_note' => null,
                ]);

                if (($data['payment_screenshot'] ?? null) instanceof UploadedFile) {
                    $this->storePaymentScreenshot($payment, $data['payment_screenshot'], $storedPaths);
                }

                $updatedDonation = $this->donations->findForReview($donation->id);
                $this->activityLogs->record(
                    'Updated',
                    'Donation',
                    'Donation updated and resubmitted.',
                    $updatedDonation,
                    [
                        'amount' => $updatedDonation->amount,
                        'previous_status' => $donation->status?->key ?? 'pending',
                        'new_status' => 'pending',
                        'project_id' => $updatedDonation->project_id,
                    ]
                );
                $this->activityLogs->record(
                    'Submitted',
                    'Donation Payment',
                    'Donation payment submitted.',
                    $payment,
                    [
                        'amount' => $payment->amount,
                        'new_status' => $data['payment_method'] === DonationPayment::METHOD_CASH
                            ? 'awaiting_collection'
                            : 'submitted',
                        'project_id' => $updatedDonation->project_id,
                    ]
                );

                $this->notifyPaymentReviewers(
                    $payment,
                    $actor instanceof User ? $actor : null,
                    resubmitted: true
                );

                return $updatedDonation;
            });
        });
    }

    public function verifyPayment(
        int $paymentId,
        User $reviewer,
        ?string $note = null,
        ?Role $verifierRole = null
    ): DonationPayment {
        Gate::forUser($reviewer)->authorize('verify payments');

        $certificatePath = null;

        try {
            return DB::transaction(function () use ($paymentId, $reviewer, $note, $verifierRole, &$certificatePath): DonationPayment {
                $payment = $this->payments->findForUpdate($paymentId);
                $donation = $this->donations->findForUpdate((int) $payment->donation_id);
                Project::query()
                    ->lockForUpdate()
                    ->findOrFail($donation->project_id);
                $this->ensurePendingPayment($payment, $donation);

                if ($payment->amount !== $donation->amount) {
                    throw ValidationException::withMessages([
                        'payment' => 'Only a full payment matching the donation amount can be verified.',
                    ]);
                }

                if ($this->payments->hasVerifiedPaymentForDonation((int) $donation->getKey())) {
                    throw ValidationException::withMessages([
                        'payment' => 'This donation already has a verified payment.',
                    ]);
                }

                if (
                    $payment->general_support_percentage !== null
                    || $payment->general_support_amount !== null
                    || $payment->project_fund_amount !== null
                ) {
                    throw ValidationException::withMessages([
                        'payment' => 'This payment already has an allocation snapshot and cannot be verified again.',
                    ]);
                }

                $allocationPercentage = $payment->selected_general_support_percentage
                    ?? $this->generalSupportSettings->allocationPercentage();
                $allocation = $this->allocationCalculator->calculate(
                    (string) $payment->amount,
                    $allocationPercentage
                );
                $this->payments->recordAllocationSnapshot(
                    $paymentId,
                    $allocationPercentage,
                    $allocation['general_support_amount'],
                    $allocation['project_fund_amount']
                );

                $reviewedAt = now();
                $this->payments->update($paymentId, [
                    'status_id' => $this->payments->statusId('received'),
                    'verified_by' => $reviewer->getKey(),
                    'verified_at' => $reviewedAt,
                ]);
                $this->donations->update((int) $donation->getKey(), [
                    'status_id' => $this->donations->statusId('received'),
                    'confirmed_at' => $reviewedAt,
                    'reviewed_by' => $reviewer->getKey(),
                    'reviewed_at' => $reviewedAt,
                    'review_note' => $note,
                ]);
                $donation->reviews()->create([
                    'donation_payment_id' => $paymentId,
                    'reviewed_by' => $reviewer->getKey(),
                    'decision' => DonationReview::DECISION_APPROVED,
                    'review_note' => $note,
                    'reviewed_at' => $reviewedAt,
                ]);

                $verifiedPayment = $this->payments->findForUpdate($paymentId);
                $this->activityLogs->record(
                    'Verified',
                    'Donation Payment',
                    'Donation payment verified.',
                    $verifiedPayment,
                    [
                        'amount' => $verifiedPayment->amount,
                        'previous_status' => $payment->status?->key,
                        'new_status' => 'received',
                        'project_id' => $donation->project_id,
                    ]
                );

                $donation->loadMissing(['project', 'user']);
                $projectName = $donation->project?->name ?? 'your project';
                $message = "Your donation payment for {$projectName} was verified and accepted. Your certificate is now available in My donations.";

                $this->notifyDonor(
                    $donation,
                    'Donation payment verified',
                    $message,
                    'donation_payment.verified'
                );

                $approvedDonation = $donation->refresh();
                $certificate = $this->certificates->issueForVerifiedDonation(
                    $approvedDonation,
                    $verifiedPayment,
                    $verifierRole
                );
                $certificatePath = $certificate->file_path;

                return $verifiedPayment;
            });
        } catch (Throwable $exception) {
            if ($certificatePath !== null) {
                try {
                    if (! Storage::disk('private')->delete($certificatePath)) {
                        report(new RuntimeException('A donation certificate PDF could not be removed after a failed approval transaction.'));
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }

    public function rejectPayment(int $paymentId, User $reviewer, string $note): DonationPayment
    {
        Gate::forUser($reviewer)->authorize('verify payments');

        return DB::transaction(function () use ($paymentId, $reviewer, $note): DonationPayment {
            $payment = $this->payments->findForUpdate($paymentId);
            $donation = $this->donations->findForUpdate((int) $payment->donation_id);
            $this->ensurePendingPayment($payment, $donation);
            $reviewedAt = now();
            $this->payments->update($paymentId, [
                'status_id' => $this->payments->statusId('rejected'),
                'verified_by' => null,
                'verified_at' => null,
            ]);
            $this->donations->update((int) $donation->getKey(), [
                'status_id' => $this->donations->statusId('pending'),
                'confirmed_at' => null,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => $reviewedAt,
                'review_note' => $note,
            ]);
            $donation->reviews()->create([
                'donation_payment_id' => $paymentId,
                'reviewed_by' => $reviewer->getKey(),
                'decision' => DonationReview::DECISION_REJECTED,
                'review_note' => $note,
                'reviewed_at' => $reviewedAt,
            ]);

            $rejectedPayment = $this->payments->findForUpdate($paymentId);
            $this->activityLogs->record(
                'Rejected',
                'Donation Payment',
                'Donation payment rejected.',
                $rejectedPayment,
                [
                    'amount' => $rejectedPayment->amount,
                    'previous_status' => $payment->status?->key,
                    'new_status' => 'rejected',
                    'project_id' => $donation->project_id,
                ]
            );

            $donation->loadMissing('project');
            $projectName = $donation->project?->name ?? 'your project';
            $this->notifyDonor(
                $donation,
                'Donation payment rejected',
                "Your donation payment for {$projectName} was rejected. View My Donations for details.",
                'donation_payment.rejected'
            );

            return $rejectedPayment;
        });
    }

    private function notifyDonor(
        Donation $donation,
        string $title,
        string $message,
        string $event
    ): void {
        $donation->loadMissing('user');
        $this->notificationRecipients->notifyAfterCommit(
            $donation->user,
            new AdminResponseNotification(
                $title,
                $message,
                route('donations.mine'),
                $event
            )
        );
    }

    private function notifyPaymentReviewers(
        DonationPayment $payment,
        ?User $actor,
        bool $resubmitted = false
    ): void {
        $this->notificationRecipients->notifyUsersWithPermission(
            'verify payments',
            fn (User $recipient): AdminResponseNotification => new AdminResponseNotification(
                $resubmitted ? 'Donation payment resubmitted' : 'Donation payment submitted',
                'A donation payment is awaiting verification.',
                $this->notificationRecipients->workspaceRoute(
                    $recipient,
                    'verify payments',
                    'role.donations.payments.verification'
                ),
                'donation_payment.submitted',
                (int) $payment->getKey()
            ),
            $actor,
            static fn (User $recipient): bool => $recipient->can('view payments')
        );
    }

    private function ensurePendingPayment(DonationPayment $payment, Donation $donation): void
    {
        if (
            ! in_array($payment->status?->key, ['submitted', 'awaiting_collection'], true)
            || $donation->status?->key !== 'pending'
        ) {
            throw ValidationException::withMessages([
                'payment' => 'Only pending payment attempts can be reviewed.',
            ]);
        }
    }

    private function ensureRejected(Donation $donation): void
    {
        $latestPayment = $donation->latestPayment()->with('status')->first();

        if (
            ! in_array($donation->status?->key, ['pending', 'rejected'], true)
            || $latestPayment?->status?->key !== 'rejected'
        ) {
            throw ValidationException::withMessages([
                'donation' => 'Only a donation with a rejected latest payment attempt can be resubmitted.',
            ]);
        }
    }

    private function storePaymentScreenshot(DonationPayment $payment, UploadedFile $file, array &$storedPaths): void
    {
        $path = $file->store('donation-payments', 'private');

        if (! $path) {
            throw new RuntimeException('The donation payment screenshot could not be stored.');
        }

        $storedPaths[] = $path;
        $this->payments->addMedia($payment->id, [
            'url' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?? 0,
            'uploaded_at' => now(),
        ]);
    }

    private function paymentAttributes(array $data): array
    {
        return [
            'amount' => $data['amount'],
            'selected_general_support_percentage' => $data['general_support_percentage'],
            'method' => $data['payment_method'],
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'status_id' => $this->payments->statusId(
                $data['payment_method'] === DonationPayment::METHOD_CASH
                    ? 'awaiting_collection'
                    : 'submitted'
            ),
        ];
    }

    private function withScreenshotRollback(callable $operation): mixed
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

        try {
            if (! Storage::disk('private')->delete($paths)) {
                report(new RuntimeException('A donation payment screenshot could not be removed after a failed save.'));
            }
        } catch (Throwable $cleanupException) {
            report($cleanupException);
        }
    }
}
