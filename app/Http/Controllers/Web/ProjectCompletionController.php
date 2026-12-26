<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ProjectCompletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectCompletionController extends Controller
{
    public function __construct(
        private readonly ProjectCompletionService $completion
    ) {
        parent::__construct();
    }

    public function review(Request $request, string $roleSlug, string $project): View
    {
        $project = Project::query()->findOrFail($project);
        $review = $this->completion->review($project, $request->user());

        return view('admin.projects.completion-review', [
            ...$review,
            'routePrefix' => $request->routeIs('role.*') ? 'role.' : '',
            'routeParameters' => $request->route('roleSlug')
                ? ['roleSlug' => $request->route('roleSlug')]
                : [],
        ]);
    }

    public function complete(Request $request, string $roleSlug, string $project): RedirectResponse
    {
        $request->validate([
            'activities_finished' => ['required', 'accepted'],
            'financial_records_checked' => ['required', 'accepted'],
            'confirm_completion' => ['required', 'accepted'],
        ]);
        $completed = $this->completion->complete(
            Project::query()->findOrFail($project),
            $request->user(),
            [
                'activities_finished' => true,
                'financial_records_checked' => true,
                'confirm_completion' => true,
            ]
        );
        $routePrefix = $request->routeIs('role.*') ? 'role.' : '';
        $routeParameters = $request->route('roleSlug')
            ? ['roleSlug' => $request->route('roleSlug')]
            : [];

        return redirect()
            ->route($routePrefix.'projects.show', [...$routeParameters, 'id' => $completed->getKey()])
            ->with('success', 'Project completed. Its remaining balance is recorded in its financial history.');
    }
}
