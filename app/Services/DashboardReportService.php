<?php

namespace App\Services;

use App\Models\Category;
use App\Models\FinancialAssistanceApplication;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Contracts\DonationPaymentInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Collection;

class DashboardReportService
{
    private const STAFF_PERMISSIONS = [
        'manage users',
        'manage roles',
        'manage permissions',
        'manage system permissions',
        'review role applications',
        'review assistance applications',
        'view funds',
        'verify payments',
        'manage disbursements',
        'view contact messages',
        'view activity logs',
    ];

    public function __construct(
        private RoleRequestApplicationService $roleApplicationService,
        private ProjectFundTotals $fundTotals,
        private DonationPaymentInterface $payments,
        private ActivityLogService $activityLogService,
        private ContactMessages $contactMessages
    ) {}

    /**
     * Build the dashboard report from the records the active role may access.
     *
     * @return array<string, mixed>
     */
    public function for(User $user, ?Role $activeRole = null): array
    {
        $canManageUsers = $user->can('manage users');
        $canManageRoles = $user->can('manage roles');
        $canManagePermissions = $user->can('manage permissions');
        $canReviewRoleApplications = $user->can('review role applications');
        $canViewFundSummary = $user->can('view funds');
        $canViewContactMessages = $user->can('view contact messages');
        $canViewActivityLogs = $user->can('view activity logs');
        $canViewCategories = $user->can('viewAny', Category::class);
        $canViewProjects = $user->can('viewAny', Project::class);
        $pendingApplications = collect();
        $pendingApplicationCount = 0;

        if ($canReviewRoleApplications) {
            $applicationPage = $this->roleApplicationService->pendingApplications();
            $pendingApplicationCount = $applicationPage->total();
            $pendingApplications = collect($applicationPage->items());
        }

        $summaryCards = [];

        if ($canViewCategories) {
            $summaryCards[] = [
                'label' => 'Total categories',
                'value' => Category::query()->count(),
                'icon' => 'layers',
                'tone' => 'emerald',
            ];
            $summaryCards[] = [
                'label' => 'Active categories',
                'value' => Category::query()->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))->count(),
                'icon' => 'check-circle',
                'tone' => 'blue',
            ];
        }

        if ($canViewProjects) {
            $summaryCards[] = [
                'label' => 'Total projects',
                'value' => Project::query()->count(),
                'icon' => 'layout-dashboard',
                'tone' => 'amber',
            ];
            $summaryCards[] = [
                'label' => 'Active projects',
                'value' => Project::query()->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))->count(),
                'icon' => 'check-circle',
                'tone' => 'violet',
            ];
        }

        if ($canManageUsers) {
            $summaryCards[] = [
                'label' => 'Total users',
                'value' => User::query()->count(),
                'icon' => 'users-round',
                'tone' => 'emerald',
            ];
            $summaryCards[] = [
                'label' => 'Admin accounts',
                'value' => $this->adminAccountCount(),
                'icon' => 'shield',
                'tone' => 'blue',
            ];
        }

        if ($canManageRoles) {
            $summaryCards[] = [
                'label' => 'Roles',
                'value' => Role::query()->where('guard_name', 'web')->count(),
                'icon' => 'shield',
                'tone' => 'amber',
            ];
        }

        if ($canReviewRoleApplications) {
            $summaryCards[] = [
                'label' => 'Pending role applications',
                'value' => $pendingApplicationCount,
                'icon' => 'clock-3',
                'tone' => 'violet',
            ];
        }

        $systemOverview = [];

        if ($canManageUsers) {
            $systemOverview[] = [
                'label' => 'Verified accounts',
                'value' => User::query()->whereNotNull('email_verified_at')->count(),
            ];
        }

        if ($canManageRoles) {
            $systemOverview[] = [
                'label' => 'Roles',
                'value' => Role::query()->where('guard_name', 'web')->count(),
            ];
        }

        if ($canManagePermissions) {
            $systemOverview[] = [
                'label' => 'Permissions',
                'value' => Permission::query()->where('guard_name', 'web')->count(),
            ];
        }

        $fundManagerDashboard = $activeRole?->name === 'fund-manager'
            ? $this->fundManagerDashboard(
                $user,
                $canViewProjects,
                $canViewCategories
            )
            : null;
        $staffPermissions = self::STAFF_PERMISSIONS;

        return [
            'canManageUsers' => $canManageUsers,
            'canManageRoles' => $canManageRoles,
            'canManagePermissions' => $canManagePermissions,
            'canReviewRoleApplications' => $canReviewRoleApplications,
            'canViewProjects' => $canViewProjects,
            'canViewFunds' => $canViewFundSummary,
            'canViewContactMessages' => $canViewContactMessages,
            'canViewActivityLogs' => $canViewActivityLogs,
            'fundManagerDashboard' => $fundManagerDashboard,
            'summaryCards' => $summaryCards,
            'pendingApplications' => $pendingApplications,
            'pendingApplicationCount' => $pendingApplicationCount,
            'contactMessagesAwaitingReview' => $canViewContactMessages
                ? $this->contactMessages->awaitingReviewCount()
                : null,
            'recentAdministrativeActivities' => $canViewActivityLogs
                ? $this->activityLogService->paginate(['per_page' => 10])->getCollection()->take(5)->values()
                : collect(),
            'roleOverview' => $canManageRoles
                ? Role::query()
                    ->where('guard_name', 'web')
                    ->whereHas('permissions', static fn (Builder $permissions): Builder => $permissions
                        ->where('permissions.guard_name', 'web')
                        ->whereIn('permissions.name', $staffPermissions))
                    ->withCount('users')
                    ->orderByDesc('users_count')
                    ->orderBy('name')
                    ->limit(4)
                    ->get()
                : collect(),
            'systemOverview' => $systemOverview,
            'recentUsers' => $canManageUsers
                ? User::query()
                    ->with(['roles' => static fn (MorphToMany $roles): MorphToMany => $roles
                        ->where('guard_name', 'web')])
                    ->latest()
                    ->limit(4)
                    ->get(['id', 'first_name', 'middle_name', 'last_name', 'email', 'email_verified_at', 'created_at'])
                : collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fundOverviewFor(User $user): array
    {
        Gate::forUser($user)->authorize('view funds');

        $canViewProjects = Gate::forUser($user)->allows('viewAny', Project::class);

        return [
            'financialSummary' => $this->fundTotals->globalSummary(),
            'financialTrend' => $this->financialTrend(),
            'fundOverviewProjects' => $canViewProjects ? $this->projectFundOverview() : [],
            'canViewProjects' => $canViewProjects,
        ];
    }

    /**
     * @return array<int, array{label: string, income: float, outflow: float}>
     */
    private function financialTrend(): array
    {
        $trendStart = now()->startOfMonth()->subMonths(3);
        $trendEnd = now();
        $incomeByMonth = $this->payments->verifiedDonationsBetween($trendStart, $trendEnd)
            ->get(['donations.id', 'donations.amount'])
            ->groupBy(static fn ($donation): string => $donation->payments->first()?->verified_at?->format('Y-m') ?? 'unknown')
            ->map(static fn (Collection $donations): float => (float) $donations->sum(
                static fn ($donation): string|float => $donation->payments->first()?->project_fund_amount
                    ?? $donation->payments->first()?->amount
                    ?? 0
            ));
        $outflowByMonth = FinancialAssistanceApplication::query()
            ->whereKeyNot(1)
            ->whereHas('disbursement', static fn (Builder $disbursement): Builder => $disbursement
                ->where('disbursed_at', '>=', $trendStart)
                ->where('disbursed_at', '<=', $trendEnd))
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', 'approved')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')))
            ->with('disbursement:id,financial_assistance_application_id,disbursed_at')
            ->get(['id', 'approved_amount'])
            ->groupBy(static fn ($application): string => $application->disbursement?->disbursed_at?->format('Y-m') ?? 'unknown')
            ->map(static fn (Collection $applications): float => (float) $applications->sum('approved_amount'));

        return collect(range(0, 3))
            ->map(static function (int $monthOffset) use ($trendStart, $incomeByMonth, $outflowByMonth): array {
                $month = $trendStart->copy()->addMonths($monthOffset);

                return [
                    'label' => $month->format('M'),
                    'income' => (float) $incomeByMonth->get($month->format('Y-m'), 0),
                    'outflow' => (float) $outflowByMonth->get($month->format('Y-m'), 0),
                ];
            })
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function fundManagerDashboard(
        User $user,
        bool $canViewProjects,
        bool $canViewCategories
    ): array {
        $canViewDonationActivity = $user->can('view payments')
            || $user->can('view donation reports');
        $canViewAssistanceActivity = $user->can('review assistance applications')
            || $user->can('view assistance reports');
        $applicationStatusConstraint = static fn (Builder $status): Builder => $status
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'financial-assistance-application-status'));

        $projectCounts = [];

        if ($canViewAssistanceActivity) {
            $projectCounts['financialAssistanceApplications as assistance_applications_count'] = static fn (Builder $applications): Builder => $applications
                ->whereHas('status', $applicationStatusConstraint);
        }

        if ($canViewDonationActivity) {
            $verifiedDonationIds = $this->payments
                ->verifiedDonationsBetween(null, null)
                ->select('donations.id');
            $projectCounts['donations as verified_donations_count'] = static fn (Builder $donations): Builder => $donations
                ->whereIn('donations.id', $verifiedDonationIds);
        }

        $projects = $canViewProjects
            ? Project::query()
                ->with('status:id,key,value,label')
                ->withCount($projectCounts)
                ->orderBy('name')
                ->get(['id', 'name', 'status_id', 'created_at'])
            : collect();
        $projectOverview = $this->projectStatusSummary($projects);
        $totalProjects = $projectOverview['total_projects'];

        $activityCounts = $this->dashboardActivityCounts(
            $canViewCategories,
            $canViewAssistanceActivity,
            $applicationStatusConstraint
        );
        $quickStats = $this->quickStats(
            $canViewProjects,
            $canViewCategories,
            $canViewAssistanceActivity,
            $totalProjects,
            $activityCounts['category_count'],
            $activityCounts['application_count'],
            $activityCounts['pending_approval_count']
        );

        $projectInitiatives = $this->projectInitiatives(
            $projects,
            $canViewDonationActivity,
            $canViewAssistanceActivity
        );

        return [
            'can_view_projects' => $canViewProjects,
            'can_view_categories' => $canViewCategories,
            'can_view_donations' => $canViewDonationActivity,
            'can_view_assistance' => $canViewAssistanceActivity,
            'total_projects' => $totalProjects,
            'active_projects' => $projectOverview['active_projects'],
            'pending_projects' => $projectOverview['pending_projects'],
            'new_projects_this_month' => $projectOverview['new_projects_this_month'],
            'active_percent' => $projectOverview['active_percent'],
            'project_statuses' => $projectOverview['project_statuses'],
            'project_status_gradient' => $projectOverview['project_status_gradient'],
            'quick_stats' => $quickStats,
            'project_initiatives' => $projectInitiatives,
        ];
    }

    /**
     * @return array{category_count: int|null, application_count: int|null, pending_approval_count: int|null}
     */
    private function dashboardActivityCounts(
        bool $canViewCategories,
        bool $canViewAssistanceActivity,
        \Closure $applicationStatusConstraint
    ): array {
        return [
            'category_count' => $canViewCategories
                ? Category::query()->count()
                : null,
            'application_count' => $canViewAssistanceActivity
                ? FinancialAssistanceApplication::query()
                    ->whereHas('status', $applicationStatusConstraint)
                    ->count()
                : null,
            'pending_approval_count' => $canViewAssistanceActivity
                ? FinancialAssistanceApplication::query()
                    ->whereHas('status', static fn (Builder $status): Builder => $status
                        ->where('key', 'pending')
                        ->whereHas('category', static fn (Builder $category): Builder => $category
                            ->where('key', 'financial-assistance-application-status')))
                    ->count()
                : null,
        ];
    }

    /**
     * @return array<int, array{label: string, value: int|null, color: string, percent: int}>
     */
    private function quickStats(
        bool $canViewProjects,
        bool $canViewCategories,
        bool $canViewAssistanceActivity,
        int $totalProjects,
        ?int $categoryCount,
        ?int $applicationCount,
        ?int $pendingApprovalCount
    ): array {
        $stats = array_values(array_filter([
            $canViewProjects ? [
                'label' => 'Projects',
                'value' => $totalProjects,
                'color' => 'bg-emerald-500',
            ] : null,
            $canViewCategories ? [
                'label' => 'Categories',
                'value' => $categoryCount,
                'color' => 'bg-sky-600',
            ] : null,
            $canViewAssistanceActivity ? [
                'label' => 'Assistance Applications',
                'value' => $applicationCount,
                'color' => 'bg-sky-600',
            ] : null,
            $canViewAssistanceActivity ? [
                'label' => 'Pending Approvals',
                'value' => $pendingApprovalCount,
                'color' => 'bg-slate-400',
            ] : null,
        ]));
        $largestStat = max(array_column($stats, 'value') ?: [1]);

        return array_map(static function (array $stat) use ($largestStat): array {
            $stat['percent'] = $largestStat > 0
                ? (int) round($stat['value'] / $largestStat * 100)
                : 0;

            return $stat;
        }, $stats);
    }

    /**
     * @return array{total_projects: int, active_projects: int, pending_projects: int, new_projects_this_month: int, active_percent: float, project_statuses: array<int, array<string, mixed>>, project_status_gradient: string}
     */
    private function projectStatusSummary(Collection $projects): array
    {
        $totalProjects = $projects->count();
        $statusGroups = $projects->groupBy(
            static fn (Project $project): string => $project->status?->key ?? 'unknown'
        );
        $statusColors = [
            'active' => '#10b981',
            'pending' => '#f4b41a',
            'inactive' => '#64748b',
            'approved' => '#0ea5e9',
            'rejected' => '#ef4444',
            'archived' => '#8b5cf6',
        ];
        $statusOrder = [
            'active' => 0,
            'pending' => 1,
            'inactive' => 2,
            'approved' => 3,
            'rejected' => 4,
            'archived' => 5,
        ];
        $statuses = $statusGroups
            ->map(static function (Collection $statusProjects, string $key) use ($statusColors, $totalProjects): array {
                $status = $statusProjects->first()?->status;

                return [
                    'key' => $key,
                    'label' => $status?->label ?: $status?->value ?: ucfirst($key),
                    'count' => $statusProjects->count(),
                    'percent' => $totalProjects > 0
                        ? round($statusProjects->count() / $totalProjects * 100, 1)
                        : 0,
                    'color' => $statusColors[$key] ?? '#94a3b8',
                ];
            })
            ->sortBy(static fn (array $status): int => $statusOrder[$status['key']] ?? 99)
            ->values()
            ->all();
        $gradientStops = [];
        $gradientStart = 0.0;

        foreach ($statuses as $index => $status) {
            $gradientEnd = $index === \count($statuses) - 1
                ? 100
                : $gradientStart + ($totalProjects > 0 ? $status['count'] / $totalProjects * 100 : 0);
            $gradientStops[] = "{$status['color']} {$gradientStart}% {$gradientEnd}%";
            $gradientStart = $gradientEnd;
        }

        $activeProjects = $statusGroups->get('active', collect())->count();

        return [
            'total_projects' => $totalProjects,
            'active_projects' => $activeProjects,
            'pending_projects' => $statusGroups->get('pending', collect())->count(),
            'new_projects_this_month' => $projects
                ->filter(static fn (Project $project): bool => data_get($project, 'created_at')?->isSameMonth(now()) ?? false)
                ->count(),
            'active_percent' => $totalProjects > 0
                ? round($activeProjects / $totalProjects * 100, 1)
                : 0,
            'project_statuses' => $statuses,
            'project_status_gradient' => $gradientStops === []
                ? 'conic-gradient(#e2e8f0 0% 100%)'
                : 'conic-gradient('.implode(', ', $gradientStops).')',
        ];
    }

    /**
     * @param Collection<int, Project> $projects
     * @return array<int, array<string, mixed>>
     */
    private function projectInitiatives(
        Collection $projects,
        bool $canViewDonationActivity,
        bool $canViewAssistanceActivity
    ): array {
        return $projects->map(static function (Project $project) use (
            $canViewDonationActivity,
            $canViewAssistanceActivity
        ): array {
                $status = $project->status;

                return [
                    'name' => $project->name,
                    'status_key' => $status?->key ?? 'unknown',
                    'status_label' => $status?->label ?: $status?->value ?: 'Unknown',
                    'donation_count' => $canViewDonationActivity
                        ? (int) data_get($project, 'verified_donations_count', 0)
                        : null,
                    'application_count' => $canViewAssistanceActivity
                        ? (int) data_get($project, 'assistance_applications_count', 0)
                        : null,
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{name: string, donation_amount: string, paid_assistance: string, reserved_assistance: string, available_balance: string}>
     */
    private function projectFundOverview(): array
    {
        $projects = Project::query()
            ->orderBy('name')
            ->get(['id', 'name']);
        $projectFunds = $this->fundTotals->financialSummariesByProjectIds(
            $projects->pluck('id')->all()
        );

        return $projects
            ->map(static function (Project $project) use ($projectFunds): array {
                $fundSummary = $projectFunds->get((int) $project->getKey(), [
                    'income' => '0.00',
                    'paid_assistance' => '0.00',
                    'reserved_assistance' => '0.00',
                    'available_balance' => '0.00',
                ]);

                return [
                    'name' => $project->name,
                    'donation_amount' => $fundSummary['income'],
                    'paid_assistance' => $fundSummary['paid_assistance'],
                    'reserved_assistance' => $fundSummary['reserved_assistance'],
                    'available_balance' => $fundSummary['available_balance'],
                ];
            })
            ->all();
    }

    private function adminAccountCount(): int
    {
        $adminPermissions = [
            'manage users',
            'manage roles',
            'manage permissions',
            'manage system permissions',
            'review role applications',
            'review assistance applications',
        ];

        return User::query()
            ->where(function (Builder $query) use ($adminPermissions): void {
                $query->whereHas('roles.permissions', function (Builder $permissions) use ($adminPermissions): void {
                    $permissions
                        ->where('permissions.guard_name', 'web')
                        ->whereIn('permissions.name', $adminPermissions);
                })->orWhereHas('permissions', function (Builder $permissions) use ($adminPermissions): void {
                    $permissions
                        ->where('permissions.guard_name', 'web')
                        ->whereIn('permissions.name', $adminPermissions);
                });
            })
            ->distinct()
            ->count('users.id');
    }
}
