<?php
namespace App\Providers;

use App\Contracts\ActivityLogInterface;
use App\Contracts\CategoryInterface;
use App\Contracts\ClientProfileInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\ContactMessageInterface;
use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Contracts\DonationInterface;
use App\Contracts\DonationPaymentInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\MediaInterface;
use App\Contracts\messageInterface;
use App\Contracts\NotificationRecipientInterface;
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
use App\Repositories\CategoryRepository;
use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\FinancialAssistanceApplicationRepository;
use App\Repositories\DonationRepository;
use App\Repositories\DonationPaymentRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\MediaRepository;
use App\Repositories\messageRepository;
use App\Repositories\NotificationRecipientRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\permissionRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ReportRepository;
use App\Repositories\roleRepository;
use App\Repositories\RoleAssignmentRepository;
use App\Repositories\RoleRequestApplicationRepository;
use App\Repositories\UserRepository;
use App\Services\configFiles;
use App\Services\NotificationRecipientService;
use App\Services\RoleAssignmentService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ActivityLogInterface::class, ActivityLogRepository::class);
        $this->app->bind(
            RoleRequestApplicationInterface::class,
            RoleRequestApplicationRepository::class
        );
        $this->app->bind(FinancialAssistanceApplicationInterface::class, FinancialAssistanceApplicationRepository::class);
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
        $this->app->bind(
            NotificationRecipientInterface::class,
            NotificationRecipientRepository::class
        );
        $this->app->bind(NotificationRecipientService::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(configFiles::class);
    }

    public function boot(): void
    {
        require_once app_path('Support/helpers.php');
    }
}
