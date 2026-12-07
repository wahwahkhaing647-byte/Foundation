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

class FinancialAssistanceApplicationService extends Common
{
    protected FinancialAssistanceApplicationInterface $applicationRepository;

    public function __construct(
        FinancialAssistanceApplicationInterface $repository,
        private readonly Projects $projects
    ) {
        parent::__construct($repository);
        $this->applicationRepository = $repository;
    }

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
                $this->applicationRepository->lockUser($user->getKey());
                $project = $this->applicationRepository->lockProject($projectId);

                if (! $this->acceptsApplications($project)) {
                    throw ValidationException::withMessages([
                        'project' => 'Applications are not open for this project.',
                    ]);
                }

                if ($this->applicationRepository->hasUnresolvedApplication($user->getKey(), $projectId)) {
                    throw ValidationException::withMessages([
                        'project' => 'You already have an active application for this project.',
                    ]);
                }

                $application = $this->applicationRepository->createApplication([
                    'project_id'          => $projectId,
                    'user_id'             => $user->getKey(),
                    'status_id'           => $this->applicationRepository->statusId('pending'),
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

                    $document = $this->applicationRepository->createDocument(
                        $application,
                        $file,
                        $user->getKey()
                    );
                    $storedPaths[] = $document->file_path;
                }

                return $this->applicationRepository->findById($application->getKey()) ?? throw new \RuntimeException('The submitted assistance application could not be loaded.');
            });
        } catch (Throwable $exception) {
            $this->applicationRepository->deleteDocumentFiles($storedPaths);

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
                $application = $this->applicationRepository->findForUpdate($applicationId);

                if ((int) $application->user_id !== (int) $user->getKey()) {
                    throw new AuthorizationException();
                }

                $this->ensurePending($application);

                if ($application->documents()->count() + count($documents) > 5) {
                    throw ValidationException::withMessages([
                        'supporting_documents' => 'An application can have no more than five supporting documents.',
                    ]);
                }

                $application = $this->applicationRepository->updateApplication($application, [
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

                    $document = $this->applicationRepository->createDocument(
                        $application,
                        $file,
                        $user->getKey()
                    );
                    $storedPaths[] = $document->file_path;
                }

                return $this->applicationRepository->findById($applicationId) ?? throw new \RuntimeException('The updated assistance application could not be loaded.');
            });
        } catch (Throwable $exception) {
            $this->applicationRepository->deleteDocumentFiles($storedPaths);

            throw $exception;
        }
    }

    public function userApplications(User $user): LengthAwarePaginator
    {
        return $this->applicationRepository->getUserApplications($user);
    }

    public function reviewApplications(): LengthAwarePaginator
    {
        return $this->applicationRepository->getReviewApplications();
    }

    public function approve(
        int $applicationId,
        User $reviewer,
        ?string $reviewNote
    ): FinancialAssistanceApplication {
        return $this->reviewApplication($applicationId, $reviewer, 'approved', $reviewNote);
    }

    public function reject(
        int $applicationId,
        User $reviewer,
        string $reviewNote
    ): FinancialAssistanceApplication {
        return $this->reviewApplication($applicationId, $reviewer, 'rejected', $reviewNote);
    }

    private function reviewApplication(
        int $applicationId,
        User $reviewer,
        string $status,
        ?string $reviewNote
    ): FinancialAssistanceApplication {
        return DB::transaction(function () use ($applicationId, $reviewer, $status, $reviewNote): FinancialAssistanceApplication {
            $application = $this->applicationRepository->findForUpdate($applicationId);
            $this->ensurePending($application);

            $this->applicationRepository->updateApplication($application, [
                'status_id'   => $this->applicationRepository->statusId($status),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $reviewNote,
            ]);

            return $this->applicationRepository->findById($applicationId) ?? throw new \RuntimeException('The reviewed assistance application could not be loaded.');
        });
    }

    private function acceptsApplications(Project $project): bool
    {
        $status                  = $project->status;
        $categoryStatus          = $project->category?->status;

        return $status?->key === 'active'
        && $status?->is_active
        && $status?->category?->is_active
        && $categoryStatus?->key === 'active'
        && $categoryStatus?->is_active
        && $categoryStatus?->category?->is_active
        && $project->isApplicationOpen();
    }

    private function ensurePending(FinancialAssistanceApplication $application): void
    {
        if ($application->status_id !== $this->applicationRepository->statusId('pending')) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been reviewed.',
            ]);
        }
    }
}
