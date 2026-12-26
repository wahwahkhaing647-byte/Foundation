<?php

namespace App\Services;

use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectCompletionService
{
    public function __construct(
        private readonly ProjectFundTotals $fundTotals,
        private readonly ActivityLogService $activityLogs
    ) {}

    public function review(Project $project, User $admin): array
    {
        Gate::forUser($admin)->authorize('complete', $project);

        return $this->reviewData(
            Project::query()->with(['status', 'category'])->findOrFail($project->getKey())
        );
    }

    public function complete(Project $project, User $admin, array $confirmation): Project
    {
        Gate::forUser($admin)->authorize('complete', $project);

        foreach ([
            'activities_finished' => 'Confirm that project activities have finished.',
            'financial_records_checked' => 'Confirm that financial records and fund totals have been checked.',
            'confirm_completion' => 'Explicitly confirm project completion.',
        ] as $field => $message) {
            if (($confirmation[$field] ?? false) !== true) {
                throw ValidationException::withMessages([$field => $message]);
            }
        }

        return DB::transaction(function () use ($project, $admin): Project {
            $lockedProject = Project::query()
                ->with('status.category')
                ->lockForUpdate()
                ->findOrFail($project->getKey());
            Gate::forUser($admin)->authorize('complete', $lockedProject);

            if ($lockedProject->isCompleted()) {
                throw ValidationException::withMessages([
                    'project' => 'This project has already been completed.',
                ]);
            }

            if ($lockedProject->status?->key !== 'active') {
                throw ValidationException::withMessages([
                    'project' => 'Only ongoing projects can be completed.',
                ]);
            }

            $review = $this->reviewData($lockedProject);
            $blockers = [];

            if ($review['pending_applications_count'] > 0) {
                $blockers[] = 'Resolve all pending applications before completing the project.';
            }
            if ($review['approved_unpaid_applications_count'] > 0) {
                $blockers[] = 'Pay all approved applications before completing the project.';
            }
            if ($review['unresolved_disbursements_count'] > 0) {
                $blockers[] = 'Resolve all outstanding disbursements before completing the project.';
            }

            if ($blockers !== []) {
                throw ValidationException::withMessages(['project' => $blockers]);
            }

            $inactiveStatusId = MasterDataItem::query()
                ->where('key', 'inactive')
                ->whereHas('category', static fn (Builder $query): Builder => $query
                    ->where('key', 'project-status'))
                ->value('id');

            if ($inactiveStatusId === null) {
                throw new \RuntimeException('The inactive project status is not configured.');
            }

            $lockedProject->forceFill([
                'status_id' => $inactiveStatusId,
                'completed_at' => now(),
                'completed_by' => $admin->getKey(),
                'completion_balance' => $review['fund_totals']['available_balance'],
            ])->save();

            $this->activityLogs->record(
                'Completed',
                'Project',
                'Project completion confirmed after financial review.',
                $lockedProject,
                [
                    'completion_balance' => $review['fund_totals']['available_balance'],
                    'verified_project_fund' => $review['fund_totals']['income'],
                    'paid_disbursements' => $review['fund_totals']['paid_assistance'],
                    'approved_unpaid_amount' => $review['fund_totals']['awaiting_payment'],
                    'activities_finished' => true,
                    'financial_records_checked' => true,
                    'completion_confirmed' => true,
                ],
                $admin
            );

            return $lockedProject->refresh()->load(['status', 'completer']);
        });
    }

    private function reviewData(Project $project): array
    {
        $fundTotals = $this->fundTotals->summary($project);
        $applications = $project->financialAssistanceApplications();
        $pendingCount = (clone $applications)
            ->whereHas('status', static fn (Builder $query): Builder => $query
                ->where('key', 'pending')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')))
            ->count();
        $approvedUnpaidCount = (clone $applications)
            ->whereHas('status', static fn (Builder $query): Builder => $query
                ->where('key', 'approved')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')))
            ->whereDoesntHave('disbursement', static fn (Builder $query): Builder => $query
                ->whereNotNull('disbursed_at'))
            ->count();
        $unresolvedDisbursementsCount = $approvedUnpaidCount;

        return [
            'project' => $project,
            'fund_totals' => $fundTotals,
            'pending_applications_count' => $pendingCount,
            'approved_unpaid_applications_count' => $approvedUnpaidCount,
            'unresolved_disbursements_count' => $unresolvedDisbursementsCount,
            'checklist' => [
                [
                    'label' => 'Project activities have finished',
                    'passes' => false,
                    'detail' => 'Confirm this before closing the project.',
                ],
                [
                    'label' => 'No pending applications remain',
                    'passes' => $pendingCount === 0,
                    'detail' => "{$pendingCount} pending application(s) require resolution.",
                ],
                [
                    'label' => 'No approved but unpaid applications remain',
                    'passes' => $approvedUnpaidCount === 0,
                    'detail' => "{$approvedUnpaidCount} approved application(s) are unpaid.",
                ],
                [
                    'label' => 'All required disbursements are resolved',
                    'passes' => $unresolvedDisbursementsCount === 0,
                    'detail' => "{$unresolvedDisbursementsCount} disbursement(s) remain unresolved.",
                ],
                [
                    'label' => 'Financial records and fund totals have been checked',
                    'passes' => false,
                    'detail' => 'Confirm the displayed financial totals have been reviewed.',
                ],
                [
                    'label' => 'Remaining balance is calculated and will be recorded',
                    'passes' => true,
                    'detail' => 'The balance is preserved in the project financial history.',
                ],
                [
                    'label' => 'Project completion is explicitly confirmed',
                    'passes' => false,
                    'detail' => 'Completion closes donations and applications for this project.',
                ],
            ],
        ];
    }
}
