@props([
    'tab' => 'right',
    'state' => 'default',
    'type' => 'button',
    'href' => null,
])

@php
    $tabClasses = match ($tab) {
        'right' => 'flex-col',
        'bottom' => 'flex-col pb-[30px]',
        default => throw new InvalidArgumentException("Unsupported button tab placement [{$tab}]."),
    };

    $stateClasses = match ($state) {
        'default' => 'bg-action-primary',
        'hover' => 'bg-action-primary-hover',
        default => throw new InvalidArgumentException("Unsupported button tab state [{$state}]."),
    };

    $iconSize = 'size-11';
    $bodyClasses = 'mb-[-14px] h-[52px] px-8';
    $rootClasses = ['inline-flex items-center', $tabClasses];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($rootClasses) }} data-tab="{{ $tab }}" data-state="{{ $state }}">
@else
    <button type="{{ $type }}" {{ $attributes->class($rootClasses) }} data-tab="{{ $tab }}" data-state="{{ $state }}">
@endif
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
@if ($href)
    </a>
@else
    </button>
@endif
