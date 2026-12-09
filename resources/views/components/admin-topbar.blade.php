@props([
    'date' => 'Senin, 16 November 2026',
    'count' => '3',
    'showCount' => true,
])

<div {{ $attributes->class(['flex w-full items-center gap-3 border-b border-border-default pb-4']) }}>
    <div class="inline-flex shrink-0 items-center gap-2 overflow-hidden">
        <img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt="">
        <span class="text-dashboard-body-strong font-semibold leading-[1.5] text-text-secondary">{{ $date }}</span>
    </div>
    <span class="h-px min-w-0 flex-1"></span>
    <button
        type="button"
        aria-label="Notifikasi"
        class="relative inline-flex size-10 shrink-0 items-center justify-center rounded-pill border border-border-default bg-bg-surface"
    >
        <img src="{{ asset('images/design-system/bell.svg') }}" alt="">
        @if ($showCount)
            <span class="absolute left-[18px] top-1 inline-flex size-3.5 items-center justify-center rounded-pill border-2 border-bg-page bg-[#fb1c1c] text-[10px] font-medium leading-none text-text-inverse">
                {{ $count }}
            </span>
        @endif
    </button>
</div>
