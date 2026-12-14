@inject('currency', 'App\Services\CurrencyService')
@extends('layouts.app')

@section('title', 'Donations')
@section('description', 'Review payment submissions and record a decision.')
@section('content')
<x-crud.error-summary />



@if (session('status'))
<div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
    {{ session('status') }}
</div>
@endif

<section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]"
    aria-labelledby="donations-heading">
    <div
        class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 id="donations-heading" class="text-base font-semibold text-slate-900">Donation submissions</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ number_format($donations->total()) }} {{ \Illuminate\Support\Str::plural('donation record',
                $donations->total()) }}
            </p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <form method="GET"
                action="{{ route('role.donations.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="flex min-w-0 gap-2">
                <label class="sr-only" for="donation-search">Search donations</label>
                <input id="donation-search" type="search" name="search" value="{{ request('search') }}"
                    class="input-control min-w-0 sm:w-64" placeholder="Search donor or project">
                <button type="submit" class="btn-secondary shrink-0">Search</button>
            </form>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="whitespace-nowrap text-sm font-medium text-emerald-700 transition hover:text-emerald-800">
                Back to dashboard
            </a>
        </div>
    </div>

    @if ($donations->isNotEmpty())
    <div>
        <table class="w-full table-fixed text-left">
            <caption class="sr-only">Donation submissions and admin review statuses</caption>
            <thead class="hidden bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 lg:table-header-group">
                <tr>
                    <th scope="col" class="w-[19%] px-5 py-3 sm:px-6">Donor</th>
                    <th scope="col" class="w-[19%] px-4 py-3">Project</th>
                    <th scope="col" class="w-[14%] px-4 py-3 text-right">Amount</th>
                    <th scope="col" class="w-[21%] px-4 py-3">Payment</th>
                    <th scope="col" class="w-[15%] px-4 py-3">Status</th>
                    <th scope="col" class="w-[12%] px-5 py-3 text-right sm:px-6">Details</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 lg:table-row-group lg:space-y-0 lg:divide-y lg:divide-slate-100">
                @foreach ($donations as $donation)
                @php
                $donationStatus = $donation->status?->key;
                @endphp
                <tr class="block rounded-xl border border-slate-200 p-3 transition hover:bg-emerald-50/30 lg:table-row lg:rounded-none lg:border-0 lg:p-0">
                    <td class="block px-2 py-2 lg:table-cell lg:px-6 lg:py-4">
                        <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 lg:hidden">Donor</span>
                        <p class="font-medium text-slate-900">{{ $donation->user?->name ?: 'Donor unavailable' }}</p>
                        <p class="mt-0.5 truncate text-sm text-slate-500">{{ $donation->user?->email }}</p>
                    </td>
                    <td class="block px-2 py-2 lg:table-cell lg:px-4 lg:py-4">
                        <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 lg:hidden">Project</span>
                        <p class="truncate text-sm font-medium text-slate-700" title="{{ $donation->project?->name }}">
                            {{ $donation->project?->name ?? 'Project unavailable' }}
                        </p>
                        <p class="mt-0.5 truncate font-mono text-xs text-slate-500">{{ $donation->donation_code }}</p>
                    </td>
                    <td class="block px-2 py-2 text-sm font-semibold tabular-nums text-slate-900 lg:table-cell lg:whitespace-nowrap lg:px-4 lg:py-4 lg:text-right">
                        <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 lg:hidden">Amount</span>
                        {{ $currency->format($donation->amount) }}
                    </td>
                    <td class="block px-2 py-2 lg:table-cell lg:px-4 lg:py-4">
                        <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 lg:hidden">Payment</span>
                        <p class="text-sm font-medium text-slate-800">{{ $donation->latestPayment?->method_label ?? 'Not
                            recorded' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $donation->latestPayment?->status_label ?? 'Legacy
                            donation' }}</p>
                    </td>
                    <td class="block px-2 py-2 lg:table-cell lg:whitespace-nowrap lg:px-4 lg:py-4">
                        <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 lg:hidden">Status</span>
                        <span @class([ 'inline-flex rounded-full px-3 py-1 text-xs font-semibold'
                            , 'bg-emerald-100 text-emerald-900'=> $donationStatus === 'received',
                            'bg-amber-100 text-amber-900' => $donationStatus === 'pending',
                            'bg-rose-100 text-rose-900' => $donationStatus === 'rejected',
                            'bg-slate-100 text-slate-700' => ! in_array($donationStatus, ['received', 'pending',
                            'rejected'], true),
                            ])>{{ $donation->status?->label ?? $donation->status?->value ?? '—' }}</span>
                    </td>
                    <td class="block px-2 py-2 text-right lg:table-cell lg:px-6 lg:py-4">
                        <span class="mr-3 text-[10px] font-semibold uppercase tracking-wide text-slate-500 lg:hidden">Details</span>
                        <a href="{{ route('role.donations.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $donation->id]) }}"
                            class="inline-flex min-h-9 items-center justify-center rounded-md border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            @can('manage donations')
                            {{ $donationStatus === 'pending' ? 'Review' : 'View' }}
                            @else
                            View
                            @endcan
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($donations->hasPages())
    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
        {{ $donations->links('vendor.pagination.default') }}
    </div>
    @endif
    @else
    <div class="px-6 py-14 text-center">
        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
            <x-icon name="heart-handshake" class="h-5 w-5" />
        </span>
        <h3 class="mt-3 font-semibold text-slate-900">No donations found</h3>
        <p class="mt-1 text-sm text-slate-500">Donor payment submissions will appear here.</p>
    </div>
    @endif
</section>
@endsection