<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\DonationCertificate;
use App\Models\DonationPayment;
use App\Models\Role;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DonationCertificateService
{
    public const TEMPLATE_VERSION = 2;

    public function issueForVerifiedDonation(
        Donation $donation,
        DonationPayment $payment,
        ?Role $verifierRole = null,
        ?string $signerRoleSnapshot = null
    ): DonationCertificate {
        $createdFilePath = null;
        $replacedFilePath = null;

        try {
            $certificate = DB::transaction(function () use (
                $donation,
                $payment,
                $verifierRole,
                $signerRoleSnapshot,
                &$createdFilePath,
                &$replacedFilePath
            ): DonationCertificate {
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
                $allocation = $this->allocationForCertificate($payment);

                $existing = $donation->certificate()->first();
                $role = $verifierRole ?? $this->roleForVerifier($payment->verifier);
                $authorizedSignerRole = $signerRoleSnapshot
                    ?? $this->formatRole($role?->name ?? 'Payment Verifier');
                $fileDisk = 'private';
                $disk = Storage::disk($fileDisk);

                if (
                    $existing
                    && $existing->authorized_signer_role === $authorizedSignerRole
                    && $existing->template_version === self::TEMPLATE_VERSION
                    && $disk->exists($existing->file_path)
                ) {
                    return $existing;
                }

                $issuedAt = $payment->verified_at;
                $certificateNumber = 'FAS-CERT-'.$donation->donation_code;
                $filePath = 'donation-certificates/'.$certificateNumber.'-'.Str::uuid().'.pdf';
                $pdf = Pdf::loadView('pdf.donations.certificate', [
                    'certificateNumber' => $certificateNumber,
                    'donorName' => $donation->user->name,
                    'projectName' => $donation->project->name,
                    'amount' => $payment->amount,
                    'authorizedSignerName' => $payment->verifier->name,
                    'authorizedSignerRole' => $authorizedSignerRole,
                    'issuedAt' => $issuedAt,
                    'allocation' => $allocation,
                ])->setPaper('a4', 'landscape');

                try {
                    if (! $disk->put($filePath, $pdf->output())) {
                        throw new RuntimeException('The donation certificate PDF could not be stored.');
                    }

                    $attributes = [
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
                        'authorized_signer_role' => $authorizedSignerRole,
                        'template_version' => self::TEMPLATE_VERSION,
                        'issued_at' => $issuedAt,
                    ];
                    if ($existing) {
                        $replacedFilePath = $existing->file_path;
                        $existing->update($attributes);
                        $certificate = $existing->fresh();
                    } else {
                        $certificate = DonationCertificate::query()->create($attributes);
                    }
                } catch (Throwable $exception) {
                    $this->removeFileAfterFailure($disk, $filePath);

                    throw $exception;
                }

                $createdFilePath = $filePath;

                return $certificate;
            });

            if ($replacedFilePath !== null && $replacedFilePath !== $certificate->file_path) {
                $this->removeReplacedFile(Storage::disk('private'), $replacedFilePath);
            }

            return $certificate;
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
            ->with(['status', 'verifier'])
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

        $disk = Storage::disk($certificate->file_disk);
        if (
            $certificate->authorized_signer_role === null
            || $certificate->template_version < self::TEMPLATE_VERSION
            || ! $disk->exists($certificate->file_path)
        ) {
            $certificate = $this->issueForVerifiedDonation(
                $donation,
                $payment,
                $this->roleForVerifier($payment->verifier),
                $certificate->authorized_signer_role
            );
            $disk = Storage::disk($certificate->file_disk);
        }

        /** @var FilesystemAdapter $disk */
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

    /**
     * @return array{
     *     general_support_percentage: int,
     *     project_fund_percentage: int,
     *     general_support_amount: string,
     *     project_fund_amount: string
     * }
     */
    private function allocationForCertificate(DonationPayment $payment): array
    {
        $hasAllocationSnapshot = $payment->general_support_percentage !== null
            || $payment->general_support_amount !== null
            || $payment->project_fund_amount !== null;

        if (! $hasAllocationSnapshot) {
            return [
                'general_support_percentage' => 0,
                'project_fund_percentage' => 100,
                'general_support_amount' => '0.00',
                'project_fund_amount' => (string) $payment->amount,
            ];
        }

        if (
            $payment->general_support_percentage === null
            || $payment->general_support_amount === null
            || $payment->project_fund_amount === null
        ) {
            throw new RuntimeException('The verified donation has an incomplete allocation snapshot.');
        }

        $generalSupportPercentage = (int) $payment->general_support_percentage;

        return [
            'general_support_percentage' => $generalSupportPercentage,
            'project_fund_percentage' => 100 - $generalSupportPercentage,
            'general_support_amount' => (string) $payment->general_support_amount,
            'project_fund_amount' => (string) $payment->project_fund_amount,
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

    private function roleForVerifier(?User $verifier): ?Role
    {
        if (! $verifier) {
            return null;
        }

        return $verifier->roles()
            ->where('roles.guard_name', 'web')
            ->whereHas('permissions', static fn (Builder $permissions): Builder => $permissions
                ->where('name', 'verify payments')
                ->where('guard_name', 'web'))
            ->orderBy('roles.name')
            ->first();
    }

    private function formatRole(string $roleName): string
    {
        return Str::headline(str_replace(['-', '_'], ' ', $roleName));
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

    private function removeReplacedFile(FilesystemAdapter $disk, string $filePath): void
    {
        try {
            if ($disk->exists($filePath) && ! $disk->delete($filePath)) {
                report(new RuntimeException('A replaced donation certificate PDF could not be removed.'));
            }
        } catch (Throwable $cleanupException) {
            report($cleanupException);
        }
    }
}
