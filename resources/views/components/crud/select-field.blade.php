@props([
    'name',
    'label',
    'options',
    'value' => null,
    'valueField' => 'id',
    'labelField' => 'label',
    'placeholder' => 'Select an option',
    'required' => false,
    'requiredWhen' => null,
    'hint' => null,
])

<div {{ $attributes->class(['space-y-1.5']) }}>
    <label for="{{ $name }}" class="field-label">
        {{ $label }}
        @if ($required || $requiredWhen)
            <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        @endif
    </label>
    <select id="{{ $name }}" name="{{ $name }}" class="input-control"
        @required($required)
        @if ($requiredWhen) x-bind:required="{{ $requiredWhen }}" @endif>
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $key => $option)
            @php
                $optionValue = is_scalar($option) ? $key : data_get($option, $valueField);
                $optionLabel = is_scalar($option)
                    ? $option
                    : (
                        data_get($option, $labelField)
                        ?? data_get($option, 'value')
                        ?? data_get($option, 'name')
                    );
            @endphp
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach
    </select>
    @if ($hint)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" />
</div>
