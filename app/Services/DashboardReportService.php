<?php
namespace App\Services;

use App\Models\Category;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardReportService
{
    public function __construct(
        private RoleRequestApplicationService $roleApplicationService,
        private ProjectFundTotals $fundTotals
    ) {}

    /**
     * Build the dashboard report from the records the active role may access.
     *
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        $canManageUsers            = $user->can('manage users');
        $canManageRoles            = $user->can('manage roles');
        $canManagePermissions      = $user->can('manage permissions');
        $canReviewRoleApplications = $user->can('review role applications');
        $canViewFundSummary        = $user->can('manage donations')
            || $user->can('review assistance applications');
        $canViewCategories         = $user->can('viewAny', Category::class);
        $canViewProjects           = $user->can('viewAny', Project::class);
        $pendingApplications       = collect();
        $pendingApplicationCount   = 0;

        if ($canReviewRoleApplications) {
            $applicationPage         = $this->roleApplicationService->pendingApplications();
            $pendingApplicationCount = $applicationPage->total();
            $pendingApplications     = collect($applicationPage->items());
        }

        $summaryCards = [];

        if ($canViewCategories) {
            $summaryCards[] = [
                'label' => 'Total categories',
                'value' => Category::query()->count(),
                'icon'  => 'layers',
                'tone'  => 'emerald',
            ];
            $summaryCards[] = [
                'label' => 'Active categories',
                'value' => Category::query()->whereHas('status', fn(Builder $query) => $query->where('key', 'active'))->count(),
                'icon'  => 'check-circle',
                'tone'  => 'blue',
            ];
        }

        if ($canViewProjects) {
            $summaryCards[] = [
                'label' => 'Total projects',
                'value' => Project::query()->count(),
                'icon'  => 'layout-dashboard',
                'tone'  => 'amber',
            ];
            $summaryCards[] = [
                'label' => 'Active projects',
                'value' => Project::query()->whereHas('status', fn(Builder $query) => $query->where('key', 'active'))->count(),
                'icon'  => 'check-circle',
                'tone'  => 'violet',
            ];
        }

        if ($canManageUsers) {
            $summaryCards[] = [
                'label' => 'Total users',
                'value' => User::query()->count(),
                'icon'  => 'users-round',
                'tone'  => 'emerald',
            ];
            $summaryCards[] = [
                'label' => 'Admin accounts',
                'value' => $this->adminAccountCount(),
                'icon'  => 'shield',
                'tone'  => 'blue',
            ];
        }

        if ($canManageRoles) {
            $summaryCards[] = [
                'label' => 'Roles',
                'value' => Role::query()->where('guard_name', 'web')->count(),
                'icon'  => 'shield',
                'tone'  => 'amber',
            ];
        }

        if ($canReviewRoleApplications) {
            $summaryCards[] = [
                'label' => 'Pending role applications',
                'value' => $pendingApplicationCount,
                'icon'  => 'clock-3',
                'tone'  => 'violet',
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

        return [
            'canManageUsers'            => $canManageUsers,
            'canManageRoles'            => $canManageRoles,
            'canManagePermissions'      => $canManagePermissions,
            'canReviewRoleApplications' => $canReviewRoleApplications,
            'financialSummary'          => $canViewFundSummary
                ? $this->fundTotals->globalSummary()
                : null,
            'summaryCards'              => $summaryCards,
            'pendingApplications'       => $pendingApplications,
            'pendingApplicationCount'   => $pendingApplicationCount,
            'roleOverview'              => $canManageRoles
                ? Role::query()
                ->where('guard_name', 'web')
                ->withCount('users')
                ->orderByDesc('users_count')
                ->orderBy('name')
                ->limit(4)
                ->get()
                : collect(),
            'systemOverview'            => $systemOverview,
            'recentUsers'               => $canManageUsers
                ? User::query()
                ->latest()
                ->limit(4)
                ->get(['id', 'first_name', 'middle_name', 'last_name', 'email', 'email_verified_at', 'created_at'])
                : collect(),
        ];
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
