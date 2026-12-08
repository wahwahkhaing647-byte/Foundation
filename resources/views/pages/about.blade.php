@extends('layouts.public')

@section('title', 'About Us')

@section('content')
<div class="bg-[#F5F3ED] text-[#26332F]">
    <section class="relative isolate flex min-h-[270px] items-center overflow-hidden bg-cover bg-center sm:min-h-[350px]"
        style="background-image: linear-gradient(90deg, rgba(12, 37, 31, .82), rgba(12, 37, 31, .35)), url('{{ asset('images/hero.jpg') }}');">
        <div class="mx-auto w-full max-w-7xl px-4 py-14 text-white sm:px-6 lg:px-8 sm:py-20">
            <span class="inline-flex rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-emerald-50">
                Community &amp; Educational Support Foundation
            </span>
            <h1 class="mt-5 max-w-4xl text-4xl font-bold tracking-tight sm:text-6xl">
                Support that strengthens people and communities.
            </h1>
        </div>
    </section>

    <section class="bg-white py-14 sm:py-20">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div class="mx-auto max-w-xl text-center lg:mx-0">
                <span class="text-xs font-bold uppercase tracking-[.2em] text-emerald-800">Our story</span>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-[#26332F] sm:text-4xl">A helping hand, with care and clarity</h2>
                <p class="mt-5 text-base leading-7 text-slate-600">
                    Our foundation helps individuals and families access support for education, healthcare, and essential living needs. We bring applicants and compassionate contributors together through a process built on fairness, dignity, and trust.
                </p>
                <p class="mt-3 text-base leading-7 text-slate-600">
                    Each initiative has clear eligibility review and accountable fund tracking, so support reaches the people and projects it is intended for.
                </p>
                <a href="{{ route('public.projects.index') }}"
                    class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163923]">
                    Discover our projects <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            <div class="grid h-72 grid-cols-3 items-center gap-3 sm:h-96 sm:gap-4" aria-label="Foundation community support">
                <div class="h-4/5 rounded-[2rem] bg-cover bg-center shadow-sm" style="background-image: url('{{ asset('images/bg.jpg') }}');"></div>
                <div class="h-full rounded-[2rem] bg-cover bg-center shadow-sm" style="background-image: url('{{ asset('images/hero.jpg') }}');"></div>
                <div class="h-4/5 rounded-[2rem] bg-cover bg-center shadow-sm" style="background-image: url('{{ asset('images/754f808d8cc6a9c85b0bbca4cd399935.jpg') }}');"></div>
            </div>
        </div>
    </section>

    <section class="px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-6xl text-center">
            <span class="text-xs font-bold uppercase tracking-[.2em] text-emerald-800">About us</span>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-[#26332F] sm:text-4xl">Our identity, vision and values</h2>

            <div class="relative mx-auto mt-10 max-w-4xl rounded-[2rem] bg-[#1F4730] px-5 pb-7 pt-6 text-white shadow-sm sm:px-10">
                <div class="grid grid-cols-2 gap-5 sm:grid-cols-4 sm:gap-8">
                    <div class="flex flex-col items-center gap-2"><x-icon name="heart" class="h-6 w-6" /><span class="text-xs font-semibold">Compassion</span></div>
                    <div class="flex flex-col items-center gap-2"><x-icon name="shield" class="h-6 w-6" /><span class="text-xs font-semibold">Trust &amp; transparency</span></div>
                    <div class="flex flex-col items-center gap-2"><x-icon name="check-circle" class="h-6 w-6" /><span class="text-xs font-semibold">Accountability</span></div>
                    <div class="flex flex-col items-center gap-2"><x-icon name="sparkles" class="h-6 w-6" /><span class="text-xs font-semibold">Opportunity</span></div>
                </div>
            </div>

            <div class="mx-auto -mt-3 grid max-w-5xl gap-8 rounded-[2rem] bg-white px-6 pb-8 pt-12 text-left shadow-sm sm:grid-cols-2 sm:px-12 sm:py-14">
                <div class="sm:border-r sm:border-slate-200 sm:pr-10">
                    <h3 class="flex items-center gap-2 text-xl font-bold text-[#26332F]"><x-icon name="eye" class="h-5 w-5 text-emerald-800" />Vision</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">A future where every person and family can access the essential support they need to learn, thrive, and live with dignity.</p>
                </div>
                <div class="sm:pl-2">
                    <h3 class="flex items-center gap-2 text-xl font-bold text-[#26332F]"><x-icon name="target" class="h-5 w-5 text-emerald-800" />Mission</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">To connect people in need with meaningful assistance through fair review, responsible stewardship, and the generosity of our community.</p>
                </div>
            </div>

            <div class="mx-auto mt-14 max-w-3xl rounded-3xl border border-emerald-900/10 bg-white/80 px-6 py-8 sm:px-10">
                <span class="text-xs font-bold uppercase tracking-[.2em] text-emerald-800">Be part of the work</span>
                <h2 class="mt-2 text-2xl font-bold text-[#26332F]">Together, we can make support go further.</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-slate-600">Explore current projects or join our team to help build a stronger, more caring community.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('public.projects.index') }}" class="rounded-xl bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163923]">Explore projects</a>
                    <a href="{{ route('join-our-team') }}" class="rounded-xl border border-emerald-900/20 bg-emerald-50 px-5 py-2.5 text-sm font-semibold text-emerald-950 transition hover:bg-emerald-100">Join our team</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
