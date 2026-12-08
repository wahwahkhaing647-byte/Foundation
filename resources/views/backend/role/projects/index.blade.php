@extends('layouts.app')

@section('title', 'Projects')
@section('description', 'Manage project funding, availability, and timelines.')

@section('content')
<x-crud.page-heading title="Projects" description="Create and maintain the projects published to your community.">
    @can('create', \App\Models\Project::class)
    <a href="{{ route('role.projects.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">
        <x-icon name="plus" class="h-4 w-4" />
        New project
    </a>
    @endcan
</x-crud.page-heading>

<x-crud.error-summary />

<section aria-label="Project filters and results">
<form method="GET" action="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
    data-live-search data-results="#projects-results"
    class="surface-card mb-5 grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="relative min-w-0">
        <x-icon name="search"
            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input-control pl-9"
            placeholder="Search code, name or category" aria-label="Search projects" data-live-input>
    </div>
    <select name="category_id" class="input-control" aria-label="Filter by category" data-live-filter>
        <option value="">All categories</option>
        @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '' )===(string) $category->
            id)>
            {{ $category->name }}
        </option>
        @endforeach
    </select>

    <select name="status_id" class="input-control" aria-label="Filter by project status" data-live-filter>
        <option value="">All project statuses</option>
        @foreach ($statuses as $status)
        <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '' )===(string) $status->id)>
            {{ $status->label ?? $status->value }}
        </option>
        @endforeach
    </select>

    <button type="submit" class="btn-primary">Apply filters</button>

    <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
        Clear
    </a>
</form>
<p class="mb-2 min-h-5 text-sm text-slate-500" role="status" aria-live="polite" data-live-status></p>
<div id="projects-results" data-live-results aria-busy="false">
    @include('backend.role.projects.partials.results')
</div>
</section>
@endsection