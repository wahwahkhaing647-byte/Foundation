<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Categories;

class CategoryController extends Controller
{
    public function __construct(private readonly Categories $categories)
    {
        parent::__construct($categories);
    }

    protected function buildDropdownData(): array
    {
        $dropdowns = parent::buildDropdownData();
        $dropdowns['statusDropdown'] = $this->categories
            ->statusOptions()
            ->mapWithKeys(static fn ($status): array => [
                $status->id => $status->label ?? $status->value,
            ])
            ->all();

        return $dropdowns;
    }
}
