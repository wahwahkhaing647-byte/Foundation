<?php
namespace App\Services;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\FinancialAssistanceApplication;
use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FinancialAssistanceApplicationService extends Common
{
    protected FinancialAssistanceApplicationInterface $applicationRepository;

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
        return request()->routeIs(
            'financial-assistance-applications.review',
            'role.financial-assistance-applications.review'
        )
            ? $this->applicationRepository->getReviewApplications()
            : $this->applicationRepository->getUserApplications(request()->user());
    }

    public function getIndexData(): array
    {
        return [
            'applications' => $this->allByRole(),
            'currency'     => $this->currency,
        ];
    }

    public function getFormData(?Model $model = null): array
    {
        $project = $model instanceof FinancialAssistanceApplication
            ? $model->project
            : null;

        $routeProject = request()->route('project');

        if ($routeProject) {
            $project = $this->projectForApplication(
                $routeProject instanceof Project
                    ? $routeProject->getKey()
                    : (int) $routeProject
            );
        }

        $profileAddress = $this->applicationRepository->profileAddress(
            request()->user()
        );

        return [
             ...($project ? ['project' => $project] : []),
            'currency'                 => $this->currency,
            'profileAddress'           => $profileAddress,
            'homeAddressText'          => $profileAddress
                ? collect([
                $profileAddress->address_line_2,
                $profileAddress->building_name,
                $profileAddress->unit_number,
                $profileAddress->address_line_1,
                $profileAddress->street?->name,
                $profileAddress->ward?->name,
                $profileAddress->township?->name,
                $profileAddress->district?->name,
                $profileAddress->state?->name,
                $profileAddress->country?->name,
                $profileAddress->landmark,
            ])->filter()->unique()->implode(', ')
                : '',
            'hasAddressForApplication' => (bool) $profileAddress,
        ];
    }

    public function projectForApplication(int $id): Project
    {
        $project = $this->projects->findPubliclyVisible($id);

        abort_unless($project, 404);
        abort_unless($project->isApplicationOpen(), 403,
            'Applications are not open for this project.'
        );

        return $project;
    }

    public function submit(
        User $user,
        int $projectId,
        array $data
    ): FinancialAssistanceApplication {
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

                if ($this->applicationRepository->hasUnresolvedApplication($user->id, $projectId)) {
                    throw ValidationException::withMessages([
                        'project' => 'You already have an active application for this project.',
                    ]);
                }

                $application = $this->applicationRepository->create([
                    'project_id' => $projectId,
                    'user_id'    => $user->id,
                    'status_id'  => $this->applicationRepository->statusId('pending'),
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

                return $this->findById($application->id);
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
        return $this->review($id, $reviewer, 'approved', $note, $approvedAmount);
    }

    public function reject(
        int $id,
        User $reviewer,
        string $note
    ): FinancialAssistanceApplication {
        return $this->review($id, $reviewer, 'rejected', $note);
    }

    public function savePaymentSelection(
        int $id,
        User $user,
        array $data
    ): FinancialAssistanceApplication {
        return DB::transaction(function () use ($id, $user, $data) {
            $application = $this->applicationRepository->findForUpdate($id);

            abort_unless($application->isOwnedBy($user), 403);

            if ($application->status?->key !== 'approved') {
                throw ValidationException::withMessages([
                    'application' => 'Payment details can only be submitted for approved applications.',
                ]);
            }

            $this->update($id, [
                'payment_method' => $data['payment_method'],
                'payment_provider' => $data['payment_provider'] ?? null,
                'payment_account_holder' => $data['account_holder'] ?? null,
                'payment_account_number' => $data['account_number'] ?? null,
                'collection_date' => $data['collection_date'] ?? null,
                'collection_instructions' => $data['collection_instructions'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? $application->contact_phone,
            ]);

            return $this->findById($id);
        });
    }

    public function documentForDownload(
        User $user,
        int $applicationId,
        int $documentId
    ): Media
    {
        $application = $this->findById($applicationId);
        Gate::forUser($user)->authorize('view', $application);

        return $application->media()->findOrFail($documentId);
    }

    private function review(
        int $id,
        User $reviewer,
        string $status,
        ?string $note,
        ?float $approvedAmount = null
    ): FinancialAssistanceApplication {
        return DB::transaction(function () use ($id, $reviewer, $status, $note, $approvedAmount) {
            $application = $this->applicationRepository->findForUpdate($id);

            $this->ensurePending($application);

            $reviewData = [
                'status_id'   => $this->applicationRepository->statusId($status),
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ];

            if ($status === 'approved') {
                $reviewData['approved_amount'] = $approvedAmount;
            }

            $this->applicationRepository->update($id, $reviewData);

            return $this->findById($id);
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

    private function deleteStoredFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            if (! Storage::disk('private')->delete($paths)) {
                report(new RuntimeException(
                    'One or more application files could not be removed after a failed save.'
                ));
            }
        } catch (Throwable $cleanupException) {
            report($cleanupException);
        }
    }
}
