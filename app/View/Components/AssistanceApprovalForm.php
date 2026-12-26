<?php

namespace App\View\Components;

use App\Models\FinancialAssistanceApplication;
use App\Services\CurrencyService;
use App\Services\ProjectFundTotals;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AssistanceApprovalForm extends Component
{
    public string $maximumApproval;

    public string $maximumApprovalInput;

    public string $approvalInput;

    public string $availableBalance;

    public string $routePrefix;

    public array $routeParameters;

    public function __construct(
        public FinancialAssistanceApplication $application,
        public CurrencyService $currency,
        ProjectFundTotals $fundTotals
    ) {
        $availableCents = $fundTotals->approvalAvailableBalanceCents(
            $application->project,
            $fundTotals->toCents($application->requested_amount),
            (int) $application->getKey() !== 1
        );
        $maximumCents = min(
            $fundTotals->toCents($application->requested_amount),
            max(0, $availableCents)
        );
        $maximumCents = intdiv($maximumCents, 100) * 100;
        $this->maximumApproval = $fundTotals->fromCents($maximumCents);
        $this->maximumApprovalInput = (string) intdiv($maximumCents, 100);
        $oldApprovalAmount = old('approved_amount');
        $this->approvalInput = is_numeric($oldApprovalAmount)
            && floor((float) $oldApprovalAmount) === (float) $oldApprovalAmount
                ? (string) (int) $oldApprovalAmount
                : $this->maximumApprovalInput;
        $this->availableBalance = $fundTotals->fromCents(max(0, $availableCents));
        $this->routePrefix = request()->routeIs('role.*') ? 'role.' : '';
        $this->routeParameters = request()->route('roleSlug')
            ? ['roleSlug' => request()->route('roleSlug')]
            : [];
    }

    public function render(): View
    {
        return view('components.assistance-approval-form');
    }
}
