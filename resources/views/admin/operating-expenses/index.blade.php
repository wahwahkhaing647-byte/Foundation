@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Operating Expenses')
@section('description', 'Create, review, and record foundation operating expenses.')
@section('content')
@php
    $roleParams = ['roleSlug' => request()->route('roleSlug')];
    $tabs = [
        'all' => ['All', array_sum(array_intersect_key($summary, array_flip(['pending_count', 'approved_count', 'paid_count', 'rejected_count'])))],
        'pending' => ['Pending', $summary['pending_count']],
        'approved' => ['Approved', $summary['approved_count']],
        'paid' => ['Paid', $summary['paid_count']],
        'rejected' => ['Rejected', $summary['rejected_count'] ?? 0],
    ];
@endphp

<section class="mx-auto max-w-screen-2xl space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-sm sm:h-14 sm:w-14">
                <x-icon name="wallet" class="h-6 w-6 sm:h-7 sm:w-7" />
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-700">General Support Fund</p>
                <h1 class="mt-0.5 text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">Operating Expenses</h1>
                <p class="mt-1 text-xs text-slate-600 sm:text-sm">Create, review, and record foundation operating expenses.</p>
            </div>
        </div>
        @can('create operating expenses')
            <a href="{{ route('role.operating-expenses.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                <x-icon name="plus" class="h-4 w-4" /> New expense
            </a>
        @endcan
    </header>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <nav class="flex flex-wrap gap-2 border-b border-slate-200 px-4 py-3" aria-label="Expense status filters">
            @foreach ($tabs as $key => [$label, $count])
                <a href="{{ route('role.operating-expenses.index', $roleParams + array_filter([
                    'status' => $key === 'all' ? null : $key,
                    'category_id' => $filters['category_id'],
                    'search' => $filters['search'],
                ], fn ($value) => filled($value))) }}"
                    @class([
                        'inline-flex min-h-9 items-center gap-2 rounded-lg border px-4 text-xs font-semibold transition',
                        'border-emerald-700 bg-emerald-700 text-white shadow-sm' => ($filters['status'] ?: 'all') === $key,
                        'border-slate-200 bg-white text-slate-700 hover:border-emerald-200 hover:bg-emerald-50/50' => ($filters['status'] ?: 'all') !== $key,
                    ])
                    @if (($filters['status'] ?: 'all') === $key) aria-current="page" @endif>
                    {{ $label }} <span class="tabular-nums">({{ number_format($count) }})</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('role.operating-expenses.index', $roleParams) }}"
            class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-center">
            <input type="hidden" name="status" value="{{ $filters['status'] }}" class="hidden">
            <div class="grid min-w-0 flex-1 grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="block min-w-0">
                    <span class="sr-only">Search expenses</span>
                    <input id="expense-search" type="search" name="search" value="{{ $filters['search'] }}"
                        placeholder="Search expense code, title or payee..."
                        class="h-10 w-full rounded-lg border-slate-200 px-3 text-sm placeholder:text-slate-400 focus:border-emerald-600 focus:ring-emerald-600/20">
                </label>
                <label class="block min-w-0">
                    <span class="sr-only">Expense category</span>
                    <select id="expense-category" name="category_id" class="h-10 w-full rounded-lg border-slate-200 px-3 text-sm focus:border-emerald-600 focus:ring-emerald-600/20">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === (int) $category->id)>
                            {{ $category->label ?: $category->value }}
                        </option>
                    @endforeach
                </select>
                </label>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center lg:shrink-0">
                <button type="submit" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 sm:w-40">
                    <x-icon name="filter" class="h-4 w-4" />
                    Apply Filters
                </button>
                @if ($filters['search'] || $filters['category_id'] || $filters['status'])
                    <a href="{{ route('role.operating-expenses.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg px-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 sm:w-auto">
                        <x-icon name="x" class="h-4 w-4" />
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-emerald-50/80 text-[11px] font-semibold tracking-wide text-slate-700">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Expense</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Category</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Payee</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Amount</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Date</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Review</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($expenses as $expense)
                        <tr class="transition-colors hover:bg-emerald-50/40">
                            <td class="px-4 py-3">
                                <span class="block font-mono text-xs font-bold text-slate-700">{{ $expense->expense_code }}</span>
                                <span class="mt-1 block font-semibold text-slate-900">{{ $expense->title }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $expense->category?->label ?: $expense->category?->value }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $expense->payee_name }}</td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-slate-900">{{ $currency->format($expense->amount, 0) }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $expense->expense_date?->format('M j, Y') }}</td>
                            <td class="px-4 py-3">
                                @php($status = $expense->status?->key)
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-bold',
                                    'bg-slate-100 text-slate-700' => $status === 'draft',
                                    'bg-amber-100 text-amber-800' => $status === 'pending',
                                    'bg-sky-100 text-sky-800' => $status === 'approved',
                                    'bg-rose-100 text-rose-800' => $status === 'rejected',
                                    'bg-emerald-100 text-emerald-800' => $status === 'paid',
                                    'bg-slate-200 text-slate-600' => $status === 'cancelled',
                                ])>{{ \Illuminate\Support\Str::headline($status ?: 'unknown') }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('role.operating-expenses.show', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}"
                                    class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50"
                                    aria-label="View {{ $expense->title }}" title="View expense">
                                    View <x-icon name="eye" class="h-3.5 w-3.5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-14 text-center text-sm text-slate-500">No operating expenses match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expenses->hasPages())
            <div class="border-t border-slate-100 px-4 py-4">{{ $expenses->links('vendor.pagination.default') }}</div>
        @endif
    </section>
</section>
@endsection
