<?php

namespace App\Rules;

use App\Models\MasterDataCategory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

final class MasterDataItemRule
{
    public static function inCategory(string $categoryKey, ?array $itemKeys = null): Exists
    {
        $categoryId = MasterDataCategory::query()
            ->where('key', $categoryKey)
            ->where('is_active', true)
            ->value('id');

        $rule = Rule::exists('master_data_items', 'id')
            ->where('master_data_category_id', $categoryId)
            ->where('is_active', true);

        if ($itemKeys !== null) {
            $rule->whereIn('key', $itemKeys);
        }

        return $rule;
    }
}
