<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FinancialAssistanceApplicationService;
use App\Http\Requests\FinancialAssistanceApplicationServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialAssistanceApplicationController extends Controller
{
    public function __construct(FinancialAssistanceApplicationService $applicationService)
    {
        parent::__construct($applicationService);
    }

    public function submit(
        FinancialAssistanceApplicationServiceRequest $request
    ): RedirectResponse {
        $application = $this->service->submit(
            $request->user(),
            (int) $request->route('project'),
            $request->validated()
        );

        return redirect()
            ->route('financial-assistance-applications.show', $application)
            ->with('success', 'Your financial assistance application was submitted.');
    }

    public function updateOwn(
        FinancialAssistanceApplicationServiceRequest $request
    ): RedirectResponse {
        $application = $this->service->updateOwnApplication(
            $request->user(),
            (int) $request->route('application'),
            $request->validated()
        );

        return redirect()
            ->route('financial-assistance-applications.show', $application)
            ->with('success', 'Your financial assistance application was updated.');
    }

    public function downloadDocument(Request $request): StreamedResponse
    {
        $application = $this->service->findById(
            (int) $request->route('application')
        );
        $this->authorize('view', $application);

        $media = $application->media()
            ->findOrFail((int) $request->route('document'));

        abort_unless(Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->download(
            $media->url,
            $media->original_filename ?? basename($media->url),
            [
                'Content-Type' => $media->mime_type ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
