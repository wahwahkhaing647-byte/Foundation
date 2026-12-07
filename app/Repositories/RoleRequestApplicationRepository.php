<?php
namespace App\Repositories;

use App\Contracts\RoleRequestApplicationInterface;
use App\Models\Document;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\RoleApplicationDetail;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class RoleRequestApplicationRepository extends BaseRepository implements RoleRequestApplicationInterface
{
    public function __construct()
    {
        parent::__construct('RoleRequestApplication');
    }

    public function create(array $data): RoleRequestApplication
    {
        return parent::create($data);
    }

    public function createDetail(
        RoleRequestApplication $application,
        array $data
    ): RoleApplicationDetail {
        return $application->detail()->create($data);
    }

    public function createDocument(
        RoleRequestApplication $application,
        int $documentTypeId,
        UploadedFile $file,
        int $uploadedBy
    ): Document {
        $path = $file->store('role-applications', 'private');

        try {
            return $application->documents()->create([
                'document_type_id'  => $documentTypeId,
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
        Storage::disk('private')->delete($paths);
    }

    public function findById(int $id): ?RoleRequestApplication
    {
        return $this->model->find($id);
    }

    public function findForUpdate(int $id): RoleRequestApplication
    {
        return $this->model
            ->newQuery()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function lockUser(int $userId): User
    {
        return User::query()
            ->whereKey($userId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function findRoleByName(string $roleName): ?Role
    {
        return Role::query()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->first();
    }

    public function getAvailableRoles(array $roleNames): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $roleNames)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function getAvailableDocumentTypes(): Collection
    {
        $categoryId = MasterDataCategory::query()
            ->where('key', 'document_type')
            ->where('is_active', true)
            ->value('id');

        if (! $categoryId) {
            return new Collection();
        }

        return MasterDataItem::query()
            ->where('master_data_category_id', $categoryId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'label']);
    }

    public function statusId(string $key): int
    {
        $category = MasterDataCategory::query()
            ->where('key', 'status')
            ->where('is_active', true)
            ->firstOrFail();

        $id = MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('key', $key)
            ->where('is_active', true)
            ->value('id');

        if (! $id) {
            throw ValidationException::withMessages([
                'status' => "The {$key} status is not configured.",
            ]);
        }

        return (int) $id;
    }

    public function updateApplication(
        RoleRequestApplication $application,
        array $data
    ): RoleRequestApplication {
        $application->update($data);

        return $application->fresh([
            'user',
            'requestedRole',
            'status',
            'reviewer',
        ]);
    }

    public function hasPendingApplication(User $user): bool
    {
        return $this->model
            ->where('user_id', $user->getKey())
            ->where('status_id', $this->statusId('pending'))
            ->exists();
    }

    public function hasRole(User $user, string $roleName): bool
    {
        return $user->hasRole($roleName);
    }

    public function getUserApplications(User $user): LengthAwarePaginator
    {
        return $this->model
            ->with(['requestedRole', 'status', 'reviewer'])
            ->with(['detail', 'documents.documentType'])
            ->where('user_id', $user->getKey())
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function getPendingApplications(): LengthAwarePaginator
    {
        return $this->model
            ->with(['user', 'requestedRole', 'status', 'detail', 'documents.documentType'])
            ->where('status_id', $this->statusId('pending'))
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }
}
