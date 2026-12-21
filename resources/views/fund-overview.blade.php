@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Fund Overview')
@section('description', 'Verified income, assistance reservations, payouts, and project fund summaries.')

@section('content')
@php
    $summaryCards = [
        [
            'label' => 'Verified Donation Income',
            'value' => $financialSummary['income'],
            'detail' => 'Confirmed donation payments',
            'tone' => 'emerald',
            'icon' => 'trending-up',
        ],
        [
            'label' => 'Assistance Disbursed',
            'value' => $financialSummary['paid_assistance'],
            'detail' => 'Confirmed assistance payouts',
            'tone' => 'blue',
            'icon' => 'hand-coins',
        ],
        [
            'label' => 'Fund Balance',
            'value' => $financialSummary['fund_balance'],
            'detail' => 'Verified income less paid assistance',
            'tone' => 'slate',
            'icon' => 'wallet',
        ],
        [
            'label' => 'Reserved for Approved Assistance',
            'value' => $financialSummary['awaiting_payment'],
            'detail' => 'Approved, not yet paid',
            'tone' => 'amber',
            'icon' => 'clock-3',
        ],
        [
            'label' => 'Available for New Approvals',
            'value' => $financialSummary['available_balance'],
            'detail' => 'Verified income less all approved assistance',
            'tone' => 'emerald',
            'icon' => 'circle-dollar-sign',
        ],
    ];
    $trendMonths = collect($financialTrend)->values();
    $flowMaximum = max(1, (float) ($trendMonths
        ->flatMap(fn ($month) => [$month['income'], $month['outflow']])
        ->max() ?? 0));
    $compactFlow = fn (float $value) => $value >= 1000000
        ? number_format($value / 1000000, 1).'m'
        : ($value >= 1000 ? number_format($value / 1000, 0).'k' : number_format($value, 0));
    $hasRecentFinancialActivity = $trendMonths->contains(
        fn ($month) => (float) $month['income'] > 0 || (float) $month['outflow'] > 0
    );
    $roleSlug = request()->route('roleSlug');
@endphp

<div class="space-y-6">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 ring-1 ring-inset ring-emerald-100">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                Fund Management
            </p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Fund Overview</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">
                Review verified income, approved assistance reserves, confirmed payouts, and available funds.
            </p>
        </div>
        <nav class="flex flex-wrap gap-2" aria-label="Financial management shortcuts">
            @if (auth()->user()->can('view payments') && \Illuminate\Support\Facades\Route::has('role.donations.index'))
                <a href="{{ route('role.donations.index', ['roleSlug' => $roleSlug]) }}"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50/50">
                    <x-icon name="coins" class="h-4 w-4 text-emerald-700" />
                    Donations
                </a>
            @endif
            @if (auth()->user()->can('manage disbursements') && \Illuminate\Support\Facades\Route::has('role.financial-assistance-applications.disbursements.index'))
                <a href="{{ route('role.financial-assistance-applications.disbursements.index', ['roleSlug' => $roleSlug]) }}"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50/50">
                    <x-icon name="wallet" class="h-4 w-4 text-emerald-700" />
                    Disbursements
                </a>
            @endif
            @if (auth()->user()->can('view reports') && \Illuminate\Support\Facades\Route::has('role.reports.financial'))
                <a href="{{ route('role.reports.financial', ['roleSlug' => $roleSlug]) }}"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#123f35] px-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0d332b]">
                    <x-icon name="file-text" class="h-4 w-4" />
                    Financial Reports
                </a>
            @endif
        </nav>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="Financial position">
        @foreach ($summaryCards as $card)
            <article class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium leading-5 text-slate-600">{{ $card['label'] }}</p>
                        <p class="mt-2 truncate text-xl font-bold tracking-tight text-slate-900 tabular-nums">
                            {{ $currency->format($card['value']) }}
                        </p>
                        <p class="mt-1 text-[10px] leading-4 text-slate-500">{{ $card['detail'] }}</p>
                    </div>
                    <span @class([
                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset',
                        'bg-emerald-50 text-emerald-700 ring-emerald-100' => $card['tone'] === 'emerald',
                        'bg-sky-50 text-sky-700 ring-sky-100' => $card['tone'] === 'blue',
                        'bg-amber-50 text-amber-700 ring-amber-100' => $card['tone'] === 'amber',
                        'bg-slate-50 text-slate-600 ring-slate-200' => $card['tone'] === 'slate',
                    ])>
                        <x-icon :name="$card['icon']" class="h-4 w-4" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    <section class="surface-card p-5 sm:p-6" aria-labelledby="financial-trend-heading">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="financial-trend-heading" class="text-sm font-semibold text-slate-900">Income and Disbursement Trends</h2>
                <p class="mt-1 text-xs text-slate-500">Verified donation income and assistance payouts over the last four months.</p>
            </div>
            <span class="rounded-full bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-200">MMK</span>
        </div>
        <div class="mb-2 flex flex-wrap items-center gap-x-5 gap-y-2 text-[11px] text-slate-600" aria-label="Chart legend">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-700"></span>Verified income</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-400"></span>Assistance disbursed</span>
        </div>
        <div class="w-full overflow-x-auto">
            <svg class="h-64 min-w-[36rem] w-full" viewBox="0 0 640 260" role="img" aria-labelledby="fund-trend-title fund-trend-description">
                <title id="fund-trend-title">Verified income and assistance disbursements by month</title>
                <desc id="fund-trend-description">Grouped bars compare confirmed donation income with assistance paid during the last four months.</desc>
                @foreach (range(0, 4) as $tick)
                    @php
                        $gridY = 204 - ($tick * 42);
                        $axisValue = $flowMaximum * ($tick / 4);
                    @endphp
                    <line x1="58" y1="{{ $gridY }}" x2="592" y2="{{ $gridY }}" stroke="#e8edf0" stroke-width="1" />
                    <text x="52" y="{{ $gridY + 3 }}" text-anchor="end" fill="#94a3b8" font-size="9">{{ $compactFlow($axisValue) }}</text>
                @endforeach
                <text x="8" y="18" fill="#94a3b8" font-size="9">MMK</text>
                @foreach ($trendMonths as $index => $month)
                    @php
                        $plotX = 105 + ($index * 145);
                        $incomeHeight = ((float) $month['income'] / $flowMaximum) * 168;
                        $outflowHeight = ((float) $month['outflow'] / $flowMaximum) * 168;
                    @endphp
                    <rect x="{{ $plotX - 24 }}" y="{{ 204 - $incomeHeight }}" width="22" height="{{ $incomeHeight }}" rx="3" fill="#16845f">
                        <title>{{ $month['label'] }} verified income: {{ $currency->format($month['income']) }}</title>
                    </rect>
                    <rect x="{{ $plotX + 3 }}" y="{{ 204 - $outflowHeight }}" width="22" height="{{ $outflowHeight }}" rx="3" fill="#f3bd4d">
                        <title>{{ $month['label'] }} assistance disbursed: {{ $currency->format($month['outflow']) }}</title>
                    </rect>
                    <text x="{{ $plotX }}" y="232" text-anchor="middle" fill="#64748b" font-size="10">{{ $month['label'] }}</text>
                @endforeach
            </svg>
        </div>
        @unless ($hasRecentFinancialActivity)
            <p class="mt-2 rounded-lg bg-slate-50 px-4 py-3 text-center text-xs text-slate-500">
                No verified donations or assistance payouts were recorded during this period.
            </p>
        @endunless
    </section>

    @if ($canViewProjects)
        <section class="surface-card overflow-hidden p-5 sm:p-6" aria-labelledby="project-fund-overview-heading">
            <div class="mb-4">
                <h2 id="project-fund-overview-heading" class="text-sm font-semibold text-slate-900">Project Fund Summaries</h2>
                <p class="mt-1 text-xs text-slate-500">Verified income, paid assistance, reserved funds, and available balance by project.</p>
            </div>
            <x-fund-project-overview :projects="$fundOverviewProjects" />
        </section>
    @endif
</div>
@endsection
