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
            ['name' => 'donation_submitted', 'message' => 'Donation and payment details submitted for admin verification.'],
            ['name' => 'donation_cash_submitted', 'message' => 'Donation and cash payment submitted. An administrator will confirm receipt.'],
            ['name' => 'donation_resubmitted', 'message' => 'New full-payment attempt submitted for admin verification.'],
            ['name' => 'donation_approved', 'message' => 'Payment verified and donation recorded as received.'],
            ['name' => 'donation_rejected', 'message' => 'Donation payment rejected. The donor can submit a new payment attempt.'],
            ['name' => 'donation_payment_verified', 'message' => 'Payment verified. The full donation amount is now included in fund income.'],
            ['name' => 'donation_payment_rejected', 'message' => 'Payment rejected. The donor can submit a new payment attempt.'],
        ], ['name'], ['message']);

        Cache::forget('custom_ui_messages');
    }
}
