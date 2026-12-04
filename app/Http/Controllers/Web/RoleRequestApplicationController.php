<?php
namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreRoleRequestApplicationRequest;
use App\Models\Document;
use App\Models\RoleRequestApplication;
use App\Services\RoleRequestApplicationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $applications = $this->applicationService->myApplications(
            $request->user()
        );

        return view('role-applications.index', compact('applications'));
    }

    /**
     * Display the role request form.
     */
    public function create(): View | RedirectResponse
    {
        $this->authorize('create', RoleRequestApplication::class);

        // Check whether the user has already submitted an application
        $hasApplication = RoleRequestApplication::where(
            'user_id',
            Auth::id()
        )->exists();

        if ($hasApplication) {
            return redirect()
                ->route('role.role-applications.index')
                ->with('error', 'You have already submitted a role application.');
        }

        $roles         = $this->applicationService->availableRoles();
        $documentTypes = $this->applicationService->availableDocumentTypes();

        return view('role-applications.create', compact('roles', 'documentTypes'));
    }

    /**
     * Store a new role application.
     */
    public function store(
        StoreRoleRequestApplicationRequest $request
    ): RedirectResponse {
        $this->authorize('create', RoleRequestApplication::class);

        $validated        = $request->validated();
        $professionalInfo = Arr::only($validated, [
            'organization_name',
            'job_title',
            'years_of_experience',
            'education',
            'experience_summary',
        ]);

        $this->applicationService->submit(
            $request->user(),
            $validated['role'],
            $validated['request_reason'],
            $professionalInfo,
            $validated['documents'] ?? []
        );

        return redirect()
            ->route('role.role-applications.index')
            ->with('success', 'Role application submitted successfully.');
    }

    public function downloadDocument(
        Request $request,
        string $roleSlug,
        RoleRequestApplication $roleRequestApplication,
        Document $document
    ): StreamedResponse {
        $this->authorize('view', $roleRequestApplication);

        if ((int) $request->user()->getKey() !== (int) $roleRequestApplication->user_id) {
            $this->authorize('reviewAny', RoleRequestApplication::class);
        }

        abort_unless(
            $document->documentable_type === RoleRequestApplication::class
            && (int) $document->documentable_id === (int) $roleRequestApplication->getKey(),
            404
        );
        abort_unless(Storage::disk('private')->exists($document->file_path), 404);

        return Storage::disk('private')->download(
            $document->file_path,
            $document->original_filename
        );
    }

    /**
     * Display role applications for Super Admin review.
     */
    public function reviewIndex(): View
    {
        $this->authorize('reviewAny', RoleRequestApplication::class);
        $applications = $this->applicationService->pendingApplications();

        return view('admin(crud).role-applications.review', compact('applications'));
    }

    /**
     * Approve a role application.
     */
    public function approve(
        Request $request,
        string $roleSlug,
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
        string $roleSlug,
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
