<?php

namespace Tests\Feature;

use App\Models\AssistanceDisbursement;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssistanceDisbursementMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_payout_data_and_encrypted_account_number_survive_migration_and_rollback(): void
    {
        $migration = require database_path(
            'migrations/2026_12_21_150000_move_assistance_payment_data_to_disbursements_table.php'
        );
        $migration->down();

        $project = Project::factory()->withStatus('active')->create();
        $user = User::factory()->create();
        $disburser = User::factory()->create();
        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $status = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $user->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => '500.00',
            'approved_amount' => '500.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '1 Example Road',
            'family_member_count' => 2,
            'reason' => 'Emergency support.',
        ]);
        $encryptedAccountNumber = Crypt::encryptString('ACCOUNT-123');
        $legacyValues = [
            'payment_method' => 'transfer',
            'payment_provider' => 'Example Bank',
            'payment_account_holder' => 'Example Applicant',
            'payment_account_number' => $encryptedAccountNumber,
            'collection_date' => null,
            'collection_instructions' => null,
            'disbursed_at' => '2026-05-04 14:30:00',
            'disbursed_by' => $disburser->getKey(),
            'received_at' => '2026-05-05 10:00:00',
        ];
        DB::table('financial_assistance_applications')
            ->where('id', $application->getKey())
            ->update($legacyValues);

        $migration->up();

        $migrated = DB::table('assistance_disbursements')
            ->where('financial_assistance_application_id', $application->getKey())
            ->first();

        $this->assertNotNull($migrated);
        foreach ($legacyValues as $column => $value) {
            $this->assertSame((string) $value, (string) $migrated->{$column});
        }
        $this->assertSame(
            'ACCOUNT-123',
            AssistanceDisbursement::query()
                ->where('financial_assistance_application_id', $application->getKey())
                ->firstOrFail()
                ->payment_account_number
        );

        $migration->down();

        $restored = DB::table('financial_assistance_applications')
            ->where('id', $application->getKey())
            ->first();

        foreach ($legacyValues as $column => $value) {
            $this->assertSame((string) $value, (string) $restored->{$column});
        }
    }
}
