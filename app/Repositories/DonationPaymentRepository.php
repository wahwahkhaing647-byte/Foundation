<?php

namespace App\Repositories;

use App\Contracts\DonationPaymentInterface;
use App\Exceptions\FinancialAllocationIntegrityException;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\MasterDataCategory;
use App\Models\Media;
use App\Services\DonationAllocationCalculator;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DonationPaymentRepository extends BaseRepository implements DonationPaymentInterface
{
    public function __construct()
    {
        parent::__construct('DonationPayment');
    }

    public function findForUpdate(int $paymentId): DonationPayment
    {
        return $this->model->newQuery()
            ->with(['status.category', 'donation'])
            ->lockForUpdate()
            ->findOrFail($paymentId);
    }

    public function findForReview(int $paymentId): DonationPayment
    {
        return $this->model->newQuery()
            ->with([
                'status.category',
                'verifier',
                'media',
                'donation.user',
                'donation.project',
                'donation.status',
                'donation.reviews' => static fn (Builder|Relation $query): Builder|Relation => $query
                    ->where('donation_payment_id', $paymentId)
                    ->with('reviewer'),
            ])
            ->findOrFail($paymentId);
    }

    public function searchForVerification(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with([
            'status.category',
            'donation.user',
            'donation.project',
            'donation.status',
        ]);

        $statusKeys = match ($filters['status'] ?? 'pending') {
            'pending' => ['submitted', 'awaiting_collection'],
            'verified' => ['received'],
            'rejected' => ['rejected', 'failed'],
            default => [],
        };

        if ($statusKeys !== []) {
            $query->whereHas('status', static fn (Builder $status): Builder => $status
                ->whereIn('key', $statusKeys)
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'payment-status')));
        }

        if (
            is_string($filters['method'] ?? null)
            && array_key_exists($filters['method'], DonationPayment::METHODS)
        ) {
            $query->where('method', $filters['method']);
        }

        if (is_string($filters['search'] ?? null) && filled($filters['search'])) {
            $search = trim($filters['search']);
            $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            $query->where(static function (Builder $query) use ($search, $terms): void {
                $query->where('transaction_reference', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $query->orWhereKey((int) $search);
                }

                $query->orWhereHas('donation', static function (Builder $donation) use ($search, $terms): void {
                    $donation->where('donation_code', 'like', "%{$search}%")
                        ->orWhereHas('user', static function (Builder $user) use ($search, $terms): void {
                            $user->where('email', 'like', "%{$search}%")
                                ->orWhere(static function (Builder $name) use ($terms): void {
                                    foreach ($terms as $term) {
                                        $name->where(static fn (Builder $part): Builder => $part
                                            ->where('first_name', 'like', "%{$term}%")
                                            ->orWhere('middle_name', 'like', "%{$term}%")
                                            ->orWhere('last_name', 'like', "%{$term}%"));
                                    }
                                });
                        })
                        ->orWhereHas('project', static fn (Builder $project): Builder => $project
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('project_code', 'like', "%{$search}%"));
                });
            });
        }

        return $query
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(config('pagination.default'))
            ->withQueryString();
    }

    public function verificationSummary(): array
    {
        $count = fn (array $statusKeys): int => (int) $this->model->newQuery()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->whereIn('key', $statusKeys)
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'payment-status')))
            ->count();

        return [
            'pending' => $count(['submitted', 'awaiting_collection']),
            'verified' => $count(['received']),
            'rejected' => $count(['rejected', 'failed']),
        ];
    }

    public function statusId(string $key): int
    {
        $category = MasterDataCategory::query()
            ->where('key', 'payment-status')
            ->firstOrFail();

        return $category->items()
            ->where('key', $key)
            ->value('id')
            ?? throw new ModelNotFoundException("Payment status [{$key}] not found.");
    }

    public function addMedia(int $paymentId, array $data): Media
    {
        $payment = $this->model->newQuery()->findOrFail($paymentId);

        return $payment->media()->create($data);
    }

    public function hasVerifiedPaymentForDonation(int $donationId): bool
    {
        return $this->verifiedPaymentsBetween(null, null)
            ->where('donation_id', $donationId)
            ->exists();
    }

    public function recordAllocationSnapshot(
        int $paymentId,
        int $percentage,
        string $generalSupportAmount,
        string $projectFundAmount
    ): DonationPayment {
        $updated = $this->model->newQuery()
            ->whereKey($paymentId)
            ->whereNull('general_support_percentage')
            ->whereNull('general_support_amount')
            ->whereNull('project_fund_amount')
            ->update([
                'general_support_percentage' => $percentage,
                'general_support_amount' => $generalSupportAmount,
                'project_fund_amount' => $projectFundAmount,
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'payment' => 'This payment already has an allocation snapshot and cannot be verified again.',
            ]);
        }

        return $this->findForUpdate($paymentId);
    }

    public function verifiedDonationIncome(?int $projectId = null): int|float|string
    {
        $payments = $this->canonicalIncomePayments();

        return $payments
            ->when($projectId !== null, static fn (Builder $query): Builder => $query
                ->whereHas('donation', static fn (Builder $donation): Builder => $donation
                    ->where('project_id', $projectId)))
            ->selectRaw('COALESCE(SUM(COALESCE(project_fund_amount, amount)), 0) as aggregate')
            ->value('aggregate');
    }

    public function generalSupportDonationIncome(?CarbonInterface $fromDate = null, ?CarbonInterface $toDate = null): int|float|string
    {
        return $this->canonicalIncomePayments($fromDate, $toDate)
            ->whereNotNull('general_support_percentage')
            ->whereNotNull('general_support_amount')
            ->whereNotNull('project_fund_amount')
            ->selectRaw('COALESCE(SUM(general_support_amount), 0) as aggregate')
            ->value('aggregate');
    }

    public function generalSupportPaymentsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): LengthAwarePaginator {
        $query = $this->canonicalIncomePayments($fromDate, $toDate)
            ->whereNotNull('general_support_percentage')
            ->whereNotNull('general_support_amount')
            ->whereNotNull('project_fund_amount')
            ->with(['donation.user', 'donation.project'])
            ->orderByDesc('verified_at')
            ->orderByDesc('id');

        $perPage = (int) request()->integer('per_page');
        $options = config('pagination.options', [10, 20, 50, 100]);
        $perPage = in_array($perPage, $options, true)
            ? $perPage
            : (int) config('pagination.default', 10);

        return $query->paginate($perPage)->withQueryString();
    }

    public function verifiedGrossDonationIncome(): int|float|string
    {
        return $this->canonicalIncomePayments()
            ->selectRaw('COALESCE(SUM(amount), 0) as aggregate')
            ->value('aggregate');
    }

    public function verifiedDonationIncomeByProjectIds(array $projectIds): Collection
    {
        if ($projectIds === []) {
            return collect();
        }

        return $this->canonicalIncomePayments()
            ->join('donations as financial_donation', 'financial_donation.id', '=', 'donation_payments.donation_id')
            ->whereIn('financial_donation.project_id', $projectIds)
            ->select('financial_donation.project_id')
            ->selectRaw('SUM(COALESCE(donation_payments.project_fund_amount, donation_payments.amount)) as income')
            ->groupBy('financial_donation.project_id')
            ->get();
    }

    private function canonicalIncomePayments(
        ?CarbonInterface $fromDate = null,
        ?CarbonInterface $toDate = null
    ): Builder {
        $verified = $this->verifiedPaymentsBetween($fromDate, $toDate);
        $this->assertValidAllocationSnapshots($verified);

        return $verified->whereIn('donation_payments.id', (clone $verified)
            ->selectRaw('MIN(donation_payments.id)')
            ->groupBy('donation_payments.donation_id'));
    }

    private function assertValidAllocationSnapshots(Builder $payments): void
    {
        $rows = (clone $payments)->get([
            'id', 'amount', 'general_support_percentage', 'general_support_amount', 'project_fund_amount',
        ]);
        $calculator = app(DonationAllocationCalculator::class);

        foreach ($rows as $payment) {
            $values = [
                $payment->general_support_percentage,
                $payment->general_support_amount,
                $payment->project_fund_amount,
            ];
            if ($values === [null, null, null]) {
                continue;
            }

            if (in_array(null, $values, true)
                || (int) $payment->general_support_percentage < 10
                || (int) $payment->general_support_percentage > 100) {
                throw new FinancialAllocationIntegrityException(
                    "Donation payment {$payment->getKey()} has an incomplete or invalid allocation snapshot."
                );
            }

            try {
                $expected = $calculator->calculate(
                    (string) $payment->amount,
                    (int) $payment->general_support_percentage
                );
            } catch (\Throwable $exception) {
                throw new FinancialAllocationIntegrityException(
                    "Donation payment {$payment->getKey()} has an invalid allocation amount.",
                    previous: $exception
                );
            }

            if ($this->toCents((string) $payment->general_support_amount) < 0
                || $this->toCents((string) $payment->project_fund_amount) < 0
                || $this->toCents($expected['general_support_amount']) !== $this->toCents((string) $payment->general_support_amount)
                || $this->toCents($expected['project_fund_amount']) !== $this->toCents((string) $payment->project_fund_amount)) {
                throw new FinancialAllocationIntegrityException(
                    "Donation payment {$payment->getKey()} has inconsistent allocation amounts."
                );
            }
        }
    }

    private function toCents(string $amount): int
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches) !== 1) {
            return -1;
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    public function verifiedDonationsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): Builder {
        $verifiedPayments = fn (): Builder => $this->verifiedPaymentsBetween($fromDate, $toDate);
        $this->assertValidAllocationSnapshots($verifiedPayments());

        return Donation::query()
            ->forFinancialCalculations()
            ->whereIn(
                'donations.id',
                $verifiedPayments()->select('donation_payments.donation_id')
            )
            ->with(['payments' => static function (Builder|Relation $query) use ($verifiedPayments): void {
                $query->whereIn(
                    'donation_payments.id',
                    $verifiedPayments()->select('donation_payments.id')
                );
                $query->orderBy('verified_at')->orderBy('id');
            }]);
    }

    public function verifiedPaymentsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): Builder {
        $query = $this->model->newQuery();
        $this->constrainVerifiedPayments($query, $fromDate, $toDate);

        return $query;
    }

    private function verifiedDonationsQuery(?int $projectId = null): Builder
    {
        return Donation::query()
            ->whereIn(
                'donations.id',
                $this->verifiedPaymentsBetween(null, null)
                    ->select('donation_payments.donation_id')
            )
            ->when($projectId !== null, static fn (Builder $query): Builder => $query
                ->where('project_id', $projectId));
    }

    private function constrainVerifiedPayments(
        Builder|Relation $query,
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): void {
        $query->whereHas('status', static fn (Builder $status): Builder => $status
            ->where('key', 'received')
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'payment-status')))
            ->whereNotNull('verified_at')
            ->whereHas('donation', static fn (Builder $donation): Builder => $donation
                ->forFinancialCalculations());

        if ($fromDate !== null) {
            $query->where('verified_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $query->where('verified_at', '<=', $toDate);
        }
    }

    public function pendingDonationPayments(?int $projectId = null): int|float|string
    {
        return $this->sumForStatus(['submitted', 'awaiting_collection'], $projectId);
    }

    private function sumForStatus(array $statuses, ?int $projectId): int|float|string
    {
        return $this->model->newQuery()
            ->whereHas('status', static fn (Builder $query) => $query
                ->whereIn('key', $statuses)
                ->whereHas('category', static fn (Builder $category) => $category
                    ->where('key', 'payment-status')))
            ->whereHas('donation', static fn (Builder $donation): Builder => $donation
                ->forFinancialCalculations()
                ->when($projectId !== null, static fn (Builder $donation): Builder => $donation
                    ->where('project_id', $projectId)))
            ->sum('amount');
    }
}
