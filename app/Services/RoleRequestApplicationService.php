<?php
namespace App\Services;

use App\Contracts\RoleRequestApplicationInterface;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\UploadedFile;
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

    public function hasPendingApplication(User $user): bool
    {
        return $this->applicationRepository->hasPendingApplication($user);
    }

    /**
     * Submit a role application using the existing application fields.
     */
    public function submit(
        User $user,
        string $roleName,
        string $reason,
        array $professionalInfo = [],
        array $documents = []
    ): RoleRequestApplication {
        $allowedRoles = config('foundation.roles.approval_required', []);

        if (! in_array($roleName, $allowedRoles, true)) {
            throw ValidationException::withMessages([
                'role' => 'This role cannot be requested.',
            ]);
        }

        $storedDocumentPaths = [];

        try {
            return DB::transaction(function () use (
                $user,
                $roleName,
                $reason,
                $professionalInfo,
                $documents,
                &$storedDocumentPaths
            ) {
                $lockedUser = $this->applicationRepository->lockUser(
                    $user->getKey()
                );

                $role = $this->applicationRepository->findRoleByName($roleName);

                if (! $role) {
                    throw ValidationException::withMessages([
                        'role' => 'The requested role is unavailable.',
                    ]);
                }

                if ($this->applicationRepository->hasRole($lockedUser, $roleName)) {
                    throw ValidationException::withMessages([
                        'role' => 'You already have this role.',
                    ]);
                }

                if ($this->hasMutuallyExclusiveRole($lockedUser, $roleName)) {
                    throw ValidationException::withMessages([
                        'role' => 'This role cannot be held together with your existing role.',
                    ]);
                }

                if ($this->applicationRepository->hasPendingApplication($lockedUser)) {
                    throw ValidationException::withMessages([
                        'role' => 'You already have a pending role application.',
                    ]);
                }

                $application = $this->applicationRepository->create([
                    'user_id'           => $lockedUser->getKey(),
                    'requested_role_id' => $role->getKey(),
                    'status_id'         => $this->applicationRepository->statusId('pending'),
                    'request_reason'    => $reason,
                ]);

                if (array_filter($professionalInfo, static fn ($value): bool => $value !== null && $value !== '') !== []) {
                    $this->applicationRepository->createDetail($application, $professionalInfo);
                }

                foreach ($documents as $document) {
                    $file = $document['file'] ?? null;

                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $savedDocument = $this->applicationRepository->createDocument(
                        $application,
                        (int) $document['document_type_id'],
                        $file,
                        $lockedUser->getKey()
                    );
                    $storedDocumentPaths[] = $savedDocument->file_path;
                }

                return $application->load([
                    'requestedRole',
                    'status',
                    'detail',
                    'documents.documentType',
                ]);
            });
        } catch (Throwable $exception) {
            $this->applicationRepository->deleteDocumentFiles($storedDocumentPaths);

            throw $exception;
        }
    }

    /**
     * Get the roles currently open for application.
     */
    public function availableRoles(): Collection
    {
        return $this->applicationRepository->getAvailableRoles(
            config('foundation.roles.approval_required', [])
        );
    }

    public function availableDocumentTypes(): Collection
    {
        return $this->applicationRepository->getAvailableDocumentTypes();
    }

    /**
     * Get the current user's application history.
     */
    public function myApplications(User $user): LengthAwarePaginator
    {
        return $this->applicationRepository->getUserApplications($user);
    }

    /**
     * Get pending applications for Super Admin.
     */
    public function pendingApplications(): LengthAwarePaginator
    {
        return $this->applicationRepository->getPendingApplications();
    }

    /**
     * Approve an application and assign the requested role.
     */
    public function approve(
        int $applicationId,
        User $reviewer,
        ?string $note = null
    ): RoleRequestApplication {
        return DB::transaction(function () use (
            $applicationId,
            $reviewer,
            $note
        ) {
            [$application, $user] = $this->lockPendingApplicationForReview($applicationId);

            $role = $application->requestedRole;

            if (! $role || $role->guard_name !== 'web') {
                throw ValidationException::withMessages([
                    'application' => 'The requested role is unavailable.',
                ]);
            }

            if ($this->hasMutuallyExclusiveRole($user, $role->name)) {
                throw ValidationException::withMessages([
                    'application' => 'This role cannot be held together with an existing role.',
                ]);
            }

            if (! $this->applicationRepository->hasRole($user, $role->name)) {
                $user->assignRole($role);
            }

            return $this->applicationRepository->updateApplication($application, [
                'status_id'   => $this->applicationRepository->statusId('approved'),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);
        });
    }

    /**
     * Reject an application without deleting its history.
     */
    public function reject(
        int $applicationId,
        User $reviewer,
        string $note
    ): RoleRequestApplication {
        return DB::transaction(function () use (
            $applicationId,
            $reviewer,
            $note
        ) {
            [$application] = $this->lockPendingApplicationForReview($applicationId);

            return $this->applicationRepository->updateApplication($application, [
                'status_id'   => $this->applicationRepository->statusId('rejected'),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);
        });
    }

    /**
     * @return array{RoleRequestApplication, User}
     */
    private function lockPendingApplicationForReview(int $applicationId): array
    {
        $snapshot = $this->applicationRepository->findById($applicationId);

        if (! $snapshot) {
            throw ValidationException::withMessages([
                'application' => 'Application not found.',
            ]);
        }

        $user = $this->applicationRepository->lockUser($snapshot->user_id);
        $application = $this->applicationRepository->findForUpdate($applicationId);
        $this->ensurePending($application);

        return [$application, $user];
    }

    /**
     * Ensure the application is still pending.
     */
    private function ensurePending(
        RoleRequestApplication $application
    ): void {
        if (
            $application->status_id !==
            $this->applicationRepository->statusId('pending')
        ) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been reviewed.',
            ]);
        }
    }

    private function hasMutuallyExclusiveRole(User $user, string $roleName): bool
    {
        $groups = config('foundation.roles.mutually_exclusive', []);

        foreach ($groups as $group) {
            if (! is_array($group) || ! in_array($roleName, $group, true)) {
                continue;
            }

            foreach ($group as $existingRole) {
                if ($existingRole !== $roleName && $this->applicationRepository->hasRole($user, $existingRole)) {
                    return true;
                }
            }
        }

        return false;
    }
}
