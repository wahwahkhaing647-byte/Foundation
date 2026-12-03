<?php
namespace App\Http\Controllers\Web;

use App\Models\User;
use App\Services\DashboardReportService;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController
{
    public function __construct(
        private DashboardReportService $reportService
    ) {}

    public function __invoke(): View | RedirectResponse
    {
        $user       = request()->user();
        $activeRole = request()->attributes->get('activeRole');

        if (request()->routeIs('dashboard')) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        if (! AdminDashboardAccess::allows($user)) {
            return redirect()->route('home');
        }

        return view('dashboard', [
             ...$this->reportService->for($user),
            'activeRole' => $activeRole,
        ]);
    }
}
