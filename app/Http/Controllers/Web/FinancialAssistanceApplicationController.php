<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreFinancialAssistanceApplicationRequest;
use App\Http\Requests\UpdateFinancialAssistanceApplicationRequest;
use App\Http\Controllers\Controller;
use App\Models\FinancialAssistanceApplication;
use App\Models\FinancialAssistanceApplicationDocument;
use App\Models\Project;
use App\Services\FinancialAssistanceApplicationService;
use App\Services\CurrencyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialAssistanceApplicationController extends Controller
{
    public function __construct(
        private readonly FinancialAssistanceApplicationService $applicationService,
        private readonly CurrencyService $currency
    ) {
        parent::__construct($applicationService);
    }

    public function create(Project $project): View
    {
        return parent::createPage();
    }

    public function submit(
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

    public function index(): View
    {
        $this->authorize('viewAny', FinancialAssistanceApplication::class);
        $applications = $this->applicationService->userApplications(request()->user());

        return view($this->getBladePath(), [
            'applications' => $applications,
            'currency' => $this->currency,
        ]);
    }

    public function applicationShow(FinancialAssistanceApplication $application): View
    {
        return parent::show($application->getKey());
    }

    public function edit(FinancialAssistanceApplication $application): View
    {
        return parent::editPage($application->getKey());
    }

    public function updateOwn(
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

        return view($this->getBladePath(), [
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

    protected function buildDropdownData(): array
    {
        $routeProject = request()->route('project');

        return [
            ...(! $routeProject instanceof Project
                ? []
                : ['project' => $this->applicationService->projectForApplication($routeProject->getKey())]),
            'currency' => $this->currency,
        ];
    }

    protected function getBladePath(?string $override = null): string
    {
        if ($override === null && request()->routeIs('financial-assistance-applications.edit')) {
            $override = 'financial-assistance-applications.create';
        }

        return parent::getBladePath($override);
    }
}
