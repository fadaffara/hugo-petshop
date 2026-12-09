@props([
    'tab' => 'right',
    'state' => 'default',
    'type' => 'button',
])

@php
    $tabClasses = match ($tab) {
        'right' => 'flex-row gap-1',
        'bottom' => 'flex-col pb-[30px]',
        default => throw new InvalidArgumentException("Unsupported button tab placement [{$tab}]."),
    };

    $stateClasses = match ($state) {
        'default' => 'bg-action-primary',
        'hover' => 'bg-action-primary-hover',
        default => throw new InvalidArgumentException("Unsupported button tab state [{$state}]."),
    };

    $iconSize = $tab === 'right' ? 'size-[52px]' : 'size-11';
    $bodyClasses = $tab === 'right' ? 'h-[52px] px-8' : 'mb-[-14px] h-[52px] px-8';
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class(['inline-flex items-center', $tabClasses]) }}
    data-tab="{{ $tab }}"
    data-state="{{ $state }}"
>
    <div class="inline-flex items-center justify-center overflow-hidden rounded-pill {{ $bodyClasses }} {{ $stateClasses }}">
        <span class="text-ui-button font-semibold leading-none text-action-on-primary">{{ $slot }}</span>
    </div>
    <div class="inline-flex shrink-0 items-center justify-center overflow-hidden rounded-pill {{ $iconSize }} {{ $stateClasses }}">
        @isset($icon)
            {{ $icon }}
        @else
            <img src="{{ asset('images/design-system/button-tab-calendar.svg') }}" alt="">
        @endisset
    </div>
</button>
