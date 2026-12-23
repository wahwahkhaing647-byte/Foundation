@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Categories')
@section('description', 'Manage project categories, descriptions, visibility, and tracking metrics.')

@section('content')
<x-crud.error-summary />

@php
    $categoryQuery = array_filter([
        'roleSlug' => request()->route('roleSlug'),
        'search' => $filters['search'] ?? null,
    ], fn ($value) => filled($value));
    $categoryStatusUrl = function ($statusId) use ($categoryQuery) {
        $query = $categoryQuery;

        if ($statusId !== null) {
            $query['status_id'] = $statusId;
        }

        return route('role.categories.index', $query);
    };
    $exportQuery = $categoryQuery;

    if (filled($filters['status_id'] ?? null)) {
        $exportQuery['status_id'] = $filters['status_id'];
    }

    $hasProjectAccess = $categoryStats['projects'] !== null;
    $hasFundAccess = $categoryStats['disbursed_funds'] !== null;
@endphp

<section aria-label="Category filters and results" class="space-y-4">
    <form method="GET" action="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        data-live-search data-results="#categories-results"
        class="surface-card rounded-2xl border border-slate-200/80 p-3 shadow-sm sm:p-4">
        <div class="grid gap-3 lg:grid-cols-[minmax(16rem,1fr)_minmax(13rem,0.9fr)_auto_auto] lg:items-end">
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Find a
                    category</span>
                <span class="relative block">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                        class="input-control h-10 rounded-lg border-slate-200 pl-9 focus:border-emerald-600 focus:ring-emerald-600/20"
                        placeholder="Search by name, ID, or description..." aria-label="Search categories" data-live-input>
                </span>
            </label>

            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Visibility</span>
                <select name="status_id"
                    class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20"
                    aria-label="Filter by status" data-live-filter>
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $status->id)>
                            {{ $status->label ?? $status->value }}
                        </option>
                    @endforeach
                </select>
            </label>

            <div class="flex flex-wrap gap-2 lg:justify-end">
                <button type="submit"
                    class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-900 px-3.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    <x-icon name="filter" class="h-4 w-4" />
                    Filter
                </button>
                <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"
                    aria-label="Clear category filters" title="Clear filters">
                    <x-icon name="x" class="h-4 w-4" />
                    Clear
                </a>
            </div>
            <div class="flex flex-wrap gap-2 lg:justify-end">
                @can('create', \App\Models\Category::class)
                    <a href="{{ route('role.categories.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                        <x-icon name="plus" class="h-4 w-4" />
                        New category
                    </a>
                @endcan
                {{-- @can('viewAny', \App\Models\Category::class)
                    @if (\Illuminate\Support\Facades\Route::has('role.categories.export'))
                        <a href="{{ route('role.categories.export', $exportQuery) }}"
                            class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50/50">
                            <x-icon name="download" class="h-4 w-4" />
                            Export Data
                        </a>
                    @endif
                @endcan --}}
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <nav class="flex flex-wrap items-center gap-2" aria-label="Category status filters">
                <a href="{{ $categoryStatusUrl(null) }}"
                    @class([
                        'rounded-full border px-3 py-1 text-[11px] font-semibold transition',
                        'border-emerald-600 bg-emerald-50 text-emerald-900' => ! filled($filters['status_id'] ?? null),
                        'border-slate-200 bg-white text-slate-600 hover:border-emerald-200 hover:text-emerald-800' => filled($filters['status_id'] ?? null),
                    ])>
                    All Categories
                </a>
                @if ($categoryStatusIds['active'] !== null)
                    <a href="{{ $categoryStatusUrl($categoryStatusIds['active']) }}"
                        @class([
                            'rounded-full border px-3 py-1 text-[11px] font-medium transition',
                            'border-emerald-600 bg-emerald-50 text-emerald-900' => (string) ($filters['status_id'] ?? '') === (string) $categoryStatusIds['active'],
                            'border-slate-200 bg-white text-slate-600 hover:border-emerald-200 hover:text-emerald-800' => (string) ($filters['status_id'] ?? '') !== (string) $categoryStatusIds['active'],
                        ])>
                        Active ({{ number_format($categoryStats['active']) }})
                    </a>
                @endif
                @if ($categoryStatusIds['inactive'] !== null)
                    <a href="{{ $categoryStatusUrl($categoryStatusIds['inactive']) }}"
                        @class([
                            'rounded-full border px-3 py-1 text-[11px] font-medium transition',
                            'border-emerald-600 bg-emerald-50 text-emerald-900' => (string) ($filters['status_id'] ?? '') === (string) $categoryStatusIds['inactive'],
                            'border-slate-200 bg-white text-slate-600 hover:border-emerald-200 hover:text-emerald-800' => (string) ($filters['status_id'] ?? '') !== (string) $categoryStatusIds['inactive'],
                        ])>
                        Archived ({{ number_format($categoryStats['archived']) }})
                    </a>
                @endif
            </nav>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-100">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                {{ number_format($categories->total()) }} {{ \Illuminate\Support\Str::plural('category', $categories->total()) }} total
            </span>
        </div>
    </form>

    <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-3" aria-label="Category summary">
        <article class="surface-card rounded-xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/60 p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-800">Total Categories</p>
                    <p class="mt-1.5 text-xl font-bold tracking-tight text-emerald-950">
                        {{ number_format($categoryStats['active']) }} Active
                    </p>
                    <p class="mt-1 text-xs text-slate-600">
                        {{ number_format($categoryStats['total'] > 0 ? round($categoryStats['active'] / $categoryStats['total'] * 100) : 0) }}% visible across system
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-inset ring-emerald-200">
                    <x-icon name="layers" class="h-5 w-5" />
                </span>
            </div>
        </article>
        @if ($hasProjectAccess)
            <article class="surface-card rounded-xl border border-sky-100 bg-gradient-to-br from-white to-sky-50/60 p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-sky-800">Associated Projects</p>
                        <p class="mt-1.5 text-xl font-bold tracking-tight text-sky-950">
                            {{ number_format($categoryStats['projects']) }} {{ \Illuminate\Support\Str::plural('Project', $categoryStats['projects']) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-600">
                            Distributed across {{ number_format($categoryStats['covered_categories']) }} {{ \Illuminate\Support\Str::plural('category', $categoryStats['covered_categories']) }}
                        </p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-inset ring-sky-200">
                        <x-icon name="layout-dashboard" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endif
        @if ($hasFundAccess)
            <article class="surface-card rounded-xl border border-teal-100 bg-gradient-to-br from-white to-teal-50/60 p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-teal-800">Total Allocated Funds</p>
                        <p class="mt-1.5 text-xl font-bold tracking-tight text-teal-950">{{ $currency->format($categoryStats['disbursed_funds']) }}</p>
                        <p class="mt-1 text-xs text-slate-600">Disbursed through category projects</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-100 text-teal-700 ring-1 ring-inset ring-teal-200">
                        <x-icon name="wallet" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endif
    </section>

    <p class="min-h-4 text-xs text-slate-500" role="status" aria-live="polite" data-live-status></p>
    <div id="categories-results" data-live-results aria-busy="false">
        @include('admin.categories.partials.results')
    </div>
</section>
@endsection
