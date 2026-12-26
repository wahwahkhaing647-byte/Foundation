<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(?User $user): bool
    {
        return request()->routeIs('public.projects.index')
            || $user?->can('view projects') === true;
    }

    public function view(?User $user, Project $project): bool
    {
        if (request()->routeIs('public.projects.show')) {
            return $this->isPubliclyVisible($project);
        }

        return $user?->can('view projects') === true;
    }

    public function create(User $user): bool
    {
        return $user->can('manage projects');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->can('manage projects')
            && ! $project->isCompleted();
    }

    public function complete(User $user, Project $project): bool
    {
        return $user->can('manage projects')
            && ! $project->isCompleted()
            && $project->status?->key === 'active';
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->can('manage projects')
            && ! $project->isCompleted()
            && ! $project->financialAssistanceApplications()->exists();
    }

    private function isPubliclyVisible(Project $project): bool
    {
        return $project->status()
            ->where('key', 'active')
            ->where('is_active', true)
            ->whereHas('category', static fn ($query) => $query
                ->whereIn('key', ['project-status', 'status'])
                ->where('is_active', true))
            ->exists()
            && $project->category()
                ->whereHas('status', static fn ($query) => $query
                    ->where('key', 'active')
                    ->where('is_active', true)
                    ->whereHas('category', static fn ($categoryQuery) => $categoryQuery
                        ->where('key', 'category-status')
                        ->where('is_active', true)))
                ->exists();
    }
}
