<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        $projectStart = today()->addDays(fake()->numberBetween(-20, 20));
        $projectEnd = $projectStart->copy()->addMonths(fake()->numberBetween(3, 12));
        $applicationStart = $projectStart->copy()->subDays(fake()->numberBetween(7, 30));
        $applicationDeadline = $projectStart->copy()->addDays(fake()->numberBetween(20, 60));

        return [
            'category_id' => Category::factory(),
            'project_code' => 'PRJ-' . Str::upper(fake()->unique()->bothify('####-???')),
            'name' => fake()->unique()->catchPhrase(),
            'description' => fake()->paragraphs(3, true),
            'target_fund_amount' => fake()->numberBetween(10, 500) * 1000,
            'start_date' => $projectStart->toDateString(),
            'end_date' => $projectEnd->toDateString(),
            'application_start_date' => $applicationStart->toDateString(),
            'application_deadline' => $applicationDeadline->toDateString(),
            'status_id' => $this->statusId('active'),
            'created_by' => User::factory(),
        ];
    }

    public function withStatus(string $key): static
    {
        return $this->state(fn () => ['status_id' => $this->statusId($key)]);
    }

    private function statusId(string $key): int
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'project-status'],
            ['name' => 'Project Status', 'is_active' => true]
        );

        return MasterDataItem::query()->firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key' => $key,
            ],
            [
                'value' => Str::headline($key),
                'label' => Str::headline($key),
                'is_active' => true,
            ]
        )->id;
    }
}
