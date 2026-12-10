@props([
    'variant' => 'primary',
    'size' => 'md',
    'state' => 'default',
    'type' => 'button',
    'href' => null,
    'contentClass' => '',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-action-primary text-action-on-primary hover:bg-action-primary-hover',
        'secondary' => 'bg-action-secondary text-action-on-secondary hover:bg-action-secondary-hover',
        'ghost' => 'border-[1.5px] border-border-strong text-text-primary hover:bg-bg-muted',
        'footer-outline-primary' => 'border-2 border-border-strong bg-action-primary text-action-on-primary transition hover:brightness-95',
        'footer-outline-whatsapp' => 'border-2 border-border-strong bg-marketplace-whatsapp text-text-primary transition hover:brightness-95',
        'footer-primary' => 'bg-action-primary text-action-on-primary transition hover:brightness-95',
        'footer-icon' => 'bg-action-primary text-action-on-primary transition hover:brightness-95',
        'step-active' => 'border border-transparent bg-action-primary text-action-on-primary hover:bg-action-primary-hover',
        'step' => 'border border-border-default bg-bg-surface text-text-primary hover:bg-bg-muted',
        'marketplace-shopee' => 'bg-marketplace-shopee text-text-inverse hover:brightness-95',
        'marketplace-tiktok' => 'bg-bg-inverse text-text-inverse hover:bg-bg-inverse-raised',
        'marketplace-whatsapp' => 'bg-marketplace-whatsapp text-action-on-primary hover:brightness-95',
        default => throw new InvalidArgumentException("Unsupported button variant [{$variant}]."),
    };

    $sizeClasses = match ($size) {
        'md' => 'h-12 px-6 text-ui-button',
        'sm' => 'h-10 px-4 text-ui-button-sm',
        'footer' => 'px-6 py-3.5 text-ui-button-sm font-bold',
        'footer-lg' => 'px-7 py-3.5 text-ui-button font-bold',
        'icon' => 'size-12 p-0',
        default => throw new InvalidArgumentException("Unsupported button size [{$size}]."),
    };

    $stateClasses = match ($state) {
        'default' => '',
        'hover' => match ($variant) {
            'primary', 'step-active' => 'bg-action-primary-hover',
            'secondary' => 'bg-action-secondary-hover',
            'ghost', 'step' => 'bg-bg-muted',
            'marketplace-shopee', 'marketplace-whatsapp' => 'brightness-95',
            'marketplace-tiktok' => 'bg-bg-inverse-raised',
            'footer-outline-primary', 'footer-outline-whatsapp', 'footer-primary', 'footer-icon' => 'brightness-95',
        },
        default => throw new InvalidArgumentException("Unsupported button state [{$state}]."),
    };

    $shapeClass = match (true) {
        $variant === 'footer-icon' => 'rounded-full',
        in_array($variant, ['step', 'step-active'], true) => 'rounded-md',
        default => 'rounded-pill',
    };

    $baseClasses = [
        'inline-flex items-center justify-center gap-2 font-semibold leading-none transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700 disabled:pointer-events-none disabled:opacity-50',
        $shapeClass,
        $variantClasses,
        $sizeClasses,
        $stateClasses,
    ];
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        data-variant="{{ $variant }}"
        data-state="{{ $state }}"
        {{ $attributes->class($baseClasses) }}
    >
        <span class="{{ $contentClass }}">{{ $slot }}</span>
        @isset($icon)
            <span class="inline-flex shrink-0">{{ $icon }}</span>
        @endisset
    </a>
@else
    <button
        type="{{ $type }}"
        data-variant="{{ $variant }}"
        data-state="{{ $state }}"
        {{ $attributes->class($baseClasses) }}
    >
        <span class="{{ $contentClass }}">{{ $slot }}</span>
        @isset($icon)
            <span class="inline-flex shrink-0">{{ $icon }}</span>
        @endisset
    </button>
@endif