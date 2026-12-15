@extends('layouts.app')

@section('title', 'Projects')
@section('description', 'Manage project funding, availability, and timelines.')

@section('content')

<x-crud.error-summary />

<section aria-label="Project filters and results">
    <form method="GET" action="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        data-live-search data-results="#projects-results"
        class="surface-card rounded-2xl border border-slate-200/80 p-3 shadow-sm sm:p-4">
        <div class="flex flex-col gap-2 lg:flex-row lg:items-end">
            <label class="min-w-0 flex-1">
            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Find a project</span>
                <span class="relative block">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                        class="input-control h-10 rounded-xl border-slate-200 pl-9 focus:border-emerald-600 focus:ring-emerald-600/20"
                    placeholder="Search by name, code, or category" aria-label="Search projects" data-live-input>
                </span>
            </label>

            <label class="w-full lg:w-56">
            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Category</span>
            <select name="category_id"
                class="input-control h-10 rounded-xl border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20"
                aria-label="Filter by category" data-live-filter>
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            </label>

            <label class="w-full lg:w-56">
            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Project status</span>
                <select name="status_id"
                    class="input-control h-10 rounded-xl border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20"
                    aria-label="Filter by status" data-live-filter>
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $status->id)>
                        {{ $status->label ?? $status->value }}
                    </option>
                    @endforeach
                </select>
            </label>
            <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"
            aria-label="Clear project filters" title="Clear filters">
                <x-icon name="plus" class="h-4 w-4 rotate-45" />
                <span>Clear</span>
            </a>
            @can('create', \App\Models\Project::class)
            <a href="{{ route('role.projects.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="btn-primary shrink-0 whitespace-nowrap">
                <x-icon name="plus" class="h-4 w-4" />
                New project
            </a>
            @endcan
        </div>
    </form>
    <p class="mb-2 min-h-5 text-sm text-slate-500" role="status" aria-live="polite" data-live-status></p>
    <div id="projects-results" data-live-results aria-busy="false">
        @include('admin.projects.partials.results')
    </div>
</section>
@endsection