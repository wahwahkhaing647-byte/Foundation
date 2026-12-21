@extends('layouts.public')

@section('title', 'Register')

@section('content')
<section
    class="relative isolate flex min-h-[calc(100dvh-4rem)] items-center justify-center bg-[#F4F8F5] bg-cover bg-center px-4 py-2 sm:py-3"
    style="background-image: linear-gradient(90deg, rgba(126, 157, 148, 0.04), rgba(122, 171, 157, 0.14)), url('{{ asset('images/login.jpg') }}');">
    <div class="relative w-full max-w-md md:max-w-2xl">
        <div
            class="rounded-3xl border border-white/50 bg-white/95 p-4 shadow-2xl shadow-emerald-950/30 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 sm:p-5">
            <div class="mb-3 text-center">
                <span
                    class="mx-auto flex h-9 w-9 items-center justify-center rounded-full bg-emerald-800 text-white shadow-md shadow-emerald-900/20">
                    <x-icon name="users-round" class="h-5 w-5" />
                </span>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                    Create Your Account
                </h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Join our community and get started
                </p>
            </div>

            <form method="POST" action="{{ route('register') }}" data-recaptcha-action="register"
                class="grid grid-cols-1 gap-x-4 gap-y-2 md:grid-cols-2">
                @csrf
                <input type="hidden" name="recaptcha_token" id="recaptcha_token">

                <div>
                    <x-input-label for="name" value="Full Name" :required="true" class="dark:text-slate-200" />
                    <x-text-input id="name" name="name" type="text"
                        class="mt-1 w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        :value="old('name')" required autocomplete="name"
                        placeholder="Enter your full name" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="email" value="Email address" :required="true"
                        class="dark:text-slate-200" />
                    <x-text-input id="email" name="email" type="email"
                        class="mt-1 w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        :value="old('email')" required autocomplete="username"
                        placeholder="Enter your email address" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="password" value="Password" :required="true"
                        class="dark:text-slate-200" />
                    <div class="relative mt-1" x-data="{ showPassword: false }">
                        <x-text-input id="password" name="password" type="password"
                            x-bind:type="showPassword ? 'text' : 'password'"
                            class="w-full pr-12 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                            required autocomplete="new-password" placeholder="Create a strong password" />
                        <button type="button" @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            aria-controls="password">
                            <x-icon name="eye" class="h-5 w-5" x-show="!showPassword" />
                            <x-icon name="eye-off" class="h-5 w-5" x-show="showPassword" />
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" value="Confirm Password" :required="true"
                        class="dark:text-slate-200" />
                    <div class="relative mt-1" x-data="{ showConfirmation: false }">
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                            x-bind:type="showConfirmation ? 'text' : 'password'"
                            class="w-full pr-12 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                            required autocomplete="new-password" placeholder="Enter your password again" />
                        <button type="button" @click="showConfirmation = !showConfirmation"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600"
                            :aria-label="showConfirmation ? 'Hide confirmation password' : 'Show confirmation password'"
                            aria-controls="password_confirmation">
                            <x-icon name="eye" class="h-5 w-5" x-show="!showConfirmation" />
                            <x-icon name="eye-off" class="h-5 w-5" x-show="showConfirmation" />
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
                </div>

                <div class="md:col-span-2">
                    <label for="terms"
                        class="inline-flex cursor-pointer items-start gap-2.5 text-xs leading-5 text-slate-600 dark:text-slate-300">
                        <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms'))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                        <span>
                            I agree to the Terms and Conditions and confirm that the information provided is accurate.
                        </span>
                    </label>
                    <x-input-error :messages="$errors->get('terms')" class="mt-1" />
                </div>

                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 active:scale-[0.99] md:col-span-2">
                    Create Account
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>

                <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-1 md:col-span-2" />
            </form>

            <div class="mt-3 border-t border-slate-100 pt-3 text-center dark:border-slate-700">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Already have an account?
                    <a href="{{ route('login') }}"
                        class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                        Sign in
                    </a>
                </p>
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