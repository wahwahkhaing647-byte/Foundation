@extends('layouts.public')

@section('title', 'Home')

@section('content')

@php
$impactStats = $impactStats ?? [
['label' => 'Active Projects', 'value' => '12', 'meta' => 'Across 4 support categories'],
['label' => 'People Supported', 'value' => '1,480+', 'meta' => 'Verified assistance cases'],
['label' => 'Funds Allocated', 'value' => '84%', 'meta' => 'Direct program distribution'],
['label' => 'Completed Projects', 'value' => '19', 'meta' => 'Successfully completed programs'],
];

$categories = $categories ?? [
[
'slug' => 'education',
'name' => 'Education',
'tag' => 'Tuition & Scholarships',
'description' => 'School fees, exam support, and learning stipends for students facing financial barriers.',
'count' => '4 active',
'icon' => 'book-open',
'iconBg' => 'bg-emerald-100 text-emerald-800 group-hover:bg-emerald-800 group-hover:text-white',
'badgeBg' => 'bg-emerald-100 text-emerald-800',
'ringActive' => 'ring-2 ring-emerald-700 bg-emerald-50',
],
[
'slug' => 'health',
'name' => 'Health',
'tag' => 'Medical & Recovery',
'description' => 'Urgent treatment aid, diagnostics, and ongoing care support for vulnerable households.',
'count' => '3 active',
'icon' => 'heart-pulse',
'iconBg' => 'bg-teal-100 text-teal-800 group-hover:bg-teal-800 group-hover:text-white',
'badgeBg' => 'bg-teal-100 text-teal-800',
'ringActive' => 'ring-2 ring-teal-700 bg-teal-50',
],
[
'slug' => 'living-expenses',
'name' => 'Living Expenses',
'tag' => 'Essential Household Aid',
'description' => 'Short-term relief for rent, utilities, and daily essentials during hardship.',
'count' => '3 active',
'icon' => 'home',
'iconBg' => 'bg-amber-100 text-amber-800 group-hover:bg-amber-700 group-hover:text-white',
'badgeBg' => 'bg-amber-100 text-amber-800',
'ringActive' => 'ring-2 ring-amber-600 bg-amber-50',
],
[
'slug' => 'social-welfare',
'name' => 'Social Welfare',
'tag' => 'Community Resilience',
'description' => 'Targeted community aid for seniors, caregivers, and families rebuilding stability.',
'count' => '2 active',
'icon' => 'users',
'iconBg' => 'bg-cyan-100 text-cyan-800 group-hover:bg-cyan-800 group-hover:text-white',
'badgeBg' => 'bg-cyan-100 text-cyan-800',
'ringActive' => 'ring-2 ring-cyan-700 bg-cyan-50',
],
];

$ongoingItems = $ongoingProjects ?? collect([
(object) [
'title' => 'Student Education Assistance 2026',
'category' => 'Education',
'category_slug' => 'education',
'summary' => 'Monetary tuition and study grants helping secondary and university students stay enrolled.',
'raised_percent' => 78,
'window' => 'Applications open',
'url' => route('register'),
],
(object) [
'title' => 'Medical Assistance Program 2026',
'category' => 'Health',
'category_slug' => 'health',
'summary' => 'Direct financial support for hospital bills, prescriptions, and essential diagnostic care.',
'raised_percent' => 64,
'window' => 'Priority review',
'url' => route('register'),
],
(object) [
'title' => 'Living Expenses Support 2026',
'category' => 'Living Expenses',
'category_slug' => 'living-expenses',
'summary' => 'Structured monthly assistance covering core household rent and basic living necessities.',
'raised_percent' => 86,
'window' => 'Limited slots',
'url' => route('register'),
],
]);

$completedItems = $completedProjects ?? collect([
(object) [
'title' => 'Student Support Program',
'category' => 'Education',
'period' => 'Completed • 2025–2026 Cycle',
'outcome' => '240 students supported through full term completion.',
'note' => 'Applications are closed for this project.',
],
(object) [
'title' => 'Winter Care & Relief Drive',
'category' => 'Social Welfare',
'period' => 'Completed • Early 2026',
'outcome' => '310 households assisted with seasonal relief.',
'note' => 'Applications are closed for this project.',
],
]);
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

                        @guest
                        <a href="{{ route('register') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-emerald-300/40 bg-emerald-800/60 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">
                            Apply or Donate
                        </a>

                        {{-- <a href="{{ route('login') }}"
                            class="inline-flex items-center justify-center rounded-xl px-4 py-3 text-sm font-semibold text-emerald-100 transition hover:text-white">
                            Sign in
                        </a> --}}
                        @else
                        <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-300/40 bg-emerald-800/60 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">
                            <span>View profile</span>
                        </a>

                        @if (\App\Support\AdminDashboardAccess::assignedRoles(auth()->user())->isNotEmpty())
                        <a href="{{ \App\Support\AdminDashboardAccess::dashboardUrlFor(auth()->user()) }}"
                            class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-600">
                            Open workspace
                        </a>
                        @endif
                        @endguest
                    </div>
                </div>

                {{-- Hero Spotlight Card --}}
                {{-- <div class="lg:col-span-5">
                    <div
                        class="rounded-3xl border border-emerald-700/60 bg-emerald-900/75 p-6 shadow-2xl backdrop-blur-sm sm:p-7">
                        <div class="flex items-center justify-between border-b border-emerald-700/60 pb-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">
                                    2026 Focus
                                </p>
                                <h2 class="mt-0.5 text-lg font-bold text-white">
                                    Foundation Snapshot
                                </h2>
                            </div>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-xs font-semibold text-emerald-200 ring-1 ring-emerald-400/30">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                Active Cycle
                            </span>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3.5">
                            @foreach ($impactStats as $stat)
                            <div class="rounded-2xl border border-emerald-700/50 bg-emerald-950/60 p-4">
                                <p class="text-2xl font-bold tracking-tight text-emerald-300">
                                    {{ $stat['value'] }}
                                </p>
                                <p class="mt-1 text-xs font-semibold text-white">
                                    {{ $stat['label'] }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-emerald-200/75">
                                    {{ $stat['meta'] }}
                                </p>
                            </div>
                            @endforeach
                        </div>

                        <div
                            class="mt-5 flex items-center justify-between rounded-2xl bg-emerald-800/90 px-4 py-3.5 text-white ring-1 ring-emerald-500/30">
                            <div>
                                <p class="text-xs font-medium text-emerald-200">
                                    Need assistance or want to contribute?
                                </p>
                                <p class="text-sm font-semibold">
                                    Open support tracks available
                                </p>
                            </div>
                            <a href="#cta-banner"
                                class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-emerald-950 transition hover:bg-emerald-50">
                                Get Started
                            </a>
                        </div>
                    </div>
                </div> --}}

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
                    Choose a category to filter active projects below.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="activeCategory = 'all'" :class="activeCategory === 'all'
                        ? 'bg-emerald-900 text-white shadow-sm'
                        : 'bg-white text-emerald-950 ring-1 ring-emerald-900/20 hover:bg-emerald-50'"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition">
                    All Categories
                </button>

                @foreach ($categories as $cat)
                <button type="button" @click="activeCategory = '{{ $cat['slug'] }}'" :class="activeCategory === '{{ $cat['slug'] }}'
                            ? 'bg-emerald-900 text-white shadow-sm'
                            : 'bg-white text-emerald-950 ring-1 ring-emerald-900/20 hover:bg-emerald-50'"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition">
                    {{ $cat['name'] }}
                </button>
                @endforeach
            </div>
        </div>

        <div class="mt-7 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($categories as $cat)
            <div @click="activeCategory = '{{ $cat['slug'] }}'"
                :class="activeCategory === '{{ $cat['slug'] }}' ? '{{ $cat['ringActive'] }}' : 'ring-1 ring-emerald-900/15 bg-white'"
                class="group flex cursor-pointer flex-col justify-between rounded-2xl p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <div
                            class="flex h-11 w-11 items-center justify-center rounded-xl transition {{ $cat['iconBg'] }}">
                            <x-icon name="{{ $cat['icon'] }}" class="h-5 w-5" />
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $cat['badgeBg'] }}">
                            {{ $cat['count'] }}
                        </span>
                    </div>

                    <h3 class="mt-4 text-base font-bold text-slate-900">
                        {{ $cat['name'] }}
                    </h3>
                    <p class="text-xs font-semibold text-emerald-800">
                        {{ $cat['tag'] }}
                    </p>
                    <p class="mt-2 text-xs leading-5 text-slate-600">
                        {{ $cat['description'] }}
                    </p>
                </div>

                <a href="#ongoing-projects"
                    class="mt-5 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-900 group-hover:underline">
                    <span>View Projects</span>
                    <x-icon name="arrow-right" class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" />
                </a>
            </div>
            @endforeach
        </div>
    </section>


    {{-- =========================================================
    ONGOING PROJECTS SECTION
    ========================================================= --}}
    <section id="ongoing-projects" class="border-y border-emerald-900/15 bg-emerald-200/55 py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <span
                        class="inline-block rounded-full bg-emerald-900 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-white">
                        Active Support
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">
                        Ongoing Projects
                    </h2>
                    <p class="mt-1 text-sm text-emerald-900/80">
                        Projects currently accepting applications and donations.
                    </p>
                </div>
            </div>

            <div class="mt-7 grid grid-cols-1 gap-6 md:grid-cols-3">
                @foreach ($ongoingItems as $project)
                <article x-show="activeCategory === 'all' || activeCategory === '{{ $project->category_slug }}'"
                    x-transition.opacity
                    class="flex flex-col justify-between rounded-2xl border border-emerald-900/15 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-lg bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-900">
                                {{ $project->category }}
                            </span>

                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-700 px-2.5 py-1 text-[11px] font-semibold text-white">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-200"></span>
                                Ongoing
                            </span>
                        </div>

                        <h3 class="mt-4 text-lg font-bold leading-snug text-slate-900">
                            {{ $project->title }}
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            {{ $project->summary }}
                        </p>

                        {{-- Funding Progress Indicator --}}
                        <div class="mt-5 rounded-xl bg-emerald-50 p-3.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-emerald-900">{{ $project->window }}</span>
                                <span class="font-bold text-emerald-950">{{ $project->raised_percent }}% funded</span>
                            </div>
                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-emerald-200">
                                <div class="h-full rounded-full bg-emerald-800"
                                    style="width: {{ $project->raised_percent }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4">
                        <a href="{{ $project->url ?? route('register') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">
                            <span>View Details</span>
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>

                        <span class="text-[11px] font-semibold text-emerald-800">
                            Verified program
                        </span>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </section>


    {{-- =========================================================
    COMPLETED PROJECTS SECTION
    ========================================================= --}}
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
            @guest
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
            @else
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-6 py-3 text-sm font-semibold text-emerald-950 shadow-sm transition hover:bg-emerald-50">
                <x-icon name="heart-pulse" class="h-4 w-4 text-emerald-800" />
                <span>Donate Now</span>
            </a>

            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-300/45 bg-emerald-800/70 px-6 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">
                <span>Apply for Assistance</span>
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
            @endguest
        </div>
    </section>

</div>

@endsection