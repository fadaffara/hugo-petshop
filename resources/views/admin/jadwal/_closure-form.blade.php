{{--
    Form tambah / ubah penutupan jadwal (tanpa JavaScript).
    $formKey  : penanda form ('create' atau 'edit-{id}') supaya old() hanya mengisi form yang barusan dikirim.
    $closure  : ScheduleClosure yang diedit, atau null untuk form tambah.
--}}
@php
    $isEditing = $closure !== null;
    $useOld = old('closure_form') === $formKey;
    $fieldValue = fn (string $field, mixed $default) => $useOld ? old($field) : $default;
    $fieldId = fn (string $field) => $formKey . '-' . str_replace('_', '-', $field);
    $fieldError = fn (string $field) => $useOld && $errors->has($field) ? 'error' : 'default';
    $isClosed = $useOld ? old('tutup') === '1' : ($closure?->tutup ?? true);
    $selectClass = 'h-12 w-full rounded-md border border-border-default bg-bg-surface px-4 text-desktop-body-m text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
@endphp

<form
    action="{{ $isEditing ? route('admin.jadwal.closures.update', $closure) : route('admin.jadwal.closures.store') }}"
    method="POST"
    class="flex flex-col gap-4"
    data-closure-form="{{ $formKey }}"
>
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif
    <input type="hidden" name="closure_form" value="{{ $formKey }}">
    <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
    <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-input
            name="tanggal"
            :id="$fieldId('tanggal')"
            label="Tanggal"
            type="date"
            :value="$fieldValue('tanggal', $closure?->tanggal?->toDateString())"
            placeholder=""
            :min="today()->toDateString()"
            :state="$fieldError('tanggal')"
            required
        >
            <x-slot:leadingIcon><img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt=""></x-slot:leadingIcon>
        </x-input>

        <div class="flex flex-col gap-2">
            <label for="{{ $fieldId('layanan') }}" class="text-ui-label font-semibold text-text-primary">Layanan</label>
            <select id="{{ $fieldId('layanan') }}" name="layanan" required class="{{ $selectClass }}">
                @foreach ($serviceLabels as $value => $label)
                    <option value="{{ $value }}" @selected($fieldValue('layanan', $closure?->layanan ?? 'grooming') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <x-input
            name="jam"
            :id="$fieldId('jam')"
            label="Jam slot (khusus grooming)"
            type="time"
            :value="$fieldValue('jam', $closure?->jam ? substr($closure->jam, 0, 5) : null)"
            placeholder=""
            :state="$fieldError('jam')"
            :show-helper="true"
            helper="Kosongkan untuk menutup seharian."
        >
            <x-slot:leadingIcon><img src="{{ asset('images/design-system/clock.svg') }}" alt=""></x-slot:leadingIcon>
        </x-input>

        <div class="flex flex-col gap-2">
            <label for="{{ $fieldId('jenis_hewan') }}" class="text-ui-label font-semibold text-text-primary">Jenis kandang (khusus pet hotel)</label>
            <select id="{{ $fieldId('jenis_hewan') }}" name="jenis_hewan" class="{{ $selectClass }}">
                <option value="">Semua kandang</option>
                @foreach (['kucing' => 'Kucing', 'anjing' => 'Anjing'] as $value => $label)
                    <option value="{{ $value }}" @selected($fieldValue('jenis_hewan', $closure?->jenis_hewan) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <x-input
            name="kuota"
            :id="$fieldId('kuota')"
            label="Kuota pengganti"
            type="number"
            :value="$fieldValue('kuota', $closure?->kuota)"
            placeholder="Contoh: 2"
            min="0"
            max="200"
            :state="$fieldError('kuota')"
            :show-helper="true"
            helper="Isi bila slot tetap buka dengan kuota berbeda."
        >
            <x-slot:leadingIcon><img src="{{ asset('images/design-system/paw-print.svg') }}" alt=""></x-slot:leadingIcon>
        </x-input>

        <x-input
            name="alasan"
            :id="$fieldId('alasan')"
            label="Alasan"
            :value="$fieldValue('alasan', $closure?->alasan)"
            placeholder="Contoh: Libur nasional"
            maxlength="150"
            :state="$fieldError('alasan')"
        >
            <x-slot:leadingIcon><img src="{{ asset('images/design-system/clipboard-text.svg') }}" alt=""></x-slot:leadingIcon>
        </x-input>
    </div>

    <label for="{{ $fieldId('tutup') }}" class="inline-flex items-center gap-2 text-dashboard-body text-text-primary">
        <input type="hidden" name="tutup" value="0">
        <input
            id="{{ $fieldId('tutup') }}"
            type="checkbox"
            name="tutup"
            value="1"
            @checked($isClosed)
            class="size-4 rounded-sm border-border-default accent-action-primary"
        >
        Tutup (tidak menerima reservasi)
    </label>

    <div class="flex flex-wrap justify-end gap-3">
        @if ($isEditing)
            <x-button variant="ghost" size="sm" :href="route('admin.jadwal.index', $pageQuery + ['modal' => 'tutup-tanggal'])">Batal</x-button>
        @endif
        <x-button type="submit" size="sm">{{ $isEditing ? 'Simpan perubahan' : 'Tambah penutupan' }}</x-button>
    </div>
</form>
