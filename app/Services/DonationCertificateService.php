<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\DonationCertificate;
use App\Models\DonationPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DonationCertificateService
{
    public function issueForVerifiedDonation(Donation $donation, DonationPayment $payment): DonationCertificate
    {
        $createdFilePath = null;

        try {
            return DB::transaction(function () use ($donation, $payment, &$createdFilePath): DonationCertificate {
                $donation = Donation::query()
                    ->with(['user', 'project', 'status'])
                    ->lockForUpdate()
                    ->whereKey($donation->getKey())
                    ->firstOrFail();
                $payment = DonationPayment::query()
                    ->with(['status', 'verifier'])
                    ->whereKey($payment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureEligible($donation, $payment);

                $existing = $donation->certificate()->first();

                if ($existing) {
                    return $existing;
                }

                $issuedAt = $payment->verified_at;
                $certificateNumber = 'FAS-CERT-'.$donation->donation_code;
                $filePath = 'donation-certificates/'.$certificateNumber.'.pdf';
                $fileDisk = 'private';
                $pdf = Pdf::loadView('pdf.donations.certificate', [
                    'certificateNumber' => $certificateNumber,
                    'donorName' => $donation->user->name,
                    'projectName' => $donation->project->name,
                    'amount' => $payment->amount,
                    'authorizedSignerName' => $payment->verifier->name,
                    'issuedAt' => $issuedAt,
                ])->setPaper('a4', 'landscape');

                $disk = Storage::disk($fileDisk);

                try {
                    if (! $disk->put($filePath, $pdf->output())) {
                        throw new RuntimeException('The donation certificate PDF could not be stored.');
                    }

                    $certificate = DonationCertificate::query()->create([
                        'donation_id' => $donation->getKey(),
                        'donation_payment_id' => $payment->getKey(),
                        'certificate_number' => $certificateNumber,
                        'file_disk' => $fileDisk,
                        'file_path' => $filePath,
                        'donor_name' => $donation->user->name,
                        'project_name' => $donation->project->name,
                        'amount' => $payment->amount,
                        'issued_by' => $payment->verified_by,
                        'authorized_signer_name' => $payment->verifier->name,
                        'issued_at' => $issuedAt,
                    ]);
                } catch (Throwable $exception) {
                    $this->removeFileAfterFailure($disk, $filePath);

                    throw $exception;
                }

                $createdFilePath = $filePath;

                return $certificate;
            });
        } catch (Throwable $exception) {
            if ($createdFilePath !== null) {
                $this->removeFileAfterFailure(Storage::disk('private'), $createdFilePath);
            }

            throw $exception;
        }
    }

    public function download(Donation $donation): StreamedResponse
    {
        $file = $this->authorizedCertificateFile($donation);

        return $file['disk']->download(
            $file['certificate']->file_path,
            $file['filename'],
            $this->downloadHeaders()
        );
    }

    public function view(Donation $donation): StreamedResponse
    {
        $file = $this->authorizedCertificateFile($donation);

        return $file['disk']->response(
            $file['certificate']->file_path,
            $file['filename'],
            $this->downloadHeaders(),
            'inline'
        );
    }

    /**
     * @return array{certificate: DonationCertificate, disk: FilesystemAdapter, filename: string}
     */
    private function authorizedCertificateFile(Donation $donation): array
    {
        $donation = Donation::query()
            ->with(['status', 'certificate'])
            ->findOrFail($donation->getKey());
        $certificate = $donation->certificate;

        if (! $certificate) {
            abort(404);
        }

        $payment = DonationPayment::query()
            ->with('status')
            ->find($certificate->donation_payment_id);

        if (
            $donation->status?->key !== 'received'
            || ! $payment
            || (int) $payment->donation_id !== (int) $donation->getKey()
            || $payment->status?->key !== 'received'
            || $payment->verified_at === null
            || $payment->verified_by === null
            || $payment->amount !== $donation->amount
            || $certificate->amount !== $donation->amount
        ) {
            abort(404);
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($certificate->file_disk);

        abort_unless($disk->exists($certificate->file_path), 404);

        $filenameCode = preg_replace('/[^A-Za-z0-9_-]/', '_', $donation->donation_code);

        return [
            'certificate' => $certificate,
            'disk' => $disk,
            'filename' => 'Foundation_Certificate_'.$filenameCode.'.pdf',
        ];
    }

    private function downloadHeaders(): array
    {
        return [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }

    private function ensureEligible(Donation $donation, DonationPayment $payment): void
    {
        if (
            $donation->status?->key !== 'received'
            || (int) $payment->donation_id !== (int) $donation->getKey()
            || $payment->status?->key !== 'received'
            || $payment->verified_at === null
            || $payment->verified_by === null
            || $payment->amount !== $donation->amount
        ) {
            throw ValidationException::withMessages([
                'donation' => 'A certificate can only be issued for a fully verified donation.',
            ]);
        }
    }

    private function removeFileAfterFailure(Filesystem $disk, string $filePath): void
    {
        try {
            if ($disk->exists($filePath) && ! $disk->delete($filePath)) {
                report(new RuntimeException('A donation certificate PDF could not be removed after its record failed to save.'));
            }
        } catch (Throwable $cleanupException) {
            report($cleanupException);
        }
    }
}
