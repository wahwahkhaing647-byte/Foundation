<?php

namespace Tests\Feature;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DonationMasterDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_statuses_are_seeded_without_overwriting_existing_master_data(): void
    {
        $this->seed(MasterDataCategorySeeder::class);
        $category = MasterDataCategory::query()
            ->where('key', 'payment-status')
            ->firstOrFail();

        MasterDataItem::query()->create([
            'master_data_category_id' => $category->id,
            'key' => 'received',
            'value' => 'Custom received value',
            'label' => 'Custom received label',
            'sort_order' => 40,
            'is_active' => true,
        ]);

        $this->seed(MasterDataItemSeeder::class);
        $this->seed(MasterDataItemSeeder::class);

        $receivedItems = MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', 'received');

        $this->assertSame(1, $receivedItems->count());
        $this->assertSame('Custom received value', $receivedItems->firstOrFail()->value);
        $this->assertSame('Custom received label', $receivedItems->firstOrFail()->label);
        $this->assertTrue(Schema::hasTable('donation_payments'));
    }
}
