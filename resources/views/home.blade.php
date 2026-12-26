@extends('layouts.public')

@section('title', 'Home')

@inject('fundTotals', 'App\Services\ProjectFundTotals')

@section('content')

@php
$categories = ($publicCategories ?? collect());
$ongoingItems = ($publicProjects ?? collect())->take(4);
$donationTargetsReached = $fundTotals->targetReachedByProjects($ongoingItems);
$completedItems = $completedProjects ?? collect();
$categoryCount = $categories->count();
@endphp

<div x-data="{
    activeCategory: 'all',
    categoryCount: {{ $categoryCount }},
    activeSlide: 0,
    slidePosition: 0,
    cloneCount: 0,
    slideStep: 0,
    dragStartX: 0,
    dragDelta: 0,
    isDragging: false,
    hasDragged: false,
    suppressClick: false,
    isAnimating: false,
    isHovered: false,
    autoPlayTimer: null,
    resumeTimer: null,
    resizeHandler: null,
    init() {
        this.$nextTick(() => {
            const track = this.$refs.categoryTrack;
            const cards = Array.from(track.children);

            if (cards.length > 1) {
                this.cloneCount = Math.min(4, cards.length);
                track.prepend(...cards.slice(-this.cloneCount).map(card => card.cloneNode(true)));
                track.append(...cards.slice(0, this.cloneCount).map(card => card.cloneNode(true)));
                this.slidePosition = this.cloneCount;
            }

            this.resizeHandler = () => {
                this.isAnimating = false;
                this.isDragging = false;
                this.dragDelta = 0;
                this.slidePosition = this.cloneCount + this.activeSlide;
                this.measureSlide();
            };
            window.addEventListener('resize', this.resizeHandler);
            this.measureSlide();
            this.scheduleAutoPlay();
        });
    },
    destroy() {
        window.removeEventListener('resize', this.resizeHandler);
        window.clearTimeout(this.autoPlayTimer);
        window.clearTimeout(this.resumeTimer);
    },
    measureSlide() {
        const card = this.$refs.categoryTrack.children[this.slidePosition];
        if (!card) return;

        const gap = parseFloat(window.getComputedStyle(this.$refs.categoryTrack).columnGap) || 0;
        this.slideStep = card.getBoundingClientRect().width + gap;
    },
    slideBy(amount, manual = true) {
        if (manual) this.pauseAfterInteraction();
        if (this.categoryCount < 2 || this.isAnimating) return;

        this.isAnimating = true;
        this.slidePosition += amount;
        this.activeSlide = (this.activeSlide + amount + this.categoryCount) % this.categoryCount;
    },
    goToSlide(index) {
        this.pauseAfterInteraction();
        if (index === this.activeSlide) return;

        this.isAnimating = true;
        this.activeSlide = index;
        this.slidePosition = this.cloneCount + index;
    },
    finishSlide(event) {
        if (event.propertyName !== 'transform') return;

        if (this.slidePosition >= this.cloneCount + this.categoryCount) {
            this.isAnimating = false;
            this.slidePosition = this.cloneCount;
        } else if (this.slidePosition < this.cloneCount) {
            this.isAnimating = false;
            this.slidePosition = this.cloneCount + this.categoryCount - 1;
        } else {
            this.isAnimating = false;
        }
    },
    scheduleAutoPlay() {
        if (this.categoryCount < 2 || this.isHovered || this.autoPlayTimer) return;

        this.autoPlayTimer = window.setTimeout(() => {
            this.autoPlayTimer = null;
            if (this.isHovered) return;
            this.slideBy(1, false);
            this.scheduleAutoPlay();
        }, 3500);
    },
    pauseAutoPlay() {
        window.clearTimeout(this.autoPlayTimer);
        this.autoPlayTimer = null;
    },
    pauseAfterInteraction() {
        this.pauseAutoPlay();
        window.clearTimeout(this.resumeTimer);
        this.resumeTimer = window.setTimeout(() => {
            this.resumeTimer = null;
            if (!this.isHovered) this.scheduleAutoPlay();
        }, 3500);
    },
    onMouseEnter() {
        this.isHovered = true;
        this.pauseAutoPlay();
    },
    onMouseLeave() {
        this.isHovered = false;
        if (!this.resumeTimer) this.scheduleAutoPlay();
    },
    startDrag(event) {
        if (event.button !== undefined && event.button !== 0) return;

        this.isDragging = true;
        this.hasDragged = false;
        this.dragStartX = event.clientX;
        this.dragDelta = 0;
    },
    moveDrag(event) {
        if (!this.isDragging) return;

        this.dragDelta = event.clientX - this.dragStartX;
        if (Math.abs(this.dragDelta) > 5 && !this.hasDragged) {
            this.hasDragged = true;
            this.pauseAfterInteraction();
            this.isAnimating = false;
            if (event.currentTarget.setPointerCapture) {
                event.currentTarget.setPointerCapture(event.pointerId);
            }
        }
        if (this.hasDragged && event.cancelable) event.preventDefault();
    },
    endDrag() {
        if (!this.isDragging) return;

        const delta = this.dragDelta;
        this.isDragging = false;

        if (this.hasDragged) {
            this.suppressClick = true;
            window.setTimeout(() => this.suppressClick = false, 400);
        }

        if (Math.abs(delta) > 50 && this.categoryCount > 1) {
            this.dragDelta = 0;
            this.slideBy(delta < 0 ? 1 : -1);
        } else if (this.hasDragged) {
            this.dragDelta = 0;
            this.isAnimating = true;
        } else {
            this.dragDelta = 0;
        }
    },
    guardCardClick(event) {
        if (!this.suppressClick) return;
        event.preventDefault();
        event.stopPropagation();
    }
}" class="min-h-screen bg-emerald-100 text-[#26332F]">
    {{-- =========================================================
    RICH FOREST HERO SECTION
    ========================================================= --}}
    <section
        class="relative isolate min-h-[500px] w-full overflow-hidden bg-cover bg-center bg-no-repeat text-white sm:min-h-[560px]"
        style="background-image:
        linear-gradient(
            90deg,
            rgba(6, 32, 25, 0.94) 0%,
            rgba(10, 48, 37, 0.88) 55%,
            rgba(10, 48, 37, 0.76) 100%
        ),
        url('{{ asset('images/home-hero.png') }}');">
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
                        <a href="{{ route('public.projects.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-emerald-900 transition hover:bg-[#FFE07D]">

                            <span>Explore Programs</span>

                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>

                        <a href="{{ route('public.projects.index') }}"
                            class="inline-flex items-center justify-center rounded-full border border-white/40 bg-white/10 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/20">
                            Apply or Donate
                        </a>
                    </div>
                </div>

                <aside class="lg:col-span-5 lg:pl-8">
                    <div
                        class="mx-auto max-w-md rounded-3xl border border-white/20 bg-white/10 p-4 shadow-xl backdrop-blur-md sm:p-5">
                        <h2 class="px-2 text-sm font-bold text-white">Where your support goes</h2>
                        <div class="mt-4 space-y-3">
                            @forelse ($categories->take(3) as $category)
                            <article class="flex items-center gap-3 rounded-2xl bg-white/10 p-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-300 text-emerald-950">
                                    <x-icon name="layers" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-bold text-white">{{ $category->name }}</h3>
                                    <p class="mt-1 text-xs text-emerald-50/85">
                                        {{ $category->active_projects_count }}
                                        {{ \Illuminate\Support\Str::plural('active project',
                                        $category->active_projects_count) }}
                                    </p>
                                </div>
                            </article>
                            @empty
                            <p class="rounded-2xl bg-white/10 p-4 text-sm leading-6 text-emerald-50">
                                Explore public projects and discover the support programs available.
                            </p>
                            @endforelse
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>


    {{-- =========================================================
    CATEGORIES & FILTER BAR (COLOR-CODED)
    ========================================================= --}}
    <section id="categories" @mouseenter="onMouseEnter()" @mouseleave="onMouseLeave()"
        class="w-full bg-emerald-100 py-8 sm:py-10">
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div>
                <span
                    class="inline-flex rounded-full bg-[#173F35] px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-white">
                    Support Pillars
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-[#173F35]">Categories</h2>
                <p class="mt-2 text-sm text-[#173F35]/75">Explore support areas and the projects within each one.</p>
            </div>

            <div @pointerdown="startDrag($event)" @pointermove="moveDrag($event)" @pointerup="endDrag()"
                @pointercancel="endDrag()" @click.capture="guardCardClick($event)"
                class="mt-6 overflow-hidden px-2 touch-pan-y">
                <div x-ref="categoryTrack" @transitionend.self="finishSlide($event)"
                    :style="'transform: translate3d(' + (-slidePosition * slideStep + dragDelta) + 'px, 0, 0); transition: ' + (isAnimating && !isDragging ? 'transform 0.45s ease-in-out' : 'none')"
                    class="flex gap-4">
                    @forelse ($categories as $cat)
                    @php
                    $name = strtolower($cat->name);
                    $categoryImage = $cat->media->first(fn ($media) => in_array(
                    $media->mime_type,
                    ['image/jpeg', 'image/png', 'image/webp'],
                    true
                    ));
                    $categoryCopy = match (true) {
                    str_contains($name, 'education') => [
                    'icon' => 'graduation-cap',
                    'description' => 'Providing essential educational aid, school supplies, scholarships, and learning
                    resource support for students.',
                    ],
                    str_contains($name, 'emergency') => [
                    'icon' => 'house',
                    'description' => 'Rapid assistance for families recovering from unexpected emergencies, shelter
                    repair, and urgent household aid.',
                    ],
                    str_contains($name, 'health') => [
                    'icon' => 'stethoscope',
                    'description' => 'Connecting individuals and vulnerable families with essential medical care,
                    treatment, health supplies, and wellness resources.',
                    ],
                    str_contains($name, 'living') || str_contains($name, 'expense') => [
                    'icon' => 'coins',
                    'description' => 'Short-term financial support for essential household costs, food security, and
                    immediate living assistance during crises.',
                    ],
                    default => [
                    'icon' => 'layers',
                    'description' => $cat->description ?: 'Explore active projects in this support category.',
                    ],
                    };
                    @endphp

                    <article @click="activeCategory = '{{ $cat->id }}'"
                        :class="activeCategory === '{{ $cat->id }}' ? 'border-emerald-800 ring-1 ring-emerald-800/10' : 'border-emerald-900/10'"
                        class="flex h-[320px] min-w-0 shrink-0 basis-full cursor-pointer flex-col overflow-hidden rounded-2xl border bg-white text-left shadow-[0_10px_30px_rgba(10,61,49,0.08)] transition duration-200 hover:-translate-y-1 hover:shadow-[0_16px_34px_rgba(10,61,49,0.14)] sm:basis-[calc((100%_-_1rem)/2)] lg:basis-[calc((100%_-_3rem)/4)]">
                        <div class="relative h-28 w-full shrink-0 bg-emerald-100">
                            @if ($categoryImage)
                            <img src="{{ route('categories.image', ['id' => $cat->id, 'v' => $categoryImage->cacheVersion()]) }}"
                                alt="{{ $cat->name }}" loading="lazy" class="h-full w-full object-cover">
                            @else
                            <div
                                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-emerald-50 via-amber-50 to-sky-100 text-emerald-800">
                                <x-icon :name="$categoryCopy['icon']" class="h-10 w-10" />
                            </div>
                            @endif
                            <span
                                class="absolute right-3 top-3 rounded-full bg-emerald-900 px-2.5 py-1 text-[10px] font-bold text-white shadow-sm">
                                {{ $cat->active_projects_count }}
                                {{ \Illuminate\Support\Str::plural('project', $cat->active_projects_count) }}
                            </span>
                        </div>

                        <div class="flex min-h-0 flex-1 flex-col p-4">
                            <h3 class="min-h-10 text-sm font-extrabold leading-snug text-emerald-950">
                                {{ $cat->name }}
                            </h3>
                            <p class="mt-1 line-clamp-3 text-xs leading-5 text-slate-600">
                                {{ $categoryCopy['description'] }}
                            </p>
                            <a href="{{ route('public.projects.index', ['category' => $cat->id]) }}"
                                class="mt-auto inline-flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-bold text-emerald-900 transition hover:text-emerald-700"
                                @click.stop>
                                Explore Projects
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        </div>
                    </article>
                    @empty
                    <p
                        class="w-full shrink-0 rounded-2xl border border-dashed border-[#173F35]/20 bg-white p-6 text-center text-sm text-slate-600">
                        No active categories are currently available.
                    </p>
                    @endforelse
                </div>
            </div>

            <button type="button" aria-label="Previous categories" @click="slideBy(-1)"
                class="absolute left-2 top-[58%] hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-[#173F35]/30 bg-white text-[#173F35] shadow-sm transition hover:border-[#173F35] hover:bg-[#ECFDF5] lg:flex">
                <x-icon name="arrow-left" class="h-5 w-5" />
            </button>
            <button type="button" aria-label="Next categories" @click="slideBy(1)"
                class="absolute right-2 top-[58%] hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-[#173F35]/30 bg-white text-[#173F35] shadow-sm transition hover:border-[#173F35] hover:bg-[#ECFDF5] lg:flex">
                <x-icon name="arrow-right" class="h-5 w-5" />
            </button>

            <div class="mt-6 flex items-center justify-center gap-2" aria-label="Category pages">
                @foreach ($categories as $category)
                <button type="button" @click="goToSlide({{ $loop->index }})"
                    :class="activeSlide === {{ $loop->index }} ? 'w-5 bg-[#173F35]' : 'w-2.5 bg-[#173F35]/25'"
                    class="h-2.5 rounded-full transition-all"
                    aria-label="Show category {{ $loop->iteration }}"></button>
                @endforeach
            </div>
        </div>
    </section>


    {{-- =========================================================
    ONGOING PROJECTS SECTION
    ========================================================= --}}
    <section id="ongoing-projects" class="w-full border-y border-emerald-900/10 bg-emerald-100 py-14 pb-6">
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


            <div
                class="mx-auto mt-7 grid w-full max-w-6xl auto-rows-[220px] grid-cols-1 items-stretch gap-4 sm:auto-rows-[340px] sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($ongoingItems as $project)
                <div x-show="activeCategory === 'all' || activeCategory === '{{ $project->category_id }}'"
                    x-transition.opacity class="flex h-full min-w-0">
                    @include('user.projects.partials.card', [
                    'project' => $project,
                    'targetReached' => $donationTargetsReached->get($project->getKey(), false),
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

    <section id="how-it-works" class="w-full bg-emerald-100 py-16 pt-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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
                ['number' => '1', 'icon' => 'user-round', 'title' => 'Create your account', 'description' => 'Sign up to
                explore projects, contribute, or apply to join our team.'],
                ['number' => '2', 'icon' => 'users', 'title' => 'Choose your path', 'description' => 'Select a role that
                matches how you would like to support our foundation.'],
                ['number' => '3', 'icon' => 'check-circle', 'title' => 'Make an impact', 'description' => 'Our team
                reviews
                position applications, then approved members can get involved.'],
                ] as $step)
                <article
                    class="relative overflow-hidden rounded-2xl border border-emerald-900/10 bg-white p-6 shadow-[0_12px_30px_rgba(10,61,49,0.07)]">
                    <span
                        class="pointer-events-none absolute right-3 top-0 text-[112px] font-black leading-none text-emerald-900/5">
                        {{ $step['number'] }}
                    </span>
                    <div class="relative z-10">
                        <span
                            class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-800 text-amber-300">
                            <x-icon :name="$step['icon']" class="h-5 w-5" />
                        </span>
                        <h3 class="mt-5 text-lg font-bold text-emerald-950">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $step['description'] }}</p>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="general-support" class="w-full bg-emerald-200/55 px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div
            class="mx-auto max-w-7xl overflow-hidden rounded-[2rem] border border-white bg-white/70 shadow-[0_20px_56px_rgba(23,63,53,.12)]">
            <div class="grid grid-cols-1 items-center gap-8 p-6 sm:p-10 lg:grid-cols-3 lg:gap-0 lg:p-12">
                <div class="flex justify-center lg:col-span-1 lg:border-r lg:border-emerald-900/15 lg:pr-10">
                    <svg viewBox="0 0 280 230" class="h-auto w-full max-w-[280px]" role="img"
                        aria-label="Hands holding a heart">
                        <defs>
                            <linearGradient id="generalSupportHeart" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#34d399" />
                                <stop offset="1" stop-color="#047857" />
                            </linearGradient>
                        </defs>
                        <circle cx="140" cy="115" r="104" fill="#d1fae5" />
                        <path d="M18 190 C14 150 62 128 108 160 C96 204 52 216 18 190Z" fill="#16a34a" />
                        <path d="M262 190 C266 150 218 128 172 160 C184 204 228 216 262 190Z" fill="#15803d" />
                        <ellipse cx="104" cy="158" rx="52" ry="20" transform="rotate(32 104 158)" fill="#f8c79b" />
                        <ellipse cx="176" cy="158" rx="52" ry="20" transform="rotate(-32 176 158)" fill="#f4b883" />
                        <path
                            d="M140 52 C122 20 78 36 90 72 C98 98 140 120 140 120 C140 120 182 98 190 72 C202 36 158 20 140 52Z"
                            fill="url(#generalSupportHeart)" />
                        <g fill="#34d399">
                            <path
                                d="M62 62 c-5 -8 -18 -4 -15 6 c2 7 15 14 15 14 s13 -7 15 -14 c3 -10 -10 -14 -15 -6z" />
                            <path d="M222 48 c-4 -6 -14 -3 -12 5 c2 5 12 11 12 11 s10 -6 12 -11 c2 -8 -8 -11 -12 -5z" />
                            <path d="M234 104 c-3 -5 -11 -2 -9 4 c1 4 9 9 9 9 s8 -5 9 -9 c2 -6 -6 -9 -9 -4z" />
                        </g>
                    </svg>
                </div>
                <div class="lg:col-span-2 lg:pl-10">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-bold uppercase tracking-widest text-emerald-800">General
                            Support</span>
                        <span class="h-px w-16 bg-emerald-800/30"></span>
                    </div>
                    <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-emerald-950 sm:text-4xl">
                        Supporting More Than Projects
                    </h2>
                    <p class="mt-4 max-w-3xl text-base leading-7 text-slate-700 sm:text-lg sm:leading-8">
                        A portion of project donations is allocated to General Support according to our foundation’s
                        policy, helping us maintain essential operations and continue our mission.
                    </p>
                    <ul class="mt-7 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <li
                            class="flex flex-col items-center rounded-2xl bg-white p-4 text-center shadow-[0_8px_24px_rgba(23,63,53,.08)] ring-1 ring-emerald-900/5 transition duration-200 hover:-translate-y-1 motion-reduce:transform-none">
                            <span
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                                <x-icon name="layout-dashboard" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-3 text-sm font-bold leading-snug text-emerald-950">Administration</h3>
                            <p class="mt-1 text-xs text-slate-600">Essential operations</p>
                        </li>
                        <li
                            class="flex flex-col items-center rounded-2xl bg-white p-4 text-center shadow-[0_8px_24px_rgba(23,63,53,.08)] ring-1 ring-emerald-900/5 transition duration-200 hover:-translate-y-1 motion-reduce:transform-none">
                            <span
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                                <x-icon name="activity" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-3 text-sm font-bold leading-snug text-emerald-950">Technology &amp;
                                Maintenance</h3>
                            <p class="mt-1 text-xs text-slate-600">Digital services</p>
                        </li>
                        <li
                            class="flex flex-col items-center rounded-2xl bg-white p-4 text-center shadow-[0_8px_24px_rgba(23,63,53,.08)] ring-1 ring-emerald-900/5 transition duration-200 hover:-translate-y-1 motion-reduce:transform-none">
                            <span
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                                <x-icon name="file-text" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-3 text-sm font-bold leading-snug text-emerald-950">Essential Operations</h3>
                            <p class="mt-1 text-xs text-slate-600">Organizational activities</p>
                        </li>
                        <li
                            class="flex flex-col items-center rounded-2xl bg-white p-4 text-center shadow-[0_8px_24px_rgba(23,63,53,.08)] ring-1 ring-emerald-900/5 transition duration-200 hover:-translate-y-1 motion-reduce:transform-none">
                            <span
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-100 text-violet-700">
                                <x-icon name="shield" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-3 text-sm font-bold leading-snug text-emerald-950">Organizational
                                Sustainability</h3>
                            <p class="mt-1 text-xs text-slate-600">For long-term impact</p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="join-our-team"
        class="w-full bg-emerald-200/55 px-4 pb-12 pt-2 text-emerald-950 sm:px-6 sm:pb-16 lg:px-8">
        <div
            class="mx-auto max-w-7xl overflow-hidden rounded-[2rem] border border-white bg-white shadow-[0_20px_56px_rgba(23,63,53,.14)]">
            <div class="grid grid-cols-1 lg:grid-cols-3">
                <div class="relative min-h-[220px] lg:col-span-1 lg:min-h-full">
                    <img src="{{ asset('images/joinourteam.png') }}"
                        alt="HopeBridge volunteers working together in a community garden"
                        class="absolute inset-0 h-full w-full object-cover">
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-emerald-950/25 via-transparent to-transparent lg:bg-gradient-to-r lg:from-transparent lg:via-white/10 lg:to-white">
                    </div>
                </div>
                <div class="p-6 sm:p-10 lg:col-span-2 lg:py-12 lg:pl-6 lg:pr-12">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-bold uppercase tracking-widest text-emerald-800">Join Our Team</span>
                        <span class="h-px w-16 bg-emerald-800/30"></span>
                    </div>
                    <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-emerald-950 sm:text-4xl">
                        Be a Part of HopeBridge
                    </h2>
                    <p class="mt-3 max-w-xl text-base leading-7 text-slate-700">
                        Together, we can do more. Join our team and help create lasting change in our communities.
                    </p>
                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        <article
                            class="flex flex-col rounded-2xl bg-[#173F35] p-5 text-white shadow-lg shadow-emerald-900/20 transition duration-200 hover:-translate-y-1 hover:bg-emerald-800 motion-reduce:transform-none">
                            <span
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-300 text-emerald-950">
                                <x-icon name="activity" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-3 text-lg font-bold">Fund Manager</h3>
                            <p class="mt-1 flex-1 text-sm leading-6 text-emerald-50/90">
                                Help steward donations, track fund activity, and support transparent project
                                disbursements.
                            </p>
                            <a href="{{ auth()->check()
    ? route('role-applications.create')
    : route('register', ['role' => 'fund-manager']) }}"
                                class="mt-4 inline-flex min-h-10 items-center gap-2 text-sm font-bold text-amber-300 transition hover:text-amber-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">
                                Apply for Fund Manager
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        </article>
                        <article
                            class="flex flex-col rounded-2xl bg-emerald-50 p-5 text-slate-800 ring-1 ring-emerald-900/10 transition duration-200 hover:-translate-y-1 hover:bg-white motion-reduce:transform-none">
                            <span
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-100 text-violet-800">
                                <x-icon name="users-round" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-3 text-lg font-bold text-emerald-950">Assistant Admin</h3>
                            <p class="mt-1 flex-1 text-sm leading-6 text-slate-700">
                                Support assistance programs by helping review requests and coordinate project
                                activities.
                            </p>
                            <a href="{{ route('register', ['role' => 'assistant-admin']) }}"
                                class="mt-4 inline-flex min-h-10 items-center gap-2 text-sm font-bold text-emerald-900 transition hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                                Apply for Assistant Admin
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        </article>
                    </div>
                    <p class="mt-4 text-xs leading-5 text-slate-600">
                        Position applications require review. Create an account to submit your application.
                    </p>
                </div>
            </div>
        </div>
    </section>


    {{-- =========================================================
    COMPLETED PROJECTS SECTION
    ========================================================= --}}
    @if ($completedItems->isNotEmpty())
    <section id="completed-projects" class="w-full border-emerald-900/10 bg-emerald-100 py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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
        </div>
    </section>
    @endif
    {{-- =========================================================
    ABOUT US SECTION
    ========================================================= --}}
    <section id="about-us" class="w-full bg-emerald-100 py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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
                        Our foundation helps individuals and families who cannot afford essential education, healthcare,
                        or
                        basic living costs. Instead of complicated intermediaries, we focus on clear eligibility review,
                        dedicated project funds, and transparent financial tracking.
                    </p>

                    <p class="mt-3 text-sm leading-6 text-slate-600">
                        Every initiative operates with clear start-to-finish tracking and structured approval records so
                        contributors can see where support goes and applicants receive fair, timely assistance.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="#ongoing-projects"
                            class="inline-flex items-center gap-2 rounded-full bg-emerald-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-900 sm:text-sm">
                            <span>Browse Active Initiatives</span>
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>

                        <a href="#cta-banner"
                            class="inline-flex items-center gap-2 rounded-full border border-emerald-900/20 bg-white px-4 py-2.5 text-xs font-bold text-emerald-950 transition hover:bg-emerald-50 sm:text-sm">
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
        </div>
    </section>

    {{-- =========================================================
    MAKE A DIFFERENCE CTA BANNER
    ========================================================= --}}
    <section id="cta-banner"
        class="relative isolate w-full  bg-emerald-100 px-4 pb-48 pt-12 sm:px-6 sm:pb-28 sm:pt-20 lg:px-8 lg:pb-48">
        <div class="relative z-10 mx-auto -mt-8 max-w-6xl sm:-mt-10">
            <div
                class="rounded-3xl border border-white/20 bg-slate-800 px-6 py-10 text-center shadow-[0_24px_60px_rgba(15,23,42,0.28)] ring-1 ring-slate-950/10 sm:px-10 sm:py-12">
                <h2 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Ready to make a difference?
                </h2>
                <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-white/90 sm:text-base">
                    Donate to a project or apply for assistance. Every contribution is tracked from start to finish.
                </p>
                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('public.projects.index') }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-emerald-600 px-6 py-3 text-sm font-bold text-emerald-950 transition hover:bg-amber-200">
                        <x-icon name="heart-pulse" class="h-4 w-4" />
                        <span>Donate Now</span>
                    </a>

                    <a href="{{ route('public.projects.index') }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-white/50 bg-white/5 px-6 py-3 text-sm font-bold text-white transition hover:bg-white/15">
                        <span>Apply for Assistance</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        </div>
    </section>

</div>

@endsection