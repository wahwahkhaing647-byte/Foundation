<?php
namespace App\Providers;

use App\Contracts\ActivityLogInterface;
use App\Contracts\AssistanceDisbursementInterface;
use App\Contracts\CategoryInterface;
use App\Contracts\ClientProfileInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\ContactMessageInterface;
use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Contracts\GeneralSupportSettingInterface;
use App\Contracts\DonationInterface;
use App\Contracts\DonationPaymentInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\MediaInterface;
use App\Contracts\OperatingExpenseInterface;
use App\Contracts\OperatingExpensePaymentInterface;
use App\Contracts\messageInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\permissionInterface;
use App\Contracts\ProjectInterface;
use App\Contracts\ReportInterface;
use App\Contracts\RoleAssignmentInterface;
use App\Contracts\RoleAssignmentRepositoryInterface;
use App\Contracts\roleInterface;
use App\Contracts\RoleRequestApplicationInterface;
use App\Contracts\UserInterface;
use App\Repositories\ActivityLogRepository;
use App\Repositories\AssistanceDisbursementRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\FinancialAssistanceApplicationRepository;
use App\Repositories\GeneralSupportSettingRepository;
use App\Repositories\DonationRepository;
use App\Repositories\DonationPaymentRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\MediaRepository;
use App\Repositories\OperatingExpenseRepository;
use App\Repositories\OperatingExpensePaymentRepository;
use App\Repositories\messageRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\permissionRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ReportRepository;
use App\Repositories\roleRepository;
use App\Repositories\RoleAssignmentRepository;
use App\Repositories\RoleRequestApplicationRepository;
use App\Repositories\UserRepository;
use App\Services\configFiles;
use App\Services\RoleAssignmentService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ActivityLogInterface::class, ActivityLogRepository::class);
        $this->app->bind(AssistanceDisbursementInterface::class, AssistanceDisbursementRepository::class);
        $this->app->bind(
            RoleRequestApplicationInterface::class,
            RoleRequestApplicationRepository::class
        );
        $this->app->bind(DonationInterface::class, DonationRepository::class);
        $this->app->bind(DonationPaymentInterface::class, DonationPaymentRepository::class);
        $this->app->bind(roleInterface::class, roleRepository::class);
        $this->app->bind(
            RoleAssignmentInterface::class,
            RoleAssignmentService::class
        );
        $this->app->bind(
            RoleAssignmentRepositoryInterface::class,
            RoleAssignmentRepository::class
        );
        $this->app->bind(
            FinancialAssistanceApplicationInterface::class,
            FinancialAssistanceApplicationRepository::class
        );
        $this->app->bind(CategoryInterface::class, CategoryRepository::class);
        $this->app->bind(ProjectInterface::class, ProjectRepository::class);
        $this->app->bind(ReportInterface::class, ReportRepository::class);
        $this->app->bind(permissionInterface::class, permissionRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(messageInterface::class, messageRepository::class);
        $this->app->bind(OrganizationInterface::class, OrganizationRepository::class);
        $this->app->bind(ClientProfileInterface::class, ClientProfileRepository::class);
        $this->app->bind(CommonTableInterface::class, CommonTableRepository::class);
        $this->app->bind(ContactMessageInterface::class, ContactMessageRepository::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(OperatingExpenseInterface::class, OperatingExpenseRepository::class);
        $this->app->bind(OperatingExpensePaymentInterface::class, OperatingExpensePaymentRepository::class);
        $this->app->bind(GeneralSupportSettingInterface::class, GeneralSupportSettingRepository::class);
        $this->app->bind(configFiles::class);
    }

    public function boot(): void
    {
        require_once app_path('Support/helpers.php');
    }
}
