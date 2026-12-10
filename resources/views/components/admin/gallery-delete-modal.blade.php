<div
    id="gallery-delete-modal"
    data-gallery-delete-modal
    aria-hidden="true"
    class="fixed inset-0 z-[70] hidden items-center justify-center overflow-y-auto bg-bg-inverse/80 p-4 backdrop-blur-sm sm:p-8"
>
    <button
        type="button"
        data-gallery-delete-backdrop
        aria-label="Tutup konfirmasi hapus foto"
        tabindex="-1"
        class="absolute inset-0 size-full cursor-default"
    ></button>

    <section
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="gallery-delete-heading"
        aria-describedby="gallery-delete-description"
        tabindex="-1"
        data-gallery-delete-dialog
        class="relative z-10 my-auto flex w-full max-w-[440px] flex-col gap-5 rounded-lg bg-bg-surface p-5 shadow-xl sm:p-6"
    >
        <header class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-pill bg-status-cancelled-bg text-status-cancelled-fg">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-5">
                    <path d="M3 6h18"></path>
                    <path d="M8 6V4h8v2"></path>
                    <path d="m19 6-1 14H6L5 6"></path>
                    <path d="M10 11v5M14 11v5"></path>
                </svg>
            </span>
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <h2 id="gallery-delete-heading" class="text-dashboard-section-title font-semibold text-text-primary">
                    Hapus foto fasilitas?
                </h2>
                <p id="gallery-delete-description" class="text-dashboard-body text-text-secondary">
                    Foto <span data-gallery-delete-title class="font-semibold text-text-primary"></span> akan dihapus dari galeri.
                </p>
            </div>
            <button
                type="button"
                data-gallery-delete-close
                aria-label="Tutup"
                class="grid size-8 shrink-0 place-items-center rounded-pill transition-colors hover:bg-bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
            >
                <img src="{{ asset('images/admin/gallery-upload/x-close.svg') }}" alt="" class="shrink-0">
            </button>
        </header>

        <div class="flex justify-end gap-2">
            <button
                type="button"
                data-gallery-delete-cancel
                class="h-12 rounded-pill border-[1.5px] border-border-strong px-6 text-ui-button font-semibold text-text-primary transition-colors hover:bg-bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
            >
                Batal
            </button>
            <button
                type="button"
                data-gallery-delete-confirm
                class="h-12 rounded-pill bg-status-cancelled-fg px-6 text-ui-button font-semibold text-text-inverse transition-colors hover:bg-status-cancelled-fg/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
            >
                Hapus foto
            </button>
        </div>
    </section>
</div>
