<x-guest-layout>
    <div class="mb-8 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
            <x-icon name="mail-check" class="h-8 w-8" />
        </div>

        <p class="mt-6 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">
            Email verification
        </p>

        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
            Check your inbox
        </h1>

        <p class="mt-3 text-sm leading-6 text-slate-500">
            We sent a six-digit verification code to
        </p>

        <p class="mt-1 break-all text-sm font-semibold text-slate-800">
            {{ $email }}
        </p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('register.otp.verify') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="otp" :value="__('Verification code')" :required="true" />

            <input id="otp" name="otp" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}"
                autocomplete="one-time-code" required autofocus placeholder="000000"
                class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-4 text-center text-2xl font-bold tracking-[0.5em] text-slate-900 shadow-sm placeholder:text-slate-300 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10">

            <x-input-error :messages="$errors->get('otp')" class="mt-2" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />

            <p class="mt-2 text-xs text-slate-400">
                Enter the six-digit code from your email.
            </p>
        </div>

        <x-primary-button
            class="w-full !justify-center !rounded-xl !bg-emerald-700 !py-3 !text-sm !font-semibold hover:!bg-emerald-800 focus:!ring-emerald-600">
            Verify email
            <x-icon name="arrow-right" class="ml-2 h-4 w-4" />
        </x-primary-button>
    </form>

    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <p class="text-center text-xs leading-5 text-slate-500">
            Didn't receive the email? Check your spam folder or request a new verification code.
        </p>

        <form method="POST" action="{{ route('register.otp.resend') }}" class="mt-3">
            @csrf

            <button type="submit"
                class="w-full rounded-lg px-3 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                <x-icon name="refresh-cw" class="mr-1 inline h-4 w-4" />
                Resend verification code
            </button>
        </form>
    </div>

    <div class="mt-7 border-t border-slate-100 pt-6 text-center">
        <p class="text-sm text-slate-500">
            Already verified?
            <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">
                Sign in
            </a>
        </p>
    </div>
</x-guest-layout>