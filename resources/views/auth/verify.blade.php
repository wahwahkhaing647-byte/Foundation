@extends('layouts.public')

@section('title', 'Verify your sign-in')

@section('content')
<section
    class="relative isolate flex min-h-[calc(100dvh-4rem)] items-center justify-center bg-[#F4F8F5] bg-cover bg-center px-4 py-8 sm:py-10"
    style="background-image: linear-gradient(90deg, rgba(12, 37, 31, 0.28), rgba(12, 37, 31, 0.12)), url('{{ asset('images/login.jpg') }}');">
    <div class="relative w-full max-w-lg">
        <div
            class="rounded-3xl border border-white/60 bg-white/95 p-5 shadow-2xl shadow-emerald-950/30 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 sm:p-8">
            <div class="mb-6 text-center">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-800 text-white shadow-md shadow-emerald-900/20">
                    <x-icon name="shield-check" class="h-6 w-6" />
                </span>
                <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ __('Verify your sign-in') }}
                </h1>
                <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-600 dark:text-slate-300">
                    {{ __('Enter a six-digit authenticator code or one unused recovery code to continue.') }}
                </p>
            </div>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('twofactor.verify.post') }}" class="space-y-5">
                @csrf

                <div>
                    <x-input-label for="code" :value="__('Verification or recovery code')" :required="true"
                        class="dark:text-slate-200" />
                    <x-text-input id="code"
                        class="mt-1 w-full rounded-xl dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        type="text" name="code" :value="old('code')" minlength="6"
                        maxlength="20" autocomplete="one-time-code" required autofocus
                        placeholder="{{ __('Enter your code') }}" />
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>

                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 active:scale-[0.99]">
                    {{ __('Verify and continue') }}
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </form>

            <div class="mt-5 text-center">
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 transition hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    {{ __('Back to login') }}
                </a>
            </div>

            @if (Route::has('register'))
            <div class="mt-5 border-t border-slate-200 pt-4 text-center dark:border-slate-700">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ __("Don't have an account?") }}
                    <a href="{{ route('register') }}"
                        class="font-semibold text-emerald-800 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">
                        {{ __('Register here') }}
                    </a>
                </p>
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
