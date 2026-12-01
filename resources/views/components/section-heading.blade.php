@props(['eyebrow' => '', 'title' => '', 'description' => '', 'action' => null, 'align' => 'left'])

<div {{ $attributes->merge(['class' => 'reveal mb-10 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="{{ $align === 'center' ? 'max-w-2xl text-center sm:mx-auto' : 'max-w-2xl' }}">
        @if ($eyebrow)
            <p class="mb-3 text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">{{ $eyebrow }}</p>
        @endif
        <h2 class="font-display text-3xl font-semibold leading-tight text-charcoal sm:text-4xl">{{ $title }}</h2>
        @if ($description)
            <p class="mt-3 text-[15px] leading-7 text-stone-600">{{ $description }}</p>
        @endif
    </div>
    @if ($action)
        <div class="shrink-0 text-sm">{{ $action }}</div>
    @endif
</div>
