@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Fund Overview')
@section('description', 'Gross donations, Project Fund allocations, General Support, assistance reserves, and payouts.')

@section('content')
@php
    $summaryCards = [
        [
            'label' => 'Gross Donations',
            'value' => $financialSummary['gross_donations'],
            'detail' => 'Verified payment amounts before allocation',
            'tone' => 'blue',
            'icon' => 'coins',
        ],
        [
            'label' => 'Project Fund Income',
            'value' => $financialSummary['income'],
            'detail' => 'Verified payments after General Support allocation',
            'tone' => 'emerald',
            'icon' => 'coins',
        ],
        [
            'label' => 'General Support Income',
            'value' => $financialSummary['general_support_income'],
            'detail' => 'Verified allocated payment snapshots',
            'tone' => 'emerald',
            'icon' => 'arrow-up-right',
        ],
        [
            'label' => 'Paid Operating Expenses',
            'value' => $financialSummary['paid_operating_expenses'],
            'detail' => 'Paid expenses only',
            'tone' => 'amber',
            'icon' => 'arrow-right',
        ],
        [
            'label' => 'General Support Balance',
            'value' => $financialSummary['general_support_balance'],
            'detail' => 'Allocated income less paid expenses',
            'tone' => 'slate',
            'icon' => 'wallet',
        ],
        [
            'label' => 'Assistance Disbursed',
            'value' => $financialSummary['paid_assistance'],
            'detail' => 'Confirmed assistance payouts',
            'tone' => 'blue',
            'icon' => 'activity',
        ],
        [
            'label' => 'Fund Balance',
            'value' => $financialSummary['fund_balance'],
            'detail' => 'Project Fund income less paid assistance',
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
            'detail' => 'Project Fund income less all approved assistance',
            'tone' => 'emerald',
            'icon' => 'coins',
        ],
    ];
    $trendMonths = collect($financialTrend)->values();
    $flowMaximum = max(1, (float) ($trendMonths
        ->flatMap(fn ($month) => [$month['income'], $month['outflow']])
        ->max() ?? 0));
    $compactFlow = fn (float $value) => $value >= 1000000
        ? number_format($value / 1000000, 1).'m'
        : ($value >= 1000 ? number_format($value / 1000, 0).'k' : number_format($value, 0));
    $trendPoints = $trendMonths->map(function (array $month, int $index) use ($flowMaximum): array {
        $x = 90 + ($index * 145);

        return [
            'x' => $x,
            'income_y' => 204 - (((float) $month['income'] / $flowMaximum) * 168),
            'outflow_y' => 204 - (((float) $month['outflow'] / $flowMaximum) * 168),
        ];
    });
    $incomeLine = $trendPoints->map(fn (array $point) => $point['x'].','.$point['income_y'])->implode(' ');
    $outflowLine = $trendPoints->map(fn (array $point) => $point['x'].','.$point['outflow_y'])->implode(' ');
    $hasRecentFinancialActivity = $trendMonths->contains(
        fn ($month) => (float) $month['income'] > 0 || (float) $month['outflow'] > 0
    );
    $roleSlug = request()->route('roleSlug');
@endphp

<div class="space-y-4 rounded-2xl bg-[#f4f7f5] p-4 sm:p-5">
    <header class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-50 via-sky-50 to-emerald-50 px-5 py-5 sm:px-7 sm:py-6">
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-20 h-56 w-56 rounded-full border-[32px] border-white/50"></div>
        <div aria-hidden="true" class="pointer-events-none absolute right-40 top-0 h-40 w-40 rounded-full bg-emerald-100/40 blur-2xl"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#123f35] text-white shadow-sm sm:h-16 sm:w-16">
                    <x-icon name="wallet" class="h-7 w-7 sm:h-8 sm:w-8" />
                </span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-800">Fund Management</p>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Fund Overview</h1>
                    <p class="mt-1 text-xs text-slate-600 sm:text-sm">Project Fund income, General Support, assistance reserves, payouts, and available funds.</p>
                </div>
            </div>
            <nav class="relative ml-auto flex flex-wrap justify-end gap-2" aria-label="Financial management shortcuts">
            @if (auth()->user()->can('view payments') && \Illuminate\Support\Facades\Route::has('role.donations.index'))
                <a href="{{ route('role.donations.index', ['roleSlug' => $roleSlug]) }}"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-emerald-200 bg-white px-3.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-emerald-50">
                    <x-icon name="coins" class="h-4 w-4 text-emerald-700" />
                    Donations
                </a>
            @endif
            @if (auth()->user()->can('manage disbursements') && \Illuminate\Support\Facades\Route::has('role.financial-assistance-applications.disbursements.index'))
                <a href="{{ route('role.financial-assistance-applications.disbursements.index', ['roleSlug' => $roleSlug]) }}"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-emerald-200 bg-white px-3.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-emerald-50">
                    <x-icon name="wallet" class="h-4 w-4 text-emerald-700" />
                    Disbursements
                </a>
            @endif
            @if (auth()->user()->can('view financial reports') && \Illuminate\Support\Facades\Route::has('role.reports.financial'))
                <a href="{{ route('role.reports.financial', ['roleSlug' => $roleSlug]) }}"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#123f35] px-3.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#0d332b]">
                    <x-icon name="file-text" class="h-4 w-4" />
                    Financial Reports
                </a>
            @endif
            </nav>
        </div>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Financial position">
        @foreach ($summaryCards as $card)
            <article class="group relative min-w-0 overflow-hidden rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-sm shadow-slate-900/[0.03] transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-4">
                <div @class([
                    'absolute inset-x-0 top-0 h-1',
                    'bg-emerald-600' => $card['tone'] === 'emerald',
                    'bg-sky-600' => $card['tone'] === 'blue',
                    'bg-amber-500' => $card['tone'] === 'amber',
                    'bg-slate-400' => $card['tone'] === 'slate',
                ])></div>
                <div class="flex min-h-[7rem] flex-col">
                    <div class="flex items-start justify-between gap-2">
                        <p class="min-h-8 text-xs font-medium leading-4 text-slate-600">{{ $card['label'] }}</p>
                        <span @class([
                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-full ring-1 ring-inset',
                            'bg-emerald-50 text-emerald-700 ring-emerald-100' => $card['tone'] === 'emerald',
                            'bg-sky-50 text-sky-700 ring-sky-100' => $card['tone'] === 'blue',
                            'bg-amber-50 text-amber-700 ring-amber-100' => $card['tone'] === 'amber',
                            'bg-slate-50 text-slate-600 ring-slate-200' => $card['tone'] === 'slate',
                        ])>
                            <x-icon :name="$card['icon']" class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-1 break-words text-base font-bold leading-5 tracking-tight text-slate-900 tabular-nums sm:text-lg">
                            {{ $currency->format($card['value']) }}
                    </p>
                    <p class="mt-auto pt-1.5 text-[10px] leading-4 text-slate-500">{{ $card['detail'] }}</p>
                </div>
            </article>
        @endforeach
    </section>

    <p class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11px] leading-4 text-slate-600">
        Historical verified payments without allocation snapshots remain Project Fund income and are excluded from General Support income.
    </p>

    <section class="grid min-w-0 gap-4 xl:grid-cols-5" aria-label="Financial trends and position">
        <article class="surface-card min-w-0 p-4 sm:p-5 xl:col-span-3" aria-labelledby="financial-trend-heading">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="financial-trend-heading" class="text-sm font-semibold text-slate-900">Income and Disbursement Trends</h2>
                    <p class="mt-1 text-xs text-slate-500">Project Fund income and assistance payouts over the last four months.</p>
                </div>
                <span class="rounded-full bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-200">MMK</span>
            </div>
            <div class="mb-2 flex flex-wrap items-center gap-x-5 gap-y-2 text-[11px] text-slate-600" aria-label="Chart legend">
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>Project Fund income</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Assistance disbursed</span>
            </div>
            <div class="w-full overflow-x-auto">
                <svg class="h-64 min-w-[36rem] w-full" viewBox="0 0 640 260" role="img" aria-labelledby="fund-trend-title fund-trend-description">
                    <title id="fund-trend-title">Project Fund income and assistance disbursements by month</title>
                    <desc id="fund-trend-description">Lines compare Project Fund income with assistance paid during the last four months.</desc>
                    @foreach (range(0, 4) as $tick)
                        @php
                            $gridY = 204 - ($tick * 42);
                            $axisValue = $flowMaximum * ($tick / 4);
                        @endphp
                        <line x1="58" y1="{{ $gridY }}" x2="592" y2="{{ $gridY }}" stroke="#e8edf0" stroke-width="1" />
                        <text x="52" y="{{ $gridY + 3 }}" text-anchor="end" fill="#94a3b8" font-size="9">{{ $compactFlow($axisValue) }}</text>
                    @endforeach
                    <text x="8" y="18" fill="#94a3b8" font-size="9">MMK</text>
                    <polyline points="{{ $incomeLine }}" fill="none" stroke="#059669" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline points="{{ $outflowLine }}" fill="none" stroke="#f59e0b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    @foreach ($trendMonths as $index => $month)
                        @php($plotX = $trendPoints[$index]['x'])
                        <circle cx="{{ $plotX }}" cy="{{ $trendPoints[$index]['income_y'] }}" r="4" fill="#059669" stroke="white" stroke-width="2">
                            <title>{{ $month['label'] }} Project Fund income: {{ $currency->format($month['income']) }}</title>
                        </circle>
                        <circle cx="{{ $plotX }}" cy="{{ $trendPoints[$index]['outflow_y'] }}" r="4" fill="#f59e0b" stroke="white" stroke-width="2">
                            <title>{{ $month['label'] }} assistance disbursed: {{ $currency->format($month['outflow']) }}</title>
                        </circle>
                        <text x="{{ $plotX }}" y="232" text-anchor="middle" fill="#64748b" font-size="10">{{ $month['label'] }}</text>
                    @endforeach
                </svg>
            </div>
            @unless ($hasRecentFinancialActivity)
                <p class="mt-2 rounded-lg bg-slate-50 px-4 py-3 text-center text-xs text-slate-500">
                    No verified donations or assistance payouts were recorded during this period.
                </p>
            @endunless
        </article>

        <article class="surface-card min-w-0 overflow-hidden xl:col-span-2" aria-labelledby="fund-position-heading">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                        <x-icon name="wallet" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 id="fund-position-heading" class="text-sm font-semibold text-slate-900">Fund Position</h2>
                        <p class="mt-1 text-xs text-slate-500">Current allocation of verified funds</p>
                    </div>
                </div>
            </div>
            <dl class="divide-y divide-slate-100 px-4 sm:px-5">
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="inline-flex min-w-0 items-center gap-2 text-xs text-slate-600">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-600"></span>
                        <span class="truncate">Project Fund income</span>
                    </dt>
                    <dd class="shrink-0 text-xs font-semibold tabular-nums text-slate-900">{{ $currency->format($financialSummary['income']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="inline-flex min-w-0 items-center gap-2 text-xs text-slate-600">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-sky-600"></span>
                        <span class="truncate">Assistance disbursed</span>
                    </dt>
                    <dd class="shrink-0 text-xs font-semibold tabular-nums text-slate-900">{{ $currency->format($financialSummary['paid_assistance']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="inline-flex min-w-0 items-center gap-2 text-xs text-slate-600">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500"></span>
                        <span class="truncate">Reserved assistance</span>
                    </dt>
                    <dd class="shrink-0 text-xs font-semibold tabular-nums text-slate-900">{{ $currency->format($financialSummary['awaiting_payment']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="inline-flex min-w-0 items-center gap-2 text-xs text-slate-600">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-violet-500"></span>
                        <span class="truncate">Available for new approvals</span>
                    </dt>
                    <dd class="shrink-0 text-xs font-semibold tabular-nums text-slate-900">{{ $currency->format($financialSummary['available_balance']) }}</dd>
                </div>
            </dl>
        </article>
    </section>

    @if ($canViewProjects)
        <section class="surface-card min-w-0 overflow-hidden" aria-labelledby="project-fund-overview-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                        <x-icon name="layers" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 id="project-fund-overview-heading" class="text-sm font-semibold text-slate-900">Project Fund Summaries</h2>
                        <p class="mt-1 text-xs text-slate-500">Project Fund allocations, payouts, reserves, and available balance by project.</p>
                    </div>
                </div>
            </div>
            <x-fund-project-overview :projects="$fundOverviewProjects" />
        </section>
    @endif
</div>
@endsection
