@extends('layouts.public')

@section('title', 'Apply for a Role')

@section('content')
@php
    $initialStep = $errors->hasAny(['role', 'organization_name', 'job_title', 'years_of_experience'])
        ? 1
        : ($errors->hasAny(['education', 'experience_summary', 'request_reason'])
            ? 2
            : ($errors->has('application') ? 4 : ($errors->any() ? 3 : 1)));
@endphp

@if ($errors->has('application'))
    <div role="alert" class="mx-auto mb-4 max-w-7xl rounded-lg bg-red-50 p-3 text-sm text-red-700">
        {{ $errors->first('application') }}
    </div>
@endif

<div x-data="{
    step: @js($initialStep),

    steps: ['Application', 'Background', 'Documents', 'Review'],

    formData: {
    role: @js(old('role', '')),
    organization_name: @js(old('organization_name', '')),
    job_title: @js(old('job_title', '')),
    years_of_experience: @js(old('years_of_experience', '')),
    education: @js(old('education', '')),
    experience_summary: @js(old('experience_summary', '')),
    request_reason: @js(old('request_reason', ''))
    },

    documentNames: [],

    updateFiles(event) {
    const files = Array.from(event.target.files ?? []);

    if (files.length > 5) {
    event.target.value = '';
    this.documentNames = [];
    event.target.setCustomValidity('Choose no more than five supporting documents.');
    event.target.reportValidity();
    return;
    }

    event.target.setCustomValidity('');
    this.documentNames = files.map(file => file.name);
    },

    validateStep() {
    const fields = this.$el.querySelectorAll(
    `[data-step-field='${this.step}']`
    );

    for (const field of fields) {
    if (field.disabled) continue;

    const value = field.value.trim();
    const minimumLength = field.minLength > 0
    ? field.minLength
    : 1;

    const valid = value.length >= minimumLength;

    field.setCustomValidity(
    valid ? '' : `Please enter at least ${minimumLength} characters.`
    );

    if (!valid) {
    field.focus();
    field.reportValidity();
    return false;
    }
    }

    return true;
    },

    nextStep() {
    if (this.validateStep() && this.step < this.steps.length) { this.step++; window.scrollTo({ top: 0,
        behavior: 'smooth' }); } }, previousStep() { if (this.step> 1) {
        this.step--;
        window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        }
        }" class="bg-[#f5f8f6] pb-5 pt-2 sm:pb-8 sm:pt-3">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- Header --}}
            <div class="mb-5">
                <a href="{{ route('role-applications.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to My Applications
                </a>

                <div class="mt-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">
                        Join the Foundation
                    </p>

                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">
                        Apply for an additional role
                    </h1>

                    <p class="mt-1 text-sm text-slate-600">
                        Complete each step, then review your application before submitting.
                    </p>
                </div>
            </div>

            {{-- Progress --}}
            <div class="mb-4 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Step <span x-text="step"></span> of
                            <span x-text="steps.length"></span>
                        </p>

                        <p class="mt-1 text-sm text-slate-500" x-text="steps[step - 1]"></p>
                    </div>

                    <span class="text-sm font-medium text-slate-500"
                        x-text="`${Math.round((step / steps.length) * 100)}%`">
                    </span>
                </div>

                <div class="mt-3 flex items-center gap-2">
                    <template x-for="(label, index) in steps" :key="label">
                        <div class="flex flex-1 items-center gap-2">
                            <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                :class="step >= index + 1
                                ? 'bg-[#1F4730] text-white'
                                : 'bg-slate-100 text-slate-500'">
                                <span x-text="index + 1"></span>
                            </div>

                            <div x-show="index < steps.length - 1" class="h-1 flex-1 rounded-full" :class="step > index + 1
                                ? 'bg-[#1F4730]'
                                : 'bg-slate-100'"></div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Form --}}
            <form action="{{ route('role-applications.store') }}" method="POST" enctype="multipart/form-data" novalidate
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @csrf

                {{-- STEP 1: APPLICATION --}}
                <section x-show="step === 1" class="p-4 sm:p-6">
                    <div class="mb-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                            01 / Application
                        </p>

                        <h2 class="mt-2 text-xl font-bold text-slate-900">
                            Which role interests you?
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Select your role and add your current details.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">

                        {{-- Requested Role --}}
                        <div class="sm:col-span-3">
                            <label for="role" class="mb-2 block text-sm font-semibold text-slate-700">
                                Requested role <span class="text-red-500">*</span>
                            </label>

                            <select id="role" name="role" x-model="formData.role" required data-step-field="1"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">
                                <option value="">Select a role</option>

                                @foreach ($roles as $role)
                                <option value="{{ $role->name }}">
                                    {{ $role->name === 'assistance-admin'
                                        ? 'Assistant Admin'
                                        : ucwords(str_replace('-', ' ', $role->name)) }}
                                </option>
                                @endforeach
                            </select>

                            @error('role')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Organization --}}
                        <div>
                            <label for="organization_name" class="mb-2 block text-sm font-semibold text-slate-700">
                                Organization name
                            </label>

                            <input id="organization_name" name="organization_name" type="text" maxlength="200"
                                x-model="formData.organization_name" placeholder="Your current organization"
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">

                            @error('organization_name')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Job Title --}}
                        <div>
                            <label for="job_title" class="mb-2 block text-sm font-semibold text-slate-700">
                                Current job title
                            </label>

                            <input id="job_title" name="job_title" type="text" maxlength="150"
                                x-model="formData.job_title" placeholder="Your current role"
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">

                            @error('job_title')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Experience --}}
                        <div>
                            <label for="years_of_experience" class="mb-2 block text-sm font-semibold text-slate-700">
                                Years of experience
                            </label>

                            <input id="years_of_experience" name="years_of_experience" type="number" min="0" max="80"
                                x-model="formData.years_of_experience" placeholder="e.g. 3"
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">

                            @error('years_of_experience')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- STEP 2: BACKGROUND --}}
                <section x-show="step === 2" x-cloak class="p-4 sm:p-6">
                    <div class="mb-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                            02 / Background
                        </p>

                        <h2 class="mt-2 text-xl font-bold text-slate-900">
                            Tell us about your experience
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Share your background and why you are interested in this role.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">

                        {{-- Education --}}
                        <div>
                            <label for="education" class="mb-2 block text-sm font-semibold text-slate-700">
                                Educational background
                            </label>

                            <textarea id="education" name="education" x-model="formData.education" rows="2"
                                maxlength="150" placeholder="Your education or relevant qualifications"
                                class="w-full resize-y rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm leading-6 text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10"></textarea>

                            @error('education')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Relevant Experience --}}
                        <div>
                            <label for="experience_summary" class="mb-2 block text-sm font-semibold text-slate-700">
                                Relevant experience
                            </label>

                            <textarea id="experience_summary" name="experience_summary"
                                x-model="formData.experience_summary" rows="3" maxlength="3000"
                                placeholder="Describe relevant skills, experience, and responsibilities"
                                class="w-full resize-y rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm leading-6 text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10"></textarea>

                            @error('experience_summary')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Reason --}}
                        <div class="sm:col-span-2">
                            <label for="request_reason" class="mb-2 block text-sm font-semibold text-slate-700">
                                Reason for applying <span class="text-red-500">*</span>
                            </label>

                            <textarea id="request_reason" name="request_reason" x-model="formData.request_reason"
                                rows="3" required minlength="10" maxlength="2000" data-step-field="2"
                                placeholder="Why are you interested in this role?"
                                class="w-full resize-y rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm leading-6 text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10"></textarea>

                            @error('request_reason')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @else
                            <p class="mt-2 text-xs text-slate-500">
                                Please write at least 10 characters.
                            </p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- STEP 3: DOCUMENTS --}}
                <section x-show="step === 3" x-cloak class="p-4 sm:p-6">
                    <div class="mb-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                            03 / Documents
                        </p>

                        <h2 class="mt-2 text-xl font-bold text-slate-900">
                            Supporting documents
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Supporting documents are optional. You can upload up to five files.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">

                        {{-- File --}}
                        <div>
                            <label for="application_document" class="mb-2 block text-sm font-semibold text-slate-800">
                                Upload supporting documents
                                <span class="font-normal text-slate-500">(optional)</span>
                            </label>

                            <input id="application_document" name="documents[]" type="file" multiple
                                accept=".pdf,.jpg,.jpeg,.png" @change="updateFiles($event)"
                                class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-[#1F4730] hover:file:bg-emerald-100">

                            <p class="mt-2 text-xs text-slate-500">
                                PDF, JPG or PNG; each file can be up to 5 MB.
                            </p>

                            @foreach ($errors->get('documents.*') as $message)
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @endforeach
                        </div>

                    </div>

                    @error('documents')
                    <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </section>

                {{-- STEP 4: REVIEW --}}
                <section x-show="step === 4" x-cloak class="p-4 sm:p-6">
                    <div class="mb-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                            04 / Review
                        </p>

                        <h2 class="mt-2 text-xl font-bold text-slate-900">
                            Review your application
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Check your details before you submit.
                        </p>
                    </div>

                    <dl class="divide-y divide-slate-200 rounded-xl border border-slate-200">
                        @foreach ([
                        ['id' => 'role', 'label' => 'Requested role'],
                        ['id' => 'organization_name', 'label' => 'Organization'],
                        ['id' => 'job_title', 'label' => 'Job title'],
                        ['id' => 'years_of_experience', 'label' => 'Years of experience'],
                        ['id' => 'education', 'label' => 'Education'],
                        ['id' => 'experience_summary', 'label' => 'Relevant experience'],
                        ['id' => 'request_reason', 'label' => 'Reason for applying'],
                        ] as $field)
                        <div class="grid gap-1 p-4 sm:grid-cols-[12rem_1fr] sm:gap-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $field['label'] }}
                            </dt>

                            <dd class="whitespace-pre-line text-sm leading-6 text-slate-800"
                                x-text="formData['{{ $field['id'] }}'] || 'Not provided'"></dd>
                        </div>
                        @endforeach

                        {{-- Uploaded Documents --}}
                        <div class="grid gap-1 p-4 sm:grid-cols-[12rem_1fr] sm:gap-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Documents
                            </dt>

                            <dd class="text-sm leading-6 text-slate-800">
                                <span x-text="documentNames.join(', ') || 'None attached'"></span>
                            </dd>
                        </div>
                    </dl>

                    <div
                        class="mt-4 flex items-start gap-3 rounded-lg bg-emerald-50 p-3 text-sm leading-6 text-emerald-950">
                        <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0 text-[#1F4730]" />

                        <p>
                            By submitting, you confirm that the information above is accurate
                            and may be reviewed by the foundation team.
                        </p>
                    </div>
                </section>

                {{-- Navigation --}}
                <div
                    class="sticky bottom-0 z-10 flex flex-col-reverse gap-3 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6">

                    <x-secondary-button type="button" x-show="step > 1" @click="previousStep()">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        Back
                    </x-secondary-button>

                    <span x-show="step === 1" class="hidden sm:block"></span>

                    <x-primary-button type="button" x-show="step < 4" @click="nextStep()">
                        Continue
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </x-primary-button>

                    <x-primary-button type="submit" x-show="step === 4">
                        Submit application
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </x-primary-button>
                </div>
            </form>

            <p class="mt-3 text-center text-xs leading-5 text-slate-500">
                You can track your application from My Applications after submitting.
            </p>
        </div>
</div>
@endsection