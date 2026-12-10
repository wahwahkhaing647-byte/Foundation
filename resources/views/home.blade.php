@extends('layouts.public')

@section('title', 'Home')

@section('content')

@php
$categories = ($publicCategories ?? collect());
$ongoingItems = ($publicProjects ?? collect());
$completedItems = $completedProjects ?? collect();
@endphp

<div x-data="{ activeCategory: 'all' }" class="min-h-screen bg-[#F5F3ED] text-[#26332F]">
    {{-- =========================================================
    RICH FOREST HERO SECTION
    ========================================================= --}}
    <section
        class="relative isolate min-h-[560px] overflow-hidden bg-cover bg-center bg-no-repeat text-white sm:min-h-[620px]"
        style="background-image:
        linear-gradient(
            90deg,
            rgba(12, 37, 31, 0.88) 0%,
            rgba(12, 37, 31, 0.65) 55%,
            rgba(12, 37, 31, 0.20) 100%
        ),
        url('{{ asset('images/hero.jpg') }}');">
        <div class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-emerald-400/15 blur-3xl">
        </div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-teal-300/10 blur-3xl">
        </div>

        <div class="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8 ">
            <div class="grid items-center gap-12 lg:grid-cols-12">

                {{-- Hero Copy --}}
                <div class="lg:col-span-7">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-400/30 bg-emerald-800/70 px-3.5 py-1.5 text-xs font-semibold text-emerald-100">
                        <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                        <span>Community &amp; Educational Support Foundation</span>
                    </div>

                    <h1
                        class="mt-5 text-4xl font-bold tracking-tight text-white sm:text-5xl lg:text-[3.35rem] lg:leading-[1.1]">
                        Meaningful financial support where it matters most.
                    </h1>

                    <p class="mt-4 max-w-2xl text-base leading-7 text-emerald-100/90 sm:text-lg">
                        We connect compassionate contributors with individuals and families seeking education,
                        healthcare, and essential living assistance—with clear tracking and accountable stewardship.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="#ongoing-projects"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-emerald-950 shadow-md transition hover:bg-emerald-50">
                            <span>Explore Projects</span>
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>

                        <a href="{{ route('public.projects.index') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-emerald-300/40 bg-emerald-800/60 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">
                            Apply or Donate
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>


    {{-- =========================================================
    CATEGORIES & FILTER BAR (COLOR-CODED)
    ========================================================= --}}
    <section id="categories" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 bg-emerald-200/55">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <span
                    class="inline-block rounded-full bg-emerald-800 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-white">
                    Support Pillars
                </span>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">
                    Categories
                </h2>
                <p class="mt-1 text-sm text-emerald-900/80">
                    Explore support areas and the projects within each one.
                </p>
            </div>

        </div>

        <div class="mt-7 grid auto-rows-[380px] grid-cols-1 items-stretch gap-6 md:grid-cols-2 xl:grid-cols-4">
            @forelse ($categories as $cat)
            @php($categoryDescription = $cat->description ?: 'Explore active projects in this support category.')
            @php($categoryImage = $cat->media->first(fn ($media) => in_array($media->mime_type, ['image/jpeg',
            'image/png', 'image/webp'], true)))

            <article x-data="{ descriptionOpen: false }" @click="activeCategory = '{{ $cat->id }}'" :class="activeCategory === '{{ $cat->id }}'
                ? 'ring-2 ring-emerald-700 bg-emerald-50'
                : 'ring-1 ring-emerald-900/15 bg-white'"
                class="group flex h-full w-full cursor-pointer flex-col overflow-hidden rounded-2xl shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                @if ($categoryImage)
                <img src="{{ route('categories.image', ['id' => $cat->id, 'v' => $categoryImage->cacheVersion()]) }}"
                    alt="Cover image for {{ $cat->name }}" loading="lazy"
                    class="h-40 w-full shrink-0 bg-emerald-50 object-cover">
                @else
                <div
                    class="flex h-40 w-full shrink-0 items-center justify-center bg-gradient-to-br from-emerald-100 via-emerald-50 to-teal-100 text-emerald-800">
                    <x-icon name="layers" class="h-10 w-10 opacity-60" />
                </div>
                @endif

                {{-- Card Content --}}
                <div class="flex min-h-0 flex-1 flex-col p-4">

                    {{-- Icon and Project Count --}}
                    <div class="flex items-center justify-between gap-2">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 transition group-hover:bg-emerald-800 group-hover:text-white">
                            <x-icon name="layers" class="h-4 w-4" />
                        </div>

                        <span
                            class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">
                            {{ $cat->active_projects_count }}
                            {{ \Illuminate\Support\Str::plural('project', $cat->active_projects_count) }}
                        </span>
                    </div>

                    {{-- Category Name --}}
                    <h3 class="mt-1 h-12 line-clamp-2 text-lg font-bold leading-snug text-slate-900">
                        {{ $cat->name }}
                    </h3>

                    <p class="mt-1 h-10 line-clamp-2 text-sm leading-5 text-slate-600">
                        {{ $categoryDescription }}
                    </p>

                    @if (\Illuminate\Support\Str::length($categoryDescription) > 100)
                    <button type="button" @click.stop="descriptionOpen = true"
                        class="mt-1 inline-flex h-4 items-center gap-1 self-end text-xs font-bold text-emerald-800 transition hover:gap-2 hover:text-emerald-700">
                        See more

                    </button>
                    @endif

                    <div class="mt-auto flex w-full justify-end border-t border-emerald-900/10 pt-3">

                        <a href="{{ route('public.projects.index', ['category' => $cat->id]) }}"
                            class="inline-flex items-center gap-2  text-xs font-bold text-emerald-900 transition group-hover:gap-3 group-hover:underline">
                            Explore Projects
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>

                    </div>

                </div>
            </article>
            @if (\Illuminate\Support\Str::length($categoryDescription) > 100)
            <template x-teleport="body">
                <div x-show="descriptionOpen" x-transition.opacity @click.self="descriptionOpen = false"
                    @keydown.escape.window="descriptionOpen = false"
                    class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-4" role="dialog"
                    aria-modal="true" aria-labelledby="category-description-{{ $cat->id }}">
                    <section class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl">
                        <div class="flex items-start justify-between gap-4">
                            <h2 id="category-description-{{ $cat->id }}" class="text-xl font-bold text-slate-900">
                                {{ $cat->name }}
                            </h2>
                            <button type="button" @click="descriptionOpen = false"
                                class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                                aria-label="Close description">
                                <x-icon name="x" class="h-5 w-5" />
                            </button>
                        </div>
                        <p
                            class="mt-4 max-h-[60vh] overflow-y-auto whitespace-pre-line text-sm leading-6 text-slate-700">
                            {{ $categoryDescription }}
                        </p>
                    </section>
                </div>
            </template>
            @endif
            @empty
            <p
                class="col-span-full rounded-2xl border border-dashed border-emerald-900/20 bg-white/70 p-6 text-center text-sm text-slate-600">
                No active categories are currently available.
            </p>
            @endforelse
        </div>

    </section>


    {{-- =========================================================
    ONGOING PROJECTS SECTION
    ========================================================= --}}
    <section id="ongoing-projects" class="border-y border-emerald-900/15 bg-emerald-200/55 py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <span
                        class="inline-block rounded-full bg-emerald-900 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-white">
                        Active Support
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">
                        Ongoing Projects
                    </h2>
                    <p class="mt-1 text-sm text-emerald-900/80">
                        Public projects and their current dates and availability.
                    </p>
                </div>
                <a href="{{ route('public.projects.index') }}"
                    class="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-xl bg-emerald-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 sm:self-auto">
                    View all projects
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" @click="activeCategory = 'all'"
                    class="text-sm font-semibold text-emerald-900 underline-offset-4 hover:underline">
                    Show all homepage projects
                </button>
            </div>

            <div class="mt-7 grid auto-rows-[380px] grid-cols-1 items-stretch gap-6 md:grid-cols-2 xl:grid-cols-4">
                @forelse ($ongoingItems as $project)
                <div x-show="activeCategory === 'all' || activeCategory === '{{ $project->category_id }}'"
                    x-transition.opacity class="flex h-full min-w-0">
                    @include('projects._public-card', [
                    'project' => $project,
                    'currencyCode' => $currencyCode,
                    'showAvailability' => false,
                    ])
                </div>
                @empty
                <p
                    class="col-span-full rounded-2xl border border-dashed border-emerald-900/20 bg-white/70 p-6 text-center text-sm text-slate-600">
                    No active projects are currently available.
                </p>
                @endforelse
            </div>
        </div>
    </section>

    <section id="how-it-works" class="mx-auto max-w-7xl bg-emerald-200/55 px-4 py-16 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <span
                class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-emerald-900">
                Simple and transparent
            </span>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-emerald-950 sm:text-4xl">How It Works</h2>
            <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">
                A clear path from joining our community to making a meaningful difference.
            </p>
        </div>

        <div class="mt-10 grid gap-5 md:grid-cols-3">
            @foreach ([
            ['number' => '01', 'icon' => 'user-round', 'title' => 'Create your account', 'description' => 'Sign up to
            explore projects, contribute, or apply to join our team.'],
            ['number' => '02', 'icon' => 'users', 'title' => 'Choose your path', 'description' => 'Select a role that
            matches how you would like to support our foundation.'],
            ['number' => '03', 'icon' => 'check-circle', 'title' => 'Make an impact', 'description' => 'Our team reviews
            position applications, then approved members can get involved.'],
            ] as $step)
            <article class="rounded-2xl border border-emerald-900/10 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-900 text-white">
                        <x-icon :name="$step['icon']" class="h-5 w-5" />
                    </span>
                    <span class="text-sm font-bold tracking-widest text-emerald-700/50">{{ $step['number'] }}</span>
                </div>
                <h3 class="mt-5 text-lg font-bold text-emerald-950">{{ $step['title'] }}</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $step['description'] }}</p>
            </article>
            @endforeach
        </div>
    </section>

    <section id="join-our-team" class="bg-emerald-200/55 px-4 py-16 text-emerald-950 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <div class="mx-auto max-w-2xl text-center">
                <span
                    class="inline-flex rounded-full border border-emerald-900/15 bg-white/70 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-emerald-900">
                    Join Our Team
                </span>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-emerald-950 sm:text-4xl">Help us build a stronger
                    community</h2>
                <p class="mt-3 text-sm leading-6 text-emerald-900/80 sm:text-base">
                    Bring your skills to our mission. Apply for a position and our team will review your request.
                </p>
            </div>

            <div class="mx-auto mt-10 grid max-w-4xl gap-5 md:grid-cols-2">
                <article
                    class="flex flex-col rounded-2xl border border-emerald-900/15 bg-white p-6 text-slate-800 shadow-lg">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                        <x-icon name="activity" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-5 text-xl font-bold text-emerald-950">Fund Manager</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">
                        Help steward donations, track fund activity, and support transparent project disbursements.
                    </p>
                    <a href="{{ auth()->check()
    ? route('role.role-applications.create', ['roleSlug' => 'user'])
    : route('register', ['role' => 'fund-manager']) }}"
                        class="mt-6 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">

                        Apply for Fund Manager
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </article>

                <article
                    class="flex flex-col rounded-2xl border border-emerald-900/15 bg-white p-6 text-slate-800 shadow-lg">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-100 text-violet-800">
                        <x-icon name="users-round" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-5 text-xl font-bold text-emerald-950">Assistant Admin</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">
                        Support assistance programs by helping review requests and coordinate project activities.
                    </p>
                    <a href="{{ route('register', ['role' => 'assistance-admin']) }}"
                        class="mt-6 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                        Apply for Assistant Admin
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </article>
            </div>

            <p class="mt-6 text-center text-xs text-emerald-900/75">
                Position applications require review. Create an account to submit your application.
            </p>
        </div>
    </section>


    {{-- =========================================================
    COMPLETED PROJECTS SECTION
    ========================================================= --}}
    @if ($completedItems->isNotEmpty())
    <section id="completed-projects"
        class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 border-emerald-900/15 bg-emerald-200/55">
        <div>
            <span
                class="inline-block rounded-full bg-slate-800 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-white">
                Archive
            </span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">
                Completed Projects
            </h2>
            <p class="mt-1 text-sm text-emerald-900/80">
                Previously completed projects and concluded support cycles.
            </p>
        </div>

        <div class="mt-6 space-y-3.5">
            @foreach ($completedItems as $completed)
            <div
                class="flex flex-col justify-between gap-4 rounded-2xl border border-emerald-900/15 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                <div class="flex items-start gap-4">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-900">
                        <x-icon name="check-circle" class="h-5 w-5" />
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900 sm:text-base">
                                {{ $completed->title }}
                            </h3>
                            <span
                                class="rounded-md bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-900">
                                {{ $completed->category }}
                            </span>
                        </div>

                        <p class="mt-1 text-xs text-slate-600">
                            {{ $completed->outcome }}
                        </p>

                        <p class="mt-1 text-xs font-semibold text-rose-600">
                            {{ $completed->note ?? 'Applications are closed for this project.' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3 sm:text-right">
                    <div>
                        <span
                            class="inline-flex items-center rounded-full bg-slate-200 px-3 py-1 text-xs font-bold text-slate-700">
                            Completed
                        </span>
                        <p class="mt-1 text-[11px] text-slate-500">
                            {{ $completed->period }}
                        </p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </section>
    @endif
    {{-- =========================================================
    ABOUT US SECTION
    ========================================================= --}}
    <section id="about-us" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 bg-emerald-200/55">
        <div
            class="grid items-center gap-8 rounded-3xl border border-emerald-900/15 bg-white p-6 shadow-sm sm:p-10 lg:grid-cols-12">

            {{-- Left: Mission & Story --}}
            <div class="lg:col-span-7">
                <span
                    class="inline-block rounded-full bg-emerald-900 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-white">
                    About Us
                </span>

                <h2 class="mt-3 text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">
                    Direct financial assistance built on clarity and accountability
                </h2>

                <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">
                    Our foundation helps individuals and families who cannot afford essential education, healthcare, or
                    basic living costs. Instead of complicated intermediaries, we focus on clear eligibility review,
                    dedicated project funds, and transparent financial tracking.
                </p>

                <p class="mt-3 text-sm leading-6 text-slate-600">
                    Every initiative operates with clear start-to-finish tracking and structured approval records so
                    contributors can see where support goes and applicants receive fair, timely assistance.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="#ongoing-projects"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-800 sm:text-sm">
                        <span>Browse Active Initiatives</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>

                    <a href="#cta-banner"
                        class="inline-flex items-center gap-2 rounded-xl border border-emerald-900/20 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-950 transition hover:bg-emerald-100 sm:text-sm">
                        <span>Support or Apply</span>
                    </a>
                </div>
            </div>

            {{-- Right: Core Principles Cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-5">
                <div class="rounded-2xl border border-emerald-900/10 bg-emerald-50/80 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-900 text-white">
                        <x-icon name="shield" class="h-4 w-4" />
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-emerald-950">
                        Project-Isolated Funds
                    </h3>
                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Contributions stay tied to their intended initiatives with clear allocation records.
                    </p>
                </div>

                <div class="rounded-2xl border border-emerald-900/10 bg-teal-50/80 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-800 text-white">
                        <x-icon name="check-circle" class="h-4 w-4" />
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">
                        Structured Review
                    </h3>
                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Requested vs. approved support amounts are reviewed carefully against program capacity.
                    </p>
                </div>

                <div class="rounded-2xl border border-emerald-900/10 bg-amber-50/80 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-700 text-white">
                        <x-icon name="book-open" class="h-4 w-4" />
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">
                        Education First
                    </h3>
                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Helping students stay in school and complete studies without financial interruption.
                    </p>
                </div>

                <div class="rounded-2xl border border-emerald-900/10 bg-cyan-50/80 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-cyan-800 text-white">
                        <x-icon name="heart-pulse" class="h-4 w-4" />
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">
                        Essential Care Aid
                    </h3>
                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Supporting urgent medical needs and household stability during difficult periods.
                    </p>
                </div>
            </div>

        </div>
    </section>

    {{-- =========================================================
    MAKE A DIFFERENCE CTA BANNER
    ========================================================= --}}
    <section id="cta-banner" class="mx-auto max-w-7xl px-4 pt-2 pb-16 sm:px-6 lg:px-8 bg-emerald-200/55">
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('register') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-6 py-3 text-sm font-semibold text-emerald-950 shadow-sm transition hover:bg-emerald-50">
                <x-icon name="heart-pulse" class="h-4 w-4 text-emerald-800" />
                <span>Donate Now</span>
            </a>

            <a href="{{ route('register') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-300/45 bg-emerald-800/70 px-6 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">
                <span>Apply for Assistance</span>
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </section>

</div>

@endsection