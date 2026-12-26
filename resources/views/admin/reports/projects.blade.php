@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Project Report')
@section('description', 'Review project status, Project Fund income, and assistance activity.')
@section('content')
@php
    $fundingProjects = $projects->getCollection()
        ->sortByDesc(static fn (array $project): float => (float) $project['donation_received'])
        ->take(4)
        ->values();
    $projectCount = max(1, (int) $summary['total_projects']);
    $activePercent = min(100, max(0, (int) $summary['active_projects'] / $projectCount * 100));
@endphp

<section class="space-y-3" aria-labelledby="project-report-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h2 id="project-report-heading" class="text-lg font-semibold text-slate-900">Project Report</h2>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('role.reports.projects.pdf', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                class="inline-flex min-h-8 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-medium"
                style="background-color: #123f35; color: #fff;">
                <x-icon name="download" class="h-3.5 w-3.5" />
                Export PDF
            </a>
            <a href="{{ route('role.reports.projects.csv', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                class="inline-flex min-h-8 items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50">
                <x-icon name="file-text" class="h-3.5 w-3.5" />
                Export CSV
            </a>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex min-h-8 items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                Back to dashboard
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('role.reports.projects', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-semibold text-slate-900">Filter Projects</h3>
            <span class="rounded-full bg-slate-50 px-2.5 py-1 text-[10px] font-medium text-slate-600">
                {{ number_format($summary['total_projects']) }} Total Projects
                <span class="mx-1 text-slate-300">•</span>
                {{ number_format($summary['active_projects']) }} Active
                <span class="mx-1 text-slate-300">•</span>
                {{ number_format($summary['pending_projects']) }} Pending
            </span>
        </div>
        <div class="flex flex-wrap items-end gap-2"
            style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.5rem;">
            <div class="min-w-40 flex-1" style="flex: 1 1 10rem; min-width: 10rem;">
                <label for="project_id" class="mb-1 block text-[11px] font-medium text-slate-600">Project</label>
                <select id="project_id" name="project_id" class="form-select h-9 w-full text-xs">
                    <option value="">All Projects ({{ $filterOptions['projects']->count() }})</option>
                    @foreach ($filterOptions['projects'] as $projectOption)
                        <option value="{{ $projectOption->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $projectOption->id)>
                            {{ $projectOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-40 flex-1" style="flex: 1 1 10rem; min-width: 10rem;">
                <label for="category_id" class="mb-1 block text-[11px] font-medium text-slate-600">Category</label>
                <select id="category_id" name="category_id" class="form-select h-9 w-full text-xs">
                    <option value="">All Categories</option>
                    @foreach ($filterOptions['categories'] as $categoryOption)
                        <option value="{{ $categoryOption->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $categoryOption->id)>
                            {{ $categoryOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-40 flex-1" style="flex: 1 1 10rem; min-width: 10rem;">
                <label for="status_id" class="mb-1 block text-[11px] font-medium text-slate-600">Project Status</label>
                <select id="status_id" name="status_id" class="form-select h-9 w-full text-xs">
                    <option value="">All Statuses</option>
                    @foreach ($filterOptions['statuses'] as $statusOption)
                        <option value="{{ $statusOption->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $statusOption->id)>
                            {{ $statusOption->label ?: $statusOption->value }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-32 flex-1" style="flex: 1 1 8rem; min-width: 8rem;">
                <span class="mb-1 block text-[11px] font-medium text-slate-600">Date Range</span>
                <span class="flex h-9 items-center gap-2 rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-700"
                    aria-label="All project report totals include all recorded time">
                    <x-icon name="calendar" class="h-3.5 w-3.5 text-slate-500" />
                    All Time
                </span>
            </div>
            <button type="submit"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                style="flex: 0 0 auto; background-color: #123f35; color: #fff;">
                <x-icon name="filter" class="h-3.5 w-3.5" />
                Filter
            </button>
            <a href="{{ route('role.reports.projects', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                style="flex: 0 0 auto;">
                Reset
            </a>
        </div>
    </form>

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-5">
        <dl class="grid gap-2.5 sm:grid-cols-2 xl:col-span-3 xl:grid-cols-3">
        @foreach ([
            ['label' => 'Total Projects', 'key' => 'total_projects', 'description' => 'All registered initiatives', 'icon' => 'layers', 'tone' => 'emerald'],
            ['label' => 'Active Projects', 'key' => 'active_projects', 'description' => 'Ongoing field operations', 'icon' => 'activity', 'tone' => 'emerald'],
            ['label' => 'Completed Projects', 'key' => 'completed_projects', 'description' => 'Archived & finalized', 'icon' => 'check-circle', 'tone' => 'slate'],
            ['label' => 'Project Fund Income', 'key' => 'donations_received', 'description' => 'Verified contributions after General Support allocation', 'icon' => 'arrow-up-right', 'money' => true, 'tone' => 'emerald'],
            ['label' => 'Total Assistance Applications', 'key' => 'assistance_applications', 'description' => 'Beneficiary requests submitted', 'icon' => 'users', 'tone' => 'slate'],
            ['label' => 'Total Approved Assistance', 'key' => 'approved_assistance', 'description' => 'Funds disbursed & approved', 'icon' => 'check-circle', 'money' => true, 'tone' => 'emerald'],
        ] as $metric)
                <div class="min-h-[88px] rounded-xl border border-slate-200 bg-white p-3 shadow-sm shadow-slate-900/[0.03]">
                    <div class="flex items-start justify-between gap-2">
                        <dt class="truncate text-[9px] font-semibold uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</dt>
                        <span @class([
                            'flex h-6 w-6 shrink-0 items-center justify-center rounded-lg',
                            'bg-emerald-50 text-emerald-700' => $metric['tone'] === 'emerald',
                            'bg-slate-100 text-slate-600' => $metric['tone'] === 'slate',
                        ])>
                            <x-icon :name="$metric['icon']" class="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <dd class="mt-0.5 text-lg font-semibold leading-6 tracking-tight text-slate-900 tabular-nums">
                        @if ($metric['money'] ?? false)
                            {{ $currency->format($summary[$metric['key']], 0) }}
                        @else
                            {{ number_format($summary[$metric['key']]) }}
                        @endif
                    </dd>
                    <p class="truncate text-[10px] leading-4 text-slate-500">
                        {{ $metric['description'] }}
                    </p>
                    @if ($metric['key'] === 'active_projects')
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"
                            role="img" aria-label="{{ number_format($summary['active_projects']) }} active of {{ number_format($summary['total_projects']) }} total projects">
                            <div class="h-full rounded-full bg-emerald-400" style="width: {{ $activePercent }}%"></div>
                        </div>
                    @elseif ($metric['key'] === 'total_projects')
                        <div class="mt-1 flex flex-wrap gap-1">
                            <span class="rounded-full bg-emerald-100 px-1.5 py-0.5 text-[9px] font-medium text-emerald-800">
                                {{ number_format($summary['active_projects']) }} Active
                            </span>
                            <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[9px] font-medium text-amber-800">
                                {{ number_format($summary['pending_projects']) }} Pending
                            </span>
                        </div>
                    @elseif ($metric['key'] === 'completed_projects')
                        <span class="mt-1 inline-flex rounded-full bg-slate-100 px-1.5 py-0.5 text-[9px] font-medium text-slate-600">
                            {{ number_format($summary['completed_projects']) }} completed
                        </span>
                    @endif
                </div>
        @endforeach
        </dl>

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm xl:col-span-2 xl:row-span-2"
            aria-labelledby="project-funding-heading">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 id="project-funding-heading" class="text-sm font-semibold text-slate-900">Donation Allocation &amp; Funding Progress</h3>
                    <p class="mt-1 text-[11px] text-slate-500">Verified donations across listed projects.</p>
                </div>
                <x-icon name="activity" class="h-4 w-4 shrink-0 text-emerald-700" />
            </div>
            <div class="mt-3 space-y-3">
                @forelse ($fundingProjects as $fundingProject)
                    @php
                        $allocationPercent = (float) $summary['donations_received'] > 0
                            ? min(100, max(0, (float) $fundingProject['donation_received'] / (float) $summary['donations_received'] * 100))
                            : 0;
                    @endphp
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-3 text-[11px]">
                            <span class="truncate font-medium text-slate-700">{{ $fundingProject['name'] }}</span>
                            <span class="shrink-0 font-semibold tabular-nums text-slate-800">
                                {{ $currency->format($fundingProject['donation_received'], 0) }}
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100"
                            role="img"
                            aria-label="{{ $fundingProject['name'] }} represents {{ number_format($allocationPercent, 1) }} percent of total verified donations">
                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $allocationPercent }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg bg-slate-50 px-3 py-5 text-center text-xs text-slate-500">
                        No projects match these filters.
                    </p>
                @endforelse
            </div>
        </section>
    </div>

    @unless ($hasProjects)
        <div role="status" class="rounded-xl border border-slate-200 bg-white px-5 py-6 text-center shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">No projects match these filters</h3>
            <p class="mt-1 text-sm text-slate-500">Adjust or clear the project, category, and status filters to see project activity.</p>
        </div>
    @else
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="project-breakdown-heading">
            <div class="border-b border-slate-100 px-4 py-3">
                <h3 id="project-breakdown-heading" class="text-sm font-semibold text-slate-900">Project Breakdown</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50 text-left text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-3 py-2">Project Name</th>
                            <th scope="col" class="px-3 py-2">Category</th>
                            <th scope="col" class="px-3 py-2">Status</th>
                            <th scope="col" class="px-3 py-2 text-right">Project Fund Income</th>
                            <th scope="col" class="px-3 py-2 text-right">Assistance Applications</th>
                            <th scope="col" class="px-3 py-2 text-right">Approved Applications</th>
                            <th scope="col" class="px-3 py-2 text-right">Approved Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($projects as $project)
                            <tr class="hover:bg-slate-50/70">
                                <th scope="row" class="whitespace-nowrap px-3 py-2 font-medium text-slate-800">
                                    {{ $project['name'] }}
                                </th>
                                <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $project['category'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium',
                                        'bg-emerald-100 text-emerald-800' => $project['status_key'] === 'active',
                                        'bg-amber-100 text-amber-800' => $project['status_key'] === 'pending',
                                        'bg-slate-100 text-slate-700' => ! in_array($project['status_key'], ['active', 'pending'], true),
                                    ])>
                                        {{ $project['status'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-700">
                                    {{ $currency->format($project['donation_received'], 0) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                    {{ number_format($project['assistance_applications']) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                    {{ number_format($project['approved_applications']) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-emerald-800">
                                    {{ $currency->format($project['approved_assistance'], 0) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($projects->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">
                    {{ $projects->links('vendor.pagination.default') }}
                </div>
            @endif
        </section>
    @endunless
</section>
@endsection
