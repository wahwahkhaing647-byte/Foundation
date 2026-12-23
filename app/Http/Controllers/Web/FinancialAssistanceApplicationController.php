<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialAssistanceApplicationServiceRequest;
use App\Exports\FinancialAssistanceApplicationCsvExporter;
use App\Models\FinancialAssistanceApplication;
use App\Models\User;
use App\Services\FinancialAssistanceApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialAssistanceApplicationController extends Controller
{
    public function __construct(
        private readonly FinancialAssistanceApplicationService $applications,
        private readonly FinancialAssistanceApplicationCsvExporter $csvExporter
    ) {
        parent::__construct($applications);
    }

    protected function createResource(array $data): FinancialAssistanceApplication
    {
        return $this->applications->submit(
            request()->user(),
            (int) request()->route('project'),
            $data
        );
    }

    protected function updateResource($model, array $data): FinancialAssistanceApplication
    {
        return $this->applications->updateOwnApplication(
            request()->user(),
            (int) $model->getKey(),
            $data
        );
    }

    public function show($id)
    {
        $id = request()->route('id') ?? $id;
        $model = $this->fetchResource($id);

        $this->authorize('view', $model);

        $user = request()->user();

        if (
            $model instanceof FinancialAssistanceApplication
            && $user instanceof User
            && ($model->isOwnedBy($user) || $user->can('manage disbursements'))
        ) {
            $model->load('disbursement.disburser');
        }

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($model))
            : view($this->getBladePath(), ['data' => $model]);
    }

    protected function generateResponse(array $data = [], ?string $message = null)
    {
        if ($this->isApiRequest()) {
            return parent::generateResponse($data, $message);
        }

        return $this->applicationRoute('show', (string) $data['id'])
            ->with('success', $message);
    }

    public function approve(
        FinancialAssistanceApplicationServiceRequest $request
    ): RedirectResponse {
        return $this->approveApplication($request);
    }

    public function approveForRole(
        FinancialAssistanceApplicationServiceRequest $request,
        string $roleSlug
    ): RedirectResponse {
        return $this->approveApplication($request, $roleSlug);
    }

    private function approveApplication(
        FinancialAssistanceApplicationServiceRequest $request,
        ?string $roleSlug = null
    ): RedirectResponse {
        $application = $this->applications->approve(
            (int) $request->route('application'),
            $request->user(),
            $request->validated('review_note'),
            (float) $request->validated('approved_amount')
        );

        return $this->applicationRoute('review.show', $application, $roleSlug)
            ->with('success', 'Application approved. The amount is reserved until payment is marked as paid.');
    }

    public function reject(
        FinancialAssistanceApplicationServiceRequest $request
    ): RedirectResponse {
        $application = $this->applications->reject(
            (int) $request->route('application'),
            $request->user(),
            (string) $request->validated('review_note')
        );

        return $this->applicationRoute('show', $application)
            ->with('success', $this->successMessage('UD_SUCC'));
    }

    public function downloadDocument(Request $request): StreamedResponse
    {
        $media = $this->applications->documentForDownload(
            $request->user(),
            (int) $request->route('application'),
            (int) $request->route('document')
        );

        abort_unless(Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->download(
            $media->url,
            $media->original_filename ?? basename($media->url),
            [
                'Content-Type'           => $media->mime_type ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function exportReview(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);
        $applications = $this->applications->reviewExportQuery($filters);

        return response()->streamDownload(function () use ($applications): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                $this->csvExporter->write($applications, $output);
            } finally {
                fclose($output);
            }
        }, 'financial-assistance-applications-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function applicationRoute(
        string $destination,
        FinancialAssistanceApplication|int|string $application,
        ?string $roleSlug = null
    ): RedirectResponse {
        $roleSlug ??= request()->route('roleSlug');
        $routeName = ($roleSlug ? 'role.' : '')
            .'financial-assistance-applications.'.$destination;
        $applicationId = $application instanceof FinancialAssistanceApplication
            ? $application->getKey()
            : $application;
        $parameters = $roleSlug
            ? ['roleSlug' => $roleSlug, 'id' => $applicationId]
            : ['id' => $applicationId];

        return redirect()->route($routeName, $parameters);
    }

    private function successMessage(string $key): string
    {
        return $this->customMessages->getMessage(
            $this->customVariables->get($key)
        );
    }
}
