{{-- Ikon tombol. Variabel: $name ("mata" atau "unduh"). --}}
<svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @if ($name === 'mata')
        <path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12Z" /><circle cx="12" cy="12" r="3.2" />
    @else
        <path d="M12 3v12M7.5 11 12 15.5 16.5 11M3 14v6h18v-6" />
    @endif
</svg>
