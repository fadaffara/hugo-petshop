<div
    id="gallery-upload-modal"
    data-gallery-upload-modal
    aria-hidden="true"
    class="fixed inset-0 z-[70] hidden items-center justify-center overflow-y-auto bg-bg-inverse/80 p-4 backdrop-blur-sm sm:p-8"
>
    <button
        type="button"
        data-gallery-upload-backdrop
        aria-label="Tutup upload foto"
        tabindex="-1"
        class="absolute inset-0 size-full cursor-default"
    ></button>

    <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="gallery-upload-heading"
        aria-describedby="gallery-upload-description"
        tabindex="-1"
        data-gallery-upload-dialog
        class="relative z-10 my-auto flex max-h-[calc(100vh-2rem)] w-full max-w-[560px] flex-col gap-5 overflow-y-auto rounded-lg bg-bg-surface p-5 shadow-xl sm:p-6"
    >
        <header class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-pill bg-brand-yellow-100">
                <img src="{{ asset('images/design-system/image-square.svg') }}" alt="" class="shrink-0">
            </span>
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <h2 id="gallery-upload-heading" class="text-dashboard-section-title font-semibold text-text-primary">
                    Upload foto fasilitas
                </h2>
                <p id="gallery-upload-description" class="text-dashboard-body text-text-secondary">
                    Foto tampil di bagian Galeri &amp; Fasilitas landing page.
                </p>
            </div>
            <button
                type="button"
                data-gallery-upload-close
                aria-label="Tutup"
                class="grid size-8 shrink-0 place-items-center rounded-pill transition-colors hover:bg-bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
            >
                <img src="{{ asset('images/admin/gallery-upload/x-close.svg') }}" alt="" class="shrink-0">
            </button>
        </header>

        <form data-gallery-upload-form class="flex flex-col gap-5">
            <label
                data-gallery-upload-dropzone
                for="gallery-upload-files"
                class="flex cursor-pointer flex-col items-center gap-2 rounded-lg border border-dashed border-border-strong bg-bg-subtle px-6 py-7 text-center transition-colors hover:bg-bg-muted"
            >
                <img src="{{ asset('images/admin/gallery-upload/download-simple.svg') }}" alt="" class="shrink-0">
                <span class="text-dashboard-body-strong font-semibold text-text-primary">
                    Seret foto ke sini atau klik untuk pilih file
                </span>
                <span class="text-dashboard-label font-medium text-text-tertiary">
                    JPG / PNG · maks. 2 MB per foto · bisa pilih beberapa foto sekaligus
                </span>
                <input
                    id="gallery-upload-files"
                    type="file"
                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    multiple
                    data-gallery-upload-input
                    class="sr-only"
                >
            </label>

            <div
                data-gallery-upload-error
                role="alert"
                hidden
                class="rounded-md border border-status-cancelled-fg/20 bg-status-cancelled-bg px-3 py-2 text-dashboard-label font-medium text-status-cancelled-fg"
            ></div>

            <section data-gallery-upload-selected aria-labelledby="gallery-upload-selected-title" hidden class="hidden flex-col gap-2">
                <h3 id="gallery-upload-selected-title" class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                    <span data-gallery-upload-file-count>Foto dipilih · 0</span>
                </h3>
                <div data-gallery-upload-file-list class="flex flex-col gap-2"></div>
            </section>

            <div class="flex flex-col gap-2">
                <label for="gallery-upload-title" class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                    Keterangan foto
                </label>
                <label for="gallery-upload-title" class="text-ui-label font-semibold text-text-primary">
                    Judul / keterangan
                </label>
                <div class="flex h-12 items-center gap-3 rounded-md border border-border-default bg-bg-surface px-4 focus-within:border-border-strong">
                    <img src="{{ asset('images/design-system/paw-print.svg') }}" alt="" class="shrink-0">
                    <input
                        id="gallery-upload-title"
                        name="title"
                        type="text"
                        placeholder="Ruang grooming yang bersih dan sejuk"
                        data-gallery-upload-title
                        class="min-w-0 flex-1 bg-transparent text-desktop-body-m text-text-primary outline-none placeholder:text-text-tertiary"
                    >
                </div>
            </div>

            <fieldset class="flex flex-col gap-2">
                <legend class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                    Kategori
                </legend>
                <p class="text-dashboard-label font-medium text-text-tertiary">
                    Menentukan tab tempat foto muncul di landing page
                </p>
                <div role="group" aria-label="Pilih kategori" class="flex flex-wrap gap-2">
                    @foreach (['grooming' => 'Grooming', 'pet-hotel' => 'Pet Hotel', 'toko' => 'Area toko'] as $value => $label)
                        <button
                            type="button"
                            data-gallery-upload-category="{{ $value }}"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            @class([
                                'rounded-pill border px-4 py-2 text-ui-label font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong',
                                'border-transparent bg-bg-inverse text-text-inverse' => $loop->first,
                                'border-border-default bg-bg-surface text-text-primary hover:bg-bg-muted' => ! $loop->first,
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <input type="hidden" name="category" value="grooming" data-gallery-upload-category-value>
            </fieldset>

            <div class="flex items-center gap-3">
                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <label for="gallery-upload-visible" class="text-dashboard-body-strong font-semibold text-text-primary">
                        Tampilkan di landing page
                    </label>
                    <p class="text-dashboard-label font-medium text-text-tertiary">
                        Kalau dimatikan, foto tersimpan tapi tidak tampil
                    </p>
                </div>
                <button
                    id="gallery-upload-visible"
                    type="button"
                    role="switch"
                    aria-label="Tampilkan foto di landing page"
                    aria-checked="true"
                    data-gallery-upload-visible
                    class="inline-flex h-6 w-10 shrink-0 items-center rounded-pill bg-bg-inverse p-1 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                >
                    <span data-switch-thumb class="ml-auto size-4 rounded-full bg-bg-surface shadow-sm"></span>
                </button>
            </div>

            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    data-gallery-upload-cancel
                    class="h-12 rounded-pill border-[1.5px] border-border-strong px-6 text-ui-button font-semibold text-text-primary transition-colors hover:bg-bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="h-12 rounded-pill bg-action-primary px-6 text-ui-button font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                >
                    Upload foto
                </button>
            </div>
        </form>
    </section>
</div>