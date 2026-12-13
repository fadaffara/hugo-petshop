@props([
    'label' => 'Menu',
    'href' => null,
    'state' => 'default',
    'showCount' => false,
    'count' => '4',
])

@php
    $stateClasses = match ($state) {
        'default' => 'text-text-secondary hover:bg-bg-subtle hover:text-text-primary',
        'hover' => 'bg-bg-subtle text-text-primary',
        'active' => 'bg-bg-inverse text-text-inverse',
        default => throw new InvalidArgumentException("Unsupported sidebar item state [{$state}]."),
    };
    $iconPath = match ($state) {
        'default' => 'house.svg',
        'hover' => 'house-hover.svg',
        'active' => 'house-active.svg',
    };
@endphp

<a
    @if ($href) href="{{ $href }}" @endif
    data-state="{{ $state }}"
    @if ($state === 'active') aria-current="page" @endif
    {{ $attributes->class([
        'flex h-10 w-full items-center gap-3 rounded-md px-3 py-2 text-dashboard-body leading-[1.5] transition-colors',
        $stateClasses,
    ]) }}
>
    <span @class([
        'inline-flex shrink-0',
        'brightness-0 invert' => $state === 'active' && isset($icon),
    ])>
        @isset($icon)
            {{ $icon }}
        @else
            <img src="{{ asset('images/design-system/' . $iconPath) }}" alt="">
        @endisset
    </span>
    <span class="min-w-0 flex-1 truncate {{ $state === 'active' ? 'font-semibold' : 'font-normal' }}">{{ $label }}</span>
    @if ($showCount)
        <span @class([
            'shrink-0 rounded-pill px-2 text-ui-caption font-medium leading-[1.4]',
            'bg-bg-surface text-text-primary' => $state === 'active',
            'bg-bg-muted text-text-primary' => $state !== 'active',
        ])>
            {{ $count }}
        </span>
    @endif
</a>