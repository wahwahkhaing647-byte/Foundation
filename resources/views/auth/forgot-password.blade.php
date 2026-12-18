@extends('layouts.public')

@section('title', 'Forgot Password')

@section('content')
<section
    class="relative isolate flex min-h-[calc(100dvh-4rem)] items-center justify-center bg-[#F4F8F5] bg-cover bg-center px-4 py-8 sm:py-10"
    style="background-image: linear-gradient(90deg, rgba(12, 37, 31, 0.28), rgba(12, 37, 31, 0.12)), url('{{ asset('images/login.jpg') }}');">
    <div class="relative w-full max-w-lg">
        <div class="rounded-3xl border border-white/60 bg-white/95 p-5 shadow-2xl shadow-emerald-950/30 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 sm:p-7">
            <div class="mb-6 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-700 text-white shadow-lg shadow-emerald-900/20">
                    <x-icon name="key-round" class="h-8 w-8" />
                </span>
                <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Forgot Password?
                </h1>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                    Enter your email address and we'll send you a password reset link.
                </p>
            </div>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('password.email') }}" data-recaptcha-action="forgot_password"
                class="space-y-4">
                @csrf
                <input type="hidden" name="recaptcha_token" value="">

                <div>
                    <x-input-label for="email" :value="__('Email address')" :required="true"
                        class="dark:text-slate-200" />
                    <x-text-input id="email"
                        class="mt-1 w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        type="email" name="email" :value="old('email')" required autocomplete="email"
                        placeholder="you@example.com" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <button type="submit"
                    class="flex w-full items-center justify-center gap-3 rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-700/20 active:scale-[0.99]">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    {{ __('Send reset link') }}
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
                <x-input-error :messages="$errors->get('recaptcha_token')" />
            </form>

            <div class="mt-5 text-center">
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to login
                </a>
            </div>

            @if (Route::has('register'))
            <div class="mt-5 border-t border-slate-200 pt-4 text-center dark:border-slate-700">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Don't have an account?
                    <a href="{{ route('register') }}"
                        class="font-semibold text-emerald-800 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">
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
        const form = event.target.closest('form[data-recaptcha-action="forgot_password"]');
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
