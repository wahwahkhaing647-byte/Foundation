<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Projects;

class ProjectController extends Controller
{
    public function __construct(Projects $projects)
    {
        parent::__construct($projects);
    }

    public function show($id)
    {
        if (! request()->routeIs('public.projects.show')) {
            return parent::show($id);
        }

        $project = $this->service->findPubliclyVisible((int) $id);
        abort_unless($project, 404);
        $this->authorize('view', $project);

        return view($this->getBladePath(), ['data' => $project]);
    }
}
