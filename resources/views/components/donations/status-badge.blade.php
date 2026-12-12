@props(['status' => null, 'label' => '—', 'type' => 'donation'])

@php
    $tone = $type === 'payment'
        ? match ($status) {
            'received' => 'bg-emerald-100 text-emerald-900',
            'submitted', 'awaiting_collection' => 'bg-amber-100 text-amber-900',
            'rejected' => 'bg-rose-100 text-rose-900',
            default => 'bg-slate-100 text-slate-700',
        }
        : match ($status) {
            'received' => 'bg-emerald-100 text-emerald-900',
            'pending' => 'bg-amber-100 text-amber-900',
            'rejected' => 'bg-rose-100 text-rose-900',
            default => 'bg-slate-100 text-slate-700',
        };
@endphp

<span {{ $attributes->class(['inline-flex rounded-full px-3 py-1 text-xs font-semibold', $tone]) }}>
    {{ $label }}
</span>
