@extends('layouts.public')

@section('title', 'Join Our Team')

@section('content')

<div class="relative">

    {{-- Hero Section --}}
    <section class="relative isolate overflow-hidden bg-[#102D20] bg-cover bg-center px-5 py-20 sm:px-8 sm:py-28"
        style="background-image: url('{{ asset('images/hero.jpg') }}');">
        <div aria-hidden="true" class="absolute inset-0 z-0 bg-[#102D20]/80"></div>
        <div aria-hidden="true" class="absolute -right-24 -top-32 -z-10 h-96 w-96 rounded-full border-[48px] border-white/[0.04]"></div>
        <div aria-hidden="true" class="absolute -bottom-40 right-1/4 -z-10 h-80 w-80 rounded-full bg-emerald-500/10 blur-3xl"></div>
        <div class="relative z-10 mx-auto grid w-full max-w-7xl items-center gap-12 lg:grid-cols-[1.2fr_0.8fr]">
            <div class="max-w-3xl">
                <span
                    class="mb-6 inline-flex items-center rounded-full border border-white/20 bg-white/[0.08] px-4 py-2 text-xs font-bold tracking-[0.16em] text-emerald-100">
                    <span class="mr-2 h-2 w-2 rounded-full bg-emerald-400"></span>
                    MAKE A DIFFERENCE WITH US
                </span>

                <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                    Bring your skills.
                    <span class="block text-emerald-300">Help create real impact.</span>
                </h1>

                <p class="mt-6 max-w-2xl text-base leading-8 text-emerald-50/80 sm:text-lg">
                    Join a thoughtful team working to connect community resources with people who need support.
                    Your time and experience can help make that work stronger.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="#available-roles"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl bg-white px-6 py-3 font-semibold text-[#163322] transition hover:bg-emerald-50">
                        Explore Opportunities
                        <x-icon name="arrow-down" class="ml-2 h-5 w-5" />
                    </a>

                    <a href="#why-join-us"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/25 px-6 py-3 font-semibold text-white transition hover:bg-white/10">
                        Why Join Us?
                    </a>
                </div>
            </div>
            <aside class="hidden rounded-3xl border border-white/10 bg-white/[0.06] p-7 text-white backdrop-blur-sm lg:block">
                <span class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-300">Our purpose</span>
                <p class="mt-4 text-2xl font-semibold leading-9">
                    Better support starts with people who care about doing the work well.
                </p>
                <div class="mt-7 flex items-center gap-3 border-t border-white/10 pt-5 text-sm text-emerald-50/70">
                    <x-icon name="heart-handshake" class="h-5 w-5 text-emerald-300" />
                    Community-led. Mission-focused.
                </div>
            </aside>
        </div>
    </section>

    {{-- Main Content --}}
    <div class="bg-slate-50">

        {{-- Introduction --}}
        <section class="px-5 py-20 sm:px-8">
            <div class="mx-auto grid max-w-7xl items-center gap-12 lg:grid-cols-2">
                <div>
                    <span class="text-sm font-bold uppercase tracking-[0.2em] text-[#1F4730]">
                        Who We Are
                    </span>

                    <h2 class="mt-4 text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">
                        Together, We Can Build a Better Community
                    </h2>

                    <p class="mt-6 leading-8 text-slate-700">
                        Our foundation works to connect resources with people
                        who need support. We believe that transparency,
                        responsibility, and teamwork are essential to making
                        a lasting difference.
                    </p>

                    <p class="mt-4 leading-8 text-slate-700">
                        We welcome responsible individuals who are willing
                        to contribute their skills, time, and commitment
                        to our mission.
                    </p>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-xl sm:p-10">
                    <div class="grid grid-cols-2 gap-6">
                        <div class="rounded-2xl bg-emerald-50 p-6">
                            <x-icon name="heart-handshake" class="h-9 w-9 text-[#1F4730]" />
                            <h3 class="mt-4 font-bold text-slate-900">Community First</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                Supporting people and communities.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-emerald-50 p-6">
                            <x-icon name="shield-check" class="h-9 w-9 text-[#1F4730]" />
                            <h3 class="mt-4 font-bold text-slate-900">Transparency</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                Promoting responsible practices.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-emerald-50 p-6">
                            <x-icon name="users" class="h-9 w-9 text-[#1F4730]" />
                            <h3 class="mt-4 font-bold text-slate-900">Teamwork</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                Working together toward a goal.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-emerald-50 p-6">
                            <x-icon name="target" class="h-9 w-9 text-[#1F4730]" />
                            <h3 class="mt-4 font-bold text-slate-900">Real Impact</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                Creating meaningful outcomes.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Why Join --}}
        <section id="why-join-us" class="border-y border-slate-200 bg-white px-5 py-20 sm:px-8">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto mb-12 max-w-2xl text-center">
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

                <div class="grid gap-6 md:grid-cols-3">
                    @foreach ([
                    ['icon' => 'heart-handshake', 'title' => 'Make an Impact', 'description' => 'Help ensure assistance
                    reaches people and communities who need it.'],
                    ['icon' => 'lightbulb', 'title' => 'Develop Your Skills', 'description' => 'Gain practical
                    experience in administration, coordination, and fund management.'],
                    ['icon' => 'users', 'title' => 'Work Together', 'description' => 'Collaborate with people who share
                    a commitment to meaningful community support.'],
                    ] as $item)
                    <div
                        class="rounded-2xl border border-slate-200 bg-slate-50 p-8 transition hover:-translate-y-1 hover:shadow-lg">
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
        <section id="available-roles" class="px-5 py-20 sm:px-8">
            <div class="mx-auto max-w-7xl">
                <div class="mb-12">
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

                <div class="grid gap-7 lg:grid-cols-2">

                    {{-- Assistance Admin --}}
                    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
                        <div class="bg-[#1F4730] p-8 text-white">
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

                        <div class="p-8">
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
                        <div class="bg-[#163B2A] p-8 text-white">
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

                        <div class="p-8">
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
        <section class="border-y border-slate-200 bg-white px-5 py-20 sm:px-8">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto mb-12 max-w-2xl text-center">
                    <span class="text-sm font-bold uppercase tracking-[0.2em] text-[#1F4730]">
                        How It Works
                    </span>
                    <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">
                        Application Process
                    </h2>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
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
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-7">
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
        <section class="bg-[#123B2A] px-5 py-20 text-center sm:px-8">
            <div class="mx-auto max-w-3xl">
                <h2 class="text-3xl font-bold text-white sm:text-4xl">
                    Ready to Make a Difference?
                </h2>
                <p class="mt-5 leading-7 text-white/85">
                    Take the next step and become part of a team working
                    toward a stronger and more supportive community.
                </p>

                @auth
                @if (auth()->user()->hasRole('user'))
                <a href="{{ route('role.role-applications.create', ['roleSlug' => 'user']) }}"
                    class="mt-8 inline-flex items-center rounded-xl bg-white px-8 py-4 font-bold text-[#1F4730] transition hover:bg-emerald-50">
                    Apply for a Role
                    <x-icon name="arrow-right" class="ml-2 h-5 w-5" />
                </a>
                @else
                <a href="{{ url('/') }}"
                    class="mt-8 inline-flex items-center rounded-xl bg-white px-8 py-4 font-bold text-[#1F4730] transition hover:bg-emerald-50">
                    Back to Home
                </a>
                @endif
                @else
                <a href="{{ route('login') }}"
                    class="mt-8 inline-flex items-center rounded-xl bg-white px-8 py-4 font-bold text-[#1F4730] transition hover:bg-emerald-50">
                    Login to Apply
                    <x-icon name="arrow-right" class="ml-2 h-5 w-5" />
                </a>
                @endauth
            </div>
        </section>

    </div>
</div>

@endsection
