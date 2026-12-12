<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialAssistancePaymentSelectionRequest;
use App\Http\Requests\FinancialAssistanceApplicationServiceRequest;
use App\Models\FinancialAssistanceApplication;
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
        $application = $this->service->approve(
            (int) $request->route('application'),
            $request->user(),
            $request->validated('review_note'),
            (float) $request->validated('approved_amount')
        );

        return $this->redirectToApplication($application);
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

    private function successMessage(string $key): string
    {
        return $this->customMessages->getMessage(
            $this->customVariables->get($key)
        );
    }
}
