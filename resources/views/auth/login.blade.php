<x-guest-layout>
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">
            Welcome back
        </p>

        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
            Sign in to your account
        </h1>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            Access your account to manage your activities and stay connected.
        </p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    @if ($errors->has('oauth'))
    <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        {{ $errors->first('oauth') }}
    </div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-recaptcha-action="login" class="space-y-5">
        @csrf
        <input type="hidden" name="recaptcha_token" value="">

        <div>
            <x-input-label for="email" :value="__('Email address')" :required="true" />

            <x-text-input id="email" class="mt-1.5 w-full" type="email" name="email" :value="old('email')" required
                autofocus autocomplete="username" placeholder="you@example.com" />

            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" :required="true" />

                @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}"
                    class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">
                    Forgot password?
                </a>
                @endif
            </div>

            <div class="relative mt-1.5">
                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                    autocomplete="current-password" placeholder="Enter your password"
                    class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">

                <button type="button" @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-emerald-700"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <x-icon name="eye" class="h-5 w-5" x-show="!showPassword" />
                    <x-icon name="eye-off" class="h-5 w-5" x-show="showPassword" />
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))
                    class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                Remember me
            </label>
        </div>

        <x-primary-button
            class="w-full !justify-center !rounded-xl !bg-emerald-700 !py-3 !text-sm !font-semibold hover:!bg-emerald-800 focus:!ring-emerald-600">
            Sign in
            <x-icon name="arrow-right" class="ml-2 h-4 w-4" />
        </x-primary-button>

        <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-3" />
    </form>

    @if (Route::has('google') || Route::has('github'))
    <div class="my-7 flex items-center gap-3">
        <span class="h-px flex-1 bg-slate-200"></span>
        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            Or continue with
        </span>
        <span class="h-px flex-1 bg-slate-200"></span>
    </div>

    <div class="grid grid-cols-2 gap-3">
        @if (Route::has('google'))
        <a href="{{ route('google') }}"
            class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">
            <span class="font-bold">G</span>
            Google
        </a>
        @endif

        @if (Route::has('github'))
        <a href="{{ route('github') }}"
            class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">
            <span class="font-bold">GH</span>
            GitHub
        </a>
        @endif
    </div>
    @endif

    @if (Route::has('register'))
    <div class="mt-7 border-t border-slate-100 pt-6 text-center">
        <p class="text-sm text-slate-500">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">
                Create an account
            </a>
        </p>
    </div>
    @endif
</x-guest-layout>