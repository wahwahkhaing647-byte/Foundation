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

class RoleRequestApplicationService
{
    public function __construct(
        protected RoleRequestApplicationInterface $repository
    ) {}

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
                $lockedUser = $this->repository->lockUser(
                    $user->getKey()
                );

                $role = $this->repository->findRoleByName($roleName);

                if (! $role) {
                    throw ValidationException::withMessages([
                        'role' => 'The requested role is unavailable.',
                    ]);
                }

                if ($this->repository->hasRole($lockedUser, $roleName)) {
                    throw ValidationException::withMessages([
                        'role' => 'You already have this role.',
                    ]);
                }

                if ($this->repository->hasPendingApplication($lockedUser)) {
                    throw ValidationException::withMessages([
                        'role' => 'You already have a pending role application.',
                    ]);
                }

                $application = $this->repository->create([
                    'user_id'           => $lockedUser->getKey(),
                    'requested_role_id' => $role->getKey(),
                    'status_id'         => $this->repository->statusId('pending'),
                    'request_reason'    => $reason,
                ]);

                if (array_filter($professionalInfo, static fn ($value): bool => $value !== null && $value !== '') !== []) {
                    $this->repository->createDetail($application, $professionalInfo);
                }

                foreach ($documents as $document) {
                    $file = $document['file'] ?? null;

                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $savedDocument = $this->repository->createDocument(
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
            $this->repository->deleteDocumentFiles($storedDocumentPaths);

            throw $exception;
        }
    }

    /**
     * Get the roles currently open for application.
     */
    public function availableRoles(): Collection
    {
        return $this->repository->getAvailableRoles(
            config('foundation.roles.approval_required', [])
        );
    }

    public function availableDocumentTypes(): Collection
    {
        return $this->repository->getAvailableDocumentTypes();
    }

    /**
     * Get the current user's application history.
     */
    public function myApplications(User $user): LengthAwarePaginator
    {
        return $this->repository->getUserApplications($user);
    }

    /**
     * Get pending applications for Super Admin.
     */
    public function pendingApplications(): LengthAwarePaginator
    {
        return $this->repository->getPendingApplications();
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
            $applicationSnapshot = $this->repository->findById(
                $applicationId
            );

            if (! $applicationSnapshot) {
                throw ValidationException::withMessages([
                    'application' => 'Application not found.',
                ]);
            }

            $user = $this->repository->lockUser(
                $applicationSnapshot->user_id
            );

            $application = $this->repository->findForUpdate(
                $applicationId
            );

            $this->ensurePending($application);

            $role = $application->requestedRole;

            if (! $role || $role->guard_name !== 'web') {
                throw ValidationException::withMessages([
                    'application' => 'The requested role is unavailable.',
                ]);
            }

            if (! $this->repository->hasRole($user, $role->name)) {
                $user->assignRole($role);
            }

            return $this->repository->updateApplication($application, [
                'status_id'   => $this->repository->statusId('approved'),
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
            $applicationSnapshot = $this->repository->findById(
                $applicationId
            );

            if (! $applicationSnapshot) {
                throw ValidationException::withMessages([
                    'application' => 'Application not found.',
                ]);
            }

            $this->repository->lockUser(
                $applicationSnapshot->user_id
            );

            $application = $this->repository->findForUpdate(
                $applicationId
            );

            $this->ensurePending($application);

            return $this->repository->updateApplication($application, [
                'status_id'   => $this->repository->statusId('rejected'),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);
        });
    }

    /**
     * Ensure the application is still pending.
     */
    private function ensurePending(
        RoleRequestApplication $application
    ): void {
        if (
            $application->status_id !==
            $this->repository->statusId('pending')
        ) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been reviewed.',
            ]);
        }
    }
}
