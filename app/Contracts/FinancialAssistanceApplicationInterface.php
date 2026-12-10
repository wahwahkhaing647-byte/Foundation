<?php
namespace App\Contracts;

use App\Models\Address;
use App\Models\FinancialAssistanceApplication;
use App\Models\FinancialAssistanceApplicationDocument;
use App\Models\Project;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

interface FinancialAssistanceApplicationInterface extends BaseInterface
{
    public function transaction(Closure $callback): mixed;

    public function profileAddress(User $user): ?Address;

    public function documentCount(
        FinancialAssistanceApplication $application
    ): int;

    public function createDocument(
        FinancialAssistanceApplication $application,
        UploadedFile $file,
        int $uploadedBy
    ): FinancialAssistanceApplicationDocument;

    public function deleteDocumentFiles(array $paths): void;

    public function lockUser(int $userId): User;

    public function lockProject(int $projectId): Project;

    public function hasUnresolvedApplication(
        int $userId,
        int $projectId
    ): bool;

    public function statusId(string $key): int;

    public function getUserApplications(User $user): LengthAwarePaginator;

    public function getReviewApplications(): LengthAwarePaginator;

    public function findForUpdate(
        int $applicationId
    ): FinancialAssistanceApplication;
}
