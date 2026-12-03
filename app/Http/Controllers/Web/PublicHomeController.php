<?php

namespace App\Http\Controllers\Web;

use App\Services\Categories;
use App\Services\Projects;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicHomeController
{
    public function __invoke(
        Request $request,
        Categories $categories,
        Projects $projects
    ): RedirectResponse|View {
        $user = $request->user();

        if (
            $user
            && AdminDashboardAccess::allows($user)
            && AdminDashboardAccess::assignedRoles($user)->isNotEmpty()
        ) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        return view('home', [
            'publicCategories' => $categories->visibleOnPublicHome(),
            'publicProjects' => $projects->visibleOnPublicHome(),
            'completedProjects' => collect(),
        ]);
    }
}
