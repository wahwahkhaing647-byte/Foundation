<?php

namespace App\Console\Commands;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedOperatingExpenseMasterData extends Command
{
    private const CATEGORIES = [
        'operating-expense-category' => [
            'name' => 'Operating Expense Category',
            'description' => 'Categories used to classify foundation operating expenses.',
            'sort_order' => 15,
        ],
        'operating-expense-status' => [
            'name' => 'Operating Expense Status',
            'description' => 'Workflow statuses for operating expense records.',
            'sort_order' => 16,
        ],
    ];

    private const ITEMS = [
        'operating-expense-category' => [
            ['key' => 'salaries-wages', 'value' => 'Salaries & Wages', 'label' => 'Salaries & Wages'],
            ['key' => 'hosting-domain', 'value' => 'Hosting & Domain', 'label' => 'Hosting & Domain'],
            ['key' => 'internet-communication', 'value' => 'Internet & Communication', 'label' => 'Internet & Communication'],
            ['key' => 'transportation', 'value' => 'Transportation', 'label' => 'Transportation'],
            ['key' => 'office-supplies', 'value' => 'Office Supplies', 'label' => 'Office Supplies'],
            ['key' => 'utilities', 'value' => 'Utilities', 'label' => 'Utilities'],
            ['key' => 'banking-fees', 'value' => 'Banking Fees', 'label' => 'Banking Fees'],
            ['key' => 'volunteer-support', 'value' => 'Volunteer Support', 'label' => 'Volunteer Support'],
            ['key' => 'volunteer-reimbursement', 'value' => 'Volunteer Reimbursement', 'label' => 'Volunteer Reimbursement'],
            ['key' => 'other-operating-expenses', 'value' => 'Other Operating Expenses', 'label' => 'Other Operating Expenses'],
        ],
        'operating-expense-status' => [
            ['key' => 'draft', 'value' => 'Draft', 'label' => 'Draft'],
            ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
            ['key' => 'approved', 'value' => 'Approved', 'label' => 'Approved'],
            ['key' => 'rejected', 'value' => 'Rejected', 'label' => 'Rejected'],
            ['key' => 'paid', 'value' => 'Paid', 'label' => 'Paid'],
            ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
        ],
    ];

    protected $signature = 'foundation:seed-operating-expense-master-data';

    protected $description = 'Add only Operating Expenses Master Data categories and items.';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Operating Expenses Master Data can only be seeded in local or testing environments.');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            foreach (self::CATEGORIES as $key => $attributes) {
                $category = MasterDataCategory::query()->firstOrCreate(
                    ['key' => $key],
                    [
                        ...$attributes,
                        'is_active' => true,
                    ]
                );

                foreach (self::ITEMS[$key] as $index => $item) {
                    MasterDataItem::query()->firstOrCreate(
                        [
                            'master_data_category_id' => $category->getKey(),
                            'key' => $item['key'],
                        ],
                        [
                            'value' => $item['value'],
                            'label' => $item['label'],
                            'description' => null,
                            'sort_order' => $index + 1,
                            'is_active' => true,
                        ]
                    );
                }
            }
        });

        $this->info('Operating Expenses Master Data is ready.');

        return self::SUCCESS;
    }
}
