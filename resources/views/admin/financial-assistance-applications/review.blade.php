@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Financial Assistance Applications')
@section('description', auth()->user()->can('review assistance applications')
? 'Review beneficiary requests and decide whether assistance is approved or rejected.'
: 'View submitted financial assistance applications.')

@section('content')
<style>
    .financial-assistance-page .assistance-summary-card {
        position: relative;
        isolation: isolate;
        min-height: 154px;
        overflow: hidden;
        border-color: #e7edf2;
        box-shadow: 0 8px 22px rgb(15 23 42 / 0.045);
        transition: transform 180ms ease, box-shadow 180ms ease;
    }

    .financial-assistance-page .assistance-summary-card::after {
        position: absolute;
        z-index: 0;
        right: -12%;
        bottom: -3.4rem;
        width: 124%;
        height: 6rem;
        border-radius: 50% 50% 0 0 / 55% 55% 0 0;
        content: "";
        transform: rotate(-4deg);
        pointer-events: none;
    }

    .financial-assistance-page .assistance-summary-card > * {
        position: relative;
        z-index: 1;
    }

    .financial-assistance-page .assistance-summary-card-mint {
        background: linear-gradient(145deg, #effdf6 0%, #e1f8ed 100%);
    }

    .financial-assistance-page .assistance-summary-card-mint::after {
        background: #b6ecd1;
    }

    .financial-assistance-page .assistance-summary-card-blue {
        background: linear-gradient(145deg, #f1f8ff 0%, #e2f1ff 100%);
    }

    .financial-assistance-page .assistance-summary-card-blue::after {
        background: #b5dcf8;
    }

    .financial-assistance-page .assistance-summary-card-orange {
        background: linear-gradient(145deg, #fff8ee 0%, #ffefd9 100%);
    }

    .financial-assistance-page .assistance-summary-card-orange::after {
        background: #f9d9b2;
    }

    .financial-assistance-page .assistance-summary-card-purple {
        background: linear-gradient(145deg, #faf6ff 0%, #f0e8ff 100%);
    }

    .financial-assistance-page .assistance-summary-card-purple::after {
        background: #d7c3f5;
    }

    .financial-assistance-page .assistance-summary-heading {
        display: flex;
        min-height: 2.75rem;
        align-items: center;
        gap: 0.75rem;
    }

    .financial-assistance-page .assistance-summary-icon {
        display: inline-flex;
        width: 2.75rem;
        height: 2.75rem;
        flex: 0 0 2.75rem;
        align-items: center;
        justify-content: center;
        border-radius: 9999px;
    }

    .financial-assistance-page .assistance-summary-card-mint .assistance-summary-icon {
        background: #d9f7e8;
        color: #0f9b68;
    }

    .financial-assistance-page .assistance-summary-card-blue .assistance-summary-icon {
        background: #dbeaff;
        color: #3478db;
    }

    .financial-assistance-page .assistance-summary-card-orange .assistance-summary-icon {
        background: #ffedd7;
        color: #e77b26;
    }

    .financial-assistance-page .assistance-summary-card-purple .assistance-summary-icon {
        background: #eee5ff;
        color: #8956d5;
    }

    .financial-assistance-page .assistance-summary-label {
        color: #526579;
        font-size: 0.6875rem;
        font-weight: 750;
        letter-spacing: 0.045em;
        line-height: 1.4;
        text-transform: uppercase;
    }

    .financial-assistance-page .assistance-summary-value {
        margin-top: 0.75rem;
        color: #142b45;
        font-size: 1.25rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.25;
    }

    .financial-assistance-page .assistance-summary-detail {
        margin-top: 0.4rem;
        color: #526b83;
        font-size: 0.75rem;
        line-height: 1.4;
    }

    .financial-assistance-page .assistance-filter-panel,
    .financial-assistance-page .assistance-queue {
        border-color: #e5edf1;
        box-shadow: 0 10px 28px rgb(15 23 42 / 0.04);
    }

    .financial-assistance-page .assistance-filter-panel :where(input:not([type="checkbox"]):not([type="radio"]), select):focus-visible {
        border-color: #059669;
        box-shadow: 0 0 0 3px rgb(16 185 129 / 0.16);
        outline: none;
    }

    .financial-assistance-page .assistance-table thead {
        background: #d9f7eb;
        color: #365b52;
    }

    .financial-assistance-page .assistance-table tbody tr {
        transition: background-color 150ms ease;
    }

    .financial-assistance-page .assistance-table tbody tr:hover {
        background: #f0fdf7;
    }

    .financial-assistance-page .assistance-filter-label {
        display: flex;
        align-items: center;
        gap: 0.375rem;
    }

    .financial-assistance-page .assistance-filter-label svg {
        color: #0f8b70;
    }

    html[data-theme="dark"] .financial-assistance-page .assistance-summary-card {
        border-color: var(--theme-border);
        background: linear-gradient(145deg, var(--theme-surface), var(--theme-surface-muted));
    }

    html[data-theme="dark"] .financial-assistance-page .assistance-summary-card::after {
        opacity: 0.2;
    }

    html[data-theme="dark"] .financial-assistance-page .assistance-summary-label,
    html[data-theme="dark"] .financial-assistance-page .assistance-summary-detail {
        color: var(--theme-text-muted);
    }

    html[data-theme="dark"] .financial-assistance-page .assistance-summary-value {
        color: var(--theme-text);
    }

    html[data-theme="dark"] .financial-assistance-page .assistance-table thead {
        background: #173c32;
        color: #d1fae5;
    }

    @media (max-width: 639px) {
        .financial-assistance-page .assistance-summary-card {
            min-height: 140px;
        }
    }
</style>
@php
$isRoleRoute = request()->routeIs('role.*');
$routePrefix = $isRoleRoute ? 'role.' : '';
$roleParams = $isRoleRoute ? ['roleSlug' => request()->route('roleSlug')] : [];
$canReview = auth()->user()->can('review assistance applications');
$pageDescription = $canReview
? 'Review beneficiary requests and decide whether assistance is approved or rejected.'
: 'View submitted financial assistance applications.';
$reviewRouteName = $routePrefix.'financial-assistance-applications.review';
$activeFilters = array_filter([
'search' => $filters['search'] ?? null,
'status' => $filters['status'] ?? null,
'project_id' => $filters['project_id'] ?? null,
], fn ($value) => filled($value));
$filterUrl = fn (array $overrides = []) => route(
$reviewRouteName,
$roleParams + array_filter(array_merge($activeFilters, $overrides), fn ($value) => filled($value))
);
$statusFilters = [
['key' => null, 'label' => 'All Applications', 'count' => $reviewSummary['total']],
['key' => 'approved', 'label' => 'Approved', 'count' => $reviewSummary['approved_count']],
['key' => 'pending', 'label' => 'Pending', 'count' => $reviewSummary['pending_count']],
['key' => 'rejected', 'label' => 'Rejected', 'count' => $reviewSummary['rejected_count']],
];
@endphp

<div class="financial-assistance-page space-y-4">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route($routePrefix.'dashboard', $roleParams) }}" class="transition hover:text-emerald-800">Financial
            Assistance</a>
        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
        <span>Applications</span>
        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
        <span class="font-semibold text-slate-700">{{ $canReview ? 'Review' : 'Applications' }}</span>
    </nav>

    <section class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Financial Assistance Applications
            </h2>
            <p class="mt-1 text-sm text-slate-500">{{ $pageDescription }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('submit assistance applications')
            @if (\Illuminate\Support\Facades\Route::has('public.projects.index'))
            <a href="{{ route('public.projects.index') }}"
                class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                <x-icon name="plus" class="h-4 w-4" />
                New application
            </a>
            @endif
            @endcan
            @if ($canReview)
            <a href="{{ route($routePrefix.'financial-assistance-applications.review.export', $roleParams + $activeFilters) }}"
                class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50/50">
                <x-icon name="download" class="h-4 w-4" />
                Export CSV
            </a>
            @endif
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Application summary">
        @foreach ([
        ['label' => 'Total Applications', 'value' => number_format($reviewSummary['total']), 'detail' => 'All submitted applications', 'tone' => 'mint', 'icon' => 'file-text'],
        ['label' => 'Total Requested', 'value' => $currency->format($reviewSummary['requested']), 'detail' => 'Across all requests', 'tone' => 'blue', 'icon' => 'coins'],
        ['label' => 'Approved Funds', 'value' => $currency->format($reviewSummary['approved']), 'detail' => number_format($reviewSummary['approved_count']).' approved', 'tone' => 'orange', 'icon' => 'shield'],
        ['label' => 'Pending Review', 'value' => number_format($reviewSummary['pending_count']).' Pending', 'detail' => $reviewSummary['pending_count'] > 0 ? 'Awaiting admin review' : 'All caught up', 'tone' => 'purple', 'icon' => 'clock-3'],
        ] as $card)
        <article class="assistance-summary-card assistance-summary-card-{{ $card['tone'] }} surface-card rounded-xl border border-slate-200/80 p-4">
            <div class="assistance-summary-heading">
                <span class="assistance-summary-icon">
                    <x-icon :name="$card['icon']" class="h-5 w-5" />
                </span>
                <p class="assistance-summary-label">{{ $card['label'] }}</p>
            </div>
            <p @class([
                'assistance-summary-value truncate',
                'text-xl sm:text-2xl' => in_array($card['label'], ['Total Requested', 'Approved Funds'], true),
                'text-2xl' => ! in_array($card['label'], ['Total Requested', 'Approved Funds'], true),
                ])>{{ $card['value'] }}</p>
            <p class="assistance-summary-detail">{{ $card['detail'] }}</p>
        </article>
        @endforeach
    </section>

    <form method="GET" action="{{ route($reviewRouteName, $roleParams) }}"
        class="assistance-filter-panel surface-card rounded-2xl border border-slate-200/80 p-3 shadow-sm sm:p-4">
        <div
            class="grid gap-3 lg:grid-cols-[minmax(16rem,1.2fr)_minmax(12rem,0.9fr)_minmax(12rem,0.9fr)_auto] lg:items-end">
            <label class="min-w-0">
                <span class="assistance-filter-label mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-600">
                    <x-icon name="search" class="h-3.5 w-3.5" />
                    <span>Search Applicants</span>
                </span>
                <span class="relative block">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                        placeholder="Search applicant, project, case ID, or email..."
                        class="input-control h-10 rounded-lg border-slate-200 pl-9 focus:border-emerald-600 focus:ring-emerald-600/20">
                </span>
            </label>
            <label class="min-w-0">
                <span class="assistance-filter-label mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-600">
                    <x-icon name="activity" class="h-3.5 w-3.5" /> Status
                </span>
                <select name="status"
                    class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20">
                    <option value="">All statuses</option>
                    @foreach (['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $key =>
                    $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '' )===$key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="min-w-0">
                <span class="assistance-filter-label mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-600">
                    <x-icon name="layers" class="h-3.5 w-3.5" /> Project
                </span>
                <select name="project_id"
                    class="input-control h-10 rounded-lg border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20">
                    <option value="">All projects</option>
                    @foreach ($reviewProjects as $project)
                    <option value="{{ $project->getKey() }}" @selected((string) ($filters['project_id'] ?? ''
                        )===(string) $project->getKey())>
                        {{ $project->name }}
                    </option>
                    @endforeach
                </select>
            </label>
            <div class="flex gap-2 lg:justify-end">
                <button type="submit"
                    class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-900 px-3.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                    <x-icon name="filter" class="h-4 w-4" />
                    Filter
                </button>
                <a href="{{ route($reviewRouteName, $roleParams) }}"
                    class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"
                    aria-label="Clear application filters">
                    <x-icon name="x" class="h-4 w-4" />
                    Clear
                </a>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <nav class="flex flex-wrap items-center gap-2" aria-label="Application status shortcuts">
                @foreach ($statusFilters as $statusFilter)
                @php
                $isActiveFilter = ($filters['status'] ?? '') === ($statusFilter['key'] ?? '');
                $statusQuery = $statusFilter['key'] === null
                ? ['status' => null]
                : ['status' => $statusFilter['key']];
                @endphp
                <a href="{{ $filterUrl($statusQuery) }}"
                    @class([ 'rounded-full border px-3 py-1 text-[11px] font-semibold transition'
                    , 'border-emerald-200 bg-emerald-50 text-emerald-900'=> $isActiveFilter,
                    'border-slate-200 bg-white text-slate-600 hover:border-emerald-200 hover:text-emerald-800' => !
                    $isActiveFilter,
                    ])>
                    {{ $statusFilter['label'] }} ({{ number_format($statusFilter['count']) }})
                </a>
                @endforeach
            </nav>
            <span class="text-[11px] text-slate-500">
                Showing {{ number_format($applications->total()) }} {{ \Illuminate\Support\Str::plural('total
                application', $applications->total()) }}
            </span>
        </div>
    </form>

    <section class="assistance-queue surface-card overflow-hidden rounded-2xl border border-slate-200/80 shadow-sm"
        aria-label="Financial assistance applications">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5 sm:px-6">
            <h3 class="text-sm font-semibold text-slate-900">{{ $canReview ? 'Application review queue' : 'Financial
                assistance applications' }}</h3>
            <span class="text-xs text-slate-500">Showing {{ number_format($applications->count()) }} {{
                \Illuminate\Support\Str::plural('application', $applications->count()) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="assistance-table w-full min-w-[980px] border-collapse text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 sm:px-5">Case ID</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Applicant</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Project</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Requested Amount</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Submitted Date</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-center sm:px-5">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($applications as $application)
                    @php
                    $status = $application->status?->key ?? '';
                    $applicantName = $application->user?->name ?: 'Unknown applicant';
                    $initials = collect(preg_split('/\s+/', trim($applicantName)) ?: [])
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_substr($part, 0, 1))
                    ->implode('');
                    @endphp
                    <tr class="transition-colors hover:bg-emerald-50/30">
                        <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-900 sm:px-5">
                            #{{ str_pad((string) $application->getKey(), 4, '0', STR_PAD_LEFT) }}
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold text-slate-700">
                                    {{ mb_strtoupper($initials) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900">{{ $applicantName }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $application->user?->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="max-w-56 truncate font-medium text-slate-900">{{ $application->project?->name ??
                                'Project unavailable' }}</p>
                            <p class="mt-0.5 max-w-56 truncate text-xs text-slate-500">{{
                                $application->project?->category?->name ?? '—' }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-900">
                            {{ $currency->format($application->requested_amount) }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <span
                                @class([ 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold'
                                , 'bg-amber-50 text-amber-800'=> $status === 'pending',
                                'bg-emerald-50 text-emerald-800' => $status === 'approved',
                                'bg-rose-50 text-rose-800' => $status === 'rejected',
                                'bg-slate-100 text-slate-700' => ! in_array($status, ['pending', 'approved',
                                'rejected'], true),
                                ])>
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ $application->status?->label ?? 'Unknown' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">
                            {{ $application->created_at?->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-left sm:px-5">
                            <a href="{{ route($routePrefix.'financial-assistance-applications.review.show', $roleParams + ['id' => $application->getKey()]) }}"
                                class="inline-flex min-h-8 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-900">
                                View Details
                                <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <x-icon name="file-text" class="mx-auto h-9 w-9 text-slate-300" />
                            <p class="mt-3 font-semibold text-slate-800">No applications found</p>
                            <p class="mt-1 text-sm text-slate-500">Try changing the filters or check back when new
                                applications arrive.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($applications->hasPages())
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3.5 sm:px-6">
            <p class="text-xs text-slate-500">
                Showing {{ number_format($applications->firstItem()) }} to {{ number_format($applications->lastItem())
                }}
                of {{ number_format($applications->total()) }} entries
            </p>
            {{ $applications->links('vendor.pagination.default') }}
        </div>
        @endif
    </section>
</div>
@endsection