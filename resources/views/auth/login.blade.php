@extends('layouts.public')

@section('title', 'Login')

@section('content')
<section
    class="relative isolate flex min-h-[620px] items-center justify-center overflow-hidden bg-slate-950 bg-cover bg-center px-4 py-12 sm:min-h-[680px] sm:py-16"
    style="background-image: linear-gradient(90deg, rgba(126, 157, 148, 0.04), rgba(122, 171, 157, 0.14)), url('{{ asset('images/login.jpg') }}');">

    <div class="relative w-full max-w-md">
        <div class="mb-3 flex justify-end">
            <button type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/40 bg-white/90 text-emerald-900 shadow-sm backdrop-blur transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 dark:border-slate-600 dark:bg-slate-900/90 dark:text-emerald-300 dark:hover:bg-slate-800"
                x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
                :title="dark ? 'Switch to light mode' : 'Switch to dark mode'">
                <x-icon name="sun" class="h-5 w-5" x-show="dark" />
                <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
            </button>
        </div>

        <div
            class="rounded-3xl border border-white/50 bg-white/95 p-6 shadow-2xl shadow-emerald-950/30 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 sm:p-8">
            <div class="mb-6 text-center">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-800 text-white shadow-md shadow-emerald-900/20">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="4" y="10" width="16" height="11" rx="2" stroke-width="1.8" />
                        <path d="M8 10V7a4 4 0 0 1 8 0v3" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M12 14v3" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </span>
                <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Welcome Back!
                </h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Login to your account
                </p>
            </div>

            <x-auth-session-status class="mb-5" :status="session('status')" />

            @if ($errors->has('oauth'))
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first('oauth') }}
            </div>
            @endif

            <form method="POST" action="{{ route('login') }}" data-recaptcha-action="login" class="space-y-4">
                @csrf
                <input type="hidden" name="recaptcha_token" value="">

                <div>
                    <x-input-label for="email" :value="__('Email address')" :required="true"
                        class="dark:text-slate-200" />

                    <x-text-input id="email"
                        class="mt-1.5 w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        type="email" name="email" :value="old('email')" required autofocus autocomplete="username"
                        placeholder="you@example.com" />

                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div x-data="{ showPassword: false }">
                    <x-input-label for="password" :value="__('Password')" :required="true"
                        class="dark:text-slate-200" />

                    <div class="relative mt-1.5">
                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                            autocomplete="current-password" placeholder="Enter your password"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500">

                        <button type="button" @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-emerald-700"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'">
                            <x-icon name="eye" class="h-5 w-5" x-show="!showPassword" />
                            <x-icon name="eye-off" class="h-5 w-5" x-show="showPassword" />
                        </button>
                    </div>

                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between gap-3">
                    <label for="remember"
                        class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                        <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))
                            class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                        Remember me
                    </label>

                    @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                        class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                        Forgot password?
                    </a>
                    @endif
                </div>

                <x-primary-button
                    class="w-full !justify-center !rounded-xl !bg-emerald-700 !py-3 !text-sm !font-semibold hover:!bg-emerald-800 focus:!ring-emerald-600">
                    <x-icon name="log-out" class="mr-2 h-4 w-4 rotate-180" />
                    Login
                    <x-icon name="arrow-right" class="ml-2 h-4 w-4" />
                </x-primary-button>

                <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-3" />
            </form>

            @if (Route::has('google') || Route::has('github'))
            <div class="my-6 flex items-center gap-3">
                <span class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></span>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Or continue with
                </span>
                <span class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                @if (Route::has('google'))
                <a href="{{ route('google') }}"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span class="font-bold">G</span>
                    Google
                </a>
                @endif

                @if (Route::has('github'))
                <a href="{{ route('github') }}"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span class="font-bold">GH</span>
                    GitHub
                </a>
                @endif
            </div>
            @endif

            @if (Route::has('register'))
            <div class="mt-6 border-t border-slate-100 pt-5 text-center dark:border-slate-700">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Don't have an account?
                    <a href="{{ route('register') }}"
                        class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                        Register here
                    </a>
                </p>
            </div>
            @endif
        </div>
    </div>
</section>

@if (config('services.recaptcha.site_key'))
<script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
<script>
    document.addEventListener('submit', async function (event) {
            const form = event.target.closest('form[data-recaptcha-action="login"]');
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