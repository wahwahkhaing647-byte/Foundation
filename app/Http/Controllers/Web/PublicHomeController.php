<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Services\PublicHomeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicHomeController extends Controller
{
    public function __invoke(
        Request $request,
        PublicHomeService $home
    ): RedirectResponse|View {
        $dashboardUrl = $home->adminDashboardUrlFor($request->user());

        if ($dashboardUrl !== null) {
            return redirect()->to($dashboardUrl);
        }

        return view('home', $home->pageData());
    }

    public function categoryImage(int $id, PublicHomeService $home, Request $request): StreamedResponse
    {
        $media = $home->categoryImage($id);

        if (! $media && $request->user()?->can('view categories')) {
            $category = Category::query()->with('media')->find($id);

            if ($category) {
                $this->authorize('view', $category);
                $media = $category->media->first(
                    static fn (Media $media): bool => in_array(
                        $media->mime_type,
                        ['image/jpeg', 'image/png', 'image/webp'],
                        true
                    )
                );
            }
        }

        abort_unless($media && Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->response(
            $media->url,
            null,
            [
                'Content-Type' => $media->mime_type,
                'Cache-Control' => 'public, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

}
