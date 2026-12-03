<?php

namespace App\Repositories;

use App\Contracts\MasterDataItemInterface;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Collection;

class MasterDataItemRepository extends BaseRepository implements MasterDataItemInterface
{
    public function __construct()
    {
        parent::__construct('MasterDataItem');
    }

    public function optionsForCategory(string $categoryKey, ?array $itemKeys = null): Collection
    {
        return MasterDataItem::query()
            ->where('is_active', true)
            ->whereHas('category', static fn ($query) => $query
                ->where('key', $categoryKey)
                ->where('is_active', true))
            ->when($itemKeys !== null, static fn ($query) => $query->whereIn('key', $itemKeys))
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'master_data_category_id', 'key', 'value', 'label']);
    }
}
