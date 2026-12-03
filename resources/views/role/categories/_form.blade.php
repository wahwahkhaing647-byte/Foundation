@php
    $currentImage = isset($category) ? $category->media()->where('mime_type', 'like', 'image/%')->first() : null;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-crud.error-summary />

    <x-crud.panel>
        <div class="grid gap-5">
            <x-crud.field
                name="name"
                label="Category name"
                :value="$category->name ?? ''"
                placeholder="e.g. Education support"
                :is-required="true"
                maxlength="100"
                autocomplete="off"
            />
            <x-crud.field
                name="description"
                label="Description"
                type="textarea"
                :value="$category->description ?? ''"
                placeholder="Describe the projects that belong in this category."
                rows="5"
                maxlength="2000"
            />
            <div class="space-y-2">
                <label for="image" class="field-label">Category image <span class="font-normal text-slate-400">(optional)</span></label>
                @if ($currentImage)
                    <p class="text-sm text-slate-600">
                        Current image: {{ $currentImage->original_filename ?: 'Uploaded category image' }}.
                        Choose a new image to replace it.
                    </p>
                @endif
                <input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="input-control file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-emerald-800"
                >
                <p class="text-xs text-slate-500">JPEG, PNG, or WebP. Maximum file size: 2 MB.</p>
                <x-input-error :messages="$errors->get('image')" />
            </div>
            <x-crud.select-field
                name="status_id"
                label="Status"
                :options="$statuses"
                :value="$category->status_id ?? ''"
                label-field="label"
                placeholder="Select category status"
                :required="true"
                hint="Inactive categories remain linked to existing projects but cannot be selected for new projects."
            />
        </div>
    </x-crud.panel>

    <x-crud.form-actions
        :cancel-url="route('role.categories.index', ['roleSlug' => request()->route('roleSlug')])"
        :submit-label="$submitLabel"
    />
</form>
