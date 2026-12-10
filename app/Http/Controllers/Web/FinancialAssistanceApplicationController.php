<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreFinancialAssistanceApplicationRequest;
use App\Http\Requests\UpdateFinancialAssistanceApplicationRequest;
use App\Http\Controllers\Controller;
use App\Models\FinancialAssistanceApplication;
use App\Models\FinancialAssistanceApplicationDocument;
use App\Models\Address;
use App\Models\Project;
use App\Models\User;
use App\Services\FinancialAssistanceApplicationService;
use App\Services\CurrencyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
        $profileAddress = $this->profileAddress($request->user());

        if (! $profileAddress) {
            throw ValidationException::withMessages([
                'home_address' => 'Add an address to your Profile before submitting this application.',
            ]);
        }

        $validated['home_address'] = $this->formatAddress($profileAddress);
        $validated = [...$validated, ...$this->applicationAddressData($profileAddress)];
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
        $applicationAddress = $application->addresses()
            ->with(['country', 'state', 'district', 'township', 'ward', 'street'])
            ->first() ?? $this->profileAddress($request->user());

        if (! $applicationAddress) {
            throw ValidationException::withMessages([
                'home_address' => 'Add an address to your Profile before updating this application.',
            ]);
        }

        $validated['home_address'] = $this->formatAddress($applicationAddress);
        $validated = [...$validated, ...$this->applicationAddressData($applicationAddress)];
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
        $profileAddress = $this->profileAddress(request()->user());
        $routeApplication = request()->route('application');
        $applicationAddress = $routeApplication instanceof FinancialAssistanceApplication
            ? $routeApplication->addresses()
                ->with(['country', 'state', 'district', 'township', 'ward', 'street'])
                ->first()
            : null;
        $addressForForm = $applicationAddress ?? $profileAddress;

        return [
            ...(! $routeProject instanceof Project
                ? []
                : ['project' => $this->applicationService->projectForApplication($routeProject->getKey())]),
            'currency' => $this->currency,
            'profileAddress' => $profileAddress,
            'applicationAddress' => $applicationAddress,
            'homeAddressText' => $addressForForm ? $this->formatAddress($addressForForm) : null,
            'hasAddressForApplication' => $addressForForm !== null,
        ];
    }

    private function profileAddress(User $user): ?Address
    {
        return $user->addresses()
            ->with(['country', 'state', 'district', 'township', 'ward', 'street'])
            ->orderByDesc('is_default')
            ->latest()
            ->first();
    }

    private function formatAddress(Address $address): string
    {
        return collect([
            $address->address_line_2,
            $address->building_name,
            $address->unit_number,
            $address->address_line_1,
            $address->street?->name,
            $address->ward?->name,
            $address->township?->name,
            $address->district?->name,
            $address->state?->name,
            $address->country?->name,
            $address->landmark,
        ])->filter()->unique()->implode(', ');
    }

    private function applicationAddressData(Address $address): array
    {
        return [
            'country_id' => $address->country_id,
            'state_id' => $address->state_id,
            'district_id' => $address->district_id,
            'township_id' => $address->township_id,
            'ward_id' => $address->ward_id,
            'address_line_1' => $address->address_line_1 ?: $address->street?->name,
            'address_line_2' => $address->address_line_2,
            'building_name' => $address->building_name,
            'unit_number' => $address->unit_number,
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
