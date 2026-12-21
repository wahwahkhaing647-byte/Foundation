<?php
namespace App\Repositories;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\Address;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

class FinancialAssistanceApplicationRepository extends BaseRepository implements FinancialAssistanceApplicationInterface
{
    public function __construct()
    {
        parent::__construct('FinancialAssistanceApplication');
    }

    private function perPage(): int
    {
        $options = config('pagination.options');

        $perPage = request()->integer('per_page');

        return in_array($perPage, $options, true)
            ? $perPage
            : config('pagination.default');
    }

    public function getUserApplications(User $user): LengthAwarePaginator
    {
        return $this->model->where('user_id', $user->id)
            ->latest()
            ->paginate($this->perPage())
            ->withQueryString();
    }

    public function getReviewApplications(array $filters = []): LengthAwarePaginator
    {
        return $this->reviewApplicationsQuery($filters)
            ->latest()
            ->paginate($this->perPage())
            ->withQueryString();
    }

    public function reviewApplicationsExportQuery(array $filters = []): Builder
    {
        return $this->reviewApplicationsQuery($filters)
            ->orderBy('financial_assistance_applications.id');
    }

    public function reviewApplicationsSummary(): array
    {
        $summary = FinancialAssistanceApplication::query()
            ->join(
                'master_data_items as application_status',
                'application_status.id',
                '=',
                'financial_assistance_applications.status_id'
            )
            ->join(
                'master_data_categories as application_status_category',
                'application_status_category.id',
                '=',
                'application_status.master_data_category_id'
            )
            ->where('application_status_category.key', 'financial-assistance-application-status')
            ->selectRaw('COUNT(financial_assistance_applications.id) as total')
            ->selectRaw('COALESCE(SUM(financial_assistance_applications.requested_amount), 0) as requested')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN application_status.key = ? THEN financial_assistance_applications.approved_amount ELSE 0 END), 0) as approved',
                ['approved']
            )
            ->selectRaw('SUM(CASE WHEN application_status.key = ? THEN 1 ELSE 0 END) as approved_count', ['approved'])
            ->selectRaw('SUM(CASE WHEN application_status.key = ? THEN 1 ELSE 0 END) as pending_count', ['pending'])
            ->selectRaw('SUM(CASE WHEN application_status.key = ? THEN 1 ELSE 0 END) as rejected_count', ['rejected'])
            ->first();

        return [
            'total' => (int) $summary->total,
            'requested' => (float) $summary->requested,
            'approved' => (float) $summary->approved,
            'approved_count' => (int) $summary->approved_count,
            'pending_count' => (int) $summary->pending_count,
            'rejected_count' => (int) $summary->rejected_count,
        ];
    }

    public function getDisbursements(array $filters = []): LengthAwarePaginator
    {
        $query = $this->disbursementsQuery($filters)
            ->with([
                'project:id,name,project_code',
                'user:id,first_name,middle_name,last_name,email',
                'status:id,master_data_category_id,key,value,label',
                'disbursement:id,financial_assistance_application_id,payment_method,payment_provider,disbursed_at',
            ]);

        return $query
            ->latest('reviewed_at')
            ->orderByDesc('id')
            ->paginate($this->perPage())
            ->withQueryString();
    }

    public function disbursementSummary(): array
    {
        $summary = $this->approvedDisbursementsQuery()
            ->leftJoin(
                'assistance_disbursements as payout',
                'payout.financial_assistance_application_id',
                '=',
                'financial_assistance_applications.id'
            )
            ->selectRaw('SUM(CASE WHEN payout.disbursed_at IS NULL THEN 1 ELSE 0 END) as awaiting_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN payout.disbursed_at IS NULL THEN financial_assistance_applications.approved_amount ELSE 0 END), 0) as awaiting_amount')
            ->selectRaw('SUM(CASE WHEN payout.disbursed_at IS NOT NULL THEN 1 ELSE 0 END) as paid_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN payout.disbursed_at IS NOT NULL THEN financial_assistance_applications.approved_amount ELSE 0 END), 0) as paid_amount')
            ->first();

        return [
            'awaiting_count' => (int) $summary->awaiting_count,
            'awaiting_amount' => (float) $summary->awaiting_amount,
            'paid_count' => (int) $summary->paid_count,
            'paid_amount' => (float) $summary->paid_amount,
        ];
    }

    public function findForDisbursement(int $id): FinancialAssistanceApplication
    {
        return $this->approvedDisbursementsQuery()
            ->with([
                'project:id,name,project_code',
                'user:id,first_name,middle_name,last_name,email',
                'status:id,master_data_category_id,key,value,label',
                'reviewer:id,first_name,middle_name,last_name,email',
                'disbursement',
                'disbursement.disburser:id,first_name,middle_name,last_name,email',
            ])
            ->whereKey($id)
            ->firstOrFail();
    }

    private function disbursementsQuery(array $filters): Builder
    {
        $query = $this->approvedDisbursementsQuery();

        if (($filters['status'] ?? '') === 'awaiting') {
            $query->whereDoesntHave('disbursement', static fn (Builder $disbursement): Builder => $disbursement
                ->whereNotNull('disbursed_at'));
        } elseif (($filters['status'] ?? '') === 'paid') {
            $query->whereHas('disbursement', static fn (Builder $disbursement): Builder => $disbursement
                ->whereNotNull('disbursed_at'));
        }

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(static function (Builder $query) use ($search): void {
                if (ctype_digit($search)) {
                    $query->where('financial_assistance_applications.id', (int) $search);
                }

                $query->orWhere('contact_phone', 'like', "%{$search}%")
                    ->orWhereHas('user', static fn (Builder $user): Builder => $user
                        ->where('email', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('middle_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('project', static fn (Builder $project): Builder => $project
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('project_code', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    private function approvedDisbursementsQuery(): Builder
    {
        return $this->model->newQuery()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', 'approved')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')));
    }

    public function projectsForReview(): Collection
    {
        return Project::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function reviewApplicationsQuery(array $filters): Builder
    {
        $query = $this->model->newQuery()->with([
            'project:id,name,project_code,category_id',
            'project.category:id,name',
            'user:id,first_name,middle_name,last_name,email',
            'status:id,master_data_category_id,key,value,label',
        ]);

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(static function (Builder $query) use ($search): void {
                if (ctype_digit($search)) {
                    $query->where('financial_assistance_applications.id', (int) $search);
                }

                $query->orWhere('contact_phone', 'like', "%{$search}%")
                    ->orWhereHas('user', static function (Builder $user) use ($search): void {
                        $user->where(static function (Builder $identity) use ($search): void {
                            $identity->where('email', 'like', "%{$search}%")
                                ->orWhere(static function (Builder $name) use ($search): void {
                                    foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
                                        $name->where(static fn (Builder $part): Builder => $part
                                            ->where('first_name', 'like', "%{$term}%")
                                            ->orWhere('middle_name', 'like', "%{$term}%")
                                            ->orWhere('last_name', 'like', "%{$term}%"));
                                    }
                                });
                        });
                    })
                    ->orWhereHas('project', static fn (Builder $project): Builder => $project
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('project_code', 'like', "%{$search}%"));
            });
        }

        if (filled($filters['status'] ?? null)) {
            $query->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', $filters['status'])
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')));
        }

        if (filled($filters['project_id'] ?? null)) {
            $query->where('project_id', (int) $filters['project_id']);
        }

        return $query;
    }

    public function lockUser(int $userId): void
    {
        User::whereKey($userId)->lockForUpdate()->firstOrFail();
    }

    public function lockProject(int $projectId): Project
    {
        return Project::with([
            'status.category',
            'category.status.category',
        ])->lockForUpdate()->findOrFail($projectId);
    }

    public function hasUnresolvedApplication(int $userId, int $projectId): bool
    {
        return $this->model
            ->where('user_id', $userId)
            ->where('project_id', $projectId)
            ->whereHas('status', fn($query) => $query->where('key', '!=', 'rejected'))
            ->exists();
    }

    public function findForUpdate(int $id): FinancialAssistanceApplication
    {
        return $this->model->with('status')
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function profileAddress(User $user): ?Address
    {
        return $user->addresses()
            ->with(['country', 'state', 'district', 'township', 'ward', 'street'])
            ->orderByDesc('is_default')
            ->latest()
            ->first();
    }

    public function statusId(string $key): int
    {
        return MasterDataItem::whereHas('category', fn($query) =>
            $query->where('key', 'financial-assistance-application-status')
        )->where('key', $key)->value('id') ?? throw new ModelNotFoundException('Application status not found.');
    }

    public function isPending(FinancialAssistanceApplication $application): bool
    {
        return MasterDataItem::whereKey($application->status_id)
            ->where('key', 'pending')
            ->whereHas('category', fn($query) =>
                $query->where('key', 'financial-assistance-application-status')
            )
            ->exists();
    }

    public function approvedAmountForProject(int $projectId): int|float|string
    {
        return $this->sumForProjectByStatus($projectId, 'approved', 'approved_amount');
    }

    public function approvedAmountsByProjectIds(array $projectIds): Collection
    {
        if ($projectIds === []) {
            return collect();
        }

        return $this->applicationAmountsQuery('approved', 'approved_amount')
            ->whereIn('project_id', $projectIds)
            ->select('project_id')
            ->selectRaw('SUM(approved_amount) as approved_amount')
            ->groupBy('project_id')
            ->get();
    }

    public function paidApprovedAmountsByProjectIds(array $projectIds): Collection
    {
        if ($projectIds === []) {
            return collect();
        }

        return $this->applicationAmountsQuery('approved', 'approved_amount', true)
            ->whereIn('project_id', $projectIds)
            ->select('project_id')
            ->selectRaw('SUM(approved_amount) as paid_amount')
            ->groupBy('project_id')
            ->get();
    }

    public function paidApprovedAmountForProject(int $projectId): int|float|string
    {
        return $this->sumForProjectByStatus($projectId, 'approved', 'approved_amount', true);
    }

    public function approvedAmountAcrossProjects(array $filters = []): int|float|string
    {
        return $this->sumForProjectByStatus(null, 'approved', 'approved_amount', false, $filters);
    }

    public function paidApprovedAmountAcrossProjects(array $filters = []): int|float|string
    {
        return $this->sumForProjectByStatus(null, 'approved', 'approved_amount', true, $filters);
    }

    public function pendingRequestedAmountForProject(int $projectId): int|float|string
    {
        return $this->sumForProjectByStatus($projectId, 'pending', 'requested_amount');
    }

    private function sumForProjectByStatus(
        ?int $projectId,
        string $status,
        string $amountColumn,
        bool $paidOnly = false,
        array $filters = []
    ): int|float|string {
        $query = $this->applicationAmountsQuery($status, $amountColumn, $paidOnly, $filters);

        if ($projectId !== null) {
            $query->where('project_id', $projectId);
        }

        return $query->sum($amountColumn);
    }

    private function applicationAmountsQuery(
        string $status,
        string $amountColumn,
        bool $paidOnly = false,
        array $filters = []
    ): Builder {
        $query = $this->model->newQuery()
            ->whereNotNull($amountColumn)
            ->whereHas('status', static fn (Builder $query) => $query
                ->where('key', $status)
                ->whereHas('category', static fn (Builder $category) => $category
                    ->where('key', 'financial-assistance-application-status')));

        if (filled($filters['from_date'] ?? null)) {
            if ($paidOnly) {
                $query->whereHas('disbursement', static fn (Builder $disbursement): Builder => $disbursement
                    ->whereDate('disbursed_at', '>=', $filters['from_date']));
            } else {
                $query->whereDate('created_at', '>=', $filters['from_date']);
            }
        }

        if (filled($filters['to_date'] ?? null)) {
            if ($paidOnly) {
                $query->whereHas('disbursement', static fn (Builder $disbursement): Builder => $disbursement
                    ->whereDate('disbursed_at', '<=', $filters['to_date']));
            } else {
                $query->whereDate('created_at', '<=', $filters['to_date']);
            }
        }

        if ($paidOnly) {
            $query->whereHas('disbursement', static fn (Builder $disbursement): Builder => $disbursement
                ->whereNotNull('disbursed_at'));
        }

        return $query;
    }
}
