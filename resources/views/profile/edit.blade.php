@extends(($roleDashboard ?? false) && ($activeRole?->name ?? null) !== config('foundation.roles.default') ? 'layouts.app' : 'layouts.public')

@section('title', 'My profile')

@section('content')
@php
    $returnTo = request()->query('return_to');
    $returnPath = is_string($returnTo) ? parse_url($returnTo, PHP_URL_PATH) : null;
    $isAssistanceForm = is_string($returnTo)
        && str_starts_with($returnTo, '/')
        && ! str_starts_with($returnTo, '//')
        && parse_url($returnTo, PHP_URL_HOST) === null
        && is_string($returnPath)
        && (preg_match('#^/projects/\d+/financial-assistance/apply$#', $returnPath)
            || preg_match('#^/financial-assistance-applications/\d+/edit$#', $returnPath));
    $profileRoles = $user->roles
        ->map(fn ($role) => \Illuminate\Support\Str::headline($role->name))
        ->implode(' / ') ?: 'User';
    $profileModalOpen = $errors->has('name')
        || $errors->has('email')
        || session('status') === 'profile-updated';
    $passwordModalOpen = count($errors->updatePassword->all()) > 0
        || session('status') === 'password-updated';
@endphp
<style>
    @keyframes profile-rise-in {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes profile-avatar-in {
        from { opacity: 0; transform: scale(.88); }
        to { opacity: 1; transform: scale(1); }
    }
    .profile-rise-in { animation: profile-rise-in .45s cubic-bezier(.2,.7,.25,1) both; }
    .profile-delay-1 { animation-delay: .06s; }
    .profile-delay-2 { animation-delay: .12s; }
    .profile-delay-3 { animation-delay: .18s; }
    .profile-avatar-in { animation: profile-avatar-in .4s cubic-bezier(.2,.7,.25,1) both; }
    .profile-form-dialog {
        width: min(36rem, calc(100vw - 2rem));
        max-height: 90vh;
    }
    .profile-form-dialog::backdrop {
        background: rgb(15 23 42 / 0.6);
        backdrop-filter: blur(2px);
    }
    @media (prefers-reduced-motion: reduce) {
        .profile-rise-in, .profile-avatar-in {
            animation: none !important;
        }
    }
</style>
<section class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="profile-rise-in mb-4 flex flex-wrap items-end justify-between gap-2">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Account settings</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">My profile</h1>
        </div>
        <p class="text-sm text-slate-500">View and manage your personal information, address, and account security.</p>
    </div>

    @if (session('status') === 'profile-image-updated')
        <div role="status" class="mb-4 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800">
            <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>Profile image updated successfully.</p>
        </div>
    @elseif (session('status') === 'profile-image-removed')
        <div role="status" class="mb-4 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800">
            <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>Profile image removed successfully.</p>
        </div>
    @endif

    @if (in_array(session('success'), ['Address saved.', 'Address updated.'], true))
        <div role="status" aria-live="polite" class="mb-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            <x-icon name="check-circle" class="h-5 w-5 shrink-0" />
            <p>{{ session('success') }} Your application form is updating with this address.</p>
        </div>
    @endif

    <div
        x-data="{}"
        x-init="$nextTick(() => {
            if (@js($passwordModalOpen)) $refs.passwordDialog.showModal();
            else if (@js($profileModalOpen)) $refs.profileDialog.showModal();
        })">
        @php
            $profileMedia = $user->profileImage();
            $imageVersion = $profileMedia ? sha1($profileMedia->url) : null;
        @endphp

        <div class="profile-rise-in profile-delay-1 surface-card mb-4 overflow-hidden">
            <div class="h-4 bg-gradient-to-r from-emerald-800 via-emerald-600 to-emerald-700"></div>
            <div class="flex flex-col gap-5 bg-gradient-to-b from-emerald-50 via-white to-white p-5 sm:flex-row sm:items-center sm:px-7 sm:py-6">
                <form method="POST"
                    action="{{ ($roleDashboard ?? false) ? route('role.profile.image.update', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.update') }}"
                    enctype="multipart/form-data"
                    class="flex w-full min-w-0 flex-1 items-center gap-4 sm:w-auto"
                    x-data="{ preview: null }">
                    @csrf
                    <input id="profile-photo-input" type="file" name="image" accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="preview = URL.createObjectURL($event.target.files[0]); $el.closest('form').submit()">

                    <div class="profile-avatar-in relative h-24 w-24 shrink-0">
                        <div class="h-full w-full overflow-hidden rounded-full border border-emerald-100 bg-emerald-50 shadow-sm">
                            @if ($profileMedia)
                                <img src="{{ route('profile.image', ['user' => $user]) }}?v={{ $imageVersion }}"
                                    alt="{{ $user->name }}"
                                    class="h-full w-full rounded-full object-cover">
                            @else
                                <span class="flex h-full w-full items-center justify-center rounded-full text-3xl font-semibold text-emerald-800">
                                    {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                                </span>
                            @endif
                        </div>
                        <label for="profile-photo-input"
                            class="absolute bottom-0 right-0 flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-[#1F4730] text-white shadow-md transition hover:bg-[#163923]"
                            aria-label="Change profile photo">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" aria-hidden="true">
                                <path d="M4 8h3l2-3h6l2 3h3a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2Z"/>
                                <circle cx="12" cy="13" r="3"/>
                            </svg>
                        </label>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $user->name }}</h2>
                        <p class="truncate text-sm text-slate-600">{{ $user->email }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">
                                {{ $profileRoles }}
                            </span>
                            <span @class([
                                'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium',
                                'bg-emerald-100 text-emerald-800' => $user->hasVerifiedEmail(),
                                'bg-amber-100 text-amber-800' => !$user->hasVerifiedEmail(),
                            ])>
                                @if ($user->hasVerifiedEmail())
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                @endif
                                {{ $user->hasVerifiedEmail() ? 'Verified email' : 'Email not verified' }}
                            </span>
                        </div>
                        @if ($profileMedia)
                            <div class="mt-2">
                                <button type="submit" form="delete-profile-image"
                                    class="text-xs font-medium text-rose-600 hover:text-rose-700">
                                    Remove photo
                                </button>
                            </div>
                        @endif
                        <x-input-error :messages="$errors->get('image')" class="mt-2" />
                    </div>
                </form>

                <form id="delete-profile-image" method="POST"
                    action="{{ ($roleDashboard ?? false) ? route('role.profile.image.delete', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.delete') }}"
                    class="hidden">
                    @csrf
                    @method('DELETE')
                </form>

                <div class="flex w-full shrink-0 flex-col gap-2 sm:w-40">
                    <button type="button" class="btn-primary w-full justify-center"
                        @click="$refs.profileDialog.showModal()">
                        <x-icon name="pencil" class="h-4 w-4" />
                        Edit profile
                    </button>
                    <button type="button" class="btn-secondary w-full justify-center"
                        @click="$refs.passwordDialog.showModal()">
                        <x-icon name="key-round" class="h-4 w-4" />
                        Change password
                    </button>
                </div>
            </div>
        </div>


    <div class="mb-4 grid gap-4 lg:grid-cols-2">
        <section class="profile-rise-in profile-delay-2 surface-card p-4 sm:p-5">
            <h2 class="flex items-center gap-2 text-base font-semibold text-slate-900">
                <x-icon name="user-round" class="h-5 w-5 text-emerald-700" />
                Personal Information
            </h2>
            <dl class="mt-5 grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div class="flex items-start gap-3">
                    <x-icon name="user-round" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-500">Full Name</dt>
                        <dd class="mt-0.5 break-words text-sm font-medium text-slate-900">{{ $user->name }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <x-icon name="mail" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-500">Email Address</dt>
                        <dd class="mt-0.5 break-all text-sm font-medium text-slate-900">{{ $user->email }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.11L8.1 9.9a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.84.58 2.8.7a2 2 0 0 1 1.72 2.04Z"/>
                    </svg>
                    <div>
                        <dt class="text-xs text-slate-500">Phone Number</dt>
                        <dd class="mt-0.5 text-sm font-medium text-slate-900">Not provided</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <x-icon name="users" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div>
                        <dt class="text-xs text-slate-500">Role</dt>
                        <dd class="mt-0.5 text-sm font-medium text-slate-900">{{ $profileRoles }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M16 3v4M8 3v4M3 10h18"/>
                    </svg>
                    <div>
                        <dt class="text-xs text-slate-500">Joined Date</dt>
                        <dd class="mt-0.5 text-sm font-medium text-slate-900">
                            {{ $user->created_at?->format('F j, Y') ?? 'Not available' }}
                        </dd>
                    </div>
                </div>
            </dl>
        </section>

    {{-- Saved addresses --}}
    <section data-address-profile data-address-saved="{{ in_array(session('success'), ['Address saved.', 'Address updated.'], true) ? 'true' : 'false' }}"
             class="profile-rise-in profile-delay-2 surface-card p-4 transition-shadow duration-300 hover:shadow-md sm:p-5"
             x-data="{}"
             x-init="$nextTick(() => {
                if (@js(old('_address_form') || request()->filled('edit_address') || request()->filled('add_address'))) {
                    $refs.addressDialog.showModal();
                }
             })">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">My addresses</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Your saved delivery and contact addresses.
                </p>
            </div>

            <button type="button"
                    class="btn-primary"
                    @click="$refs.addressDialog.showModal()">
                Add address
            </button>
        </div>

        <div class="mt-3 space-y-2">
            @forelse ($addresses as $savedAddress)
                <div class="rounded-lg border border-slate-200 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium text-slate-900">
                            {{ $savedAddress->building_name ?: 'Saved address' }}
                        </p>

                        <div class="flex items-center gap-2">
                            @if ($savedAddress->is_default)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                    Default
                                </span>
                            @endif

                            <a href="{{ request()->fullUrlWithQuery([
                                'edit_address' => $savedAddress->getKey()
                            ]) }}"
                               class="btn-secondary">
                                Edit
                            </a>
                        </div>
                    </div>

                    <p class="mt-1.5 text-sm leading-5 text-slate-600">
                        {{ collect([
                            $savedAddress->unit_number,
                            $savedAddress->ward?->name,
                            $savedAddress->township?->name,
                            $savedAddress->district?->name,
                            $savedAddress->state?->name,
                            $savedAddress->country?->name,
                            $savedAddress->postal_code,
                        ])->filter()->implode(', ') }}
                    </p>

                    @if ($savedAddress->landmark)
                        <p class="mt-1 text-xs text-slate-500">
                            Landmark: {{ $savedAddress->landmark }}
                        </p>
                    @endif
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-slate-300 px-4 py-4 text-center">
                    <p class="text-sm font-medium text-slate-700">
                        No saved addresses yet.
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        Click Add address to create your first address.
                    </p>
                </div>
            @endforelse
        </div>

        <dialog
            x-ref="addressDialog"
            class="profile-form-dialog overflow-y-auto rounded-2xl border-0 bg-white p-0 text-slate-900 shadow-2xl"
            role="dialog"
            aria-modal="true"
            aria-labelledby="address-dialog-title"
            @click.self="$el.close()">
            <div class="p-5 sm:p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 id="address-dialog-title" class="text-lg font-semibold text-slate-900">
                        {{ $address->exists ? 'Edit your address' : 'Create your address' }}
                    </h2>
                    <button type="button" class="icon-button" aria-label="Close address form"
                        @click="$refs.addressDialog.close()">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mb-4 text-sm text-slate-500">
                    Enter your address and select your Myanmar administrative locations.
                </p>
                <form method="POST"
                      action="{{ $address->exists
                          ? route('addresses.update', $address)
                          : route('addresses.store') }}">
                    @csrf

                    @if ($address->exists)
                        @method('PUT')
                    @endif

                    <input type="hidden" name="_address_form" value="1">
                    @if ($isAssistanceForm)
                        <input type="hidden" data-assistance-return-to name="return_to" value="{{ $returnTo }}">
                    @endif

                    @include('addresses._form', [
                        'address' => $address,
                        'countries' => $countries,
                        'locationOptions' => $locationOptions,
                    ])

                    <div class="mt-3 flex justify-end gap-2">
                        <a href="{{ request()->url() }}" class="btn-secondary">
                            Cancel
                        </a>

                        <button type="submit" class="btn-primary">
                            {{ $address->exists ? 'Update address' : 'Save address' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

    </section>
    </div>

    <section class="profile-rise-in profile-delay-3 surface-card p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" />
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Security &amp; Password</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        For your security, use a strong, unique password for your account.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="btn-secondary" @click="$refs.passwordDialog.showModal()">
                    <x-icon name="key-round" class="h-4 w-4" />
                    Change Password
                </button>
                <a href="{{ route(($roleDashboard ?? false) && ($activeRole?->name ?? null) !== config('foundation.roles.default') ? 'role.twofactor.setup' : 'twofactor.setup') }}"
                    class="btn-secondary">
                    {{ $user->two_factor_enabled ? 'Manage 2FA' : 'Set up 2FA' }}
                </a>
            </div>
        </div>
    </section>

    <section class="surface-card mt-4 border-rose-200 p-4 sm:p-5">
        @include('profile.partials.delete-user-form')
    </section>

        <dialog
            x-ref="profileDialog"
            class="profile-form-dialog overflow-y-auto rounded-2xl border-0 bg-white p-0 text-slate-900 shadow-2xl"
            role="dialog"
            aria-modal="true"
            aria-labelledby="profile-dialog-title"
            @click.self="$el.close()">
            <div class="p-5 sm:p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 id="profile-dialog-title" class="text-lg font-semibold text-slate-900">Edit Profile</h2>
                    <button type="button" class="icon-button" aria-label="Close edit profile form"
                        @click="$refs.profileDialog.close()">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                @include('profile.partials.update-profile-information-form', ['user' => $user])
            </div>
        </dialog>

        <dialog
            x-ref="passwordDialog"
            class="profile-form-dialog overflow-y-auto rounded-2xl border-0 bg-white p-0 text-slate-900 shadow-2xl"
            role="dialog"
            aria-modal="true"
            aria-labelledby="password-dialog-title"
            @click.self="$el.close()">
            <div class="p-5 sm:p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 id="password-dialog-title" class="text-lg font-semibold text-slate-900">Change Password</h2>
                    <button type="button" class="icon-button" aria-label="Close change password form"
                        @click="$refs.passwordDialog.close()">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                @include('profile.partials.update-password-form')
            </div>
        </dialog>
    </div>
</section>
<script>
    (() => {
        const addressSection = document.querySelector('[data-address-profile]');
        const addressForm = addressSection?.querySelector('form[action*="/addresses"]');
        const returnField = addressForm?.querySelector('[data-assistance-return-to]');
        const returnKey = 'financial-assistance-address-return-to';

        if (returnField && addressForm) {
            addressForm.addEventListener('submit', () => {
                sessionStorage.setItem(returnKey, returnField.value);
            });
        }

        const returnToApplication = sessionStorage.getItem(returnKey);
        if (returnToApplication && addressSection?.dataset.addressSaved === 'true') {
            sessionStorage.removeItem(returnKey);
            sessionStorage.setItem('financial-assistance-address-reload', '1');
            window.setTimeout(() => window.location.replace(returnToApplication), 1800);
        }
    })();
</script>
@endsection
