<?php
namespace App\Repositories;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\Address;
use App\Models\FinancialAssistanceApplication;
use App\Models\FinancialAssistanceApplicationDocument;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class FinancialAssistanceApplicationRepository extends BaseRepository implements FinancialAssistanceApplicationInterface
{
    public function __construct()
    {
        parent::__construct('FinancialAssistanceApplication');
    }

    public function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function profileAddress(User $user): ?Address
    {
        return $user->addresses()
            ->with([
                'country',
                'state',
                'district',
                'township',
                'ward',
                'street',
            ])
            ->orderByDesc('is_default')
            ->latest()
            ->first();
    }

    public function documentCount(
        FinancialAssistanceApplication $application
    ): int {
        return $application->documents()->count();
    }

    public function createDocument(
        FinancialAssistanceApplication $application,
        UploadedFile $file,
        int $uploadedBy
    ): FinancialAssistanceApplicationDocument {
        $path = $file->store(
            "financial-assistance-applications/{$application->getKey()}",
            'private'
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException(
                'The supporting document could not be stored.'
            );
        }

        try {
            return $application->documents()->create([
                'file_path'         => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType() ?? 'application/octet-stream',
                'file_size'         => $file->getSize() ?? 0,
                'uploaded_by'       => $uploadedBy,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($path);

            throw $exception;
        }
    }

    public function deleteDocumentFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('private')->delete($paths);
        }
    }

    public function lockUser(int $userId): User
    {
        return User::query()
            ->whereKey($userId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function lockProject(int $projectId): Project
    {
        return Project::query()
            ->with([
                'status:id,key,is_active,master_data_category_id',
                'status.category:id,key,is_active',
                'category:id,name,status_id',
                'category.status:id,key,is_active,master_data_category_id',
                'category.status.category:id,key,is_active',
            ])
            ->whereKey($projectId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function hasUnresolvedApplication(
        int $userId,
        int $projectId
    ): bool {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('project_id', $projectId)
            ->where('status_id', $this->statusId('pending'))
            ->exists();
    }

    public function statusId(string $key): int
    {
        $id = MasterDataItem::query()
            ->where('key', $key)
            ->where('is_active', true)
            ->whereHas('category', static fn($query) => $query
                    ->where('key', 'status')
                    ->where('is_active', true))
            ->value('id');

        if (! $id) {
            throw new RuntimeException(
                "The {$key} assistance application status is not configured."
            );
        }

        return (int) $id;
    }

    public function getUserApplications(User $user): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with([
                'project:id,name,project_code',
                'status:id,label,key',
            ])
            ->where('user_id', $user->getKey())
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function getReviewApplications(): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with([
                'project:id,name,project_code',
                'user:id,first_name,middle_name,last_name,email',
                'status:id,label,key',
            ])
            ->where('status_id', $this->statusId('pending'))
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    public function findById(
        int $applicationId
    ): ?FinancialAssistanceApplication {
        return $this->model->newQuery()
            ->with([
                'project:id,name,project_code',
                'user:id,first_name,middle_name,last_name,email',
                'status:id,label,key',
                'reviewer:id,first_name,middle_name,last_name,email',
                'documents',
            ])
            ->find($applicationId);
    }

    public function findForUpdate(
        int $applicationId
    ): FinancialAssistanceApplication {
        return $this->model->newQuery()
            ->whereKey($applicationId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
