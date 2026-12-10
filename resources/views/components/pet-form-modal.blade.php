@props([
    'open' => false,
    'context' => 'pets', // 'pets' (dari Anabul Saya) atau 'reservation' (dari Buat Reservasi)
])

<div
    id="petFormModal"
    class="fixed inset-0 z-50 {{ $open ? 'flex' : 'hidden' }} items-center justify-center bg-bg-inverse/45 p-4 backdrop-blur-[2px]"
    role="dialog"
    aria-modal="true"
    aria-labelledby="petModalTitle"
    onclick="if (event.target === this) closePetModal();"
>
    <div class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-3xl bg-bg-surface p-6 shadow-xl sm:p-7">
        {{-- Header Modal --}}
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="petModalTitle" class="font-display text-dashboard-section-title font-bold text-text-primary">
                    Tambah anabul
                </h2>
                <p id="petModalSubtitle" class="mt-0.5 text-dashboard-label text-text-secondary">
                    {{ $context === 'reservation'
                        ? 'Tersimpan ke Anabul Saya dan langsung terpilih di reservasi ini.'
                        : 'Data anabul dipakai otomatis setiap kamu buat reservasi.' }}
                </p>
            </div>

            <button
                type="button"
                onclick="closePetModal()"
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-pill text-text-secondary transition hover:bg-bg-subtle hover:text-text-primary"
                aria-label="Tutup modal"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Form Tambah / Edit Anabul --}}
        <form id="petModalForm" method="POST" action="{{ route('anabul.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="petFormMethod" value="POST">
            <input type="hidden" name="species" id="petSpeciesInput" value="Kucing">
            <input type="hidden" name="gender" id="petGenderInput" value="Jantan">

            {{-- Baris 1: Upload Foto Bulat + Nama Anabul --}}
            <div class="flex items-center gap-4">
                <label
                    for="petPhotoInput"
                    class="group relative flex h-20 w-20 shrink-0 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-pill border border-dashed border-border-strong bg-bg-subtle/70 text-center transition hover:bg-bg-subtle"
                >
                    <img id="petPhotoPreview" src="" alt="Preview foto anabul" class="hidden h-full w-full object-cover">
                    <div id="petPhotoPlaceholder" class="flex flex-col items-center justify-center px-2">
                        <svg class="h-4 w-4 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        <span class="mt-1 text-[10px] font-medium leading-tight text-text-secondary">
                            Foto (opsional)
                        </span>
                    </div>
                    <input
                        id="petPhotoInput"
                        type="file"
                        name="photo"
                        accept="image/*"
                        class="hidden"
                        onchange="previewPetPhoto(this)"
                    >
                </label>

                <div class="flex-1">
                    <label for="petNameInput" class="block text-dashboard-label font-semibold text-text-primary">
                        Nama anabul
                    </label>
                    <div class="mt-1.5 flex h-11 items-center gap-2.5 rounded-xl border border-border-default bg-bg-surface px-3.5 transition focus-within:border-border-strong">
                        <svg class="h-4 w-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19v-8.5Z" />
                            <circle cx="12" cy="13.5" r="2" />
                        </svg>
                        <input
                            id="petNameInput"
                            name="name"
                            type="text"
                            placeholder="Contoh: Momo"
                            class="w-full bg-transparent text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none"
                            required
                        >
                    </div>
                </div>
            </div>

            {{-- Baris 2: Pill Toggle Jenis & Jenis Kelamin --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <span class="block text-dashboard-label font-semibold text-text-primary">Jenis</span>
                    <div class="mt-1.5 flex items-center gap-2">
                        <button
                            type="button"
                            data-species-btn="Anjing"
                            onclick="selectPetSpecies('Anjing')"
                            class="inline-flex h-9 items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                        >
                            Anjing
                        </button>
                        <button
                            type="button"
                            data-species-btn="Kucing"
                            onclick="selectPetSpecies('Kucing')"
                            class="inline-flex h-9 items-center justify-center rounded-pill border border-bg-inverse bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse transition"
                        >
                            Kucing
                        </button>
                    </div>
                </div>

                <div>
                    <span class="block text-dashboard-label font-semibold text-text-primary">Jenis kelamin</span>
                    <div class="mt-1.5 flex items-center gap-2">
                        <button
                            type="button"
                            data-gender-btn="Jantan"
                            onclick="selectPetGender('Jantan')"
                            class="inline-flex h-9 items-center justify-center rounded-pill border border-bg-inverse bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse transition"
                        >
                            Jantan
                        </button>
                        <button
                            type="button"
                            data-gender-btn="Betina"
                            onclick="selectPetGender('Betina')"
                            class="inline-flex h-9 items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                        >
                            Betina
                        </button>
                    </div>
                </div>
            </div>

            {{-- Baris 3: Ras / breed, Umur, Berat (kg) --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label for="petBreedInput" class="block text-dashboard-label font-semibold text-text-primary">
                        Ras / breed
                    </label>
                    <div class="mt-1.5 flex h-11 items-center gap-2 rounded-xl border border-border-default bg-bg-surface px-3 transition focus-within:border-border-strong">
                        <img src="{{ asset('images/design-system/paw-print.svg') }}" alt="" class="h-4 w-4 shrink-0 opacity-60">
                        <input
                            id="petBreedInput"
                            name="breed"
                            type="text"
                            placeholder="Contoh: Persia"
                            class="w-full min-w-0 bg-transparent text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label for="petAgeInput" class="block text-dashboard-label font-semibold text-text-primary">
                        Umur
                    </label>
                    <div class="mt-1.5 flex h-11 items-center gap-2 rounded-xl border border-border-default bg-bg-surface px-3 transition focus-within:border-border-strong">
                        <img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt="" class="h-4 w-4 shrink-0 opacity-60">
                        <input
                            id="petAgeInput"
                            name="age"
                            type="text"
                            placeholder="Contoh: 2 tahun"
                            class="w-full min-w-0 bg-transparent text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label for="petWeightInput" class="block text-dashboard-label font-semibold text-text-primary">
                        Berat (kg)
                    </label>
                    <div class="mt-1.5 flex h-11 items-center gap-2 rounded-xl border border-border-default bg-bg-surface px-3 transition focus-within:border-border-strong">
                        <img src="{{ asset('images/design-system/tag.svg') }}" alt="" class="h-4 w-4 shrink-0 opacity-60">
                        <input
                            id="petWeightInput"
                            name="weight"
                            type="text"
                            placeholder="Contoh: 3,8"
                            class="w-full min-w-0 bg-transparent text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none"
                        >
                    </div>
                </div>
            </div>

            {{-- Baris 4: Catatan Pemilik (Opsional) --}}
            <div>
                <label for="petNotesInput" class="block text-dashboard-label font-semibold text-text-primary">
                    Catatan pemilik (opsional)
                </label>
                <div class="mt-1.5 flex h-11 items-center gap-2.5 rounded-xl border border-border-default bg-bg-surface px-3.5 transition focus-within:border-border-strong">
                    <img src="{{ asset('images/design-system/clipboard-text.svg') }}" alt="" class="h-4 w-4 shrink-0 opacity-60">
                    <input
                        id="petNotesInput"
                        name="notes"
                        type="text"
                        placeholder="Contoh: alergi sampo, takut suara keras"
                        class="w-full bg-transparent text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none"
                    >
                </div>
            </div>

            {{-- Info Banner Ketentuan Ukuran Pet Hotel --}}
            <div class="flex items-start gap-2.5 rounded-xl bg-bg-subtle px-3.5 py-3 text-ui-caption text-text-secondary">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 11v5M12 8h.01" />
                </svg>
                <p>
                    Berat menentukan ukuran &amp; harga Pet Hotel anjing (Small &lt; 4 kg &middot; Medium 4&ndash;10 kg &middot; Large &gt; 10 kg).
                </p>
            </div>

            {{-- Tombol Footer Modal --}}
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    onclick="closePetModal()"
                    class="inline-flex h-10 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-5 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                >
                    Batal
                </button>

                <x-button
                    type="submit"
                    variant="primary"
                    content-class="inline-flex items-center justify-center gap-2 whitespace-nowrap"
                >
                    <span id="petModalSubmitLabel">
                        {{ $context === 'reservation' ? 'Simpan & pilih' : 'Simpan anabul' }}
                    </span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5" />
                    </svg>
                </x-button>
            </div>
        </form>
    </div>
</div>

<script>
    function selectPetSpecies(species) {
        document.getElementById('petSpeciesInput').value = species;
        document.querySelectorAll('[data-species-btn]').forEach((btn) => {
            const active = btn.dataset.speciesBtn === species;
            btn.className = active
                ? 'inline-flex h-9 items-center justify-center rounded-pill border border-bg-inverse bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse transition'
                : 'inline-flex h-9 items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle';
        });
    }

    function selectPetGender(gender) {
        document.getElementById('petGenderInput').value = gender;
        document.querySelectorAll('[data-gender-btn]').forEach((btn) => {
            const active = btn.dataset.genderBtn === gender;
            btn.className = active
                ? 'inline-flex h-9 items-center justify-center rounded-pill border border-bg-inverse bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse transition'
                : 'inline-flex h-9 items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle';
        });
    }

    function previewPetPhoto(input) {
        const preview = document.getElementById('petPhotoPreview');
        const placeholder = document.getElementById('petPhotoPlaceholder');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function openCreatePetModal() {
        const modal = document.getElementById('petFormModal');
        const form = document.getElementById('petModalForm');

        document.getElementById('petModalTitle').textContent = 'Tambah anabul';
        document.getElementById('petModalSubmitLabel').textContent = '{{ $context === 'reservation' ? 'Simpan & pilih' : 'Simpan anabul' }}';
        form.action = '{{route('anabul.store') }}';
        document.getElementById('petFormMethod').value = 'POST';

        document.getElementById('petNameInput').value = '';
        document.getElementById('petBreedInput').value = '';
        document.getElementById('petAgeInput').value = '';
        document.getElementById('petWeightInput').value = '';
        document.getElementById('petNotesInput').value = '';

        document.getElementById('petPhotoPreview').classList.add('hidden');
        document.getElementById('petPhotoPlaceholder').classList.remove('hidden');

        selectPetSpecies('Kucing');
        selectPetGender('Jantan');

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function openEditPetModal(pet) {
        const modal = document.getElementById('petFormModal');
        const form = document.getElementById('petModalForm');

        document.getElementById('petModalTitle').textContent = 'Edit anabul';
        document.getElementById('petModalSubmitLabel').textContent = 'Simpan perubahan';
        form.action = '/anabul/' + pet.id;
        document.getElementById('petFormMethod').value = 'PUT';

        document.getElementById('petNameInput').value = pet.name || '';
        document.getElementById('petBreedInput').value = pet.breed || '';
        document.getElementById('petAgeInput').value = pet.age || '';
        document.getElementById('petWeightInput').value = (pet.weight || '').replace(/\s*kg$/i, '');
        document.getElementById('petNotesInput').value = pet.notes || '';

        selectPetSpecies(pet.species || 'Kucing');
        selectPetGender(pet.gender || 'Jantan');

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closePetModal() {
        const modal = document.getElementById('petFormModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closePetModal();
        }
    });
</script>