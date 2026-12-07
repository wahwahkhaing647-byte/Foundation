@extends('layouts.app')

@section('title', \Illuminate\Support\Str::headline($activeRole->name ?? 'Admin') . ' Dashboard')
@section('description', 'System-wide overview and administrative control.')

@section('content')
<section class="min-h-full space-y-6 rounded-xl bg-white p-4 sm:p-6" aria-labelledby="dashboard-overview-heading">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
            <h2 id="dashboard-overview-heading" class="mt-1 text-xl font-semibold tracking-tight text-slate-800">
                Welcome back, {{ auth()->user()->first_name ?: auth()->user()->name }}
            </h2>
            <p class="mt-1 text-xs font-medium text-emerald-800">
                Active role: {{ \Illuminate\Support\Str::headline($activeRole->name ?? 'Administrator') }}
            </p>
        </div>
        @if ($canManageUsers && \Illuminate\Support\Facades\Route::has('role.users.index'))
            <a href="{{ route('role.users.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#1f6b54] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#185642] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                <x-icon name="users" class="h-4 w-4" />
                Manage users
            </a>
        @endif
    </div>

    @if (auth()->user()->can('viewAny', \App\Models\Category::class)
        || auth()->user()->can('viewAny', \App\Models\Project::class)
        || auth()->user()->can('create', \App\Models\Project::class))
        <section class="flex flex-col gap-4 rounded-xl border border-emerald-100 bg-white p-5 shadow-sm shadow-slate-900/[0.03] sm:flex-row sm:items-center sm:justify-between sm:px-6"
            aria-labelledby="project-management-heading">
            <div>
                <h2 id="project-management-heading" class="text-sm font-semibold text-slate-800">Project Management</h2>
                <p class="mt-1 text-xs text-slate-500">Manage categories and projects using the configured statuses and availability options.</p>
            </div>
            <div class="flex flex-wrap gap-2">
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

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($summaryCards as $card)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-800">{{ number_format($card['value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">Current system total</p>
                    </div>
                    <span @class([
                        'flex h-10 w-10 items-center justify-center rounded-full',
                        'bg-emerald-50 text-emerald-700' => $card['tone'] === 'emerald',
                        'bg-sky-50 text-sky-700' => $card['tone'] === 'blue',
                        'bg-amber-50 text-amber-700' => $card['tone'] === 'amber',
                        'bg-violet-50 text-violet-700' => $card['tone'] === 'violet',
                    ])>
                        <x-icon :name="$card['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(18rem,0.9fr)]">
        @if ($canReviewRoleApplications)
            <section class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]"
                aria-labelledby="pending-applications-heading">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="pending-applications-heading" class="text-sm font-semibold text-slate-800">Pending Admin Applications</h2>
                        <p class="mt-1 text-xs text-slate-500">Role requests waiting for an administrator's review</p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('role.role-applications.review'))
                        <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="shrink-0 text-xs font-semibold text-emerald-700 hover:text-emerald-800">
                            View all
                        </a>
                    @endif
                </div>

                @if ($pendingApplications->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[42rem] text-left">
                            <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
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
                                    <tr id="application-{{ $application->id }}" class="transition-colors hover:bg-emerald-50/30">
                                        <td class="px-5 py-3.5 sm:px-6">
                                            <p class="text-sm font-medium text-slate-800">{{ $application->user->name ?: $application->user->email }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500">{{ $application->user->email }}</p>
                                        </td>
                                        <td class="px-4 py-3.5 text-sm text-slate-600">{{ \Illuminate\Support\Str::headline($application->requestedRole->name) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-sm text-slate-500">{{ $application->created_at?->format('M j, Y') }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                                {{ $application->status?->label ?? 'Pending' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right sm:px-6">
                                            @if (\Illuminate\Support\Facades\Route::has('role.role-applications.review'))
                                                <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug')]) }}#application-{{ $application->id }}"
                                                    class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                                                    Review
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
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                            <x-icon name="check-circle" class="h-5 w-5" />
                        </span>
                        <h3 class="mt-3 text-sm font-semibold text-slate-800">No pending applications</h3>
                        <p class="mt-1 text-sm text-slate-500">New role requests will appear here for review.</p>
                    </div>
                @endif
            </section>
        @endif

        @if ($canManageRoles)
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03]" aria-labelledby="role-overview-heading">
                <div class="mb-4">
                    <h2 id="role-overview-heading" class="text-sm font-semibold text-slate-800">Role Overview</h2>
                    <p class="mt-1 text-xs text-slate-500">Assigned users across system roles</p>
                </div>
                <div class="space-y-2.5">
                    @forelse ($roleOverview as $role)
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800">
                                    <x-icon name="shield" class="h-4 w-4" />
                                </span>
                                <span class="truncate text-sm font-medium text-slate-700">{{ \Illuminate\Support\Str::headline($role->name) }}</span>
                            </div>
                            <span class="shrink-0 text-sm font-semibold tabular-nums text-slate-700">{{ number_format($role->users_count) }}</span>
                        </div>
                    @empty
                        <p class="rounded-lg bg-slate-50 px-3 py-6 text-center text-sm text-slate-500">No roles are configured.</p>
                    @endforelse
                </div>
                @if (\Illuminate\Support\Facades\Route::has('role.roles.index'))
                    <a href="{{ route('role.roles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="mt-4 inline-flex text-xs font-semibold text-emerald-700 hover:text-emerald-800">
                        Manage roles and permissions
                    </a>
                @endif
            </section>
        @endif
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]" aria-labelledby="system-overview-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="system-overview-heading" class="text-sm font-semibold text-slate-800">System Overview</h2>
                <p class="mt-1 text-xs text-slate-500">Live totals from the modules currently configured</p>
            </div>
            <dl class="divide-y divide-slate-100 px-5 sm:px-6">
                @forelse ($systemOverview as $item)
                    <div class="flex items-center justify-between gap-4 py-4">
                        <dt class="text-sm text-slate-600">{{ $item['label'] }}</dt>
                        <dd class="text-sm font-semibold tabular-nums text-slate-800">{{ number_format($item['value']) }}</dd>
                    </div>
                @empty
                    <p class="py-6 text-sm text-slate-500">No system overview data is available for this role.</p>
                @endforelse
            </dl>
        </section>

        @if ($canManageUsers)
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]" aria-labelledby="recent-users-heading">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="recent-users-heading" class="text-sm font-semibold text-slate-800">Recent Registrations</h2>
                        <p class="mt-1 text-xs text-slate-500">Latest accounts created in the system</p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('role.users.index'))
                        <a href="{{ route('role.users.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">View all</a>
                    @endif
                </div>
                <ul class="divide-y divide-slate-100 px-5 sm:px-6">
                    @forelse ($recentUsers as $recentUser)
                        <li class="flex items-center justify-between gap-4 py-3.5">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-semibold text-emerald-800">
                                    {{ strtoupper(substr($recentUser->name ?: $recentUser->email, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-700">{{ $recentUser->name ?: $recentUser->email }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $recentUser->email }}</p>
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
