<?php

namespace App\View\Components;

use App\Models\Project;
use App\Services\CurrencyService;
use App\Services\ProjectFundTotals;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ProjectFundSummary extends Component
{
    public array $summary;

    public function __construct(
        public Project $project,
        ProjectFundTotals $fundTotals,
        public CurrencyService $currency,
        public bool $admin = false
    ) {
        $this->summary = $fundTotals->summary($project);
    }

    public function render(): View
    {
        return view('components.project-fund-summary');
    }
}
