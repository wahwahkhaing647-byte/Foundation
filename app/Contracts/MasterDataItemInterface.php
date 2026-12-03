<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface MasterDataItemInterface extends BaseInterface
{
    public function optionsForCategory(string $categoryKey, ?array $itemKeys = null): Collection;
}
