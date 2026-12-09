@props([
    'variant' => 'primary',
    'size' => 'md',
    'state' => 'default',
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-action-primary text-action-on-primary hover:bg-action-primary-hover',
        'secondary' => 'bg-action-secondary text-action-on-secondary hover:bg-action-secondary-hover',
        'ghost' => 'border-[1.5px] border-border-strong text-text-primary hover:bg-bg-muted',
        default => throw new InvalidArgumentException("Unsupported button variant [{$variant}]."),
    };

    $sizeClasses = match ($size) {
        'md' => 'h-12 px-6 text-ui-button',
        'sm' => 'h-10 px-4 text-ui-button-sm',
        default => throw new InvalidArgumentException("Unsupported button size [{$size}]."),
    };

    $stateClasses = match ($state) {
        'default' => '',
        'hover' => match ($variant) {
            'primary' => 'bg-action-primary-hover',
            'secondary' => 'bg-action-secondary-hover',
            'ghost' => 'bg-bg-muted',
        },
        default => throw new InvalidArgumentException("Unsupported button state [{$state}]."),
    };
@endphp

<button
    type="{{ $type }}"
    data-variant="{{ $variant }}"
    data-state="{{ $state }}"
    {{ $attributes->class([
        'inline-flex items-center justify-center gap-2 rounded-pill font-semibold leading-none transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700 disabled:pointer-events-none disabled:opacity-50',
        $variantClasses,
        $sizeClasses,
        $stateClasses,
    ]) }}
>
    <span>{{ $slot }}</span>
    @isset($icon)
        <span class="inline-flex shrink-0">{{ $icon }}</span>
    @endisset
</button>
