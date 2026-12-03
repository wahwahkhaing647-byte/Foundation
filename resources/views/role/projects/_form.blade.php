@php
    $initialStep = 1;
    if ($errors->any()) {
        $initialStep = $errors->hasAny(['category_id', 'project_code', 'name', 'target_fund_amount', 'image'])
            ? 1
            : ($errors->hasAny(['start_date', 'end_date', 'application_start_date', 'application_deadline']) ? 2 : 3);
    }
    $currentImage = isset($project) ? $project->media()->where('mime_type', 'like', 'image/%')->first() : null;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data"
    x-data="{ step: {{ $initialStep }} }"
    @submit="if (step < 3) { $event.preventDefault(); if ($refs['step' + step].reportValidity()) step++ }"
    class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-crud.error-summary />

    <section class="surface-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
            <ol class="grid grid-cols-3 gap-3" aria-label="Project form steps">
                @foreach (['Project details', 'Timeline', 'Status and availability'] as $stepNumber => $stepLabel)
                    @php($stepIndex = $stepNumber + 1)
                    <li>
                        <div class="flex items-center gap-2">
                            <span
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                                :class="step === {{ $stepIndex }} ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800'"
                            >{{ $stepIndex }}</span>
                            <span class="hidden text-xs font-medium text-slate-700 sm:block">{{ $stepLabel }}</span>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="p-5 sm:p-6">
            <fieldset x-ref="step1" x-show="step === 1" class="space-y-5">
                <legend class="text-base font-semibold text-slate-900">Project details</legend>
                <p class="text-sm text-slate-500">Choose an active category and enter the project’s basic information.</p>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="category_id" class="field-label">Category <span class="ml-1 text-rose-600" aria-hidden="true">*</span></label>
                        <select id="category_id" name="category_id" class="input-control" x-bind:required="step === 1">
                            <option value="">Select an active category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $project->category_id ?? '') === (string) $category->id)>
                                    {{ $category->name }}
                                    @if ($category->status?->key !== 'active')
                                        — {{ $category->status?->label ?? $category->status?->value }} (existing assignment)
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" />
                        <p class="text-xs text-slate-500">Inactive categories are available only to preserve this project’s existing assignment.</p>
                    </div>
                    <x-crud.field
                        name="project_code"
                        label="Project code"
                        :value="$project->project_code ?? ''"
                        placeholder="e.g. EDU-2026-001"
                        :is-required="true"
                        x-bind:required="step === 1"
                        maxlength="50"
                        autocomplete="off"
                    />
                    <x-crud.field
                        name="name"
                        label="Project name"
                        :value="$project->name ?? ''"
                        placeholder="Enter a concise project name"
                        :is-required="true"
                        x-bind:required="step === 1"
                        maxlength="200"
                    />
                    <x-crud.field
                        name="target_fund_amount"
                        label="Target fund amount"
                        type="number"
                        :value="$project->target_fund_amount ?? '0.00'"
                        placeholder="0.00"
                        :is-required="true"
                        x-bind:required="step === 1"
                        min="0"
                        step="0.01"
                    />
                    <x-crud.field
                        name="description"
                        label="Description"
                        type="textarea"
                        :value="$project->description ?? ''"
                        placeholder="Describe the project goals and intended impact."
                        rows="5"
                        maxlength="5000"
                        class="sm:col-span-2"
                    />
                    <div class="space-y-2 sm:col-span-2">
                        <label for="image" class="field-label">
                            Project image
                            @unless ($currentImage)
                                <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
                            @else
                                <span class="font-normal text-slate-400">(optional replacement)</span>
                            @endunless
                        </label>
                        @if ($currentImage)
                            <p class="text-sm text-slate-600">
                                Current image: {{ $currentImage->original_filename ?: 'Uploaded project image' }}.
                                Choose a new image to replace it.
                            </p>
                        @endif
                        <input
                            id="image"
                            name="image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            @unless ($currentImage) required @endunless
                            class="input-control file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-emerald-800"
                        >
                        <p class="text-xs text-slate-500">JPEG, PNG, or WebP. Maximum file size: 2 MB.</p>
                        <x-input-error :messages="$errors->get('image')" />
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button type="button" class="btn-primary" @click="$refs.step1.reportValidity() && (step = 2)">
                        Continue to timeline <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </div>
            </fieldset>

            <fieldset x-ref="step2" x-show="step === 2" class="space-y-5">
                <legend class="text-base font-semibold text-slate-900">Project timeline</legend>
                <p class="text-sm text-slate-500">Set the project and application dates. Dates can be left blank when they are not applicable.</p>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-crud.field name="start_date" label="Project start date" type="date" :value="isset($project) && $project->start_date ? $project->start_date->format('Y-m-d') : ''" />
                    <x-crud.field name="end_date" label="Project end date" type="date" :value="isset($project) && $project->end_date ? $project->end_date->format('Y-m-d') : ''" />
                    <x-crud.field name="application_start_date" label="Application start date" type="date" :value="isset($project) && $project->application_start_date ? $project->application_start_date->format('Y-m-d') : ''" />
                    <x-crud.field name="application_deadline" label="Application deadline" type="date" :value="isset($project) && $project->application_deadline ? $project->application_deadline->format('Y-m-d') : ''" />
                </div>

                <div class="flex flex-wrap justify-between gap-3 border-t border-slate-100 pt-4">
                    <button type="button" class="btn-secondary" @click="step = 1">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Back
                    </button>
                    <button type="button" class="btn-primary" @click="step = 3">
                        Continue to availability <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </div>
            </fieldset>

            <fieldset x-ref="step3" x-show="step === 3" class="space-y-5">
                <legend class="text-base font-semibold text-slate-900">Status and availability</legend>
                <p class="text-sm text-slate-500">Use the configured master-data values to control project visibility and participation.</p>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-crud.select-field
                        name="status_id"
                        label="Project status"
                        :options="$statuses"
                        :value="$project->status_id ?? ''"
                        label-field="label"
                        placeholder="Select project status"
                        required-when="step === 3"
                    />
                    <x-crud.select-field
                        name="donation_availability_id"
                        label="Donation availability"
                        :options="$availabilityOptions"
                        :value="$project->donation_availability_id ?? ''"
                        label-field="label"
                        placeholder="Select donation availability"
                        required-when="step === 3"
                    />
                    <x-crud.select-field
                        name="application_availability_id"
                        label="Application availability"
                        :options="$availabilityOptions"
                        :value="$project->application_availability_id ?? ''"
                        label-field="label"
                        placeholder="Select application availability"
                        required-when="step === 3"
                    />
                </div>

                <div class="flex flex-wrap justify-between gap-3 border-t border-slate-100 pt-4">
                    <button type="button" class="btn-secondary" @click="step = 2">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Back
                    </button>
                    <x-loading-button :loading="$submitLabel">{{ $submitLabel }}</x-loading-button>
                </div>
            </fieldset>
        </div>
    </section>
</form>
