@extends('layouts.app')

@section('title', 'Category details')
@section('description', 'Review category information and linked projects.')

@section('content')
@php
$categoryImage = $data->media->first(
fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
);
@endphp

<x-crud.page-heading title="Category details" description="Review the category information and its project links."
    :back-url="route('admin(crud).categories.index', ['roleSlug' => request()->route('roleSlug')])"
    back-label="All categories">
    @can('update', $data)
    <a href="{{ route('admin(crud).categories.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $data->id]) }}"
        class="btn-primary">
        <x-icon name="pencil" class="h-4 w-4" />
        Edit category
    </a>
    @endcan
</x-crud.page-heading>

<div class="space-y-3">
    <section class="surface-card overflow-hidden rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="grid lg:grid-cols-[minmax(15rem,0.8fr)_minmax(0,1.2fr)]">
            <div
                class="relative min-h-40 bg-gradient-to-br from-emerald-100 via-emerald-50 to-teal-100 lg:min-h-[17rem]">
                @if ($categoryImage)
                <img src="{{ route('categories.image', ['id' => $data->id, 'v' => $categoryImage->cacheVersion()]) }}"
                    alt="{{ $data->name }}" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/45 via-transparent to-transparent"></div>
                @else
                <div class="flex h-full min-h-40 items-center justify-center text-emerald-800/70">
                    <span
                        class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/70 shadow-sm ring-1 ring-white/80">
                        <x-icon name="layers" class="h-7 w-7" />
                    </span>
                </div>
                @endif
                <span
                    class="absolute bottom-4 left-4 inline-flex items-center rounded-full bg-white/95 px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm">
                    Category #{{ $data->id }}
                </span>
            </div>

            <div class="flex flex-col justify-center p-5 sm:p-6 lg:p-7">
                <div class="flex flex-wrap items-center gap-3">
                    <span
                        class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-900/5">
                        <x-icon name="layers" class="h-5 w-5" />
                    </span>
                    <x-crud.status-badge :active="$data->status?->key === 'active'"
                        :active-label="$data->status?->label ?? $data->status?->value ?? '—'"
                        :inactive-label="$data->status?->label ?? $data->status?->value ?? '—'" />
                </div>

                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $data->name }}</h1>
                <p class="mt-2 max-w-2xl whitespace-pre-line text-sm leading-6 text-slate-600">
                    {{ $data->description ?: 'No description has been added for this category yet.' }}
                </p>

                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                        <p class="text-xs font-medium text-slate-500">Associated projects</p>
                        <p class="mt-1 text-xl font-semibold tracking-tight text-slate-900">{{ $data->projects_count }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                        <p class="text-xs font-medium text-slate-500">Created</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $data->created_at?->format('M j, Y') ??
                            '—' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection