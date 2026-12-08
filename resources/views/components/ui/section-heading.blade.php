@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'center' => false,
])

<div {{ $attributes->class([
    'flex flex-col justify-between gap-4 sm:flex-row sm:items-end',
    'sm:flex-col sm:items-center sm:text-center' => $center,
]) }}>
    <div class="max-w-2xl">
        @if ($eyebrow)
            <p class="foundation-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-[var(--brand-ink)] sm:text-3xl">
            {{ $title }}
        </h2>
        @if ($description)
            <p class="mt-2 text-sm leading-6 text-slate-600 sm:text-base">{{ $description }}</p>
        @endif
    </div>
    @if (trim($slot))
        <div class="shrink-0">{{ $slot }}</div>
    @endif
</div>
