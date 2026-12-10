@extends('layouts.public')

@section('title', 'Contact Us')

@section('content')
<div class="min-h-full bg-[#a8cbbf] py-8 text-[#1F4730] sm:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div>
            <div class="mb-9">
                <span class="text-xs font-bold uppercase tracking-[.2em] text-emerald-900">We’re here to help</span>
                <h1 class="mt-2 text-4xl font-bold tracking-tight sm:text-5xl">Contact Us</h1>
                <p class="mt-3 max-w-2xl text-lg text-emerald-950/75">Have a question about our foundation or projects? We’d be glad to hear from you.</p>
            </div>

            <div class="grid items-start gap-6 lg:grid-cols-2 lg:gap-8">
                <section>
                    <h2 class="mb-4 text-2xl font-bold">Get in Touch</h2>
                    <div class="space-y-4">
                        <a href="mailto:{{ config('mail.from.address') }}" class="flex min-h-28 items-center gap-5 rounded-3xl border border-white/80 bg-white p-5 shadow-sm transition hover:shadow-md sm:p-6">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#eaf4ef] text-[#1F4730]"><x-icon name="mail" class="h-7 w-7" /></span>
                            <span class="min-w-0"><span class="block text-sm text-slate-500">Email Address</span><span class="block break-all text-base font-bold text-[#1F4730] sm:text-lg">{{ config('mail.from.address') }}</span></span>
                        </a>
                        <div class="flex min-h-28 items-center gap-5 rounded-3xl border border-white/80 bg-white p-5 shadow-sm sm:p-6">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#eaf4ef] text-[#1F4730]"><x-icon name="heart" class="h-7 w-7" /></span>
                            <span><span class="block text-sm text-slate-500">Our focus</span><span class="block text-base font-bold text-[#1F4730] sm:text-lg">Community support</span></span>
                        </div>
                        <div class="flex min-h-28 items-center gap-5 rounded-3xl border border-white/80 bg-white p-5 shadow-sm sm:p-6">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#eaf4ef] text-[#1F4730]"><x-icon name="folder" class="h-7 w-7" /></span>
                            <span><span class="block text-sm text-slate-500">Project information</span><a href="{{ route('public.projects.index') }}" class="block text-base font-bold text-[#1F4730] underline decoration-emerald-800/30 underline-offset-4 sm:text-lg">Browse current projects</a></span>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="text-2xl font-bold">Send Us a Message</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Email our team directly and tell us how we can help.</p>
                    <form action="mailto:{{ config('mail.from.address') }}" method="post" enctype="text/plain" class="mt-6 space-y-4">
                        <div>
                            <label for="contact-name" class="mb-2 block text-sm font-semibold text-slate-700">Full Name</label>
                            <input id="contact-name" type="text" autocomplete="name" placeholder="Enter your name" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15">
                        </div>
                        <div>
                            <label for="contact-email" class="mb-2 block text-sm font-semibold text-slate-700">Email Address</label>
                            <input id="contact-email" type="email" autocomplete="email" placeholder="Enter your email" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15">
                        </div>
                        <div>
                            <label for="contact-message" class="mb-2 block text-sm font-semibold text-slate-700">Message</label>
                            <textarea id="contact-message" rows="5" placeholder="Write your message here..." class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15"></textarea>
                        </div>
                        <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-5 py-3 text-base font-semibold text-white transition hover:bg-[#163923]">
                            <x-icon name="mail" class="h-5 w-5" /> Email Our Team
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection
