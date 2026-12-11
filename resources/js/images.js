// Memperkecil foto di browser sebelum diunggah: foto HP 4–8 MB menjadi ±0,5 MB,
// jadi unggahan cepat lewat data seluler dan tidak tertolak batas ukuran hosting.
// Server tetap memproses ulang setiap gambar; ini hanya penghemat kuota & waktu.
export async function shrinkImage(file, max = 2048, quality = 0.86) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || typeof createImageBitmap !== 'function') return file;
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, max / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size < 1.5 * 1024 * 1024) {
            bitmap.close?.();
            return file;
        }
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff'; // PNG transparan diberi latar putih karena disimpan sebagai JPG
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (!blob || blob.size >= file.size) return file;
        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
    } catch {
        return file;
    }
}

// <input type="file" data-resize> di formulir biasa: berkas diganti versi kecil sebelum dikirim.
// Formulir menunggu sampai semua foto siap, lalu terkirim otomatis.
export function enhanceResizeInputs() {
    document.addEventListener('change', async (event) => {
        const input = event.target;
        if (!event.isTrusted || !(input instanceof HTMLInputElement) || input.type !== 'file' || !input.hasAttribute('data-resize')) return;
        if (typeof DataTransfer !== 'function' || !input.files?.length) return;

        const form = input.form;
        form && (form.dataset.resizing = String(Number(form.dataset.resizing || 0) + 1));
        try {
            const files = await Promise.all([...input.files].map((f) => shrinkImage(f, Number(input.dataset.resize) || 2048)));
            const dt = new DataTransfer();
            files.forEach((f) => dt.items.add(f));
            input.files = dt.files;
        } finally {
            if (form) {
                form.dataset.resizing = String(Math.max(0, Number(form.dataset.resizing) - 1));
                if (form.dataset.resizing === '0' && form._pendingSubmitter !== undefined) {
                    const submitter = form._pendingSubmitter;
                    delete form._pendingSubmitter;
                    form.requestSubmit(submitter || undefined);
                }
            }
        }
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement && Number(form.dataset.resizing || 0) > 0) {
            event.preventDefault();
            form._pendingSubmitter = event.submitter ?? null;
            const note = form.querySelector('[data-resize-note]');
            if (note) note.hidden = false;
        }
    }, true);
}
