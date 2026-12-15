@extends('layouts.public')

@section('title', 'Home')

@section('content')

@php
$categories = ($publicCategories ?? collect());
$ongoingItems = ($publicProjects ?? collect())->take(4);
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
}" class="min-h-screen bg-[#F4F8F5] text-[#26332F]">
    {{-- =========================================================
    RICH FOREST HERO SECTION
    ========================================================= --}}
    <section
        class="relative isolate min-h-[500px] w-full overflow-hidden bg-cover bg-center bg-no-repeat text-white sm:min-h-[560px]"
        style="background-image:
        linear-gradient(
            90deg,
            rgba(12, 37, 31, 0.88) 0%,
            rgba(12, 37, 31, 0.65) 55%,
            rgba(12, 37, 31, 0.20) 100%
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
    <section id="categories" @mouseenter="onMouseEnter()" @mouseleave="onMouseLeave()" class="w-full bg-emerald-200/55 py-7 sm:py-8">
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div>
                <span class="inline-flex rounded-full bg-[#173F35] px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-white">
                    Support Pillars
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-[#173F35]">Categories</h2>
                <p class="mt-2 text-sm text-[#173F35]/75">Explore support areas and the projects within each one.</p>
            </div>

            <div
                @pointerdown="startDrag($event)"
                @pointermove="moveDrag($event)"
                @pointerup="endDrag()"
                @pointercancel="endDrag()"
                @click.capture="guardCardClick($event)"
                class="mt-6 overflow-hidden px-2 touch-pan-y"
            >
                <div
                    x-ref="categoryTrack"
                    @transitionend.self="finishSlide($event)"
                    :style="'transform: translate3d(' + (-slidePosition * slideStep + dragDelta) + 'px, 0, 0); transition: ' + (isAnimating && !isDragging ? 'transform 0.45s ease-in-out' : 'none')"
                    class="flex gap-4"
                >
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
                                'description' => 'Providing essential educational aid, school supplies, scholarships, and learning resource support for students.',
                            ],
                            str_contains($name, 'emergency') => [
                                'icon' => 'house',
                                'description' => 'Rapid assistance for families recovering from unexpected emergencies, shelter repair, and urgent household aid.',
                            ],
                            str_contains($name, 'health') => [
                                'icon' => 'stethoscope',
                                'description' => 'Connecting individuals and vulnerable families with essential medical care, treatment, health supplies, and wellness resources.',
                            ],
                            str_contains($name, 'living') || str_contains($name, 'expense') => [
                                'icon' => 'coins',
                                'description' => 'Short-term financial support for essential household costs, food security, and immediate living assistance during crises.',
                            ],
                            default => [
                                'icon' => 'layers',
                                'description' => $cat->description ?: 'Explore active projects in this support category.',
                            ],
                        };
                    @endphp

                    <article
                        @click="activeCategory = '{{ $cat->id }}'"
                        :class="activeCategory === '{{ $cat->id }}' ? 'border-[#173F35] ring-1 ring-[#173F35]/10' : 'border-slate-200/80'"
                        class="flex h-[280px] min-w-0 shrink-0 basis-full cursor-pointer flex-col items-center rounded-2xl border bg-white px-4 pb-3 pt-5 text-center shadow-[0_8px_24px_rgba(23,63,53,0.07)] transition duration-200 hover:-translate-y-1 hover:shadow-[0_14px_32px_rgba(23,63,53,0.12)] sm:basis-[calc((100%_-_1rem)/2)] lg:basis-[calc((100%_-_3rem)/4)]"
                    >
                        @if ($categoryImage)
                            <img src="{{ route('categories.image', ['id' => $cat->id, 'v' => $categoryImage->cacheVersion()]) }}"
                                alt="{{ $cat->name }}"
                                loading="lazy"
                                class="h-14 w-14 shrink-0 rounded-full border-4 border-white bg-[#D1FAE5] object-cover shadow-[0_4px_14px_rgba(23,63,53,0.12)]">
                        @else
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#D1FAE5] text-[#173F35]">
                                <x-icon :name="$categoryCopy['icon']" class="h-7 w-7" />
                            </span>
                        @endif

                        <span class="mt-2 rounded-full bg-[#ECFDF5] px-3 py-1 text-xs font-bold text-[#173F35]">
                            {{ $cat->active_projects_count }}
                            {{ \Illuminate\Support\Str::plural('project', $cat->active_projects_count) }}
                        </span>

                        <h3 class="mt-2 min-h-8 text-base font-extrabold leading-snug text-[#173F35]">
                            {{ $cat->name }}
                        </h3>

                        <p class="mt-1 line-clamp-3 min-h-14 text-sm leading-5 text-slate-600">
                            {{ $categoryCopy['description'] }}
                        </p>

                        <a href="{{ route('public.projects.index', ['category' => $cat->id]) }}"
                            class="mt-auto inline-flex items-center gap-2 border-t border-slate-100 pt-3 text-sm font-extrabold text-[#173F35] transition hover:gap-3 hover:text-emerald-700"
                            @click.stop>
                            Explore Projects
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </article>
                @empty
                    <p class="w-full shrink-0 rounded-2xl border border-dashed border-[#173F35]/20 bg-white p-6 text-center text-sm text-slate-600">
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
    <section id="ongoing-projects" class="w-full border-y border-emerald-900/15 bg-emerald-200/55 py-14">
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


            <div class="mx-auto mt-7 grid w-full max-w-6xl auto-rows-[220px] grid-cols-1 items-stretch gap-4 sm:auto-rows-[340px] sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($ongoingItems as $project)
                <div x-show="activeCategory === 'all' || activeCategory === '{{ $project->category_id }}'"
                    x-transition.opacity class="flex h-full min-w-0">
                    @include('user.projects.partials.card', [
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

    <section id="how-it-works" class="w-full bg-emerald-200/55 py-16">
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
        </div>
    </section>

    <section id="join-our-team" class="w-full bg-emerald-200/55 px-4 py-16 text-emerald-950 sm:px-6 lg:px-8">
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
    ? route('role-applications.create')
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
        class="w-full border-emerald-900/15 bg-emerald-200/55 py-14">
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
    <section id="about-us" class="w-full bg-emerald-200/55 py-12">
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
        </div>
    </section>

    {{-- =========================================================
    MAKE A DIFFERENCE CTA BANNER
    ========================================================= --}}
    <section id="cta-banner" class="w-full bg-emerald-200/55 pt-2 pb-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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
        </div>
    </section>

</div>

@endsection