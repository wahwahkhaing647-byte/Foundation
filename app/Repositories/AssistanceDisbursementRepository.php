<?php

namespace App\Repositories;

use App\Contracts\AssistanceDisbursementInterface;
use App\Models\AssistanceDisbursement;
use App\Models\FinancialAssistanceApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class AssistanceDisbursementRepository extends BaseRepository implements AssistanceDisbursementInterface
{
    public function __construct()
    {
        parent::__construct('FinancialAssistanceApplication');
    }

    public function getDisbursements(array $filters = []): LengthAwarePaginator
    {
        return $this->disbursementsQuery($filters)
            ->with($this->disbursementEagerLoads('disbursement_index'))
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
            ->selectRaw('SUM(CASE WHEN payout.disbursed_at IS NOT NULL THEN 1 ELSE 0 END) as paid_count')
            ->first();

        return [
            'awaiting_count' => (int) $summary->awaiting_count,
            'paid_count' => (int) $summary->paid_count,
        ];
    }

    public function findForDisbursement(int $id): FinancialAssistanceApplication
    {
        return $this->approvedDisbursementsQuery()
            ->with($this->disbursementEagerLoads('disbursement_detail'))
            ->whereKey($id)
            ->firstOrFail();
    }

    public function lockForApplication(
        FinancialAssistanceApplication $application
    ): ?AssistanceDisbursement {
        return $application->disbursement()
            ->lockForUpdate()
            ->first();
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

    private function perPage(): int
    {
        $options = config('pagination.options');
        $perPage = request()->integer('per_page');

        return in_array($perPage, $options, true)
            ? $perPage
            : config('pagination.default');
    }

    private function disbursementEagerLoads(string $context): array
    {
        return config('eager.contexts.'.FinancialAssistanceApplication::class.'.'.$context, []);
    }
}
