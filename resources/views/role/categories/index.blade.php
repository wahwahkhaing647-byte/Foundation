@extends('layouts.app')

@section('title', 'Categories')
@section('description', 'Manage project categories and their visibility.')

@section('content')
    <x-crud.page-heading
        title="Categories"
        description="Organize projects into active and inactive categories."
    >
        @can('create', \App\Models\Category::class)
            <a href="{{ route('role.categories.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                New category
            </a>
        @endcan
    </x-crud.page-heading>

    <x-crud.error-summary />

    <form method="GET" action="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="surface-card mb-5 grid gap-3 p-4 sm:grid-cols-[minmax(14rem,1fr)_14rem_auto_auto]">
        <div class="relative min-w-0">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                class="input-control pl-9" placeholder="Search name or description" aria-label="Search categories">
        </div>
        <select name="status_id" class="input-control" aria-label="Filter by status">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $status->id)>
                    {{ $status->label ?? $status->value }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary">Apply filters</button>
        <a href="{{ route('role.categories.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Clear</a>
    </form>

    <section class="surface-card overflow-hidden" aria-label="Category list">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">All categories</h2>
            <p class="text-xs text-slate-500">{{ number_format($categories->total()) }} {{ \Illuminate\Support\Str::plural('category', $categories->total()) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="table-heading">
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Name</th>
                        <th scope="col" class="px-5 py-3">Description</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Created date</th>
                        <th scope="col" class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $category->id }}</td>
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-900">{{ $category->name }}</td>
                            <td class="max-w-sm px-5 py-4 text-slate-600">
                                <span class="line-clamp-2">{{ $category->description ?: '—' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <x-crud.status-badge
                                    :active="$category->status?->key === 'active'"
                                    :active-label="$category->status?->label ?? $category->status?->value ?? '—'"
                                    :inactive-label="$category->status?->label ?? $category->status?->value ?? '—'"
                                />
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                {{ $category->created_at?->format('M j, Y') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex justify-end gap-1">
                                    @can('view', $category)
                                        <a href="{{ route('role.categories.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id]) }}"
                                            class="icon-button" aria-label="View {{ $category->name }}" title="View">
                                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('update', $category)
                                        <a href="{{ route('role.categories.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id]) }}"
                                            class="icon-button" aria-label="Edit {{ $category->name }}" title="Edit">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('delete', $category)
                                        <x-crud.delete-button
                                            :action="route('role.categories.destroy', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id])"
                                            :aria-label="'Delete ' . $category->name"
                                            title="Delete category?"
                                            message="Categories with associated projects cannot be deleted."
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-crud.empty-state
                                    icon="layers"
                                    title="No categories found"
                                    description="Try changing your search or create a category to get started."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $categories->links() }}</div>
        @endif
    </section>
@endsection
