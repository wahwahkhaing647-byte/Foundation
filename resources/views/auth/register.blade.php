<x-guest-layout>
    <div class="mb-6">
        <div
            class="mb-3 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            JOIN OUR FOUNDATION
        </div>

        <h1 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
            Create an Account
        </h1>

        <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
            Complete your information and choose how you want to participate.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" data-recaptcha-action="register" class="space-y-5">

        @csrf

        {{-- Full Name --}}
        <div>
            <x-input-label for="name" value="Full Name" />

            <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name')"
                placeholder="Enter your full name" required autofocus autocomplete="name" />

            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        {{-- Email Address --}}
        <div>
            <x-input-label for="email" value="Email Address" />

            <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email')"
                placeholder="Enter your email address" required autocomplete="username" />

            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        {{-- Password --}}
        <div>
            <x-input-label for="password" value="Password" />

            <x-text-input id="password" name="password" type="password" class="mt-1.5 block w-full"
                placeholder="Create a strong password" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        {{-- Confirm Password --}}
        <div>
            <x-input-label for="password_confirmation" value="Confirm Password" />

            <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                class="mt-1.5 block w-full" placeholder="Enter your password again" required
                autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        {{-- Account Type --}}
        <div class="border-t border-gray-100 pt-5 dark:border-gray-700">

            <div class="mb-3">
                <x-input-label value="Choose Your Account Type" />

                <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                    Select the role you want to register for.
                </p>
            </div>

            <div class="space-y-3">

                {{-- User --}}
                <label class="block cursor-pointer">
                    <input type="radio" name="role" value="user" class="peer sr-only" {{ old('role', 'user' )==='user'
                        ? 'checked' : '' }} required>

                    <div
                        class="flex items-center gap-4 rounded-xl border border-gray-200 bg-white p-4 transition
                                hover:border-emerald-300
                                peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70
                                peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500
                                dark:border-gray-700 dark:bg-gray-800 dark:peer-checked:border-emerald-500 dark:peer-checked:bg-emerald-950/30">

                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                    d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m8-13a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                                    User
                                </h3>

                                <span
                                    class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                                    Instant Access
                                </span>
                            </div>

                            <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                Donate to projects and apply for financial assistance.
                            </p>
                        </div>

                        <span
                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-gray-300 text-transparent peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white dark:border-gray-600">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-width="3" stroke-linecap="round" stroke-linejoin="round"
                                    d="m5 12 4 4L19 6" />
                            </svg>
                        </span>
                    </div>
                </label>

                {{-- Fund Manager --}}
                <label class="block cursor-pointer">
                    <input type="radio" name="role" value="fund-manager" class="peer sr-only" {{
                        old('role')==='fund-manager' ? 'checked' : '' }}>

                    <div
                        class="flex items-center gap-4 rounded-xl border border-gray-200 bg-white p-4 transition
                                hover:border-emerald-300
                                peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70
                                peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500
                                dark:border-gray-700 dark:bg-gray-800 dark:peer-checked:border-emerald-500 dark:peer-checked:bg-emerald-950/30">

                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 2v20m7-16H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H5" />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                                    Fund Manager
                                </h3>

                                <span
                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                    Approval Required
                                </span>
                            </div>

                            <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                Manage donations, fund transactions and disbursements.
                            </p>
                        </div>

                        <span
                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-gray-300 text-transparent peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white dark:border-gray-600">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-width="3" stroke-linecap="round" stroke-linejoin="round"
                                    d="m5 12 4 4L19 6" />
                            </svg>
                        </span>
                    </div>
                </label>

                {{-- Assistance Admin --}}
                <label class="block cursor-pointer">
                    <input type="radio" name="role" value="assistance-admin" class="peer sr-only" {{
                        old('role')==='assistance-admin' ? 'checked' : '' }}>

                    <div
                        class="flex items-center gap-4 rounded-xl border border-gray-200 bg-white p-4 transition
                                hover:border-emerald-300
                                peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70
                                peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500
                                dark:border-gray-700 dark:bg-gray-800 dark:peer-checked:border-emerald-500 dark:peer-checked:bg-emerald-950/30">

                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 dark:bg-violet-900/50 dark:text-violet-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                    d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m8-13a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm5 0v6m-3-3h6" />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                                    Assistance Admin
                                </h3>

                                <span
                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                    Approval Required
                                </span>
                            </div>

                            <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                Review assistance applications and manage projects.
                            </p>
                        </div>

                        <span
                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-gray-300 text-transparent peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white dark:border-gray-600">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-width="3" stroke-linecap="round" stroke-linejoin="round"
                                    d="m5 12 4 4L19 6" />
                            </svg>
                        </span>
                    </div>
                </label>

            </div>

            <x-input-error :messages="$errors->get('role')" class="mt-2" />

            <div class="mt-3 flex gap-2 rounded-lg bg-gray-50 p-3 dark:bg-gray-800/80">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v3m0 4h.01M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                </svg>

                <p class="text-xs leading-5 text-gray-500 dark:text-gray-400">
                    Administrative roles require Super Admin approval.
                    Until approved, your account will have standard User access.
                </p>
            </div>
        </div>

        {{-- Terms --}}
        <div>
            <label class="flex items-start gap-2.5 text-xs leading-5 text-gray-600 dark:text-gray-400">
                <input type="checkbox" name="terms" value="1"
                    class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" {{ old('terms')
                    ? 'checked' : '' }}>

                <span>
                    I agree to the Terms and Conditions and confirm that the information provided is accurate.
                </span>
            </label>

            <x-input-error :messages="$errors->get('terms')" class="mt-1.5" />
        </div>

        <input type="hidden" name="recaptcha_token" id="recaptcha_token">

        {{-- Submit --}}
        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-800 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900 focus:outline-none focus:ring-4 focus:ring-emerald-200 active:scale-[0.99] dark:focus:ring-emerald-900">
            Create Account

            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
        </button>

        <p class="text-center text-sm text-gray-500 dark:text-gray-400">
            Already have an account?
            <a href="{{ route('login') }}"
                class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400">
                Sign in
            </a>
        </p>

    </form>
</x-guest-layout>