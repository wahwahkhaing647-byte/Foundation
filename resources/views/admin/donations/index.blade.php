@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Donations')
@section('description', 'Browse donation records and their overall payment status.')
@section('content')
<x-crud.error-summary />

@if (session('status'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
        {{ session('status') }}
    </div>
@endif

@php
    $roleParams = ['roleSlug' => request()->route('roleSlug')];
    $activeFilters = array_filter([
        'search' => $filters['search'],
        'method' => $filters['method'],
        'status' => $filters['status'],
        'legacy_missing_payment' => $filters['legacy_missing_payment'],
    ], fn ($value) => filled($value));
    $filterUrl = fn (array $overrides = []) => route(
        'role.donations.index',
        $roleParams + array_filter(array_merge($activeFilters, $overrides), fn ($value) => filled($value))
    );
    $statusFilters = [
        ['key' => null, 'label' => 'All donations', 'count' => $summary['total_donations']],
        ['key' => 'received', 'label' => 'Received', 'count' => $summary['received_donations']],
        ['key' => 'pending', 'label' => 'Pending', 'count' => $summary['pending_donations']],
    ];
@endphp

@if ($summary['legacy_received_without_payment'] > 0)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
        <p>{{ number_format($summary['legacy_received_without_payment']) }} received donation records have no received payment record and are excluded from verified income.</p>
        <a href="{{ $filterUrl(['status' => null, 'legacy_missing_payment' => '1']) }}"
            class="font-semibold underline underline-offset-2">Review affected records</a>
    </div>
@endif

<div class="space-y-4">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500">
        <span>Donations</span>
        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
        <span class="font-semibold text-slate-700">Donation Records</span>
    </nav>

    <section class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Donations</h2>
            <p class="mt-1 text-sm text-slate-500">View donation records, overall status, and payment-attempt summaries.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.donations.export', $roleParams + $activeFilters) }}"
                class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                <x-icon name="download" class="h-4 w-4" />
                Export Data
            </a>
            <a href="{{ route('role.dashboard', $roleParams) }}"
                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                Back to dashboard
            </a>
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Donation summary">
        <article class="surface-card rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Donations</p>
                <x-icon name="wallet" class="h-5 w-5 text-slate-500" />
            </div>
            <p class="mt-1.5 text-xl font-bold tracking-tight text-slate-900">{{ number_format($summary['total_donations']) }} records</p>
            <p class="mt-1 text-xs text-slate-500">Donation records across all statuses</p>
        </article>
        <article class="surface-card rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Funds Received</p>
                <x-icon name="coins" class="h-5 w-5 text-slate-500" />
            </div>
            <p class="mt-1.5 truncate text-xl font-bold tracking-tight text-slate-900">{{ $currency->format($summary['funds_received']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Verified across all projects</p>
        </article>
        <article class="surface-card rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Average Donation</p>
                <x-icon name="coins" class="h-5 w-5 text-slate-500" />
            </div>
            <p class="mt-1.5 truncate text-xl font-bold tracking-tight text-slate-900">{{ $currency->format($summary['average_donation']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Average contribution per record</p>
        </article>
        <article class="surface-card rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pending Verification</p>
                <x-icon name="clock-3" class="h-5 w-5 text-slate-500" />
            </div>
            <p class="mt-1.5 text-xl font-bold tracking-tight text-slate-900">{{ number_format($summary['pending_donations']) }} pending</p>
            <p class="mt-1 text-xs text-slate-500">
                {{ $summary['pending_donations'] === 0 ? 'All caught up' : 'Awaiting admin review' }}
            </p>
        </article>
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-label="Donation submissions">
        <form method="GET" action="{{ route('role.donations.index', $roleParams) }}" class="p-3 sm:p-4">
            <div class="grid gap-3 lg:grid-cols-[minmax(16rem,1.3fr)_minmax(12rem,0.8fr)_minmax(12rem,0.8fr)]">
                <label class="min-w-0">
                    <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Search</span>
                    <span class="relative block">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input type="search" name="search" value="{{ $filters['search'] }}"
                            class="input-control h-10 rounded-lg border-slate-200 pl-9 focus:border-emerald-600 focus:ring-emerald-600/20"
                            placeholder="Search donor name, email, transaction ID, or project..." aria-label="Search donations">
                    </span>
                </label>
                <label class="min-w-0">
                    <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Payment Method</span>
                    <select name="method" class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20">
                        <option value="">All methods</option>
                        @foreach ($paymentMethods as $key => $label)
                            <option value="{{ $key }}" @selected($filters['method'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="min-w-0">
                    <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Status</span>
                    <select name="status" class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20">
                        <option value="">All statuses</option>
                        @foreach (['received' => 'Received', 'pending' => 'Pending'] as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="min-w-0 lg:col-span-3">
                    <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Payment record</span>
                    <select name="legacy_missing_payment" class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20">
                        <option value="">All payment records</option>
                        <option value="1" @selected($filters['legacy_missing_payment'] === '1')>Received donations without a received payment record</option>
                    </select>
                </label>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                <nav class="flex flex-wrap items-center gap-2" aria-label="Donation status filters">
                    @foreach ($statusFilters as $statusFilter)
                        <a href="{{ $filterUrl(['status' => $statusFilter['key']]) }}"
                            @class([
                                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold transition',
                                'border-emerald-500 bg-emerald-50 text-emerald-900' => ($filters['status'] === ($statusFilter['key'] ?? '')),
                                'border-slate-200 bg-white text-slate-700 hover:border-emerald-200 hover:bg-emerald-50/50' => $filters['status'] !== ($statusFilter['key'] ?? ''),
                            ])>
                            {{ $statusFilter['label'] }}
                            <span>({{ number_format($statusFilter['count']) }})</span>
                        </a>
                    @endforeach
                </nav>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">
                        {{ number_format($donations->total()) }} donation {{ \Illuminate\Support\Str::plural('record', $donations->total()) }} total
                    </span>
                    <button type="submit"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-emerald-700 px-3.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        Apply filters
                    </button>
                    @if ($activeFilters !== [])
                        <a href="{{ route('role.donations.index', $roleParams) }}"
                            class="text-sm font-medium text-slate-600 transition hover:text-emerald-800">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="overflow-x-auto border-t border-slate-200">
            <table class="min-w-[1000px] w-full text-left text-sm">
                <caption class="sr-only">Donation records with donor, project, payment summary and overall status</caption>
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3.5">Donation Reference</th>
                        <th scope="col" class="px-4 py-3.5">Donor</th>
                        <th scope="col" class="px-4 py-3.5">Project</th>
                        <th scope="col" class="px-4 py-3.5 text-right">Amount</th>
                        <th scope="col" class="px-4 py-3.5">Latest Attempt</th>
                        <th scope="col" class="px-4 py-3.5">Donation Status</th>
                        <th scope="col" class="px-4 py-3.5">Date</th>
                        <th scope="col" class="px-4 py-3.5 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($donations as $donation)
                        @php
                            $donationStatus = $donation->status?->key;
                            $isReceived = $donationStatus === 'received';
                            $statusLabel = $isReceived
                                ? ($donation->status?->label ?? $donation->status?->value ?? 'Received')
                                : 'Pending';
                        @endphp
                        <tr class="transition hover:bg-emerald-50/30">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-800">{{ $donation->donation_code }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-800">
                                        {{ strtoupper(substr($donation->user?->name ?: 'D', 0, 2)) }}
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block max-w-48 truncate font-semibold text-slate-900">{{ $donation->user?->name ?: 'Donor unavailable' }}</span>
                                        <span class="block max-w-48 truncate text-xs text-slate-500">{{ $donation->user?->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="block max-w-56 truncate font-semibold text-slate-900" title="{{ $donation->project?->name }}">
                                    {{ $donation->project?->name ?? 'Project unavailable' }}
                                </span>
                                <span class="mt-0.5 block truncate font-mono text-[11px] text-slate-500">
                                    {{ $donation->project?->project_code ?? $donation->donation_code }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-slate-900">
                                {{ $currency->format($donation->amount) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="font-medium text-slate-800">{{ $donation->latestPayment?->method_label ?? 'Not recorded' }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500">
                                    {{ $donation->payments_count }} {{ \Illuminate\Support\Str::plural('attempt', $donation->payments_count) }}
                                    @if ($donation->latestPayment)
                                        · latest {{ $donation->latestPayment->status_label }}
                                    @endif
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold',
                                    'bg-emerald-100 text-emerald-900' => $isReceived,
                                    'bg-amber-100 text-amber-900' => ! $isReceived,
                                ])>
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $donation->donated_at?->format('M d, Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('role.donations.show', $roleParams + ['id' => $donation->id]) }}"
                                    class="inline-flex h-8 items-center justify-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                    View Details
                                    <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                                    <x-icon name="coins" class="h-5 w-5" />
                                </span>
                                <h3 class="mt-3 font-semibold text-slate-900">No donations found</h3>
                                <p class="mt-1 text-sm text-slate-500">Try changing your search or filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($donations->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $donations->links('vendor.pagination.default') }}
            </div>
        @endif
    </section>
</div>
@endsection
