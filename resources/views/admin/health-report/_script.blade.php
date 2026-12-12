{{--
    Pelengkap halaman Health Report: pratinjau foto yang baru dipilih dan unduhan card sebagai PNG.
    Tanpa JavaScript, foto tetap terkirim dan card terunduh sebagai berkas HTML.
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

        const toDataUrl = async (url) => {
            const blob = await (await fetch(url)).blob();

            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = reject;
                reader.readAsDataURL(blob);
            });
        };

        // Font dari internet tidak terbaca di dalam gambar, jadi isinya ikut disematkan.
        const embedFonts = async (stylesheets) => {
            const styles = await Promise.all(stylesheets.map(async (url) => (await fetch(url)).text()));
            let css = styles.join('\n');
            const urls = [...new Set([...css.matchAll(/url\(['"]?([^'")]+)['"]?\)/g)].map((match) => match[1]))];

            for (const url of urls.filter((item) => ! item.startsWith('data:'))) {
                css = css.replaceAll(url, await toDataUrl(new URL(url, 'https://api.fontshare.com').href));
            }

            return css;
        };

        const cardToPng = async (pageUrl) => {
            const page = new DOMParser().parseFromString(await (await fetch(pageUrl)).text(), 'text/html');
            const holder = document.createElement('div');
            holder.style.cssText = 'position: fixed; left: -9999px; top: 0; width: 420px;';
            const style = document.createElement('style');
            style.textContent = await embedFonts([...page.querySelectorAll('link[rel="stylesheet"]')].map((link) => link.href));
            holder.append(style, ...page.querySelectorAll('[data-healthy-report-style], [data-healthy-report-card]'));
            document.body.append(holder);

            try {
                await document.fonts.ready;
                const card = holder.querySelector('[data-healthy-report-card]');
                const [width, height] = [card.offsetWidth, Math.floor(card.getBoundingClientRect().height)];
                const content = new XMLSerializer().serializeToString(holder).replace(/left: -9999px/, 'left: 0');
                const image = new Image();
                image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><foreignObject width="100%" height="100%">${content}</foreignObject></svg>`);
                await image.decode();

                const scale = 3;
                const canvas = document.createElement('canvas');
                canvas.width = width * scale;
                canvas.height = height * scale;
                const context = canvas.getContext('2d');
                context.scale(scale, scale);
                context.drawImage(image, 0, 0, width, height);

                return canvas.toDataURL('image/png');
            } finally {
                holder.remove();
            }
        };

        document.querySelectorAll('[data-download-png]').forEach((link) => {
            link.addEventListener('click', async (event) => {
                event.preventDefault();

                if (link.getAttribute('aria-busy') === 'true') {
                    return;
                }

                link.setAttribute('aria-busy', 'true');
                link.classList.add('opacity-50');

                try {
                    const download = document.createElement('a');
                    download.href = await cardToPng(link.href);
                    download.download = link.dataset.downloadPng;
                    download.click();
                } catch (error) {
                    console.error(error);
                    window.location.href = link.href;
                } finally {
                    link.removeAttribute('aria-busy');
                    link.classList.remove('opacity-50');
                }
            });
        });
    })();
</script>
