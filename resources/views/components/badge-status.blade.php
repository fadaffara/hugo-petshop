@props([
    'status' => 'Menunggu Pembayaran',
])

@php
    $statusClasses = match ($status) {
        'Menunggu Pembayaran' => ['bg-status-waiting-bg', 'text-status-waiting-fg'],
        'Menunggu Verifikasi' => ['bg-status-verifying-bg', 'text-status-verifying-fg'],
        'Disetujui' => ['bg-status-approved-bg', 'text-status-approved-fg'],
        'Selesai' => ['bg-status-done-bg', 'text-status-done-fg'],
        'Dibatalkan' => ['bg-status-cancelled-bg', 'text-status-cancelled-fg'],
        default => throw new InvalidArgumentException("Unsupported reservation status [{$status}]."),
    };
@endphp

<span {{ $attributes->class([
    'inline-flex items-center gap-1 rounded-pill px-3 py-1 text-ui-caption font-medium leading-[1.4]',
    $statusClasses[0],
    $statusClasses[1],
]) }}>
    <span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
    <span>{{ $status }}</span>
</span>
