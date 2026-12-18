@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Donation Report')
@section('description', 'Review donation records, payment attempts, and verified contributions.')
@section('content')
@php
    $today = \Illuminate\Support\Carbon::today();
    $datePresets = [
        'Today' => [$today->toDateString(), $today->toDateString()],
        'Last 7 Days' => [$today->copy()->subDays(6)->toDateString(), $today->toDateString()],
        'This Month' => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()],
    ];
@endphp

<section class="space-y-5" aria-labelledby="donation-report-heading">
    <h2 id="donation-report-heading" class="sr-only">Donation Report</h2>

    <form method="GET" action="{{ route('role.reports.donations', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="rounded-xl border border-slate-200 bg-white px-3 py-3 shadow-sm sm:px-4">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-3 md:flex-nowrap md:gap-x-1.5">
            <x-icon name="calendar" class="h-4 w-4 shrink-0 text-emerald-800" />
            <div class="flex flex-wrap items-center gap-x-2 gap-y-2 md:flex-nowrap md:gap-x-1.5">
                <div class="flex items-center gap-1.5">
                    <label for="from_date" class="whitespace-nowrap text-[9px] font-medium text-slate-700">From Date:</label>
                    <input id="from_date" name="from_date" type="date" value="{{ $filters['from_date'] ?? '' }}"
                        class="form-input h-6 w-[72px] min-w-0 px-1 py-0 text-[9px]">
                </div>
                <div class="flex items-center gap-1.5">
                    <label for="to_date" class="whitespace-nowrap text-[9px] font-medium text-slate-700">To Date:</label>
                    <input id="to_date" name="to_date" type="date" value="{{ $filters['to_date'] ?? '' }}"
                        class="form-input h-6 w-[72px] min-w-0 px-1 py-0 text-[9px]">
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1 md:flex-nowrap">
                @foreach ($datePresets as $label => [$fromDate, $toDate])
                    <a href="{{ route('role.reports.donations', [
                        'roleSlug' => request()->route('roleSlug'),
                        'from_date' => $fromDate,
                        'to_date' => $toDate,
                    ]) }}"
                        class="inline-flex min-h-6 items-center justify-center whitespace-nowrap rounded-full border border-slate-200 bg-white px-2 text-[9px] font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                        {{ $label }}
                    </a>
                @endforeach
                <a href="{{ route('role.reports.donations', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex min-h-6 items-center justify-center whitespace-nowrap rounded-full border border-slate-200 bg-white px-2 text-[9px] font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    All Time
                </a>
            </div>
            <div class="flex flex-wrap items-center gap-1 md:ml-auto md:flex-nowrap md:shrink-0">
                <button type="submit"
                    class="inline-flex min-h-6 shrink-0 items-center justify-center whitespace-nowrap rounded-lg px-2.5 text-[9px] font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                    style="background-color: #168363; color: #fff;">
                    Filter
                </button>
                <a href="{{ route('role.reports.donations', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex min-h-6 shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 text-[9px] font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    Reset
                </a>
            </div>
        </div>
        <div class="mt-2 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('role.reports.donations.pdf', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                target="_blank" rel="noopener"
                class="inline-flex min-h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg px-3 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                style="background-color: #168363; color: #fff;">
                <x-icon name="plus" class="h-3.5 w-3.5" />
                New Export
            </a>
            <a href="{{ route('role.reports.donations.pdf', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                class="inline-flex min-h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg px-3 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                style="background-color: #168363; color: #fff;">
                <x-icon name="download" class="h-3.5 w-3.5" />
                Export PDF
            </a>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex min-h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                Back to dashboard
            </a>
        </div>
        <p class="mt-2 pl-6 text-[9px] leading-4 text-slate-500">
            Date ranges use donation date for records, verification date for received payments, submission date for pending attempts, and review date for rejected attempts.
        </p>
    </form>

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            [
                'label' => 'Total Donations',
                'count' => $summary['total_donations'],
                'amount' => $summary['total_donation_amount'],
                'description' => 'Donation records and recorded amounts',
                'tone' => 'emerald',
                'icon' => 'coins',
                'badge' => null,
            ],
            [
                'label' => 'Verified Donations',
                'count' => $summary['verified_donations'],
                'amount' => $summary['verified_donation_amount'],
                'description' => 'Unique donations with received payment',
                'tone' => 'green',
                'icon' => 'check-circle',
                'badge' => 'Received',
            ],
            [
                'label' => 'Pending Payments',
                'count' => $summary['pending_payments'],
                'amount' => $summary['pending_payment_amount'],
                'description' => 'Individual pending payment attempts',
                'tone' => 'amber',
                'icon' => 'clock-3',
                'badge' => 'Pending',
            ],
            [
                'label' => 'Rejected Payments',
                'count' => $summary['rejected_payments'],
                'amount' => $summary['rejected_payment_amount'],
                'description' => 'Individual rejected payment attempts',
                'tone' => 'rose',
                'icon' => 'x',
                'badge' => 'Rejected',
            ],
        ] as $metric)
            <div @class([
                'rounded-xl border p-4 shadow-sm shadow-slate-900/[0.03]',
                'border-emerald-200 bg-emerald-50/70' => $metric['tone'] === 'emerald',
                'border-slate-200 bg-white' => $metric['tone'] === 'green',
                'border-amber-100 bg-white' => $metric['tone'] === 'amber',
                'border-rose-100 bg-white' => $metric['tone'] === 'rose',
            ])>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</dt>
                    @if ($metric['badge'])
                        <span @class([
                            'rounded-full px-2.5 py-1 text-[10px] font-semibold',
                            'bg-emerald-100 text-emerald-800' => $metric['tone'] === 'green',
                            'bg-amber-100 text-amber-800' => $metric['tone'] === 'amber',
                            'bg-slate-100 text-slate-700' => $metric['tone'] === 'rose',
                        ])>
                            {{ $metric['badge'] }}
                        </span>
                    @else
                        <x-icon :name="$metric['icon']" class="h-5 w-5 text-emerald-700" />
                    @endif
                </div>
                <dd class="mt-2 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                    <span class="text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ number_format($metric['count']) }}</span>
                    <span class="text-sm font-semibold text-emerald-900 tabular-nums">{{ $currency->format($metric['amount'], 0) }}</span>
                </dd>
                <p class="mt-1 text-xs text-slate-500">{{ $metric['description'] }}</p>
            </div>
        @endforeach
    </dl>

    @unless ($hasDonationRecords)
        <div role="status" class="rounded-xl border border-slate-200 bg-white px-5 py-8 text-center shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">No donation records in this date range</h3>
            <p class="mt-1 text-sm text-slate-500">Try another date range or reset the filters to see all donation activity.</p>
        </div>
    @else
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="payment-method-heading">
            <div class="mb-5">
                <h3 id="payment-method-heading" class="text-base font-semibold text-slate-900">Verified Donations by Payment Method</h3>
                <p class="mt-1 text-sm text-slate-500">Each verified donation contributes once to its payment method.</p>
            </div>
            <div class="grid gap-x-6 gap-y-5 lg:grid-cols-2">
                @foreach ($paymentMethods as $method)
                    <div class="grid grid-cols-[minmax(0,8rem)_minmax(0,1fr)] items-center gap-x-4 gap-y-2 sm:grid-cols-[minmax(0,8rem)_minmax(0,1fr)_auto]">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                <x-icon name="coins" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-slate-800">{{ $method['label'] }}</span>
                                <span class="block text-xs text-slate-500">{{ number_format($method['donation_count']) }} donations</span>
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="img"
                            aria-label="{{ $method['label'] }} verified amount chart">
                            <div class="h-full rounded-full bg-emerald-600 transition-all"
                                style="width: {{ $method['bar_percent'] }}%"></div>
                        </div>
                        <span class="col-start-2 text-sm font-semibold tabular-nums text-slate-800 sm:col-start-auto sm:min-w-32 sm:text-right">
                            {{ $currency->format($method['verified_amount'], 0) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="project-breakdown-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 id="project-breakdown-heading" class="text-base font-semibold text-slate-900">Donations by Project</h3>
                <p class="mt-1 text-sm text-slate-500">Recorded donation totals are separate from verified donation income.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Project</th>
                            <th scope="col" class="px-5 py-3 text-right">Donation Records</th>
                            <th scope="col" class="px-5 py-3 text-right">Recorded Amount</th>
                            <th scope="col" class="px-5 py-3 text-right">Verified Donations</th>
                            <th scope="col" class="px-5 py-3 text-right">Verified Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($projects as $project)
                            <tr class="hover:bg-slate-50/70">
                                <th scope="row" class="whitespace-nowrap px-5 py-3 text-left font-medium text-slate-800">
                                    {{ $project->name }}
                                </th>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($project->donation_count) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">
                                    {{ $currency->format($project->donation_amount, 0) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($project->verified_count) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-emerald-800">
                                    {{ $currency->format($project->verified_amount, 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                    No project donation activity matches this date range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endunless
</section>
@endsection
