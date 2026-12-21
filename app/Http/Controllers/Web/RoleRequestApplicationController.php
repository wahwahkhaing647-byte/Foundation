<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequestApplicationServiceRequest;
use App\Models\Media;
use App\Services\RoleRequestApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoleRequestApplicationController extends Controller
{
    private RoleRequestApplicationService $roleRequestApplicationService;

    public function __construct(
        RoleRequestApplicationService $roleRequestApplicationService
    ) {
        parent::__construct($roleRequestApplicationService);
        $this->roleRequestApplicationService = $roleRequestApplicationService;
    }

    public function index()
    {
        return view($this->getBladePath(), [
            'applications' => $this->roleRequestApplicationService->allByRole(),
        ]);
    }

    /**
     * Approve a role request application.
     */
    public function approve(
        RoleRequestApplicationServiceRequest $request
    ): RedirectResponse {
        $this->roleRequestApplicationService->approve(
            (int) $request->route('roleRequestApplication'),
            $request->user(),
            $request->validated('review_note')
        );

        return redirect()
            ->back()
            ->with(
                'success',
                $this->customMessages->getMessage(
                    $this->customVariables->get('UD_SUCC')
                )
            );
    }

    /**
     * Reject a role request application.
     */
    public function reject(
        RoleRequestApplicationServiceRequest $request
    ): RedirectResponse {
        $this->roleRequestApplicationService->reject(
            (int) $request->route('roleRequestApplication'),
            $request->user(),
            $request->validated('review_note')
        );

        return redirect()
            ->back()
            ->with(
                'success',
                $this->customMessages->getMessage(
                    $this->customVariables->get('UD_SUCC')
                )
            );
    }

    public function downloadDocument(Request $request): StreamedResponse
    {
        $media = $this->documentForRequest($request);

        return Storage::disk('private')->download(
            $media->url,
            $media->original_filename ?? basename($media->url),
            [
                'Content-Type'           => $media->mime_type ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function viewDocument(Request $request): StreamedResponse
    {
        $media = $this->documentForRequest($request);

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            [
                'Content-Type' => $media->mime_type ?? 'application/octet-stream',
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    private function documentForRequest(Request $request): Media
    {
        $application = $this->roleRequestApplicationService->findById(
            (int) $request->route('roleRequestApplication')
        );
        $this->authorize('view', $application);

        $media = $application->media()
            ->findOrFail((int) $request->route('document'));

        abort_unless(Storage::disk('private')->exists($media->url), 404);

        return $media;
    }
}
