@csrf
@if (isset($user))
    @method('PUT')
@endif
<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Account details</h2>
    <p class="mt-1 text-sm text-slate-500">Provide the user's name and sign-in email.</p>
    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="first_name" class="field-label">First name</label>
            <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name ?? '') }}" class="input-control" required autocomplete="given-name">
            <x-input-error :messages="$errors->get('first_name')" />
        </div>
        <div>
            <label for="middle_name" class="field-label">Middle name <span class="font-normal text-slate-400">Optional</span></label>
            <input id="middle_name" name="middle_name" type="text" value="{{ old('middle_name', $user->middle_name ?? '') }}" class="input-control" autocomplete="additional-name">
            <x-input-error :messages="$errors->get('middle_name')" />
        </div>
        <div>
            <label for="last_name" class="field-label">Last name</label>
            <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name ?? '') }}" class="input-control" required autocomplete="family-name">
            <x-input-error :messages="$errors->get('last_name')" />
        </div>
        <div>
            <label for="email" class="field-label">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" class="input-control" required autocomplete="email">
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div @class(['sm:col-span-2' => !isset($user)])>
            <label for="password" class="field-label">Password @if (isset($user))<span class="font-normal text-slate-400">Leave blank to keep current</span>@endif</label>
            <input id="password" name="password" type="password" class="input-control" @required(!isset($user)) autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>
        @if (!isset($user))
            <div>
                <label for="password_confirmation" class="field-label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input-control" required autocomplete="new-password">
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        @else
            <div>
                <label for="password_confirmation" class="field-label">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input-control" autocomplete="new-password">
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        @endif
    </div>
</section>

@if ($canAssignRoles)
    <section class="surface-card p-5 sm:p-6">
        @if (isset($pendingRoleApplication) && $pendingRoleApplication)
            <h2 class="text-sm font-semibold text-slate-900">Role application pending</h2>
            <p class="mt-2 text-sm text-slate-600">
                This user requested the {{ \Illuminate\Support\Str::headline($pendingRoleApplication->requestedRole?->name ?? 'role') }} role.
                Review the application to approve or reject it; direct role assignment is unavailable while it is pending.
            </p>
            @if (\Illuminate\Support\Facades\Route::has('role.role-applications.review'))
                <a href="{{ route('role.role-applications.review', ['roleSlug' => request()->route('roleSlug'), 'view' => $pendingRoleApplication->getKey()]) }}"
                    class="mt-3 inline-flex text-sm font-semibold text-emerald-800 hover:text-emerald-950">
                    Review role application
                </a>
            @endif
        @else
            <input type="hidden" name="roles_present" value="1">
            @php
                $defaultRoleId = $roles->firstWhere('name', config('foundation.roles.default'))?->id;
                $currentRoleId = isset($user) && $user->roles->count() === 1
                    ? $user->roles->first()?->id
                    : (isset($user) ? null : $defaultRoleId);
                $selectedRoleId = old('roles.0', $currentRoleId);
            @endphp
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Role assignment</h2>
                    <p class="mt-1 text-sm text-slate-500">Select one current role. Previous assignments are kept in role history.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $roles->count() }} available</span>
            </div>
            @if (isset($user) && $user->roles->count() > 1)
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    This account currently has multiple roles. Choose the one to keep; the others will be recorded in role history.
                </p>
            @endif
            @if ($roles->isNotEmpty())
                <div class="mt-4">
                    <label for="roles" class="field-label">Current role</label>
                    <select id="roles" name="roles[]" class="input-control" required>
                        <option value="">Choose one role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) $role->id === (string) $selectedRoleId)>
                            {{ \Illuminate\Support\Str::headline($role->name) }} ({{ $role->permissions_count ?? $role->permissions->count() }} permissions)
                        </option>
                    @endforeach
                    </select>
                </div>
            @else
                <div class="mt-4 rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center">
                    <p class="text-sm text-slate-500">There are no roles to assign yet.</p>
                    @can('create', \App\Models\Role::class)
                        <a href="{{ route('role.roles.create') }}" class="mt-2 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-700">Create a role</a>
                    @endcan
                </div>
            @endif
            <x-input-error :messages="$errors->get('roles')" />
        @endif
    </section>
@elseif (isset($user))
    <section class="surface-card p-5 sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Assigned role</h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ $user->roles->map(fn ($role) => \Illuminate\Support\Str::headline($role->name))->join(', ') ?: 'No role' }}.
            Only a Super Admin can change an account's role.
        </p>
    </section>
@else
    <section class="surface-card p-5 sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Assigned role</h2>
        <p class="mt-1 text-sm text-slate-500">The configured default role will be assigned to this new account.</p>
    </section>
@endif
