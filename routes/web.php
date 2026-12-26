<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\Web\ActivityLogController;
use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\AddressLocationController;
use App\Http\Controllers\Web\AssistancePayoutController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\ContactMessageController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DonationController;
use App\Http\Controllers\Web\FinancialAssistanceApplicationController;
use App\Http\Controllers\Web\GeneralSupportIncomeController;
use App\Http\Controllers\Web\GeneralSupportSettingController;
use App\Http\Controllers\Web\InAppNotificationController;
use App\Http\Controllers\Web\MasterDataCategoryController;
use App\Http\Controllers\Web\MasterDataItemController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\OperatingExpenseController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\ProjectController;
use App\Http\Controllers\Web\ProjectCompletionController;
use App\Http\Controllers\Web\PublicHomeController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\RoleRequestApplicationController;
use App\Http\Controllers\Web\UserController;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', PublicHomeController::class)->name('home');
Route::view('/about', 'pages.about')->name('public.about');
Route::get('/contact', [ContactMessageController::class, 'index'])->name('public.contact');
Route::post('/contact', [ContactMessageController::class, 'submit'])->name('public.contact.store');
// Join Our Team
Route::view('/join-our-team', 'pages.join-our-team')
    ->name('join-our-team');
Route::get('/projects', [ProjectController::class, 'index'])
    ->defaults('blade_view', 'user.projects.index')
    ->name('public.projects.index');
Route::get('/categories/{id}/image', [PublicHomeController::class, 'categoryImage'])
    ->whereNumber('id')
    ->name('categories.image');
Route::get('/projects/{id}', [ProjectController::class, 'show'])
    ->whereNumber('id')
    ->defaults('blade_view', 'user.projects.show')
    ->name('public.projects.show');

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [InAppNotificationController::class, 'index'])
        ->name('notifications.index');
    Route::patch('/notifications/read-all', [InAppNotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::delete('/notifications/read', [InAppNotificationController::class, 'clearRead'])
        ->name('notifications.clear-read');
    Route::patch('/notifications/{notification}/read', [InAppNotificationController::class, 'markAsRead'])
        ->whereUuid('notification')
        ->name('notifications.read');
    Route::get(
        '/operating-expense-notifications/{recipient}/{operatingExpense}/{action}',
        [OperatingExpenseController::class, 'notificationAction']
    )
        ->whereNumber('recipient')
        ->whereNumber('operatingExpense')
        ->where('action', 'view|review')
        ->middleware('signed')
        ->name('operating-expense-notifications.action');

    Route::get('/projects/{project}/donate', [DonationController::class, 'create'])
        ->whereNumber('project')->name('donations.create');
    Route::post('/projects/{project}/donate', [DonationController::class, 'userStore'])
        ->whereNumber('project')->name('donations.pledge');
    Route::get('/my-donations', [DonationController::class, 'userDonationHistory'])->name('donations.mine');
    Route::get('/my-donations/{donation}', [DonationController::class, 'userShow'])
        ->whereNumber('donation')
        ->name('donations.show');
    Route::get('/my-donations/{donation}/certificate', [DonationController::class, 'downloadCertificate'])
        ->whereNumber('donation')
        ->name('donations.certificate');
    Route::get('/my-donations/{donation}/certificate/view', [DonationController::class, 'viewCertificate'])
        ->whereNumber('donation')
        ->name('donations.certificate.view');
    Route::get('/my-donations/{donation}/resubmit', [DonationController::class, 'userResubmitPage'])
        ->whereNumber('donation')->name('donations.resubmit.create');
    Route::post('/my-donations/{donation}/resubmit', [DonationController::class, 'userResubmit'])
        ->whereNumber('donation')->name('donations.resubmit');

    Route::get('/projects/{project}/financial-assistance/apply', [FinancialAssistanceApplicationController::class, 'createPage'])
        ->defaults('blade_view', 'user.financial-assistance-applications.create')
        ->name('financial-assistance-applications.create');
    Route::post('/projects/{project}/financial-assistance/apply', [FinancialAssistanceApplicationController::class, 'store'])
        ->name('financial-assistance-applications.store');

    Route::get('/role-applications', [RoleRequestApplicationController::class, 'index'])
        ->middleware('can:viewAny,App\Models\RoleRequestApplication')
        ->defaults('blade_view', 'user.role-applications.index')
        ->name('role-applications.index');

    Route::middleware('can:create,App\Models\RoleRequestApplication')
        ->controller(RoleRequestApplicationController::class)
        ->prefix('role-applications')
        ->name('role-applications.')
        ->group(function () {
            Route::get('/create', 'createPage')
                ->defaults('blade_view', 'user.role-applications.create')
                ->name('create');
            Route::post('/', 'store')->name('store');
        });

    Route::get(
        '/role-applications/{roleRequestApplication}/documents/{document}/download',
        [RoleRequestApplicationController::class, 'downloadDocument']
    )
        ->whereNumber('roleRequestApplication')
        ->whereNumber('document')
        ->name('role-applications.documents.download');

    Route::get(
        '/role-applications/{roleRequestApplication}/documents/{document}/view',
        [RoleRequestApplicationController::class, 'viewDocument']
    )
        ->whereNumber('roleRequestApplication')
        ->whereNumber('document')
        ->name('role-applications.documents.view');

    Route::prefix('financial-assistance-applications')
        ->name('financial-assistance-applications.')
        ->controller(FinancialAssistanceApplicationController::class)
        ->group(function () {
            Route::get('/disbursements', [AssistancePayoutController::class, 'disbursementIndex'])
                ->middleware('can:manage disbursements')
                ->name('disbursements.index');
            Route::get('/disbursements/{id}', [AssistancePayoutController::class, 'show'])
                ->whereNumber('id')
                ->middleware('can:manage disbursements')
                ->name('disbursements.show');
            Route::get('/', 'index')
                ->defaults('blade_view', 'user.financial-assistance-applications.index')
                ->name('index');
            Route::get('/review', 'index')
                ->middleware('can:viewAll,App\Models\FinancialAssistanceApplication')
                ->defaults('blade_view', 'admin.financial-assistance-applications.review')
                ->name('review');
            Route::get('/review/export', 'exportReview')
                ->middleware('can:review assistance applications')
                ->name('review.export');
            Route::get('/review/{id}', 'show')
                ->middleware('can:viewAll,App\Models\FinancialAssistanceApplication')
                ->defaults('blade_view', 'admin.financial-assistance-applications.show')
                ->name('review.show');
            Route::get('/{id}/edit', 'editPage')
                ->defaults('blade_view', 'user.financial-assistance-applications.edit')
                ->name('edit');
            Route::put('/{id}', 'update')->name('update');
            Route::post('/{id}/payment-selection', [AssistancePayoutController::class, 'savePaymentSelection'])
                ->name('payment-selection');
            Route::patch('/{application}/confirm-receipt', [AssistancePayoutController::class, 'confirmReceipt'])
                ->middleware('can:view,application')
                ->name('confirm-receipt');
            Route::get('/{application}/documents/{document}/download', 'downloadDocument')
                ->name('documents.download');
            Route::patch('/{application}/approve', 'approve')
                ->middleware('can:review assistance applications')->name('approve');
            Route::patch('/{application}/reject', 'reject')
                ->middleware('can:review assistance applications')->name('reject');
            Route::patch('/{application}/mark-paid', [AssistancePayoutController::class, 'markPaid'])
                ->middleware('can:manage disbursements')
                ->name('mark-paid');
            Route::get('/{id}', 'show')
                ->defaults('blade_view', 'user.financial-assistance-applications.show')
                ->name('show');
        });

});
Route::get('/user', PublicHomeController::class)
    ->middleware(['auth', 'verified'])
    ->name('user.home');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'can:access-admin-dashboard'])
    ->name('dashboard');

Route::post('/active-role', function (Request $request) {
    $validated = $request->validate([
        'role_id' => [
            'required',
            'integer',
            Rule::exists('roles', 'id')->where('guard_name', 'web'),
        ],
    ]);

    $role = AdminDashboardAccess::assignedRoles($request->user())
        ->firstWhere('id', (int) $validated['role_id']);

    abort_unless($role, 403);

    $request->session()->put('active_role_id', $role->getKey());

    return redirect()->route('role.dashboard', [
        'roleSlug' => AdminDashboardAccess::slugFor($role),
    ]);
})->middleware('auth')->name('active-role.update');

Route::middleware(['auth', 'resolve.role.dashboard', 'share.active.role'])
    ->prefix('{roleSlug}')
    ->where(['roleSlug' => '[A-Za-z0-9][A-Za-z0-9-]*'])
    ->name('role.')
    ->group(function () {

        Route::get('/dashboard', DashboardController::class)
            ->middleware('verified')
            ->name('dashboard');

        Route::get('/fund-overview', [DashboardController::class, 'fundOverview'])
            ->middleware('can:view funds')
            ->name('fund-overview');

        Route::get('/general-support/income', [GeneralSupportIncomeController::class, 'showIncome'])
            ->middleware('can:view funds')
            ->name('general-support.income');

        Route::get('/notifications', [InAppNotificationController::class, 'index'])
            ->name('notifications.index');
        Route::patch('/notifications/read-all', [InAppNotificationController::class, 'markAllAsRead'])
            ->name('notifications.read-all');
        Route::delete('/notifications/read', [InAppNotificationController::class, 'clearRead'])
            ->name('notifications.clear-read');
        Route::patch('/notifications/{notification}/read', [InAppNotificationController::class, 'markAsRead'])
            ->whereUuid('notification')
            ->name('notifications.read');

        Route::get('/my-donations', [DonationController::class, 'userDonationHistory'])
            ->middleware('can:viewAny,App\Models\Donation')
            ->name('my-donations');

        Route::get('/my-assistance-applications', [FinancialAssistanceApplicationController::class, 'index'])
            ->middleware('can:view own assistance applications')
            ->defaults('blade_view', 'user.financial-assistance-applications.index')
            ->name('my-assistance-applications');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->middleware('can:view activity logs')
            ->name('activity-logs.index');

        Route::get('/contact-messages', [ContactMessageController::class, 'adminIndex'])
            ->middleware('can:viewAny,App\Models\ContactMessage')
            ->name('contact-messages.index');

        Route::get('/contact-messages/{contactMessage}', [ContactMessageController::class, 'adminShow'])
            ->whereNumber('contactMessage')
            ->name('contact-messages.show');

        Route::patch('/contact-messages/{contactMessage}/status', [ContactMessageController::class, 'adminUpdateStatus'])
            ->whereNumber('contactMessage')
            ->name('contact-messages.status.update');

        Route::get('/reports/financial', [ReportController::class, 'financial'])
            ->middleware('can:view financial reports')
            ->name('reports.financial');

        Route::get('/reports/financial/export/pdf', [ReportController::class, 'financialPdf'])
            ->middleware('can:view financial reports')
            ->name('reports.financial.pdf');

        Route::get('/reports/financial/export/csv', [ReportController::class, 'financialCsv'])
            ->middleware('can:view financial reports')
            ->name('reports.financial.csv');

        Route::get('/reports/donations', [ReportController::class, 'donations'])
            ->middleware('can:view donation reports')
            ->name('reports.donations');

        Route::get('/reports/donations/export/pdf', [ReportController::class, 'donationsPdf'])
            ->middleware('can:view donation reports')
            ->name('reports.donations.pdf');

        Route::get('/reports/assistance', [ReportController::class, 'assistance'])
            ->middleware('can:view assistance reports')
            ->name('reports.assistance');

        Route::get('/reports/assistance/export/pdf', [ReportController::class, 'assistancePdf'])
            ->middleware('can:view assistance reports')
            ->name('reports.assistance.pdf');

        Route::get('/reports/assistance/export/csv', [ReportController::class, 'assistanceCsv'])
            ->middleware('can:view assistance reports')
            ->name('reports.assistance.csv');

        Route::get('/reports/projects', [ReportController::class, 'projects'])
            ->middleware('can:view project reports')
            ->name('reports.projects');

        Route::get('/reports/projects/export/pdf', [ReportController::class, 'projectsPdf'])
            ->middleware('can:view project reports')
            ->name('reports.projects.pdf');

        Route::get('/reports/projects/export/csv', [ReportController::class, 'projectsCsv'])
            ->middleware('can:view project reports')
            ->name('reports.projects.csv');

        // Profile
        Route::get('/profile', [ProfileController::class, 'edit'])
            ->name('profile');

        Route::patch('/profile', [ProfileController::class, 'update'])
            ->name('profile.update');

        Route::post('/profile/image', [ProfileController::class, 'updateImage'])
            ->name('profile.image.update');

        Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])
            ->name('profile.image.delete');

        Route::delete('/profile', [ProfileController::class, 'destroy'])
            ->name('profile.destroy');

        // Two Factor Authentication
        Route::prefix('two-factor')
            ->name('twofactor.')
            ->group(function () {
                Route::get('/setup', [TwoFactorController::class, 'setup'])
                    ->name('setup');

                Route::post('/enable', [TwoFactorController::class, 'enable'])
                    ->name('enable');

                Route::post('/disable', [TwoFactorController::class, 'disable'])
                    ->name('disable');
            });
        // Category Management
        Route::prefix('categories')
            ->name('categories.')
            ->controller(CategoryController::class)
            ->group(function () {
                Route::get('/', 'index')
                    ->defaults('blade_view', 'admin.categories.index')
                    ->name('index');
                Route::get('/create', 'createPage')
                    ->defaults('blade_view', 'admin.categories.create')
                    ->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/export', 'export')
                    ->middleware('can:viewAny,App\Models\Category')
                    ->name('export');
                Route::get('/{id}', 'show')
                    ->defaults('blade_view', 'admin.categories.show')
                    ->name('show');
                Route::get('/{id}/edit', 'editPage')
                    ->defaults('blade_view', 'admin.categories.edit')
                    ->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::delete('/{id}', 'destroy')->name('destroy');
            });

        // Project Management
        Route::prefix('projects')
            ->name('projects.')
            ->controller(ProjectController::class)
            ->group(function () {
                Route::get('/', 'index')
                    ->defaults('blade_view', 'admin.projects.index')
                    ->name('index');
                Route::get('/create', 'createPage')
                    ->defaults('blade_view', 'admin.projects.create')
                    ->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}', 'show')
                    ->defaults('blade_view', 'admin.projects.show')
                    ->name('show');
                Route::get('/{id}/edit', 'editPage')
                    ->defaults('blade_view', 'admin.projects.edit')
                    ->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::delete('/{id}', 'destroy')->name('destroy');
            });

        Route::prefix('projects')
            ->name('projects.')
            ->controller(ProjectCompletionController::class)
            ->middleware('can:manage projects')
            ->group(function () {
                Route::get('/{project}/completion-review', 'review')
                    ->whereNumber('project')
                    ->name('completion-review');
                Route::post('/{project}/complete', 'complete')
                    ->whereNumber('project')
                    ->name('complete');
            });

        Route::prefix('donations')
            ->name('donations.')
            ->controller(DonationController::class)
            ->group(function () {
                Route::get('/payments/verification', 'paymentVerificationIndex')
                    ->middleware(['can:view payments', 'can:verify payments'])
                    ->name('payments.verification');
                Route::get('/payments/{payment}', 'paymentReview')->whereNumber('payment')
                    ->middleware(['can:view payments', 'can:verify payments'])->name('payments.review');
                Route::get('/', 'index')->middleware('can:viewRecords,App\Models\Donation')
                    ->defaults('blade_view', 'admin.donations.index')->name('index');
                Route::get('/export', 'export')->middleware('can:view payments')->name('export');
                Route::get('/{id}', 'show')->whereNumber('id')->middleware('can:viewRecords,App\Models\Donation')
                    ->defaults('blade_view', 'admin.donations.show')->name('show');
                Route::patch('/payments/{payment}/verify', 'verifyPayment')->whereNumber('payment')
                    ->middleware('can:verify payments')->name('payments.verify');
                Route::patch('/payments/{payment}/reject', 'rejectPayment')->whereNumber('payment')
                    ->middleware('can:verify payments')->name('payments.reject');
            });

        Route::prefix('operating-expenses')
            ->name('operating-expenses.')
            ->controller(OperatingExpenseController::class)
            ->group(function () {
                Route::get('/', 'indexExpenses')
                    ->middleware('can:view operating expenses')
                    ->name('index');
                Route::get('/create', 'createExpensePage')
                    ->middleware('can:create operating expenses')
                    ->name('create');
                Route::post('/', 'storeExpense')
                    ->middleware('can:create operating expenses')
                    ->name('store');
                Route::get('/{operatingExpense}', 'showExpense')
                    ->whereNumber('operatingExpense')
                    ->middleware('can:view operating expenses')
                    ->name('show');
                Route::get('/{operatingExpense}/edit', 'edit')
                    ->whereNumber('operatingExpense')
                    ->middleware('can:edit operating expenses')
                    ->name('edit');
                Route::put('/{operatingExpense}', 'updateExpense')
                    ->whereNumber('operatingExpense')
                    ->middleware('can:edit operating expenses')
                    ->name('update');
                Route::post('/{operatingExpense}/submit', 'submit')
                    ->whereNumber('operatingExpense')
                    ->middleware('can:create operating expenses')
                    ->name('submit');
                Route::patch('/{operatingExpense}/review', 'review')
                    ->whereNumber('operatingExpense')
                    ->middleware('can:review operating expenses')
                    ->name('review');
                Route::patch('/{operatingExpense}/cancel', 'cancel')
                    ->whereNumber('operatingExpense')
                    ->middleware('can:edit operating expenses')
                    ->name('cancel');
                Route::post('/{operatingExpense}/payment', 'recordPayment')
                    ->whereNumber('operatingExpense')
                    ->middleware('can:record operating expense payments')
                    ->name('payment');
                Route::get('/{operatingExpense}/supporting-documents/{media}/download', 'downloadSupportingDocument')
                    ->whereNumber('operatingExpense')
                    ->whereNumber('media')
                    ->middleware('can:view operating expenses')
                    ->name('supporting-document');
                Route::get('/{operatingExpense}/documents/{media}/download', 'downloadDocument')
                    ->whereNumber('operatingExpense')
                    ->whereNumber('media')
                    ->middleware('can:view operating expenses')
                    ->name('document');
            });

        Route::prefix('settings/general-support')
            ->name('settings.general-support.')
            ->controller(GeneralSupportSettingController::class)
            ->middleware('can:viewAny,App\\Models\\GeneralSupportSetting')
            ->group(function (): void {
                Route::get('/', 'edit')->name('edit');
                Route::put('/', 'save')->name('update');
            });

        // User Management
        Route::prefix('users')
            ->name('users.')
            ->middleware('can:manage users')
            ->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');
                Route::get('/create', [UserController::class, 'create'])->name('create');
                Route::post('/', [UserController::class, 'store'])->name('store');
                Route::get('/{user}', [UserController::class, 'show'])->name('show');
                Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
                Route::put('/{user}', [UserController::class, 'update'])->name('update');
                Route::patch('/{user}/status', [UserController::class, 'updateStatus'])->name('status');
                Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            });

        // Role Management
        Route::prefix('roles')
            ->name('roles.')
            ->middleware('can:manage roles')
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])->name('index');
                Route::get('/create', [RoleController::class, 'create'])->name('create');
                Route::post('/', [RoleController::class, 'store'])->name('store');
                Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
                Route::put('/{role}', [RoleController::class, 'update'])->name('update');
                Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
            });

        // Permission Management
        Route::prefix('permissions')
            ->name('permissions.')
            ->middleware('can:manage permissions')
            ->group(function () {
                Route::get('/', [PermissionController::class, 'index'])->name('index');
                Route::get('/create', [PermissionController::class, 'create'])->name('create');
                Route::post('/', [PermissionController::class, 'store'])->name('store');
                Route::get('/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
                Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
                Route::delete('/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
            });

        // Role application review workspace
        Route::prefix('role-applications')
            ->name('role-applications.')
            ->group(function () {
                Route::get('/review', [RoleRequestApplicationController::class, 'index'])
                    ->middleware('can:reviewAny,App\Models\RoleRequestApplication')
                    ->defaults('blade_view', 'admin.role-applications.review')
                    ->name('review');

                Route::get('/{roleRequestApplication}/documents/{document}/download', [RoleRequestApplicationController::class, 'downloadDocument'])
                    ->whereNumber('roleRequestApplication')
                    ->whereNumber('document')
                    ->name('documents.download');

                Route::patch('/{roleRequestApplication}/approve', [RoleRequestApplicationController::class, 'approve'])
                    ->whereNumber('roleRequestApplication')
                    ->name('approve');

                Route::patch('/{roleRequestApplication}/reject', [RoleRequestApplicationController::class, 'reject'])
                    ->whereNumber('roleRequestApplication')
                    ->name('reject');
            });

        Route::prefix('financial-assistance-applications')
            ->name('financial-assistance-applications.')
            ->controller(FinancialAssistanceApplicationController::class)
            ->group(function () {
                Route::get('/disbursements', [AssistancePayoutController::class, 'disbursementIndex'])
                    ->middleware('can:manage disbursements')
                    ->name('disbursements.index');
                Route::get('/disbursements/{id}', [AssistancePayoutController::class, 'show'])
                    ->whereNumber('id')
                    ->middleware('can:manage disbursements')
                    ->name('disbursements.show');
                Route::get('/review', 'index')
                    ->middleware('can:viewAll,App\Models\FinancialAssistanceApplication')
                    ->defaults('blade_view', 'admin.financial-assistance-applications.review')
                    ->name('review');
                Route::get('/review/export', 'exportReview')
                    ->middleware('can:review assistance applications')
                    ->name('review.export');
                Route::get('/review/{id}', 'show')
                    ->middleware('can:viewAll,App\Models\FinancialAssistanceApplication')
                    ->defaults('blade_view', 'admin.financial-assistance-applications.show')
                    ->name('review.show');
                Route::get('/{application}/documents/{document}/download', 'downloadDocument')
                    ->name('documents.download');
                Route::patch('/{application}/approve', 'approveForRole')
                    ->middleware('can:review assistance applications')->name('approve');
                Route::patch('/{application}/reject', 'reject')
                    ->middleware('can:review assistance applications')->name('reject');
                Route::patch('/{application}/mark-paid', [AssistancePayoutController::class, 'markPaidForRole'])
                    ->middleware('can:manage disbursements')
                    ->name('mark-paid');
                Route::get('/{id}', 'show')
                    ->defaults('blade_view', 'admin.financial-assistance-applications.show')
                    ->name('show');
            });
    });

// Dynamic Master Data CRUD
Route::middleware(['auth', 'share.active.role', 'can:manage master data'])
    ->group(function () {

        Route::prefix('master-data-categories')
            ->name('master-data-categories.')
            ->group(function () {
                Route::get('/create', [MasterDataCategoryController::class, 'createPage'])->name('create');
                Route::get('/', [MasterDataCategoryController::class, 'index'])->name('index');
                Route::get('/{id}', [MasterDataCategoryController::class, 'show'])->name('show');
                Route::get('/{id}/edit', [MasterDataCategoryController::class, 'editPage'])->name('edit');
                Route::post('/', [MasterDataCategoryController::class, 'store'])->name('store');
                Route::put('/{id}', [MasterDataCategoryController::class, 'update'])->name('update');
                Route::delete('/{id}', [MasterDataCategoryController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('master-data-items')
            ->name('master-data-items.')
            ->group(function () {
                Route::get('/create', [MasterDataItemController::class, 'createPage'])->name('create');
                Route::get('/', [MasterDataItemController::class, 'index'])->name('index');
                Route::get('/{id}', [MasterDataItemController::class, 'show'])->name('show');
                Route::get('/{id}/edit', [MasterDataItemController::class, 'editPage'])->name('edit');
                Route::post('/', [MasterDataItemController::class, 'store'])->name('store');
                Route::put('/{id}', [MasterDataItemController::class, 'update'])->name('update');
                Route::delete('/{id}', [MasterDataItemController::class, 'destroy'])->name('destroy');
            });
    });

Route::get('/profile/image/{user}', [ProfileController::class, 'image'])
    ->middleware('auth')
    ->name('profile.image');

Route::middleware(['auth', 'share.active.role'])
    ->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::patch('/profile', [ProfileController::class, 'update'])
            ->name('profile.update');

        Route::post('/profile/image', [ProfileController::class, 'updateImage'])
            ->name('profile.image.update');

        Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])
            ->name('profile.image.delete');

        Route::delete('/profile', [ProfileController::class, 'destroy'])
            ->name('profile.destroy');
    });

// Legacy resource redirects
foreach ([
    'users' => 'manage users',
    'roles' => 'manage roles',
    'permissions' => 'manage permissions',
] as $resource => $permission) {

    Route::any("/{$resource}/{path?}", function (
        Request $request,
        ?string $path = null
    ) use ($resource) {

        $role = AdminDashboardAccess::activeRole($request->user());

        abort_unless($role, 403);

        $suffix = $path === null || $path === ''
            ? ''
            : '/'.implode(
                '/',
                array_map('rawurlencode', explode('/', trim($path, '/')))
            );

        $target = '/'.AdminDashboardAccess::slugFor($role)."/{$resource}{$suffix}";
        $query = $request->getQueryString();

        return redirect()->to(
            $query ? "{$target}?{$query}" : $target,
            307
        );
    })
        ->where('path', '.*')
        ->middleware(['auth', 'share.active.role', "can:{$permission}"])
        ->name("legacy.{$resource}");
}

// Messages
Route::prefix('messages')
    ->name('messages.')
    ->middleware(['auth', 'can:manage messages'])
    ->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/create', [MessageController::class, 'create'])->name('create');
        Route::post('/', [MessageController::class, 'store'])->name('store');
        Route::get('/{message}/edit', [MessageController::class, 'edit'])->name('edit');
        Route::put('/{message}', [MessageController::class, 'update'])->name('update');
        Route::delete('/{message}/{key}', [MessageController::class, 'destroy'])->name('destroy');
    });

// Payments
Route::middleware('auth')
    ->group(function () {
        Route::get('/payment/select', [PaymentController::class, 'showPaymentForm'])
            ->name('payment.select');

        Route::post('/payment/process', [PaymentController::class, 'processPayment'])
            ->name('payment.process');

        Route::get('/payment/success', [PaymentController::class, 'paymentSuccess'])
            ->name('payment.success');

        Route::get('/payment/cancel', [PaymentController::class, 'paymentCancel'])
            ->name('payment.cancel');
    });

// Addresses
Route::middleware('auth')
    ->group(function () {
        Route::resource('addresses', AddressController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::prefix('address-locations')
            ->name('address-locations.')
            ->group(function () {
                Route::get('/countries/{country}/states', [AddressLocationController::class, 'states'])
                    ->name('states');

                Route::get('/states/{state}/districts', [AddressLocationController::class, 'districts'])
                    ->name('districts');

                Route::get('/districts/{district}/townships', [AddressLocationController::class, 'townships'])
                    ->name('townships');

                Route::get('/townships/{township}/wards', [AddressLocationController::class, 'wards'])
                    ->name('wards');
            });
    });

require __DIR__.'/auth.php';
