<?php
namespace App\Services;

use App\Contracts\RoleRequestApplicationInterface;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class RoleRequestApplicationService extends Common
{
    protected RoleRequestApplicationInterface $applicationRepository;

    public function __construct(
        RoleRequestApplicationInterface $repository
    ) {
        parent::__construct($repository);

        $this->applicationRepository = $repository;
    }/**
     * Get pending applications for dashboard.
     */
    public function pendingApplications(): LengthAwarePaginator
    {
        return $this->applicationRepository->getPendingApplications();
    }

    /**
     * Get applications according to the current user's role.
     */
    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        $user = request()->user();

        if ($user->hasRole('super-admin')) {
            return $this->applicationRepository->getPendingApplications();
        }

        return $this->applicationRepository->getUserApplications($user);
    }

    /**
     * Prepare index page data.
     */
    public function getIndexData(): array
    {
        return [
            'applications' => $this->allByRole(),
        ];
    }

    /**
     * Prepare form page data.
     */
    public function getFormData(?Model $model = null): array
    {
        return [
            'application' => $model,
        ];
    }

    /**
     * Submit a role request application.
     */
    public function submit(User $user, array $data): RoleRequestApplication
    {
        return $this->applicationRepository->transaction(
            function () use ($user, $data) {
                if ($this->applicationRepository->hasPendingApplication($user)) {
                    throw ValidationException::withMessages([
                        'application' => 'You already have a pending role application.',
                    ]);
                }

                $data['user_id']   = $user->id;
                $data['status_id'] = $this->applicationRepository->statusId('pending');

                return $this->applicationRepository->create($data);
            }
        );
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
