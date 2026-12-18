    @extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', \Illuminate\Support\Str::headline($activeRole->name ?? 'Admin') . ' Dashboard')
@section('description', ($activeRole?->name ?? null) === 'fund-manager'
    ? 'Financial overview and live project activity.'
    : ((($activeRole?->name ?? null) === 'super-admin')
        ? 'System-wide administrative control, real-time metrics, user roles, and platform activity.'
        : 'System-wide overview and administrative control.'))

@section('content')
@if (($activeRole?->name ?? null) === 'fund-manager')
    @include('dashboard-fund-manager')
@elseif (($activeRole?->name ?? null) === 'super-admin')
@php
    $cardsByLabel = collect($summaryCards)->keyBy('label');
    $totalUsers = (int) data_get($cardsByLabel->get('Total users'), 'value', 0);
    $adminAccounts = (int) data_get($cardsByLabel->get('Admin accounts'), 'value', 0);
    $activeProjects = (int) data_get($cardsByLabel->get('Active projects'), 'value', 0);
    $pendingRoleApplications = (int) data_get($cardsByLabel->get('Pending role applications'), 'value', 0);
    $totalCategories = (int) data_get($cardsByLabel->get('Total categories'), 'value', 0);
    $totalProjects = (int) data_get($cardsByLabel->get('Total projects'), 'value', 0);
    $verifiedAccounts = (int) data_get(
        collect($systemOverview)->firstWhere('label', 'Verified accounts'),
        'value',
        0
    );
    $metricCards = [
        [
            'label' => 'Total Users',
            'value' => $totalUsers,
            'detail' => number_format($verifiedAccounts).' verified accounts',
            'icon' => 'users-round',
            'tone' => 'emerald',
        ],
        [
            'label' => 'Admin Accounts',
            'value' => $adminAccounts,
            'detail' => 'Super Admin and access administrators',
            'icon' => 'shield',
            'tone' => 'blue',
        ],
        [
            'label' => 'Active Projects',
            'value' => $activeProjects,
            'detail' => 'Ongoing programs and assistance',
            'icon' => 'layout-dashboard',
            'tone' => 'amber',
        ],
        [
            'label' => 'Pending Applications',
            'value' => $pendingRoleApplications,
            'detail' => $pendingRoleApplications > 0 ? 'Waiting for review' : 'No requests waiting',
            'icon' => 'clock-3',
            'tone' => 'violet',
        ],
    ];
    $roleColors = ['#16966b', '#3999a3', '#7666d7', '#efa92f'];
    $roleAssignments = (int) collect($roleOverview)->sum('users_count');
    $roleCursor = 0.0;
    $roleDistribution = collect($roleOverview)
        ->filter(fn ($role) => (int) $role->users_count > 0)
        ->values()
        ->map(function ($role, $index) use (&$roleCursor, $roleAssignments, $roleColors) {
            $start = $roleCursor;
            $percent = $roleAssignments > 0 ? ((int) $role->users_count / $roleAssignments) * 100 : 0;
            $roleCursor += $percent;

            return [
                'name' => \Illuminate\Support\Str::headline($role->name),
                'count' => (int) $role->users_count,
                'percent' => $percent,
                'start' => $start,
                'end' => $roleCursor,
                'color' => $roleColors[$index % count($roleColors)],
            ];
        });
    $roleGradient = $roleDistribution->isNotEmpty()
        ? $roleDistribution->flatMap(fn ($role) => [
            $role['color'].' '.$role['start'].'%',
            $role['color'].' '.$role['end'].'%',
        ])->implode(', ')
        : '#e2e8f0 0% 100%';
    $trendMonths = collect($superAdminFinancialTrend)->values();
    $flowMaximum = max(1, (float) ($trendMonths
        ->flatMap(fn ($month) => [$month['income'], $month['outflow']])
        ->max() ?? 0));
    $projectMaximum = max(1, (int) ($trendMonths->max('project_count') ?? 0));
    $trendPoints = $trendMonths->map(fn ($month, $index) => [
        'x' => 90 + ($index * 165),
        'y' => 210 - (((int) $month['project_count'] / $projectMaximum) * 170),
    ])->all();
    $projectLinePoints = implode(' ', array_map(
        fn ($point) => $point['x'].','.$point['y'],
        $trendPoints
    ));
    $compactFlow = fn (float $value) => $value >= 1000000
        ? number_format($value / 1000000, 1).'m'
        : ($value >= 1000 ? number_format($value / 1000, 0).'k' : number_format($value, 0));
    $income = (float) data_get($financialSummary, 'income', 0);
    $paidAssistance = (float) data_get($financialSummary, 'paid_assistance', 0);
    $spentPercentage = $income > 0 ? min(100, ($paidAssistance / $income) * 100) : 0;
    $overviewItems = array_merge($systemOverview, [
        ['label' => 'Application status', 'value' => 'Online', 'status' => true],
    ]);
@endphp
<div class="space-y-5">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" aria-labelledby="super-admin-heading">
        <div>
            <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 ring-1 ring-inset ring-emerald-100">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                Live workspace
            </div>
            <h2 id="super-admin-heading" class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Super Admin Control Center</h2>
            <p class="mt-1 text-sm text-slate-500">A real-time overview of platform activity, finances, and access.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($canManageUsers && \Illuminate\Support\Facades\Route::has('role.users.create'))
                <a href="{{ route('role.users.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-3.5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    <x-icon name="plus" class="h-4 w-4" />
                    Add New User
                </a>
            @endif
            @if (auth()->user()->can('view activity logs') && \Illuminate\Support\Facades\Route::has('role.activity-logs.index'))
                <a href="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50/50">
                    <x-icon name="activity" class="h-4 w-4 text-slate-500" />
                    System Logs
                </a>
            @endif
            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50/50">
                <x-icon name="download" class="h-4 w-4 text-slate-500" />
                Export Report
            </button>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key platform metrics">
        @foreach ($metricCards as $card)
            <article class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/[0.03] transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div @class([
                    'absolute inset-x-0 top-0 h-1',
                    'bg-emerald-600' => $card['tone'] === 'emerald',
                    'bg-sky-600' => $card['tone'] === 'blue',
                    'bg-amber-500' => $card['tone'] === 'amber',
                    'bg-violet-500' => $card['tone'] === 'violet',
                ])></div>
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($card['value']) }}</p>
                        <p class="mt-2 truncate text-xs text-slate-500">{{ $card['detail'] }}</p>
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

    <section class="grid min-w-0 gap-4 xl:grid-cols-12" aria-label="Financial and role overview">
        <article class="surface-card min-w-0 p-5 sm:p-6 xl:col-span-3">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Financial Overview</h3>
                    <p class="mt-1 text-xs text-slate-500">Verified funds across all projects</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-100">
                    <x-icon name="wallet" class="h-4 w-4" />
                </span>
            </div>
            @if ($financialSummary)
                <dl class="space-y-3">
                    @foreach ([
                        ['label' => 'Total Income', 'value' => $financialSummary['income'], 'tone' => 'text-emerald-700'],
                        ['label' => 'Assistance Paid', 'value' => $financialSummary['paid_assistance'], 'tone' => 'text-slate-900'],
                        ['label' => 'Fund Balance', 'value' => $financialSummary['fund_balance'], 'tone' => 'text-slate-900'],
                        ['label' => 'Reserved Amount', 'value' => $financialSummary['awaiting_payment'], 'tone' => 'text-amber-700'],
                        ['label' => 'Available for Approvals', 'value' => $financialSummary['available_balance'], 'tone' => 'text-emerald-700'],
                    ] as $fundMetric)
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2.5 last:border-0 last:pb-0">
                            <dt class="text-xs text-slate-500">{{ $fundMetric['label'] }}</dt>
                            <dd @class(['whitespace-nowrap text-sm font-semibold tabular-nums', $fundMetric['tone']])>{{ $currency->format($fundMetric['value']) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <div class="mb-2 flex items-center justify-between gap-3 text-[11px]">
                        <span class="font-medium text-slate-600">Disbursed from income</span>
                        <span class="font-semibold tabular-nums text-slate-700">{{ number_format($spentPercentage, 1) }}%</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ $spentPercentage }}%"></div>
                    </div>
                </div>
            @else
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Financial totals are unavailable for this account.</p>
            @endif
        </article>

        <article class="surface-card min-w-0 p-5 sm:p-6 xl:col-span-6">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Monthly Inflow vs Outflow Trend</h3>
                    <p class="mt-1 text-xs text-slate-500">Verified donations, assistance disbursed, and cumulative projects</p>
                </div>
                <span class="rounded-full bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-200">Last 4 months · MMK</span>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pb-2 text-[11px] text-slate-600" aria-label="Chart legend">
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-600"></span>Inflow</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-400"></span>Outflow</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-3 bg-indigo-500"></span>Projects</span>
            </div>
            <div class="w-full overflow-hidden">
                <svg class="h-56 w-full" viewBox="0 0 640 260" role="img" aria-labelledby="financial-trend-title financial-trend-description">
                    <title id="financial-trend-title">Monthly income, assistance outflow, and project trend</title>
                    <desc id="financial-trend-description">Four monthly bars compare received donations and disbursed assistance. The line shows cumulative projects.</desc>
                    @foreach (range(0, 4) as $tick)
                        @php
                            $gridY = 210 - ($tick * 42.5);
                            $axisValue = $flowMaximum * ($tick / 4);
                        @endphp
                        <line x1="58" y1="{{ $gridY }}" x2="592" y2="{{ $gridY }}" stroke="#e8edf0" stroke-width="1" />
                        <text x="52" y="{{ $gridY + 3 }}" text-anchor="end" fill="#94a3b8" font-size="9">{{ $compactFlow($axisValue) }}</text>
                    @endforeach
                    <text x="8" y="18" fill="#94a3b8" font-size="9">MMK</text>
                    <text x="608" y="42" fill="#94a3b8" font-size="9">{{ $projectMaximum }}</text>
                    <text x="608" y="213" fill="#94a3b8" font-size="9">0</text>
                    @foreach ($trendMonths as $index => $month)
                        @php
                            $plotX = 90 + ($index * 165);
                            $incomeHeight = ((float) $month['income'] / $flowMaximum) * 180;
                            $outflowHeight = ((float) $month['outflow'] / $flowMaximum) * 180;
                        @endphp
                        <rect x="{{ $plotX - 25 }}" y="{{ 210 - $incomeHeight }}" width="22" height="{{ $incomeHeight }}" rx="3" fill="#16845f">
                            <title>{{ $month['label'] }} inflow: {{ $currency->format($month['income']) }}</title>
                        </rect>
                        <rect x="{{ $plotX + 3 }}" y="{{ 210 - $outflowHeight }}" width="22" height="{{ $outflowHeight }}" rx="3" fill="#f3bd4d">
                            <title>{{ $month['label'] }} outflow: {{ $currency->format($month['outflow']) }}</title>
                        </rect>
                        <text x="{{ $plotX }}" y="238" text-anchor="middle" fill="#64748b" font-size="10">{{ $month['label'] }}</text>
                    @endforeach
                    @if (count($trendPoints) > 1)
                        <polyline points="{{ $projectLinePoints }}" fill="none" stroke="#6366c9" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    @endif
                    @foreach ($trendPoints as $index => $point)
                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" fill="white" stroke="#6366c9" stroke-width="2">
                            <title>{{ $trendMonths[$index]['label'] }} projects: {{ $trendMonths[$index]['project_count'] }}</title>
                        </circle>
                    @endforeach
                </svg>
            </div>
        </article>

        <article class="surface-card min-w-0 p-5 sm:p-6 xl:col-span-3">
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-900">Role Distribution</h3>
                <p class="mt-1 text-xs text-slate-500">Users assigned to the top four roles</p>
            </div>
            <div class="flex items-center justify-center py-2">
                <div class="relative h-36 w-36 rounded-full"
                    role="img"
                    aria-label="{{ number_format($roleAssignments) }} role assignments across {{ $roleDistribution->count() }} roles"
                    style="background: conic-gradient({{ $roleGradient }})">
                    <div class="absolute inset-3 flex flex-col items-center justify-center rounded-full bg-white text-center">
                        <span class="text-2xl font-bold tabular-nums text-slate-900">{{ number_format($roleAssignments) }}</span>
                        <span class="mt-0.5 text-[10px] text-slate-500">assignments</span>
                    </div>
                </div>
            </div>
            <ul class="mt-3 space-y-2.5">
                @forelse ($roleDistribution as $role)
                    <li class="flex items-center gap-2.5 text-xs">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $role['color'] }}"></span>
                        <span class="min-w-0 flex-1 truncate text-slate-600">{{ $role['name'] }}</span>
                        <span class="font-semibold tabular-nums text-slate-800">{{ number_format($role['percent'], 1) }}%</span>
                    </li>
                @empty
                    <li class="py-2 text-center text-xs text-slate-500">No role assignments to display.</li>
                @endforelse
            </ul>
            @if ($canManageRoles && \Illuminate\Support\Facades\Route::has('role.roles.index'))
                <a href="{{ route('role.roles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 hover:text-emerald-950">
                    Manage roles
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            @endif
        </article>
    </section>

    <section class="grid min-w-0 gap-4 xl:grid-cols-12" aria-label="Platform activity">
        <article class="surface-card min-w-0 overflow-hidden xl:col-span-6">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold text-slate-900">System Overview &amp; Pending Applications</h3>
                <p class="mt-1 text-xs text-slate-500">Configuration health and incoming access requests</p>
            </div>
            <div class="grid divide-y divide-slate-100 md:grid-cols-2 md:divide-x md:divide-y-0">
                <div class="px-5 py-4 sm:px-6">
                    <h4 class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">System Overview</h4>
                    <dl class="divide-y divide-slate-100">
                        @foreach ($overviewItems as $item)
                            <div class="flex items-center justify-between gap-3 py-3">
                                <dt class="text-xs text-slate-600">{{ \Illuminate\Support\Str::headline($item['label']) }}</dt>
                                <dd @class([
                                    'text-xs font-semibold tabular-nums',
                                    'text-slate-900' => ! ($item['status'] ?? false),
                                    'inline-flex items-center gap-1.5 text-emerald-700' => $item['status'] ?? false,
                                ])>
                                    @if ($item['status'] ?? false)
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        {{ $item['value'] }}
                                    @else
                                        {{ number_format($item['value']) }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div class="px-5 py-4 sm:px-6">
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pending Applications</h4>
                        @if ($pendingApplicationCount > 0)
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">{{ number_format($pendingApplicationCount) }} new</span>
                        @endif
                    </div>
                    @forelse ($pendingApplications->take(3) as $application)
                        <div class="flex items-center gap-2.5 border-b border-slate-100 py-2.5 last:border-0">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-50 text-[11px] font-semibold text-amber-800">{{ strtoupper(substr($application->user->name ?: $application->user->email, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-medium text-slate-800">{{ $application->user->name ?: $application->user->email }}</p>
                                <p class="truncate text-[10px] text-slate-500">{{ \Illuminate\Support\Str::headline($application->requestedRole->name) }} · {{ $application->created_at?->diffForHumans() }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-50 px-2 py-1 text-[10px] font-medium text-amber-800">{{ $application->status?->label ?? 'Pending' }}</span>
                        </div>
                    @empty
                        <div class="flex min-h-32 flex-col items-center justify-center text-center">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                                <x-icon name="check-circle" class="h-4 w-4" />
                            </span>
                            <p class="mt-2 text-xs font-semibold text-slate-800">You're all caught up</p>
                            <p class="mt-1 text-[11px] text-slate-500">No access requests need review.</p>
                        </div>
                    @endforelse
                    @if ($canReviewRoleApplications && \Illuminate\Support\Facades\Route::has('role.role-applications.review'))
                        <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 hover:text-emerald-950">
                            Review applications
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    @endif
                </div>
            </div>
        </article>

        <article class="surface-card min-w-0 overflow-hidden xl:col-span-6">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Recent Registrations</h3>
                    <p class="mt-1 text-xs text-slate-500">Latest accounts added to the platform</p>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('role.users.index'))
                    <a href="{{ route('role.users.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-emerald-800 hover:text-emerald-950">
                        View all
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                @endif
            </div>
            <ul class="divide-y divide-slate-100 px-5 sm:px-6">
                @forelse ($recentUsers as $recentUser)
                    @php
                        $recentUserRole = $recentUser->roles->first();
                        $isVerified = $recentUser->email_verified_at !== null;
                    @endphp
                    <li class="flex min-w-0 items-center gap-3 py-3.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-100">
                            {{ strtoupper(substr($recentUser->name ?: $recentUser->email, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-slate-800">{{ $recentUser->name ?: $recentUser->email }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $recentUser->email }}</p>
                        </div>
                        <div class="hidden shrink-0 text-right sm:block">
                            <p class="max-w-32 truncate text-xs font-medium text-slate-700">{{ $recentUserRole ? \Illuminate\Support\Str::headline($recentUserRole->name) : 'User' }}</p>
                            <p class="mt-1 text-[10px] text-slate-500">{{ $recentUser->created_at?->diffForHumans() }}</p>
                        </div>
                        <span @class([
                            'hidden shrink-0 rounded-full px-2 py-1 text-[10px] font-medium sm:inline-flex',
                            'bg-emerald-50 text-emerald-800' => $isVerified,
                            'bg-amber-50 text-amber-800' => ! $isVerified,
                        ])>{{ $isVerified ? 'Verified' : 'Pending' }}</span>
                    </li>
                @empty
                    <li class="py-10 text-center text-sm text-slate-500">No registrations yet.</li>
                @endforelse
            </ul>
        </article>
    </section>

    @if (auth()->user()->can('viewAny', \App\Models\Category::class)
        || auth()->user()->can('viewAny', \App\Models\Project::class)
        || auth()->user()->can('create', \App\Models\Project::class))
        <section class="surface-card flex flex-col gap-4 border-emerald-100/80 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            aria-labelledby="project-quick-actions-heading">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-100">
                    <x-icon name="layers" class="h-5 w-5" />
                </span>
                <div>
                    <h3 id="project-quick-actions-heading" class="text-sm font-semibold text-slate-900">Project Management Quick Actions</h3>
                    <p class="mt-1 text-xs text-slate-500">Jump directly into categories and active initiatives.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 sm:justify-end">
                @can('viewAny', \App\Models\Category::class)
                    <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50/50">
                        <x-icon name="layers" class="h-4 w-4 text-slate-500" />
                        Categories
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs tabular-nums text-slate-600">{{ number_format($totalCategories) }}</span>
                    </a>
                @endcan
                @can('viewAny', \App\Models\Project::class)
                    <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50/50">
                        <x-icon name="layout-dashboard" class="h-4 w-4 text-slate-500" />
                        Projects
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs tabular-nums text-slate-600">{{ number_format($totalProjects) }}</span>
                    </a>
                @endcan
                @can('create', \App\Models\Project::class)
                    <a href="{{ route('role.projects.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-3.5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                        <x-icon name="plus" class="h-4 w-4" />
                        New Project
                    </a>
                @endcan
            </div>
        </section>
    @endif
</div>
@else
@php
    $cardsByLabel = collect($summaryCards)->keyBy('label');
    $dashboardCardLabels = ($activeRole?->name ?? null) === 'super-admin'
        ? ['Total users', 'Admin accounts', 'Active projects', 'Pending role applications']
        : ['Total projects', 'Active projects', 'Total users', 'Pending role applications'];
    $dashboardCards = collect($dashboardCardLabels)
        ->map(fn ($label) => $cardsByLabel->get($label))
        ->filter()
        ->values();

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
<section class="flex min-h-full flex-col gap-4 rounded-2xl bg-[#f4f7f5] p-4 sm:p-5">
    <section class="order-1 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key system totals">
        @foreach ($dashboardCards as $card)
            <article class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-800 tabular-nums">
                            {{ number_format($card['value']) }}
                        </p>
                        <p class="mt-1 text-[11px] text-slate-500">Current system total</p>
                    </div>
                    <span @class([
                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-full ring-1 ring-inset',
                        'bg-emerald-50 text-emerald-700 ring-emerald-100' => $card['tone'] === 'emerald',
                        'bg-sky-50 text-sky-700 ring-sky-100' => $card['tone'] === 'blue',
                        'bg-amber-50 text-amber-700 ring-amber-100' => $card['tone'] === 'amber',
                        'bg-violet-50 text-violet-700 ring-violet-100' => $card['tone'] === 'violet',
                    ])>
                        <x-icon :name="$card['icon']" class="h-4 w-4" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    @if ($financialSummary)
        <section class="order-5 surface-card p-5 sm:p-6" aria-labelledby="fund-summary-heading">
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
                    ['label' => 'Total Income', 'value' => $financialSummary['income'], 'tone' => 'emerald'],
                    ['label' => 'Assistance Paid', 'value' => $financialSummary['paid_assistance'], 'tone' => 'amber'],
                    ['label' => 'Fund Balance', 'value' => $financialSummary['fund_balance'], 'tone' => 'blue'],
                    ['label' => 'Reserved Amount', 'value' => $financialSummary['approved_assistance'], 'tone' => 'amber'],
                    ['label' => 'Available for Approvals', 'value' => $financialSummary['available_balance'], 'tone' => 'violet'],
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

    <section class="order-6 grid gap-4 xl:grid-cols-5" aria-label="Dashboard charts">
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
        <section class="order-4 surface-card flex flex-col gap-5 border-emerald-100/80 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6"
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

    <div class="order-2 grid gap-4 xl:grid-cols-12">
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
        'order-3 grid gap-4',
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
@endif
@endsection
