@extends('layouts.app')

{{-- @section('title', 'Financial Assistance Review')
@section('description', 'Review and process financial assistance applications.') --}}

@section('content')
@inject('currency', 'App\Services\CurrencyService')
@php
    $isRoleRoute = request()->routeIs('role.*');
    $routePrefix = $isRoleRoute ? 'role.' : '';
    $roleParams = $isRoleRoute ? ['roleSlug' => request()->route('roleSlug')] : [];
@endphp

<div class="space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-slate-500">
        <a href="{{ $isRoleRoute ? route('role.dashboard', $roleParams) : route('dashboard') }}"
            class="inline-flex items-center gap-2 transition hover:text-emerald-800">
            <x-icon name="layout-dashboard" class="h-4 w-4" />
            <span class="sr-only">Dashboard</span>
        </a>
        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
        <span>Financial Assistance</span>
        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
        <span class="font-semibold text-slate-700">Review</span>
    </nav>

    {{-- <header class="relative isolate overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-r from-emerald-100 via-green-50 to-emerald-50">
        <div class="absolute -right-12 -top-24 h-64 w-64 rounded-full bg-emerald-300/30 blur-2xl" aria-hidden="true"></div>
        <div class="relative flex min-h-32 items-center gap-5 px-6 py-6 sm:px-9">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-white shadow-lg">
                <x-icon name="file-text" class="h-7 w-7" />
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">Financial Assistance Review</h1>
                <p class="mt-1 text-sm font-medium text-emerald-950/75 sm:text-base">
                    Review and process financial assistance applications.
                </p>
            </div>
        </div>
    </header> --}}

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-end sm:justify-between sm:px-6">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-slate-900">All applications</h2>
                <p class="mt-1 text-sm text-slate-500">
                    <span id="visible-application-count">{{ $applications->count() }}</span>
                    shown · {{ number_format($applications->total()) }} total applications
                </p>
                <p class="mt-1 text-xs text-slate-400">Search and status filters apply to the current page.</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-[minmax(16rem,1fr)_11rem]">
                <label class="relative block">
                    <span class="sr-only">Search applications</span>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input id="application-search" type="search" autocomplete="off"
                        placeholder="Search applicant, project, case..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-900/10">
                </label>

                <label>
                    <span class="sr-only">Filter by status</span>
                    <select id="application-status-filter"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-900/10">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 sm:px-6">Case</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Applicant</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Project</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Requested</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Status</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Submitted</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">Action</th>
                    </tr>
                </thead>
                <tbody id="application-table-body" class="divide-y divide-slate-100">
                    @forelse ($applications as $application)
                        @php
                            $status = $application->status?->key ?? '';
                            $searchText = \Illuminate\Support\Str::lower(implode(' ', array_filter([
                                $application->getKey(),
                                $application->user?->name,
                                $application->user?->email,
                                $application->project?->name,
                                $application->contact_phone,
                                $application->status?->label,
                            ])));
                        @endphp
                        <tr data-application-row data-search="{{ $searchText }}" data-status="{{ $status }}"
                            class="transition hover:bg-emerald-50/40">
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <span class="font-semibold text-slate-900">#{{ $application->getKey() }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="max-w-56">
                                    <p class="truncate font-semibold text-slate-900">
                                        {{ $application->user?->name ?: 'Unknown applicant' }}
                                    </p>
                                    <p class="truncate text-sm text-slate-500">{{ $application->user?->email }}</p>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="block max-w-52 truncate text-sm font-medium text-slate-700">
                                    {{ $application->project?->name ?? 'Project unavailable' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-900">
                                {{ $currency->format($application->requested_amount) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold',
                                    'bg-amber-100 text-amber-900' => $status === 'pending',
                                    'bg-emerald-100 text-emerald-900' => $status === 'approved',
                                    'bg-rose-100 text-rose-900' => $status === 'rejected',
                                    'bg-slate-100 text-slate-700' => ! in_array($status, ['pending', 'approved', 'rejected'], true),
                                ])>
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ $application->status?->label ?? 'Unknown' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">
                                {{ $application->created_at?->format('M j, Y') ?? 'Date unavailable' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                <a href="{{ route($routePrefix.'financial-assistance-applications.review.show', $roleParams + ['id' => $application->getKey()]) }}"
                                    class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                    <x-icon name="search" class="h-4 w-4" />
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <x-icon name="file-text" class="mx-auto h-9 w-9 text-slate-300" />
                                <p class="mt-3 font-semibold text-slate-800">No applications found</p>
                                <p class="mt-1 text-sm text-slate-500">New applications will appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="no-filter-results" hidden>
                        <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">
                            No applications match your search and status filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $applications->links() }}
            </div>
        @endif
    </section>
</div>
@endsection

@section('scripts')
<script>
    (() => {
        const search = document.getElementById('application-search');
        const statusFilter = document.getElementById('application-status-filter');
        const rows = [...document.querySelectorAll('[data-application-row]')];
        const emptyRow = document.getElementById('no-filter-results');
        const count = document.getElementById('visible-application-count');

        if (!search || !statusFilter) return;

        const filterRows = () => {
            const query = search.value.trim().toLowerCase();
            const status = statusFilter.value;
            let visible = 0;

            rows.forEach((row) => {
                const matchesQuery = row.dataset.search.includes(query);
                const matchesStatus = !status || row.dataset.status === status;
                const show = matchesQuery && matchesStatus;

                row.hidden = !show;
                if (show) visible += 1;
            });

            if (emptyRow) emptyRow.hidden = visible !== 0;
            if (count) count.textContent = visible;
        };

        search.addEventListener('input', filterRows);
        statusFilter.addEventListener('change', filterRows);
    })();
</script>
@endsection
