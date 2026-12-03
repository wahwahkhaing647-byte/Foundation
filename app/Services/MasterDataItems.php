<?php

namespace App\Services;

use App\Contracts\MasterDataItemInterface;
use Illuminate\Database\Eloquent\Collection;

class MasterDataItems extends Common
{
    public function __construct(
        private readonly MasterDataItemInterface $masterDataItem
    )
    {
        parent::__construct($masterDataItem);
    }

    public function optionsForCategory(string $categoryKey, ?array $itemKeys = null): Collection
    {
        return $this->masterDataItem->optionsForCategory($categoryKey, $itemKeys);
    }
}
