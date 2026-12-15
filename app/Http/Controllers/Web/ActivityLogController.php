<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivityLogFilterRequest;
use App\Services\ActivityLogService;

class ActivityLogController extends Controller
{
    public function __construct(ActivityLogService $activityLogs)
    {
        parent::__construct($activityLogs);
    }

    public function index()
    {
        $request = app(ActivityLogFilterRequest::class);
        $filters = $request->validated();

        return view('admin.activity-logs.index', [
            ...$this->service->getIndexData($filters),
            'filters' => $filters,
        ]);
    }
}
