<?php

namespace App\Console\Commands;

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Services\DonationCertificateService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class GenerateMissingDonationCertificates extends Command
{
    protected $signature = 'donations:certificates:generate-missing {--dry-run : Show eligible donations without generating certificates}';

    protected $description = 'Generate certificates for previously approved full donations that do not have one.';

    public function handle(DonationCertificateService $certificates): int
    {
        $donations = Donation::query()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', 'received')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'payment-status')))
            ->whereDoesntHave('certificate')
            ->whereHas('payments', static fn (Builder $payment): Builder => $payment
                ->whereNotNull('verified_at')
                ->whereNotNull('verified_by')
                ->whereColumn('donation_payments.amount', 'donations.amount')
                ->whereHas('status', static fn (Builder $status): Builder => $status
                    ->where('key', 'received')
                    ->whereHas('category', static fn (Builder $category): Builder => $category
                        ->where('key', 'payment-status'))))
            ->orderBy('id');
        $eligibleCount = (clone $donations)->count();

        if ($this->option('dry-run')) {
            $this->info("{$eligibleCount} previously approved donation(s) are eligible for certificate generation.");

            return self::SUCCESS;
        }

        if ($eligibleCount === 0) {
            $this->info('No missing certificates found for fully verified donations.');

            return self::SUCCESS;
        }

        $generatedCount = 0;
        $donations->chunkById(100, function ($batch) use ($certificates, &$generatedCount): void {
            foreach ($batch as $donation) {
                $payment = DonationPayment::query()
                    ->with(['status', 'verifier'])
                    ->where('donation_id', $donation->getKey())
                    ->where('amount', $donation->amount)
                    ->whereNotNull('verified_at')
                    ->whereNotNull('verified_by')
                    ->whereHas('status', static fn (Builder $status): Builder => $status
                        ->where('key', 'received')
                        ->whereHas('category', static fn (Builder $category): Builder => $category
                            ->where('key', 'payment-status')))
                    ->latest('verified_at')
                    ->first();

                if (! $payment) {
                    $this->warn("Skipping donation {$donation->donation_code}: no verified full payment was found.");

                    continue;
                }

                $certificate = $certificates->issueForVerifiedDonation($donation, $payment);
                $this->line("Generated {$certificate->certificate_number}");
                $generatedCount++;
            }
        });

        $this->info("Generated {$generatedCount} missing donation certificate(s).");

        return self::SUCCESS;
    }
}
