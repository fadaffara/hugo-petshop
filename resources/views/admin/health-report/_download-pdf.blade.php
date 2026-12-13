{{--
    Pelengkap tombol "Unduh PDF" Healthy Report Card (admin & pelanggan), JavaScript polos.
    Card dari route unduhan digambar ke kanvas lalu dibungkus jadi PDF satu halaman A4 di browser,
    supaya bentuknya sama persis dengan pratinjau. Tanpa JavaScript, berkas HTML card yang terunduh.
    Tombol: <a href="{route unduh card}" data-download-pdf="nama-berkas.pdf">.
--}}
<script>
    (() => {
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

        const cardToCanvas = async (pageUrl) => {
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
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.scale(scale, scale);
                context.drawImage(image, 0, 0, width, height);

                return canvas;
            } finally {
                holder.remove();
            }
        };

        // PDF satu halaman A4 berisi gambar JPEG card, di tengah dengan margin 40 pt.
        const canvasToPdf = (canvas) => {
            const jpeg = Uint8Array.from(atob(canvas.toDataURL('image/jpeg', 0.92).split(',')[1]), (char) => char.charCodeAt(0));
            const [pageWidth, pageHeight, margin] = [595.28, 841.89, 40];
            const fit = Math.min((pageWidth - margin * 2) / canvas.width, (pageHeight - margin * 2) / canvas.height);
            const [drawWidth, drawHeight] = [canvas.width * fit, canvas.height * fit];
            const [left, bottom] = [(pageWidth - drawWidth) / 2, pageHeight - margin - drawHeight];
            const drawing = `q ${drawWidth.toFixed(2)} 0 0 ${drawHeight.toFixed(2)} ${left.toFixed(2)} ${bottom.toFixed(2)} cm /Card Do Q`;

            const encoder = new TextEncoder();
            const parts = [];
            const offsets = [];
            let length = 0;
            const push = (chunk) => {
                const bytes = typeof chunk === 'string' ? encoder.encode(chunk) : chunk;
                parts.push(bytes);
                length += bytes.length;
            };
            const object = (number, ...chunks) => {
                offsets[number] = length;
                push(`${number} 0 obj\n`);
                chunks.forEach(push);
                push('\nendobj\n');
            };

            push('%PDF-1.4\n');
            object(1, '<< /Type /Catalog /Pages 2 0 R >>');
            object(2, '<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
            object(3, `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${pageWidth} ${pageHeight}] /Resources << /XObject << /Card 4 0 R >> >> /Contents 5 0 R >>`);
            object(4, `<< /Type /XObject /Subtype /Image /Width ${canvas.width} /Height ${canvas.height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${jpeg.length} >>\nstream\n`, jpeg, '\nendstream');
            object(5, `<< /Length ${drawing.length} >>\nstream\n${drawing}\nendstream`);

            const xref = length;
            push(`xref\n0 6\n0000000000 65535 f \n${offsets.slice(1).map((offset) => `${String(offset).padStart(10, '0')} 00000 n \n`).join('')}`);
            push(`trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`);

            return new Blob(parts, { type: 'application/pdf' });
        };

        document.querySelectorAll('[data-download-pdf]').forEach((link) => {
            link.addEventListener('click', async (event) => {
                event.preventDefault();

                if (link.getAttribute('aria-busy') === 'true') {
                    return;
                }

                link.setAttribute('aria-busy', 'true');
                link.classList.add('opacity-50');

                try {
                    const url = URL.createObjectURL(canvasToPdf(await cardToCanvas(link.href)));
                    const download = document.createElement('a');
                    download.href = url;
                    download.download = link.dataset.downloadPdf;
                    download.click();
                    setTimeout(() => URL.revokeObjectURL(url), 1000);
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
