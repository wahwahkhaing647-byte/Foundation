<?php
namespace App\Services;

use App\Contracts\ProjectInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Projects extends Common
{
    public function __construct(ProjectInterface $project)
    {
        parent::__construct($project);
    }

    public function create(array $data): Model
    {
        $data['created_by'] = Auth::id();

        return parent::create($data);
    }
}
