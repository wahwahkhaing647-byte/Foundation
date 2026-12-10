@extends('layouts.public')

@php($application = $application ?? ($data ?? null))
@php($project = $project ?? $application?->project)

@section('title', $application ? 'Edit Financial Assistance Application' : 'Apply for Financial Assistance')

@section('content')
@php($isEditing = $application !== null)
<section class="bg-[#f5f8f6] py-8 sm:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <a href="{{ $isEditing
            ? route('financial-assistance-applications.show', $application)
            : route('public.projects.show', ['id' => $project->id]) }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ $isEditing ? 'Back to application' : 'Back to project' }}
        </a>

        <div class="mt-7">
            <span
                class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#1F4730]">
                Project assistance
            </span>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                {{ $isEditing ? 'Update your request' : 'Request financial assistance' }}
            </h1>
            <p class="mt-2 text-lg font-semibold text-[#1F4730]">{{ $project->name }}</p>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600 sm:text-base sm:leading-7">
                {{ $isEditing
                ? 'Review and update your application while it is pending. Only you and authorized assistance reviewers
                can see these details.'
                : 'Share your household\'s situation and the support you need. Your information is private and will only
                be available to authorized assistance reviewers.' }}
            </p>
        </div>

        @if ($errors->any())
        <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            Please review the highlighted information and try again.
        </div>
        @endif

        <div class="mt-7 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <form action="{{ $isEditing
                ? route('financial-assistance-applications.update', $application)
                : route('financial-assistance-applications.store', ['project' => $project]) }}" method="POST"
            enctype="multipart/form-data"
            onsubmit="document.getElementById('current_situation').value = document.getElementById('reason').value"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
            @csrf
            @if ($isEditing)
            @method('PUT')
            @endif
            <div class="space-y-7 p-5 sm:p-8">
                <section>
                    <h2 class="text-lg font-bold text-slate-900">Support requested</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-500">Tell us how much assistance you are requesting and
                        why.</p>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="requested_amount"
                                class="mb-2 block text-sm font-semibold text-slate-700">Requested amount ({{
                                $currency->code() }}) <span class="text-rose-600">*</span></label>
                            <input id="requested_amount" name="requested_amount" type="number" min="1000" step="1000"
                                max="9999999999999.99" required
                                value="{{ old('requested_amount', $application->requested_amount ?? '') }}"
                                class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">
                            @error('requested_amount')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="family_member_count"
                                class="mb-2 block text-sm font-semibold text-slate-700">People in your household <span
                                    class="text-rose-600">*</span></label>
                            <input id="family_member_count" name="family_member_count" type="number" min="1" max="100"
                                step="1" required
                                value="{{ old('family_member_count', $application->family_member_count ?? 1) }}"
                                class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">
                            @error('family_member_count')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="reason" class="mb-2 block text-sm font-semibold text-slate-700">Reason for
                                requesting assistance <span class="text-rose-600">*</span></label>
                            <textarea id="reason" name="reason" rows="4" minlength="10" maxlength="5000" required
                                oninput="document.getElementById('current_situation').value = this.value"
                                class="w-full resize-y rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">{{ old('reason', $application->reason ?? '') }}</textarea>
                            @error('reason')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <input id="current_situation" name="current_situation" type="hidden"
                            value="{{ old('current_situation', old('reason', $application->current_situation ?? $application->reason ?? '')) }}">
                    </div>
                </section>

                <section class="border-t border-slate-200 pt-7">
                    <h2 class="text-lg font-bold text-slate-900">Contact information</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-500">These details will be saved with this application
                        for reviewer follow-up.</p>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="contact_phone" class="mb-2 block text-sm font-semibold text-slate-700">Phone
                                number <span class="text-rose-600">*</span></label>
                            <input id="contact_phone" name="contact_phone" type="tel" maxlength="40" required
                                value="{{ old('contact_phone', $application->contact_phone ?? '') }}"
                                class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">
                            @error('contact_phone')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="home_address" class="mb-2 block text-sm font-semibold text-slate-700">Home
                                address <span class="text-rose-600">*</span></label>
                            @if ($hasAddressForApplication)
                                <p class="mb-2 text-sm text-slate-500">
                                    {{ $isEditing && $applicationAddress
                                        ? 'Using the address saved with this application.'
                                        : 'Using your saved Profile address.' }}
                                </p>
                            @else
                                <div role="alert" class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                    No Profile address was found. Add your address to your Profile before applying.
                                    <a href="{{ route('profile.edit') }}" class="ml-1 font-semibold underline underline-offset-2">Add or update your address</a>.
                                </div>
                            @endif
                            <textarea id="home_address" name="home_address" rows="3" maxlength="2000" required readonly
                                class="w-full resize-y rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm leading-6 outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">{{ $homeAddressText ?? ($application->home_address ?? '') }}</textarea>
                            @error('home_address')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                            @if ($profileAddress)
                                <a href="{{ route('profile.edit', ['edit_address' => $profileAddress->getKey()]) }}#address-form"
                                    class="mt-2 inline-flex text-sm font-semibold text-[#1F4730] underline underline-offset-4">
                                    Update your Profile address
                                </a>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="border-t border-slate-200 pt-7">
                    <h2 class="text-lg font-bold text-slate-900">Supporting documents <span
                            class="text-sm font-normal text-slate-500">(optional)</span></h2>
                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        {{ $isEditing ? 'Existing files will be kept. Add files if needed; five files total are
                        allowed.' : 'You may attach up to five PDF, JPG, or PNG files.' }}
                        Each file may be up to 5 MB.
                    </p>
                    @if ($isEditing && $application->documents->isNotEmpty())
                    <ul class="mt-3 space-y-2">
                        @foreach ($application->documents as $document)
                        <li>
                            <a href="{{ route('financial-assistance-applications.documents.download', ['application' => $application, 'document' => $document]) }}"
                                class="text-sm font-semibold text-[#1F4730] underline underline-offset-4">
                                {{ $document->original_filename }}
                            </a>
                        </li>
                        @endforeach
                    </ul>
                    @endif
                    <input id="supporting_documents" name="supporting_documents[]" type="file" multiple
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                        class="mt-4 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-[#1F4730] hover:file:bg-emerald-100">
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
                class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                <a href="{{ $isEditing
                    ? route('financial-assistance-applications.show', $application)
                    : route('public.projects.show', ['id' => $project->id]) }}"
                    class="btn-secondary">
                    Cancel
                </a>
                @if ($hasAddressForApplication)
                    <x-primary-button type="submit">
                        {{ $isEditing ? 'Save changes' : 'Submit assistance application' }}
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </x-primary-button>
                @else
                    <button type="button" disabled class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-slate-300 px-5 py-3 text-sm font-semibold text-white">
                        Add an address to continue
                    </button>
                @endif
            </div>
        </form>

        <aside class="space-y-4 lg:sticky lg:top-24">
            <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03]">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Your request</p>
                <h2 class="mt-2 text-lg font-bold text-slate-900">{{ $project->name }}</h2>
                @if ($project->project_code)
                    <p class="mt-1 text-xs text-slate-500">Project {{ $project->project_code }}</p>
                @endif
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-sm font-semibold text-slate-800">What happens next?</p>
                    <ol class="mt-3 space-y-3 text-sm leading-5 text-slate-600">
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">1</span><span>Submit your request and supporting information.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">2</span><span>An authorized reviewer will assess your application.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">3</span><span>Track the decision and any reviewer notes in My Applications.</span></li>
                    </ol>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <h2 class="text-sm font-bold text-slate-800">Your information is private</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Your application is shared only with authorized financial-assistance reviewers.
                </p>
            </section>
        </aside>
        </div>
    </div>
</section>
@endsection