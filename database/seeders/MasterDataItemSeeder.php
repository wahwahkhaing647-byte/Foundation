<?php
namespace Database\Seeders;

use App\Models\Category;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Project;
use Illuminate\Database\Seeder;
use RuntimeException;

class MasterDataItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'project-status'  => [
                ['key' => 'active', 'value' => 'Active', 'label' => 'Active'],
                ['key' => 'inactive', 'value' => 'Inactive', 'label' => 'Inactive'],
            ],
            'financial-assistance-application-status' => [
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'approved', 'value' => 'Approved', 'label' => 'Approved'],
                ['key' => 'rejected', 'value' => 'Rejected', 'label' => 'Rejected'],
            ],

            'order-status'    => [
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'confirmed', 'value' => 'Confirmed', 'label' => 'Confirmed'],
                ['key' => 'processing', 'value' => 'Processing', 'label' => 'Processing'],
                ['key' => 'shipped', 'value' => 'Shipped', 'label' => 'Shipped'],
                ['key' => 'completed', 'value' => 'Completed', 'label' => 'Completed'],
                ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
                ['key' => 'refunded', 'value' => 'Refunded', 'label' => 'Refunded'],
            ],
            'status'          => [
                ['key' => 'active', 'value' => 'Active', 'label' => 'Active'],
                ['key' => 'inactive', 'value' => 'Inactive', 'label' => 'Inactive'],
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'approved', 'value' => 'Approved', 'label' => 'Approved'],
                ['key' => 'rejected', 'value' => 'Rejected', 'label' => 'Rejected'],
            ],
            'category-status' => [
                ['key' => 'active', 'value' => 'Active', 'label' => 'Active'],
                ['key' => 'inactive', 'value' => 'Inactive', 'label' => 'Inactive'],
            ],

            'document_type' => [
                ['key' => 'identity-document', 'value' => 'Identity Document', 'label' => 'Identity document'],
                ['key' => 'resume', 'value' => 'Resume', 'label' => 'Resume / CV'],
                ['key' => 'certificate', 'value' => 'Certificate', 'label' => 'Certificate'],
                ['key' => 'supporting-document', 'value' => 'Supporting Document', 'label' => 'Supporting document'],
            ],

            'payment-status'  => [
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'processing', 'value' => 'Processing', 'label' => 'Processing'],
                ['key' => 'paid', 'value' => 'Paid', 'label' => 'Paid'],
                ['key' => 'received', 'value' => 'Received', 'label' => 'Received'],
                ['key' => 'rejected', 'value' => 'Rejected', 'label' => 'Rejected'],
                ['key' => 'submitted', 'value' => 'Awaiting admin review', 'label' => 'Awaiting admin review'],
                ['key' => 'awaiting_collection', 'value' => 'Awaiting cash collection', 'label' => 'Awaiting cash collection'],
                ['key' => 'failed', 'value' => 'Failed', 'label' => 'Failed'],
                ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
                ['key' => 'refunded', 'value' => 'Refunded', 'label' => 'Refunded'],
            ],

            'payment-method'  => [
                ['key' => 'cash', 'value' => 'Cash', 'label' => 'Cash'],
                ['key' => 'card', 'value' => 'Credit / Debit Card', 'label' => 'Card'],
                ['key' => 'bank-transfer', 'value' => 'Bank Transfer', 'label' => 'Bank Transfer'],
                ['key' => 'mobile-wallet', 'value' => 'Mobile Wallet', 'label' => 'Mobile Wallet'],
                ['key' => 'online-payment', 'value' => 'Online Payment', 'label' => 'Online Payment'],
            ],

            'shipping-status' => [
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'ready-for-pickup', 'value' => 'Ready for Pickup', 'label' => 'Ready for Pickup'],
                ['key' => 'picked-up', 'value' => 'Picked Up', 'label' => 'Picked Up'],
                ['key' => 'in-transit', 'value' => 'In Transit', 'label' => 'In Transit'],
                ['key' => 'out-for-delivery', 'value' => 'Out for Delivery', 'label' => 'Out for Delivery'],
                ['key' => 'delivered', 'value' => 'Delivered', 'label' => 'Delivered'],
                ['key' => 'failed', 'value' => 'Delivery Failed', 'label' => 'Delivery Failed'],
                ['key' => 'returned', 'value' => 'Returned', 'label' => 'Returned'],
            ],

            'priority'        => [
                ['key' => 'low', 'value' => 'Low', 'label' => 'Low'],
                ['key' => 'medium', 'value' => 'Medium', 'label' => 'Medium'],
                ['key' => 'high', 'value' => 'High', 'label' => 'High'],
                ['key' => 'urgent', 'value' => 'Urgent', 'label' => 'Urgent'],
            ],

            'gender'          => [
                ['key' => 'male', 'value' => 'Male', 'label' => 'Male'],
                ['key' => 'female', 'value' => 'Female', 'label' => 'Female'],
                ['key' => 'other', 'value' => 'Other', 'label' => 'Other'],
                ['key' => 'prefer-not-to-say', 'value' => 'Prefer not to say', 'label' => 'Prefer not to say'],
            ],

            'yes-no'          => [
                ['key' => 'yes', 'value' => 'Yes', 'label' => 'Yes'],
                ['key' => 'no', 'value' => 'No', 'label' => 'No'],
            ],

            'currency'        => [
                ['key' => 'mmk', 'value' => 'MMK', 'label' => 'Myanmar Kyat'],
            ],
            'contact-message-status' => [
                ['key' => 'new', 'value' => 'New', 'label' => 'New'],
                ['key' => 'in-progress', 'value' => 'In Progress', 'label' => 'In Progress'],
                ['key' => 'reviewed', 'value' => 'Reviewed', 'label' => 'Reviewed'],
                ['key' => 'closed', 'value' => 'Closed', 'label' => 'Closed'],
            ],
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

        foreach ($items as $categoryKey => $categoryItems) {
            $category = MasterDataCategory::where('key', $categoryKey)->first();

            if (! $category) {
                throw new RuntimeException(
                    "Master Data Category '{$categoryKey}' does not exist. Run MasterDataCategorySeeder first."
                );
            }

            foreach ($categoryItems as $index => $item) {
                MasterDataItem::firstOrCreate(
                    [
                        'master_data_category_id' => $category->id,
                        'key'                     => $item['key'],
                    ],
                    [
                        'value'       => $item['value'],
                        'label'       => $item['label'],
                        'description' => null,
                        'sort_order'  => $index + 1,
                        'is_active'   => true,
                    ]
                );
            }
        }

        $projectStatusCategory = MasterDataCategory::where('key', 'project-status')->first();

        if ($projectStatusCategory) {
            $obsoleteProjectStatuses = MasterDataItem::query()
                ->where('master_data_category_id', $projectStatusCategory->id)
                ->whereNotIn('key', ['active', 'inactive'])
                ->get(['id']);
            $inactiveStatusId = MasterDataItem::query()
                ->where('master_data_category_id', $projectStatusCategory->id)
                ->where('key', 'inactive')
                ->value('id');

            if ($obsoleteProjectStatuses->isNotEmpty() && ! $inactiveStatusId) {
                throw new RuntimeException('Inactive project status was not seeded.');
            }

            if ($obsoleteProjectStatuses->isNotEmpty()) {
                Project::query()
                    ->whereIn('status_id', $obsoleteProjectStatuses->pluck('id'))
                    ->update(['status_id' => $inactiveStatusId]);

                MasterDataItem::query()
                    ->whereIn('id', $obsoleteProjectStatuses->pluck('id'))
                    ->update(['is_active' => false]);
            }
        }

        $categoryStatusItems = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'category-status'))
            ->get()
            ->keyBy('key');

        $legacyStatuses = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'status'))
            ->get(['id', 'key']);

        foreach ($legacyStatuses as $legacyStatus) {
            $categoryStatus = $categoryStatusItems->get(
                $legacyStatus->key === 'active' ? 'active' : 'inactive'
            );

            if (! $categoryStatus) {
                throw new RuntimeException('Category status items were not seeded.');
            }

            Category::query()
                ->where('status_id', $legacyStatus->id)
                ->update(['status_id' => $categoryStatus->id]);
        }
    }
}
