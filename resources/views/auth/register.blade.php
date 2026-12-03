@extends('layouts.public')

@section('title', 'Register')

@section('content')
<section class="bg-[#edf8ef] px-4 py-8 dark:bg-slate-950 sm:px-6 sm:py-12 lg:px-8">
    <div class="mx-auto max-w-6xl">
        <div class="mb-3 flex justify-end">
            <button type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-emerald-900/15 bg-white text-emerald-900 shadow-sm transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-slate-700 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-slate-800"
                x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
                :title="dark ? 'Switch to light mode' : 'Switch to dark mode'">
                <x-icon name="sun" class="h-5 w-5" x-show="dark" />
                <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
            </button>
        </div>

        <div class="grid overflow-hidden rounded-3xl border border-emerald-950/10 bg-white shadow-xl shadow-emerald-950/10 dark:border-slate-700 dark:bg-slate-900 lg:grid-cols-2">
            <aside
                class="relative isolate flex min-h-[26rem] flex-col justify-end overflow-hidden bg-emerald-950 bg-cover bg-center px-7 py-9 text-white sm:px-10 sm:py-12 lg:min-h-full"
                style="background-image: linear-gradient(180deg, rgba(7, 45, 28, 0.05) 5%, rgba(7, 45, 28, 0.45) 42%, rgba(7, 45, 28, 0.96) 100%), url('{{ asset('images/hero.jpg') }}');">
                <div class="pointer-events-none absolute -left-20 -top-20 h-64 w-64 rounded-full border border-emerald-100/20"></div>
                <div class="pointer-events-none absolute -bottom-28 -right-20 h-80 w-80 rounded-full border border-emerald-100/15"></div>

                <div class="relative">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-emerald-50 backdrop-blur">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                        COMMUNITY &amp; EDUCATION AID
                    </span>
                    <h2 class="mt-5 max-w-sm text-3xl font-bold leading-tight tracking-tight sm:text-4xl">
                        Join Our Foundation
                    </h2>
                    <p class="mt-3 max-w-sm text-sm leading-6 text-emerald-50/90 sm:text-base">
                        Together, we can build a brighter future for our community.
                    </p>

                    <ul class="mt-8 space-y-4">
                        <li class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-100 ring-1 ring-white/15">
                                <x-icon name="check-circle" class="h-5 w-5" />
                            </span>
                            <span>
                                <span class="block text-sm font-semibold">Support Communities</span>
                                <span class="mt-0.5 block text-xs text-emerald-50/75">Bring hope to those in need</span>
                            </span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-100 ring-1 ring-white/15">
                                <x-icon name="layers" class="h-5 w-5" />
                            </span>
                            <span>
                                <span class="block text-sm font-semibold">Promote Education</span>
                                <span class="mt-0.5 block text-xs text-emerald-50/75">Empower the next generation</span>
                            </span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-100 ring-1 ring-white/15">
                                <x-icon name="users-round" class="h-5 w-5" />
                            </span>
                            <span>
                                <span class="block text-sm font-semibold">Create Lasting Change</span>
                                <span class="mt-0.5 block text-xs text-emerald-50/75">Build a better tomorrow</span>
                            </span>
                        </li>
                    </ul>
                </div>
            </aside>

            <div class="bg-white px-5 py-8 dark:bg-slate-900 sm:px-8 sm:py-10 lg:px-10">
                <div class="mb-6">
                    <div
                        class="mb-3 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        JOIN OUR FOUNDATION
                    </div>

                    <h1 class="text-3xl font-bold tracking-tight text-emerald-950 dark:text-white">
                        Create Your Account
                    </h1>

                    <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">
                        Please fill in the form to register for our foundation system.
                    </p>
                </div>

                <form method="POST" action="{{ route('register') }}" data-recaptcha-action="register" class="space-y-5">

        @csrf

        {{-- Full Name --}}
        <div>
            <x-input-label for="name" value="Full Name" class="dark:text-slate-200" />

            <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500" :value="old('name')"
                placeholder="Enter your full name" required autofocus autocomplete="name" />

            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        {{-- Email Address --}}
        <div>
            <x-input-label for="email" value="Email Address" class="dark:text-slate-200" />

            <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500" :value="old('email')"
                placeholder="Enter your email address" required autocomplete="username" />

            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        {{-- Password --}}
        <div>
            <x-input-label for="password" value="Password" class="dark:text-slate-200" />

            <x-text-input id="password" name="password" type="password" class="mt-1.5 block w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                placeholder="Create a strong password" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        {{-- Confirm Password --}}
        <div>
            <x-input-label for="password_confirmation" value="Confirm Password" class="dark:text-slate-200" />

            <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                class="mt-1.5 block w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500" placeholder="Enter your password again" required
                autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        {{-- Terms --}}
        <div>
            <label class="flex items-start gap-2.5 text-xs leading-5 text-gray-600 dark:text-gray-400">
                <input type="checkbox" name="terms" value="1"
                    class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" {{ old('terms')
                    ? 'checked' : '' }}>

                <span>
                    I agree to the Terms and Conditions and confirm that the information provided is accurate.
                </span>
            </label>

            <x-input-error :messages="$errors->get('terms')" class="mt-1.5" />
        </div>

        <input type="hidden" name="recaptcha_token" id="recaptcha_token">

        {{-- Submit --}}
        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-800 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-200 active:scale-[0.99] dark:focus:ring-emerald-900">
            Create Account

            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
        </button>

        <p class="text-center text-sm text-gray-500 dark:text-gray-400">
            Already have an account?
            <a href="{{ route('login') }}"
                class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400">
                Sign in
            </a>
        </p>

                </form>
            </div>
        </div>
    </div>
</section>

@if (config('services.recaptcha.site_key'))
    <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
    <script>
        document.addEventListener('submit', async function (event) {
            const form = event.target.closest('form[data-recaptcha-action="register"]');
            if (!form) return;

            event.preventDefault();

            const button = form.querySelector('[type="submit"]');
            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }

            try {
                const token = await grecaptcha.execute(
                    '{{ config('services.recaptcha.site_key') }}',
                    { action: form.dataset.recaptchaAction }
                );

                const input = form.querySelector('[name="recaptcha_token"]');
                if (input) input.value = token;

                form.submit();
            } catch (error) {
                if (button) {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                }

                alert('Security verification could not start. Please try again.');
            }
        }, true);
    </script>
@endif
@endsection