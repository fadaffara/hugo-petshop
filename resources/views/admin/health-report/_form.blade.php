{{--
    Isi rapor di panel kanan. Rapor yang sudah dikirim memakai susunan yang sama, tapi terkunci.
    Variabel dari index: $selected, $report, $isSent, $isHotel, $petLabel, $selectUrl, $date, $pdfName, $checklistOptions.
--}}
@use('App\Models\HealthReport')
@php
    $eyebrowClass = 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary';
    $errorClass = 'mt-1 block text-dashboard-label font-medium text-status-cancelled-fg';
    $photoClass = 'h-[72px] w-24 rounded-md';

    $savedWeight = $report !== null ? $report->berat_saat_datang : $selected->berat_kg;
    $weightValue = $savedWeight ? rtrim(rtrim(number_format((float) $savedWeight, 2, ',', ''), '0'), ',') : null;
    $petDetail = collect([$selected->ras, $selected->umur, 'dari profil hewan'])->filter()->implode(' · ');

    $checklist = $isSent
        ? $report->checklistItems()
        : collect($checklistOptions)->map(fn ($label, $key) => [
            'kunci' => $key,
            'label' => $label,
            'selesai' => in_array($key, (array) old('checklist', $errors->any() ? [] : ($report?->checklist_perawatan ?? [])), true),
        ])->values()->all();

    $savedPhotos = $report?->photos() ?? [];
    $photoLabels = $isHotel ? ['Foto 1', 'Foto 2', 'Foto 3', 'Foto 4'] : ['Sebelum', 'Sesudah', 'Foto 3', 'Foto 4'];
@endphp
<form method="POST" action="{{ route('admin.health-report.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-4">
    @csrf
    <input type="hidden" name="reservation_id" value="{{ $selected->id }}">

    <div class="flex flex-wrap items-center gap-4 rounded-md bg-bg-subtle px-4 py-3">
        @if ($selected->pet?->photo_path)
            <img src="{{ asset($selected->pet->photo_path) }}" alt="" class="size-12 shrink-0 rounded-md object-cover">
        @else
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-md bg-bg-muted">
                <img src="{{ asset('images/design-system/paw-print.svg') }}" alt="" class="size-5 opacity-50">
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <p class="text-dashboard-body font-semibold text-text-primary">{{ $petLabel($selected) }}{{ $selected->jenis_kelamin ? ' · '.ucfirst($selected->jenis_kelamin) : '' }}</p>
            <p class="text-dashboard-label text-text-tertiary">{{ $petDetail }}</p>
        </div>
        <label class="flex h-10 items-center gap-2 rounded-pill border border-border-default bg-bg-surface px-4 focus-within:border-border-strong">
            <svg class="size-[18px] shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v18M8 21h8M5 7.5l14-2M5 7.5 2 14a3 2.5 0 0 0 6 0L5 7.5ZM19 5.5 16 12a3 2.5 0 0 0 6 0l-3-6.5Z" />
            </svg>
            <span class="text-dashboard-label text-text-tertiary">Berat</span>
            <span class="flex items-center gap-1 text-dashboard-body font-semibold text-text-primary">
                <input name="berat_saat_datang" type="text" inputmode="decimal" maxlength="5" placeholder="0" aria-label="Berat saat datang (kg)" value="{{ str_replace('.', ',', (string) old('berat_saat_datang', $weightValue)) }}" @readonly($isSent) class="field-sizing-content min-w-4 border-0 bg-transparent p-0 text-right focus:outline-none focus:ring-0">
                kg
            </span>
        </label>
        @error('berat_saat_datang')
            <span class="w-full {{ $errorClass }}">{{ $message }}</span>
        @enderror
    </div>

    <fieldset>
        <legend class="mb-2 flex w-full items-center justify-between gap-4">
            <span class="{{ $eyebrowClass }}">{{ $isHotel ? 'Checklist menginap' : 'Checklist layanan' }}</span>
            <span class="text-dashboard-label text-text-tertiary">Template {{ $isHotel ? 'Pet Hotel' : 'Grooming' }}</span>
        </legend>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($checklist as $item)
                <label @class(['flex h-[46px] items-center gap-2 rounded-md border border-border-default px-3 text-dashboard-body text-text-secondary transition-colors has-checked:bg-bg-subtle has-checked:text-text-primary', 'cursor-pointer hover:bg-bg-subtle' => ! $isSent])>
                    <input type="checkbox" name="checklist[]" value="{{ $item['kunci'] }}" class="peer sr-only" @checked($item['selesai']) @disabled($isSent)>
                    <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-[6px] border-[1.5px] border-border-default bg-bg-surface text-transparent peer-checked:border-action-secondary peer-checked:bg-action-secondary peer-checked:text-text-inverse peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-yellow-700" aria-hidden="true">
                        <svg class="size-3" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 6.5 2.7 2.7L10.2 3.3" /></svg>
                    </span>
                    {{ $item['label'] }}
                </label>
            @endforeach
        </div>
        @error('checklist.*')
            <span class="{{ $errorClass }}">{{ $message }}</span>
        @enderror
    </fieldset>

    <div>
        <label for="catatan_groomer" class="mb-2 block {{ $eyebrowClass }}">{{ $isHotel ? 'Catatan penjaga' : 'Catatan groomer' }}</label>
        <textarea id="catatan_groomer" name="catatan_groomer" rows="2" maxlength="2000" @readonly($isSent) placeholder="{{ $isHotel ? 'Contoh: Cepat beradaptasi, makan habis 2x sehari.' : 'Contoh: Kooperatif saat mandi. Telinga kanan agak sensitif, sudah dibersihkan.' }}" class="block field-sizing-content min-h-[72px] w-full resize-none rounded-md border border-border-default bg-bg-surface px-3 py-3 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none">{{ old('catatan_groomer', $report?->catatan_groomer) }}</textarea>
        @error('catatan_groomer')
            <span class="{{ $errorClass }}">{{ $message }}</span>
        @enderror
    </div>

    <fieldset>
        <legend class="mb-2 {{ $eyebrowClass }}">{{ $isHotel ? 'Foto selama menginap (wajib, 1–'.HealthReport::MAX_FOTO.' foto · foto pertama jadi foto card)' : 'Foto untuk rapor (wajib, 1–'.HealthReport::MAX_FOTO.' foto · yang pertama jadi foto kartu)' }}</legend>
        <div class="flex flex-wrap gap-3" data-photo-list data-max="{{ HealthReport::MAX_FOTO }}">
            @foreach ($savedPhotos as $photoPath)
                <div class="relative" data-saved-photo>
                    @if (is_file(public_path($photoPath)))
                        <img src="{{ asset($photoPath) }}" alt="{{ $photoLabels[$loop->index] }}" class="{{ $photoClass }} object-cover">
                    @else
                        <span class="{{ $photoClass }} flex items-center justify-center bg-bg-muted text-dashboard-label text-text-tertiary">[ {{ $photoLabels[$loop->index] }} ]</span>
                    @endif
                    @unless ($isSent)
                        <label class="absolute inset-0 flex cursor-pointer items-start justify-end rounded-md p-1 has-checked:items-center has-checked:justify-center has-checked:bg-bg-surface/85">
                            <input type="checkbox" name="hapus_foto[]" value="{{ $photoPath }}" aria-label="Hapus {{ $photoLabels[$loop->index] }}" class="peer sr-only">
                            <span class="inline-flex size-5 items-center justify-center rounded-full bg-bg-inverse text-xs leading-none text-text-inverse peer-checked:hidden" aria-hidden="true">&times;</span>
                            <span class="hidden text-dashboard-label font-medium text-status-cancelled-fg peer-checked:inline">Dihapus</span>
                        </label>
                    @endunless
                </div>
            @endforeach
            @unless ($isSent)
                <label class="{{ $photoClass }} flex cursor-pointer items-center justify-center border border-dashed border-neutral-300 text-dashboard-label text-text-secondary transition-colors hover:bg-bg-subtle focus-within:border-border-strong" data-add-photo>
                    <input type="file" name="foto[]" multiple accept="image/png,image/jpeg" class="sr-only" aria-label="Tambah foto, JPG atau PNG maksimal 2 MB">
                    + Foto
                </label>
            @endunless
        </div>
        @if ($errors->has('foto') || $errors->has('foto.*'))
            <span class="{{ $errorClass }}">{{ $errors->first('foto') ?: $errors->first('foto.*') }}</span>
        @elseif ($errors->any())
            <span class="{{ $errorClass }}">Foto yang baru dipilih perlu dipilih ulang.</span>
        @endif
    </fieldset>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="min-w-0 flex-1 basis-52 text-dashboard-label text-text-tertiary">
            {{ $isSent ? 'Dikirim ke dashboard pelanggan '.$date($report->created_at, 'j M Y, H.i').'.' : 'Health Report Card dikirim ke dashboard pelanggan'.($isHotel ? ' saat check-out.' : '.') }}
        </p>
        <div class="flex flex-wrap gap-2">
            @if ($isSent)
                <x-button variant="ghost" size="sm" :href="route('admin.health-report.download', $report->id)" data-download-pdf="{{ $pdfName }}">
                    Unduh PDF
                    <x-slot:icon>@include('admin.health-report._icon', ['name' => 'unduh'])</x-slot:icon>
                </x-button>
                <x-button variant="secondary" size="sm" :href="$selectUrl($selected, ['modal' => 'pratinjau'])">
                    Pratinjau card
                    <x-slot:icon>@include('admin.health-report._icon', ['name' => 'mata'])</x-slot:icon>
                </x-button>
            @else
                <x-button variant="ghost" size="sm" type="submit" name="aksi" value="draf">Simpan draf</x-button>
                <x-button variant="secondary" size="sm" type="submit" name="aksi" value="pratinjau">
                    Pratinjau card
                    <x-slot:icon>@include('admin.health-report._icon', ['name' => 'mata'])</x-slot:icon>
                </x-button>
                <x-button variant="primary" size="sm" type="submit" name="aksi" value="kirim">Kirim card</x-button>
            @endif
        </div>
    </div>
</form>
