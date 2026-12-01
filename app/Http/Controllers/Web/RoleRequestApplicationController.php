<?php
namespace App\Http\Controllers\Web;

use App\Models\Role;
use App\Models\RoleRequestApplication;
// use App\Services\ApplicationService;
use App\Services\RoleRequestApplicationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class RoleRequestApplicationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected RoleRequestApplicationService $applicationService
    ) {}

    /**
     * Display the authenticated user's role applications.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RoleRequestApplication::class);

        $applications = RoleRequestApplication::query()
            ->with(['requestedRole', 'status', 'reviewer'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('role-applications.index', compact('applications'));
    }

    /**
     * Display the role request form.
     */
    public function create(): View
    {
        $this->authorize('create', RoleRequestApplication::class);

        $allowedRoles = config('foundation.roles.approval_required', []);

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $allowedRoles)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('role-applications.create', compact('roles'));
    }

    /**
     * Store a new role application.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', RoleRequestApplication::class);

        $validated = $request->validate([
            'role'           => ['required', 'string', 'max:100'],
            'request_reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $this->applicationService->submit(
            $request->user(),
            $validated['role'],
            $validated['request_reason']
        );

        return redirect()
            ->route('role.role-applications.index')
            ->with('success', 'Role application submitted successfully.');
    }

    /**
     * Display role applications for Super Admin review.
     */
    public function reviewIndex(): View
    {
        $this->authorize('reviewAny', RoleRequestApplication::class);
        $applications = RoleRequestApplication::query()
            ->with(['user', 'requestedRole', 'status'])
            ->latest()
            ->paginate(15);

        return view('role-applications.review', compact('applications'));
    }

    /**
     * Approve a role application.
     */
    public function approve(
        Request $request,
        RoleRequestApplication $roleRequestApplication
    ): RedirectResponse {
        $this->authorize('review', $roleRequestApplication);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->applicationService->approve(
            $roleRequestApplication->id,
            $request->user(),
            $validated['review_note'] ?? null
        );

        return back()->with('success', 'Role application approved successfully.');
    }

    /**
     * Reject a role application.
     */
    public function reject(
        Request $request,
        RoleRequestApplication $roleRequestApplication
    ): RedirectResponse {
        $this->authorize('review', $roleRequestApplication);

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->applicationService->reject(
            $roleRequestApplication->id,
            $request->user(),
            $validated['review_note']
        );

        return back()->with('success', 'Role application rejected.');
    }
}
