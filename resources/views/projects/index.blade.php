@extends('layouts.public')

@section('title', 'All Projects')

@section('content')
<section class="bg-[#f5f8f6] py-12 sm:py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
            <div>
                <a href="{{ route('home') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-emerald-900">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to home
                </a>
                <span class="mt-7 block text-xs font-bold uppercase tracking-[0.18em] text-emerald-800">Community
                    support</span>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">All projects</h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">
                    Explore active projects, read their goals, and see how support is being organized.
                </p>
            </div>
        </div>

        <div class="mt-8">
            {{-- Category Filter --}}
            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-sm font-bold text-slate-900">
                        Filter by category
                    </h2>

                    @if ($selectedCategoryId)
                    <span class="text-xs font-semibold text-emerald-800">
                        Category filter applied
                    </span>
                    @endif
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('public.projects.index') }}"
                        @class([ 'inline-flex min-h-9 items-center rounded-full px-4 py-2 text-sm font-semibold transition'
                        , 'bg-emerald-900 text-white shadow-sm'=> ! $selectedCategoryId,
                        'bg-white text-emerald-950 ring-1 ring-emerald-900/15 hover:bg-emerald-50' =>
                        $selectedCategoryId,
                        ])>
                        All categories
                    </a>

                    @foreach ($categories as $category)
                    <a href="{{ route('public.projects.index', ['category' => $category->id]) }}"
                        @class([ 'inline-flex min-h-9 items-center rounded-full px-4 py-2 text-sm font-semibold transition'
                        , 'bg-emerald-900 text-white shadow-sm'=> (string) $selectedCategoryId === (string)
                        $category->id,
                        'bg-white text-emerald-950 ring-1 ring-emerald-900/15 hover:bg-emerald-50' => (string)
                        $selectedCategoryId !== (string) $category->id,
                        ])>
                        {{ $category->name }}
                    </a>
                    @endforeach
                </div>
            </div>

            {{-- Project Count --}}
            <div class="mt-5 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">
                    {{ $selectedCategoryId ? 'Filtered projects' : 'Projects' }}
                </h2>

                <span class="text-sm font-medium text-slate-500">
                    {{ $projects->count() }}
                    {{ \Illuminate\Support\Str::plural('project', $projects->count()) }}
                </span>
            </div>

            {{-- Project Grid --}}
            <div class="mt-5 grid auto-rows-[420px] grid-cols-1 items-stretch gap-6 md:grid-cols-2 xl:grid-cols-4">
                @forelse ($projects as $project)
                <div class="flex h-full min-w-0">
                    <div class="h-full w-full">
                        @include('projects._public-card', [
                            'project' => $project,
                            'showAvailability' => false,
                            'showProjectActions' => true,
                        ])
                    </div>
                </div>
                @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                    <x-icon name="folder-search" class="mx-auto h-10 w-10 text-slate-400" />

                    <h3 class="mt-3 font-bold text-slate-800">
                        No projects found
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        There are currently no projects in this category.
                    </p>

                    <a href="{{ route('public.projects.index') }}"
                        class="mt-4 inline-flex items-center rounded-lg bg-emerald-900 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                        View all projects
                    </a>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endsection