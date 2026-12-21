@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Payment Verification')
@section('description', 'Review manual donation payment attempts.')
@section('content')
<x-crud.error-summary />

<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Fund Management</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950">Payment Verification</h1>
            <p class="mt-1 text-sm text-slate-600">Review manual payment attempts. Only verified attempts count as donation income.</p>
        </div>
        <a href="{{ route('role.donations.index', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <x-icon name="coins" class="h-4 w-4" /> Donations
        </a>
    </header>

    <section class="grid gap-3 sm:grid-cols-3" aria-label="Payment verification summary">
        @foreach ([
            ['key' => 'pending', 'label' => 'Pending Payments', 'icon' => 'clock-3', 'class' => 'text-amber-700 bg-amber-50'],
            ['key' => 'verified', 'label' => 'Verified Payments', 'icon' => 'check-circle', 'class' => 'text-emerald-700 bg-emerald-50'],
            ['key' => 'rejected', 'label' => 'Rejected Payments', 'icon' => 'x', 'class' => 'text-rose-700 bg-rose-50'],
        ] as $card)
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $card['label'] }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $card['class'] }}">
                        <x-icon :name="$card['icon']" class="h-4 w-4" />
                    </span>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-950">{{ number_format($summary[$card['key']]) }}</p>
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
                        'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold transition',
                        'border-emerald-600 bg-emerald-50 text-emerald-900' => $filters['status'] === $key,
                        'border-slate-200 text-slate-600 hover:bg-slate-50' => $filters['status'] !== $key,
                    ])>
                    {{ $label }} <span class="tabular-nums">({{ number_format($count) }})</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('role.donations.payments.verification', $roleParams) }}"
            class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[minmax(12rem,1fr)_12rem_auto_auto] sm:items-end">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
            <label>
                <span class="mb-1 block text-xs font-semibold text-slate-600">Search payments</span>
                <input type="search" name="search" value="{{ $filters['search'] }}"
                    placeholder="Reference, donor, project..."
                    class="h-10 w-full rounded-lg border-slate-200 text-sm focus:border-emerald-600 focus:ring-emerald-600/20">
            </label>
            <label>
                <span class="mb-1 block text-xs font-semibold text-slate-600">Payment method</span>
                <select name="method" class="h-10 w-full rounded-lg border-slate-200 text-sm focus:border-emerald-600 focus:ring-emerald-600/20">
                    <option value="">All methods</option>
                    @foreach (\App\Models\DonationPayment::METHODS as $key => $label)
                        <option value="{{ $key }}" @selected($filters['method'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-emerald-700 px-4 text-sm font-bold text-white hover:bg-emerald-800">Apply filters</button>
            <a href="{{ route('role.donations.payments.verification', $roleParams) }}"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-[900px] w-full text-left text-sm">
                <caption class="sr-only">Donation payment attempts awaiting or completed verification</caption>
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500">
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
                        <tr class="hover:bg-emerald-50/30">
                            <td class="px-4 py-3">
                                <span class="block font-mono text-xs font-bold text-slate-900">PAY-{{ $payment->id }}</span>
                                <span class="mt-1 block font-mono text-[11px] text-slate-500">{{ $payment->donation?->donation_code ?? 'Donation unavailable' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="block font-semibold text-slate-900">{{ $payment->donation?->user?->name ?? 'Donor unavailable' }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $payment->donation?->project?->name ?? 'Project unavailable' }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $payment->method_label }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-slate-900">{{ $currency->format($payment->amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $payment->created_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <x-donations.status-badge type="payment" :status="$payment->status?->key" :label="$payment->status_label" />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('role.donations.payments.review', $roleParams + ['payment' => $payment->id]) }}"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-emerald-200 px-3 text-xs font-bold text-emerald-800 hover:bg-emerald-50">
                                    {{ in_array($payment->status?->key, ['submitted', 'awaiting_collection'], true) ? 'Review' : 'View' }}
                                    <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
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
