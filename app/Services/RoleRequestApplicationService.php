<?php
namespace App\Services;

use App\Contracts\RoleAssignmentInterface;
use App\Contracts\RoleAssignmentRepositoryInterface;
use App\Contracts\RoleRequestApplicationInterface;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Notifications\AssistanceAdminApprovedNotification;
use App\Notifications\FundManagerApprovedNotification;
use App\Repositories\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RoleRequestApplicationService extends Common
{
    protected RoleRequestApplicationInterface $applicationRepository;

    public function __construct(
        RoleRequestApplicationInterface $repository,
        private readonly UserRepository $users,
        private readonly RoleAssignmentRepositoryInterface $roleAssignments,
        private readonly ActivityLogService $activityLogs,
        private readonly RoleAssignmentInterface $roleAssignment,
        private readonly NotificationRecipientService $notificationRecipients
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
            'roles'       => $this->applicationRepository->getRequestableRoles(),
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
                    $user = $this->users->lockForUpdate((int) $user->getKey());

                    if ($this->applicationRepository->hasPendingApplication($user)) {
                        throw ValidationException::withMessages([
                            'application' => 'You already have a pending role application.',
                        ]);
                    }

                    $this->roleAssignments->supersedePendingRoleAssignmentChanges($user);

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
                        static fn($value): bool => $value !== null && $value !== ''
                    ) !== []) {
                        $this->applicationRepository->createDetail($application, $details);
                    }

                    $files = collect($data['documents'] ?? [])
                        ->filter(
                            static fn($file): bool =>
                            $file instanceof UploadedFile
                        )
                        ->all();

                    try {
                        $this->saveMedia($application, $files);
                    } finally {
                        $storedPaths = $application->media()->pluck('url')->all();
                    }

                    $this->notificationRecipients->notifyUsersWithPermission(
                        'review role applications',
                        fn (User $recipient): AdminResponseNotification => new AdminResponseNotification(
                            'New role application submitted',
                            'A role application is awaiting review.',
                            $this->notificationRecipients->workspaceRoute(
                                $recipient,
                                'review role applications',
                                'role.role-applications.review'
                            ),
                            'role_application.submitted',
                            (int) $application->getKey()
                        ),
                        $user,
                        static fn (User $recipient): bool => Gate::forUser($recipient)
                            ->allows('reviewAny', RoleRequestApplication::class)
                    );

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
            'assistance-admin' => new AssistanceAdminApprovedNotification(),
            'fund-manager'     => new FundManagerApprovedNotification(),
            default            => null,
        };

        if ($notification !== null) {
            $this->notificationRecipients->notifyAfterCommit(
                $application->user,
                $notification
            );
        } else {
            $roleName = Str::headline($application->requestedRole?->name ?? 'role');
            $message  = "Your application for the {$roleName} role was approved.";

            $this->notificationRecipients->notifyAfterCommit(
                $application->user,
                new AdminResponseNotification(
                    'Role application approved',
                    $message,
                    route('role-applications.index'),
                    'role_application.approved'
                )
            );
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
        $message  = "Your application for the {$roleName} role was rejected.";

        $this->notificationRecipients->notifyAfterCommit(
            $application->user,
            new AdminResponseNotification(
                'Role application rejected',
                $message,
                route('role-applications.index'),
                'role_application.rejected'
            )
        );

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
                $application = $this->findById($applicationId);
                $user        = $this->users->lockForUpdate((int) $application->user_id);
                $application = $this->applicationRepository
                    ->findForUpdate($applicationId);

                $this->ensurePending($application);
                Gate::forUser($reviewer)->authorize('review', $application);
                $this->roleAssignments->supersedePendingRoleAssignmentChanges($user);

                $previousRoles = $this->roleAssignments
                    ->lockAssignedRoles($user)
                    ->map(static fn (Role $role): array => [
                        'id' => (int) $role->getKey(),
                        'name' => $role->name,
                    ])
                    ->values()
                    ->all();
                $reviewedAt = now();

                if ($status === 'approved') {
                    $application->loadMissing('requestedRole');

                    if ($application->requestedRole === null) {
                        throw new RuntimeException('The requested role no longer exists.');
                    }
                }

                $this->applicationRepository->update(
                    $applicationId,
                    [
                        'status_id'   => $this->applicationRepository
                            ->statusId($status),
                        'reviewed_by' => $reviewer->id,
                        'reviewed_at' => $reviewedAt,
                        'review_note' => $reviewNote,
                        'previous_roles' => $previousRoles,
                    ]
                );

                $reviewedApplication = $this->applicationRepository
                    ->findForUpdate($applicationId);
                $reviewedApplication->loadMissing(['requestedRole', 'user']);

                if ($status === 'approved') {
                    $this->roleAssignment->replaceRoleForApprovedApplication(
                        $reviewedApplication,
                        $reviewer,
                        $reviewNote
                    );
                }

                $role                = $reviewedApplication->requestedRole;
                $action              = $status === 'approved' ? 'Approved' : 'Rejected';

                $this->activityLogs->record(
                    $action,
                    'Role Application',
                    "Role application {$status}.",
                    $reviewedApplication,
                    [
                        'role_id'   => $role?->getKey(),
                        'role_name' => $role?->name,
                    ],
                    $reviewer
                );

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
