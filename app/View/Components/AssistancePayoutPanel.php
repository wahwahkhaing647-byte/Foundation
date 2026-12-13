<?php

namespace App\View\Components;

use App\Models\FinancialAssistanceApplication;
use App\Services\CurrencyService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AssistancePayoutPanel extends Component
{
    public string $routePrefix;

    public array $routeParameters;

    public function __construct(
        public FinancialAssistanceApplication $application,
        public CurrencyService $currency,
        public bool $admin = false
    ) {
        $this->routePrefix = request()->routeIs('role.*') ? 'role.' : '';
        $this->routeParameters = request()->route('roleSlug')
            ? ['roleSlug' => request()->route('roleSlug')]
            : [];
    }

    public function render(): View
    {
        return view('components.assistance-payout-panel');
    }
}
