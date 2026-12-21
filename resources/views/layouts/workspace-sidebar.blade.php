@php
    $sidebarUser = auth()->user();
    $canViewFundOverview = $sidebarUser->can('view funds')
        && \Illuminate\Support\Facades\Route::has('role.fund-overview');
    $canViewDonations = ($sidebarUser->can('view donations') || $sidebarUser->can('view payments'))
        && \Illuminate\Support\Facades\Route::has('role.donations.index');
    $canVerifyPayments = $canViewDonations
        && $sidebarUser->can('verify payments')
        && \Illuminate\Support\Facades\Route::has('role.donations.payments.verification');
    $canManageDisbursements = $sidebarUser->can('manage disbursements')
        && \Illuminate\Support\Facades\Route::has('role.financial-assistance-applications.disbursements.index');
    $canViewFinancialReports = $sidebarUser->can('view reports')
        && \Illuminate\Support\Facades\Route::has('role.reports.financial');
    $showFundManagement = $canViewFundOverview
        || $canViewDonations
        || $canVerifyPayments
        || $canManageDisbursements
        || $canViewFinancialReports;
    $canViewAssistanceApplications = (
        $sidebarUser->can('view assistance applications')
        || $sidebarUser->can('review assistance applications')
    )
        && \Illuminate\Support\Facades\Route::has('role.financial-assistance-applications.review');
    $isFundOverviewActive = request()->routeIs('role.fund-overview');
    $isPaymentVerificationActive = request()->routeIs(
        'role.donations.payments.verification',
        'role.donations.payments.review'
    );
    $isDisbursementsActive = $canManageDisbursements
        && request()->routeIs('role.financial-assistance-applications.disbursements.*');
    $isFinancialReportsActive = request()->routeIs('role.reports.financial*');
    $isFundManagementActive = $isFundOverviewActive
        || $isPaymentVerificationActive
        || (request()->routeIs('role.donations.*') && ! $isPaymentVerificationActive)
        || $isDisbursementsActive
        || ($canViewFinancialReports && $isFinancialReportsActive);
    $isAssistanceApplicationsActive = $canViewAssistanceApplications
        && request()->routeIs('role.financial-assistance-applications.*')
        && ! $isDisbursementsActive;
@endphp

<div
    x-cloak
    x-show="sidebarOpen"
    class="fixed inset-0 z-30 bg-slate-950/40 lg:hidden"
    @click="sidebarOpen = false"
    aria-hidden="true"
></div>

<aside
    id="workspace-sidebar"
    class="workspace-sidebar fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-[#123f35] text-white shadow-xl transition-[width,transform] duration-200 lg:translate-x-0"
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen, 'workspace-sidebar-collapsed': sidebarCollapsed, 'workspace-sidebar-expanded': !sidebarCollapsed }"
    aria-label="Workspace navigation"
>
    <div class="flex min-h-[4.5rem] items-center justify-between gap-2 border-b border-white/10 px-3">
        <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="flex min-w-0 items-center gap-3">
            <span title="Foundation Assistance System" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-emerald-100">
                <x-icon name="layers" class="h-5 w-5" />
            </span>
            <span x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-brand-copy min-w-0 leading-tight">
                <span class="block text-xs font-bold tracking-[0.12em]">FOUNDATION</span>
                <span class="mt-1 block text-[9px] font-medium uppercase tracking-[0.14em] text-emerald-100/70">Assistance System</span>
            </span>
        </a>
        <button
            type="button"
            class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg text-emerald-100 transition hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200 lg:inline-flex"
            @click="sidebarCollapsed = !sidebarCollapsed; localStorage.setItem('workspace-sidebar-collapsed', sidebarCollapsed ? 'true' : 'false')"
            :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            :aria-expanded="(!sidebarCollapsed).toString()"
            aria-controls="workspace-sidebar-menu"
            :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        >
            <x-icon name="panel-left" class="h-4 w-4" />
        </button>
    </div>

    <nav id="workspace-sidebar-menu" class="flex-1 space-y-0.5 overflow-x-hidden overflow-y-auto px-3 py-3" aria-label="Workspace menu">
        <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-menu-label mb-1 px-3 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/60">
            {{ \Illuminate\Support\Str::headline($activeRole->name ?? 'Workspace') }} Menu
        </p>

        @if ($availableRoles->count() > 1)
            <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-section-label mb-1 px-3 pt-1 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/55">Switch workspace</p>
            @foreach ($availableRoles as $availableRole)
                <form method="POST" action="{{ route('active-role.update') }}">
                    @csrf
                    <input type="hidden" name="role_id" value="{{ $availableRole->id }}">
                    <button type="submit"
                        title="{{ \Illuminate\Support\Str::headline($availableRole->name) }} workspace"
                        @class([
                            'flex min-h-9 w-full items-center gap-3 rounded-lg px-3 text-left text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                            'bg-emerald-100 font-semibold text-[#123f35]' => $activeRole?->is($availableRole),
                            'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! $activeRole?->is($availableRole),
                        ])>
                        <x-icon name="layers" class="h-4 w-4 shrink-0" />
                        <span x-cloak x-show="!sidebarCollapsed">{{ \Illuminate\Support\Str::headline($availableRole->name) }}</span>
                    </button>
                </form>
            @endforeach
        @endif

        <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-section-label mb-1 px-3 pt-1 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/55">Overview</p>
        <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
            title="Dashboard"
            @class([
                'flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                'bg-emerald-100 text-[#123f35]' => request()->routeIs('role.dashboard') && ! $isFundOverviewActive,
                'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.dashboard') || $isFundOverviewActive,
            ])>
            <x-icon name="layout-dashboard" class="h-4 w-4 shrink-0" />
            <span x-cloak x-show="!sidebarCollapsed" title="Dashboard">Dashboard</span>
        </a>

        @if (auth()->user()->can('viewAny', \App\Models\Category::class) || auth()->user()->can('viewAny', \App\Models\Project::class))
            <div
                x-data="{ open: {{ request()->routeIs('role.categories.*', 'role.projects.*') ? 'true' : 'false' }} }"
                class="space-y-0.5"
            >
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open"
                    aria-label="Project Management"
                    aria-controls="project-management-menu"
                    title="Project Management"
                    @class([
                        'flex min-h-9 w-full items-center justify-between gap-3 rounded-lg px-3 text-left text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-white/10 text-white' => request()->routeIs('role.categories.*', 'role.projects.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.categories.*', 'role.projects.*'),
                    ])
                >
                    <span class="flex items-center gap-3">
                        <x-icon name="layers" class="h-4 w-4 shrink-0" />
                        <span x-cloak x-show="!sidebarCollapsed" title="Project Management">Project Management</span>
                    </span>
                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform" x-bind:class="{ 'rotate-180': open }" />
                </button>
                <div id="project-management-menu" x-cloak x-show="open && !sidebarCollapsed" x-transition class="ml-3 space-y-0.5 border-l border-white/10 pl-3">
                    @can('viewAny', \App\Models\Category::class)
                        <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Categories"
                            @class([
                                'flex min-h-8 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.categories.*'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.categories.*'),
                            ])>Categories</a>
                    @endcan
                    @can('viewAny', \App\Models\Project::class)
                        <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Projects"
                            @class([
                                'flex min-h-8 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.projects.*'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.projects.*'),
                            ])>Projects</a>
                    @endcan
                </div>
            </div>
        @endif

        @if ($showFundManagement)
            <div
                x-data="{ open: {{ $isFundManagementActive ? 'true' : 'false' }} }"
                class="space-y-0.5"
            >
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open"
                    aria-label="Fund Management"
                    aria-controls="fund-management-menu"
                    title="Fund Management"
                    @class([
                        'mt-2 flex min-h-9 w-full items-center justify-between gap-3 rounded-lg border-t border-white/10 px-3 pt-2 text-left text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-white/10 text-white' => $isFundManagementActive,
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! $isFundManagementActive,
                    ])
                >
                    <span class="flex items-center gap-3">
                        <x-icon name="wallet" class="h-4 w-4 shrink-0" />
                        <span x-cloak x-show="!sidebarCollapsed" title="Fund Management">Fund Management</span>
                    </span>
                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform" x-bind:class="{ 'rotate-180': open }" />
                </button>
                <div id="fund-management-menu" x-cloak x-show="open && !sidebarCollapsed" x-transition class="ml-3 space-y-0.5 border-l border-white/10 pl-3">
                    @if ($canViewFundOverview)
                        <a href="{{ route('role.fund-overview', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Fund Overview"
                            @class([
                                'flex min-h-8 items-center gap-2 rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => $isFundOverviewActive,
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! $isFundOverviewActive,
                            ])>
                            <x-icon name="layout-dashboard" class="h-4 w-4 shrink-0" />
                            <span>Fund Overview</span>
                        </a>
                    @endif
                    @if ($canViewDonations)
                        <a href="{{ route('role.donations.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Donations"
                            @class([
                                'flex min-h-8 items-center gap-2 rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.donations.*') && ! $isPaymentVerificationActive,
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.donations.*') || $isPaymentVerificationActive,
                            ])>
                            <x-icon name="coins" class="h-4 w-4 shrink-0" />
                            <span>Donations</span>
                        </a>
                    @endif
                    @if ($canVerifyPayments)
                        <a href="{{ route('role.donations.payments.verification', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Payment Verification"
                            @class([
                                'flex min-h-8 items-center gap-2 rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => $isPaymentVerificationActive,
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! $isPaymentVerificationActive,
                            ])>
                            <x-icon name="shield" class="h-4 w-4 shrink-0" />
                            <span>Payment Verification</span>
                        </a>
                    @endif
                    @if ($canManageDisbursements)
                        <a href="{{ route('role.financial-assistance-applications.disbursements.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Disbursements"
                            @class([
                                'flex min-h-8 items-center gap-2 rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => $isDisbursementsActive,
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! $isDisbursementsActive,
                            ])>
                            <x-icon name="wallet" class="h-4 w-4 shrink-0" />
                            <span>Disbursements</span>
                        </a>
                    @endif
                    @if ($canViewFinancialReports)
                        <a href="{{ route('role.reports.financial', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Financial Reports"
                            @class([
                                'flex min-h-8 items-center gap-2 rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => $isFinancialReportsActive,
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! $isFinancialReportsActive,
                            ])>
                            <x-icon name="file-text" class="h-4 w-4 shrink-0" />
                            <span>Financial Reports</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        @if ($canViewAssistanceApplications)
            <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-section-label mb-1 mt-2 border-t border-white/10 px-3 pt-2 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/55">Assistance</p>
            <a href="{{ route('role.financial-assistance-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}"
                title="Assistance Applications"
                @class([
                    'flex min-h-9 items-center gap-3 rounded-lg px-3 text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                    'bg-emerald-100 font-semibold text-[#123f35]' => $isAssistanceApplicationsActive,
                    'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! $isAssistanceApplicationsActive,
                ])>
                <x-icon name="users-round" class="h-4 w-4 shrink-0" />
                <span x-cloak x-show="!sidebarCollapsed" title="Assistance Applications">Assistance Applications</span>
            </a>
        @endif

        @if ((auth()->user()->can('review role applications') && \Illuminate\Support\Facades\Route::has('role.role-applications.review'))
            || (auth()->user()->can('manage users') && \Illuminate\Support\Facades\Route::has('role.users.index'))
            || (auth()->user()->can('manage roles') && \Illuminate\Support\Facades\Route::has('role.roles.index'))
            || (auth()->user()->can('manage permissions') && \Illuminate\Support\Facades\Route::has('role.permissions.index')))
            <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-section-label mb-1 mt-2 border-t border-white/10 px-3 pt-2 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/55">User &amp; Role Management</p>
            @if (auth()->user()->can('review role applications') && \Illuminate\Support\Facades\Route::has('role.role-applications.review'))
                <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}"
                    title="Role Applications"
                    @class([
                        'flex min-h-9 items-center gap-3 rounded-lg px-3 text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.role-applications.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.role-applications.*'),
                    ])>
                    <x-icon name="clock-3" class="h-4 w-4 shrink-0" />
                    <span x-cloak x-show="!sidebarCollapsed" title="Role Applications">Role Applications</span>
                </a>
            @endif
            @if (auth()->user()->can('manage users') && \Illuminate\Support\Facades\Route::has('role.users.index'))
                <a href="{{ route('role.users.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    title="User Management"
                    @class([
                        'flex min-h-9 items-center gap-3 rounded-lg px-3 text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.users.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.users.*'),
                    ])>
                    <x-icon name="users" class="h-4 w-4 shrink-0" />
                    <span x-cloak x-show="!sidebarCollapsed" title="User Management">User Management</span>
                </a>
            @endif
            @if (auth()->user()->can('manage roles') && \Illuminate\Support\Facades\Route::has('role.roles.index'))
                <a href="{{ route('role.roles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    title="Role Management"
                    @class([
                        'flex min-h-9 items-center gap-3 rounded-lg px-3 text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.roles.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.roles.*'),
                    ])>
                    <x-icon name="shield" class="h-4 w-4 shrink-0" />
                    <span x-cloak x-show="!sidebarCollapsed" title="Role Management">Role Management</span>
                </a>
            @endif
            @if (auth()->user()->can('manage permissions') && \Illuminate\Support\Facades\Route::has('role.permissions.index'))
                <a href="{{ route('role.permissions.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    title="Permission Management"
                    @class([
                        'flex min-h-9 items-center gap-3 rounded-lg px-3 text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.permissions.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.permissions.*'),
                    ])>
                    <x-icon name="key-round" class="h-4 w-4 shrink-0" />
                    <span x-cloak x-show="!sidebarCollapsed" title="Permission Management">Permission Management</span>
                </a>
            @endif
        @endif

        @can('viewAny', \App\Models\ContactMessage::class)
            @if (\Illuminate\Support\Facades\Route::has('role.contact-messages.index'))
                <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-section-label mb-1 mt-2 border-t border-white/10 px-3 pt-2 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/55">Communications</p>
                <a href="{{ route('role.contact-messages.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    title="Contact Messages"
                    @class([
                        'flex min-h-9 items-center gap-3 rounded-lg px-3 text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.contact-messages.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.contact-messages.*'),
                    ])>
                    <x-icon name="mail" class="h-4 w-4 shrink-0" />
                    <span x-cloak x-show="!sidebarCollapsed" title="Contact Messages">Contact Messages</span>
                </a>
            @endif
        @endcan

        @if (auth()->user()->can('view reports')
            || auth()->user()->can('view donation reports')
            || auth()->user()->can('view assistance reports'))
            <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-section-label mb-1 mt-2 border-t border-white/10 px-3 pt-2 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/55">Reporting</p>
            <div x-data="{ open: {{ request()->routeIs('role.reports.*') ? 'true' : 'false' }} }" class="space-y-0.5">
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open"
                    aria-label="Reports"
                    aria-controls="reports-menu"
                    title="Reports"
                    @class([
                        'flex min-h-9 w-full items-center justify-between gap-3 rounded-lg px-3 text-left text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-white/10 text-white' => request()->routeIs('role.reports.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.reports.*'),
                    ])
                >
                    <span class="flex items-center gap-3">
                        <x-icon name="file-text" class="h-4 w-4 shrink-0" />
                        <span x-cloak x-show="!sidebarCollapsed" title="Reports">Reports</span>
                    </span>
                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform" x-bind:class="{ 'rotate-180': open }" />
                </button>
                <div id="reports-menu" x-cloak x-show="open && !sidebarCollapsed" x-transition class="ml-3 space-y-0.5 border-l border-white/10 pl-3">
                    @if (! $canViewFinancialReports)
                    @can('view reports')
                        <a href="{{ route('role.reports.financial', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Financial Report"
                            @class([
                                'flex min-h-8 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.reports.financial'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.reports.financial'),
                            ])>Financial Report</a>
                    @endcan
                    @endif
                    @can('view donation reports')
                        <a href="{{ route('role.reports.donations', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Donation Report"
                            @class([
                                'flex min-h-8 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.reports.donations'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.reports.donations'),
                            ])>Donation Report</a>
                    @endcan
                    @can('view assistance reports')
                        <a href="{{ route('role.reports.assistance', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Financial Assistance Report"
                            @class([
                                'flex min-h-8 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.reports.assistance'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.reports.assistance'),
                            ])>Financial Assistance Report</a>
                    @endcan
                    @can('view reports')
                        <a href="{{ route('role.reports.projects', ['roleSlug' => request()->route('roleSlug')]) }}"
                            title="Project Report"
                            @class([
                                'flex min-h-8 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.reports.projects'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.reports.projects'),
                            ])>Project Report</a>
                    @endcan
                </div>
            </div>
        @endif

        @can('view activity logs')
            <p x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-section-label mb-1 mt-2 border-t border-white/10 px-3 pt-2 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/55">System Monitoring</p>
            <a href="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                title="Activity History"
                @class([
                    'flex min-h-9 items-center gap-3 rounded-lg px-3 text-[13px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                    'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.activity-logs.*'),
                    'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.activity-logs.*'),
                ])>
                <x-icon name="clock-3" class="h-4 w-4 shrink-0" />
                <span x-cloak x-show="!sidebarCollapsed" title="Activity History">Activity History</span>
            </a>
        @endcan
    </nav>

    <div class="border-t border-white/10 p-4">
        <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
            title="Profile settings"
            aria-label="Profile settings"
            class="flex items-center gap-3 rounded-lg px-2 py-2 transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-emerald-100 text-xs font-bold text-[#123f35]">
                @if ($layoutProfileImage)
                    <img src="{{ route('profile.image', ['user' => $layoutUser]) }}?v={{ $layoutProfileImageVersion }}"
                        alt="" class="h-full w-full object-cover">
                @else
                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                @endif
            </span>
            <span x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-profile-copy min-w-0">
                <span class="block truncate text-xs font-semibold">{{ auth()->user()->name ?: auth()->user()->email }}</span>
                <span class="mt-0.5 block truncate text-[10px] text-emerald-100/65">{{ \Illuminate\Support\Str::headline($activeRole->name ?? 'Administrator') }}</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit"
                title="Logout"
                aria-label="Logout"
                class="workspace-sidebar-logout flex min-h-10 w-full items-center gap-3 rounded-lg px-2 text-left text-[13px] font-medium text-emerald-50/80 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200">
                <x-icon name="log-out" class="h-4 w-4 shrink-0" />
                <span x-cloak x-show="!sidebarCollapsed" class="workspace-sidebar-footer-label">Logout</span>
            </button>
        </form>
    </div>
</aside>
