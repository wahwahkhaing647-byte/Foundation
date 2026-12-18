<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CategoryProjectSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $creator = User::query()->where('email', 'admin.rbac1331@gmail.com')->first()
            ?? User::query()->firstOrCreate(
                ['email' => 'foundation.seed@example.test'],
                [
                    'first_name' => 'Foundation',
                    'last_name' => 'Seed Account',
                    'password' => Hash::make('LocalOnly!2026'),
                    'email_verified_at' => now(),
                ]
            );

        $categoryStatus = $this->statusId('category-status', 'active');
        $activeProjectStatus = $this->statusId('project-status', 'active');
        $inactiveProjectStatus = $this->statusId('project-status', 'inactive');

        $categories = [
            'Education Assistance' => 'Helping students and families meet essential education costs, from supplies to continued study.',
            'Healthcare Support' => 'Connecting individuals and families with treatment, medicine, and community health services.',
            'Living Expenses Relief' => 'Short-term support for essential household costs during periods of financial hardship.',
            'Skills and Employment' => 'Building practical skills and pathways to stable, sustainable employment.',
            'Emergency Family Support' => 'Rapid assistance for families recovering from unexpected emergencies and displacement.',
        ];

        foreach ($categories as $name => $description) {
            Category::query()->updateOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'created_by' => $creator->id,
                    'status_id' => $categoryStatus,
                ]
            );
        }

        $projects = [
            [
                'code' => 'EDU-2026-101',
                'category' => 'Education Assistance',
                'name' => 'Rural School Supplies Program',
                'description' => 'Providing books, stationery, and learning materials to students in rural communities. The project prioritizes families who have difficulty covering the costs at the start of each school term.',
                'target' => 1850000,
                'start_days' => -14,
                'duration_months' => 8,
                'application_start_days' => -24,
                'application_deadline_days' => 35,
                'status' => $activeProjectStatus,
            ],
            [
                'code' => 'EDU-2026-102',
                'category' => 'Education Assistance',
                'name' => 'First Generation Student Scholarships',
                'description' => 'Supporting first generation students with tuition, transportation, and study expenses so they can continue their education without placing additional strain on household income.',
                'target' => 4200000,
                'start_days' => 18,
                'duration_months' => 10,
                'application_start_days' => 4,
                'application_deadline_days' => 52,
                'status' => $activeProjectStatus,
            ],
            [
                'code' => 'HLT-2026-101',
                'category' => 'Healthcare Support',
                'name' => 'Essential Medicine Access Fund',
                'description' => 'Helping low income patients obtain prescribed essential medicines and complete treatment plans in partnership with local clinics.',
                'target' => 2750000,
                'start_days' => -8,
                'duration_months' => 6,
                'application_start_days' => -18,
                'application_deadline_days' => 28,
                'status' => $activeProjectStatus,
            ],
            [
                'code' => 'HLT-2026-102',
                'category' => 'Healthcare Support',
                'name' => 'Community Clinic Equipment Renewal',
                'description' => 'Renewing basic diagnostic and patient care equipment at community clinics to improve access to reliable primary healthcare.',
                'target' => 6800000,
                'start_days' => 30,
                'duration_months' => 9,
                'application_start_days' => 12,
                'application_deadline_days' => 70,
                'status' => $inactiveProjectStatus,
            ],
            [
                'code' => 'LIV-2026-101',
                'category' => 'Living Expenses Relief',
                'name' => 'Household Essentials Relief',
                'description' => 'Providing short term support for food, utilities, and other essential household costs to families facing temporary income loss.',
                'target' => 3200000,
                'start_days' => -5,
                'duration_months' => 5,
                'application_start_days' => -12,
                'application_deadline_days' => 25,
                'status' => $activeProjectStatus,
            ],
            [
                'code' => 'SKL-2026-101',
                'category' => 'Skills and Employment',
                'name' => 'Youth Vocational Skills Training',
                'description' => 'Offering practical vocational training, work readiness coaching, and job placement support for young adults entering the workforce.',
                'target' => 5100000,
                'start_days' => 12,
                'duration_months' => 7,
                'application_start_days' => 2,
                'application_deadline_days' => 42,
                'status' => $activeProjectStatus,
            ],
            [
                'code' => 'EMG-2026-101',
                'category' => 'Emergency Family Support',
                'name' => 'Emergency Home Repair Grants',
                'description' => 'Helping families repair unsafe homes after storms and other emergencies, with priority given to households with children and older adults.',
                'target' => 7400000,
                'start_days' => -2,
                'duration_months' => 6,
                'application_start_days' => -8,
                'application_deadline_days' => 21,
                'status' => $activeProjectStatus,
            ],
        ];

        foreach ($projects as $data) {
            $projectStart = today()->addDays($data['start_days']);
            $applicationStart = today()->addDays($data['application_start_days']);

            Project::query()->updateOrCreate(
                ['project_code' => $data['code']],
                [
                    'category_id' => Category::query()->where('name', $data['category'])->value('id'),
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'target_fund_amount' => $data['target'],
                    'start_date' => $projectStart->toDateString(),
                    'end_date' => $projectStart->copy()->addMonths($data['duration_months'])->toDateString(),
                    'application_start_date' => $applicationStart->toDateString(),
                    'application_deadline' => today()->addDays($data['application_deadline_days'])->toDateString(),
                    'status_id' => $data['status'],
                    'created_by' => $creator->id,
                ]
            );
        }
    }

    private function statusId(string $categoryKey, string $itemKey): int
    {
        $categoryId = MasterDataCategory::query()
            ->where('key', $categoryKey)
            ->value('id');

        if (! $categoryId) {
            throw new RuntimeException("Seed master data category '{$categoryKey}' before project data.");
        }

        $statusId = MasterDataItem::query()
            ->where('master_data_category_id', $categoryId)
            ->where('key', $itemKey)
            ->value('id');

        if (! $statusId) {
            throw new RuntimeException("Seed master data item '{$itemKey}' for '{$categoryKey}' before project data.");
        }

        return (int) $statusId;
    }
}
