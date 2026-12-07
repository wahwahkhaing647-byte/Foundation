<?php
namespace App\Contracts;

use App\Models\Document;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\RoleApplicationDetail;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

interface RoleRequestApplicationInterface extends BaseInterface
{
    public function create(array $data): RoleRequestApplication;

    public function createDetail(
        RoleRequestApplication $application,
        array $data
    ): RoleApplicationDetail;

    public function createDocument(
        RoleRequestApplication $application,
        int $documentTypeId,
        UploadedFile $file,
        int $uploadedBy
    ): Document;

    public function deleteDocumentFiles(array $paths): void;

    public function findById(int $id): ?RoleRequestApplication;

    public function findForUpdate(int $id): RoleRequestApplication;

    public function lockUser(int $userId): User;

    public function findRoleByName(string $roleName): ?Role;

    public function getAvailableRoles(array $roleNames): Collection;

    public function getAvailableDocumentTypes(): Collection;

    public function statusId(string $key): int;

    public function updateApplication(
        RoleRequestApplication $application,
        array $data
    ): RoleRequestApplication;

    public function hasPendingApplication(User $user): bool;

    public function hasRole(User $user, string $roleName): bool;

    public function getUserApplications(User $user): LengthAwarePaginator;

    public function getPendingApplications(): LengthAwarePaginator;
}
