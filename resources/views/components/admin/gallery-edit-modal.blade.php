<div
    id="gallery-edit-modal"
    data-gallery-edit-modal
    aria-hidden="true"
    class="fixed inset-0 z-[70] hidden items-center justify-center overflow-y-auto bg-bg-inverse/80 p-4 backdrop-blur-sm sm:p-8"
>
    <button
        type="button"
        data-gallery-edit-backdrop
        aria-label="Tutup edit foto"
        tabindex="-1"
        class="absolute inset-0 size-full cursor-default"
    ></button>

    <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="gallery-edit-heading"
        tabindex="-1"
        data-gallery-edit-dialog
        class="relative z-10 my-auto flex max-h-[calc(100vh-2rem)] w-full max-w-[560px] flex-col gap-5 overflow-y-auto rounded-lg bg-bg-surface p-5 shadow-xl sm:p-6"
    >
        <header class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-pill bg-brand-yellow-100">
                <img src="{{ asset('images/design-system/image-square.svg') }}" alt="" class="shrink-0">
            </span>
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <h2 id="gallery-edit-heading" class="text-dashboard-section-title font-semibold text-text-primary">
                    Edit foto fasilitas
                </h2>
                <p class="text-dashboard-body text-text-secondary">
                    Perbarui foto dan informasi fasilitas.
                </p>
            </div>
            <button
                type="button"
                data-gallery-edit-close
                aria-label="Tutup"
                class="grid size-8 shrink-0 place-items-center rounded-pill transition-colors hover:bg-bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
            >
                <img src="{{ asset('images/admin/gallery-upload/x-close.svg') }}" alt="" class="shrink-0">
            </button>
        </header>

        <form data-gallery-edit-form class="flex flex-col gap-5">
            <div class="flex flex-col gap-3">
                <div class="relative h-48 overflow-hidden rounded-md bg-bg-muted">
                    <img data-gallery-edit-preview alt="" hidden class="size-full object-cover">
                    <span data-gallery-edit-preview-fallback class="grid size-full place-items-center text-dashboard-label text-text-tertiary">
                        Foto fasilitas
                    </span>
                </div>
                <label class="inline-flex w-fit cursor-pointer items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 py-2 text-ui-label font-semibold text-text-primary transition-colors hover:bg-bg-muted focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-border-strong">
                    Pilih foto pengganti
                    <input
                        type="file"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        data-gallery-edit-replacement
                        class="sr-only"
                    >
                </label>
                <p class="text-dashboard-label font-medium text-text-tertiary">
                    JPG / PNG · maks. 2 MB
                </p>
                <p
                    data-gallery-edit-error
                    role="alert"
                    hidden
                    class="rounded-md border border-status-cancelled-fg/20 bg-status-cancelled-bg px-3 py-2 text-dashboard-label font-medium text-status-cancelled-fg"
                ></p>
            </div>

            <div class="flex flex-col gap-2">
                <label for="gallery-edit-title" class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                    Keterangan foto
                </label>
                <label for="gallery-edit-title" class="text-ui-label font-semibold text-text-primary">
                    Judul / keterangan
                </label>
                <input
                    id="gallery-edit-title"
                    name="title"
                    type="text"
                    required
                    data-gallery-edit-title
                    class="h-12 rounded-md border border-border-default bg-bg-surface px-4 text-desktop-body-m text-text-primary outline-none placeholder:text-text-tertiary focus:border-border-strong"
                >
            </div>

            <fieldset class="flex flex-col gap-2">
                <legend class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                    Kategori
                </legend>
                <div role="group" aria-label="Pilih kategori" class="flex flex-wrap gap-2">
                    @foreach (['grooming' => 'Grooming', 'pet-hotel' => 'Pet Hotel', 'toko' => 'Area toko'] as $value => $label)
                        <button
                            type="button"
                            data-gallery-edit-category="{{ $value }}"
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
                <input type="hidden" name="category" value="grooming" data-gallery-edit-category-value>
            </fieldset>

            <div class="flex items-center gap-3">
                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <label for="gallery-edit-visible" class="text-dashboard-body-strong font-semibold text-text-primary">
                        Tampilkan di landing page
                    </label>
                    <p class="text-dashboard-label font-medium text-text-tertiary">
                        Kalau dimatikan, foto tersimpan tapi tidak tampil
                    </p>
                </div>
                <button
                    id="gallery-edit-visible"
                    type="button"
                    role="switch"
                    aria-label="Tampilkan foto di landing page"
                    aria-checked="true"
                    data-gallery-edit-visible
                    class="inline-flex h-6 w-10 shrink-0 items-center rounded-pill bg-bg-inverse p-1 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                >
                    <span data-switch-thumb class="ml-auto size-4 rounded-full bg-bg-surface shadow-sm"></span>
                </button>
            </div>

            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    data-gallery-edit-cancel
                    class="h-12 rounded-pill border-[1.5px] border-border-strong px-6 text-ui-button font-semibold text-text-primary transition-colors hover:bg-bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="h-12 rounded-pill bg-action-primary px-6 text-ui-button font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                >
                    Simpan perubahan
                </button>
            </div>
        </form>
    </section>
</div>
