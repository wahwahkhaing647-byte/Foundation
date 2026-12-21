<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth ">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') - {{ config('app.name', 'Foundation') }}</title>
    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
</head>

<body
    class="min-h-screen bg-[#F4F8F5] font-sans text-slate-900 antialiased selection:bg-[#1F4730] selection:text-white">
    <div class="flex min-h-screen flex-col">

        {{-- Separate Public Navigation Partial --}}
        @include('layouts.navigation')

        {{-- Main Content --}}
        <main class="flex-1">
            @unless (request()->routeIs('public.contact'))
            @if (session('success') && ! request()->routeIs('role-applications.index'))
            <div role="status" data-success-notice
                class="mx-auto mt-6 flex max-w-7xl items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 transition-opacity duration-300 sm:px-6 lg:px-8">
                <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
                <p>{{ session('success') }}</p>
            </div>
            @endif
            @if (session('error'))
            <div role="alert"
                class="mx-auto mt-6 max-w-7xl rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 sm:px-6 lg:px-8">
                {{ session('error') }}
            </div>
            @endif
            @endunless
            @yield('content')
        </main>

        @hasSection('public-footer')
        @yield('public-footer')
        @else
        {{-- Footer --}}
        <footer class="bg-[#163322] text-emerald-50">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 md:grid-cols-12">

                    {{-- Brand & Mission --}}
                    <div class="md:col-span-5">
                        <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-white ring-1 ring-white/15">
                                <x-icon name="layers" class="h-5 w-5" />
                            </span>
                            <span class="text-lg font-bold tracking-tight text-white">
                                Foundation
                            </span>
                        </a>

                        <p class="mt-3.5 max-w-sm text-sm leading-6 text-emerald-100/80">
                            Financial assistance for people in need—connecting transparent community contributions with
                            education, healthcare, and household relief programs.
                        </p>
                    </div>

                    {{-- Quick Links --}}
                    <div class="md:col-span-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-300">
                            Quick Links
                        </h3>
                        <ul class="mt-3.5 space-y-2.5 text-sm text-emerald-100/85">
                            <li><a href="{{ url('/') }}" class="transition hover:text-white">Home</a></li>
                            <li><a href="{{ url('/#ongoing-projects') }}"
                                    class="transition hover:text-white">Projects</a></li>
                            <li><a href="{{ url('/#how-it-works') }}" class="transition hover:text-white">How It
                                    Works</a></li>
                            <li><a href="{{ route('join-our-team') }}" class="transition hover:text-white">Join Our
                                    Team</a></li>
                            {{-- <li><a href="{{ url('/#categories') }}"
                                    class="transition hover:text-white">Categories</a>
                            </li> --}}
                            <li><a href="{{ url('/#about-us') }}" class="transition hover:text-white">About Us</a>
                            </li>
                            <li><a href="{{ url('contact') }}" class="transition hover:text-white">Contact</a></li>
                        </ul>
                    </div>

                    {{-- Support Pillars --}}
                    <div class="md:col-span-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-300">
                            Support Programs
                        </h3>
                        <ul class="mt-3.5 space-y-2.5 text-sm text-emerald-100/85">
                            <li><a href="{{ url('/#categories') }}" class="transition hover:text-white">Education
                                    Assistance</a></li>
                            <li><a href="{{ url('/#categories') }}" class="transition hover:text-white">Medical &amp;
                                    Health Support</a></li>
                            <li><a href="{{ url('/#categories') }}" class="transition hover:text-white">Living Expenses
                                    Relief</a></li>
                            <li><a href="{{ url('/#completed-projects') }}"
                                    class="transition hover:text-white">Completed Initiatives Archive</a></li>
                        </ul>
                    </div>

                </div>

                <div
                    class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-emerald-200/70 sm:flex-row">
                    <p>&copy; {{ date('Y') }} Foundation. All rights reserved.</p>
                    <p>Transparent Aid &bull; Project-Isolated Funds</p>
                </div>
            </div>
        </footer>
        @endif

    </div>
    <script>
        document.querySelectorAll('[data-success-notice]').forEach((notice) => {
            window.setTimeout(() => {
                notice.classList.add('opacity-0');
                window.setTimeout(() => notice.remove(), 300);
            }, 18000);
        });
    </script>
</body>

</html>