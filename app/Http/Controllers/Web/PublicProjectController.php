<?php

namespace App\Http\Controllers\Web;

use App\Models\Media;
use App\Models\Project;
use App\Services\Categories;
use App\Services\CurrencyService;
use App\Services\Projects;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicProjectController
{
    public function __construct(
        private readonly Projects $projects,
        private readonly CurrencyService $currency
    ) {}

    public function index(Categories $categories, Request $request): View
    {
        $categories = $categories->visibleOnPublicHome()
            ->where('active_projects_count', '>', 0)
            ->values();
        $requestedCategoryId = $request->query('category');
        $selectedCategoryId = is_scalar($requestedCategoryId)
            ? filter_var($requestedCategoryId, FILTER_VALIDATE_INT)
            : false;
        $selectedCategoryId = $selectedCategoryId === false ? null : $selectedCategoryId;

        if ($selectedCategoryId !== null && ! $categories->contains('id', $selectedCategoryId)) {
            $selectedCategoryId = null;
        }

        $projects = $this->projects->visibleOnPublicHome();

        if ($selectedCategoryId !== null) {
            $projects = $projects
                ->where('category_id', $selectedCategoryId)
                ->values();
        }

        return view('projects.index', [
            'projects' => $projects,
            'categories' => $categories,
            'selectedCategoryId' => $selectedCategoryId,
        ]);
    }

    public function show(int $id): View
    {
        return view('projects.show', [
            'project' => $this->publicProject($id),
            'currency' => $this->currency,
        ]);
    }

    public function cover(int $id): StreamedResponse
    {
        $project = $this->publicProject($id);
        $media = $project->media->first(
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

    private function publicProject(int $id): Project
    {
        return $this->projects->findPubliclyVisible($id)
            ?? abort(404);
    }
}
