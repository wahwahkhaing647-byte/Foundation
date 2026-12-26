<?php

namespace App\Console\Commands;

use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Console\Command;

class SeedOperatingExpensePermissions extends Command
{
    protected $signature = 'foundation:seed-operating-expense-permissions';

    protected $description = 'Add only Operating Expenses permissions to the intended Foundation roles.';

    public function handle(FoundationRbacSeeder $seeder): int
    {
        if (! $seeder->seedOperatingExpensePermissionsOnly()) {
            $this->error('Operating Expenses permissions can only be seeded in local or testing environments.');

            return self::FAILURE;
        }

        $this->info('Operating Expenses permissions were added to Super Admin and Fund Manager.');

        return self::SUCCESS;
    }
}
