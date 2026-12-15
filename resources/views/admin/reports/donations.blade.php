@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Donation Report')
@section('description', 'Review donation records, payment attempts, and verified contributions.')
@section('content')
<section class="space-y-5" aria-labelledby="donation-report-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 id="donation-report-heading" class="text-xl font-semibold text-slate-900">Donation Report</h2>
            <p class="mt-1 text-sm text-slate-600">
                Donation records are counted once; pending and rejected totals represent individual payment attempts.
            </p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('role.reports.donations.pdf', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#123f35] px-4 text-sm font-medium text-white transition hover:bg-[#0d332b]">
                Export PDF
            </a>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to dashboard</a>
        </div>
    </div>

    <form method="GET" action="{{ route('role.reports.donations', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-end">
        <div>
            <label for="from_date" class="mb-1 block text-xs font-medium text-slate-600">From date</label>
            <input id="from_date" name="from_date" type="date" value="{{ $filters['from_date'] ?? '' }}"
                class="form-input w-full sm:w-44">
        </div>
        <div>
            <label for="to_date" class="mb-1 block text-xs font-medium text-slate-600">To date</label>
            <input id="to_date" name="to_date" type="date" value="{{ $filters['to_date'] ?? '' }}"
                class="form-input w-full sm:w-44">
        </div>
        <button type="submit"
            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#123f35] px-4 text-sm font-medium text-white transition hover:bg-[#0d332b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
            Filter
        </button>
        <a href="{{ route('role.reports.donations', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
            Clear
        </a>
    </form>

    <p class="text-xs leading-5 text-slate-500">
        Date ranges use donation date for donation records, verification date for received payments, submission date for pending attempts,
        and review date for rejected attempts.
    </p>

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            [
                'label' => 'Total Donations',
                'count' => $summary['total_donations'],
                'amount' => $summary['total_donation_amount'],
                'description' => 'Donation records and their recorded amounts.',
                'tone' => 'emerald',
            ],
            [
                'label' => 'Verified Donations',
                'count' => $summary['verified_donations'],
                'amount' => $summary['verified_donation_amount'],
                'description' => 'Unique donations with a received payment.',
                'tone' => 'sky',
            ],
            [
                'label' => 'Pending Payments',
                'count' => $summary['pending_payments'],
                'amount' => $summary['pending_payment_amount'],
                'description' => 'Individual pending payment attempts; not received income.',
                'tone' => 'amber',
            ],
            [
                'label' => 'Rejected Payments',
                'count' => $summary['rejected_payments'],
                'amount' => $summary['rejected_payment_amount'],
                'description' => 'Individual rejected payment attempts.',
                'tone' => 'rose',
            ],
        ] as $metric)
            <div @class([
                'rounded-xl border bg-white p-5 shadow-sm shadow-slate-900/[0.03]',
                'border-emerald-100' => $metric['tone'] === 'emerald',
                'border-sky-100' => $metric['tone'] === 'sky',
                'border-amber-100' => $metric['tone'] === 'amber',
                'border-rose-100' => $metric['tone'] === 'rose',
            ])>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</dt>
                <dd class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($metric['count']) }}
                </dd>
                <p class="mt-1 text-sm font-medium text-slate-700 tabular-nums">
                    {{ $currency->format($metric['amount'], 0) }}
                </p>
                <p class="mt-1 text-xs text-slate-500">{{ $metric['description'] }}</p>
            </div>
        @endforeach
    </dl>

    @unless ($hasDonationRecords)
        <div role="status" class="rounded-xl border border-slate-200 bg-white px-5 py-6 text-center shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">No donation records in this date range</h3>
            <p class="mt-1 text-sm text-slate-500">Try another date range or clear the filters to see all donation activity.</p>
        </div>
    @else
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="payment-method-heading">
            <div class="mb-5">
                <h3 id="payment-method-heading" class="text-base font-semibold text-slate-900">Verified Donations by Payment Method</h3>
                <p class="mt-1 text-sm text-slate-500">Each verified donation contributes once to its payment method.</p>
            </div>
            <div class="space-y-4">
                @foreach ($paymentMethods as $method)
                    <div class="grid gap-2 sm:grid-cols-[9rem_minmax(0,1fr)_auto] sm:items-center">
                        <div class="flex items-center justify-between gap-3 sm:block">
                            <span class="text-sm font-medium text-slate-700">{{ $method['label'] }}</span>
                            <span class="text-xs text-slate-500 sm:block">{{ number_format($method['donation_count']) }} donations</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="img"
                            aria-label="{{ $method['label'] }} verified amount chart">
                            <div class="h-full rounded-full bg-emerald-700 transition-all"
                                style="width: {{ $method['bar_percent'] }}%"></div>
                        </div>
                        <span class="text-sm font-semibold tabular-nums text-slate-800 sm:min-w-32 sm:text-right">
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
                                <th scope="row" class="whitespace-nowrap px-5 py-3 font-medium text-slate-800">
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
