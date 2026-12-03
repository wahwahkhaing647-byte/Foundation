<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriesRequest;
use App\Models\Category;
use App\Services\Categories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly Categories $categories)
    {
        parent::__construct($categories);
    }

    public function index(?Request $request = null): View
    {
        $request ??= request();
        $this->authorize('viewAny', Category::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status_id' => [
                'nullable',
                'integer',
                Rule::in($this->categories->statusOptions()->modelKeys()),
            ],
        ]);

        return view('role.categories.index', [
            'categories' => $this->categories->search($filters),
            'statuses' => $this->categories->statusOptions(),
            'filters' => $filters,
        ]);
    }

    public function createPage(): View
    {
        $this->authorize('create', Category::class);

        return view('role.categories.create', [
            'statuses' => $this->categories->statusOptions(),
        ]);
    }

    public function editPage($id = null): View
    {
        $id = request()->route('id');
        abort_unless(is_numeric($id), 404);
        $category = $this->categories->findById((int) $id);
        $this->authorize('update', $category);

        return view('role.categories.edit', [
            'category' => $category,
            'statuses' => $this->categories->statusOptions(),
        ]);
    }

    public function show($id): View
    {
        $id = request()->route('id');
        abort_unless(is_numeric($id), 404);
        $category = $this->categories->findById((int) $id);
        $this->authorize('view', $category);

        return view('role.categories.show', compact('category'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->categories->create($this->getValidatedData($request));

        return redirect()
            ->route('role.categories.index', $this->routeParameters($request))
            ->with('success', $this->successMessage('CR_SUCC'));
    }

    public function update(Request $request): RedirectResponse
    {
        $id = $request->route('id');
        abort_unless(is_numeric($id), 404);

        $category = $this->categories->findById((int) $id);
        $this->authorize('update', $category);
        $this->categories->update((int) $id, $this->getValidatedData($request));

        return redirect()
            ->route('role.categories.index', $this->routeParameters($request))
            ->with('success', $this->successMessage('UD_SUCC'));
    }

    public function destroy($id = null): RedirectResponse
    {
        $request = request();
        $id = $request->route('id');
        abort_unless(is_numeric($id), 404);

        $category = $this->categories->findById((int) $id);
        $this->authorize('delete', $category);
        $this->categories->delete((int) $id);

        return redirect()
            ->route('role.categories.index', $this->routeParameters($request))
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
