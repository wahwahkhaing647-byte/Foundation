@inject('currency', 'App\Services\CurrencyService')

@php
    $summary = $fundManagerDashboard['financial_summary'];
    $roleSlug = request()->route('roleSlug');
    $projectsUrl = route('role.projects.index', ['roleSlug' => $roleSlug]);
    $quickActionUrl = auth()->user()->can('create', \App\Models\Project::class)
        && \Illuminate\Support\Facades\Route::has('role.projects.create')
            ? route('role.projects.create', ['roleSlug' => $roleSlug])
            : $projectsUrl;
    $income = (float) ($summary['income'] ?? 0);
    $availablePercent = $income > 0
        ? min(100, max(0, round((float) ($summary['available_balance'] ?? 0) / $income * 100)))
        : 0;
    $activeRingPercent = (int) floor($fundManagerDashboard['active_percent']);
@endphp

<div class="-mx-4 -my-4 min-h-[calc(100vh-4.5rem)] space-y-4 bg-[#f4f7f5] p-4 sm:-mx-6 sm:-my-5 sm:p-5 lg:-mx-8 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900">Quick Overview</h2>
        <div class="flex flex-wrap items-center gap-2">
            @if ($fundManagerDashboard['can_view_projects'])
                <a href="{{ $quickActionUrl }}"
                    class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    <x-icon name="plus" class="h-4 w-4" />
                    Quick Action
                </a>
            @endif
            <button type="button"
                @click="window.print()"
                class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                <x-icon name="download" class="h-4 w-4" />
                Export Summary
            </button>
        </div>
    </div>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Quick overview metrics">
        @if ($fundManagerDashboard['can_view_projects'])
            <article class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-600">Total Projects</p>
                        <p class="mt-1 text-2xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums">
                            {{ number_format($fundManagerDashboard['total_projects']) }}
                        </p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-100">
                        <x-icon name="layout-dashboard" class="h-5 w-5" />
                    </span>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[10px]">
                    <span class="rounded-full bg-emerald-50 px-2 py-1 font-medium text-emerald-800">
                        {{ number_format($fundManagerDashboard['active_projects']) }} Active
                    </span>
                    <span class="rounded-full bg-amber-50 px-2 py-1 font-medium text-amber-800">
                        {{ number_format($fundManagerDashboard['pending_projects']) }} Pending
                    </span>
                    <span class="rounded-full bg-emerald-100/70 px-2 py-1 font-medium text-emerald-900">
                        +{{ number_format($fundManagerDashboard['new_projects_this_month']) }} new this month
                    </span>
                </div>
            </article>
        @endif

        @if ($fundManagerDashboard['can_view_projects'])
            <article class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-600">Active Projects</p>
                        <p class="mt-1 text-2xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums">
                            {{ number_format($fundManagerDashboard['active_projects']) }}
                        </p>
                        <p class="mt-2 text-[10px] text-slate-500">Current system total</p>
                    </div>
                    <div class="relative flex h-14 w-14 shrink-0 items-center justify-center rounded-full"
                        style="background: conic-gradient(#10b981 0% {{ $activeRingPercent }}%, #e2e8f0 {{ $activeRingPercent }}% 100%)"
                        role="img"
                        aria-label="{{ $activeRingPercent }} percent of projects are active">
                        <div class="flex h-11 w-11 flex-col items-center justify-center rounded-full bg-white">
                            <span class="text-xs font-bold leading-none text-emerald-800">{{ $activeRingPercent }}%</span>
                            <span class="mt-0.5 text-[8px] text-slate-500">active</span>
                        </div>
                    </div>
                </div>
            </article>
        @endif

        @if ($fundManagerDashboard['can_view_funds'])
            <article class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-600">Total Donations</p>
                        <p class="mt-1 whitespace-nowrap text-lg font-semibold leading-tight tracking-tight text-slate-900 tabular-nums">
                            {{ $currency->format($fundManagerDashboard['total_donations']) }}
                        </p>
                        <p class="mt-2 text-[10px] text-slate-500">
                            @if ($fundManagerDashboard['verified_payment_count'] !== null)
                                {{ number_format($fundManagerDashboard['verified_payment_count']) }}
                                {{ $fundManagerDashboard['verified_payment_count'] === 1 ? 'verified payment' : 'verified payments' }}
                            @else
                                Verified contributions
                            @endif
                        </p>
                    </div>
                    <svg class="h-11 w-10 shrink-0 text-emerald-500" viewBox="0 0 100 40" role="img" aria-label="Donation income trend for the last six months">
                        <polyline points="{{ $fundManagerDashboard['donation_trend_points'] }}"
                            fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </article>
        @endif

        @if ($fundManagerDashboard['can_view_funds'])
            <article class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-600">Assistance Approved</p>
                        <p class="mt-1 whitespace-nowrap text-lg font-semibold leading-tight tracking-tight text-slate-900 tabular-nums">
                            {{ $currency->format($fundManagerDashboard['assistance_approved']) }}
                        </p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <x-icon name="wallet" class="h-5 w-5" />
                    </span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                    <span class="block h-full rounded-full bg-emerald-500"
                        style="width: {{ $fundManagerDashboard['disbursed_percent'] }}%"></span>
                </div>
                <p class="mt-1 text-[10px] text-slate-500">
                    {{ $fundManagerDashboard['disbursed_percent'] }}% disbursed of total funds
                </p>
            </article>
        @endif
    </section>

    <div class="grid gap-3 xl:grid-cols-12">
        @if ($fundManagerDashboard['can_view_funds'] && $summary)
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] xl:col-span-5"
                aria-labelledby="fund-overview-heading">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h3 id="fund-overview-heading" class="text-sm font-semibold text-slate-900">Fund Overview</h3>
                    @if (auth()->user()->can('view payments') && \Illuminate\Support\Facades\Route::has('role.donations.index'))
                        <a href="{{ route('role.donations.index', ['roleSlug' => $roleSlug]) }}"
                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-800 hover:text-emerald-950">
                            Review Donations
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    @endif
                </div>
                @php
                    $fundCards = [
                        ['label' => 'Total Income', 'value' => $summary['income'], 'icon' => 'activity', 'tone' => 'emerald'],
                        ['label' => 'Assistance Paid', 'value' => $summary['paid_assistance'], 'icon' => 'coins', 'tone' => 'amber'],
                        ['label' => 'Fund Balance', 'value' => $summary['fund_balance'], 'icon' => 'wallet', 'tone' => 'cyan'],
                        ['label' => 'Available for Approvals', 'value' => $summary['available_balance'], 'icon' => 'activity', 'tone' => 'emerald'],
                        ['label' => 'Reserved Amount', 'value' => $summary['awaiting_payment'], 'icon' => 'clock-3', 'tone' => 'slate'],
                    ];
                @endphp
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($fundCards as $card)
                        <article @class([
                            'rounded-lg border p-2.5',
                            'border-emerald-100 bg-emerald-50/80' => $card['tone'] === 'emerald',
                            'border-amber-100 bg-amber-50/80' => $card['tone'] === 'amber',
                            'border-cyan-100 bg-cyan-50/80' => $card['tone'] === 'cyan',
                            'border-slate-200 bg-slate-50' => $card['tone'] === 'slate',
                        ])>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-600">{{ $card['label'] }}</dt>
                                <x-icon :name="$card['icon']" @class([
                                    'h-4 w-4 shrink-0',
                                    'text-emerald-700' => $card['tone'] === 'emerald',
                                    'text-amber-600' => $card['tone'] === 'amber',
                                    'text-cyan-700' => $card['tone'] === 'cyan',
                                    'text-slate-500' => $card['tone'] === 'slate',
                                ]) />
                            </div>
                            <dd class="mt-0.5 truncate text-sm font-bold leading-tight tabular-nums text-slate-900">
                                {{ $currency->format($card['value']) }}
                            </dd>
                            @if ($card['label'] === 'Available for Approvals')
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-200">
                                    <span class="block h-full rounded-full bg-emerald-500" style="width: {{ $availablePercent }}%"></span>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($fundManagerDashboard['can_view_projects'])
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] xl:col-span-3"
                aria-labelledby="project-status-heading">
                <h3 id="project-status-heading" class="text-sm font-semibold text-slate-900">Project Status &amp; Activity</h3>
                <div class="mt-3 flex flex-wrap items-center justify-center gap-4">
                    <div class="relative flex h-32 w-32 shrink-0 items-center justify-center rounded-full"
                        style="background: {{ $fundManagerDashboard['project_status_gradient'] }}"
                        role="img"
                        aria-label="{{ $fundManagerDashboard['total_projects'] }} projects by status">
                        <div class="flex h-24 w-24 flex-col items-center justify-center rounded-full bg-white">
                            <span class="text-2xl font-semibold leading-none tabular-nums text-slate-900">
                                {{ number_format($fundManagerDashboard['total_projects']) }}
                            </span>
                            <span class="mt-1 text-[9px] font-medium uppercase tracking-wide text-slate-500">Projects</span>
                        </div>
                    </div>
                    <dl class="min-w-32 flex-1 space-y-2">
                        @forelse ($fundManagerDashboard['project_statuses'] as $status)
                            <div class="flex items-center gap-2 text-[11px]">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $status['color'] }}"></span>
                                <dt class="min-w-0 truncate text-slate-600">{{ $status['count'] }} {{ $status['label'] }}</dt>
                                <dd class="ml-auto font-semibold tabular-nums text-slate-800">{{ number_format($status['percent'], 1) }}%</dd>
                            </div>
                        @empty
                            <div class="text-xs text-slate-500"><dt>No projects yet.</dt></div>
                        @endforelse
                    </dl>
                </div>
            </section>
        @endif

        @if ($fundManagerDashboard['quick_stats'] !== [])
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] xl:col-span-4"
                aria-labelledby="quick-stats-heading">
                <h3 id="quick-stats-heading" class="text-sm font-semibold text-slate-900">System Activity &amp; Quick Stats</h3>
                <div class="mt-3 space-y-3">
                    @foreach ($fundManagerDashboard['quick_stats'] as $metric)
                        <div>
                            <div class="mb-1 flex items-center justify-between gap-3 text-[11px]">
                                <span class="truncate text-slate-700">{{ $metric['label'] }}</span>
                                <span class="font-semibold tabular-nums text-slate-900">{{ $metric['percent'] }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <span class="block h-full rounded-full {{ $metric['color'] }}"
                                    style="width: {{ $metric['percent'] }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @if ($fundManagerDashboard['can_view_projects'])
        <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/[0.03]"
            aria-labelledby="live-initiatives-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5">
                <h3 id="live-initiatives-heading" class="text-sm font-semibold text-slate-900">Project Management &amp; Live Initiatives</h3>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($fundManagerDashboard['can_view_categories'] && \Illuminate\Support\Facades\Route::has('role.categories.index'))
                        <a href="{{ route('role.categories.index', ['roleSlug' => $roleSlug]) }}"
                            class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50">
                            Manage Categories
                        </a>
                    @endif
                    <a href="{{ $projectsUrl }}"
                        class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50">
                        All Projects
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[42rem] text-left">
                    <thead class="sr-only">
                        <tr>
                            <th scope="col">Project</th>
                            @if ($fundManagerDashboard['can_view_funds'])
                                <th scope="col">Verified donations</th>
                            @endif
                            @if ($fundManagerDashboard['can_view_donations'])
                                <th scope="col">Donation count</th>
                            @endif
                            @if ($fundManagerDashboard['can_view_assistance'])
                                <th scope="col">Assistance applications</th>
                            @endif
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($fundManagerDashboard['project_initiatives'] as $project)
                            <tr class="transition-colors hover:bg-emerald-50/30">
                                <th scope="row" class="min-w-[14rem] px-4 py-2.5 text-left text-[11px] font-medium text-slate-800">
                                    <span class="block truncate">{{ $project['name'] }}</span>
                                </th>
                                @if ($fundManagerDashboard['can_view_funds'])
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] font-medium tabular-nums text-slate-700">
                                        {{ $currency->format($project['donation_amount'] ?? 0) }}
                                    </td>
                                @endif
                                @if ($fundManagerDashboard['can_view_donations'])
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] text-slate-600">
                                        @if ($project['donation_count'] !== null)
                                            {{ number_format($project['donation_count']) }}
                                            {{ $project['donation_count'] === 1 ? 'donation' : 'donations' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                                @if ($fundManagerDashboard['can_view_assistance'])
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] text-slate-600">
                                        @if ($project['application_count'] !== null)
                                            {{ number_format($project['application_count']) }}
                                            {{ $project['application_count'] === 1 ? 'application' : 'applications' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                                <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-1 text-[9px] font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $project['status_key'] === 'active',
                                        'bg-amber-100 text-amber-800' => $project['status_key'] === 'pending',
                                        'bg-slate-100 text-slate-700' => ! in_array($project['status_key'], ['active', 'pending'], true),
                                    ])>
                                        {{ $project['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500">No projects are available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
