<?php
namespace App\Services;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\AssistanceDisbursement;
use App\Models\FinancialAssistanceApplication;
use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Notifications\AdminResponseNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FinancialAssistanceApplicationService extends Common
{
    protected FinancialAssistanceApplicationInterface $applicationRepository;

    public function __construct(
        FinancialAssistanceApplicationInterface $repository,
        private readonly Projects $projects,
        private readonly CurrencyService $currency,
        private readonly ProjectFundTotals $fundTotals,
        private readonly ActivityLogService $activityLogs,
        private readonly NotificationRecipientService $notificationRecipients
    ) {
        parent::__construct($repository);
        $this->applicationRepository = $repository;
    }

    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        if ($this->isReviewRoute()) {
            Gate::authorize('viewAll', FinancialAssistanceApplication::class);
        }

        if (
            ! $this->isReviewRoute()
            && request()->user() instanceof User
            && AdminDashboardAccess::isStaffRole(request()->user())
        ) {
            abort(403);
        }

        return request()->routeIs(
            'financial-assistance-applications.review',
            'role.financial-assistance-applications.review'
        )
            ? $this->applicationRepository->getReviewApplications()
            : $this->applicationRepository->getUserApplications(request()->user());
    }

    public function search(array $filters): LengthAwarePaginator
    {
        if ($this->isReviewRoute()) {
            Gate::authorize('viewAll', FinancialAssistanceApplication::class);

            return $this->applicationRepository->getReviewApplications($this->reviewFilters($filters));
        }

        if (request()->user() instanceof User && AdminDashboardAccess::isStaffRole(request()->user())) {
            abort(403);
        }

        return $this->applicationRepository->getUserApplications(request()->user());
    }

    public function getIndexData(): array
    {
        $isReviewRoute = $this->isReviewRoute();

        return [
            'applications' => $isReviewRoute
                ? $this->applicationRepository->getReviewApplications($this->reviewFilters(request()->query()))
                : $this->allByRole(),
            'currency'     => $this->currency,
            ...($isReviewRoute ? [
                'reviewSummary' => $this->applicationRepository->reviewApplicationsSummary(),
                'reviewProjects' => $this->applicationRepository->projectsForReview(),
                'filters' => $this->reviewFilters(request()->query()),
            ] : []),
        ];
    }

    public function exportReviewCsv(array $filters): StreamedResponse
    {
        Gate::authorize('review assistance applications');

        $query = $this->applicationRepository
            ->reviewApplicationsExportQuery($this->reviewFilters($filters));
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
                'Case ID',
                'Applicant',
                'Email',
                'Project',
                'Requested Amount',
                'Approved Amount',
                'Status',
                'Submitted Date',
            ]);

            $query->chunkById(500, static function ($applications) use ($output, $safeCsvText): void {
                foreach ($applications as $application) {
                    fputcsv($output, [
                        $application->getKey(),
                        $safeCsvText($application->user?->name),
                        $safeCsvText($application->user?->email),
                        $safeCsvText($application->project?->name),
                        $application->requested_amount,
                        $application->approved_amount,
                        $safeCsvText($application->status?->label ?? $application->status?->value),
                        $application->created_at?->format('Y-m-d') ?? '',
                    ]);
                }
            });

            fclose($output);
        }, 'financial-assistance-applications-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function disbursementData(array $filters = []): array
    {
        Gate::authorize('manage disbursements');

        $status = in_array($filters['status'] ?? null, ['awaiting', 'paid', 'all'], true)
            ? $filters['status']
            : 'awaiting';
        $search = is_string($filters['search'] ?? null)
            ? mb_substr(trim($filters['search']), 0, 100)
            : '';

        return [
            'applications' => $this->applicationRepository->getDisbursements([
                'status' => $status,
                'search' => $search,
            ]),
            'disbursementSummary' => $this->applicationRepository->disbursementSummary(),
            'filters' => ['status' => $status, 'search' => $search],
        ];
    }

    public function findForDisbursement(int $id): FinancialAssistanceApplication
    {
        Gate::authorize('manage disbursements');

        return $this->applicationRepository->findForDisbursement($id);
    }

    /**
     * @return array{search?: string, status?: string, project_id?: int}
     */
    private function reviewFilters(array $filters): array
    {
        $reviewFilters = [];
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $projectId = filter_var($filters['project_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($search !== '') {
            $reviewFilters['search'] = mb_substr($search, 0, 100);
        }

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $reviewFilters['status'] = $status;
        }

        if ($projectId !== false && $projectId !== null) {
            $reviewFilters['project_id'] = $projectId;
        }

        return $reviewFilters;
    }

    private function isReviewRoute(): bool
    {
        return request()->routeIs(
            'financial-assistance-applications.review',
            'role.financial-assistance-applications.review'
        );
    }

    public function getFormData(?Model $model = null): array
    {
        $project = $model instanceof FinancialAssistanceApplication
            ? $model->project
            : null;

        $routeProject = request()->route('project');

        if ($routeProject) {
            $project = $this->projectForApplication(
                $routeProject instanceof Project
                    ? $routeProject->getKey()
                    : (int) $routeProject
            );
        }

        $profileAddress = $this->applicationRepository->profileAddress(
            request()->user()
        );

        return [
             ...($project ? ['project' => $project] : []),
            'currency'                 => $this->currency,
            'profileAddress'           => $profileAddress,
            'homeAddressText'          => $profileAddress
                ? collect([
                $profileAddress->address_line_2,
                $profileAddress->building_name,
                $profileAddress->unit_number,
                $profileAddress->address_line_1,
                $profileAddress->street?->name,
                $profileAddress->ward?->name,
                $profileAddress->township?->name,
                $profileAddress->district?->name,
                $profileAddress->state?->name,
                $profileAddress->country?->name,
                $profileAddress->landmark,
            ])->filter()->unique()->implode(', ')
                : '',
            'hasAddressForApplication' => (bool) $profileAddress,
        ];
    }

    public function projectForApplication(int $id): Project
    {
        $project = $this->projects->findPubliclyVisible($id);

        abort_unless($project, 404);
        abort_unless($project->isApplicationOpen(), 403,
            'Applications are not open for this project.'
        );

        return $project;
    }

    public function submit(
        User $user,
        int $projectId,
        array $data
    ): FinancialAssistanceApplication {
        abort_if(AdminDashboardAccess::isStaffRole($user), 403);

        $storedPaths = [];
        $succeeded = false;

        try {
            $application = DB::transaction(function () use (
                $user,
                $projectId,
                $data,
                &$storedPaths
            ) {
                $this->applicationRepository->lockUser($user->id);
                $project = $this->applicationRepository->lockProject($projectId);

                if (! $project->isApplicationOpen()) {
                    throw ValidationException::withMessages([
                        'project' => 'Applications are not open for this project.',
                    ]);
                }

                if ($this->applicationRepository->hasUnresolvedApplication($user->id, $projectId)) {
                    throw ValidationException::withMessages([
                        'project' => 'You already have an active application for this project.',
                    ]);
                }

                $application = $this->applicationRepository->create([
                    'project_id' => $projectId,
                    'user_id'    => $user->id,
                    'status_id'  => $this->applicationRepository->statusId('pending'),
                    ...Arr::only($data, [
                        'requested_amount',
                        'contact_phone',
                        'home_address',
                        'family_member_count',
                        'reason',
                    ]),
                ]);

                try {
                    $this->saveMedia(
                        $application,
                        $data['supporting_documents'] ?? []
                    );
                } finally {
                    $storedPaths = $application->media()->pluck('url')->all();
                }

                $submittedApplication = $this->findById($application->id);
                $this->notificationRecipients->notifyUsersWithPermission(
                    'review assistance applications',
                    fn (User $recipient): AdminResponseNotification => new AdminResponseNotification(
                        'New financial assistance application',
                        'A financial assistance application is awaiting review.',
                        $this->notificationRecipients->workspaceRoute(
                            $recipient,
                            'review assistance applications',
                            'role.financial-assistance-applications.review',
                            ['status' => 'pending']
                        ),
                        'assistance_application.submitted',
                        (int) $submittedApplication->getKey()
                    ),
                    $user,
                    static fn (User $recipient): bool => Gate::forUser($recipient)
                        ->allows('viewAny', FinancialAssistanceApplication::class)
                );

                return $submittedApplication;
            });
            $succeeded = true;

            return $application;
        } finally {
            if (! $succeeded) {
                $this->deleteStoredFiles($storedPaths);
            }
        }
    }

    public function updateOwnApplication(
        User $user,
        int $id,
        array $data
    ): FinancialAssistanceApplication {
        abort_if(AdminDashboardAccess::isStaffRole($user), 403);

        $storedPaths = [];
        $succeeded = false;

        try {
            $application = DB::transaction(function () use (
                $user,
                $id,
                $data,
                &$storedPaths
            ) {
                $application = $this->applicationRepository->findForUpdate($id);

                abort_unless($application->isOwnedBy($user), 403);

                $this->ensurePending($application);

                $this->applicationRepository->update($id, Arr::only($data, [
                    'requested_amount',
                    'contact_phone',
                    'home_address',
                    'family_member_count',
                    'reason',
                ]));

                $existingPaths = $application->media()->pluck('url')->all();

                try {
                    $this->saveMedia(
                        $application,
                        $data['supporting_documents'] ?? []
                    );
                } finally {
                    $storedPaths = $application->media()
                        ->whereNotIn('url', $existingPaths)
                        ->pluck('url')
                        ->all();
                }

                return $this->findById($id);
            });
            $succeeded = true;

            return $application;
        } finally {
            if (! $succeeded) {
                $this->deleteStoredFiles($storedPaths);
            }
        }
    }

    public function approve(
        int $id,
        User $reviewer,
        ?string $note = null,
        ?float $approvedAmount = null
    ): FinancialAssistanceApplication {
        Gate::forUser($reviewer)->authorize('review assistance applications');

        if ($approvedAmount === null) {
            throw ValidationException::withMessages([
                'approved_amount' => 'An approved amount is required.',
            ]);
        }

        $application = $this->applicationRepository->findById($id);
        $approvedCents = $this->fundTotals->toCents($approvedAmount);

        return DB::transaction(function () use ($id, $reviewer, $note, $application, $approvedCents) {
            $project = $this->applicationRepository->lockProject((int) $application->project_id);
            $lockedApplication = $this->applicationRepository->findForUpdate($id);
            $lockedApplication->load('status.category');

            if (
                $lockedApplication->status?->key !== 'pending'
                || $lockedApplication->status?->category?->key !== 'financial-assistance-application-status'
            ) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'Only pending applications can be approved.',
                ]);
            }

            if ($approvedCents > $this->fundTotals->toCents($lockedApplication->requested_amount)) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'The approved amount cannot exceed the requested amount.',
                ]);
            }

            if ($approvedCents > $this->fundTotals->availableBalanceCents($project)) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'The approved amount cannot exceed the project funds currently available.',
                ]);
            }

            $this->applicationRepository->update($id, [
                'status_id' => $this->applicationRepository->statusId('approved'),
                'approved_amount' => $this->fundTotals->fromCents($approvedCents),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            $approvedApplication = $this->findById($id);
            $this->activityLogs->record(
                'Approved',
                'Financial Assistance',
                'Financial assistance application approved.',
                $approvedApplication,
                [
                    'amount' => $approvedApplication->approved_amount,
                    'project_id' => $approvedApplication->project_id,
                ]
            );

            $approvedApplication->loadMissing('project');
            $projectName = $approvedApplication->project?->name ?? 'your project';
            $message = "Your financial assistance application for {$projectName} was approved. View your application for details.";

            $this->notifyApplicant(
                $approvedApplication,
                'Financial assistance application approved',
                $message,
                'assistance_application.approved'
            );

            return $approvedApplication;
        });
    }

    public function reject(
        int $id,
        User $reviewer,
        string $note
    ): FinancialAssistanceApplication {
        return $this->review($id, $reviewer, 'rejected', $note);
    }

    public function savePaymentSelection(
        int $id,
        User $user,
        array $data
    ): FinancialAssistanceApplication {
        return DB::transaction(function () use ($id, $user, $data) {
            $application = $this->applicationRepository->findForUpdate($id);

            abort_unless($application->isOwnedBy($user), 403);

            if ($application->status?->key !== 'approved') {
                throw ValidationException::withMessages([
                    'application' => 'Payment details can only be submitted for approved applications.',
                ]);
            }

            $disbursement = $application->disbursement()
                ->lockForUpdate()
                ->first();

            if ($disbursement?->disbursed_at !== null) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Payment details cannot be changed after the administrator has paid.',
                ]);
            }

            $application->update([
                'contact_phone' => $data['contact_phone'] ?? $application->contact_phone,
            ]);

            $application->disbursement()->updateOrCreate([], [
                'payment_method' => $data['payment_method'],
                'payment_provider' => $data['payment_provider'] ?? null,
                'payment_account_holder' => $data['account_holder'] ?? null,
                'payment_account_number' => $data['account_number'] ?? null,
                'collection_date' => $data['collection_date'] ?? null,
                'collection_instructions' => $data['collection_instructions'] ?? null,
            ]);

            return $this->findById($id);
        });
    }

    public function markPaid(FinancialAssistanceApplication $application, User $reviewer): void
    {
        Gate::forUser($reviewer)->authorize('manage disbursements');

        DB::transaction(function () use ($application, $reviewer): void {
            $this->applicationRepository->lockProject((int) $application->project_id);
            $lockedApplication = $this->applicationRepository->findForUpdate(
                (int) $application->getKey()
            );
            $lockedApplication->load('status.category');
            $disbursement = $lockedApplication->disbursement()
                ->lockForUpdate()
                ->first();

            if (
                $lockedApplication->status?->key !== 'approved'
                || $lockedApplication->status?->category?->key !== 'financial-assistance-application-status'
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'Only approved applications can be marked as paid.',
                ]);
            }

            if ($disbursement?->disbursed_at !== null) {
                throw ValidationException::withMessages([
                    'payment' => 'This application has already been marked as paid.',
                ]);
            }

            if ($lockedApplication->approved_amount === null) {
                throw ValidationException::withMessages([
                    'payment' => 'An approved amount must be recorded before payment can be marked as paid.',
                ]);
            }

            if ($disbursement === null || ! $this->hasPaymentDetails($lockedApplication, $disbursement)) {
                throw ValidationException::withMessages([
                    'payment' => 'The applicant must choose and submit a payment method before payment.',
                ]);
            }

            $disbursement->update([
                'disbursed_at' => now(),
                'disbursed_by' => $reviewer->getKey(),
            ]);

            $paidApplication = $this->findById((int) $application->getKey());
            $this->activityLogs->record(
                'Marked as Paid',
                'Assistance Disbursement',
                'Assistance payment marked as paid.',
                $paidApplication,
                [
                    'amount' => $paidApplication->approved_amount,
                    'project_id' => $paidApplication->project_id,
                ]
            );

            $paidApplication->loadMissing('project');
            $projectName = $paidApplication->project?->name ?? 'your project';
            $this->notifyApplicant(
                $paidApplication,
                'Financial assistance payment sent',
                "An administrator recorded payment for your approved financial assistance application for {$projectName}.",
                'assistance_disbursement.recorded'
            );
        });
    }

    public function confirmReceipt(FinancialAssistanceApplication $application, User $user): void
    {
        abort_unless($application->isOwnedBy($user), 403);

        DB::transaction(function () use ($application): void {
            $this->applicationRepository->lockProject((int) $application->project_id);
            $lockedApplication = $this->applicationRepository->findForUpdate(
                (int) $application->getKey()
            );
            $lockedApplication->load('status.category');
            $disbursement = $lockedApplication->disbursement()
                ->lockForUpdate()
                ->first();

            if (
                $lockedApplication->status?->key !== 'approved'
                || $lockedApplication->status?->category?->key !== 'financial-assistance-application-status'
                || $disbursement === null
                || $disbursement->disbursed_at === null
            ) {
                throw ValidationException::withMessages([
                    'receipt' => 'You can confirm receipt after the administrator records payment.',
                ]);
            }

            if ($disbursement->received_at !== null) {
                throw ValidationException::withMessages([
                    'receipt' => 'Receipt has already been confirmed for this application.',
                ]);
            }

            $disbursement->update([
                'received_at' => now(),
            ]);
        });
    }

    public function documentForDownload(
        User $user,
        int $applicationId,
        int $documentId
    ): Media
    {
        $application = $this->findById($applicationId);
        Gate::forUser($user)->authorize(
            'view',
            $application
        );

        return $application->media()->findOrFail($documentId);
    }

    private function review(
        int $id,
        User $reviewer,
        string $status,
        ?string $note
    ): FinancialAssistanceApplication {
        Gate::forUser($reviewer)->authorize('review assistance applications');

        return DB::transaction(function () use ($id, $reviewer, $status, $note) {
            $application = $this->applicationRepository->findForUpdate($id);

            $this->ensurePending($application);

            $reviewData = [
                'status_id'   => $this->applicationRepository->statusId($status),
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ];

            $this->applicationRepository->update($id, $reviewData);

            $reviewedApplication = $this->findById($id);

            if ($status === 'rejected') {
                $this->activityLogs->record(
                    'Rejected',
                    'Financial Assistance',
                    'Financial assistance application rejected.',
                    $reviewedApplication,
                    ['project_id' => $reviewedApplication->project_id]
                );

                $reviewedApplication->loadMissing('project');
                $projectName = $reviewedApplication->project?->name ?? 'your project';
                $this->notifyApplicant(
                    $reviewedApplication,
                    'Financial assistance application rejected',
                    "Your financial assistance application for {$projectName} was rejected. View your application for details.",
                    'assistance_application.rejected'
                );
            }

            return $reviewedApplication;
        });
    }

    private function ensurePending(FinancialAssistanceApplication $application): void
    {
        if (! $application->isPending()) {
            throw ValidationException::withMessages([
                'application' => 'Only pending applications can be updated or reviewed.',
            ]);
        }
    }

    private function notifyApplicant(
        FinancialAssistanceApplication $application,
        string $title,
        string $message,
        string $event
    ): void {
        $application->loadMissing('user');
        $this->notificationRecipients->notifyAfterCommit(
            $application->user,
            new AdminResponseNotification(
                $title,
                $message,
                route('financial-assistance-applications.show', ['id' => $application->getKey()]),
                $event
            )
        );
    }

    private function hasPaymentDetails(
        FinancialAssistanceApplication $application,
        ?AssistanceDisbursement $disbursement
    ): bool
    {
        if ($disbursement?->payment_method === 'transfer') {
            return filled($disbursement->payment_provider)
                && filled($disbursement->payment_account_holder)
                && filled($disbursement->payment_account_number);
        }

        return $disbursement?->payment_method === 'collection'
            && filled($application->contact_phone);
    }

    private function deleteStoredFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            if (! Storage::disk('private')->delete($paths)) {
                report(new RuntimeException(
                    'One or more application files could not be removed after a failed save.'
                ));
            }
        } catch (Throwable $cleanupException) {
            report($cleanupException);
        }
    }
}
