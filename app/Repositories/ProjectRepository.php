<?php
namespace App\Repositories;

use App\Contracts\ProjectInterface;

class ProjectRepository extends BaseRepository implements ProjectInterface
{
    public function __construct()
    {
        parent::__construct('Project');
    }
}
