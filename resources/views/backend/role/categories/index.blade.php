@extends('layouts.app')

@section('title', 'Categories')
@section('description', 'Manage project categories and their visibility.')

@section('content')
<x-crud.page-heading title="Categories" description="Organize projects into active and inactive categories.">
    @can('create', \App\Models\Category::class)
    <a href="{{ route('role.categories.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">
        <x-icon name="plus" class="h-4 w-4" />
        New category
    </a>
    @endcan
</x-crud.page-heading>

<x-crud.error-summary />

<section aria-label="Category filters and results">
<form method="GET" action="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
    data-live-search data-results="#categories-results"
    class="surface-card mb-5 grid gap-3 p-4 sm:grid-cols-[minmax(14rem,1fr)_14rem_auto_auto]">
    <div class="relative min-w-0">
        <x-icon name="search"
            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input-control pl-9"
            placeholder="Search name or description" aria-label="Search categories" data-live-input>
    </div>
    <select name="status_id" class="input-control" aria-label="Filter by status" data-live-filter>
        <option value="">All statuses</option>
        @foreach ($statuses as $status)
        <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '' )===(string) $status->id)>
            {{ $status->label ?? $status->value }}
        </option>
        @endforeach
    </select>
    <button type="submit" class="btn-primary">Apply filters</button>
    <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="btn-secondary">Clear</a>
</form>

<p class="mb-2 min-h-5 text-sm text-slate-500" role="status" aria-live="polite" data-live-status></p>
<div id="categories-results" data-live-results aria-busy="false">
    @include('backend.role.categories.partials.results')
</div>
</section>
@endsection
