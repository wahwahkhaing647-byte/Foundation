<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\UserIndexRequest;
use App\Http\Requests\UserManagementRequest;
use App\Models\User;
use App\Services\users;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private users $userService) {}

    public function index(UserIndexRequest $request): View|Response
    {
        $viewData = $this->userService->indexData(
            $this->authenticatedUser($request),
            $request->validated(),
            $request->ajax()
        );

        return $request->ajax()
            ? response()->view('users.partials.results', $viewData)
            : view('users.index', $viewData);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        return view('users.create', $this->userService->createFormData($this->authenticatedUser($request)));
    }

    public function store(UserManagementRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $this->userService->createForAdministration($request->validated());

        return redirect()->route('role.users.index')->with('success', 'User created.');
    }

    public function show(Request $request, string $roleSlug, User $user): View
    {
        $this->authorize('view', $user);

        return view('users.show', $this->userService->showData($this->authenticatedUser($request), $user));
    }

    public function edit(Request $request, string $roleSlug, User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', $this->userService->editFormData(
            $this->authenticatedUser($request),
            $user
        ));
    }

    public function update(UserManagementRequest $request, string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $this->userService->updateForAdministration($user, $request->validated());

        return redirect()->route('role.users.show', ['user' => $user])->with('success', 'User updated.');
    }

    public function updateStatus(Request $request, string $roleSlug, User $user): RedirectResponse
    {
        $actor = $this->authenticatedUser($request);
        $this->authorize('update', $user);
        abort_if($actor->is($user), 403);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $isActive = (bool) $validated['is_active'];

        $this->userService->setActiveForAdministration($user, $isActive);

        return redirect()
            ->route('role.users.show', ['user' => $user])
            ->with('success', $isActive ? 'User account activated.' : 'User account deactivated.');
    }

    public function destroy(string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);
        $this->userService->deleteForAdministration($user);

        return redirect()->route('role.users.index')->with('success', 'User deleted.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
