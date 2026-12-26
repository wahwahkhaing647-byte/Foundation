<?php
namespace Database\Seeders;

use App\Models\MasterDataCategory;
use Illuminate\Database\Seeder;

class MasterDataCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'key'         => 'status',
                'name'        => 'General Status',
                'description' => 'Common status values for application records.',
                'sort_order'  => 1,
            ],
            [
                'key'         => 'order-status',
                'name'        => 'Order Status',
                'description' => 'Order processing statuses.',
                'sort_order'  => 2,
            ],
            [
                'key'         => 'project-status',
                'name'        => 'Project Status',
                'description' => 'Project lifecycle statuses.',
                'sort_order'  => 2,
            ],
            [
                'key'         => 'financial-assistance-application-status',
                'name'        => 'Financial Assistance Application Status',
                'description' => 'Review statuses for financial assistance applications.',
                'sort_order'  => 13,
            ],
            [
                'key'         => 'category-status',
                'name'        => 'Category Status',
                'description' => 'Active and inactive states for categories.',
                'sort_order'  => 12,
            ],
            [
                'key'         => 'payment-status',
                'name'        => 'Payment Status',
                'description' => 'Payment transaction statuses.',
                'sort_order'  => 3,
            ],
            [
                'key'         => 'payment-method',
                'name'        => 'Payment Method',
                'description' => 'Available payment methods.',
                'sort_order'  => 4,
            ],
            [
                'key'         => 'shipping-status',
                'name'        => 'Shipping Status',
                'description' => 'Shipment and delivery statuses.',
                'sort_order'  => 5,
            ],
            [
                'key'         => 'priority',
                'name'        => 'Priority',
                'description' => 'Common task and request priorities.',
                'sort_order'  => 6,
            ],
            [
                'key'         => 'gender',
                'name'        => 'Gender',
                'description' => 'General gender options where required.',
                'sort_order'  => 7,
            ],
            [
                'key'         => 'yes-no',
                'name'        => 'Yes / No',
                'description' => 'Common boolean selection options.',
                'sort_order'  => 8,
            ],
            [
                'key'         => 'currency',
                'name'        => 'Currency',
                'description' => 'Currencies used when displaying project and assistance amounts.',
                'sort_order'  => 9,
            ],
            [
                'key'         => 'document_type',
                'name'        => 'Document Type',
                'description' => 'Document classifications used by role applications.',
                'sort_order'  => 10,
            ],
            [
                'key'         => 'contact-message-status',
                'name'        => 'Contact Message Status',
                'description' => 'Administrative review statuses for contact messages.',
                'sort_order'  => 14,
            ],
            [
                'key' => 'operating-expense-category',
                'name' => 'Operating Expense Category',
                'description' => 'Categories used to classify foundation operating expenses.',
                'sort_order' => 15,
            ],
            [
                'key' => 'operating-expense-status',
                'name' => 'Operating Expense Status',
                'description' => 'Workflow statuses for operating expense records.',
                'sort_order' => 16,
            ],
        ];

        foreach ($categories as $category) {
            MasterDataCategory::firstOrCreate(
                ['key' => $category['key']],
                [
                    'name'        => $category['name'],
                    'description' => $category['description'],
                    'sort_order'  => $category['sort_order'],
                    'is_active'   => true,
                ]
            );
        }
    }
}
