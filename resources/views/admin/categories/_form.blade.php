<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
    @method($method)
    @endif

    <x-crud.error-summary />

    <x-crud.panel>
        <div class="grid gap-5">
            <x-crud.field name="name" label="Category name" :value="$category->name ?? ''"
                placeholder="e.g. Education support" :is-required="true" maxlength="100" autocomplete="off" />
            <x-crud.field name="description" label="Description" type="textarea" :value="$category->description ?? ''"
                placeholder="Describe the projects that belong in this category." rows="5" maxlength="2000" />
            @php
                $currentCategoryImage = isset($category)
                    ? $category->media->first(
                        fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
                    )
                    : null;
            @endphp
            <x-crud.image-upload
                name="image"
                label="Category image (optional)"
                :current-filename="$currentCategoryImage?->original_filename ?? ($currentCategoryImage ? 'Uploaded image' : null)"
                :preview-url="$currentCategoryImage ? route('categories.image', ['id' => $category->id, 'v' => $currentCategoryImage->cacheVersion()]) : null"
                hint="JPEG, PNG, or WebP. Maximum file size: 2 MB."
            />
            @if (isset($category))
                <p class="text-sm text-slate-600">Leave blank to keep the current image, or choose a new image to replace it.</p>
                <p class="text-xs text-slate-500">
                    Created date: {{ $category->created_at?->format('M j, Y g:i A') ?? '—' }}
                </p>
            @endif
            <x-crud.select-field name="status_id" label="Status" :options="$statusDropdown"
                :value="$category->status_id ?? ''" label-field="label" placeholder="Select category status"
                :required="true"
                hint="Inactive categories remain linked to existing projects but cannot be selected for new projects." />
        </div>
    </x-crud.panel>

    <x-crud.form-actions :cancel-url="route('role.categories.index', ['roleSlug' => request()->route('roleSlug')])"
        :submit-label="$submitLabel" />
</form>