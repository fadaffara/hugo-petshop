{{--
    Form upload bukti DP. Variabel: $reservation, $submitLabel, $metodeBayar (qris|transfer|null),
    $dropLabel (opsional, teks area upload), $cancelUrl (opsional).
    Input file `hidden` (tanpa tombol "Choose File" bawaan); seluruh <label> dropzone membuka pemilih file.
    Tanpa atribut `required` karena browser tidak bisa menampilkan pesan validasi pada input tersembunyi,
    file kosong ditolak oleh validasi server. `onchange` hanya menampilkan nama file terpilih.
--}}
@php
    $dropLabel ??= 'Upload screenshot bukti bayar';
    $inputId = 'payment_proof_'.$reservation->id;
@endphp
<form method="POST" action="{{ route('riwayat.bukti-dp', $reservation) }}" enctype="multipart/form-data" data-form="bukti-dp">
    @csrf
    @if ($metodeBayar)
        <input type="hidden" name="metode_bayar" value="{{ $metodeBayar }}">
    @endif

    <label for="{{ $inputId }}" class="border border-dashed border-stone-400 bg-[#EFECE6] rounded-2xl py-7 px-4 text-center cursor-pointer block mt-4 transition hover:border-[#1C1917]">
        <input id="{{ $inputId }}" name="payment_proof" type="file" accept="image/png,image/jpeg" class="hidden"
            onchange="this.parentElement.querySelector('[data-file-name]').textContent = this.files.length ? this.files[0].name : ''">
        <span class="mx-auto inline-flex size-10 items-center justify-center rounded-xl bg-white text-[#1C1917]" aria-hidden="true">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 16V4" />
                <path d="m7 9 5-5 5 5" />
                <path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" />
            </svg>
        </span>
        <span class="mt-2 block text-dashboard-body-strong font-semibold text-text-primary">{{ $dropLabel }}</span>
        <span class="mt-0.5 block text-dashboard-label text-stone-500">JPG / PNG · maks 2 MB</span>
        <span data-file-name class="mt-2 block text-dashboard-label font-semibold text-[#1C1917] empty:hidden"></span>
    </label>
    @error('payment_proof')
        <span class="mt-2 block text-dashboard-label font-medium text-[#991B1B]">{{ $message }}</span>
    @enderror

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <button type="submit" class="bg-[#E5A93C] text-[#1C1917] font-semibold rounded-full px-6 py-2.5 inline-flex items-center gap-2 transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700">
            {{ $submitLabel }}
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
            </svg>
        </button>
        @isset($cancelUrl)
            <x-button variant="ghost" size="sm" :href="$cancelUrl">Batal</x-button>
        @endisset
    </div>
</form>
