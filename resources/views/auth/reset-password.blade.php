<x-guest-layout>
    <div class="mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Account recovery</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ __('Choose a new password') }}</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Set a new password for your account.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-4">
            <x-input-label for="email" :value="__('Email')" :required="true" />
            <x-text-input id="email" class="mt-1 w-full" type="email" name="email"
                :value="old('email', $request->email)" required autofocus autocomplete="email" placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mb-4">
            <x-input-label for="password" :value="__('New password')" :required="true" />
            <x-text-input id="password" class="mt-1 w-full" type="password" name="password" required
                autocomplete="new-password" placeholder="Enter your new password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mb-6">
            <x-input-label for="password_confirmation" :value="__('Confirm new password')" :required="true" />
            <x-text-input id="password_confirmation" class="mt-1 w-full" type="password"
                name="password_confirmation" required autocomplete="new-password" placeholder="Enter your new password again" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">{{ __('Reset password') }}</x-primary-button>
    </form>
</x-guest-layout>
