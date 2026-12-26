@extends('layouts.public')

@section('title', 'About Us')

@section('content')
@inject('generalSupportSettings', 'App\Services\GeneralSupportSettings')

@php
    $generalSupportPercentage = $generalSupportSettings->allocationPercentage();
    $projectFundPercentage = 100 - $generalSupportPercentage;
    $projectFundDegrees = $projectFundPercentage * 3.6;
@endphp

<div class="overflow-hidden bg-emerald-100 text-[#163f2e]">
    <section aria-labelledby="about-title" class="relative isolate overflow-hidden bg-[#eff8e9]">
        <div class="absolute inset-y-0 right-0 hidden w-[58%] sm:block">
            <img src="{{ asset('images/bdf1eb3c739e885d6b11b06d71a180e7.jpg') }}" alt="A hand nurturing a young plant"
                class="h-full w-full object-cover object-center">
            <div aria-hidden="true"
                class="absolute inset-0 bg-gradient-to-r from-[#eff8e9] via-[#eff8e9]/35 to-transparent"></div>
        </div>
        <div
            class="relative mx-auto grid max-w-7xl items-center gap-8 px-4 py-9 sm:px-6 sm:py-12 md:grid-cols-2 lg:px-8 lg:py-14">
            <div class="relative z-10 max-w-xl">
                <span class="inline-flex rounded-full bg-[#d8efcf] px-3 py-1 text-xs font-semibold text-[#17623b]">
                    About Us
                </span>
                <h1 id="about-title"
                    class="mt-3 text-3xl font-bold leading-[1.08] tracking-tight text-[#104b34] sm:text-4xl lg:text-5xl">
                    Together for<br>
                    <span class="text-[#179447]">a Better Tomorrow</span>
                </h1>
                <p class="mt-4 max-w-lg text-sm leading-6 text-[#33483d] sm:text-base">
                    We are a community-focused foundation supporting people in need through education, healthcare, and
                    essential assistance.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('public.projects.index') }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-[#08723d] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#075d34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2">
                        Explore Projects
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    <a href="{{ route('public.contact') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-full border border-[#168348] px-5 py-2.5 text-sm font-semibold text-[#145b38] transition hover:bg-white/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2">
                        Contact Us
                    </a>
                </div>
            </div>
            <div class="-mx-4 h-52 overflow-hidden sm:hidden">
                <img src="{{ asset('images/bdf1eb3c739e885d6b11b06d71a180e7.jpg') }}"
                    alt="A hand nurturing a young plant" class="h-full w-full object-cover object-center">
            </div>
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -bottom-16 left-[36%] hidden h-40 w-40 rounded-full border-[24px] border-[#73c876]/20 lg:block">
        </div>
    </section>

    <section aria-labelledby="story-title" class="mx-auto max-w-7xl px-4 py-9 sm:px-6 sm:py-11 lg:px-8">
        <div class="grid items-center gap-7 md:grid-cols-2 md:gap-10">
            <div class="max-w-lg">
                <h2 id="story-title" class="text-3xl font-bold tracking-tight text-[#104b34]">Our Story</h2>
                <span aria-hidden="true" class="mt-2 block h-1 w-12 rounded-full bg-[#159447]"></span>
                <p class="mt-4 text-sm leading-6 text-[#3d4d43] sm:text-base">
                    We believe kindness can change lives. Our foundation works to bridge the gap between generosity and
                    need, helping individuals and communities access the support they need to thrive.
                </p>
                <a href="#core-values"
                    class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-full bg-[#e0f2d8] px-4 py-2 text-sm font-semibold text-[#145b38] transition hover:bg-[#d2ebc7] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2">
                    Learn About Our Values
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            <div class="relative">
                <div aria-hidden="true" class="absolute -left-4 -top-4 h-20 w-20 rounded-full bg-[#e5f4dc]"></div>
                <img src="{{ asset('images/home-hero.png') }}"
                    alt="Community members joining hands in a show of teamwork"
                    class="relative h-52 w-full rounded-2xl object-cover object-center shadow-md sm:h-60">
            </div>
        </div>
    </section>

    <section id="core-values" aria-labelledby="values-title"
        class="mx-auto max-w-7xl px-4 pb-9 sm:px-6 sm:pb-11 lg:px-8">
        <div class="mb-5 flex items-center justify-center gap-4">
            <span aria-hidden="true"
                class="hidden h-px w-20 bg-gradient-to-r from-transparent to-[#249a58] sm:block"></span>
            <h2 id="values-title" class="text-center text-2xl font-bold tracking-tight text-[#104b34] sm:text-3xl">
                Our Core Values
            </h2>
            <span aria-hidden="true"
                class="hidden h-px w-20 bg-gradient-to-l from-transparent to-[#249a58] sm:block"></span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
            <article
                class="rounded-2xl border border-emerald-200 bg-white px-5 py-5 text-center shadow-[0_8px_24px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e0f3db] text-[#118143]">
                    <x-icon name="check-circle" class="h-7 w-7" />
                </span>
                <h3 class="mt-3 text-base font-bold text-[#174c34]">Compassion</h3>
                <p class="mt-1 text-sm leading-5 text-[#4c5a50]">We listen and respond with care to people and
                    communities.</p>
            </article>
            <article
                class="rounded-2xl border border-emerald-200 bg-white px-5 py-5 text-center shadow-[0_8px_24px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e0f3db] text-[#118143]">
                    <x-icon name="shield" class="h-7 w-7" />
                </span>
                <h3 class="mt-3 text-base font-bold text-[#174c34]">Transparency</h3>
                <p class="mt-1 text-sm leading-5 text-[#4c5a50]">We steward contributions responsibly and openly.</p>
            </article>
            <article
                class="rounded-2xl border border-emerald-200 bg-white px-5 py-5 text-center shadow-[0_8px_24px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e0f3db] text-[#118143]">
                    <x-icon name="users" class="h-7 w-7" />
                </span>
                <h3 class="mt-3 text-base font-bold text-[#174c34]">Collaboration</h3>
                <p class="mt-1 text-sm leading-5 text-[#4c5a50]">We achieve more by working together.</p>
            </article>
            <article
                class="rounded-2xl border border-emerald-200 bg-white px-5 py-5 text-center shadow-[0_8px_24px_rgba(14,70,43,0.07)]">
                <span
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e0f3db] text-[#118143]">
                    <x-icon name="activity" class="h-7 w-7" />
                </span>
                <h3 class="mt-3 text-base font-bold text-[#174c34]">Sustainability</h3>
                <p class="mt-1 text-sm leading-5 text-[#4c5a50]">We support lasting progress for future generations.</p>
            </article>
        </div>
    </section>

    <section aria-labelledby="impact-title" class="mx-auto max-w-7xl px-4 pb-9 sm:px-6 lg:px-8">
        <div
            class="grid gap-5 rounded-2xl bg-gradient-to-r from-[#075332] via-[#087343] to-[#0c6840] p-5 text-white shadow-lg sm:p-7 lg:grid-cols-5 lg:items-center">
            <div class="lg:col-span-1">
                <h2 id="impact-title" class="text-2xl font-bold tracking-tight sm:text-3xl">Our Impact</h2>
                <p class="mt-2 text-sm leading-5 text-emerald-50/90">Together, we make a difference in people’s lives.
                </p>
            </div>
            <dl class="grid grid-cols-2 gap-4 text-center lg:col-span-4 lg:grid-cols-4">
                <div class="border-white/25 lg:border-l">
                    <dt class="text-2xl font-bold sm:text-3xl">4,500+</dt>
                    <dd class="mt-1 text-xs text-emerald-50/90 sm:text-sm">Families Supported</dd>
                </div>
                <div class="border-white/25 lg:border-l">
                    <dt class="text-2xl font-bold sm:text-3xl">18</dt>
                    <dd class="mt-1 text-xs text-emerald-50/90 sm:text-sm">Communities Reached</dd>
                </div>
                <div class="border-white/25 lg:border-l">
                    <dt class="text-2xl font-bold sm:text-3xl">MMK 24.5M+</dt>
                    <dd class="mt-1 text-xs text-emerald-50/90 sm:text-sm">Funds Distributed</dd>
                </div>
                <div class="border-white/25 lg:border-l">
                    <dt class="text-2xl font-bold sm:text-3xl">98.4%</dt>
                    <dd class="mt-1 text-xs text-emerald-50/90 sm:text-sm">Transparency Rating</dd>
                </div>
            </dl>
        </div>
    </section>

    <section aria-labelledby="help-title" class="mx-auto max-w-7xl px-4 pb-9 sm:px-6 sm:pb-11 lg:px-8">
        <div class="mb-5 flex items-center justify-center gap-4">
            <span aria-hidden="true"
                class="hidden h-px w-20 bg-gradient-to-r from-transparent to-[#249a58] sm:block"></span>
            <h2 id="help-title" class="text-center text-2xl font-bold tracking-tight text-[#104b34] sm:text-3xl">
                How We Help
            </h2>
            <span aria-hidden="true"
                class="hidden h-px w-20 bg-gradient-to-l from-transparent to-[#249a58] sm:block"></span>
        </div>
        <div class="grid items-center gap-6 md:grid-cols-12">
            <ol class="grid gap-5 sm:grid-cols-3 md:col-span-8">
                <li class="relative text-center">
                    <span
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e5f4df] text-[#138143]">
                        <x-icon name="coins" class="h-7 w-7" />
                    </span>
                    <h3 class="mt-3 font-bold text-[#174c34]">Donate</h3>
                    <p class="mx-auto mt-1 max-w-[190px] text-sm leading-5 text-[#4c5a50]">Your generosity helps fund
                        projects that matter.</p>
                </li>
                <li class="relative text-center">
                    <span
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e5f4df] text-[#138143]">
                        <x-icon name="check-circle" class="h-7 w-7" />
                    </span>
                    <h3 class="mt-3 font-bold text-[#174c34]">Support</h3>
                    <p class="mx-auto mt-1 max-w-[190px] text-sm leading-5 text-[#4c5a50]">We connect resources with
                        community needs.</p>
                </li>
                <li class="relative text-center">
                    <span
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e5f4df] text-[#138143]">
                        <x-icon name="users" class="h-7 w-7" />
                    </span>
                    <h3 class="mt-3 font-bold text-[#174c34]">Empower</h3>
                    <p class="mx-auto mt-1 max-w-[190px] text-sm leading-5 text-[#4c5a50]">We help people build a
                        brighter future.</p>
                </li>
            </ol>
            <img src="{{ asset('images/b4bb33ff2fd6a58323208b3dde23fb06.jpg') }}"
                alt="Books representing education and learning"
                class="h-48 w-full rounded-[2rem] object-cover object-center sm:h-56 md:col-span-4 md:h-48">
        </div>
    </section>

    <section aria-labelledby="general-support-title" class="bg-emerald-100">
        <div class="mx-auto grid max-w-7xl items-center gap-6 px-4 py-8 sm:px-6 sm:py-9 lg:px-8 md:grid-cols-12">
            <div class="overflow-hidden rounded-2xl md:col-span-5">
                <img src="{{ asset('images/generalsupport.png') }}" alt="Foundation workspace"
                    class="h-52 w-full object-cover object-center sm:h-60">
            </div>

            <div class="md:col-span-5">
                <span aria-hidden="true" class="mb-3 block h-1 w-12 rounded-full bg-[#159447]"></span>
                <h2 id="general-support-title" class="text-2xl font-bold tracking-tight text-[#104b34] sm:text-3xl">
                    General Support
                </h2>
                <p class="mt-1 text-sm font-bold text-[#168c4c] sm:text-base">
                    How General Support Makes Our Work Possible
                </p>
                <p class="mt-3 max-w-xl text-xs leading-5 text-[#4c5a50] sm:text-sm">
                    General Support helps maintain the essential operations that allow our foundation to provide timely
                    assistance and support community needs.
                </p>
                <h3 class="mt-4 text-sm font-bold text-[#174c34]">How General Support Is Used:</h3>
                <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                    <div class="flex min-h-14 items-center gap-3 rounded-lg bg-white px-3 py-2.5 shadow-sm">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                            <x-icon name="house" class="h-5 w-5" />
                        </span>
                        <span class="text-xs leading-4 text-[#4c5a50]">Administration &amp;<br>Coordination</span>
                    </div>
                    <div class="flex min-h-14 items-center gap-3 rounded-lg bg-white px-3 py-2.5 shadow-sm">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                            <x-icon name="activity" class="h-5 w-5" />
                        </span>
                        <span class="text-xs leading-4 text-[#4c5a50]">Technology &amp;<br>Maintenance</span>
                    </div>
                    <div class="flex min-h-14 items-center gap-3 rounded-lg bg-white px-3 py-2.5 shadow-sm">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                            <x-icon name="shield" class="h-5 w-5" />
                        </span>
                        <span class="text-xs leading-4 text-[#4c5a50]">Essential Operations</span>
                    </div>
                    <div class="flex min-h-14 items-center gap-3 rounded-lg bg-white px-3 py-2.5 shadow-sm">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                            <x-icon name="users" class="h-5 w-5" />
                        </span>
                        <span class="text-xs leading-4 text-[#4c5a50]">Organizational<br>Sustainability</span>
                    </div>
                </div>
            </div>

            <div class="hidden justify-end md:flex md:col-span-2">
                <div class="flex flex-col items-center text-center">
                    <span class="flex h-20 w-20 items-center justify-center rounded-full bg-white/60 text-[#ef7670]">
                        <x-icon name="shield" class="h-12 w-12" />
                    </span>
                    <p class="mt-2 text-[10px] font-bold italic leading-4 text-[#168c4c]">
                        A stronger foundation<br>for greater impact
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section aria-labelledby="financial-transparency-title" class="bg-emerald-100">
        <div class="mx-auto flex max-w-7xl items-center gap-6 px-4 py-7 sm:px-6 lg:px-8">
            <div class="w-[42%] shrink-0 pr-2">
                <span aria-hidden="true" class="mb-2 block h-1 w-12 rounded-full bg-[#159447]"></span>
                <h2 id="financial-transparency-title"
                    class="text-2xl font-bold leading-tight tracking-tight text-[#104b34] sm:text-3xl">
                    Financial Transparency
                </h2>
                <p class="mt-1 text-sm font-semibold text-[#4c5a50]">Your trust drives our mission.</p>
                <p class="mt-2 max-w-[500px] text-xs leading-5 text-[#4c5a50]">
                    We are committed to complete transparency in how we manage donations.
                    Each contribution is carefully allocated to support projects and maintain essential operations.
                </p>
                <a href="{{ route('public.projects.index') }}"
                    class="mt-3 inline-flex min-h-10 items-center justify-center gap-2 rounded-full bg-[#08723d] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#075d34]">
                    Learn More
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            <div class="grid h-[150px] w-[58%] shrink-0 grid-cols-[minmax(0,1.45fr)_minmax(150px,0.75fr)] gap-4">
                <div
                    class="min-w-0 rounded-2xl border border-emerald-200 bg-white px-5 py-3 shadow-[0_8px_24px_rgba(14,70,43,0.05)]">
                    <h3 class="text-sm font-bold text-[#174c34]">Donation Allocation</h3>
                    <div class="mt-2 flex items-center justify-center gap-4">
                        <div class="relative flex h-24 w-24 shrink-0 items-center justify-center rounded-full"
                            style="background: conic-gradient(#13a574 0deg {{ $projectFundDegrees }}deg, #f59e0b {{ $projectFundDegrees }}deg 360deg);">
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-center">
                                <div>
                                    <p class="text-lg font-bold text-[#125d3a]">{{ $projectFundPercentage }}%</p>
                                    <p class="text-[9px] font-semibold text-[#4c5a50]">Project Fund</p>
                                </div>
                            </div>
                        </div>
                        <div class="min-w-0 space-y-2 text-xs text-[#4c5a50]">
                            <p class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-[#13a574]"></span>
                                <span>Project Fund<br><strong>{{ $projectFundPercentage }}%</strong></span>
                            </p>
                            <p class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-[#f59e0b]"></span>
                                <span>General Support<br><strong>{{ $generalSupportPercentage }}%</strong></span>
                            </p>
                        </div>
                    </div>
                </div>
                <div
                    class="flex h-[150px] flex-col items-center justify-center rounded-2xl border-l border-emerald-100 bg-emerald-50/70 px-4 py-3 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        <x-icon name="shield" class="h-7 w-7" />
                    </span>
                    <h3 class="mt-3 text-sm font-bold text-[#174c34]">General Support</h3>
                    <p class="mt-2 text-xs leading-5 text-[#4c5a50]">
                        Supports essential operations, technology, and administration.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section aria-labelledby="mission-cta-title" class="mx-auto max-w-7xl px-4 pb-8 sm:px-6 lg:px-8">
        <div
            class="relative isolate flex flex-col gap-5 overflow-hidden rounded-2xl bg-gradient-to-r from-[#2da953] via-[#15934b] to-[#08713e] p-5 text-white shadow-md sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-6">
            <div aria-hidden="true"
                class="absolute -right-8 -top-16 h-48 w-48 rounded-full border-[24px] border-white/10"></div>
            <div class="relative flex items-center gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white/15">
                    <x-icon name="layers" class="h-8 w-8" />
                </span>
                <div>
                    <h2 id="mission-cta-title" class="text-xl font-bold sm:text-2xl">Be Part of Our Mission</h2>
                    <p class="mt-1 text-sm text-white/90">Together, we can build a brighter future for everyone.</p>
                </div>
            </div>
            <a href="{{ route('public.projects.index') }}"
                class="relative inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-[#145b38] transition hover:bg-[#eaf6e4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#15934b]">
                Explore Projects
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </section>
</div>
@endsection

@section('public-footer')
<footer class="bg-[#064b30] text-emerald-50">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-9 lg:px-8">
        <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-4 lg:gap-10">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5" aria-label="Foundation home">
                    <span class="flex h-10 w-10 items-center justify-center text-white">
                        <x-icon name="layers" class="h-9 w-9" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-lg font-bold tracking-tight text-white">Foundation</span>
                        <span class="block text-[10px] text-emerald-100/80">Together for a Better Tomorrow</span>
                    </span>
                </a>
                <p class="mt-3 max-w-xs text-xs leading-5 text-emerald-100/75">
                    Supporting people and communities through education, healthcare, and essential assistance.
                </p>
            </div>

            <nav aria-label="Quick links">
                <h2 class="text-sm font-bold text-white">Quick Links</h2>
                <ul class="mt-3 space-y-1.5 text-xs text-emerald-100/85">
                    <li><a href="{{ route('home') }}" class="transition hover:text-white">Home</a></li>
                    <li><a href="{{ route('public.projects.index') }}" class="transition hover:text-white">Projects</a>
                    </li>
                    <li><a href="{{ route('public.about') }}" class="transition hover:text-white">About</a></li>
                    <li><a href="{{ route('public.contact') }}" class="transition hover:text-white">Contact</a></li>
                </ul>
            </nav>

            <div>
                <h2 class="text-sm font-bold text-white">Get In Touch</h2>
                <ul class="mt-3 space-y-2 text-xs text-emerald-100/85">
                    <li class="flex items-start gap-2">
                        <x-icon name="mail" class="mt-0.5 h-4 w-4 shrink-0" />
                        <a href="mailto:{{ config('mail.from.address') }}"
                            class="break-all transition hover:text-white">
                            {{ config('mail.from.address') }}
                        </a>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="house" class="h-4 w-4 shrink-0" />
                        <span>Yangon, Myanmar</span>
                    </li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-bold text-white">Our Promise</h2>
                <p class="mt-3 text-xs leading-5 text-emerald-100/85">
                    Building a kinder, healthier, and more hopeful world together.
                </p>
            </div>
        </div>
        <div
            class="mt-7 flex flex-col gap-2 border-t border-white/20 pt-4 text-[11px] text-emerald-100/75 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Foundation. All rights reserved.</p>
            <p>Building a kinder and more hopeful world.</p>
        </div>
    </div>
</footer>
@endsection