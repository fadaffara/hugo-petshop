{{--
    Form upload bukti DP. Variabel: $reservation, $submitLabel, $metodeBayar (qris|transfer|null), $cancelUrl (opsional).
--}}
@php
    $uploadFieldClass = 'w-full rounded-md border border-border-default bg-bg-surface px-4 py-3 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
    $uploadErrorClass = 'text-dashboard-label font-medium text-status-cancelled-fg';
@endphp
<form method="POST" action="{{ route('riwayat.bukti-dp', $reservation) }}" enctype="multipart/form-data" class="flex flex-col gap-4" data-form="bukti-dp">
    @csrf
    @if ($metodeBayar)
        <input type="hidden" name="metode_bayar" value="{{ $metodeBayar }}">
    @endif

    <div class="flex flex-col gap-2">
        <label for="bukti_bayar" class="text-dashboard-label font-semibold text-text-primary">Foto bukti bayar DP</label>
        <input id="bukti_bayar" name="bukti_bayar" type="file" accept="image/png,image/jpeg" required
            class="block w-full rounded-md border border-dashed border-border-default bg-bg-page p-3 text-dashboard-body text-text-secondary file:mr-4 file:rounded-pill file:border-0 file:bg-action-secondary file:px-4 file:py-2 file:text-ui-button-sm file:font-semibold file:text-action-on-secondary">
        <span class="text-dashboard-label text-text-tertiary">JPG atau PNG, maksimal 2 MB. Pastikan nominal & waktu transfer terlihat jelas.</span>
        @error('bukti_bayar')
            <span class="{{ $uploadErrorClass }}">{{ $message }}</span>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="flex flex-col gap-2">
            <label for="nama_pengirim" class="text-dashboard-label font-semibold text-text-primary">Nama pengirim <span class="font-normal text-text-tertiary">(opsional)</span></label>
            <input id="nama_pengirim" name="nama_pengirim" type="text" maxlength="100" value="{{ old('nama_pengirim') }}" class="{{ $uploadFieldClass }}">
            @error('nama_pengirim')
                <span class="{{ $uploadErrorClass }}">{{ $message }}</span>
            @enderror
        </div>
        <div class="flex flex-col gap-2">
            <label for="bank_pengirim" class="text-dashboard-label font-semibold text-text-primary">Bank / e-wallet <span class="font-normal text-text-tertiary">(opsional)</span></label>
            <input id="bank_pengirim" name="bank_pengirim" type="text" maxlength="50" value="{{ old('bank_pengirim') }}" class="{{ $uploadFieldClass }}">
            @error('bank_pengirim')
                <span class="{{ $uploadErrorClass }}">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        @isset($cancelUrl)
            <x-button variant="ghost" size="sm" :href="$cancelUrl">Batal</x-button>
        @endisset
        <x-button variant="primary" size="sm" type="submit">{{ $submitLabel }}</x-button>
    </div>
</form>
