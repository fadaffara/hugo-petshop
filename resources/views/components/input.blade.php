@props([
    'name' => 'input',
    'label' => 'Email',
    'state' => 'default',
    'helper' => 'Teks bantuan',
    'showHelper' => false,
    'showTrailing' => false,
    'type' => 'text',
    'value' => null,
    'placeholder' => 'nama@email.com',
    'wrapperClass' => '',
])

@php
    $inputId = $attributes->get('id', $name);
    $stateClasses = match ($state) {
        'default' => 'border border-border-default',
        'focus' => 'border-[1.5px] border-text-primary',
        'error' => 'border-[1.5px] border-status-cancelled-fg',
        default => throw new InvalidArgumentException("Unsupported input state [{$state}]."),
    };
    $helperClasses = $state === 'error' ? 'text-status-cancelled-fg' : 'text-text-tertiary';
    $leadingIconPath = $state === 'error' ? 'envelope-error.svg' : 'envelope.svg';
@endphp

<div {{ $attributes->only('class')->class(['flex w-full flex-col items-start gap-2', $wrapperClass]) }}>
    <label for="{{ $inputId }}" class="text-ui-label font-semibold leading-[1.3] text-text-primary">
        {{ $label }}
    </label>

    <div class="flex h-12 w-full items-center gap-3 overflow-hidden rounded-md bg-bg-surface px-4 {{ $stateClasses }}">
        @isset($leadingIcon)
            {{ $leadingIcon }}
        @else
            <img src="{{ asset('images/design-system/' . $leadingIconPath) }}" alt="">
        @endisset

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            aria-invalid="{{ $state === 'error' ? 'true' : 'false' }}"
            {{ $attributes->except(['class', 'id'])->merge([
                'class' => 'min-w-0 flex-1 border-0 bg-transparent p-0 text-desktop-body-m leading-[1.6] text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-0',
            ]) }}
        >

        @if ($showTrailing)
            @isset($trailingIcon)
                {{ $trailingIcon }}
            @else
                <img src="{{ asset('images/design-system/input-trailing.svg') }}" alt="">
            @endisset
        @endif
    </div>

    @if ($showHelper)
        <p class="text-ui-caption font-medium leading-[1.4] {{ $helperClasses }}">{{ $helper }}</p>
    @endif
</div>
