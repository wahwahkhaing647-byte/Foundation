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

    public string $availableBalance;

    public string $routePrefix;

    public array $routeParameters;

    public function __construct(
        public FinancialAssistanceApplication $application,
        public CurrencyService $currency,
        ProjectFundTotals $fundTotals
    ) {
        $availableCents = $fundTotals->availableBalanceCents($application->project);
        $maximumCents = min(
            $fundTotals->toCents($application->requested_amount),
            max(0, $availableCents)
        );
        $this->maximumApproval = $fundTotals->fromCents($maximumCents);
        $this->availableBalance = $fundTotals->fromCents($availableCents);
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
