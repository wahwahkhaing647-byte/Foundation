@props([
    'name',
    'label',
    'currentFilename' => null,
    'previewUrl' => null,
    'hint' => null,
])

<div
    class="space-y-2"
    x-data="{
        filename: @js($currentFilename ?: 'No image selected'),
        previewUrl: @js($previewUrl),
        updatePreview(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            if (this.previewUrl?.startsWith('blob:')) {
                URL.revokeObjectURL(this.previewUrl);
            }

            this.filename = file.name;
            this.previewUrl = URL.createObjectURL(file);
        }
    }"
>
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>

    <img
        x-show="previewUrl"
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
            name="{{ $name }}"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            {{ $attributes }}
            style="position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;"
            @change="updatePreview($event)"
        >
        <label for="{{ $name }}" class="btn-secondary cursor-pointer">Choose image</label>
        <span class="max-w-full truncate text-sm text-slate-600" x-text="filename">
            {{ $currentFilename ?: 'No image selected' }}
        </span>
    </div>

    @if ($hint)
    <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    <x-input-error :messages="$errors->get($name)" />
</div>
