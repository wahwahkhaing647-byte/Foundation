<?php

namespace App\Contracts;

use App\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ActivityLogInterface
{
    public function append(array $attributes): ActivityLog;

    public function paginate(array $filters = []): LengthAwarePaginator;

    public function filterOptions(): array;
}
