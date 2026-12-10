@extends('layouts.app')

@section('title', 'Categories')
@section('description', 'Manage project categories and their visibility.')

@section('content')
<x-crud.page-heading title="Categories"
    description="Organize projects into clear support areas and manage their visibility.">
    @can('create', \App\Models\Category::class)
    <a href="{{ route('role.categories.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">
        <x-icon name="plus" class="h-4 w-4" />
        New category
    </a>
    @endcan
</x-crud.page-heading>

<x-crud.error-summary />

<section aria-label="Category filters and results" class="space-y-3">
    <form method="GET" action="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        data-live-search data-results="#categories-results"
        class="surface-card rounded-2xl border border-slate-200/80 p-3 shadow-sm sm:p-4">
        <div class="flex flex-col gap-2 md:flex-row md:items-end">
            <label class="min-w-0 flex-1">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Find a
                    category</span>
                <span class="relative block">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                        class="input-control h-10 rounded-xl border-slate-200 pl-9 focus:border-emerald-600 focus:ring-emerald-600/20"
                        placeholder="Search by name or description" aria-label="Search categories" data-live-input>
                </span>
            </label>
            <label class="w-full md:w-56">
                <span
                    class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Visibility</span>
                <select name="status_id"
                    class="input-control h-10 rounded-xl border-slate-200 focus:border-emerald-600 focus:ring-emerald-600/20"
                    aria-label="Filter by status" data-live-filter>
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '' )===(string)
                        $status->id)>
                        {{ $status->label ?? $status->value }}
                    </option>
                    @endforeach
                </select>
            </label>
            <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"
                aria-label="Clear category filters" title="Clear filters">
                <x-icon name="plus" class="h-4 w-4 rotate-45" />
                <span>Clear</span>
            </a>
        </div>
    </form>

    <p class="min-h-4 text-xs text-slate-500" role="status" aria-live="polite" data-live-status></p>
    <div id="categories-results" data-live-results aria-busy="false">
        @include('backend.role.categories.partials.results')
    </div>
</section>
@endsection