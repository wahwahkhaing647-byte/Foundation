<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialAssistancePaymentSelectionRequest;
use App\Http\Requests\FinancialAssistanceApplicationServiceRequest;
use App\Models\FinancialAssistanceApplication;
use App\Models\User;
use App\Services\FinancialAssistanceApplicationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialAssistanceApplicationController extends Controller
{
    public function __construct(FinancialAssistanceApplicationService $service)
    {
        parent::__construct($service);
    }

    protected function createResource(array $data): Model
    {
        return $this->service->submit(
            request()->user(),
            (int) request()->route('project'),
            $data
        );
    }

    protected function updateResource($model, array $data): Model
    {
        return $this->service->updateOwnApplication(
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

        $routePrefix = request()->routeIs('role.*') ? 'role.' : '';
        $parameters = request()->route('roleSlug')
            ? [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data['id'],
            ]
            : ['id' => $data['id']];

        return redirect()
            ->route($routePrefix . 'financial-assistance-applications.show', $parameters)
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
        $application = $this->service->approve(
            (int) $request->route('application'),
            $request->user(),
            $request->validated('review_note'),
            (float) $request->validated('approved_amount')
        );

        return $this->redirectToReviewApplication($application, $roleSlug);
    }

    public function reject(
        FinancialAssistanceApplicationServiceRequest $request
    ): RedirectResponse {
        $application = $this->service->reject(
            (int) $request->route('application'),
            $request->user(),
            (string) $request->validated('review_note')
        );

        return $this->redirectToApplication($application);
    }

    public function savePaymentSelection(
        FinancialAssistancePaymentSelectionRequest $request
    ): RedirectResponse {
        $application = $this->service->savePaymentSelection(
            (int) $request->route('id'),
            $request->user(),
            $request->validated()
        );

        return $this->generateResponse(
            $application->toArray(),
            $this->successMessage('UD_SUCC')
        );
    }

    public function downloadDocument(Request $request): StreamedResponse
    {
        $media = $this->service->documentForDownload(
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

        return $this->service->exportReviewCsv($filters);
    }

    private function redirectToApplication(
        FinancialAssistanceApplication $application
    ): RedirectResponse {
        $routePrefix = request()->routeIs('role.*') ? 'role.' : '';
        $parameters = request()->route('roleSlug')
            ? [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $application,
            ]
            : ['id' => $application];

        return redirect()
            ->route($routePrefix . 'financial-assistance-applications.show', $parameters)
            ->with(
                'success',
                $this->successMessage('UD_SUCC')
            );
    }

    private function redirectToReviewApplication(
        FinancialAssistanceApplication $application,
        ?string $roleSlug = null
    ): RedirectResponse {
        $roleSlug ??= request()->route('roleSlug');
        $routeName = $roleSlug
            ? 'role.financial-assistance-applications.review.show'
            : 'financial-assistance-applications.review.show';
        $parameters = $roleSlug
            ? ['roleSlug' => $roleSlug, 'id' => $application->getKey()]
            : ['id' => $application->getKey()];

        return redirect()
            ->route($routeName, $parameters)
            ->with('success', 'Application approved. The amount is reserved until payment is marked as paid.');
    }

    private function successMessage(string $key): string
    {
        return $this->customMessages->getMessage(
            $this->customVariables->get($key)
        );
    }
}
