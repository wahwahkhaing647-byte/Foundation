<?php
namespace App\Services;

use App\Contracts\DonationInterface;
use App\Contracts\DonationPaymentInterface;
use App\Contracts\DonationReviewInterface;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReview;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class Donations extends Common
{
    public function __construct(
        private readonly DonationInterface $donations,
        private readonly DonationPaymentInterface $payments,
        private readonly DonationReviewInterface $reviews
    ) {
        parent::__construct($donations);
    }

    public function search(array $filters): LengthAwarePaginator
    {
        return $this->donations->search($filters);
    }

    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        return $this->donations->search([]);
    }

    public function forUser(User $user): LengthAwarePaginator
    {
        return $this->donations->forUser((int) $user->id);
    }

    public function findForReview(int $id): Donation
    {
        return $this->donations->findForReview($id);
    }

    public function pledge(User $user, Project $project, array $data): Donation
    {
        abort_unless($project->isDonationOpen(), 403, 'Donations are closed for this project.');

        return $this->withScreenshotRollback(function (array &$storedPaths) use ($user, $project, $data): Donation {
            return DB::transaction(function () use ($user, $project, $data, &$storedPaths): Donation {
                $donation = $this->donations->create([
                    'user_id' => $user->id,
                    'project_id' => $project->id,
                    'amount' => $data['amount'],
                    'status_id' => $this->donations->statusId('pending'),
                    'donated_at' => now(),
                ]);

                $payment = $this->payments->create([
                    'donation_id' => $donation->id,
                    ...$this->paymentAttributes($data),
                ]);

                if (($data['payment_screenshot'] ?? null) instanceof UploadedFile) {
                    $this->storePaymentScreenshot($payment, $data['payment_screenshot'], $storedPaths);
                }

                return $donation->refresh()->load(['user', 'project', 'status', 'paymentRecord.media']);
            });
        });
    }

    public function resubmit(Donation $donation, array $data): Donation
    {
        return $this->withScreenshotRollback(function (array &$storedPaths) use ($donation, $data): Donation {
            return DB::transaction(function () use ($donation, $data, &$storedPaths): Donation {
                $donation = $this->donations->findForUpdate($donation->id);
                $this->ensureRejected($donation);

                $payment = $this->payments->findForDonationForUpdate($donation->id);

                if (! $payment) {
                    throw ValidationException::withMessages([
                        'donation' => 'This rejected donation cannot be resubmitted because its payment details are missing.',
                    ]);
                }

                $this->payments->update($payment->id, [
                    ...$this->paymentAttributes($data),
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

                $this->donations->update($donation->id, [
                    'amount' => $data['amount'],
                    'status_id' => $this->donations->statusId('pending'),
                    'confirmed_at' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_note' => null,
                ]);

                if (($data['payment_screenshot'] ?? null) instanceof UploadedFile) {
                    $this->storePaymentScreenshot($payment, $data['payment_screenshot'], $storedPaths);
                }

                return $this->donations->findForReview($donation->id);
            });
        });
    }

    public function approve(int $donationId, User $reviewer, ?string $note = null): Donation
    {
        return $this->review($donationId, $reviewer, DonationReview::DECISION_APPROVED, $note);
    }

    public function reject(int $donationId, User $reviewer, string $note): Donation
    {
        return $this->review($donationId, $reviewer, DonationReview::DECISION_REJECTED, $note);
    }

    public function confirm(Donation $donation, User $reviewer): Donation
    {
        return $this->approve($donation->id, $reviewer);
    }

    private function review(int $donationId, User $reviewer, string $decision, ?string $note): Donation
    {
        return DB::transaction(function () use ($donationId, $reviewer, $decision, $note): Donation {
            $donation = $this->donations->findForUpdate($donationId);

            if ((int) $donation->status_id !== $this->donations->statusId('pending')) {
                throw ValidationException::withMessages([
                    'donation' => 'Only pending donations can be reviewed.',
                ]);
            }

            $reviewedAt = now();
            $status = $decision === DonationReview::DECISION_APPROVED ? 'received' : 'rejected';

            $this->donations->update($donation->id, [
                'status_id' => $this->donations->statusId($status),
                'confirmed_at' => $decision === DonationReview::DECISION_APPROVED ? $reviewedAt : null,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $reviewedAt,
                'review_note' => $note,
            ]);

            $payment = $this->payments->findForDonationForUpdate($donationId);
            if ($payment) {
                $this->payments->update($payment->id, [
                    'status_id' => $this->payments->statusId($status),
                    'verified_by' => null,
                    'verified_at' => null,
                ]);
            }

            $this->reviews->create([
                'donation_id' => $donationId,
                'reviewed_by' => $reviewer->id,
                'decision' => $decision,
                'review_note' => $note,
                'reviewed_at' => $reviewedAt,
            ]);

            return $this->donations->findForReview($donationId);
        });
    }

    private function ensureRejected(Donation $donation): void
    {
        if ((int) $donation->status_id !== $this->donations->statusId('rejected')) {
            throw ValidationException::withMessages([
                'donation' => 'Only rejected donations can be resubmitted.',
            ]);
        }
    }

    private function storePaymentScreenshot(DonationPayment $payment, UploadedFile $file, array &$storedPaths): void
    {
        $path = $file->store('donation-payments', 'private');

        if (! $path) {
            throw new RuntimeException('The donation payment screenshot could not be stored.');
        }

        $storedPaths[] = $path;
        $this->payments->addMedia($payment->id, [
            'url' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?? 0,
            'uploaded_at' => now(),
        ]);
    }

    private function paymentAttributes(array $data): array
    {
        return [
            'method' => $data['payment_method'],
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'status_id' => $this->payments->statusId(
                $data['payment_method'] === DonationPayment::METHOD_CASH
                    ? 'awaiting_collection'
                    : 'submitted'
            ),
        ];
    }

    private function withScreenshotRollback(callable $operation): mixed
    {
        $storedPaths = [];

        try {
            return $operation($storedPaths);
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($storedPaths);

            throw $exception;
        }
    }

    private function deleteStoredFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            if (! Storage::disk('private')->delete($paths)) {
                report(new RuntimeException('A donation payment screenshot could not be removed after a failed save.'));
            }
        } catch (Throwable $cleanupException) {
            report($cleanupException);
        }
    }
}
