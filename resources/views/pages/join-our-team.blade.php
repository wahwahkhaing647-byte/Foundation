@extends('layouts.public')

@section('title', 'Join Our Team')

@section('content')
@php
$canApplyToTeam = auth()->check() && auth()->user()->can('create', \App\Models\RoleRequestApplication::class);
$teamApplicationUrl = $canApplyToTeam
? route('role-applications.create')
: (auth()->guest() ? route('login') : route('home'));
$teamApplicationLabel = auth()->guest() || $canApplyToTeam ? 'Apply Now' : 'Back to Home';
@endphp

<div class="overflow-hidden bg-[#def7ed] text-[#173f35]">
    <section aria-labelledby="join-title" class="relative isolate overflow-hidden bg-[#e6f7e7]">
        <div aria-hidden="true"
            class="pointer-events-none absolute -left-20 top-8 h-48 w-48 rounded-full border-[28px] border-[#7bd5a0]/20">
        </div>
        <div class="mx-auto grid max-w-7xl items-center gap-5 px-4 py-6 sm:px-6 sm:py-8 md:grid-cols-2 lg:px-8">
            <div class="relative z-10 max-w-xl">
                <span class="inline-flex rounded-full bg-[#bce7b4] px-3 py-1 text-[11px] font-semibold text-[#17623b]">
                    Join Our Team
                </span>
                <h1 id="join-title"
                    class="mt-2 text-3xl font-bold leading-[1.05] tracking-tight text-[#104b34] sm:text-4xl lg:text-5xl">
                    Bring your skills.<br>
                    <span class="text-[#179447]">Help build a<br class="hidden sm:block"> stronger community.</span>
                </h1>
                <p class="mt-3 max-w-lg text-sm leading-5 text-[#33483d] sm:text-base">
                    Be part of our mission to support individuals and create positive change together.
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="#available-roles"
                        class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-full bg-[#08723d] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#075d34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2 focus-visible:ring-offset-[#e6f7e7]">
                        Explore Opportunities
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                    <a href="#our-story"
                        class="inline-flex min-h-9 items-center justify-center rounded-full border border-[#168348] px-4 py-2 text-xs font-semibold text-[#145b38] transition hover:bg-white/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2">
                        Learn More
                    </a>
                </div>
            </div>
            <div class="relative">
                <div aria-hidden="true" class="absolute -left-3 top-4 h-20 w-20 rounded-full bg-[#28a965]/25"></div>
                <div
                    class="absolute -left-3 -top-3 h-full w-full rounded-tl-[5rem] rounded-br-[5rem] border-[10px] border-[#37ad68]/70">
                </div>
                <img src="{{ asset('images/joinourteam.png') }}"
                    alt="A team bringing their hands together in a show of unity"
                    class="relative h-48 w-full rounded-tl-[5rem] rounded-br-[5rem] object-cover object-center shadow-md sm:h-56 md:h-64">
            </div>
        </div>
    </section>

    <section id="our-story" aria-labelledby="story-title"
        class="mx-auto grid max-w-7xl items-center gap-5 px-4 py-6 sm:px-6 md:grid-cols-2 lg:px-8">
        <div class="relative">
            <div aria-hidden="true" class="absolute -bottom-3 -left-3 h-14 w-14 rounded-full bg-[#61c984]/30"></div>
            <img src="{{ asset('images/image.png') }}" alt="A team meeting and planning community support together"
                class="relative h-auto w-full rounded-2xl shadow-sm">
        </div>
        <div class="max-w-xl">
            <p class="flex items-center gap-2 text-[11px] font-semibold text-[#28704c]">
                <span aria-hidden="true" class="h-0.5 w-5 rounded-full bg-[#159447]"></span>
                About Our Foundation
            </p>
            <h2 id="story-title" class="mt-1 text-xl font-bold leading-tight tracking-tight text-[#104b34] sm:text-2xl">
                Together, We Can Build a Better Community
            </h2>
            <p class="mt-2 text-xs leading-4 text-[#3d4d43] sm:text-sm sm:leading-5">
                Our foundation connects financial support with people in need, including students, patients, and
                vulnerable families. Through the generosity of donors and the strength of our community, we work
                toward a fairer, kinder, and more hopeful future.
            </p>
            <a href="#why-join-us"
                class="mt-3 inline-flex min-h-8 items-center gap-1.5 rounded-full bg-[#d7f0d0] px-4 py-1.5 text-[11px] font-semibold text-[#145b38] transition hover:bg-[#c5e9bb]">
                Our Impact
                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>
    </section>

    <section aria-labelledby="values-title" class="mx-auto max-w-7xl px-4 pb-5 sm:px-6 lg:px-8">
        <div class="mb-3 flex items-center justify-center gap-3">
            <span aria-hidden="true" class="h-px w-14 bg-gradient-to-r from-transparent to-[#249a58] sm:w-24"></span>
            <h2 id="values-title" class="text-center text-xl font-bold tracking-tight text-[#104b34] sm:text-2xl">Our
                Core Values</h2>
            <span aria-hidden="true" class="h-px w-14 bg-gradient-to-l from-transparent to-[#249a58] sm:w-24"></span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
            <article
                class="rounded-xl border border-white/80 bg-white/80 px-3 py-3 text-center shadow-[0_6px_20px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[#d9f2d4] text-[#118143]">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path
                            d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.9-8.6a5.5 5.5 0 0 0-.1-7.8Z" />
                    </svg>
                </span>
                <h3 class="mt-1.5 text-sm font-bold text-[#174c34]">Community First</h3>
                <p class="mt-0.5 text-[10px] leading-4 text-[#4c5a50]">We put people and communities at the heart of
                    everything we do.</p>
            </article>
            <article
                class="rounded-xl border border-white/80 bg-white/80 px-3 py-3 text-center shadow-[0_6px_20px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[#d9f2d4] text-[#118143]">
                    <x-icon name="shield" class="h-6 w-6" />
                </span>
                <h3 class="mt-1.5 text-sm font-bold text-[#174c34]">Transparency</h3>
                <p class="mt-0.5 text-[10px] leading-4 text-[#4c5a50]">We are committed to openness and accountability.
                </p>
            </article>
            <article
                class="rounded-xl border border-white/80 bg-white/80 px-3 py-3 text-center shadow-[0_6px_20px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[#d9f2d4] text-[#118143]">
                    <x-icon name="users" class="h-6 w-6" />
                </span>
                <h3 class="mt-1.5 text-sm font-bold text-[#174c34]">Teamwork</h3>
                <p class="mt-0.5 text-[10px] leading-4 text-[#4c5a50]">We achieve more by working together.</p>
            </article>
            <article
                class="rounded-xl border border-white/80 bg-white/80 px-3 py-3 text-center shadow-[0_6px_20px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[#d9f2d4] text-[#118143]">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 4c-8 0-14 3.8-14 10a6 6 0 0 0 6 6c6.2 0 8-8 8-16Z" />
                        <path d="M4 21c3-5 6-7 11-10" />
                    </svg>
                </span>
                <h3 class="mt-1.5 text-sm font-bold text-[#174c34]">Real Impact</h3>
                <p class="mt-0.5 text-[10px] leading-4 text-[#4c5a50]">We create lasting change for a brighter future.
                </p>
            </article>
        </div>
    </section>

    <section id="why-join-us" aria-labelledby="opportunities-title" class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
        <div class="mb-3 text-center">
            <h2 id="opportunities-title" class="text-xl font-bold tracking-tight text-[#104b34] sm:text-2xl">
                Be Part of Something Meaningful
            </h2>
            <p class="mt-1 text-xs text-[#3d5d4b] sm:text-sm">
                Explore our current opportunities and help us make a difference.
            </p>
        </div>
        <div id="available-roles" class="grid gap-3 md:grid-cols-2">
            @foreach ([
            [
            'icon' => 'file-text',
            'title' => 'Assistance Admin',
            'responsibilities' => [
            'Manage assistance applications and disbursements',
            'Support beneficiaries and donors',
            'Maintain accurate records',
            ],
            ],
            [
            'icon' => 'coins',
            'title' => 'Fund Manager',
            'responsibilities' => [
            'Oversee fund management and allocations',
            'Track financial transactions',
            'Generate reports and insights',
            ],
            ],
            ] as $role)
            <article
                class="grid min-h-28 grid-cols-[72px_1fr] items-center gap-3 rounded-2xl border border-white/90 bg-white/80 p-3 shadow-[0_6px_20px_rgba(14,70,43,0.07)] sm:grid-cols-[96px_1fr] sm:p-4">
                <span
                    class="flex h-[72px] w-[72px] items-center justify-center rounded-full bg-[#d9f2d4] text-[#118143] sm:h-24 sm:w-24">
                    <x-icon :name="$role['icon']" class="h-9 w-9 sm:h-11 sm:w-11" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <h3 class="text-sm font-bold text-[#174c34] sm:text-base">{{ $role['title'] }}</h3>
                        <span class="rounded-full bg-[#c9efd0] px-2.5 py-1 text-[9px] font-semibold text-[#17623b]">Open
                            Position</span>
                    </div>
                    <ul class="mt-1.5 space-y-0.5 text-[10px] leading-4 text-[#405548] sm:text-[11px]">
                        @foreach ($role['responsibilities'] as $responsibility)
                        <li class="flex items-start gap-1.5">
                            <x-icon name="check-circle" class="mt-0.5 h-3 w-3 shrink-0 text-[#16934f]" />
                            {{ $responsibility }}
                        </li>
                        @endforeach
                    </ul>
                    <a href="{{ $teamApplicationUrl }}"
                        class="mt-2 inline-flex min-h-7 items-center gap-1 rounded-full bg-[#08723d] px-3 py-1 text-[10px] font-semibold text-white transition hover:bg-[#075d34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2">
                        {{ $teamApplicationLabel }}
                        <x-icon name="arrow-right" class="h-3 w-3" />
                    </a>
                </div>
            </article>
            @endforeach
        </div>
    </section>

    <section id="application-process" aria-labelledby="process-title"
        class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
        <div class="mb-3 flex items-center justify-center gap-3">
            <span aria-hidden="true" class="h-px w-14 bg-gradient-to-r from-transparent to-[#249a58] sm:w-24"></span>
            <h2 id="process-title" class="text-center text-xl font-bold text-[#104b34] sm:text-2xl">Our Application
                Process</h2>
            <span aria-hidden="true" class="h-px w-14 bg-gradient-to-l from-transparent to-[#249a58] sm:w-24"></span>
        </div>
        <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
            ['icon' => 'user-round', 'number' => '1', 'title' => 'Create an Account', 'description' => 'Sign up to join
            our team.'],
            ['icon' => 'users', 'number' => '2', 'title' => 'Choose a Role', 'description' => 'Select the position you
            are interested in.'],
            ['icon' => 'file-text', 'number' => '3', 'title' => 'Submit Details', 'description' => 'Fill out the
            application form.'],
            ['icon' => 'check-circle', 'number' => '4', 'title' => 'Wait for Review', 'description' => 'We will get back
            to you soon.'],
            ] as $step)
            <li class="relative text-center">
                <span
                    class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-[#08723d] text-white shadow-sm sm:h-11 sm:w-11">
                    <x-icon :name="$step['icon']" class="h-5 w-5" />
                </span>
                <h3 class="mt-1.5 text-[11px] font-bold text-[#174c34]">{{ $step['number'] }}. {{ $step['title'] }}</h3>
                <p class="mt-0.5 text-[10px] leading-4 text-[#4c5a50]">{{ $step['description'] }}</p>
            </li>
            @endforeach
        </ol>
    </section>

    <section aria-labelledby="join-cta-title" class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
        <div
            class="relative isolate flex min-h-20 flex-col items-center justify-between gap-3 overflow-hidden rounded-2xl bg-[#075332] px-4 py-4 text-white shadow-md sm:flex-row sm:px-6">
            <img src="{{ asset('images/bdf1eb3c739e885d6b11b06d71a180e7.jpg') }}" alt="" aria-hidden="true"
                class="absolute inset-y-0 left-0 h-full w-full object-cover object-center opacity-30 sm:w-[38%]">
            <div aria-hidden="true"
                class="absolute inset-0 bg-gradient-to-r from-[#21a553]/40 via-[#075332]/85 to-[#075332]"></div>
            <div class="relative">
                <h2 id="join-cta-title" class="text-base font-bold sm:text-lg">Ready to Make a Difference?</h2>
                <p class="mt-0.5 text-[11px] text-emerald-50/90">Join our team and be part of a brighter tomorrow.</p>
            </div>
            <div class="relative flex flex-wrap justify-center gap-2">
                <a href="{{ $teamApplicationUrl }}"
                    class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-full bg-white px-4 py-2 text-[11px] font-semibold text-[#145b38] transition hover:bg-[#eaf6e4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#075332]">
                    {{ $teamApplicationLabel }}
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
                <a href="{{ route('public.contact') }}"
                    class="inline-flex min-h-9 items-center justify-center rounded-full border border-white/50 px-4 py-2 text-[11px] font-semibold text-white transition hover:bg-white/10">
                    Contact Us
                </a>
            </div>
        </div>
    </section>
</div>
@endsection

@section('public-footer')
<footer class="bg-[#064b30] text-emerald-50">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4 lg:gap-8">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2" aria-label="Foundation home">
                    <svg viewBox="0 0 48 48" class="h-9 w-9 text-white" fill="none" stroke="currentColor"
                        stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M24 41S5 30 5 17a10 10 0 0 1 19-4 10 10 0 0 1 19 4c0 13-19 24-19 24Z" />
                        <path d="M24 32V20m0 8c-5-6-10-6-10-6m10 3c5-7 11-7 11-7" />
                    </svg>
                    <span class="leading-tight">
                        <span class="block text-base font-bold text-white">Foundation</span>
                        <span class="block text-[9px] text-emerald-100/80">Together for a Better Tomorrow</span>
                    </span>
                </a>
            </div>
            <nav aria-label="Quick links">
                <h2 class="text-xs font-bold text-white">Quick Links</h2>
                <ul class="mt-2 space-y-1 text-[11px] text-emerald-100/85">
                    <li><a href="{{ route('home') }}" class="transition hover:text-white">Home</a></li>
                    <li><a href="{{ route('public.projects.index') }}" class="transition hover:text-white">Projects</a>
                    </li>
                    <li><a href="{{ route('public.about') }}" class="transition hover:text-white">About</a></li>
                    <li><a href="{{ route('join-our-team') }}" class="transition hover:text-white">Join Our Team</a>
                    </li>
                    <li><a href="{{ route('public.contact') }}" class="transition hover:text-white">Contact</a></li>
                </ul>
            </nav>
            <div>
                <h2 class="text-xs font-bold text-white">Get In Touch</h2>
                <ul class="mt-2 space-y-1.5 text-[11px] text-emerald-100/85">
                    <li class="flex items-start gap-2">
                        <x-icon name="mail" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                        <a href="mailto:{{ config('mail.from.address') }}"
                            class="break-all transition hover:text-white">
                            {{ config('mail.from.address') }}
                        </a>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="house" class="h-3.5 w-3.5 shrink-0" />
                        <span>Yangon, Myanmar</span>
                    </li>
                </ul>
            </div>
            <div>
                <h2 class="text-xs font-bold text-white">Our Promise</h2>
                <p class="mt-2 text-[11px] leading-4 text-emerald-100/85">
                    Building a kinder, healthier, and more hopeful world together.
                </p>
            </div>
        </div>
        <div
            class="mt-4 flex flex-col gap-1 border-t border-white/20 pt-3 text-[10px] text-emerald-100/75 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Foundation. All rights reserved.</p>
            <p>Building a kinder and more hopeful world.</p>
        </div>
    </div>
</footer>
@endsection