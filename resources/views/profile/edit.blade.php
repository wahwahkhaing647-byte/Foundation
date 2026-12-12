@extends(($roleDashboard ?? false) && ($activeRole?->name ?? null) !== 'user' ? 'layouts.app' : 'layouts.public')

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
    .profile-settings-grid > * { animation: profile-rise-in .45s cubic-bezier(.2,.7,.25,1) both; }
    .profile-settings-grid > :nth-child(2) { animation-delay: .06s; }
    .profile-settings-grid > :nth-child(3) { animation-delay: .12s; }
    .profile-settings-grid > :nth-child(4) { animation-delay: .18s; }
    @media (prefers-reduced-motion: reduce) {
        .profile-rise-in, .profile-avatar-in, .profile-settings-grid > * {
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
        <p class="text-xs text-slate-500">Manage your personal information and account security.</p>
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

    <div class="profile-rise-in profile-delay-1 mb-4 surface-card p-4 transition-shadow duration-300 hover:shadow-md sm:p-5">
        <div class="flex flex-wrap items-center gap-3" x-data="{ preview: null }">
            @php
                $profileMedia = $user->profileImage();
                $imageVersion = $profileMedia ? sha1($profileMedia->url) : null;
            @endphp

            @if ($profileMedia)
                <img
                    src="{{ route('profile.image', ['user' => $user]) }}?v={{ $imageVersion }}"
                    alt="{{ $user->name }}"
                    class="profile-avatar-in h-12 w-12 rounded-full object-cover ring-2 ring-emerald-100"
                >
            @else
                <span class="profile-avatar-in flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-lg font-semibold text-emerald-800">
                    {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-semibold text-slate-900">{{ $user->name }}</h2>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                <form method="POST" action="{{ ($roleDashboard ?? false) ? route('role.profile.image.update', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.update') }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap items-center gap-2">
                    @csrf
                    <label class="btn-secondary cursor-pointer px-3">
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="preview = URL.createObjectURL($event.target.files[0]); $el.closest('form').submit()">
                        Change photo
                    </label>
                    @if ($user->profileImage())
                        <button type="submit" form="delete-profile-image" class="text-sm font-medium text-rose-600 hover:text-rose-700">Remove</button>
                    @endif
                </form>
                <form id="delete-profile-image" method="POST" action="{{ ($roleDashboard ?? false) ? route('role.profile.image.delete', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.delete') }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
            </div>
            <span @class([
                'rounded-full px-2.5 py-1 text-xs font-medium',
                'bg-emerald-50 text-emerald-700' => $user->hasVerifiedEmail(),
                'bg-amber-50 text-amber-700' => !$user->hasVerifiedEmail(),
            ])>
                {{ $user->hasVerifiedEmail() ? 'Verified email' : 'Email not verified' }}
            </span>
        </div>
        @if ($user->roles->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                @foreach ($user->roles as $role)
                    <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ \Illuminate\Support\Str::headline($role->name) }}</span>
                @endforeach
            </div>
        @endif
    </div>


    {{-- Saved addresses --}}
    <section data-address-profile data-address-saved="{{ in_array(session('success'), ['Address saved.', 'Address updated.'], true) ? 'true' : 'false' }}"
             class="profile-rise-in profile-delay-2 surface-card mb-4 p-4 transition-shadow duration-300 hover:shadow-md sm:p-5"
             x-data="{ addressFormOpen: {{ (old('_address_form') || request()->filled('edit_address') || request()->filled('add_address')) ? 'true' : 'false' }} }">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">My addresses</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Your saved delivery and contact addresses.
                </p>
            </div>

            <button type="button"
                    class="btn-primary"
                    @click="addressFormOpen = !addressFormOpen">
                <span x-text="addressFormOpen ? 'Close form' : 'Add address'"></span>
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
                            ]) }}#address-form"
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

        {{-- Inline address creation / editing form --}}
        <div id="address-form" x-cloak x-show="addressFormOpen" x-transition class="mt-4">
            <div class="mb-3">
                <h3 class="text-sm font-semibold text-slate-900">
                    {{ $address->exists ? 'Edit your address' : 'Create your address' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Enter your address and select your Myanmar administrative locations.
                </p>
            </div>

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

    </section>

    <div class="profile-settings-grid grid gap-4 lg:grid-cols-2">
        <section class="surface-card p-4 sm:p-5">
            @include('profile.partials.update-profile-information-form', ['user' => $user])
        </section>
        <section class="surface-card p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-slate-900">Two-factor authentication</p>
                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        {{ $user->two_factor_enabled ? 'Two-factor authentication is active on this account.' : 'Add an authenticator app for an extra sign-in step.' }}
                    </p>
                </div>
                <a href="{{ route(($roleDashboard ?? false) ? 'role.twofactor.setup' : 'twofactor.setup') }}" class="btn-secondary">
                    {{ $user->two_factor_enabled ? 'Manage 2FA' : 'Set up 2FA' }}
                </a>
            </div>
        </section>
        <section class="surface-card p-4 sm:p-5">
            @include('profile.partials.update-password-form')
        </section>
        <section class="surface-card border-rose-200 p-4 sm:p-5 lg:col-span-2">
            @include('profile.partials.delete-user-form')
        </section>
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
