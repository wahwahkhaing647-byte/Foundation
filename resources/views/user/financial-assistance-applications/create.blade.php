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
<section class="min-h-[calc(100vh-4rem)] bg-[#f3f7f5] py-4 sm:py-6">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <a href="{{ $isEditing
            ? route('financial-assistance-applications.show', $application)
            : route('public.projects.show', ['id' => $project->id]) }}"
            class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-emerald-900">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ $isEditing ? 'Back to application' : 'Back to project' }}
        </a>

        <x-crud.error-summary />

        <div>
            <form action="{{ $isEditing
                ? route('financial-assistance-applications.update', $application)
                : route('financial-assistance-applications.store', ['project' => $project]) }}" method="POST"
                enctype="multipart/form-data"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.04]">
                @csrf
                @if ($isEditing)
                @method('PUT')
                @endif
                <header class="flex flex-col gap-4 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                            {{ $isEditing ? 'Update your request' : 'Apply for Financial Assistance' }}
                        </h1>
                        <p class="mt-1 text-sm text-slate-600">
                            Project #{{ $project->getKey() }} <span class="px-1 text-slate-400">·</span> {{ $project->name }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $isEditing ? 'Review and update your application details.' : 'Request financial assistance by completing the form below.' }}
                        </p>
                    </div>
                    <ol aria-label="Application progress" class="flex shrink-0 items-center gap-2 text-xs">
                        <li aria-current="step" class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-800 text-[11px] font-bold text-white">1</span>
                            <span class="whitespace-nowrap font-semibold text-slate-800">Form details</span>
                        </li>
                        <li aria-hidden="true" class="h-px w-7 bg-slate-300"></li>
                        <li class="flex items-center gap-2 text-slate-500">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full border border-slate-300 bg-white text-[11px] font-semibold">2</span>
                            <span class="whitespace-nowrap">Submit</span>
                        </li>
                    </ol>
                </header>

                <div class="space-y-6 p-5 sm:px-7 sm:py-6">
                    <section>
                        <div class="mb-5 flex items-center gap-3">
                            <span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800">
                                <x-icon name="coins" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Application details</h2>
                                <p class="mt-0.5 text-xs text-slate-500">Share the amount and circumstances behind your
                                    request.</p>
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="requested_amount"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Requested amount <span
                                        class="text-rose-600">*</span></label>
                                <div
                                    class="flex overflow-hidden rounded-xl border {{ $errors->has('requested_amount') ? 'border-rose-400 focus-within:border-rose-600 focus-within:ring-rose-900/10' : 'border-slate-300 focus-within:border-emerald-700 focus-within:ring-emerald-900/10' }} bg-white transition focus-within:ring-4">
                                    <span
                                        class="inline-flex items-center border-r border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-600">{{
                                        $currency->code() }}</span>
                                    <input id="requested_amount" name="requested_amount" type="number" min="1000"
                                        step="1000" max="9999999999999.99" required
                                        value="{{ old('requested_amount', $application->requested_amount ?? '') }}"
                                        class="min-w-0 flex-1 border-0 bg-transparent px-3.5 py-2.5 text-sm outline-none focus:ring-0"
                                        @if ($errors->has('requested_amount')) aria-invalid="true" @endif>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">Enter the amount in {{ $currency->code() }}.</p>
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
                                    class="w-full rounded-xl border {{ $errors->has('family_member_count') ? 'border-rose-400 focus:border-rose-600 focus:ring-rose-900/10' : 'border-slate-300 focus:border-emerald-700 focus:ring-emerald-900/10' }} bg-white px-3.5 py-2.5 text-sm outline-none transition focus:ring-4"
                                    @if ($errors->has('family_member_count')) aria-invalid="true" @endif>
                                <p class="mt-1 text-xs text-slate-500">Total number of people living in your household.</p>
                                @error('family_member_count')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <label for="reason" class="block text-sm font-semibold text-slate-700">Why do you
                                        need assistance? <span class="text-rose-600">*</span></label>
                                    <span class="text-xs text-slate-400">Required</span>
                                </div>
                                <textarea id="reason" name="reason" rows="3" minlength="10" maxlength="5000" required
                                    class="w-full resize-y rounded-xl border {{ $errors->has('reason') ? 'border-rose-400 focus:border-rose-600 focus:ring-rose-900/10' : 'border-slate-300 focus:border-emerald-700 focus:ring-emerald-900/10' }} bg-white px-3.5 py-3 text-sm leading-6 outline-none transition placeholder:text-slate-400 focus:ring-4"
                                    @if ($errors->has('reason')) aria-invalid="true" @endif
                                    placeholder="Explain your situation and how this assistance would help...">{{ old('reason', $application->reason ?? '') }}</textarea>
                                @error('reason')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="border-t border-slate-200 pt-5">
                        <div class="mb-5 flex items-center gap-3">
                            <span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800">
                                <x-icon name="user-round" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Contact details</h2>
                                <p class="mt-0.5 text-xs text-slate-500">How our team can reach you about your request.
                                </p>
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact_phone"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Phone
                                    number <span class="text-rose-600">*</span></label>
                                <input id="contact_phone" name="contact_phone" type="tel" maxlength="40" required
                                    value="{{ old('contact_phone', $application->contact_phone ?? '') }}"
                                    class="w-full rounded-xl border {{ $errors->has('contact_phone') ? 'border-rose-400 focus:border-rose-600 focus:ring-rose-900/10' : 'border-slate-300 focus:border-emerald-700 focus:ring-emerald-900/10' }} bg-white px-3.5 py-2.5 text-sm outline-none transition focus:ring-4"
                                    @if ($errors->has('contact_phone')) aria-invalid="true" @endif>
                                @error('contact_phone')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <p class="mb-1.5 text-sm font-semibold text-slate-700">Home address <span
                                        class="text-rose-600">*</span></p>
                                @if ($hasAddressForApplication)
                                <div class="rounded-xl border {{ $errors->has('home_address') ? 'border-rose-400 bg-rose-50' : 'border-slate-200 bg-slate-50' }} px-3.5 py-2.5 text-sm leading-5 text-slate-700"
                                    aria-label="Home address from your profile">
                                    {{ $applicationHomeAddress }}
                                </div>
                                <input type="hidden" name="home_address" value="{{ $applicationHomeAddress }}"
                                    @if ($errors->has('home_address')) aria-invalid="true" @endif>
                                @if (!empty($profileAddress))
                                <a href="{{ route('profile.edit', ['edit_address' => $profileAddress->getKey(), 'return_to' => $returnToProfileForm]) }}#address-form"
                                    class="mt-1.5 inline-flex text-xs font-semibold text-[#1F4730] underline underline-offset-4">
                                    Update your Profile address
                                </a>
                                @endif
                                @else
                                <div
                                    class="rounded-lg border {{ $errors->has('home_address') ? 'border-rose-300 bg-rose-50 text-rose-900' : 'border-amber-200 bg-amber-50 text-amber-900' }} px-3.5 py-3 text-sm">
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
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800">
                                <x-icon name="file-text" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Supporting documents <span
                                        class="text-sm font-normal text-slate-500">(optional)</span></h2>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    @if ($isEditing) Existing files are kept. @endif PDF, JPG or PNG · up to 5 files · 5
                                    MB each
                                </p>
                            </div>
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
                        <div
                            class="mt-4 flex flex-col gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Choose files to upload</p>
                                <p class="mt-0.5 text-xs text-slate-500">PDF, JPG or PNG · up to 5 files · 5 MB each</p>
                            </div>
                            <input id="supporting_documents" name="supporting_documents[]" type="file" multiple
                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                class="block w-full text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:text-xs file:font-semibold file:text-emerald-900 file:shadow-sm hover:file:bg-emerald-100">
                        </div>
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
                    class="sticky bottom-0 flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/95 px-5 py-4 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <a href="{{ $isEditing
                    ? route('financial-assistance-applications.show', $application)
                    : route('public.projects.show', ['id' => $project->id]) }}" class="btn-secondary">
                        Cancel
                    </a>
                    @if ($hasAddressForApplication)
                    <x-primary-button type="submit">
                        {{ $isEditing ? 'Save changes' : 'Submit application' }}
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