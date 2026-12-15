@extends('layouts.public')

@section('title', 'Verify your email')

@section('content')
<section
    class="relative isolate flex min-h-[calc(100dvh-4.5rem)] items-center justify-center bg-[#F4F8F5] bg-cover bg-center px-4 py-8 sm:py-10"
    style="background-image: linear-gradient(90deg, rgba(12, 37, 31, 0.28), rgba(12, 37, 31, 0.12)), url('{{ asset('images/login.jpg') }}');">
    <div class="relative w-full max-w-md">
        <div
            class="rounded-3xl border border-white/50 bg-white/95 p-5 shadow-2xl shadow-emerald-950/30 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 sm:p-7">
            <div class="mb-6 text-center">
                <span
                    class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-800 text-white shadow-md shadow-emerald-900/20">
                    <x-icon name="mail-check" class="h-5 w-5" />
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                    Check your inbox
                </h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    We sent a six-digit verification code to
                </p>
                <p class="mt-1 break-all text-sm font-semibold text-slate-800 dark:text-slate-100">
                    {{ $email }}
                </p>
            </div>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            @if ($errors->has('otp') || $errors->has('email'))
            <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach (array_merge($errors->get('otp'), $errors->get('email')) as $message)
                <p>{{ $message }}</p>
                @endforeach
            </div>
            @endif

            <form method="POST" action="{{ route('register.otp.verify') }}" data-otp-form class="space-y-4">
                @csrf
                <input type="hidden" name="otp" value="{{ old('otp') }}">

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-slate-800 dark:text-slate-200">
                        Verification code <span class="text-rose-600" aria-hidden="true">*</span>
                    </legend>

                    <div class="grid w-full min-w-0 grid-cols-6 gap-2 sm:gap-2.5">
                        @for ($digit = 0; $digit < 6; $digit++)
                        <input type="text"
                            inputmode="numeric"
                            pattern="[0-9]"
                            maxlength="{{ $digit === 0 ? 6 : 1 }}"
                            required
                            autocomplete="{{ $digit === 0 ? 'one-time-code' : 'off' }}"
                            aria-label="Verification code digit {{ $digit + 1 }}"
                            value="{{ substr((string) old('otp', ''), $digit, 1) }}"
                            @if ($digit === 0) autofocus @endif
                            class="h-11 w-full min-w-0 rounded-xl border border-slate-300 bg-white px-1 text-center text-lg font-semibold text-slate-800 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        @endfor
                    </div>

                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        Enter the six-digit code from your email.
                    </p>
                </fieldset>

                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">
                    <x-icon name="log-out" class="h-4 w-4 rotate-180" />
                    Verify email
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </form>

            <div class="mt-4 text-center text-xs leading-5 text-slate-600 dark:text-slate-300">
                Didn't receive the email? Check your spam folder or
                <form method="POST" action="{{ route('register.otp.resend') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="font-semibold text-emerald-700 underline decoration-emerald-300 underline-offset-2 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                        request a new verification code
                    </button>.
                </form>
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4 text-center dark:border-slate-700">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Don't have an account?
                    <a href="{{ route('register') }}"
                        class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                        Register here
                    </a>
                </p>
            </div>
        </div>
    </div>
</section>

<script>
    (() => {
        const form = document.querySelector('[data-otp-form]');
        if (!form) return;

        const digits = Array.from(form.querySelectorAll('[aria-label^="Verification code digit"]'));
        const otp = form.querySelector('input[name="otp"]');
        const syncOtp = () => {
            otp.value = digits.map((input) => input.value).join('');
        };

        const fillDigits = (startIndex, value) => {
            const numbers = value.replace(/\D/g, '').slice(0, digits.length - startIndex);
            numbers.split('').forEach((number, offset) => {
                digits[startIndex + offset].value = number;
            });
            syncOtp();
            digits[Math.min(startIndex + numbers.length, digits.length - 1)].focus();
        };

        digits.forEach((input, index) => {
            input.addEventListener('input', () => {
                const value = input.value.replace(/\D/g, '');
                if (value.length > 1) {
                    fillDigits(index, value);
                    return;
                }

                input.value = value;
                syncOtp();
                if (value && index < digits.length - 1) digits[index + 1].focus();
            });

            input.addEventListener('paste', (event) => {
                event.preventDefault();
                fillDigits(index, event.clipboardData.getData('text'));
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Backspace' && !input.value && index > 0) {
                    digits[index - 1].focus();
                } else if (event.key === 'ArrowLeft' && index > 0) {
                    digits[index - 1].focus();
                } else if (event.key === 'ArrowRight' && index < digits.length - 1) {
                    digits[index + 1].focus();
                }
            });
        });

        syncOtp();
    })();
</script>
@endsection
