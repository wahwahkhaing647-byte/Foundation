<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BACKUP_TABLE = 'assistance_disbursement_migration_backup';

    private const PAYOUT_COLUMNS = [
        'payment_method',
        'payment_provider',
        'payment_account_holder',
        'payment_account_number',
        'collection_date',
        'collection_instructions',
        'disbursed_at',
        'disbursed_by',
        'received_at',
    ];

    public function up(): void
    {
        $this->backupLegacyPayoutData();

        Schema::table('financial_assistance_applications', function (Blueprint $table): void {
            $table->dropIndex('assistance_application_payout_state_index');
            $table->dropConstrainedForeignId('disbursed_by');
            $table->dropColumn([
                'payment_method',
                'payment_provider',
                'payment_account_holder',
                'payment_account_number',
                'collection_date',
                'collection_instructions',
                'disbursed_at',
                'received_at',
            ]);
        });

        $this->createDisbursementsTable();
        $this->backfillDisbursements();
        Schema::drop(self::BACKUP_TABLE);
    }

    public function down(): void
    {
        $backupTable = 'assistance_disbursements_rollback_data';

        if (Schema::hasTable($backupTable)) {
            throw new RuntimeException('Assistance payout rollback backup table already exists.');
        }

        Schema::create($backupTable, function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('financial_assistance_application_id');
            $table->unique(
                'financial_assistance_application_id',
                'assistance_disbursement_rollback_app_unique'
            );
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_provider')->nullable();
            $table->string('payment_account_holder')->nullable();
            $table->text('payment_account_number')->nullable();
            $table->date('collection_date')->nullable();
            $table->text('collection_instructions')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->unsignedBigInteger('disbursed_by')->nullable();
            $table->timestamp('received_at')->nullable();
        });

        DB::table('assistance_disbursements')
            ->orderBy('id')
            ->chunkById(500, function ($disbursements) use ($backupTable): void {
                $rows = $disbursements->map(function ($disbursement): array {
                    $row = [
                        'id' => $disbursement->id,
                        'financial_assistance_application_id' => $disbursement->financial_assistance_application_id,
                    ];

                    foreach (self::PAYOUT_COLUMNS as $column) {
                        $row[$column] = $disbursement->{$column};
                    }

                    return $row;
                })->all();

                if ($rows !== []) {
                    DB::table($backupTable)->insert($rows);
                }
            });

        Schema::drop('assistance_disbursements');

        Schema::table('financial_assistance_applications', function (Blueprint $table): void {
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_provider')->nullable();
            $table->string('payment_account_holder')->nullable();
            $table->text('payment_account_number')->nullable();
            $table->date('collection_date')->nullable();
            $table->text('collection_instructions')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->index(['disbursed_at', 'received_at'], 'assistance_application_payout_state_index');
        });

        DB::table($backupTable)
            ->orderBy('id')
            ->chunkById(500, function ($disbursements): void {
                foreach ($disbursements as $disbursement) {
                    $values = array_intersect_key(
                        (array) $disbursement,
                        array_flip(self::PAYOUT_COLUMNS)
                    );

                    DB::table('financial_assistance_applications')
                        ->where('id', $disbursement->financial_assistance_application_id)
                        ->update($values);
                }
            });

        Schema::drop($backupTable);
    }

    private function backupLegacyPayoutData(): void
    {
        if (Schema::hasTable(self::BACKUP_TABLE)) {
            throw new RuntimeException('Assistance payout migration backup table already exists.');
        }

        $this->createBackupTable(self::BACKUP_TABLE);

        $applicationsWithPayoutData = DB::table('financial_assistance_applications')
            ->where(function ($query): void {
                foreach (self::PAYOUT_COLUMNS as $column) {
                    $query->orWhereNotNull($column);
                }
            });
        $applicationsWithPayoutData
            ->orderBy('id')
            ->chunkById(500, function ($applications): void {
                $rows = $applications->map(function ($application): array {
                    $row = [
                        'financial_assistance_application_id' => $application->id,
                    ];

                    foreach (self::PAYOUT_COLUMNS as $column) {
                        $row[$column] = $application->{$column};
                    }

                    return $row;
                })->all();

                if ($rows !== []) {
                    DB::table(self::BACKUP_TABLE)->insert($rows);
                }
            });

        if (DB::table(self::BACKUP_TABLE)->count() !== DB::table('financial_assistance_applications')
            ->where(function ($query): void {
                foreach (self::PAYOUT_COLUMNS as $column) {
                    $query->orWhereNotNull($column);
                }
            })->count()) {
            throw new RuntimeException('Assistance payout migration backup did not copy every eligible application.');
        }
    }

    private function createDisbursementsTable(): void
    {
        Schema::create('assistance_disbursements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('financial_assistance_application_id');
            $table->unique(
                'financial_assistance_application_id',
                'assistance_disbursement_application_unique'
            );
            $table->foreign('financial_assistance_application_id', 'assistance_disbursement_application_fk')
                ->references('id')
                ->on('financial_assistance_applications')
                ->restrictOnDelete();
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_provider')->nullable();
            $table->string('payment_account_holder')->nullable();
            $table->text('payment_account_number')->nullable();
            $table->date('collection_date')->nullable();
            $table->text('collection_instructions')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
            $table->index(['disbursed_at', 'received_at'], 'assistance_disbursement_payout_state_index');
        });
    }

    private function backfillDisbursements(): void
    {
        DB::table(self::BACKUP_TABLE)
            ->orderBy('id')
            ->chunkById(500, function ($applications): void {
                $now = now();
                $rows = $applications->map(function ($application) use ($now): array {
                    $row = [
                        'financial_assistance_application_id' => $application->financial_assistance_application_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    foreach (self::PAYOUT_COLUMNS as $column) {
                        $row[$column] = $application->{$column};
                    }

                    return $row;
                })->all();

                if ($rows !== []) {
                    DB::table('assistance_disbursements')->insert($rows);
                }
            });

        $expectedCount = DB::table(self::BACKUP_TABLE)->count();
        $copiedCount = DB::table('assistance_disbursements')->count();

        if ($copiedCount !== $expectedCount) {
            throw new RuntimeException('Assistance payout data backfill did not copy every eligible application.');
        }
    }

    private function createBackupTable(string $tableName): void
    {
        Schema::create($tableName, function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('financial_assistance_application_id');
            $table->unique(
                'financial_assistance_application_id',
                'assistance_disbursement_backup_app_unique'
            );
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_provider')->nullable();
            $table->string('payment_account_holder')->nullable();
            $table->text('payment_account_number')->nullable();
            $table->date('collection_date')->nullable();
            $table->text('collection_instructions')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->unsignedBigInteger('disbursed_by')->nullable();
            $table->timestamp('received_at')->nullable();
        });
    }
};
