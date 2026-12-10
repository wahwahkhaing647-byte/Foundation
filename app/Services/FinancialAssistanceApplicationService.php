<?php
namespace App\Services;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\Address;
use App\Models\FinancialAssistanceApplication;
use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FinancialAssistanceApplicationService extends Common
{
    protected FinancialAssistanceApplicationInterface $applicationRepository;

    private ?LengthAwarePaginator $currentApplications = null;

    public function __construct(
        FinancialAssistanceApplicationInterface $repository,
        private readonly Projects $projects,
        private readonly CurrencyService $currency
    ) {
        parent::__construct($repository);

        $this->applicationRepository = $repository;
    }

    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        return $this->applicationsForCurrentRoute();
    }

    public function getIndexData(): array
    {
        $applications = $this->applicationsForCurrentRoute();

        return [
            strtolower(class_basename($this)) => $applications,
            'applications'                    => $applications,
            'currency'                        => $this->currency,
        ];
    }

    public function getFormData(?Model $model = null): array
    {
        $user = request()->user();

        $profileAddress = $user instanceof User
            ? $this->applicationRepository->profileAddress($user)
            : null;

        $routeProject = request()->route('project');

        $project = $model instanceof FinancialAssistanceApplication
            ? $model->project
            : null;

        if ($routeProject instanceof Project) {
            $project = $this->projectForApplication(
                $routeProject->getKey()
            );
        } elseif (is_numeric($routeProject)) {
            $project = $this->projectForApplication(
                (int) $routeProject
            );
        }

        return [
             ...($project ? ['project' => $project] : []),
            'currency'                 => $this->currency,
            'profileAddress'           => $profileAddress,
            'homeAddressText'          => $profileAddress
                ? $this->formatAddress($profileAddress)
                : null,
            'hasAddressForApplication' => $profileAddress !== null,
        ];
    }

    public function projectForApplication(int $projectId): Project
    {
        $project = $this->projects->findPubliclyVisible($projectId);

        abort_unless($project, 404);

        abort_unless(
            $this->acceptsApplications($project),
            403,
            'Applications are not open for this project.'
        );

        return $project;
    }

    public function submit(
        User $user,
        int $projectId,
        array $data
    ): FinancialAssistanceApplication {
        $this->ensureCanSubmit($user);

        $this->requireProfileAddress($user);

        abort_unless(
            $this->projects->findPubliclyVisible($projectId),
            404
        );

        $documents = $data['supporting_documents'] ?? [];

        unset($data['supporting_documents']);

        $storedPaths = [];

        try {
            return $this->applicationRepository->transaction(
                function () use (
                    $user,
                    $projectId,
                    $data,
                    $documents,
                    &$storedPaths
                ): FinancialAssistanceApplication {
                    $this->applicationRepository->lockUser(
                        $user->getKey()
                    );

                    $project = $this->applicationRepository->lockProject(
                        $projectId
                    );

                    if (! $this->acceptsApplications($project)) {
                        throw ValidationException::withMessages([
                            'project' => 'Applications are not open for this project.',
                        ]);
                    }

                    if (
                        $this->applicationRepository->hasUnresolvedApplication(
                            $user->getKey(),
                            $projectId
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'project' => 'You already have an active application for this project.',
                        ]);
                    }

                    $application = $this->applicationRepository->create([
                        'project_id'          => $projectId,
                        'user_id'             => $user->getKey(),
                        'status_id'           => $this->applicationRepository
                            ->statusId('pending'),
                        'requested_amount'    => $data['requested_amount'],
                        'contact_phone'       => $data['contact_phone'],
                        'family_member_count' => $data['family_member_count'],
                        'reason'              => $data['reason'],
                        'current_situation'   => $data['current_situation'],
                    ]);

                    foreach ($documents as $file) {
                        if (! $file instanceof UploadedFile) {
                            throw new \InvalidArgumentException(
                                'Each supporting document must be an uploaded file.'
                            );
                        }

                        $document = $this->applicationRepository->createDocument(
                            $application,
                            $file,
                            $user->getKey()
                        );

                        $storedPaths[] = $document->file_path;
                    }

                    return $this->applicationRepository->findById(
                        $application->getKey()
                    ) ?? throw new RuntimeException(
                        'The submitted assistance application could not be loaded.'
                    );
                }
            );
        } catch (Throwable $exception) {
            $this->applicationRepository->deleteDocumentFiles(
                $storedPaths
            );

            throw $exception;
        }
    }

    public function updateOwnApplication(
        User $user,
        int $applicationId,
        array $data
    ): FinancialAssistanceApplication {
        $this->ensureCanSubmit($user);

        $this->requireProfileAddress($user);

        $documents = $data['supporting_documents'] ?? [];

        unset($data['supporting_documents']);

        $storedPaths = [];

        try {
            return $this->applicationRepository->transaction(
                function () use (
                    $user,
                    $applicationId,
                    $data,
                    $documents,
                    &$storedPaths
                ): FinancialAssistanceApplication {
                    $application = $this->applicationRepository
                        ->findForUpdate($applicationId);

                    if (
                        (int) $application->user_id
                        !== (int) $user->getKey()
                    ) {
                        throw new AuthorizationException;
                    }

                    $this->ensurePending($application);

                    if (
                        $this->applicationRepository->documentCount($application)
                         + count($documents) > 5
                    ) {
                        throw ValidationException::withMessages([
                            'supporting_documents' => 'You can upload a maximum of 5 supporting documents.',
                        ]);
                    }

                    $this->applicationRepository->update(
                        $application->getKey(),
                        [
                            'requested_amount'    => $data['requested_amount'],
                            'contact_phone'       => $data['contact_phone'],
                            'family_member_count' => $data['family_member_count'],
                            'reason'              => $data['reason'],
                            'current_situation'   => $data['current_situation'],
                        ]
                    );

                    $application = $this->applicationRepository->findById(
                        $application->getKey()
                    ) ?? throw new RuntimeException(
                        'The assistance application could not be loaded.'
                    );

                    foreach ($documents as $file) {
                        if (! $file instanceof UploadedFile) {
                            throw new \InvalidArgumentException(
                                'Each supporting document must be an uploaded file.'
                            );
                        }

                        $document = $this->applicationRepository->createDocument(
                            $application,
                            $file,
                            $user->getKey()
                        );

                        $storedPaths[] = $document->file_path;
                    }

                    return $this->applicationRepository->findById(
                        $application->getKey()
                    ) ?? throw new RuntimeException(
                        'The updated assistance application could not be loaded.'
                    );
                }
            );
        } catch (Throwable $exception) {
            $this->applicationRepository->deleteDocumentFiles(
                $storedPaths
            );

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
        return $this->reviewApplication(
            $applicationId,
            $reviewer,
            'approved',
            $reviewNote
        );
    }

    public function reject(
        int $applicationId,
        User $reviewer,
        string $reviewNote
    ): FinancialAssistanceApplication {
        return $this->reviewApplication(
            $applicationId,
            $reviewer,
            'rejected',
            $reviewNote
        );
    }

    private function reviewApplication(
        int $applicationId,
        User $reviewer,
        string $status,
        ?string $reviewNote
    ): FinancialAssistanceApplication {
        $this->ensureCanReview($reviewer);

        return $this->applicationRepository->transaction(
            function () use (
                $applicationId,
                $reviewer,
                $status,
                $reviewNote
            ): FinancialAssistanceApplication {
                $application = $this->applicationRepository
                    ->findForUpdate($applicationId);

                $this->ensurePending($application);

                $this->applicationRepository->update(
                    $application->getKey(),
                    [
                        'status_id'   => $this->applicationRepository
                            ->statusId($status),
                        'reviewed_by' => $reviewer->getKey(),
                        'reviewed_at' => now(),
                        'review_note' => $reviewNote,
                    ]
                );

                return $this->applicationRepository->findById(
                    $application->getKey()
                ) ?? throw new RuntimeException(
                    'The reviewed assistance application could not be loaded.'
                );
            }
        );
    }

    private function acceptsApplications(Project $project): bool
    {
        return $project->status?->key === 'active'
        && $project->status?->is_active
        && $project->status?->category?->is_active
        && $project->category?->status?->key === 'active'
        && $project->category?->status?->is_active
        && $project->category?->status?->category?->is_active
        && $project->isApplicationOpen();
    }

    private function ensurePending(
        FinancialAssistanceApplication $application
    ): void {
        if (
            (int) $application->status_id
            !== $this->applicationRepository->statusId('pending')
        ) {
            throw ValidationException::withMessages([
                'application' => 'Only pending applications can be updated or reviewed.',
            ]);
        }
    }

    private function ensureCanSubmit(User $user): void
    {
        if (! $user->hasRole('user')) {
            throw new AuthorizationException(
                'Only users can submit financial assistance applications.'
            );
        }
    }

    private function ensureCanReview(User $user): void
    {
        if (! $user->can('review assistance applications')) {
            throw new AuthorizationException(
                'You are not authorized to review assistance applications.'
            );
        }
    }

    private function requireProfileAddress(User $user): Address
    {
        return $this->applicationRepository->profileAddress($user) ?? throw ValidationException::withMessages([
            'home_address' => 'Add an address to your Profile before submitting or updating this application.',
        ]);
    }

    private function applicationsForCurrentRoute(): LengthAwarePaginator
    {
        if ($this->currentApplications !== null) {
            return $this->currentApplications;
        }

        $this->currentApplications = request()->routeIs(
            'financial-assistance-applications.review',
            'role.financial-assistance-applications.review'
        )
            ? $this->reviewApplications()
            : $this->userApplications(request()->user());

        return $this->currentApplications;
    }

    private function formatAddress(Address $address): string
    {
        return collect([
            $address->unit_number,
            $address->building_name,
            $address->street?->name,
            $address->ward?->name,
            $address->township?->name,
            $address->district?->name,
            $address->state?->name,
            $address->country?->name,
            $address->postal_code,
            $address->landmark,
        ])
            ->filter()
            ->unique()
            ->implode(', ');
    }
}
