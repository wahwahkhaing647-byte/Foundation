@extends('layouts.app')

@section('title', 'Projects')
@section('description', 'Manage project funding, availability, and timelines.')

@section('content')
<x-crud.page-heading title="Projects" description="Create and maintain the projects published to your community."
    class="!mb-3">
    @can('create', \App\Models\Project::class)
    <a href="{{ route('role.projects.create', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="btn-primary min-h-10 px-4 py-2 text-sm">
        <x-icon name="plus" class="h-4 w-4" />
        New project
    </a>
    @endcan
</x-crud.page-heading>

<x-crud.error-summary />

<section aria-label="Project filters and results">
    <form method="GET" action="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        data-live-search data-results="#projects-results"
        class="surface-card mb-3 grid grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)_minmax(0,1fr)_2.25rem] gap-1.5 p-3 sm:gap-2 sm:p-3">
        <div class="relative min-w-0">
            <x-icon name="search"
                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                class="input-control h-10 min-w-0 w-full py-2 pl-8 text-xs sm:text-sm" placeholder="Search projects"
                aria-label="Search projects" data-live-input>
        </div>
        <select name="category_id" class="input-control h-10 min-w-0 w-full px-1.5 py-2 text-xs sm:px-3 sm:text-sm"
            aria-label="Filter by category" data-live-filter>
            <option value="">All categories</option>
            @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '' )===(string)
                $category->
                id)>
                {{ $category->name }}
            </option>
            @endforeach
        </select>

        <select name="status_id" class="input-control h-10 min-w-0 w-full px-1.5 py-2 text-xs sm:px-3 sm:text-sm"
            aria-label="Filter by project status" data-live-filter>
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
            <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '' )===(string) $status->id)>
                {{ $status->label ?? $status->value }}
            </option>
            @endforeach
        </select>

        <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="inline-flex h-10 w-9 items-center justify-center self-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-900 sm:w-10"
            aria-label="Clear project filters" title="Clear filters">
            <x-icon name="x" class="h-4 w-4" />
        </a>
    </form>
    <p class="mb-2 min-h-5 text-sm text-slate-500" role="status" aria-live="polite" data-live-status></p>
    <div id="projects-results" data-live-results aria-busy="false">
        @include('backend.role.projects.partials.results')
    </div>
</section>
@endsection