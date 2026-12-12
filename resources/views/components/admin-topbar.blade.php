@props([
    'date' => 'Senin, 16 November 2026',
])

<div {{ $attributes->class(['flex min-h-14 w-full items-center gap-3 border-b border-border-default pb-4']) }}>
    <div class="inline-flex shrink-0 items-center gap-2 overflow-hidden">
        <img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt="">
        <span class="text-dashboard-body-strong font-semibold leading-[1.5] text-text-secondary">{{ $date }}</span>
    </div>
</div>
