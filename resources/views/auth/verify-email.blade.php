<x-guest-layout>
    <div class="mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Email verification</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ __('Verify your email') }}</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">
            {{ __('Please verify your email address using the link we sent you. If you did not receive it, request another below.') }}
        </p>
    </div>

    @if (session('status') === 'verification-link-sent')
        <div role="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm font-medium text-emerald-800">
            {{ __('A new verification link has been sent to your email address.') }}
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="w-full">{{ __('Resend verification email') }}</x-primary-button>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit"
                class="rounded-md px-3 py-2 text-sm font-medium text-slate-500 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                {{ __('Sign out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
