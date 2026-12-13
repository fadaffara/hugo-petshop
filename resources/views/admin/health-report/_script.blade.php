{{--
    Pelengkap halaman Health Report: pratinjau foto yang baru dipilih. Tanpa JavaScript, foto tetap terkirim.
    Unduhan card sebagai PDF ada di _download-pdf.
--}}
<script>
    (() => {
        const list = document.querySelector('[data-photo-list]');
        const addTile = list?.querySelector('[data-add-photo]');

        if (addTile) {
            const input = addTile.querySelector('input');
            let files = [];

            const render = () => {
                const kept = list.querySelectorAll('[data-saved-photo]:not(:has(input:checked))').length;
                const room = Number(list.dataset.max) - kept;
                files = files.slice(0, Math.max(0, room));

                const transfer = new DataTransfer();
                files.forEach((file) => transfer.items.add(file));
                input.files = transfer.files;

                list.querySelectorAll('[data-new-photo]').forEach((tile) => tile.remove());
                files.forEach((file, index) => {
                    const tile = document.createElement('div');
                    tile.className = 'relative';
                    tile.dataset.newPhoto = '';

                    const image = document.createElement('img');
                    image.className = 'h-[72px] w-24 rounded-md object-cover';
                    image.alt = file.name;
                    image.src = URL.createObjectURL(file);

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'absolute top-1 right-1 inline-flex size-5 items-center justify-center rounded-full bg-bg-inverse text-xs leading-none text-text-inverse';
                    remove.textContent = '×';
                    remove.setAttribute('aria-label', `Batal pilih ${file.name}`);
                    remove.addEventListener('click', () => {
                        files.splice(index, 1);
                        render();
                    });

                    tile.append(image, remove);
                    addTile.before(tile);
                });
                addTile.classList.toggle('hidden', files.length >= room);
            };

            input.addEventListener('change', () => {
                files = [...files, ...input.files];
                render();
            });
            list.addEventListener('change', (event) => {
                if (event.target !== input) {
                    render();
                }
            });
            render();
        }
    })();
</script>
