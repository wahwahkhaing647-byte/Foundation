<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Media;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class PublicHomeService
{
    public function __construct(
        private readonly Projects $projects,
        private readonly Categories $categories,
        private readonly CurrencyService $currency
    ) {}

    public function adminDashboardUrlFor(?User $user): ?string
    {
        if (
            ! $user
            || ! AdminDashboardAccess::allows($user)
            || AdminDashboardAccess::assignedRoles($user)->isEmpty()
        ) {
            return null;
        }

        return AdminDashboardAccess::dashboardUrlFor($user);
    }

    public function pageData(): array
    {
        $publicProjects = $this->projects->visibleOnPublicHome();
        $publicCategories = $this->categories
            ->activeForPublicHome()
            ->map(function (Category $category) use ($publicProjects): Category {
                $category->active_projects_count = $publicProjects
                    ->where('category_id', $category->id)
                    ->count();

                return $category;
            });

        return [
            'publicCategories' => $publicCategories,
            'publicProjects' => $publicProjects,
            'completedProjects' => collect(),
            'currencyCode' => $this->currency->code(),
        ];
    }

    public function categoryImage(int $categoryId): ?Media
    {
        return $this->categories
            ->activeForPublicHome()
            ->firstWhere('id', $categoryId)
            ?->media
            ->first(static fn (Media $media): bool => in_array(
                $media->mime_type,
                ['image/jpeg', 'image/png', 'image/webp'],
                true
            ));
    }

}
