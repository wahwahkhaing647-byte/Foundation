<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreFinancialAssistanceApplicationRequest;
use App\Http\Requests\UpdateFinancialAssistanceApplicationRequest;
use App\Models\FinancialAssistanceApplication;
use App\Models\FinancialAssistanceApplicationDocument;
use App\Models\Project;
use App\Services\FinancialAssistanceApplicationService;
use App\Services\CurrencyService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialAssistanceApplicationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly FinancialAssistanceApplicationService $applicationService,
        private readonly CurrencyService $currency
    ) {}

    public function create(Project $project): View
    {
        $this->authorize('create', FinancialAssistanceApplication::class);
        $project = $this->applicationService->projectForApplication($project->getKey());

        return view('financial-assistance-applications.create', [
            'project' => $project,
            'currency' => $this->currency,
        ]);
    }

    public function store(
        StoreFinancialAssistanceApplicationRequest $request,
        Project $project
    ): RedirectResponse {
        $this->authorize('create', FinancialAssistanceApplication::class);
        $validated = $request->validated();
        $documents = $validated['supporting_documents'] ?? [];
        unset($validated['supporting_documents']);

        $application = $this->applicationService->submit(
            $request->user(),
            $project->getKey(),
            $validated,
            $documents
        );

        return redirect()
            ->route('financial-assistance-applications.show', $application)
            ->with('success', 'Your financial assistance application was submitted.');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', FinancialAssistanceApplication::class);
        $applications = $this->applicationService->userApplications($request->user());

        return view('financial-assistance-applications.index', [
            'applications' => $applications,
            'currency' => $this->currency,
        ]);
    }

    public function show(FinancialAssistanceApplication $application): View
    {
        $this->authorize('view', $application);
        $application = $this->applicationService->find($application->getKey())
            ?? abort(404);
        $canReview = request()->user()->can('review assistance applications');
        $canEdit = request()->user()->can('update', $application);

        return view('financial-assistance-applications.show', [
            'application' => $application,
            'canReview' => $canReview,
            'canEdit' => $canEdit,
            'currency' => $this->currency,
        ]);
    }

    public function edit(FinancialAssistanceApplication $application): View
    {
        $this->authorize('update', $application);
        $application = $this->applicationService->find($application->getKey())
            ?? abort(404);

        return view('financial-assistance-applications.create', [
            'application' => $application,
            'project' => $application->project,
            'currency' => $this->currency,
        ]);
    }

    public function update(
        UpdateFinancialAssistanceApplicationRequest $request,
        FinancialAssistanceApplication $application
    ): RedirectResponse {
        $this->authorize('update', $application);
        $validated = $request->validated();
        $documents = $validated['supporting_documents'] ?? [];
        unset($validated['supporting_documents']);

        $application = $this->applicationService->updateOwnApplication(
            $request->user(),
            $application->getKey(),
            $validated,
            $documents
        );

        return redirect()
            ->route('financial-assistance-applications.show', $application)
            ->with('success', 'Your financial assistance application was updated.');
    }

    public function reviewIndex(): View
    {
        $this->authorize('reviewAny', FinancialAssistanceApplication::class);
        $applications = $this->applicationService->reviewApplications();

        return view('financial-assistance-applications.review', [
            'applications' => $applications,
            'currency' => $this->currency,
        ]);
    }

    public function downloadDocument(
        FinancialAssistanceApplication $application,
        FinancialAssistanceApplicationDocument $document
    ): StreamedResponse {
        $this->authorize('view', $application);

        abort_unless(
            (int) $document->financial_assistance_application_id === (int) $application->getKey(),
            404
        );
        abort_unless(Storage::disk('private')->exists($document->file_path), 404);

        return Storage::disk('private')->download(
            $document->file_path,
            $document->original_filename
        );
    }

    public function approve(
        Request $request,
        FinancialAssistanceApplication $application
    ): RedirectResponse {
        $this->authorize('review', $application);
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->applicationService->approve(
            $application->getKey(),
            $request->user(),
            $validated['review_note'] ?? null
        );

        return redirect()
            ->route('financial-assistance-applications.show', $application)
            ->with('success', 'The financial assistance application was approved.');
    }

    public function reject(
        Request $request,
        FinancialAssistanceApplication $application
    ): RedirectResponse {
        $this->authorize('review', $application);
        $validated = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->applicationService->reject(
            $application->getKey(),
            $request->user(),
            $validated['review_note']
        );

        return redirect()
            ->route('financial-assistance-applications.show', $application)
            ->with('success', 'The financial assistance application was rejected.');
    }
}
