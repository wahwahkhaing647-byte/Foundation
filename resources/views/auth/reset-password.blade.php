@extends('layouts.public')

@section('title', 'Reset Password')

@section('content')
<section
    class="relative isolate flex min-h-[calc(100dvh-4rem)] items-center justify-center bg-[#F4F8F5] bg-cover bg-center px-4 py-8 sm:py-10"
    style="background-image: linear-gradient(90deg, rgba(12, 37, 31, 0.28), rgba(12, 37, 31, 0.12)), url('{{ asset('images/login.jpg') }}');">
    <div class="relative w-full max-w-lg">
        <div class="rounded-3xl border border-white/60 bg-white/95 p-5 shadow-2xl shadow-emerald-950/30 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 sm:p-7">
            <div class="mb-5 text-center">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-700 text-white shadow-md shadow-emerald-900/20">
                    <x-icon name="key-round" class="h-5 w-5" />
                </span>
                <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ __('Choose a new password') }}
                </h1>
                <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-slate-300">
                    Set a new password for your account.
                </p>
            </div>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('password.store') }}" x-data="{ showPassword: false, showConfirmation: false }"
                class="space-y-3">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div>
                    <x-input-label for="email" :value="__('Email address')" :required="true"
                        class="dark:text-slate-200" />
                    <x-text-input id="email"
                        class="mt-1 w-full dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        type="email" name="email" :value="old('email', $request->email)" required autocomplete="email"
                        placeholder="you@example.com" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="password" :value="__('New password')" :required="true"
                        class="dark:text-slate-200" />
                    <div class="relative mt-1">
                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                            autocomplete="new-password" placeholder="Enter your new password"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500">
                        <button type="button" @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-emerald-700"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'">
                            <x-icon name="eye" class="h-5 w-5" x-show="!showPassword" />
                            <x-icon name="eye-off" class="h-5 w-5" x-show="showPassword" />
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" :value="__('Confirm new password')" :required="true"
                        class="dark:text-slate-200" />
                    <div class="relative mt-1">
                        <input id="password_confirmation" :type="showConfirmation ? 'text' : 'password'"
                            name="password_confirmation" required autocomplete="new-password"
                            placeholder="Enter your new password again"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500">
                        <button type="button" @click="showConfirmation = !showConfirmation"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-emerald-700"
                            :aria-label="showConfirmation ? 'Hide confirmation password' : 'Show confirmation password'">
                            <x-icon name="eye" class="h-5 w-5" x-show="!showConfirmation" />
                            <x-icon name="eye-off" class="h-5 w-5" x-show="showConfirmation" />
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
                </div>

                <button type="submit"
                    class="flex w-full items-center justify-center gap-3 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 active:scale-[0.99]">
                    {{ __('Reset password') }}
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </form>

            <div class="mt-4 text-center">
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to login
                </a>
            </div>

            @if (Route::has('register'))
            <div class="mt-4 border-t border-slate-200 pt-3 text-center dark:border-slate-700">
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
@endsection
