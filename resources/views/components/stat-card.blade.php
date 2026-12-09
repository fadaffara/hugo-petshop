@props([
    'label' => 'Label',
    'value' => '0',
    'highlighted' => false,
])

<article
    {{ $attributes->class([
        'flex w-[272px] flex-col items-start gap-2 rounded-lg border bg-bg-surface p-5',
        $highlighted ? 'border-[1.5px] border-border-strong' : 'border-border-default',
    ]) }}
>
    <div @class([
        'flex size-8 items-center justify-center overflow-hidden rounded-[10px]',
        'bg-action-primary' => $highlighted,
        'bg-bg-muted' => ! $highlighted,
    ])>
        @isset($icon)
            {{ $icon }}
        @endisset
    </div>
    <p class="text-dashboard-page-title font-semibold leading-[1.3] tracking-stat-value text-text-primary">
        {{ $value }}
    </p>
    <p class="text-dashboard-label font-medium leading-[1.4] text-text-secondary">{{ $label }}</p>
</article>
