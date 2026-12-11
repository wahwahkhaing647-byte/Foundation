<?php
namespace App\Services;

use App\Contracts\RoleRequestApplicationInterface;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RoleRequestApplicationService extends Common
{
    protected RoleRequestApplicationInterface $applicationRepository;

    public function __construct(
        RoleRequestApplicationInterface $repository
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
            return $this->applicationRepository->getPendingApplications();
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
        return $this->review(
            $applicationId,
            $reviewer,
            'approved',
            $reviewNote
        );
    }

    /**
     * Reject a role request application.
     */
    public function reject(
        int $applicationId,
        User $reviewer,
        ?string $reviewNote = null
    ): RoleRequestApplication {
        return $this->review(
            $applicationId,
            $reviewer,
            'rejected',
            $reviewNote
        );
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

                return $this->findById($applicationId);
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
