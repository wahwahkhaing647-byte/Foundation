<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DonationPaymentReviewRequest;
use App\Http\Requests\DonationsRequest;
use App\Models\Donation;
use App\Models\Project;
use App\Models\Role;
use App\Services\DonationAllocationCalculator;
use App\Services\DonationCertificateService;
use App\Services\Donations;
use App\Services\GeneralSupportSettings;
use App\Services\ProjectFundTotals;
use App\Services\Projects;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonationController extends Controller
{
    public function __construct(
        private readonly Donations $donations,
        private readonly Projects $projects
    ) {
        parent::__construct($donations);
    }

    public function create(Project $project, ProjectFundTotals $fundTotals): View
    {
        $this->authorize('create', Donation::class);
        $project = $this->projects->findPubliclyVisible($project->id);
        abort_unless($project && $project->isDonationOpen(), 404);

        return view('user.donations.create', [
            'project' => $project,
            'targetReached' => $fundTotals->targetReached($project),
        ]);
    }

    public function userStore(DonationsRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', Donation::class);
        $project = $this->projects->findPubliclyVisible($project->id);
        abort_unless($project, 404);

        $donation = $this->donations->store($request->user(), $project, $request->validated());

        $messageKey = $request->validated('payment_method') === 'cash'
            ? 'DONATION_CASH_SUBMITTED'
            : 'DONATION_SUBMITTED';

        return redirect()->route('donations.mine')
            ->with('status', $this->donationMessage($messageKey));
    }

    public function userDonationHistory(Request $request): View
    {
        $this->authorize('viewAny', Donation::class);

        return view('user.donations.index', [
            'donations' => $this->donations->forUser($request->user()),
        ]);
    }

    public function userShow(
        Donation $donation,
        GeneralSupportSettings $generalSupportSettings,
        DonationAllocationCalculator $allocationCalculator
    ): View {
        $this->authorize('view', $donation);

        $donation->load([
            'project',
            'status',
            'reviewer',
            'reviews.reviewer',
            'reviews.payment',
            'payments.status',
            'payments.verifier',
            'certificate',
        ]);

        $latestPayment = $donation->payments->sortByDesc('id')->first();
        $allocation = null;

        if ($latestPayment?->status?->key === 'received') {
            $hasAllocationSnapshot = $latestPayment->general_support_percentage !== null
                || $latestPayment->general_support_amount !== null
                || $latestPayment->project_fund_amount !== null;

            if ($hasAllocationSnapshot) {
                if (
                    $latestPayment->general_support_percentage === null
                    || $latestPayment->general_support_amount === null
                    || $latestPayment->project_fund_amount === null
                ) {
                    throw new \LogicException('The verified donation has an incomplete allocation snapshot.');
                }

                $generalSupportPercentage = (int) $latestPayment->general_support_percentage;
                $allocation = [
                    'general_support_percentage' => $generalSupportPercentage,
                    'project_fund_percentage' => 100 - $generalSupportPercentage,
                    'general_support_amount' => (string) $latestPayment->general_support_amount,
                    'project_fund_amount' => (string) $latestPayment->project_fund_amount,
                    'total_amount' => (string) $latestPayment->amount,
                    'is_finalized' => true,
                    'is_historical' => false,
                ];
            } else {
                $allocation = [
                    'general_support_percentage' => 0,
                    'project_fund_percentage' => 100,
                    'general_support_amount' => '0.00',
                    'project_fund_amount' => (string) $latestPayment->amount,
                    'total_amount' => (string) $latestPayment->amount,
                    'is_finalized' => true,
                    'is_historical' => true,
                ];
            }
        } elseif (
            $latestPayment
            && in_array($latestPayment->status?->key, ['submitted', 'awaiting_collection'], true)
        ) {
            $generalSupportPercentage = $latestPayment->selected_general_support_percentage
                ?? $generalSupportSettings->allocationPercentage();
            $amounts = $allocationCalculator->calculate(
                (string) $latestPayment->amount,
                $generalSupportPercentage
            );
            $allocation = [
                'general_support_percentage' => $generalSupportPercentage,
                'project_fund_percentage' => 100 - $generalSupportPercentage,
                'general_support_amount' => $amounts['general_support_amount'],
                'project_fund_amount' => $amounts['project_fund_amount'],
                'total_amount' => (string) $latestPayment->amount,
                'is_finalized' => false,
                'is_historical' => false,
            ];
        }

        return view('user.donations.show', compact('donation', 'allocation'));
    }

    public function downloadCertificate(Donation $donation, DonationCertificateService $certificates): StreamedResponse
    {
        $this->authorize('view', $donation);

        return $certificates->download($donation);
    }

    public function viewCertificate(Donation $donation, DonationCertificateService $certificates): StreamedResponse
    {
        $this->authorize('view', $donation);

        return $certificates->view($donation);
    }

    public function userResubmitPage(Donation $donation): View
    {
        $this->authorize('resubmit', $donation);
        $donation = $this->donations->findForReview($donation->id);

        return view('user.donations.resubmit', compact('donation'));
    }

    public function userResubmit(DonationsRequest $request, Donation $donation): RedirectResponse
    {
        $this->authorize('resubmit', $donation);
        $this->donations->resubmit($donation, $request->validated());

        return redirect()->route('donations.mine')
            ->with('status', $this->donationMessage('DONATION_RESUBMITTED'));
    }

    public function show($id)
    {
        $id = request()->route('id') ?? $id;
        $donation = $this->donations->findForReview((int) $id);
        $this->authorize('view', $donation);

        return view($this->getBladePath(), [
            'data' => $donation,
            'verifiedAmount' => $this->donations->verifiedPaymentAmountForDonation(
                (int) $donation->getKey()
            ),
        ]);
    }

    public function paymentVerificationIndex(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,verified,rejected,all'],
            'method' => ['nullable', 'in:kpay,wavepay,bank_transfer,cash'],
        ]);

        $data = $this->donations->paymentVerificationData($filters);

        return view('admin.donations.payment-verification', $data);
    }

    public function paymentReview($payment): View
    {
        $paymentId = request()->route('payment') ?? $payment;
        $payment = $this->donations->findPaymentForReview((int) $paymentId);

        return view('admin.donations.payment-review', [
            'payment' => $payment,
            'verifiedAmount' => $this->donations->verifiedPaymentAmountForDonation(
                (int) $payment->donation_id
            ),
        ]);
    }

    public function verifyPayment(
        DonationPaymentReviewRequest $request,
        string $roleSlug,
        string $payment
    ): RedirectResponse {
        $activeRole = $request->attributes->get('activeRole');
        abort_unless($activeRole instanceof Role, 403);

        $this->donations->verifyPayment(
            (int) $payment,
            $request->user(),
            $request->validated('review_note'),
            $activeRole
        );

        return back()->with('status', $this->donationMessage('DONATION_PAYMENT_VERIFIED'));
    }

    public function rejectPayment(
        DonationPaymentReviewRequest $request,
        string $roleSlug,
        string $payment
    ): RedirectResponse {
        $this->donations->rejectPayment(
            (int) $payment,
            $request->user(),
            $request->validated('review_note')
        );

        return back()->with('status', $this->donationMessage('DONATION_PAYMENT_REJECTED'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('view payments');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', 'in:kpay,wavepay,bank_transfer,cash'],
            'status' => ['nullable', 'in:received,pending'],
            'legacy_missing_payment' => ['nullable', 'in:1'],
        ]);

        return $this->donations->exportCsv($filters);
    }

    private function donationMessage(string $key): string
    {
        return $this->customMessages->getMessage($this->customVariables->get($key));
    }
}
