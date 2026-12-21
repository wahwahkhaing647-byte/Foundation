@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Payment Verification')
@section('description', 'Review manual donation payment attempts.')
@section('content')
<x-crud.error-summary />

<div class="space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-sm sm:h-14 sm:w-14">
                <x-icon name="wallet" class="h-6 w-6 sm:h-7 sm:w-7" />
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-700">Fund Management</p>
                <h1 class="mt-0.5 text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">Payment Verification</h1>
                <p class="mt-1 text-xs text-slate-600 sm:text-sm">Review manual donation payment attempts. Only verified attempts count as donation income.</p>
            </div>
        </div>
        <a href="{{ route('role.donations.index', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
            <x-icon name="eye" class="h-4 w-4" /> View Donations
        </a>
    </header>

    <section class="grid gap-3 sm:grid-cols-3" aria-label="Payment verification summary">
        @foreach ([
            ['key' => 'pending', 'label' => 'Pending Payments', 'icon' => 'clock-3'],
            ['key' => 'verified', 'label' => 'Verified Payments', 'icon' => 'check-circle'],
            ['key' => 'rejected', 'label' => 'Rejected Payments', 'icon' => 'x'],
        ] as $card)
            <article @class([
                'rounded-xl border p-4 shadow-sm shadow-slate-900/[0.03]',
                'border-amber-200/80 bg-amber-50/70' => $card['key'] === 'pending',
                'border-emerald-200/80 bg-emerald-50/70' => $card['key'] === 'verified',
                'border-rose-200/80 bg-rose-50/70' => $card['key'] === 'rejected',
            ])>
                <div class="flex items-center gap-3">
                    <span @class([
                        'flex h-11 w-11 shrink-0 items-center justify-center rounded-full',
                        'bg-amber-100 text-amber-700' => $card['key'] === 'pending',
                        'bg-emerald-100 text-emerald-700' => $card['key'] === 'verified',
                        'bg-rose-100 text-rose-700' => $card['key'] === 'rejected',
                    ])>
                        <x-icon :name="$card['icon']" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-700">{{ $card['label'] }}</p>
                        <p class="mt-0.5 text-2xl font-bold leading-none tracking-tight text-slate-950 tabular-nums">{{ number_format($summary[$card['key']]) }}</p>
                    </div>
                    <span @class([
                        'ml-auto flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                        'bg-amber-100 text-amber-700' => $card['key'] === 'pending',
                        'bg-emerald-100 text-emerald-700' => $card['key'] === 'verified',
                        'bg-rose-100 text-rose-700' => $card['key'] === 'rejected',
                    ])>
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    @php
        $roleParams = ['roleSlug' => request()->route('roleSlug')];
        $tabs = [
            'pending' => ['Pending', $summary['pending']],
            'verified' => ['Verified', $summary['verified']],
            'rejected' => ['Rejected', $summary['rejected']],
            'all' => ['All', array_sum($summary)],
        ];
    @endphp

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <nav class="flex flex-wrap gap-2 border-b border-slate-200 px-4 py-3" aria-label="Payment status filters">
            @foreach ($tabs as $key => [$label, $count])
                <a href="{{ route('role.donations.payments.verification', $roleParams + array_filter([
                    'status' => $key === 'pending' ? null : $key,
                    'method' => $filters['method'],
                    'search' => $filters['search'],
                ], fn ($value) => filled($value))) }}"
                    @class([
                        'inline-flex min-h-9 items-center gap-2 rounded-lg border px-4 text-xs font-semibold transition',
                        'border-emerald-700 bg-emerald-700 text-white shadow-sm' => $filters['status'] === $key,
                        'border-slate-200 bg-white text-slate-700 hover:border-emerald-200 hover:bg-emerald-50/50' => $filters['status'] !== $key,
                    ])
                    @if ($filters['status'] === $key) aria-current="page" @endif>
                    {{ $label }} <span class="tabular-nums">({{ number_format($count) }})</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('role.donations.payments.verification', $roleParams) }}"
            class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-center">
            <input type="hidden" name="status" value="{{ $filters['status'] }}" class="hidden">
            <div class="grid min-w-0 flex-1 grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="block min-w-0">
                    <span class="sr-only">Search payments</span>
                    <input type="search" name="search" value="{{ $filters['search'] }}"
                        placeholder="Search by reference, donor or project..."
                        class="h-10 w-full rounded-lg border-slate-200 px-3 text-sm focus:border-emerald-600 focus:ring-emerald-600/20">
                </label>
                <label class="block min-w-0">
                    <span class="sr-only">Payment method</span>
                    <select name="method" class="h-10 w-full rounded-lg border-slate-200 px-3 text-sm focus:border-emerald-600 focus:ring-emerald-600/20">
                        <option value="">All Payment Methods</option>
                        @foreach (\App\Models\DonationPayment::METHODS as $key => $label)
                            <option value="{{ $key }}" @selected($filters['method'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center lg:shrink-0">
                <button type="submit" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 sm:w-40">
                    <x-icon name="filter" class="h-4 w-4" />
                    Apply Filters
                </button>
                <a href="{{ route('role.donations.payments.verification', $roleParams) }}"
                    class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg px-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 sm:w-auto">
                    <x-icon name="x" class="h-4 w-4" />
                    Reset
                </a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-[900px] w-full text-left text-sm">
                <caption class="sr-only">Donation payment attempts awaiting or completed verification</caption>
                <thead class="bg-emerald-50/80 text-[11px] font-semibold tracking-wide text-slate-700">
                    <tr>
                        <th class="px-4 py-3">Payment / Donation</th>
                        <th class="px-4 py-3">Donor / Project</th>
                        <th class="px-4 py-3">Method</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-4 py-3">Submitted</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Review</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payments as $payment)
                        @php($isReviewable = in_array($payment->status?->key, ['submitted', 'awaiting_collection'], true))
                        <tr class="hover:bg-emerald-50/30">
                            <td class="px-4 py-3">
                                <span class="block font-mono text-xs font-bold text-slate-900">PAY-{{ $payment->id }}</span>
                                <span class="mt-1 block font-mono text-[11px] text-slate-500">{{ $payment->donation?->donation_code ?? 'Donation unavailable' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="block font-semibold text-slate-900">{{ $payment->donation?->user?->name ?? 'Donor unavailable' }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $payment->donation?->project?->name ?? 'Project unavailable' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-sky-50 px-2.5 py-1.5 text-[11px] font-semibold text-sky-800">
                                    <x-icon name="wallet" class="h-3.5 w-3.5" />
                                    {{ $payment->method_label }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-slate-900">{{ $currency->format($payment->amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="block text-xs font-medium text-slate-700">{{ $payment->created_at?->format('M j, Y') ?? '—' }}</span>
                                @if ($payment->created_at)
                                    <span class="mt-0.5 block text-[10px] text-slate-500">{{ $payment->created_at->format('g:i A') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-donations.status-badge type="payment" :status="$payment->status?->key" :label="$payment->status_label" />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('role.donations.payments.review', $roleParams + ['payment' => $payment->id]) }}"
                                    class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50">
                                    {{ $isReviewable ? 'Review' : 'View' }}
                                    <x-icon :name="$isReviewable ? 'arrow-up-right' : 'eye'" class="h-3.5 w-3.5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-700"><x-icon name="shield" class="h-5 w-5" /></span>
                                <h2 class="mt-3 font-bold text-slate-900">No payment attempts found</h2>
                                <p class="mt-1 text-sm text-slate-500">Try another status or adjust your search filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="border-t border-slate-100 px-4 py-4">{{ $payments->links('vendor.pagination.default') }}</div>
        @endif
    </section>
</div>
@endsection
