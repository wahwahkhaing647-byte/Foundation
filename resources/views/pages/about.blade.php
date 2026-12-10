@extends('layouts.public')

@section('title', 'About Us')

@section('content')
<div class="min-h-full bg-[#a8cbbf] py-8 text-[#1F4730] sm:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div>
            <section class="relative isolate overflow-hidden rounded-3xl bg-cover bg-center px-7 py-10 text-center text-white shadow-sm sm:px-12 sm:py-14"
                style="background-image: url('{{ asset('images/bdf1eb3c739e885d6b11b06d71a180e7.jpg') }}');">
                <div aria-hidden="true" class="absolute inset-0 z-0 bg-[#102D20]/75"></div>
                <div class="relative z-10">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/15">
                    <x-icon name="heart" class="h-8 w-8" />
                </span>
                <h1 class="mt-4 text-3xl font-bold sm:text-4xl">Community &amp; Educational Support Foundation</h1>
                <p class="mx-auto mt-3 max-w-2xl text-lg leading-7 text-emerald-50/90 sm:text-xl">
                    Connecting compassionate donors with communities in need through education, healthcare, and essential support.
                </p>
                </div>
            </section>

            <section class="mt-10">
                <h2 class="text-2xl font-bold sm:text-3xl">Our Mission</h2>
                <div class="mt-4 rounded-3xl bg-white p-6 text-base leading-7 text-slate-800 shadow-sm sm:p-8 sm:text-lg">
                    We strive to empower individuals and families by providing transparent, accessible education, healthcare, and community support.
                </div>
            </section>

            <section class="mt-10">
                <h2 class="text-2xl font-bold sm:text-3xl">Our Commitment</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <article class="rounded-3xl bg-white p-6 text-center shadow-sm">
                        <x-icon name="users" class="mx-auto h-7 w-7 text-[#1F4730]" />
                        <h3 class="mt-3 text-lg font-bold">Community First</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Support shaped around the needs of people and families.</p>
                    </article>
                    <article class="rounded-3xl bg-white p-6 text-center shadow-sm">
                        <x-icon name="folder" class="mx-auto h-7 w-7 text-[#1F4730]" />
                        <h3 class="mt-3 text-lg font-bold">Purposeful Projects</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Education, health, and community initiatives with a clear purpose.</p>
                    </article>
                    <article class="rounded-3xl bg-white p-6 text-center shadow-sm">
                        <x-icon name="shield" class="mx-auto h-7 w-7 text-[#1F4730]" />
                        <h3 class="mt-3 text-lg font-bold">Transparent Support</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Thoughtful review and responsible stewardship of contributions.</p>
                    </article>
                </div>
            </section>

            <div class="mt-8 flex flex-col gap-4 rounded-3xl bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:px-7">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[#1F4730]"><x-icon name="check-circle" class="h-6 w-6" /></span>
                <p class="text-lg font-bold">Committed to responsible and direct aid distribution</p>
            </div>

            <section class="mt-10 flex flex-col gap-5 rounded-3xl border border-emerald-900/10 bg-white/70 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                <div>
                    <p class="text-sm text-emerald-900/80">Want to make a difference?</p>
                    <h2 class="mt-1 text-xl font-bold">Explore ways to support our community.</h2>
                </div>
                <a href="{{ route('public.projects.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-6 py-3 text-base font-semibold text-white transition hover:bg-[#163923]">
                    Explore Projects <x-icon name="arrow-right" class="h-5 w-5" />
                </a>
            </section>
        </div>
    </div>
</div>
@endsection
