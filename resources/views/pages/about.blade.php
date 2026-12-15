@extends('layouts.public')

@section('title', 'About Us')

@section('content')
<div class="bg-[#F4F8F5] text-[#173F35]">
    <div class="mx-auto max-w-7xl px-4 pb-10 pt-6 sm:px-6 sm:pb-12 sm:pt-8 lg:px-8">
        <section aria-labelledby="about-title"
            class="relative isolate flex min-h-[310px] items-center overflow-hidden rounded-2xl bg-cover bg-center px-6 py-10 text-white shadow-lg sm:min-h-[350px] sm:px-10 lg:px-12"
            style="background-image: url('{{ asset('images/bdf1eb3c739e885d6b11b06d71a180e7.jpg') }}');">
            <div aria-hidden="true" class="absolute inset-0 z-0 bg-gradient-to-r from-[#102f28]/95 via-[#102f28]/75 to-[#102f28]/10"></div>
            <div class="relative z-10 max-w-2xl">
                <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#173F35]">
                    About Our Foundation
                </span>
                <h1 id="about-title" class="mt-4 max-w-xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl lg:text-5xl">
                    Community &amp; Educational Support Foundation
                </h1>
                <p class="mt-3 max-w-xl text-sm leading-6 text-white/90 sm:text-base">
                    Connecting compassionate donors with communities in need through education, healthcare, and essential support.
                </p>
                <p class="mt-5 inline-flex flex-wrap items-center gap-x-2 gap-y-1 rounded-full border border-white/20 bg-white/15 px-4 py-2 text-xs font-medium text-white backdrop-blur-sm sm:text-sm">
                    <span>Founded 2024</span><span aria-hidden="true">•</span>
                    <span>12+ Active Projects</span><span aria-hidden="true">•</span>
                    <span>4,500+ Lives Impacted</span>
                </p>
            </div>
        </section>

        <section aria-labelledby="mission-title" class="py-9 sm:py-11">
            <div class="text-center">
                <span class="rounded-full bg-[#d5f4e5] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#176b53]">Our Purpose</span>
                <h2 id="mission-title" class="mt-3 text-2xl font-bold tracking-tight text-[#173F35] sm:text-3xl">Our Mission</h2>
            </div>
            <div class="mt-6 grid items-center gap-6 md:grid-cols-2 md:gap-8">
                <blockquote class="rounded-xl border border-emerald-900/10 bg-white p-6 shadow-md sm:p-8">
                    <span aria-hidden="true" class="block h-9 text-5xl font-bold leading-none text-[#14785e]">“</span>
                    <p class="mt-2 text-base leading-7 text-slate-800 sm:text-lg">
                        We strive to empower individuals and families by providing transparent, accessible education, healthcare, and community support.
                    </p>
                </blockquote>
                <ul class="space-y-5 px-1 sm:px-3">
                    <li class="flex items-start gap-3">
                        <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-[#14785e]" />
                        <div>
                            <h3 class="font-bold text-slate-900">Empowering Communities</h3>
                            <p class="mt-1 text-sm leading-5 text-slate-600">Supporting grassroots education and localized family aid.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-[#14785e]" />
                        <div>
                            <h3 class="font-bold text-slate-900">Accessible Healthcare</h3>
                            <p class="mt-1 text-sm leading-5 text-slate-600">Facilitating essential medical care, treatment, and supplies.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-[#14785e]" />
                        <div>
                            <h3 class="font-bold text-slate-900">Transparent Impact</h3>
                            <p class="mt-1 text-sm leading-5 text-slate-600">Direct, accountable distribution with zero hidden fees.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <section aria-labelledby="commitment-title" class="border-t border-emerald-900/10 py-9 sm:py-11">
            <div class="text-center">
                <span class="rounded-full bg-[#d5f4e5] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#176b53]">Core Values</span>
                <h2 id="commitment-title" class="mt-3 text-2xl font-bold tracking-tight text-[#173F35] sm:text-3xl">Our Commitment</h2>
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article class="rounded-xl border border-emerald-900/10 bg-white p-6 text-center shadow-md">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#d9f7e9] text-[#14785e]">
                        <x-icon name="users" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-3 font-bold text-slate-900">Community First</h3>
                    <p class="mt-2 text-sm leading-5 text-slate-600">Support shaped around the needs of people and families, listening first to prioritize local priorities.</p>
                    <span class="mt-3 inline-flex rounded-full bg-[#d9f7e9] px-2.5 py-1 text-[11px] font-medium text-[#176b53]">Impact-Driven</span>
                </article>
                <article class="rounded-xl border border-emerald-900/10 bg-white p-6 text-center shadow-md">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#d9f7e9] text-[#14785e]">
                        <x-icon name="activity" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-3 font-bold text-slate-900">Purposeful Projects</h3>
                    <p class="mt-2 text-sm leading-5 text-slate-600">Education, health, and community initiatives designed with clear, measurable purpose and long-term sustainability.</p>
                    <span class="mt-3 inline-flex rounded-full bg-[#d9f7e9] px-2.5 py-1 text-[11px] font-medium text-[#176b53]">Sustainable Aid</span>
                </article>
                <article class="rounded-xl border border-emerald-900/10 bg-white p-6 text-center shadow-md sm:col-span-2 lg:col-span-1">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#d9f7e9] text-[#14785e]">
                        <x-icon name="shield" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-3 font-bold text-slate-900">Transparent Support</h3>
                    <p class="mt-2 text-sm leading-5 text-slate-600">Thoughtful review, responsible stewardship of contributions, and 100% visible project accounting.</p>
                    <span class="mt-3 inline-flex rounded-full bg-[#d9f7e9] px-2.5 py-1 text-[11px] font-medium text-[#176b53]">Verified Ledger</span>
                </article>
            </div>
        </section>
    </div>

    <section aria-labelledby="impact-title" class="bg-[#d9f6e8] py-7 sm:py-9">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 id="impact-title" class="text-center text-xl font-bold tracking-tight text-[#173F35] sm:text-2xl">Our Impact in Numbers</h2>
            <dl class="mt-6 grid grid-cols-2 gap-y-6 text-center md:grid-cols-4 md:gap-4">
                <div>
                    <dt class="text-2xl font-bold tracking-tight text-[#14785e] sm:text-3xl">MMK 24.5M+</dt>
                    <dd class="mt-1 text-xs text-slate-700 sm:text-sm">Funds Distributed</dd>
                </div>
                <div>
                    <dt class="text-2xl font-bold tracking-tight text-[#14785e] sm:text-3xl">4,500+</dt>
                    <dd class="mt-1 text-xs text-slate-700 sm:text-sm">Families Supported</dd>
                </div>
                <div>
                    <dt class="text-2xl font-bold tracking-tight text-[#14785e] sm:text-3xl">18</dt>
                    <dd class="mt-1 text-xs text-slate-700 sm:text-sm">Communities Reached</dd>
                </div>
                <div>
                    <dt class="text-2xl font-bold tracking-tight text-[#14785e] sm:text-3xl">98.4%</dt>
                    <dd class="mt-1 text-xs text-slate-700 sm:text-sm">Transparency Rating</dd>
                </div>
            </dl>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <section aria-label="Aid assurance" class="flex flex-col gap-4 rounded-xl border border-emerald-900/10 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:px-6">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#e1f8ec] text-[#14785e]">
                <x-icon name="shield" class="h-6 w-6" />
            </span>
            <div class="flex-1">
                <h2 class="text-sm font-bold text-slate-900">Committed to responsible and direct aid distribution.</h2>
                <p class="mt-1 text-xs leading-5 text-slate-600">100% of community project donations directly reach families in need.</p>
            </div>
            <span class="shrink-0 text-xs font-semibold text-[#176b53]">Verified Non-Profit</span>
        </section>

        <section aria-labelledby="support-title" class="flex flex-col gap-5 rounded-xl border border-emerald-900/10 bg-white p-5 shadow-md sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <p class="text-sm text-slate-600">Want to make a difference?</p>
                <h2 id="support-title" class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Explore ways to support our community.</h2>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('public.projects.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#173F35] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#105946]">
                    Explore Projects <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
                <a href="{{ route('public.contact') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                    Contact Our Team
                </a>
            </div>
        </section>
    </div>
</div>
@endsection

@section('public-footer')
<footer class="bg-[#123d33] text-emerald-50">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-10">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5" aria-label="Foundation home">
                    <span class="flex h-9 w-9 items-center justify-center text-white">
                        <x-icon name="layers" class="h-8 w-8" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-lg font-bold tracking-tight text-white">Foundation</span>
                        <span class="block text-[9px] font-medium uppercase tracking-[0.1em] text-emerald-100/70">Community &amp; Education Aid</span>
                    </span>
                </a>
                <p class="mt-4 max-w-xs text-xs leading-5 text-emerald-100/75">
                    Connecting compassionate donors with communities in need through education, healthcare, and essential support.
                </p>
            </div>

            <nav aria-label="Quick links">
                <h2 class="text-xs font-bold text-white">Quick Links</h2>
                <ul class="mt-3 space-y-2 text-xs text-emerald-100/80">
                    <li><a href="{{ route('home') }}" class="hover:text-white">Home</a></li>
                    <li><a href="{{ route('public.projects.index') }}" class="hover:text-white">Projects</a></li>
                    <li><a href="{{ route('public.about') }}" class="hover:text-white">About</a></li>
                    <li><a href="{{ route('public.contact') }}" class="hover:text-white">Contact</a></li>
                    <li><a href="{{ route('join-our-team') }}" class="hover:text-white">Join Our Team</a></li>
                </ul>
            </nav>

            <div>
                <h2 class="text-xs font-bold text-white">Areas of Support</h2>
                <ul class="mt-3 space-y-2 text-xs text-emerald-100/80">
                    <li>Education Assistance</li>
                    <li>Emergency Family Support</li>
                    <li>Healthcare Support</li>
                    <li>Living Expenses Relief</li>
                </ul>
            </div>

            <div>
                <h2 class="text-xs font-bold text-white">Contact</h2>
                <ul class="mt-3 space-y-2 text-xs text-emerald-100/80">
                    <li class="flex items-start gap-2">
                        <x-icon name="mail" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                        <a href="mailto:{{ config('mail.from.address') }}" class="break-all hover:text-white">{{ config('mail.from.address') }}</a>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="house" class="h-3.5 w-3.5 shrink-0" />
                        <span>Yangon, Myanmar</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-8 border-t border-white/10 pt-5 text-center text-[11px] text-emerald-100/65">
            &copy; {{ date('Y') }} Foundation - Community &amp; Education Aid. All rights reserved.
        </div>
    </div>
</footer>
@endsection
