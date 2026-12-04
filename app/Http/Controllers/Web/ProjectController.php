<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectsRequest;
use App\Models\Project;
use App\Services\CurrencyService;
use App\Services\Projects;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly Projects $projects,
        private readonly CurrencyService $currency
    )
    {
        parent::__construct($projects);
    }

    public function index(?Request $request = null): View
    {
        $request ??= request();
        $this->authorize('viewAny', Project::class);

        $categories = $this->projects->categoriesForFilter();
        $statuses = $this->projects->statusOptions();
        $availabilityOptions = $this->projects->availabilityOptions();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', Rule::in($categories->modelKeys())],
            'status_id' => ['nullable', 'integer', Rule::in($statuses->modelKeys())],
            'donation_availability_id' => [
                'nullable',
                'integer',
                Rule::in($availabilityOptions->modelKeys()),
            ],
            'application_availability_id' => [
                'nullable',
                'integer',
                Rule::in($availabilityOptions->modelKeys()),
            ],
        ]);

        return view('role.projects.index', [
            'projects' => $this->projects->search($filters),
            'categories' => $categories,
            'statuses' => $statuses,
            'availabilityOptions' => $availabilityOptions,
            'filters' => $filters,
        ]);
    }

    public function createPage(): View
    {
        $this->authorize('create', Project::class);

        return view('role.projects.create', [
            'categories' => $this->projects->categoriesForForm(),
            'statuses' => $this->projects->statusOptions(),
            'availabilityOptions' => $this->projects->availabilityOptions(),
            'currency' => $this->currency,
        ]);
    }

    public function editPage($id = null): View
    {
        $id = request()->route('id');
        abort_unless(is_numeric($id), 404);
        $project = $this->projects->findById((int) $id);
        $this->authorize('update', $project);

        return view('role.projects.edit', [
            'project' => $project,
            'categories' => $this->projects->categoriesForForm((int) $id),
            'statuses' => $this->projects->statusOptions(),
            'availabilityOptions' => $this->projects->availabilityOptions(),
            'currency' => $this->currency,
        ]);
    }

    public function show($id): View
    {
        $id = request()->route('id');
        abort_unless(is_numeric($id), 404);
        $project = $this->projects->findById((int) $id);
        $this->authorize('view', $project);

        return view('role.projects.show', [
            'project' => $project,
            'currency' => $this->currency,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->projects->create($this->getValidatedData($request));

        return redirect()
            ->route('role.projects.index', $this->routeParameters($request))
            ->with('success', $this->successMessage('CR_SUCC'));
    }

    public function update(Request $request): RedirectResponse
    {
        $id = $request->route('id');
        abort_unless(is_numeric($id), 404);

        $project = $this->projects->findById((int) $id);
        $this->authorize('update', $project);
        $this->projects->update((int) $id, $this->getValidatedData($request));

        return redirect()
            ->route('role.projects.index', $this->routeParameters($request))
            ->with('success', $this->successMessage('UD_SUCC'));
    }

    public function destroy($id = null): RedirectResponse
    {
        $request = request();
        $id = $request->route('id');
        abort_unless(is_numeric($id), 404);

        $project = $this->projects->findById((int) $id);
        $this->authorize('delete', $project);
        $this->projects->delete((int) $id);

        return redirect()
            ->route('role.projects.index', $this->routeParameters($request))
            ->with('success', $this->successMessage('DE_SUCC'));
    }

    private function routeParameters(Request $request): array
    {
        return ['roleSlug' => $request->route('roleSlug')];
    }

    private function successMessage(string $key): string
    {
        return $this->customMessages->getMessage($this->customVariables->get($key));
    }
}
