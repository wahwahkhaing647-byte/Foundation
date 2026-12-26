<?php
namespace App\Providers;

use App\Models\Category;
use App\Models\ClientProfile;
use App\Models\CommonTable;
use App\Models\ContactMessage;
use App\Models\FinancialAssistanceApplication;
use App\Models\GeneralSupportSetting;
use App\Models\Donation;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Organization;
use App\Models\OperatingExpense;
use App\Models\Permission;
use App\Models\Project;
use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\ClientProfilePolicy;
use App\Policies\CommonTablePolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\FinancialAssistanceApplicationPolicy;
use App\Policies\GeneralSupportSettingPolicy;
use App\Policies\DonationPolicy;
use App\Policies\MasterDataCategoryPolicy;
use App\Policies\MasterDataItemPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\OperatingExpensePolicy;
use App\Policies\PermissionPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\RolePolicy;
use App\Policies\RoleRequestApplicationPolicy;
use App\Policies\UserPolicy;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class               => UserPolicy::class,
        Role::class               => RolePolicy::class,
        RoleRequestApplication::class => RoleRequestApplicationPolicy::class,
        Category::class           => CategoryPolicy::class,
        Project::class            => ProjectPolicy::class,
        Permission::class         => PermissionPolicy::class,
        Organization::class       => OrganizationPolicy::class,
        ClientProfile::class      => ClientProfilePolicy::class,
        CommonTable::class        => CommonTablePolicy::class,
        ContactMessage::class     => ContactMessagePolicy::class,
        FinancialAssistanceApplication::class => FinancialAssistanceApplicationPolicy::class,
        Donation::class           => DonationPolicy::class,
        MasterDataCategory::class => MasterDataCategoryPolicy::class,
        MasterDataItem::class     => MasterDataItemPolicy::class,
        OperatingExpense::class   => OperatingExpensePolicy::class,
        GeneralSupportSetting::class => GeneralSupportSettingPolicy::class,
    ];

    public function register(): void
    {
        parent::register();

        Gate::before(function (User $user, string $ability): ?bool {
            if (
                AdminDashboardAccess::isStaffRole($user)
                && AdminDashboardAccess::isMemberOnlyPermission($ability)
            ) {
                return false;
            }

            return null;
        });

        /*
         * Resolve permission abilities from assigned roles only. Role-prefixed
         * dashboards use the selected role to prevent cross-role access.
         */
        Gate::before(function (User $user, string $ability): ?bool {
            $isWebPermission = Permission::query()
                ->where('guard_name', 'web')
                ->where('name', $ability)
                ->exists();

            if (! $isWebPermission) {
                return null;
            }

            return AdminDashboardAccess::hasRolePermission($user, $ability);
        });
    }

    public function boot(): void
    {
        $this->registerPolicies();
        Gate::define('access-admin-dashboard', [AdminDashboardAccess::class, 'allows']);
    }
}
