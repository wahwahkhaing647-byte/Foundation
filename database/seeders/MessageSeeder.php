<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MessageSeeder extends Seeder
{
    public function run()
    {
        DB::table('messages')->upsert([
            ['name' => 'created_successfully', 'message' => 'Created successfully'],
            ['name' => 'updated_successfully', 'message' => 'Updated successfully'],
            ['name' => 'deleted_successfully', 'message' => 'Deleted successfully'],
            ['name' => 'action_failed', 'message' => 'An error occurred while performing the action'],
            ['name' => 'donation_submitted', 'message' => 'Donation and payment details submitted for admin review (testing workflow only).'],
            ['name' => 'donation_cash_submitted', 'message' => 'Donation submitted and awaiting cash review (testing workflow only).'],
            ['name' => 'donation_resubmitted', 'message' => 'Donation resubmitted for admin review (testing workflow only).'],
            ['name' => 'donation_approved', 'message' => 'Donation approved and marked received (testing workflow only).'],
            ['name' => 'donation_rejected', 'message' => 'Donation rejected. The donor can update and resubmit it.'],
        ], ['name'], ['message']);

        Cache::forget('custom_ui_messages');
    }
}
