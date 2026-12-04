@extends('layouts.public')

@section('title', 'Apply for a Role')

@section('content')
<div x-data="{
    step: @if ($errors->hasAny(['role', 'organization_name', 'job_title', 'years_of_experience'])) 1 @elseif ($errors->hasAny(['education', 'experience_summary', 'request_reason'])) 2 @elseif ($errors->any()) 3 @else 1 @endif,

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

    validateStep() {
        const fields = this.$el.querySelectorAll(`[data-step-field='${this.step}']`);
        let valid = true;

        fields.forEach((field) => {
            const minimumLength = field.minLength > 0 ? field.minLength : 1;
            const isValid = field.value.trim().length >= minimumLength;

            field.setCustomValidity(isValid ? '' : `Please enter at least ${minimumLength} characters.`);

            if (!isValid) {
                valid = false;
                field.focus();
                field.reportValidity();
            }
        });

        return valid;
    },

    nextStep() {
        if (this.validateStep() && this.step < this.steps.length) {
            this.step++;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    },

    previousStep() {
        if (this.step > 1) {
            this.step--;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }
}" class="bg-[#f5f8f6] py-10 sm:py-14">

    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

        <div class="mb-8">
            <a href="{{ route('role.role-applications.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to My Applications
            </a>

            <div class="mt-7">
                <span
                    class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                    Join the Foundation
                </span>

                <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                    Apply for an additional role
                </h1>

                <p class="mt-3 max-w-2xl text-base leading-7 text-slate-600">
                    Tell us about your experience and why you would like to contribute.
                    Your application will be reviewed by our team.
                </p>
            </div>
        </div>

        {{-- Progress --}}
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">

            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-900">
                        Step <span x-text="step"></span> of <span x-text="steps.length"></span>
                    </p>

                    <p class="mt-1 text-sm text-slate-500" x-text="steps[step - 1]"></p>
                </div>

                <span class="text-sm font-medium text-slate-500" x-text="`${Math.round((step / steps.length) * 100)}%`">
                </span>
            </div>

            <div class="mt-5 flex items-center gap-2" aria-label="Application progress">
                <template x-for="(label, index) in steps" :key="label">
                    <div class="flex flex-1 items-center gap-2">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                            :class="step >= index + 1 ? 'bg-[#1F4730] text-white' : 'bg-slate-100 text-slate-500'">
                            <span x-text="index + 1"></span>
                        </div>

                        <div x-show="index < steps.length - 1" class="h-1 flex-1 rounded-full"
                            :class="step > index + 1 ? 'bg-[#1F4730]' : 'bg-slate-100'">
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Application Form --}}
        <form action="{{ route('role.role-applications.store', ['roleSlug' => request()->route('roleSlug')]) }}"
            method="POST" enctype="multipart/form-data" novalidate
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            @csrf

            {{-- STEP 1: APPLICATION --}}
            <section x-show="step === 1" class="p-5 sm:p-8">

                <div class="mb-7">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                        01 / Application
                    </p>

                    <h2 class="mt-2 text-xl font-bold text-slate-900">
                        Which role interests you?
                    </h2>

                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        Choose a role and share your current professional details.
                    </p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">

                    {{-- Requested Role --}}
                    <div class="sm:col-span-2">
                        <label for="role" class="mb-2 block text-sm font-semibold text-slate-700">
                            Requested role <span class="text-red-500">*</span>
                        </label>

                        <select id="role" name="role" x-model="formData.role" required data-step-field="1"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3.5 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">

                            <option value="">Select a role</option>

                            @foreach ($roles as $role)
                            <option value="{{ $role->name }}">
                                {{ ucwords(str_replace('-', ' ', $role->name)) }}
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
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">

                        @error('organization_name')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Job Title --}}
                    <div>
                        <label for="job_title" class="mb-2 block text-sm font-semibold text-slate-700">
                            Current job title
                        </label>

                        <input id="job_title" name="job_title" type="text" maxlength="150" x-model="formData.job_title"
                            placeholder="Your current role"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">

                        @error('job_title')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Experience --}}
                    <div class="sm:col-span-2">
                        <label for="years_of_experience" class="mb-2 block text-sm font-semibold text-slate-700">
                            Years of experience
                        </label>

                        <input id="years_of_experience" name="years_of_experience" type="number" min="0" max="80"
                            x-model="formData.years_of_experience" placeholder="e.g. 3"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10 sm:max-w-xs">

                        @error('years_of_experience')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </section>

            {{-- STEP 2: BACKGROUND --}}
            <section x-show="step === 2" x-cloak class="p-5 sm:p-8">

                <div class="mb-7">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                        02 / Background
                    </p>

                    <h2 class="mt-2 text-xl font-bold text-slate-900">
                        Tell us about your experience
                    </h2>

                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        Add your education, relevant experience, and reason for applying.
                    </p>
                </div>

                <div class="space-y-5">

                    {{-- Education --}}
                    <div>
                        <label for="education" class="mb-2 block text-sm font-semibold text-slate-700">
                            Educational background
                        </label>

                        <textarea id="education" name="education" x-model="formData.education" rows="3" maxlength="150"
                            placeholder="Your education or relevant qualifications"
                            class="w-full resize-y rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10"></textarea>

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
                            x-model="formData.experience_summary" rows="4" maxlength="3000"
                            placeholder="Describe relevant skills, experience, and responsibilities"
                            class="w-full resize-y rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10"></textarea>

                        @error('experience_summary')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Reason --}}
                    <div>
                        <label for="request_reason" class="mb-2 block text-sm font-semibold text-slate-700">
                            Reason for applying <span class="text-red-500">*</span>
                        </label>

                        <textarea id="request_reason" name="request_reason" x-model="formData.request_reason" rows="5"
                            required minlength="10" maxlength="2000" data-step-field="2"
                            placeholder="Why are you interested in this role?"
                            class="w-full resize-y rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 text-slate-800 outline-none transition focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10"></textarea>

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
            <section x-show="step === 3" x-cloak class="p-5 sm:p-8">

                <div class="mb-7">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                        03 / Documents
                    </p>

                    <h2 class="mt-2 text-xl font-bold text-slate-900">
                        Supporting documents
                    </h2>

                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        Upload optional documents to support your application.
                        Up to five files, 5 MB each.
                    </p>
                </div>

                @if ($documentTypes->isNotEmpty())

                <div class="grid gap-4 sm:grid-cols-2">

                    @foreach ($documentTypes as $documentType)

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">

                        <label for="document-{{ $documentType->id }}"
                            class="mb-3 block text-sm font-semibold text-slate-800">
                            {{ $documentType->label }}
                        </label>

                        <input type="hidden" name="documents[{{ $documentType->id }}][document_type_id]"
                            value="{{ $documentType->id }}">

                        <input id="document-{{ $documentType->id }}" type="file"
                            name="documents[{{ $documentType->id }}][file]" accept=".pdf,.jpg,.jpeg,.png">

                        <p class="mt-2 text-xs text-slate-500">
                            PDF, JPG, JPEG, or PNG
                        </p>

                        @if ($errors->has("documents.{$documentType->id}.file"))
                        <p class="mt-2 text-sm text-red-600">
                            {{ $errors->first("documents.{$documentType->id}.file") }}
                        </p>
                        @endif

                    </div>

                    @endforeach

                </div>

                @else

                <div
                    class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-sm leading-6 text-slate-600">
                    No document types are configured. You can continue without an attachment.
                </div>

                @endif

                @error('documents')
                <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                @enderror

            </section>

            {{-- STEP 4: REVIEW --}}
            <section x-show="step === 4" x-cloak class="p-5 sm:p-8">

                <div class="mb-7">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                        04 / Review
                    </p>

                    <h2 class="mt-2 text-xl font-bold text-slate-900">
                        Review your application
                    </h2>

                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        Check your details before submitting them to the foundation team.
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
                            x-text="formData['{{ $field['id'] }}'] || 'Not provided'">
                        </dd>

                    </div>

                    @endforeach

                    {{-- Uploaded Documents --}}
                    <div class="grid gap-1 p-4 sm:grid-cols-[12rem_1fr] sm:gap-4">

                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Documents
                        </dt>

                        <dd class="text-sm leading-6 text-slate-800"
                            x-text="Array.from($el.closest('form').querySelectorAll('input[type=file]')).filter(input => input.files.length).map(input => input.files[0].name).join(', ') || 'None attached'">
                        </dd>

                    </div>

                </dl>

                <div
                    class="mt-5 flex items-start gap-3 rounded-xl bg-emerald-50 p-4 text-sm leading-6 text-emerald-950">
                    <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0 text-[#1F4730]" />

                    <p>
                        By submitting, you confirm that the information above is accurate
                        and may be reviewed by the foundation team.
                    </p>
                </div>

            </section>

            {{-- Navigation Buttons --}}
            <div
                class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">

                <button type="button" x-show="step > 1" @click="previousStep()"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">

                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back

                </button>

                <span x-show="step === 1" class="hidden sm:block"></span>

                <button type="button" x-show="step < 4" @click="nextStep()"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1F4730] focus-visible:ring-offset-2">

                    Continue
                    <x-icon name="arrow-right" class="h-4 w-4" />

                </button>

                <button type="submit" x-show="step === 4"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1F4730] focus-visible:ring-offset-2">

                    Submit application
                    <x-icon name="arrow-right" class="h-4 w-4" />

                </button>

            </div>

        </form>

        <p class="mt-5 text-center text-xs leading-5 text-slate-500">
            Your application and supporting documents will be kept with your account
            so you can follow its review status.
        </p>

    </div>
</div>
@endsection