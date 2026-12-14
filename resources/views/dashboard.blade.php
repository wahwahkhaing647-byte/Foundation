@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', \Illuminate\Support\Str::headline($activeRole->name ?? 'Admin') . ' Dashboard')
@section('description', 'System-wide overview and administrative control.')

@section('content')
@php
    $cardsByLabel = collect($summaryCards)->keyBy('label');
    $dashboardCards = collect([
        'Total projects',
        'Active projects',
        'Total users',
        'Pending role applications',
    ])->map(fn ($label) => $cardsByLabel->get($label))->filter()->values();

    $totalProjects = (int) data_get($cardsByLabel->get('Total projects'), 'value', 0);
    $activeProjects = (int) data_get($cardsByLabel->get('Active projects'), 'value', 0);
    $totalCategories = (int) data_get($cardsByLabel->get('Total categories'), 'value', 0);
    $totalUsers = (int) data_get($cardsByLabel->get('Total users'), 'value', 0);
    $pendingRoleApplications = (int) data_get($cardsByLabel->get('Pending role applications'), 'value', 0);
    $inactiveProjects = max(0, $totalProjects - $activeProjects);
    $activeProjectPercent = $totalProjects > 0
        ? min(100, (int) round($activeProjects / $totalProjects * 100))
        : 0;
    $chartMetrics = [
        ['label' => 'Projects', 'value' => $totalProjects, 'color' => 'bg-emerald-600'],
        ['label' => 'Categories', 'value' => $totalCategories, 'color' => 'bg-sky-600'],
        ['label' => 'Users', 'value' => $totalUsers, 'color' => 'bg-amber-500'],
        ['label' => 'Pending applications', 'value' => $pendingRoleApplications, 'color' => 'bg-violet-500'],
    ];
    $chartMaximum = max(1, collect($chartMetrics)->max('value'));
@endphp
<section class="min-h-full space-y-4 rounded-2xl bg-white p-4 shadow-sm shadow-slate-900/[0.03] sm:p-5">
    <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-[#163923] via-[#1f4730] to-[#286544] px-5 py-5 text-white shadow-lg shadow-emerald-950/10 sm:px-7 sm:py-6"
        aria-labelledby="dashboard-overview-heading">
        <div class="pointer-events-none absolute -right-20 -top-28 z-0 h-72 w-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-36 right-1/4 z-0 h-64 w-64 rounded-full bg-lime-200/10 blur-3xl"></div>

        <div class="relative z-10 flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
            <div class="max-w-2xl">
                <p class="text-sm font-medium text-emerald-100/75">{{ now()->format('l, F j, Y') }}</p>
                <h2 id="dashboard-overview-heading" class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                    System Overview
                </h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-emerald-50/80">
                    Monitor projects, users, and applications across the foundation.
                </p>
                <span class="mt-4 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium text-emerald-50 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300 shadow-[0_0_0_3px_rgba(110,231,183,0.15)]"></span>
                    Administrative dashboard
                </span>
            </div>

            @if ($canManageUsers && \Illuminate\Support\Facades\Route::has('role.users.index'))
                <a href="{{ route('role.users.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white px-4 py-2.5 text-sm font-semibold text-[#1f4730] shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#1f4730]">
                    <x-icon name="users" class="h-4 w-4" />
                    Manage users
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            @endif
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key system totals">
        @foreach ($dashboardCards as $card)
            <article class="surface-card group relative overflow-hidden border-slate-200/80 p-5">
                <span class="absolute inset-x-0 top-0 h-0.5 origin-left scale-x-0 bg-emerald-600 transition-transform duration-300 group-hover:scale-x-100"></span>
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                            {{ number_format($card['value']) }}
                        </p>
                        <p class="mt-1.5 text-xs text-slate-500">Current system total</p>
                    </div>
                    <span @class([
                        'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset',
                        'bg-emerald-50 text-emerald-700 ring-emerald-100' => $card['tone'] === 'emerald',
                        'bg-sky-50 text-sky-700 ring-sky-100' => $card['tone'] === 'blue',
                        'bg-amber-50 text-amber-700 ring-amber-100' => $card['tone'] === 'amber',
                        'bg-violet-50 text-violet-700 ring-violet-100' => $card['tone'] === 'violet',
                    ])>
                        <x-icon :name="$card['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    @if ($financialSummary)
        <section class="surface-card p-5 sm:p-6" aria-labelledby="fund-summary-heading">
            <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="fund-summary-heading" class="text-sm font-semibold text-slate-900">Fund overview</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Verified donation income and assistance payouts across all projects. Expenses are not included.
                    </p>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('role.donations.index'))
                    <a href="{{ route('role.donations.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 hover:text-emerald-950">
                        Review donations
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                @endif
            </div>
            <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ([
                    ['label' => 'Verified donation income', 'value' => $financialSummary['income'], 'tone' => 'emerald'],
                    ['label' => 'Assistance paid (outflow)', 'value' => $financialSummary['paid_assistance'], 'tone' => 'amber'],
                    ['label' => 'Fund balance', 'value' => $financialSummary['fund_balance'], 'tone' => 'blue'],
                    ['label' => 'Available for approval', 'value' => $financialSummary['available_balance'], 'tone' => 'violet'],
                    ['label' => 'Donation payments awaiting verification', 'value' => $financialSummary['pending_donations'], 'tone' => 'amber'],
                    ['label' => 'Approved assistance awaiting payment', 'value' => $financialSummary['awaiting_payment'], 'tone' => 'blue'],
                ] as $fundCard)
                    <div @class([
                        'rounded-xl p-4',
                        'bg-emerald-50' => $fundCard['tone'] === 'emerald',
                        'bg-amber-50' => $fundCard['tone'] === 'amber',
                        'bg-sky-50' => $fundCard['tone'] === 'blue',
                        'bg-violet-50' => $fundCard['tone'] === 'violet',
                    ])>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $fundCard['label'] }}</dt>
                        <dd class="mt-2 text-xl font-bold tabular-nums text-slate-950">{{ $currency->format($fundCard['value']) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    <section class="grid gap-4 xl:grid-cols-5" aria-label="Dashboard charts">
        <article class="surface-card p-5 sm:p-6 xl:col-span-3">
            <div class="mb-5">
                <h2 class="text-sm font-semibold text-slate-900">System activity</h2>
                <p class="mt-1 text-xs text-slate-500">Current totals across key areas</p>
            </div>
            <div class="space-y-5" role="img" aria-label="Bar chart showing totals for projects, categories, users, and pending applications">
                @foreach ($chartMetrics as $metric)
                    @php($barWidth = (int) round($metric['value'] / $chartMaximum * 100))
                    <div class="grid grid-cols-[8rem_minmax(0,1fr)_2.5rem] items-center gap-3">
                        <span class="truncate text-sm text-slate-600">{{ $metric['label'] }}</span>
                        <span class="h-3 overflow-hidden rounded-full bg-slate-100">
                            <span class="block h-full rounded-full {{ $metric['color'] }}" style="width: {{ $barWidth }}%"></span>
                        </span>
                        <span class="text-right text-sm font-semibold tabular-nums text-slate-800">{{ number_format($metric['value']) }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="surface-card p-5 sm:p-6 xl:col-span-2">
            <div class="mb-5">
                <h2 class="text-sm font-semibold text-slate-900">Project status</h2>
                <p class="mt-1 text-xs text-slate-500">Active and inactive projects</p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-6 sm:justify-start">
                <div class="relative h-36 w-36 shrink-0 rounded-full"
                    role="img"
                    aria-label="{{ $activeProjects }} active and {{ $inactiveProjects }} inactive projects"
                    style="background: conic-gradient(#059669 0% {{ $activeProjectPercent }}%, #e2e8f0 {{ $activeProjectPercent }}% 100%)">
                    <div class="absolute inset-3 flex flex-col items-center justify-center rounded-full bg-white">
                        <span class="text-3xl font-semibold tabular-nums text-slate-900">{{ number_format($totalProjects) }}</span>
                        <span class="text-xs text-slate-500">projects</span>
                    </div>
                </div>
                <dl class="space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                        <dt class="text-sm text-slate-600">Active</dt>
                        <dd class="ml-auto font-semibold tabular-nums text-slate-900">{{ number_format($activeProjects) }}</dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span>
                        <dt class="text-sm text-slate-600">Inactive</dt>
                        <dd class="ml-auto font-semibold tabular-nums text-slate-900">{{ number_format($inactiveProjects) }}</dd>
                    </div>
                </dl>
            </div>
        </article>
    </section>

    @if (auth()->user()->can('viewAny', \App\Models\Category::class)
        || auth()->user()->can('viewAny', \App\Models\Project::class)
        || auth()->user()->can('create', \App\Models\Project::class))
        <section class="surface-card flex flex-col gap-5 border-emerald-100/80 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            aria-labelledby="project-management-heading">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-100">
                    <x-icon name="layers" class="h-5 w-5" />
                </span>
                <div>
                    <h2 id="project-management-heading" class="text-sm font-semibold text-slate-900">Project Management</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                        Manage categories and projects, including their status and availability.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 sm:justify-end">
                @can('viewAny', \App\Models\Category::class)
                    <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
                        Categories
                    </a>
                @endcan
                @can('viewAny', \App\Models\Project::class)
                    <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
                        Projects
                    </a>
                @endcan
                @can('create', \App\Models\Project::class)
                    <a href="{{ route('role.projects.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">
                        <x-icon name="plus" class="h-4 w-4" />
                        New project
                    </a>
                @endcan
            </div>
        </section>
    @endif

    <div class="grid gap-4 xl:grid-cols-12">
        @if ($canReviewRoleApplications)
            <section @class([
                'surface-card min-w-0 overflow-hidden',
                'xl:col-span-8' => $canManageRoles,
                'xl:col-span-12' => ! $canManageRoles,
            ]) aria-labelledby="pending-applications-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 id="pending-applications-heading" class="text-sm font-semibold text-slate-900">Pending Admin Applications</h2>
                            @if ($pendingApplicationCount > 0)
                                <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                                    {{ number_format($pendingApplicationCount) }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Role requests waiting for review</p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('role.role-applications.review'))
                        <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 transition hover:text-emerald-950">
                            View all
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    @endif
                </div>

                @if ($pendingApplications->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[42rem] text-left">
                            <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3 sm:px-6">Applicant</th>
                                    <th scope="col" class="px-4 py-3">Requested role</th>
                                    <th scope="col" class="px-4 py-3">Submitted</th>
                                    <th scope="col" class="px-4 py-3">Status</th>
                                    <th scope="col" class="px-5 py-3 text-right sm:px-6">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($pendingApplications as $application)
                                    <tr id="application-{{ $application->id }}" class="transition-colors hover:bg-emerald-50/40">
                                        <td class="px-5 py-3.5 sm:px-6">
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-100">
                                                    {{ strtoupper(substr($application->user->name ?: $application->user->email, 0, 1)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-medium text-slate-800">{{ $application->user->name ?: $application->user->email }}</p>
                                                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $application->user->email }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-sm text-slate-600">{{ \Illuminate\Support\Str::headline($application->requestedRole->name) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-sm text-slate-500">{{ $application->created_at?->format('M j, Y') }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-200/80">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                {{ $application->status?->label ?? 'Pending' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right sm:px-6">
                                            @if (\Illuminate\Support\Facades\Route::has('role.role-applications.review'))
                                                <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}#application-{{ $application->id }}"
                                                    class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-800 transition hover:text-emerald-950">
                                                    Review
                                                    <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-12 text-center">
                        <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-100">
                            <x-icon name="check-circle" class="h-5 w-5" />
                        </span>
                        <h3 class="mt-3 text-sm font-semibold text-slate-900">You’re all caught up</h3>
                        <p class="mt-1 text-sm text-slate-500">New role requests will appear here for review.</p>
                    </div>
                @endif
            </section>
        @endif

        @if ($canManageRoles)
            <section @class([
                'surface-card p-5 sm:p-6',
                'xl:col-span-4' => $canReviewRoleApplications,
                'xl:col-span-12' => ! $canReviewRoleApplications,
            ]) aria-labelledby="role-overview-heading">
                <div class="mb-5">
                    <h2 id="role-overview-heading" class="text-sm font-semibold text-slate-900">Role Overview</h2>
                    <p class="mt-1 text-xs text-slate-500">Assigned users across system roles</p>
                </div>
                <div class="space-y-2">
                    @forelse ($roleOverview as $role)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-3 transition hover:border-emerald-100 hover:bg-emerald-50/50">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-emerald-800 shadow-sm ring-1 ring-slate-200/70">
                                    <x-icon name="shield" class="h-4 w-4" />
                                </span>
                                <span class="truncate text-sm font-medium text-slate-700">{{ \Illuminate\Support\Str::headline($role->name) }}</span>
                            </div>
                            <span class="shrink-0 rounded-lg bg-white px-2.5 py-1 text-sm font-semibold tabular-nums text-slate-800 shadow-sm ring-1 ring-slate-200/70">
                                {{ number_format($role->users_count) }}
                            </span>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-200 px-3 py-8 text-center text-sm text-slate-500">No roles are configured.</p>
                    @endforelse
                </div>
                @if (\Illuminate\Support\Facades\Route::has('role.roles.index'))
                    <a href="{{ route('role.roles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="mt-5 inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 transition hover:text-emerald-950">
                        Manage roles and permissions
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                @endif
            </section>
        @endif
    </div>

    <div @class([
        'grid gap-4',
        'xl:grid-cols-2' => $canManageUsers,
        'xl:grid-cols-1' => ! $canManageUsers,
    ])>
        <section class="surface-card overflow-hidden" aria-labelledby="system-overview-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="system-overview-heading" class="text-sm font-semibold text-slate-900">System Overview</h2>
                <p class="mt-1 text-xs text-slate-500">Live totals from the modules currently configured</p>
            </div>
            <dl class="divide-y divide-slate-100 px-5 sm:px-6">
                @forelse ($systemOverview as $item)
                    <div class="flex items-center justify-between gap-4 py-4">
                        <dt class="text-sm text-slate-600">{{ $item['label'] }}</dt>
                        <dd class="text-sm font-semibold tabular-nums text-slate-900">{{ number_format($item['value']) }}</dd>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">No system overview data is available for this role.</p>
                @endforelse
            </dl>
        </section>

        @if ($canManageUsers)
            <section class="surface-card overflow-hidden" aria-labelledby="recent-users-heading">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="recent-users-heading" class="text-sm font-semibold text-slate-900">Recent Registrations</h2>
                        <p class="mt-1 text-xs text-slate-500">Latest accounts created in the system</p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('role.users.index'))
                        <a href="{{ route('role.users.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-emerald-800 transition hover:text-emerald-950">
                            View all
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    @endif
                </div>
                <ul class="divide-y divide-slate-100 px-5 sm:px-6">
                    @forelse ($recentUsers as $recentUser)
                        <li class="flex items-center justify-between gap-4 py-3.5">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-100">
                                    {{ strtoupper(substr($recentUser->name ?: $recentUser->email, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ $recentUser->name ?: $recentUser->email }}</p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $recentUser->email }}</p>
                                </div>
                            </div>
                            <span class="whitespace-nowrap text-xs text-slate-500">{{ $recentUser->created_at?->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-slate-500">No registrations yet.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>
</section>
@endsection
