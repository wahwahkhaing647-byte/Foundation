<?php

namespace App\Services;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\FinancialAssistanceApplication;
use App\Models\Media;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Support\AdminDashboardAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FinancialAssistanceApplicationService extends Common
{
    protected FinancialAssistanceApplicationInterface $applicationRepository;

    public function __construct(
        FinancialAssistanceApplicationInterface $repository,
        private readonly FinancialAssistanceApplicationQueryService $queries,
        private readonly ProjectFundTotals $fundTotals,
        private readonly ActivityLogService $activityLogs,
        private readonly NotificationRecipientService $notificationRecipients
    ) {
        parent::__construct($repository);
        $this->applicationRepository = $repository;
    }

    public function allByRole(?string $role = null)
    {
        return $this->queries->allByRole($role);
    }

    public function search(array $filters)
    {
        return $this->queries->search($filters);
    }

    public function getIndexData(): array
    {
        return $this->queries->indexData();
    }

    public function getFormData(?Model $model = null): array
    {
        return $this->queries->formData($model);
    }

    public function reviewExportQuery(array $filters): Builder
    {
        return $this->queries->reviewExportQuery($filters);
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

                if ($this->fundTotals->availableBalanceCents($project) <= 0) {
                    throw ValidationException::withMessages([
                        'project' => 'This project currently has no available funds for new applications.',
                    ]);
                }

                if ($this->applicationRepository->hasUnresolvedApplication($user->id, $projectId)) {
                    throw ValidationException::withMessages([
                        'project' => 'You already have an active application for this project.',
                    ]);
                }

                $application = $this->applicationRepository->create([
                    'project_id' => $projectId,
                    'user_id' => $user->id,
                    'status_id' => $this->applicationRepository->statusId('pending'),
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

            if ($project->isCompleted()) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'Applications cannot be approved after project completion.',
                ]);
            }

            if ($approvedCents > $this->fundTotals->toCents($lockedApplication->requested_amount)) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'The approved amount cannot exceed the requested amount.',
                ]);
            }

            $currentPendingRequestedCents = $this->fundTotals->toCents(
                $lockedApplication->requested_amount
            );
            if ($approvedCents > $this->fundTotals->approvalAvailableBalanceCents(
                $project,
                $currentPendingRequestedCents,
                (int) $lockedApplication->getKey() !== 1
            )) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'The approved amount would exceed project funds after reserving other pending applications.',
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

    public function documentForDownload(
        User $user,
        int $applicationId,
        int $documentId
    ): Media {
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
                'status_id' => $this->applicationRepository->statusId($status),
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

    private function deleteStoredFiles(array $paths): void
    {
        $this->deleteUnreferencedMediaFiles($paths);
    }
}
