<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectController
{
    public function home(): View
    {
        $projects = Project::query()
            ->published()
            ->orderByDesc('updated_at')
            ->get();

        return view('home', [
            'ongoingProjects' => $projects->where('status', 'ongoing')->values(),
            'completedProjects' => $projects->where('status', 'completed')->values(),
        ]);
    }

    public function index(Request $request, string $roleSlug): View
    {
        $query = Project::query()->latest();

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if (in_array($request->query('status'), ['ongoing', 'completed'], true)) {
            $query->where('status', $request->query('status'));
        }

        return view('projects.index', [
            'projects' => $query->paginate(15)->withQueryString(),
            'totalCount' => Project::query()->count(),
            'ongoingCount' => Project::query()->where('status', 'ongoing')->count(),
            'completedCount' => Project::query()->where('status', 'completed')->count(),
        ]);
    }

    public function create(string $roleSlug): View
    {
        return view('projects.create');
    }

    public function store(ProjectRequest $request, string $roleSlug): RedirectResponse
    {
        $project = Project::query()->create($request->validated());

        return redirect()
            ->route('role.projects.index')
            ->with('success', "Project \"{$project->title}\" was created.");
    }

    public function show(string $roleSlug, Project $project): View
    {
        return view('projects.show', compact('project'));
    }

    public function edit(string $roleSlug, Project $project): View
    {
        return view('projects.edit', compact('project'));
    }

    public function update(ProjectRequest $request, string $roleSlug, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        return redirect()
            ->route('role.projects.show', $project)
            ->with('success', "Project \"{$project->title}\" was updated.");
    }

    public function destroy(string $roleSlug, Project $project): RedirectResponse
    {
        $title = $project->title;
        $project->delete();

        return redirect()
            ->route('role.projects.index')
            ->with('success', "Project \"{$title}\" was deleted.");
    }

    public function publicShow(string $projectSlug): View
    {
        $project = Project::query()
            ->published()
            ->where('slug', $projectSlug)
            ->firstOrFail();

        return view('projects.public-show', compact('project'));
    }
}
