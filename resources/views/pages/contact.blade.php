@extends('layouts.public')

@section('title', 'Contact Us')

@section('content')
<div class="min-h-full bg-emerald-100 text-[#173F35]">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12">
        <div class="grid items-start gap-8 lg:grid-cols-2 lg:gap-10">
            <div>
                <header>
                    <span
                        class="inline-flex rounded-full bg-[#d3eee3] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#176b53]">
                        We're Here to Help
                    </span>
                    <h1 class="mt-3 text-4xl font-bold tracking-tight text-[#173F35] sm:text-5xl">Contact Us</h1>
                    {{-- <p class="mt-3 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
                        Have a question about our foundation or projects? We'd be glad to hear from you.
                    </p> --}}
                </header>

                <section aria-labelledby="get-in-touch-title" class="mt-8">
                    {{-- <h2 id="get-in-touch-title" class="text-xl font-bold text-[#173F35] sm:text-2xl">Get in Touch
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">Our team typically responds within 24 hours.</p> --}}

                    <div class="mt-4 space-y-3">
                        <article
                            class="flex flex-col gap-4 rounded-xl border border-emerald-900/10 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#e6f4ee] text-[#176b53]">
                                    <x-icon name="mail" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs text-slate-500">Email Address</p>
                                    <p class="whitespace-nowrap text-sm font-bold text-[#173F35] sm:text-base">{{
                                        config('mail.from.address') }}</p>
                                </div>
                            </div>
                            <div class="flex flex-nowrap items-center gap-1.5 pl-14 sm:pl-0">
                                <button type="button" data-copy-email
                                    class="inline-flex h-8 shrink-0 items-center justify-center gap-1 whitespace-nowrap rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#173F35]">
                                    <x-icon name="copy" class="h-3.5 w-3.5" />
                                    <span data-copy-label>Copy Email</span>
                                </button>
                                <a href="mailto:{{ config('mail.from.address') }}"
                                    class="inline-flex h-8 shrink-0 items-center justify-center gap-1 whitespace-nowrap rounded-md bg-[#e6f4ee] px-2 py-1 text-[11px] font-semibold text-[#173F35] transition hover:bg-[#d3eee3]">
                                    Send Email
                                    <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </article>
                        <p id="copy-email-status" class="sr-only" role="status" aria-live="polite"></p>

                        <article
                            class="flex min-h-[76px] flex-col gap-3 rounded-xl border border-emerald-900/10 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#e6f4ee] text-[#176b53]">
                                    <x-icon name="users" class="h-5 w-5" />
                                </span>
                                <div>
                                    <p class="text-xs text-slate-500">Our Focus</p>
                                    <h3 class="font-bold text-[#173F35]">Community Support</h3>
                                </div>
                            </div>
                            <span
                                class="ml-14 inline-flex w-fit rounded-md bg-[#e6f4ee] px-2.5 py-1.5 text-xs font-medium text-[#173F35] sm:ml-0">Education
                                &amp; Family Aid</span>
                        </article>

                        <article
                            class="flex min-h-[76px] flex-col gap-3 rounded-xl border border-emerald-900/10 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#e6f4ee] text-[#176b53]">
                                    <x-icon name="clock-3" class="h-5 w-5" />
                                </span>
                                <div>
                                    <p class="text-xs text-slate-500">Project Information</p>
                                    <h3 class="font-bold text-[#173F35]">General &amp; Grant Inquiries</h3>
                                </div>
                            </div>
                            <span
                                class="ml-14 inline-flex w-fit rounded-md bg-[#e6f4ee] px-2.5 py-1.5 text-xs font-medium text-[#173F35] sm:ml-0">Mon
                                - Fri, 9:00 AM - 5:00 PM</span>
                        </article>
                    </div>
                </section>

                <details id="contact-faq"
                    class="group mt-4 rounded-xl border border-emerald-800/20 bg-[#d9efe5] p-4 transition open:bg-white sm:p-5">
                    <summary
                        class="flex cursor-pointer list-none items-center gap-3 [&::-webkit-details-marker]:hidden">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/80 text-[#176b53]">
                            <x-icon name="circle-help" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-bold text-[#173F35]">Frequently Asked Questions</span>
                            <span class="mt-0.5 block text-xs text-slate-600">Looking for instant answers? Check our FAQ
                                Page <span aria-hidden="true">→</span></span>
                        </span>
                        <x-icon name="arrow-right"
                            class="h-4 w-4 shrink-0 text-[#176b53] transition-transform group-open:rotate-90" />
                    </summary>
                    <div class="mt-4 space-y-4 border-t border-emerald-900/10 pt-4 text-sm">
                        <div>
                            <h3 class="font-semibold text-[#173F35]">How can I support a project?</h3>
                            <p class="mt-1 leading-5 text-slate-600">Browse current <a
                                    class="font-semibold text-[#176b53] underline underline-offset-2"
                                    href="{{ route('public.projects.index') }}">projects</a> to learn about ways to
                                contribute.</p>
                        </div>
                        <div>
                            <h3 class="font-semibold text-[#173F35]">How do I ask about a grant?</h3>
                            <p class="mt-1 leading-5 text-slate-600">Send us a message through this form, and our team
                                will follow up.</p>
                        </div>
                    </div>
                </details>
            </div>

            <section aria-labelledby="send-message-title"
                class="rounded-2xl border border-white/80 bg-white p-5 shadow-lg shadow-emerald-950/5 sm:p-7 lg:p-8">
                <h2 id="send-message-title" class="text-2xl font-bold tracking-tight text-[#173F35]">Send Us a Message
                </h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Use this form to send a message to our team.</p>

                @if (session('success'))
                <div role="status" data-success-notice
                    class="mt-4 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
                    <p>{{ session('success') }}</p>
                </div>
                @endif
                @if (session('error'))
                <div role="alert"
                    class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
                @endif

                @if ($errors->any())
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800"
                    role="alert">
                    <p class="font-semibold">Please correct the following fields:</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form action="{{ route('public.contact.store') }}" method="POST" class="mt-5 py-2 space-y-3.5"
                    data-contact-form data-recipient="{{ config('mail.from.address') }}">
                    @csrf

                    <div>
                        <label for="contact-name" class="mb-1.5 block text-sm font-semibold text-slate-800">Full
                            Name</label>
                        <input id="contact-name" name="visitor_name" type="text" autocomplete="name" required
                            value="{{ auth()->check() ? auth()->user()->name : old('visitor_name') }}"
                            @readonly(auth()->check()) placeholder="Enter your name"
                            class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#173F35] focus:outline-none focus:ring-2 focus:ring-[#173F35]/15">
                    </div>
                    <div>
                        <label for="contact-email" class="mb-1.5 block text-sm font-semibold text-slate-800">Email
                            Address</label>
                        <input id="contact-email" name="visitor_email" type="email" autocomplete="email" required
                            value="{{ auth()->check() ? auth()->user()->email : old('visitor_email') }}"
                            @readonly(auth()->check()) placeholder="Enter your email"
                            class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#173F35] focus:outline-none focus:ring-2 focus:ring-[#173F35]/15">
                    </div>
                    @auth
                    <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
                        Submitting as <strong>{{ auth()->user()->name }}</strong>
                    </p>
                    @endauth
                    <div>
                        <label for="contact-message"
                            class="mb-1.5 block text-sm font-semibold text-slate-800">Message</label>
                        <textarea id="contact-message" name="message" rows="3" required
                            placeholder="Enter your message here..."
                            class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#173F35] focus:outline-none focus:ring-2 focus:ring-[#173F35]/15">{{ old('message') }}</textarea>
                    </div>

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center">
                        <button type="submit" data-contact-submit
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#173F35] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#105946] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#173F35] focus-visible:ring-offset-2">
                            Send Message
                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                        </button>
                        <p class="text-xs leading-5 text-slate-500">By submitting, you agree to our privacy policy.</p>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection