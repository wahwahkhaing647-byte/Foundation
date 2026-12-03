@extends('layouts.app')

@section('title', 'Category details')
@section('description', 'Review category information and linked projects.')

@section('content')
    <x-crud.page-heading
        title="{{ $category->name }}"
        description="Category ID {{ $category->id }}"
        :back-url="route('role.categories.index', ['roleSlug' => request()->route('roleSlug')])"
        back-label="All categories"
    >
        @can('update', $category)
            <a href="{{ route('role.categories.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id]) }}" class="btn-primary">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit category
            </a>
        @endcan
    </x-crud.page-heading>

    <x-crud.panel>
        <dl class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Category name</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $category->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-2">
                    <x-crud.status-badge
                        :active="$category->status?->key === 'active'"
                        :active-label="$category->status?->label ?? $category->status?->value ?? '—'"
                        :inactive-label="$category->status?->label ?? $category->status?->value ?? '—'"
                    />
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $category->description ?: 'No description provided.' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Created date</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $category->created_at?->format('M j, Y g:i A') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Associated projects</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $category->projects()->count() }}</dd>
            </div>
        </dl>
    </x-crud.panel>
@endsection
