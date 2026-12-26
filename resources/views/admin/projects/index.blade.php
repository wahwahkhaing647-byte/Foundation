@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Projects')
@section('description', 'Manage project funding, availability, timelines, and impact metrics across the platform.')

@section('content')
<x-crud.error-summary />

@php
    $projectQuery = array_filter([
        'roleSlug' => request()->route('roleSlug'),
        'category_id' => $filters['category_id'] ?? null,
        'status_id' => $filters['status_id'] ?? null,
    ], fn ($value) => filled($value));
    $pendingProjectUrl = function () use ($projectQuery, $projectStatusIds) {
        $query = $projectQuery;

        if ($projectStatusIds['pending'] !== null) {
            $query['status_id'] = $projectStatusIds['pending'];
        }

        return route('role.projects.index', $query);
    };
    $projectUtilization = (float) ($projectStats['income'] ?? 0) > 0
        ? min(100, ((float) $projectStats['paid_assistance'] / (float) $projectStats['income']) * 100)
        : 0;
    $projectCount = max(1, $projectStats['total']);
    $pendingProjectCount = number_format($projectStats['pending']).' '.\Illuminate\Support\Str::plural('Project', $projectStats['pending']);
@endphp

<section aria-label="Project filters and results" class="space-y-4">
    <div class="grid gap-3 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
        <article class="project-summary-card project-summary-card-mint surface-card rounded-xl border border-slate-200/80 p-4 shadow-sm"
            style="background: radial-gradient(110% 100% at 62% 130%, #b6ecd1 0 58%, transparent 59%), linear-gradient(145deg, #effdf6 0%, #e1f8ed 100%);">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Projects</p>
            <p class="mt-1.5 text-base font-bold tracking-tight text-slate-900">
                {{ number_format($projectStats['active']) }} Active / {{ number_format($projectStats['pending']) }} Pending
            </p>
            <p class="mt-1 text-xs text-slate-500">
                {{ number_format($projectStats['total'] > 0 ? round($projectStats['active'] / $projectCount * 100) : 0) }}% currently active
            </p>
        </article>
        <article class="project-summary-card project-summary-card-blue surface-card rounded-xl border border-slate-200/80 p-4 shadow-sm"
            style="background: radial-gradient(110% 100% at 62% 130%, #b5dcf8 0 58%, transparent 59%), linear-gradient(145deg, #f1f8ff 0%, #e2f1ff 100%);">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Funds Allocated</p>
            <p class="mt-1.5 text-base font-bold tracking-tight text-slate-900">{{ $currency->format($projectStats['target_funds']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Across {{ number_format($projectStats['category_count']) }} {{ \Illuminate\Support\Str::plural('category', $projectStats['category_count']) }}</p>
        </article>
        @if ($canViewFunds)
            <article class="project-summary-card project-summary-card-orange surface-card rounded-xl border border-slate-200/80 p-4 shadow-sm"
                style="background: radial-gradient(110% 100% at 62% 130%, #f9d9b2 0 58%, transparent 59%), linear-gradient(145deg, #fff8ee 0%, #ffefd9 100%);">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Assistance Disbursed</p>
                <p class="mt-1.5 text-base font-bold tracking-tight text-slate-900">{{ $currency->format($projectStats['paid_assistance']) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($projectUtilization, 1) }}% of Project Fund income disbursed</p>
            </article>
        @endif
        <article class="project-summary-card project-summary-card-purple surface-card rounded-xl border border-slate-200/80 p-4 shadow-sm"
            style="background: radial-gradient(110% 100% at 62% 130%, #d7c3f5 0 58%, transparent 59%), linear-gradient(145deg, #faf6ff 0%, #f0e8ff 100%);">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pending Approval</p>
            <p class="mt-1.5 text-base font-bold tracking-tight text-slate-900">{{ $pendingProjectCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Awaiting admin review</p>
        </article>
        <div class="flex flex-wrap items-center gap-2 xl:flex-col xl:items-stretch xl:justify-center">
            @can('create', \App\Models\Project::class)
                <a href="{{ route('role.projects.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-emerald-900 px-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                    <x-icon name="plus" class="h-4 w-4" />
                    New project
                </a>
            @endcan
            @can('view project reports')
                @if (\Illuminate\Support\Facades\Route::has('role.reports.projects.csv'))
                    <a href="{{ route('role.reports.projects.csv', $projectQuery) }}"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50/50">
                        <x-icon name="download" class="h-4 w-4" />
                        Export Report
                    </a>
                @endif
            @endcan
        </div>
    </div>

    <form method="GET" action="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        data-live-search data-results="#projects-results"
        class="surface-card rounded-2xl border border-slate-200/80 p-3 shadow-sm sm:p-4">
        <div class="grid gap-3 lg:grid-cols-[minmax(16rem,1.3fr)_minmax(11rem,0.8fr)_minmax(12rem,0.9fr)_auto] lg:items-end">
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Find a project</span>
                <span class="relative block">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                        class="input-control h-10 rounded-lg border-slate-200 pl-9 focus:border-emerald-600 focus:ring-emerald-600/20"
                        placeholder="Search by name, code, or category..." aria-label="Search projects" data-live-input>
                </span>
            </label>

            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Category</span>
                <select name="category_id"
                    class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20"
                    aria-label="Filter by category" data-live-filter>
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Project Status</span>
                <select name="status_id"
                    class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20"
                    aria-label="Filter by status" data-live-filter>
                    <option value="">All statuses </option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $status->id)>
                            {{ $status->label ?? $status->value }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="flex flex-wrap gap-2 lg:justify-end">
                <button type="submit"
                    class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-900 px-3.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                    <x-icon name="search" class="h-4 w-4" />
                    Filter
                </button>
                <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"
                    aria-label="Clear project filters" title="Clear filters">
                    <x-icon name="x" class="h-4 w-4" />
                    Clear
                </a>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <nav class="flex items-center gap-2" aria-label="Project status shortcuts">
                <a href="{{ route('role.projects.index', array_filter([
                    'roleSlug' => request()->route('roleSlug'),
                    'category_id' => $filters['category_id'] ?? null,
                ], fn ($value) => filled($value))) }}"
                    @class([
                        'rounded-full px-3 py-1 text-[11px] font-semibold transition',
                        'bg-emerald-100 text-emerald-900' => ! filled($filters['status_id'] ?? null),
                        'bg-slate-100 text-slate-600 hover:bg-emerald-50 hover:text-emerald-800' => filled($filters['status_id'] ?? null),
                    ])>
                    All
                </a>
                @if ($projectStatusIds['pending'] !== null)
                    <a href="{{ $pendingProjectUrl() }}"
                        @class([
                            'rounded-full px-3 py-1 text-[11px] font-semibold transition',
                            'bg-amber-100 text-amber-900' => (string) ($filters['status_id'] ?? '') === (string) $projectStatusIds['pending'],
                            'bg-slate-100 text-slate-600 hover:bg-amber-50 hover:text-amber-800' => (string) ($filters['status_id'] ?? '') !== (string) $projectStatusIds['pending'],
                        ])>
                        Pending ({{ number_format($projectStats['pending']) }})
                    </a>
                @endif
            </nav>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-100">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                {{ number_format($projects->total()) }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }} total
            </span>
        </div>
    </form>

    <p class="min-h-4 text-xs text-slate-500" role="status" aria-live="polite" data-live-status></p>
    <div id="projects-results" data-live-results aria-busy="false">
        @include('admin.projects.partials.results')
    </div>
</section>
@endsection
