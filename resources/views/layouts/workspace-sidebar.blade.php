<div
    x-cloak
    x-show="sidebarOpen"
    class="fixed inset-0 z-30 bg-slate-950/40 lg:hidden"
    @click="sidebarOpen = false"
    aria-hidden="true"
></div>

<aside
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-[#123f35] text-white shadow-xl transition-transform duration-200 lg:translate-x-0"
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }"
    aria-label="Workspace navigation"
>
    <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="flex min-h-[4.5rem] items-center gap-3 border-b border-white/10 px-5">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-emerald-100">
            <x-icon name="layers" class="h-5 w-5" />
        </span>
        <span class="leading-tight">
            <span class="block text-xs font-bold tracking-[0.12em]">FOUNDATION</span>
            <span class="mt-1 block text-[9px] font-medium uppercase tracking-[0.14em] text-emerald-100/70">Assistance System</span>
        </span>
    </a>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Workspace menu">
        <p class="mb-2 px-3 text-[9px] font-semibold uppercase tracking-[0.16em] text-emerald-100/60">
            {{ \Illuminate\Support\Str::headline($activeRole->name ?? 'Workspace') }} Menu
        </p>

        <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
            @class([
                'flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                'bg-emerald-100 text-[#123f35]' => request()->routeIs('role.dashboard'),
                'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.dashboard'),
            ])>
            <x-icon name="layout-dashboard" class="h-4 w-4 shrink-0" />
            <span>Dashboard</span>
        </a>

        @if (auth()->user()->can('viewAny', \App\Models\Category::class) || auth()->user()->can('viewAny', \App\Models\Project::class))
            <div
                x-data="{ open: {{ request()->routeIs('role.categories.*', 'role.projects.*') ? 'true' : 'false' }} }"
                class="space-y-1"
            >
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open"
                    aria-controls="project-management-menu"
                    @class([
                        'flex min-h-10 w-full items-center justify-between gap-3 rounded-lg px-3 text-left text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                        'bg-white/10 text-white' => request()->routeIs('role.categories.*', 'role.projects.*'),
                        'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.categories.*', 'role.projects.*'),
                    ])
                >
                    <span class="flex items-center gap-3">
                        <x-icon name="layers" class="h-4 w-4 shrink-0" />
                        <span>Project Management</span>
                    </span>
                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform" x-bind:class="{ 'rotate-180': open }" />
                </button>
                <div id="project-management-menu" x-cloak x-show="open" x-transition class="ml-3 space-y-1 border-l border-white/10 pl-3">
                    @can('viewAny', \App\Models\Category::class)
                        <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            @class([
                                'flex min-h-9 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.categories.*'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.categories.*'),
                            ])>
                            Categories
                        </a>
                    @endcan
                    @can('viewAny', \App\Models\Project::class)
                        <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            @class([
                                'flex min-h-9 items-center rounded-lg px-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                                'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.projects.*'),
                                'text-emerald-50/75 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.projects.*'),
                            ])>
                            Projects
                        </a>
                    @endcan
                </div>
            </div>
        @endif

        @if (auth()->user()->can('review role applications') && \Illuminate\Support\Facades\Route::has('role.role-applications.review'))
            <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}"
                @class([
                    'flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                    'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.role-applications.*'),
                    'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.role-applications.*'),
                ])>
                <x-icon name="clock-3" class="h-4 w-4 shrink-0" />
                <span>Role Applications</span>
            </a>
        @endif

        @if (auth()->user()->can('manage users') && \Illuminate\Support\Facades\Route::has('role.users.index'))
            <a href="{{ route('role.users.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                @class([
                    'flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                    'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.users.*'),
                    'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.users.*'),
                ])>
                <x-icon name="users" class="h-4 w-4 shrink-0" />
                <span>User Management</span>
            </a>
        @endif

        @if (auth()->user()->can('manage roles') && \Illuminate\Support\Facades\Route::has('role.roles.index'))
            <a href="{{ route('role.roles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                @class([
                    'flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                    'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.roles.*'),
                    'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.roles.*'),
                ])>
                <x-icon name="shield" class="h-4 w-4 shrink-0" />
                <span>Role Management</span>
            </a>
        @endif

        @if (auth()->user()->can('manage permissions') && \Illuminate\Support\Facades\Route::has('role.permissions.index'))
            <a href="{{ route('role.permissions.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                @class([
                    'flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200',
                    'bg-emerald-100 font-semibold text-[#123f35]' => request()->routeIs('role.permissions.*'),
                    'text-emerald-50/80 hover:bg-white/10 hover:text-white' => ! request()->routeIs('role.permissions.*'),
                ])>
                <x-icon name="key-round" class="h-4 w-4 shrink-0" />
                <span>Permission Management</span>
            </a>
        @endif
    </nav>

    <div class="border-t border-white/10 p-4">
        <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
            class="flex items-center gap-3 rounded-lg px-2 py-2 transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-[#123f35]">
                {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
            </span>
            <span class="min-w-0">
                <span class="block truncate text-xs font-semibold">{{ auth()->user()->name ?: auth()->user()->email }}</span>
                <span class="mt-0.5 block truncate text-[10px] text-emerald-100/65">{{ \Illuminate\Support\Str::headline($activeRole->name ?? 'Administrator') }}</span>
            </span>
        </a>
    </div>
</aside>
