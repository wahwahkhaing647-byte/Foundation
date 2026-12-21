@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Disbursements')
@section('description', 'Process approved assistance payments and review completed payouts.')
@section('content')
<x-crud.error-summary />

@php
    $roleParams = request()->routeIs('role.*')
        ? ['roleSlug' => request()->route('roleSlug')]
        : [];
    $routeName = (request()->routeIs('role.*') ? 'role.' : '')
        .'financial-assistance-applications.disbursements.index';
    $tabs = [
        'awaiting' => ['Awaiting Payment', $disbursementSummary['awaiting_count']],
        'paid' => ['Paid', $disbursementSummary['paid_count']],
        'all' => ['All Approved', $disbursementSummary['awaiting_count'] + $disbursementSummary['paid_count']],
    ];
@endphp

<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Fund Management</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950">Assistance Disbursements</h1>
            <p class="mt-1 text-sm text-slate-600">Process payments for approved assistance and review recorded payouts.</p>
        </div>
        <a href="{{ route((request()->routeIs('role.*') ? 'role.' : '').'financial-assistance-applications.review', $roleParams) }}"
            class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <x-icon name="file-text" class="h-4 w-4" /> Application Review
        </a>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('success') }}
        </div>
    @endif

    <section class="grid gap-3 sm:grid-cols-2" aria-label="Disbursement summary">
        <article class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-bold uppercase tracking-wide text-amber-800">Awaiting Payment</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><x-icon name="clock-3" class="h-4 w-4" /></span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-slate-950">{{ number_format($disbursementSummary['awaiting_count']) }} applications</p>
            <p class="mt-1 text-sm font-semibold text-amber-900">{{ $currency->format($disbursementSummary['awaiting_amount']) }} reserved</p>
        </article>
        <article class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Paid Assistance</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><x-icon name="check-circle" class="h-4 w-4" /></span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-slate-950">{{ number_format($disbursementSummary['paid_count']) }} applications</p>
            <p class="mt-1 text-sm font-semibold text-emerald-900">{{ $currency->format($disbursementSummary['paid_amount']) }} disbursed</p>
        </article>
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <nav class="flex flex-wrap gap-2 border-b border-slate-200 px-4 py-3" aria-label="Payout status filters">
            @foreach ($tabs as $key => [$label, $count])
                <a href="{{ route($routeName, $roleParams + array_filter([
                    'status' => $key === 'awaiting' ? null : $key,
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

        <form method="GET" action="{{ route($routeName, $roleParams) }}"
            class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
            <label class="min-w-[16rem] flex-1">
                <span class="mb-1 block text-xs font-semibold text-slate-600">Search payouts</span>
                <span class="relative block">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Application, beneficiary, project, or phone..."
                        class="h-10 w-full rounded-lg border-slate-200 pl-9 text-sm focus:border-emerald-600 focus:ring-emerald-600/20">
                </span>
            </label>
            <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-emerald-800 px-4 text-sm font-bold text-white hover:bg-emerald-900">Search</button>
            <a href="{{ route($routeName, $roleParams) }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-[950px] w-full text-left text-sm">
                <caption class="sr-only">Approved assistance awaiting payout or already paid</caption>
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Application</th>
                        <th class="px-4 py-3">Beneficiary</th>
                        <th class="px-4 py-3">Project</th>
                        <th class="px-4 py-3 text-right">Approved Amount</th>
                        <th class="px-4 py-3">Payout Method</th>
                        <th class="px-4 py-3">Payout Status</th>
                        <th class="px-4 py-3">Payout Date</th>
                        <th class="px-4 py-3 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $application)
                        <tr class="hover:bg-emerald-50/30">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-800">
                                FA-{{ $application->created_at?->format('Y') ?? now()->format('Y') }}-{{ str_pad((string) $application->getKey(), 4, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="block font-semibold text-slate-900">{{ $application->user?->name ?? 'Beneficiary unavailable' }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $application->contact_phone }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="block max-w-56 truncate font-semibold text-slate-900">{{ $application->project?->name ?? 'Project unavailable' }}</span>
                                <span class="mt-1 block font-mono text-[11px] text-slate-500">{{ $application->project?->project_code }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-slate-900">
                                @if ($application->approved_amount !== null)
                                    {{ $currency->format($application->approved_amount) }}
                                @else
                                    <span class="font-semibold text-rose-700">Amount not recorded</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                @if ($application->disbursement?->payment_method === 'transfer')
                                    {{ $application->disbursement->payment_provider ?: 'Transfer' }}
                                @elseif ($application->disbursement?->payment_method === 'collection')
                                    In-person collection
                                @else
                                    <span class="text-amber-800">Method not selected</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($application->approved_amount === null)
                                    <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-800">Payout blocked</span>
                                @elseif ($application->disbursement?->disbursed_at)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-800">Paid</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800">Awaiting Payment</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $application->disbursement?->disbursed_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route((request()->routeIs('role.*') ? 'role.' : '').'financial-assistance-applications.disbursements.show', $roleParams + ['id' => $application->getKey()]) }}"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-emerald-200 px-3 text-xs font-bold text-emerald-800 hover:bg-emerald-50">
                                    {{ $application->disbursement?->disbursed_at ? 'View payout' : ($application->approved_amount === null ? 'Review record' : 'Process payout') }}
                                    <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-700"><x-icon name="wallet" class="h-5 w-5" /></span>
                                <h2 class="mt-3 font-bold text-slate-900">No approved payouts found</h2>
                                <p class="mt-1 text-sm text-slate-500">There are no approved assistance applications matching this status and search.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages())
            <div class="border-t border-slate-100 px-4 py-4">{{ $applications->links('vendor.pagination.default') }}</div>
        @endif
    </section>
</div>
@endsection
