@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Financial Report')
@section('description', 'Review verified income, assistance outflow, and available funds.')
@section('content')
@php
    $today = \Illuminate\Support\Carbon::today();
    $fromDate = $filters['from_date'] ?? null;
    $toDate = $filters['to_date'] ?? null;
    $datePresets = [
        'Today' => [$today->toDateString(), $today->toDateString()],
        'Last 30 Days' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
        'Q'.$today->quarter.' '.$today->year => [$today->copy()->startOfQuarter()->toDateString(), $today->toDateString()],
        'Year to Date' => [$today->copy()->startOfYear()->toDateString(), $today->toDateString()],
    ];
    $rangeName = $fromDate === $today->copy()->startOfMonth()->toDateString()
        && $toDate === $today->toDateString()
        ? 'This Month'
        : 'Custom Range';
    foreach ($datePresets as $label => [$presetFrom, $presetTo]) {
        if ($fromDate === $presetFrom && $toDate === $presetTo) {
            $rangeName = $label;
            break;
        }
    }
    $rangeDescription = ($fromDate ? \Illuminate\Support\Carbon::parse($fromDate)->format('M j') : 'Beginning')
        .' - '.($toDate ? \Illuminate\Support\Carbon::parse($toDate)->format('M j, Y') : 'Today');
    $monthlyTrend = $financialDetails['monthly_trend'];
    $monthlyMaximum = max(1, (float) collect($monthlyTrend)->max(
        static fn (array $month): float => max((float) $month['income'], (float) $month['outflow'])
    ));
    $balanceMinimum = min(0, (float) collect($monthlyTrend)->min('balance'));
    $balanceMaximum = max(1, (float) collect($monthlyTrend)->max('balance'));
    $balanceRange = max(1, $balanceMaximum - $balanceMinimum);
    $balancePoints = collect($monthlyTrend)->values()->map(
        static function (array $month, int $index) use ($monthlyTrend, $balanceMinimum, $balanceRange): string {
            $x = count($monthlyTrend) > 1 ? 50 + $index * (300 / (count($monthlyTrend) - 1)) : 200;
            $y = 135 - (((float) $month['balance'] - $balanceMinimum) / $balanceRange * 100);

            return round($x, 1).','.round($y, 1);
        }
    )->implode(' ');
    $sparklinePoints = static function (string $key) use ($monthlyTrend): string {
        $values = collect($monthlyTrend)->pluck($key)->map(static fn ($value): float => (float) $value);
        $minimum = (float) $values->min();
        $range = max(1, (float) $values->max() - $minimum);

        return collect($monthlyTrend)->values()->map(
            static function (array $month, int $index) use ($monthlyTrend, $key, $minimum, $range): string {
                $x = count($monthlyTrend) > 1 ? 2 + $index * (52 / (count($monthlyTrend) - 1)) : 28;
                $y = 24 - (((float) $month[$key] - $minimum) / $range * 18);

                return round($x, 1).','.round($y, 1);
            }
        )->implode(' ');
    };
    $monthlyIncomeChange = null;
    if (count($monthlyTrend) > 1) {
        $previousMonthIncome = (float) $monthlyTrend[count($monthlyTrend) - 2]['income'];
        if ($previousMonthIncome > 0) {
            $monthlyIncomeChange = (((float) $monthlyTrend[count($monthlyTrend) - 1]['income'] - $previousMonthIncome) / $previousMonthIncome) * 100;
        }
    }
    $balancePercent = (float) $summary['income'] > 0
        ? min(100, max(0, (float) $summary['available_balance'] / (float) $summary['income'] * 100))
        : 0;
@endphp

<section class="space-y-3" aria-labelledby="financial-report-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="financial-report-heading" class="text-lg font-semibold text-slate-900">Financial Report</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('role.reports.financial.pdf', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                style="background-color: #123f35; color: #fff;">
                <x-icon name="file-text" class="h-3.5 w-3.5" />
                Export PDF
            </a>
            <a href="{{ route('role.reports.financial.csv', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                style="background-color: #123f35; color: #fff;">
                <x-icon name="download" class="h-3.5 w-3.5" />
                Export CSV
            </a>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex min-h-8 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                <x-icon name="arrow-left" class="mr-1.5 h-3.5 w-3.5" />
                Back to Dashboard
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('role.reports.financial', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="rounded-xl border border-slate-200 bg-white p-2.5 shadow-sm sm:px-3">
        <div class="flex flex-wrap items-center gap-2">
            <details class="relative">
                <summary class="flex min-h-9 max-w-full cursor-pointer list-none items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                    <x-icon name="calendar" class="h-4 w-4 shrink-0 text-slate-700" />
                    <span class="min-w-0 truncate">Date Range: <strong class="font-semibold">{{ $rangeName }} ({{ $rangeDescription }})</strong></span>
                    <x-icon name="chevron-down" class="h-3.5 w-3.5 shrink-0 text-slate-500" />
                </summary>
                <div class="absolute left-0 top-full z-20 mt-2 grid min-w-64 grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-lg">
                    <label for="financial_from_date" class="text-[11px] font-medium text-slate-600">
                        From date
                        <input id="financial_from_date" name="from_date" type="date" value="{{ $fromDate ?? '' }}"
                            class="form-input mt-1 h-8 w-full text-xs">
                    </label>
                    <label for="financial_to_date" class="text-[11px] font-medium text-slate-600">
                        To date
                        <input id="financial_to_date" name="to_date" type="date" value="{{ $toDate ?? '' }}"
                            class="form-input mt-1 h-8 w-full text-xs">
                    </label>
                </div>
            </details>

            @foreach ($datePresets as $label => [$presetFrom, $presetTo])
                <a href="{{ route('role.reports.financial', [
                    'roleSlug' => request()->route('roleSlug'),
                    'from_date' => $presetFrom,
                    'to_date' => $presetTo,
                ]) }}"
                    class="inline-flex min-h-8 items-center justify-center whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    {{ $label }}
                </a>
            @endforeach

            <div class="ml-auto flex items-center gap-2">
                <button type="submit"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                    style="background-color: #16a579; color: #fff;">
                    <x-icon name="filter" class="h-3.5 w-3.5" />
                    Filter
                </button>
                <a href="{{ route('role.reports.financial.pdf', [
                    'roleSlug' => request()->route('roleSlug'),
                    ...array_filter($filters, static fn ($value) => filled($value)),
                ]) }}"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    <x-icon name="download" class="h-3.5 w-3.5" />
                    Download Report
                </a>
            </div>
        </div>
    </form>

    <dl class="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            [
                'label' => 'Total Income',
                'key' => 'income',
                'description' => 'Verified donations only.',
                'icon' => 'arrow-up-right',
                'tone' => 'emerald',
            ],
            [
                'label' => 'Total Outflow',
                'key' => 'paid_assistance',
                'description' => 'Assistance marked as paid.',
                'icon' => 'arrow-right',
                'tone' => 'amber',
            ],
            [
                'label' => 'Fund Balance',
                'key' => 'fund_balance',
                'description' => 'Income less assistance actually paid.',
                'icon' => 'wallet',
                'tone' => 'slate',
            ],
            [
                'label' => 'Total Approved Assistance',
                'key' => 'approved_assistance',
                'description' => 'All approved assistance, paid or unpaid.',
                'icon' => 'check-circle',
                'tone' => 'emerald',
            ],
            [
                'label' => 'Reserved Amount',
                'key' => 'awaiting_payment',
                'description' => 'Approved assistance not yet marked as paid.',
                'icon' => 'coins',
                'tone' => 'amber',
            ],
            [
                'label' => 'Available for Approvals',
                'key' => 'available_balance',
                'description' => 'Income less all approved assistance.',
                'icon' => 'activity',
                'tone' => 'slate',
            ],
        ] as $metric)
            <div class="flex min-h-[84px] items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm shadow-slate-900/[0.04] transition-shadow hover:shadow-md">
                <span @class([
                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                    'bg-emerald-50 text-emerald-700' => $metric['tone'] === 'emerald',
                    'bg-amber-50 text-amber-700' => $metric['tone'] === 'amber',
                    'bg-slate-100 text-slate-700' => $metric['tone'] === 'slate',
                ])>
                    <x-icon :name="$metric['icon']" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="truncate text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</dt>
                        @if ($metric['key'] === 'income' && $monthlyIncomeChange !== null)
                            <span @class([
                                'whitespace-nowrap text-[10px] font-medium',
                                'text-emerald-800' => $monthlyIncomeChange >= 0,
                                'text-rose-700' => $monthlyIncomeChange < 0,
                            ])>
                                {{ $monthlyIncomeChange > 0 ? '+' : '' }}{{ number_format($monthlyIncomeChange, 1) }}% vs last month
                            </span>
                        @endif
                        @if ($metric['key'] === 'fund_balance')
                            <span class="whitespace-nowrap text-[10px] font-medium text-emerald-800">Safe balance</span>
                        @endif
                    </div>
                    <dd class="mt-1 text-lg font-semibold leading-6 tracking-tight text-slate-900 tabular-nums">
                        {{ $currency->format($summary[$metric['key']], 0) }}
                    </dd>
                    <p class="truncate text-[11px] leading-4 text-slate-500">{{ $metric['description'] }}</p>
                    @if ($metric['key'] === 'available_balance')
                        <div class="mt-1 h-1 overflow-hidden rounded-full bg-slate-100" role="img"
                            aria-label="Available balance is {{ number_format($balancePercent, 1) }} percent of verified income">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $balancePercent }}%"></div>
                        </div>
                    @endif
                </div>
                @if (in_array($metric['key'], ['income', 'paid_assistance', 'fund_balance'], true))
                    @php
                        $sparklineKey = match ($metric['key']) {
                            'income' => 'income',
                            'paid_assistance' => 'outflow',
                            default => 'balance',
                        };
                        $sparklineColor = $metric['key'] === 'paid_assistance' ? '#94a3b8' : '#22a879';
                    @endphp
                    <svg class="h-7 w-12 shrink-0" viewBox="0 0 56 28" aria-hidden="true">
                        <polyline points="{{ $sparklinePoints($sparklineKey) }}" fill="none" stroke="{{ $sparklineColor }}"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                @endif
            </div>
        @endforeach
    </dl>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.03]"
            aria-labelledby="cash-flow-heading">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 id="cash-flow-heading" class="text-sm font-semibold text-slate-900">Monthly Cash Flow &amp; Funds Trend</h3>
                <span class="text-[11px] font-semibold text-emerald-900">
                    Net Balance {{ $currency->format($summary['fund_balance'], 0) }}
                </span>
            </div>
            <div class="relative h-40 border-b border-slate-200" style="height: 10rem;" role="img"
                aria-label="Monthly verified donation income, paid assistance outflow, and net fund balance for the last four months">
                <div class="absolute inset-0 grid grid-rows-4">
                    @foreach (range(1, 4) as $line)
                        <div class="border-t border-dashed border-slate-100"></div>
                    @endforeach
                </div>
                <div class="absolute inset-0 flex items-end justify-around">
                    @foreach ($monthlyTrend as $month)
                        @php
                            $incomeHeight = $month['income'] > 0 ? max(3, (int) round($month['income'] / $monthlyMaximum * 68)) : 0;
                            $outflowHeight = $month['outflow'] > 0 ? max(3, (int) round($month['outflow'] / $monthlyMaximum * 68)) : 0;
                        @endphp
                        <div class="relative flex h-full w-1/5 items-end justify-center gap-1 pb-4">
                            <span class="w-8 rounded-t bg-emerald-500" style="height: {{ $incomeHeight }}%"></span>
                            <span class="w-8 rounded-t bg-amber-500" style="height: {{ $outflowHeight }}%"></span>
                            <span class="absolute bottom-1 text-[10px] text-slate-500">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 400 160" preserveAspectRatio="none" aria-hidden="true">
                    <polyline points="{{ $balancePoints }}" fill="none" stroke="#176b50" stroke-width="2.5" vector-effect="non-scaling-stroke" />
                    @foreach (explode(' ', $balancePoints) as $point)
                        @php([$pointX, $pointY] = explode(',', $point))
                        <circle cx="{{ $pointX }}" cy="{{ $pointY }}" r="3.5" fill="#ffffff" stroke="#176b50" stroke-width="2" vector-effect="non-scaling-stroke" />
                    @endforeach
                </svg>
            </div>
        </section>

        <section class="flex flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.03]"
            style="display: flex; flex-direction: column;"
            aria-labelledby="outflow-category-heading">
            <h3 id="outflow-category-heading" class="text-sm font-semibold text-slate-900">Outflow Breakdown by Project Category</h3>
            <p class="mt-1 text-[11px] text-slate-500">Paid assistance within the selected date range.</p>
            <div class="mt-3 flex flex-1 flex-col justify-evenly gap-3"
                style="display: flex; flex: 1 1 0%; flex-direction: column; justify-content: space-evenly; gap: 1rem;">
                @forelse ($financialDetails['outflow_by_category'] as $category)
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-3 text-xs">
                            <span class="truncate font-medium text-slate-700">{{ $category['name'] }}</span>
                            <span class="shrink-0 font-semibold tabular-nums text-slate-800">{{ $currency->format($category['amount'], 0) }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100" style="height: 0.5rem;"
                            role="img" aria-label="{{ $category['name'] }} represents {{ number_format($category['percent'], 1) }} percent of paid assistance">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $category['percent'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg bg-slate-50 px-3 py-5 text-center text-xs text-slate-500">
                        No assistance outflow in this date range.
                    </p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
        aria-labelledby="recent-transactions-heading">
        <div class="border-b border-slate-100 px-4 py-3">
            <h3 id="recent-transactions-heading" class="text-sm font-semibold text-slate-900">Recent Financial Transactions &amp; Disbursals</h3>
            <p class="mt-1 text-[11px] text-slate-500">Verified donations and paid assistance in the selected date range.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-left text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-3 py-2">Date</th>
                        <th scope="col" class="px-3 py-2">Project</th>
                        <th scope="col" class="px-3 py-2">Transaction Type</th>
                        <th scope="col" class="px-3 py-2 text-right">Amount</th>
                        <th scope="col" class="px-3 py-2">Method</th>
                        <th scope="col" class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($financialDetails['recent_transactions'] as $transaction)
                        <tr class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $transaction['date']->format('M d, Y') }}</td>
                            <td class="max-w-56 truncate px-3 py-2 font-medium text-slate-800">{{ $transaction['project'] }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-slate-700">{{ $transaction['type'] }}</td>
                            <td @class([
                                'whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums',
                                'text-emerald-800' => $transaction['direction'] === 'income',
                                'text-rose-700' => $transaction['direction'] === 'outflow',
                            ])>
                                {{ $transaction['direction'] === 'income' ? '+' : '- ' }}{{ $currency->format($transaction['amount'], 0) }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $transaction['method'] }}</td>
                            <td class="whitespace-nowrap px-3 py-2">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium',
                                    'bg-emerald-50 text-emerald-800' => $transaction['direction'] === 'income',
                                    'bg-slate-100 text-slate-700' => $transaction['direction'] === 'outflow',
                                ])>
                                    {{ $transaction['status'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">
                                No verified donations or paid assistance in this date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="text-[11px] leading-4 text-slate-500">
        Unverified donation payments are excluded. Assistance counts as outflow only when marked as paid.
    </p>

    @unless ($hasFinancialRecords)
        <p role="status" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            No donation or assistance application records are available yet.
        </p>
    @endunless
</section>
@endsection
