<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Projects;

class ProjectController extends Controller
{
    public function __construct(
        Projects $projects
    ) {
        parent::__construct($projects);
    }

}
