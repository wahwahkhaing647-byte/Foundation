@extends('layouts.public')

@section('title', 'Join Our Team')

@section('content')

<div class="relative bg-[#F4F8F5]">

    {{-- Hero Section --}}
    <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 sm:pt-8 lg:px-8">
        <section aria-labelledby="join-title"
            class="relative isolate flex min-h-[420px] items-center overflow-hidden rounded-2xl bg-cover bg-center px-6 py-10 text-white shadow-lg sm:min-h-[460px] sm:px-10 lg:px-12"
            style="background-image: url('{{ asset('images/bdf1eb3c739e885d6b11b06d71a180e7.jpg') }}');">
            <div aria-hidden="true" class="absolute inset-0 z-0 bg-gradient-to-r from-[#102f28]/95 via-[#102f28]/75 to-[#102f28]/10"></div>
            <div class="relative z-10 max-w-2xl">
                <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#173F35]">
                    Join Our Team
                </span>
                <h1 id="join-title" class="mt-4 max-w-xl text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                    Bring your skills.
                    <span class="block">Help build a stronger community.</span>
                </h1>
                <p class="mt-3 max-w-xl text-sm leading-6 text-white/90 sm:text-base">
                    Join a passionate team working together to connect resources with families and communities in need.
                    Your experience, time, and dedication can make a real, lasting impact.
                </p>
                <p class="mt-5 inline-flex flex-wrap items-center gap-x-2 gap-y-1 rounded-full border border-white/20 bg-white/15 px-4 py-2 text-xs font-medium text-white backdrop-blur-sm sm:text-sm">
                    <span>Community-led</span><span aria-hidden="true">•</span>
                    <span>Mission-focused</span><span aria-hidden="true">•</span>
                    <span>Applications open</span>
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="#available-roles"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-[#163322] transition hover:bg-emerald-50">
                        Explore Open Roles
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    <a href="#application-process"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/25 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                        How We Work
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Main Content --}}
    <div class="bg-slate-50">

        {{-- Introduction --}}
        <section class="px-5 py-14 sm:px-8 sm:py-16">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto max-w-3xl text-center">
                    <span class="text-sm font-bold uppercase tracking-[0.2em] text-[#1F4730]">
                        Who We Are
                    </span>

                    <h2 class="mt-3 text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">
                        Together, We Can Build a Better Community
                    </h2>

                    <p class="mt-4 leading-7 text-slate-700">
                        Our foundation works to connect resources with people
                        who need support. We believe that transparency,
                        responsibility, and teamwork are essential to making
                        a lasting difference.
                    </p>

                    <p class="mt-3 leading-7 text-slate-700">
                        We welcome responsible individuals who are willing
                        to contribute their skills, time, and commitment
                        to our mission.
                    </p>
                </div>

                <div class="mt-8 rounded-3xl border border-slate-200 bg-white p-5 shadow-xl sm:p-7">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-2xl bg-emerald-50 p-4 sm:p-5">
                            <x-icon name="heart-handshake" class="h-8 w-8 text-[#1F4730]" />
                            <h3 class="mt-3 font-bold text-slate-900">Community First</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Supporting people and communities.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-emerald-50 p-4 sm:p-5">
                            <x-icon name="shield-check" class="h-8 w-8 text-[#1F4730]" />
                            <h3 class="mt-3 font-bold text-slate-900">Transparency</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Promoting responsible practices.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-emerald-50 p-4 sm:p-5">
                            <x-icon name="users" class="h-8 w-8 text-[#1F4730]" />
                            <h3 class="mt-3 font-bold text-slate-900">Teamwork</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Working together toward a goal.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-emerald-50 p-4 sm:p-5">
                            <x-icon name="target" class="h-8 w-8 text-[#1F4730]" />
                            <h3 class="mt-3 font-bold text-slate-900">Real Impact</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Creating meaningful outcomes.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Why Join --}}
        <section id="why-join-us" class="border-y border-slate-200 bg-white px-5 py-14 sm:px-8 sm:py-16">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto mb-8 max-w-2xl text-center">
                    <span class="text-sm font-bold uppercase tracking-[0.2em] text-[#1F4730]">
                        Why Join Us
                    </span>
                    <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">
                        Be Part of Something Meaningful
                    </h2>
                    <p class="mt-4 leading-7 text-slate-600">
                        Contribute your abilities while helping build a more supportive community.
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    @foreach ([
                    ['icon' => 'heart-handshake', 'title' => 'Make an Impact', 'description' => 'Help ensure assistance
                    reaches people and communities who need it.'],
                    ['icon' => 'lightbulb', 'title' => 'Develop Your Skills', 'description' => 'Gain practical
                    experience in administration, coordination, and fund management.'],
                    ['icon' => 'users', 'title' => 'Work Together', 'description' => 'Collaborate with people who share
                    a commitment to meaningful community support.'],
                    ] as $item)
                    <div
                        class="rounded-2xl border border-slate-200 bg-slate-50 p-6 transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-[#1F4730] text-white">
                            <x-icon :name="$item['icon']" class="h-7 w-7" />
                        </div>
                        <h3 class="mt-6 text-xl font-bold text-slate-900">
                            {{ $item['title'] }}
                        </h3>
                        <p class="mt-3 leading-7 text-slate-600">
                            {{ $item['description'] }}
                        </p>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Available Roles --}}
        <section id="available-roles" class="px-5 py-14 sm:px-8 sm:py-16">
            <div class="mx-auto max-w-7xl">
                <div class="mb-8">
                    <span class="text-sm font-bold uppercase tracking-[0.2em] text-[#1F4730]">
                        Opportunities
                    </span>
                    <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">
                        Available Roles
                    </h2>
                    <p class="mt-4 max-w-2xl leading-7 text-slate-600">
                        Explore the roles currently available within our foundation.
                        Each application is reviewed before the role is assigned.
                    </p>
                </div>

                <div class="grid gap-5 lg:grid-cols-2">

                    {{-- Assistance Admin --}}
                    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
                        <div class="bg-[#1F4730] p-6 text-white">
                            <div class="flex items-center justify-between">
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15">
                                    <x-icon name="clipboard-check" class="h-8 w-8" />
                                </div>
                                <span class="rounded-full border border-white/30 px-4 py-1.5 text-xs font-semibold">
                                    APPLICATION REQUIRED
                                </span>
                            </div>
                            <h3 class="mt-6 text-2xl font-bold">Assistance Admin</h3>
                            <p class="mt-2 text-sm leading-6 text-white/85">
                                Help coordinate and review financial assistance applications.
                            </p>
                        </div>

                        <div class="p-6">
                            <h4 class="font-bold text-slate-900">Key Responsibilities</h4>
                            <ul class="mt-4 space-y-3 text-sm text-slate-700">
                                <li class="flex gap-3">
                                    <x-icon name="check-circle-2" class="h-5 w-5 shrink-0 text-[#1F4730]" />
                                    Review assistance applications and supporting documents.
                                </li>
                                <li class="flex gap-3">
                                    <x-icon name="check-circle-2" class="h-5 w-5 shrink-0 text-[#1F4730]" />
                                    Assess applicant information and eligibility.
                                </li>
                                <li class="flex gap-3">
                                    <x-icon name="check-circle-2" class="h-5 w-5 shrink-0 text-[#1F4730]" />
                                    Maintain accurate application records.
                                </li>
                            </ul>
                        </div>
                    </article>

                    {{-- Fund Manager --}}
                    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
                        <div class="bg-[#163B2A] p-6 text-white">
                            <div class="flex items-center justify-between">
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15">
                                    <x-icon name="wallet" class="h-8 w-8" />
                                </div>
                                <span class="rounded-full border border-white/30 px-4 py-1.5 text-xs font-semibold">
                                    APPLICATION REQUIRED
                                </span>
                            </div>
                            <h3 class="mt-6 text-2xl font-bold">Fund Manager</h3>
                            <p class="mt-2 text-sm leading-6 text-white/85">
                                Help manage project funds and maintain financial accountability.
                            </p>
                        </div>

                        <div class="p-6">
                            <h4 class="font-bold text-slate-900">Key Responsibilities</h4>
                            <ul class="mt-4 space-y-3 text-sm text-slate-700">
                                <li class="flex gap-3">
                                    <x-icon name="check-circle-2" class="h-5 w-5 shrink-0 text-[#1F4730]" />
                                    Monitor project donations and available balances.
                                </li>
                                <li class="flex gap-3">
                                    <x-icon name="check-circle-2" class="h-5 w-5 shrink-0 text-[#1F4730]" />
                                    Manage fund allocation and disbursement records.
                                </li>
                                <li class="flex gap-3">
                                    <x-icon name="check-circle-2" class="h-5 w-5 shrink-0 text-[#1F4730]" />
                                    Prepare transparent financial reports.
                                </li>
                            </ul>
                        </div>
                    </article>

                </div>
            </div>
        </section>

        {{-- Application Process --}}
        <section id="application-process" class="border-y border-slate-200 bg-white px-5 py-14 sm:px-8 sm:py-16">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto mb-8 max-w-2xl text-center">
                    <span class="text-sm font-bold uppercase tracking-[0.2em] text-[#1F4730]">
                        How It Works
                    </span>
                    <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">
                        Application Process
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                    ['number' => '01', 'title' => 'Create an Account', 'description' => 'Register or log in to your
                    foundation account.'],
                    ['number' => '02', 'title' => 'Choose a Role', 'description' => 'Select the role you want to apply
                    for.'],
                    ['number' => '03', 'title' => 'Submit Details', 'description' => 'Complete the form and provide
                    supporting information.'],
                    ['number' => '04', 'title' => 'Wait for Review', 'description' => 'The Super Admin reviews your
                    application and makes a decision.'],
                    ] as $step)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <span class="text-3xl font-extrabold text-[#1F4730]">
                            {{ $step['number'] }}
                        </span>
                        <h3 class="mt-5 font-bold text-slate-900">
                            {{ $step['title'] }}
                        </h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            {{ $step['description'] }}
                        </p>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Final CTA --}}
        <section class="relative isolate overflow-hidden bg-[#F4F8F5] px-5 py-14 sm:px-8 sm:py-16">
            <div class="relative mx-auto max-w-7xl">
                <div class="relative z-10 mx-auto max-w-5xl text-center">
                    <h2 class="text-3xl font-bold text-[#123B2A] sm:text-4xl">
                        Ready to Make a Difference?
                    </h2>
                    <p class="mx-auto mt-4 max-w-3xl leading-7 text-slate-700">
                        Take the next step and become part of a team working toward a stronger and more supportive community.
                    </p>

                    <div class="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row sm:flex-wrap">
                        @auth
                        @if (auth()->user()->hasRole('user'))
                        <a href="{{ route('role-applications.create') }}"
                            class="inline-flex min-h-12 items-center rounded-xl bg-[#1F4730] px-6 py-3 font-bold text-white shadow-sm transition hover:bg-[#163923]">
                            Apply for a Role
                            <x-icon name="arrow-right" class="ml-2 h-5 w-5" />
                        </a>
                        @else
                        <a href="{{ url('/') }}"
                            class="inline-flex min-h-12 items-center rounded-xl bg-[#1F4730] px-6 py-3 font-bold text-white shadow-sm transition hover:bg-[#163923]">
                            Back to Home
                        </a>
                        @endif
                        @else
                        <a href="{{ route('login') }}"
                            class="inline-flex min-h-12 items-center rounded-xl bg-[#1F4730] px-6 py-3 font-bold text-white shadow-sm transition hover:bg-[#163923]">
                            Login to Apply
                            <x-icon name="arrow-right" class="ml-2 h-5 w-5" />
                        </a>
                        @endauth

                        <a href="{{ route('public.contact') }}"
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-[#1F4730]/30 px-5 py-3 text-sm font-semibold text-[#1F4730] transition hover:bg-white/70">
                            Have questions? Contact Support
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>

                        <span class="text-sm text-slate-500">or</span>

                        <span class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-white/80 px-4 py-2 text-sm text-slate-700 shadow-sm">
                            <x-icon name="users" class="h-5 w-5 text-[#1F4730]" />
                            Join our community
                        </span>
                    </div>
                </div>

                <div class="pointer-events-none absolute bottom-0 right-0 hidden h-full w-[34%] lg:block" aria-hidden="true">
                    <img src="{{ asset('images/hero.jpg') }}" alt=""
                        class="h-full w-full object-cover object-center opacity-80 mix-blend-multiply">
                    <div class="absolute inset-0 bg-gradient-to-l from-[#F4F8F5]/10 to-[#F4F8F5]"></div>
                </div>
            </div>
        </section>

    </div>
</div>

@endsection
