<?php
namespace App\Services;

use App\Contracts\RoleRequestApplicationInterface;
use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Notifications\AssistanceAdminApprovedNotification;
use App\Notifications\FundManagerApprovedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RoleRequestApplicationService extends Common
{
    protected RoleRequestApplicationInterface $applicationRepository;

    public function __construct(
        RoleRequestApplicationInterface $repository,
        private readonly ActivityLogService $activityLogs
    ) {
        parent::__construct($repository);

        $this->applicationRepository = $repository;
    }

    /**
     * Get pending applications for dashboard.
     */
    public function pendingApplications(): LengthAwarePaginator
    {
        return $this->applicationRepository->getPendingApplications();
    }

    /**
     * Return the applicant's applications or the review queue.
     */
    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        if (request()->routeIs('role.role-applications.review')) {
            return $this->applicationRepository->getApplicationsForReview();
        }

        $user = request()->user();

        abort_unless($user instanceof User, 401);

        return $this->applicationRepository->getUserApplications($user);
    }

    /**
     * Prepare form page data.
     */
    public function getFormData(?Model $model = null): array
    {
        return [
            'application' => $model,
            'roles' => $this->applicationRepository->getRequestableRoles(),
        ];
    }

    public function create(array $data): RoleRequestApplication
    {
        $user = request()->user();
        abort_unless($user instanceof User, 401);

        return $this->submit($user, $data);
    }

    /**
     * Submit a role request application.
     */
    public function submit(User $user, array $data): RoleRequestApplication
    {
        $storedPaths = [];

        try {
            return $this->applicationRepository->transaction(
                function () use ($user, $data, &$storedPaths) {
                    if ($this->applicationRepository->hasPendingApplication($user)) {
                        throw ValidationException::withMessages([
                            'application' => 'You already have a pending role application.',
                        ]);
                    }

                    $requestedRoleId = $this->applicationRepository
                        ->requestedRoleId($data['role']);

                    if ($requestedRoleId === null) {
                        throw ValidationException::withMessages([
                            'role' => 'The selected role is invalid.',
                        ]);
                    }

                    $application = $this->applicationRepository->create([
                        'user_id'           => $user->id,
                        'requested_role_id' => $requestedRoleId,
                        'status_id'         => $this->applicationRepository->statusId('pending'),
                        'request_reason'    => $data['request_reason'],
                    ]);

                    $details = Arr::only($data, [
                        'organization_name',
                        'job_title',
                        'years_of_experience',
                        'education',
                        'experience_summary',
                    ]);

                    if (array_filter(
                        $details,
                        static fn ($value): bool => $value !== null && $value !== ''
                    ) !== []) {
                        $this->applicationRepository->createDetail($application, $details);
                    }

                    $files = collect($data['documents'] ?? [])
                        ->filter(
                            static fn ($file): bool =>
                                $file instanceof UploadedFile
                        )
                        ->all();

                    try {
                        $this->saveMedia($application, $files);
                    } finally {
                        $storedPaths = $application->media()->pluck('url')->all();
                    }

                    return $application;
                }
            );
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                try {
                    if (! Storage::disk('private')->delete($storedPaths)) {
                        report(new RuntimeException(
                            'One or more role application files could not be removed after a failed submission.'
                        ));
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }

    /**
     * Approve a role request application.
     */
    public function approve(
        int $applicationId,
        User $reviewer,
        ?string $reviewNote = null
    ): RoleRequestApplication {
        $application = $this->review(
            $applicationId,
            $reviewer,
            'approved',
            $reviewNote
        );

        $application->loadMissing(['requestedRole', 'user']);

        $notification = match ($application->requestedRole?->name) {
            'assistance-admin' => new AssistanceAdminApprovedNotification($reviewNote),
            'fund-manager' => new FundManagerApprovedNotification($reviewNote),
            default => null,
        };

        if ($notification !== null) {
            $application->user->notify($notification);
        } else {
            $roleName = Str::headline($application->requestedRole?->name ?? 'role');
            $message = "Your application for the {$roleName} role was approved.";

            if (filled($reviewNote)) {
                $message .= ' Administrator response: '.$reviewNote;
            }

            $application->user->notify(new AdminResponseNotification(
                'Role application approved',
                $message,
                route('role-applications.index')
            ));
        }

        return $application;
    }

    /**
     * Reject a role request application.
     */
    public function reject(
        int $applicationId,
        User $reviewer,
        ?string $reviewNote = null
    ): RoleRequestApplication {
        $application = $this->review(
            $applicationId,
            $reviewer,
            'rejected',
            $reviewNote
        );

        $application->loadMissing(['requestedRole', 'user']);
        $roleName = Str::headline($application->requestedRole?->name ?? 'role');
        $message = "Your application for the {$roleName} role was rejected.";

        if (filled($reviewNote)) {
            $message .= ' Administrator response: '.$reviewNote;
        }

        $application->user->notify(new AdminResponseNotification(
            'Role application rejected',
            $message,
            route('role-applications.index')
        ));

        return $application;
    }

    /**
     * Review a pending application.
     */
    protected function review(
        int $applicationId,
        User $reviewer,
        string $status,
        ?string $reviewNote = null
    ): RoleRequestApplication {
        return $this->applicationRepository->transaction(
            function () use (
                $applicationId,
                $reviewer,
                $status,
                $reviewNote
            ) {
                $application = $this->applicationRepository
                    ->findForUpdate($applicationId);

                $this->ensurePending($application);

                if ($status === 'approved') {
                    $application->loadMissing(['requestedRole', 'user']);
                    $application->user->assignRole($application->requestedRole);
                }

                $this->applicationRepository->update(
                    $applicationId,
                    [
                        'status_id'   => $this->applicationRepository
                            ->statusId($status),
                        'reviewed_by' => $reviewer->id,
                        'reviewed_at' => now(),
                        'review_note' => $reviewNote,
                    ]
                );

                $reviewedApplication = $this->findById($applicationId);
                $role = $reviewedApplication->requestedRole;
                $action = $status === 'approved' ? 'Approved' : 'Rejected';

                $this->activityLogs->record(
                    $action,
                    'Role Application',
                    "Role application {$status}.",
                    $reviewedApplication,
                    [
                        'role_id' => $role?->getKey(),
                        'role_name' => $role?->name,
                    ]
                );

                if ($status === 'approved' && $role !== null) {
                    $this->activityLogs->record(
                        'Role Assigned',
                        'User Management',
                        'Role assigned to user.',
                        $reviewedApplication->user,
                        [
                            'role_id' => $role->getKey(),
                            'role_name' => $role->name,
                        ]
                    );
                }

                return $reviewedApplication;
            }
        );
    }

    /**
     * Ensure the application is pending.
     */
    protected function ensurePending(
        RoleRequestApplication $application
    ): void {
        if ($application->status?->key !== 'pending') {
            throw ValidationException::withMessages([
                'application' => 'This application has already been reviewed.',
            ]);
        }
    }
}
