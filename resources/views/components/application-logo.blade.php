@props(['size' => 'md', 'withText' => true])

@php
    $sizes = [
        'sm' => 'h-7',
        'md' => 'h-11',
        'lg' => 'h-12',
        'xl' => 'h-16',
    ];
    $iconSize = $sizes[$size] ?? 'h-9';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 font-bold tracking-tight select-none']) }}>
    <img
        src="{{ asset('images/Logo.svg') }}"
        alt="Tendaku"
        class="{{ $iconSize }} w-auto shrink-0 drop-shadow-sm transition-transform duration-200 hover:scale-105"
        width="48"
        height="48"
    >

    @if ($withText)
        <span class="flex flex-col leading-none">
            <span class="text-lg font-black tracking-tight text-darkbrown-800">
                TENDA<span class="text-avocado-600">KU</span>
            </span>
            <span class="text-[9px] font-semibold uppercase tracking-widest text-goldenrod-800">
                Outdoor Rental
            </span>
        </span>
    @endif
</div>
