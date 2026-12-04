<?php

namespace App\Http\Controllers\Web;

use App\Models\Category;
use App\Models\Media;
use App\Services\Categories;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicCategoryController
{
    public function __construct(private readonly Categories $categories) {}

    public function index(): View
    {
        return view('categories.public-index', [
            'categories' => $this->categories->categoriesWithPublicProjects(),
        ]);
    }

    public function cover(int $id): StreamedResponse
    {
        $category = $this->publicCategory($id);
        $media = $category->media->first(
            static fn (Media $media): bool => in_array(
                $media->mime_type,
                ['image/jpeg', 'image/png', 'image/webp'],
                true
            )
        );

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

    private function publicCategory(int $id): Category
    {
        return $this->categories->findPubliclyVisible($id)
            ?? abort(404);
    }
}
