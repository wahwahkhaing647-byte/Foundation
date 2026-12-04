@extends('layouts.public')

@section('title', 'All Categories')

@section('content')
<section class="bg-[#f5f8f6] py-12 sm:py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}#categories"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-emerald-900">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to home
        </a>
        <div class="mt-7 max-w-2xl">
            <span class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-800">Support pillars</span>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">All categories</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">
                Browse every active category and the projects supporting its community.
            </p>
        </div>

        <div class="mt-9 space-y-10">
            @forelse ($categories as $category)
            <section id="category-{{ $category->id }}" class="scroll-mt-24 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="grid lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                    <div class="relative min-h-56 bg-emerald-50">
                        @if ($category->media->isNotEmpty())
                        <img src="{{ route('public.categories.cover', ['id' => $category->id]) }}"
                            alt="Cover image for {{ $category->name }}" loading="lazy"
                            class="absolute inset-0 h-full w-full object-cover">
                        @else
                        <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-emerald-100 via-emerald-50 to-teal-100 text-emerald-800"
                            aria-hidden="true">
                            <x-icon name="layers" class="h-14 w-14 opacity-60" />
                        </div>
                        @endif
                    </div>
                    <div class="p-6 sm:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-900">
                                {{ $category->active_projects_count }} {{ \Illuminate\Support\Str::plural('active project', $category->active_projects_count) }}
                            </span>
                            <span class="text-xs font-medium text-slate-500">
                                {{ $category->status?->label ?? $category->status?->value ?? 'Active' }}
                            </span>
                        </div>
                        <h2 class="mt-4 text-2xl font-bold tracking-tight text-slate-950">{{ $category->name }}</h2>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">
                            {{ $category->description ?: 'Explore projects in this support category.' }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-slate-200 bg-slate-50/70 p-5 sm:p-7">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-800">Projects in this category</h3>
                    @if ($category->projects->isNotEmpty())
                    <div class="mt-5 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($category->projects as $project)
                        @include('projects._public-card', ['project' => $project])
                        @endforeach
                    </div>
                    @else
                    <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-white p-5 text-sm text-slate-600">
                        There are no active public projects in this category right now.
                    </p>
                    @endif
                </div>
            </section>
            @empty
            <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
                No active categories are currently available.
            </p>
            @endforelse
        </div>
    </div>
</section>
@endsection
