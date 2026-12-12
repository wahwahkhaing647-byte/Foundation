@extends('layouts.public')

@php
    $application = $application ?? ($data ?? null);
    $project = $project ?? $application?->project;
@endphp

@section('title', $application ? 'Edit Financial Assistance Application' : 'Apply for Financial Assistance')

@section('content')
@php
    $isEditing = $application !== null;
    $applicationHomeAddress = filled($homeAddressText ?? null)
        ? $homeAddressText
        : ($application?->home_address ?? '');
    $hasAddressForApplication = filled($applicationHomeAddress);
    $returnToProfileForm = request()->getRequestUri();
@endphp
<section class="bg-[#f5f8f6] pb-5 pt-2 sm:pb-8 sm:pt-3">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <a href="{{ $isEditing
            ? route('financial-assistance-applications.show', $application)
            : route('public.projects.show', ['id' => $project->id]) }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ $isEditing ? 'Back to application' : 'Back to project' }}
        </a>

        <div class="mb-5 mt-4">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Project assistance</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">
                {{ $isEditing ? 'Update your request' : 'Request financial assistance' }}
            </h1>
            <p class="mt-1 text-sm font-medium text-[#1F4730]">{{ $project->name }}</p>
            <p class="mt-1 text-xs text-slate-500">Only authorized assistance reviewers can view your request.</p>
        </div>

        @if ($errors->any())
        <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-800">
            Please check the highlighted fields.
        </div>
        @endif

        <div>
            <form action="{{ $isEditing
                ? route('financial-assistance-applications.update', $application)
                : route('financial-assistance-applications.store', ['project' => $project]) }}" method="POST"
                enctype="multipart/form-data"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                @csrf
                @if ($isEditing)
                @method('PUT')
                @endif
                <div class="space-y-5 p-4 sm:p-6">
                    <section>
                        <h2 class="text-base font-bold text-slate-900">Application details</h2>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="requested_amount"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Requested amount ({{
                                    $currency->code() }}) <span class="text-rose-600">*</span></label>
                                <input id="requested_amount" name="requested_amount" type="number" min="1000"
                                    step="1000" max="9999999999999.99" required
                                    value="{{ old('requested_amount', $application->requested_amount ?? '') }}"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">
                                @error('requested_amount')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="family_member_count"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">People in your household
                                    <span class="text-rose-600">*</span></label>
                                <input id="family_member_count" name="family_member_count" type="number" min="1"
                                    max="100" step="1" required
                                    value="{{ old('family_member_count', $application->family_member_count ?? 1) }}"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">
                                @error('family_member_count')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="reason" class="mb-1.5 block text-sm font-semibold text-slate-700">Why do you need assistance? <span class="text-rose-600">*</span></label>
                                <textarea id="reason" name="reason" rows="3" minlength="10" maxlength="5000" required
                                    class="w-full resize-y rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm leading-6 outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">{{ old('reason', $application->reason ?? '') }}</textarea>
                                @error('reason')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="border-t border-slate-200 pt-5">
                        <h2 class="text-base font-bold text-slate-900">Contact details</h2>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact_phone" class="mb-1.5 block text-sm font-semibold text-slate-700">Phone
                                    number <span class="text-rose-600">*</span></label>
                                <input id="contact_phone" name="contact_phone" type="tel" maxlength="40" required
                                    value="{{ old('contact_phone', $application->contact_phone ?? '') }}"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">
                                @error('contact_phone')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <p class="mb-1.5 text-sm font-semibold text-slate-700">Home address <span class="text-rose-600">*</span></p>
                                @if ($hasAddressForApplication)
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm leading-5 text-slate-700" aria-label="Home address from your profile">
                                    {{ $applicationHomeAddress }}
                                </div>
                                <input type="hidden" name="home_address" value="{{ $applicationHomeAddress }}">
                                @if (!empty($profileAddress))
                                <a href="{{ route('profile.edit', ['edit_address' => $profileAddress->getKey(), 'return_to' => $returnToProfileForm]) }}#address-form"
                                    class="mt-1.5 inline-flex text-xs font-semibold text-[#1F4730] underline underline-offset-4">
                                    Update your Profile address
                                </a>
                                @endif
                                @else
                                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm text-amber-900">
                                    No address is saved in your profile yet. Add one to continue with your application.
                                </div>
                                <a href="{{ route('profile.edit', ['add_address' => 1, 'return_to' => $returnToProfileForm]) }}#address-form"
                                    class="mt-2 inline-flex items-center gap-1.5 text-sm font-semibold text-[#1F4730] underline underline-offset-4">
                                    Add your address to your Profile
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </a>
                                @endif
                                @error('home_address')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="border-t border-slate-200 pt-5">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                            <h2 class="text-base font-bold text-slate-900">Supporting documents <span class="text-sm font-normal text-slate-500">(optional)</span></h2>
                            <p class="text-xs text-slate-500">
                                @if ($isEditing) Existing files are kept | @endif PDF, JPG or PNG | up to 5 files | 5 MB each
                            </p>
                        </div>
                        @if ($isEditing && $application->media->isNotEmpty())
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($application->media as $media)
                            <li>
                                <a href="{{ route('financial-assistance-applications.documents.download', ['application' => $application, 'document' => $media]) }}"
                                    class="inline-flex rounded-md bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-[#1F4730] underline underline-offset-2">
                                    {{ $media->original_filename }}
                                </a>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                        <input id="supporting_documents" name="supporting_documents[]" type="file" multiple
                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                            class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#1F4730] hover:file:bg-emerald-100">
                        @error('supporting_documents')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                        @foreach ($errors->getMessages() as $key => $messages)
                        @if (str_starts_with($key, 'supporting_documents.'))
                        @foreach ($messages as $message)
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @endforeach
                        @endif
                        @endforeach
                    </section>
                </div>

                <div
                    class="sticky bottom-0 flex flex-col-reverse gap-3 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <a href="{{ $isEditing
                    ? route('financial-assistance-applications.show', $application)
                    : route('public.projects.show', ['id' => $project->id]) }}" class="btn-secondary">
                        Cancel
                    </a>
                    @if ($hasAddressForApplication)
                    <x-primary-button type="submit">
                        {{ $isEditing ? 'Save changes' : 'Submit assistance application' }}
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </x-primary-button>
                    @else
                    <a href="{{ route('profile.edit', ['add_address' => 1, 'return_to' => $returnToProfileForm]) }}#address-form"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#1F4730] px-5 py-3 text-sm font-semibold text-white hover:bg-[#163923]">
                        Add an address to continue
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    @endif
                </div>
            </form>
        </div>
    </div>
</section>
@if (! $hasAddressForApplication)
    <script>
        sessionStorage.setItem(
            'financial-assistance-address-return-to',
            window.location.pathname + window.location.search
        );
    </script>
@endif
@if ($hasAddressForApplication)
    <script>
        if (sessionStorage.getItem('financial-assistance-address-reload') === '1') {
            sessionStorage.removeItem('financial-assistance-address-reload');
            window.location.reload();
        }
    </script>
@endif
@endsection
