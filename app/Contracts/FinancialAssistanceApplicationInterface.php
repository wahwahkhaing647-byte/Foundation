<?php

namespace App\Contracts;

use App\Models\Address;
use App\Models\FinancialAssistanceApplication;
use App\Models\FinancialAssistanceApplicationDocument;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

interface FinancialAssistanceApplicationInterface extends BaseInterface
{
    public function createApplication(array $data): FinancialAssistanceApplication;

    public function saveApplicationAddress(
        FinancialAssistanceApplication $application,
        array $data
    ): Address;

    public function createDocument(
        FinancialAssistanceApplication $application,
        UploadedFile $file,
        int $uploadedBy
    ): FinancialAssistanceApplicationDocument;

    public function deleteDocumentFiles(array $paths): void;

    public function lockUser(int $userId): User;

    public function lockProject(int $projectId): Project;

    public function hasUnresolvedApplication(int $userId, int $projectId): bool;

    public function statusId(string $key): int;

    public function getUserApplications(User $user): LengthAwarePaginator;

    public function getReviewApplications(): LengthAwarePaginator;

    public function findById(int $applicationId): ?FinancialAssistanceApplication;

    public function findForUpdate(int $applicationId): FinancialAssistanceApplication;

    public function updateApplication(
        FinancialAssistanceApplication $application,
        array $data
    ): FinancialAssistanceApplication;
}
