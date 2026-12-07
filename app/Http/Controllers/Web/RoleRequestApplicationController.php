<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequestApplicationRequest;
use App\Models\Document;
use App\Models\RoleRequestApplication;
use App\Services\RoleRequestApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoleRequestApplicationController extends Controller
{
    public function __construct(
        protected RoleRequestApplicationService $applicationService
    ) {
        parent::__construct($applicationService);
    }

    /**
     * Display the authenticated user's role applications.
     */
    public function index(): View
    {
        $this->authorize('viewAny', RoleRequestApplication::class);

        $applications = $this->applicationService->myApplications(
            request()->user()
        );

        return view($this->getBladePath(), compact('applications'));
    }

    /**
     * Display the role request form.
     */
    public function createPage(): View | RedirectResponse
    {
        if ($this->applicationService->hasPendingApplication(request()->user())) {
            return redirect()
                ->route('role.role-applications.index')
                ->with('error', 'You have already submitted a role application.');
        }

        return parent::createPage();
    }

    /**
     * Store a new role application.
     */
    public function submit(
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

        return view($this->getBladePath(), compact('applications'));
    }

    protected function buildDropdownData(): array
    {
        return [
            'roles' => $this->applicationService->availableRoles(),
            'documentTypes' => $this->applicationService->availableDocumentTypes(),
        ];
    }

    protected function getBladePath(?string $override = null): string
    {
        $path = parent::getBladePath($override);

        return match ($path) {
            'role.role-applications.index' => 'role-applications.index',
            'role.role-applications.create' => 'role-applications.create',
            'role.role-applications.review' => 'admin(crud).role-applications.review',
            default => $path,
        };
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
