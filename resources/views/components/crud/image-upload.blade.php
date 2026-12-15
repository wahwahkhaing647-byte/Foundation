@props([
    'name',
    'label',
    'currentFilename' => null,
    'previewUrl' => null,
    'hint' => null,
    'multiple' => false,
])

<div
    class="space-y-2"
    x-data="{
        filename: @js($currentFilename ?: 'No image selected'),
        initialFilename: @js($currentFilename ?: 'No image selected'),
        previewUrl: @js($previewUrl),
        initialPreviewUrl: @js($previewUrl),
        selectedFiles: [],
        selectedImages: [],
        updatePreview(event) {
            const pickedFiles = Array.from(event.target.files ?? []);
            if (!pickedFiles.length) return;

            if (@js($multiple)) {
                const uniqueFiles = new Map(
                    [...this.selectedFiles, ...pickedFiles].map(file => [
                        `${file.name}:${file.size}:${file.lastModified}`,
                        file
                    ])
                );
                this.selectedFiles = Array.from(uniqueFiles.values());

                const transfer = new DataTransfer();
                this.selectedFiles.forEach(file => transfer.items.add(file));
                event.target.files = transfer.files;
            } else {
                this.selectedFiles = pickedFiles;
            }

            this.refreshPreview();
        },
        removeSelected(index) {
            this.selectedFiles.splice(index, 1);
            const transfer = new DataTransfer();
            this.selectedFiles.forEach(file => transfer.items.add(file));
            this.$refs.fileInput.files = transfer.files;
            this.refreshPreview();
        },
        refreshPreview() {
            this.selectedImages.forEach(image => URL.revokeObjectURL(image.previewUrl));
            this.selectedImages = this.selectedFiles.map(file => ({
                name: file.name,
                previewUrl: URL.createObjectURL(file)
            }));
            this.filename = this.selectedFiles.length > 1
                ? `${this.selectedFiles.length} images selected`
                : (this.selectedFiles[0]?.name ?? this.initialFilename);
            this.previewUrl = this.selectedImages[0]?.previewUrl ?? this.initialPreviewUrl;
        }
    }"
>

    <label for="{{ $name }}" class="field-label">{{ $label }}</label>

    <img
        x-show="previewUrl && (!@js($multiple) || selectedImages.length === 0)"
        :src="previewUrl"
        alt="{{ $label }}"
        width="72"
        height="72"
        style="width: 72px; height: 72px; object-fit: cover;"
        class="rounded-lg"
        x-cloak
    >

    <div class="flex flex-wrap items-center gap-3">
        <input
            id="{{ $name }}"
            name="{{ $multiple ? $name.'[]' : $name }}"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            x-ref="fileInput"
            @if ($multiple) multiple @endif
            {{ $attributes }}
            style="position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;"
            @change="updatePreview($event)"
        >
        <label for="{{ $name }}" class="btn-secondary cursor-pointer">
            {{ $multiple ? 'Choose images' : 'Choose image' }}
        </label>
        <span class="max-w-full truncate text-sm text-slate-600" x-text="filename">
            {{ $currentFilename ?: 'No image selected' }}
        </span>
    </div>

    @if ($multiple)
        <div x-show="selectedImages.length > 0" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <template x-for="(selectedImage, index) in selectedImages" :key="selectedImage.previewUrl">
                <figure class="min-w-0">
                    <img :src="selectedImage.previewUrl" :alt="selectedImage.name"
                        class="h-24 w-full rounded-lg object-cover">
                    <figcaption class="mt-1 flex items-center justify-between gap-2 text-xs text-slate-600">
                        <span class="truncate" x-text="selectedImage.name"></span>
                        <button type="button" class="shrink-0 text-rose-700 hover:text-rose-900"
                            @click="removeSelected(index)">Remove</button>
                    </figcaption>
                </figure>
            </template>
        </div>
    @endif

    @if ($hint)
    <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    <x-input-error :messages="$errors->get($name)" />
</div>
