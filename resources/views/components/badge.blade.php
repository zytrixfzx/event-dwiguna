@props(['color' => 'slate', 'label' => ''])

@php
    $classes = match ($color) {
        'orange' => 'bg-orange-50 text-orange-800 border-orange-200',
        'green', 'blue', 'yellow' => 'bg-orange-50 text-orange-800 border-orange-200',
        'red' => 'bg-stone-100 text-stone-800 border-stone-300',
        default => 'bg-stone-100 text-stone-700 border-stone-200',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center border px-2.5 py-1 text-[11px] font-semibold tracking-wide '.$classes]) }}>{{ $label }}</span>
