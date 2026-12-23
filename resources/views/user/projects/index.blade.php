@extends('layouts.public')

@inject('fundTotals', 'App\Services\ProjectFundTotals')

@section('title', 'All Projects')

@section('content')
@php
    $donationTargetsReached = $fundTotals->targetReachedByProjects($projects->getCollection());
@endphp
<section x-data="{ search: '', projectFilter: 'all' }" class="min-h-[calc(100vh-5rem)] bg-emerald-100 py-5 sm:py-7">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid min-w-0 gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                    <a href="{{ route('home') }}"
                        class="inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs font-medium text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-800"
                        aria-label="Back to home">
                        <x-icon name="arrow-left" class="h-7 w-7" />
                    </a>
                    <h1 class="text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">All projects</h1>
                    <nav aria-label="Filter projects by timeline" class="flex flex-wrap items-center gap-2">
                        @foreach (['all' => 'All', 'ongoing' => 'Ongoing', 'completed' => 'Completed', 'upcoming' =>
                        'Upcoming'] as $filterKey => $filterLabel)
                        <button type="button" @click="projectFilter = '{{ $filterKey }}'"
                            :aria-pressed="projectFilter === '{{ $filterKey }}'"
                            :class="projectFilter === '{{ $filterKey }}' ? 'border-emerald-800 bg-emerald-800 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:text-emerald-800'"
                            class="inline-flex h-9 items-center rounded-lg border px-3.5 text-sm font-semibold transition sm:px-4">
                            {{ $filterLabel }}
                        </button>
                        @endforeach
                    </nav>
                </div>
            </div>

            <div
                class="grid w-full min-w-0 grid-cols-1 gap-2 sm:grid-cols-[minmax(12rem,14rem)_13rem_auto] lg:w-auto lg:items-center">
                <label class="relative min-w-0">
                    <span class="sr-only">Search projects</span>
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" x-model.debounce.200ms="search" placeholder="Search projects..."
                        class="h-10 w-full rounded-lg border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-700 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15"
                        aria-label="Search projects">
                </label>
                <label for="project-category-filter" class="sr-only">Filter by category</label>
                <form method="GET" action="{{ route('public.projects.index') }}" class="relative min-w-0">
                    @foreach (request()->query() as $key => $value)
                    @if ($key !== 'category' && is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                    @endforeach
                    <select id="project-category-filter" name="category"
                        class="h-10 w-full appearance-none rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-9 text-sm font-medium text-slate-700 shadow-sm outline-none transition hover:border-emerald-300 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15"
                        aria-label="Filter projects by category" onchange="this.form.submit()">
                        <option value="">Category: All categories</option>
                        @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $selectedCategoryId===(string)
                            $category->id)>
                            Category: {{ $category->name }}
                        </option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down"
                        class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                </form>
                @if ($selectedCategoryId)
                <a href="{{ route('public.projects.index') }}"
                    class="inline-flex h-10 items-center rounded-lg px-3 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50">Clear</a>
                @endif
            </div>
        </div>

        <div class="mt-5 flex items-center justify-end">
            <span class="text-xs text-slate-500">Showing <span
                    x-text="Array.from($el.closest('section').querySelectorAll('[data-project-card]')).filter(card => (projectFilter === 'all' || card.dataset.status === projectFilter) && (!search || card.dataset.search.includes(search.toLowerCase()))).length">{{
                    $projects->count() }}</span> of {{ $projects->total() }} projects</span>
        </div>

        <div
            class="mx-auto mt-2 grid w-full max-w-6xl auto-rows-[220px] grid-cols-1 items-stretch gap-4 sm:auto-rows-[340px] sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($projects as $project)
            @php
            $today = now()->startOfDay();
            $projectTimeline = $project->start_date?->gt($today)
            ? 'upcoming'
            : ($project->end_date?->lt($today) ? 'completed' : 'ongoing');
            @endphp
            <div class="flex h-full min-w-0" data-project-card data-status="{{ $projectTimeline }}"
                data-search="{{ \Illuminate\Support\Str::lower($project->name . ' ' . $project->description . ' ' . ($project->category?->name ?? '')) }}"
                x-show="(projectFilter === 'all' || $el.dataset.status === projectFilter) && (!search || $el.dataset.search.includes(search.toLowerCase()))">
                <div class="h-full w-full">
                    @include('user.projects.partials.card', [
                    'project' => $project,
                    'targetReached' => $donationTargetsReached->get($project->getKey(), false),
                    'showAvailability' => false,
                    'showProjectActions' => true,
                    ])
                </div>
            </div>
            @empty
            <div
                class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                <x-icon name="folder-search" class="mx-auto h-9 w-9 text-slate-400" />
                <h3 class="mt-2 font-bold text-slate-800">No projects found</h3>
                <p class="mt-1 text-sm text-slate-500">There are currently no projects in this category.</p>
                <a href="{{ route('public.projects.index') }}"
                    class="mt-3 inline-flex items-center rounded-lg bg-emerald-900 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">View
                    all projects</a>
            </div>
            @endforelse
            @if ($projects->isNotEmpty())
            <div x-cloak
                x-show="search && Array.from($el.closest('section').querySelectorAll('[data-project-card]')).every(card => (projectFilter !== 'all' && card.dataset.status !== projectFilter) || !card.dataset.search.includes(search.toLowerCase()))"
                class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">
                No projects match your search.
            </div>
            <div x-cloak
                x-show="!search && projectFilter !== 'all' && Array.from($el.closest('section').querySelectorAll('[data-project-card]')).every(card => card.dataset.status !== projectFilter)"
                class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">
                No <span x-text="projectFilter"></span> projects are currently available.
            </div>
            @endif
        </div>

        @if ($projects->hasPages())
        <div class="mt-4">{{ $projects->links('vendor.pagination.default') }}</div>
        @endif
    </div>
</section>
@endsection