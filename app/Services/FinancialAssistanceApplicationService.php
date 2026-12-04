<?php
namespace App\Services;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\FinancialAssistanceApplication;
use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class FinancialAssistanceApplicationService
{
    public function __construct(
        private readonly FinancialAssistanceApplicationInterface $repository,
        private readonly Projects $projects
    ) {}

    public function projectForApplication(int $projectId): Project
    {
        $project = $this->projects->findPubliclyVisible($projectId);
        abort_unless($project, 404);
        abort_unless($this->acceptsApplications($project), 403, 'Applications are not open for this project.');

        return $project;
    }

    public function submit(
        User $user,
        int $projectId,
        array $data,
        array $documents = []
    ): FinancialAssistanceApplication {
        abort_unless($this->projects->findPubliclyVisible($projectId), 404);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $projectId, $data, $documents, &$storedPaths): FinancialAssistanceApplication {
                $this->repository->lockUser($user->getKey());
                $project = $this->repository->lockProject($projectId);

                if (! $this->acceptsApplications($project)) {
                    throw ValidationException::withMessages([
                        'project' => 'Applications are not open for this project.',
                    ]);
                }

                if ($this->repository->hasUnresolvedApplication($user->getKey(), $projectId)) {
                    throw ValidationException::withMessages([
                        'project' => 'You already have an active application for this project.',
                    ]);
                }

                $application = $this->repository->createApplication([
                    'project_id'          => $projectId,
                    'user_id'             => $user->getKey(),
                    'status_id'           => $this->repository->statusId('pending'),
                    'requested_amount'    => $data['requested_amount'],
                    'contact_phone'       => $data['contact_phone'],
                    'home_address'        => $data['home_address'],
                    'family_member_count' => $data['family_member_count'],
                    'reason'              => $data['reason'],
                    'current_situation'   => $data['current_situation'],
                ]);

                foreach ($documents as $file) {
                    if (! $file instanceof UploadedFile) {
                        throw new \InvalidArgumentException('Each supporting document must be an uploaded file.');
                    }

                    $document = $this->repository->createDocument(
                        $application,
                        $file,
                        $user->getKey()
                    );
                    $storedPaths[] = $document->file_path;
                }

                return $this->repository->findById($application->getKey()) ?? throw new \RuntimeException('The submitted assistance application could not be loaded.');
            });
        } catch (Throwable $exception) {
            $this->repository->deleteDocumentFiles($storedPaths);

            throw $exception;
        }
    }

    public function updateOwnApplication(
        User $user,
        int $applicationId,
        array $data,
        array $documents = []
    ): FinancialAssistanceApplication {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $applicationId, $data, $documents, &$storedPaths): FinancialAssistanceApplication {
                $application = $this->repository->findForUpdate($applicationId);

                if ((int) $application->user_id !== (int) $user->getKey()) {
                    throw new AuthorizationException();
                }

                $this->ensurePending($application);

                if ($application->documents()->count() + count($documents) > 5) {
                    throw ValidationException::withMessages([
                        'supporting_documents' => 'An application can have no more than five supporting documents.',
                    ]);
                }

                $application = $this->repository->updateApplication($application, [
                    'requested_amount'    => $data['requested_amount'],
                    'contact_phone'       => $data['contact_phone'],
                    'home_address'        => $data['home_address'],
                    'family_member_count' => $data['family_member_count'],
                    'reason'              => $data['reason'],
                    'current_situation'   => $data['current_situation'],
                ]);

                foreach ($documents as $file) {
                    if (! $file instanceof UploadedFile) {
                        throw new \InvalidArgumentException('Each supporting document must be an uploaded file.');
                    }

                    $document = $this->repository->createDocument(
                        $application,
                        $file,
                        $user->getKey()
                    );
                    $storedPaths[] = $document->file_path;
                }

                return $this->repository->findById($applicationId) ?? throw new \RuntimeException('The updated assistance application could not be loaded.');
            });
        } catch (Throwable $exception) {
            $this->repository->deleteDocumentFiles($storedPaths);

            throw $exception;
        }
    }

    public function userApplications(User $user): LengthAwarePaginator
    {
        return $this->repository->getUserApplications($user);
    }

    public function reviewApplications(): LengthAwarePaginator
    {
        return $this->repository->getReviewApplications();
    }

    public function find(int $applicationId): ?FinancialAssistanceApplication
    {
        return $this->repository->findById($applicationId);
    }

    public function approve(
        int $applicationId,
        User $reviewer,
        ?string $reviewNote
    ): FinancialAssistanceApplication {
        return DB::transaction(function () use ($applicationId, $reviewer, $reviewNote): FinancialAssistanceApplication {
            $application = $this->repository->findForUpdate($applicationId);
            $this->ensurePending($application);

            $this->repository->updateApplication($application, [
                'status_id'   => $this->repository->statusId('approved'),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $reviewNote,
            ]);

            return $this->repository->findById($applicationId) ?? throw new \RuntimeException('The reviewed assistance application could not be loaded.');
        });
    }

    public function reject(
        int $applicationId,
        User $reviewer,
        string $reviewNote
    ): FinancialAssistanceApplication {
        return DB::transaction(function () use ($applicationId, $reviewer, $reviewNote): FinancialAssistanceApplication {
            $application = $this->repository->findForUpdate($applicationId);
            $this->ensurePending($application);

            $this->repository->updateApplication($application, [
                'status_id'   => $this->repository->statusId('rejected'),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $reviewNote,
            ]);

            return $this->repository->findById($applicationId) ?? throw new \RuntimeException('The reviewed assistance application could not be loaded.');
        });
    }

    private function acceptsApplications(Project $project): bool
    {
        $today                   = today();
        $status                  = $project->status;
        $categoryStatus          = $project->category?->status;
        $applicationAvailability = $project->applicationAvailability;

        return $status?->key === 'active'
        && $status?->is_active
        && $status?->category?->is_active
        && $categoryStatus?->key === 'active'
        && $categoryStatus?->is_active
        && $categoryStatus?->category?->is_active
        && $applicationAvailability?->key === 'active'
        && $applicationAvailability?->is_active
        && $applicationAvailability?->category?->is_active
            && (! $project->application_start_date || ! $today->lt($project->application_start_date))
            && (! $project->application_deadline || ! $today->gt($project->application_deadline));
    }

    private function ensurePending(FinancialAssistanceApplication $application): void
    {
        if ($application->status_id !== $this->repository->statusId('pending')) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been reviewed.',
            ]);
        }
    }
}
