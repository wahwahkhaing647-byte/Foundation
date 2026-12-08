<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->paragraph(),
            'created_by' => User::factory(),
            'status_id' => $this->statusId('active'),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status_id' => $this->statusId('inactive')]);
    }

    private function statusId(string $key): int
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'category-status'],
            ['name' => 'Category Status', 'is_active' => true]
        );

        return MasterDataItem::query()->firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key' => $key,
            ],
            [
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'is_active' => true,
            ]
        )->id;
    }
}
