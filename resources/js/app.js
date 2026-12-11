import './bootstrap';
import Alpine from 'alpinejs';
import { enhanceResizeInputs, shrinkImage } from './images';

window.Alpine = Alpine;

// Editor tulisan bergaya pengolah kata. Instans editor disimpan di luar data Alpine (bukan reaktif).
Alpine.data('richEditor', (uploadUrl) => {
    let editor = null;
    return {
        ready: false,
        state: {},
        words: 0,
        dialog: null,          // 'link' | 'video' | 'image' | null
        linkUrl: '',
        videoUrl: '',
        imageAlt: '',
        uploading: false,
        error: '',
        async init() {
            const { createEditor } = await import('./editor');
            const field = this.$refs.input;
            editor = createEditor({
                element: this.$refs.editor,
                content: field.value,
                placeholder: 'Ceritakan apa, siapa, kapan, dan di mana…',
                onUpdate: (ed, selectionOnly = false) => {
                    if (!selectionOnly) field.value = ed.isEmpty ? '' : ed.getHTML();
                    this.refresh(ed);
                },
            });
            this.refresh(editor);
            this.ready = true;
        },
        destroy() { editor?.destroy(); },
        refresh(ed) {
            const a = (name, attrs) => ed.isActive(name, attrs);
            this.state = {
                bold: a('bold'), italic: a('italic'), underline: a('underline'), strike: a('strike'), highlight: a('highlight'),
                h2: a('heading', { level: 2 }), h3: a('heading', { level: 3 }), h4: a('heading', { level: 4 }),
                bullet: a('bulletList'), ordered: a('orderedList'), quote: a('blockquote'), link: a('link'),
                left: ed.isActive({ textAlign: 'left' }), center: ed.isActive({ textAlign: 'center' }),
                right: ed.isActive({ textAlign: 'right' }), justify: ed.isActive({ textAlign: 'justify' }),
                table: a('table'), canUndo: ed.can().undo(), canRedo: ed.can().redo(),
                block: a('heading', { level: 2 }) ? 'h2' : a('heading', { level: 3 }) ? 'h3' : a('heading', { level: 4 }) ? 'h4' : 'p',
            };
            this.words = ed.storage.characterCount?.words() ?? 0;
        },
        run(fn) { fn(editor.chain().focus()).run(); },
        setBlock(value) {
            this.run((c) => (value === 'p' ? c.setParagraph() : c.setHeading({ level: Number(value.slice(1)) })));
        },
        openLink() {
            this.linkUrl = editor.getAttributes('link').href ?? '';
            this.error = '';
            this.dialog = 'link';
            this.$nextTick(() => this.$refs.linkInput?.focus());
        },
        saveLink() {
            let url = this.linkUrl.trim();
            if (url === '') { this.run((c) => c.extendMarkRange('link').unsetLink()); this.dialog = null; return; }
            if (/^[\w.-]+\.[a-z]{2,}(\/.*)?$/i.test(url)) url = 'https://' + url;
            if (/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(url)) url = 'mailto:' + url;
            if (!/^(https?:\/\/|mailto:|tel:|\/(?!\/))/i.test(url)) { this.error = 'Tulis alamat lengkap, misalnya https://kemendikdasmen.go.id'; return; }
            const { empty } = editor.state.selection;
            if (empty && !editor.isActive('link')) {
                this.run((c) => c.insertContent({ type: 'text', text: url.replace(/^(https?:\/\/|mailto:|tel:)/, ''), marks: [{ type: 'link', attrs: { href: url } }] }));
            } else {
                this.run((c) => c.extendMarkRange('link').setLink({ href: url }));
            }
            this.dialog = null;
        },
        saveVideo() {
            const ok = editor.chain().focus().setYoutubeVideo({ src: this.videoUrl.trim() }).run();
            if (!ok) { this.error = 'Tautan YouTube tidak dikenali. Salin alamat dari tombol Bagikan di YouTube.'; return; }
            this.videoUrl = '';
            this.dialog = null;
        },
        async uploadImage(event) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file) return;
            this.uploading = true;
            this.error = '';
            try {
                const body = new FormData();
                body.append('image', await shrinkImage(file));
                const res = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' },
                    body,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.errors?.image?.[0] ?? data.message ?? (res.status === 413 ? 'Gambar terlalu besar.' : 'Gagal mengunggah gambar.'));
                this.run((c) => c.setImage({ src: data.url, alt: this.imageAlt.trim() }));
                this.imageAlt = '';
                this.dialog = null;
            } catch (e) {
                this.error = e.message;
            }
            this.uploading = false;
        },
        insertTable() { this.run((c) => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true })); },
    };
});

// Pratinjau foto yang baru dipilih sebelum diunggah.
Alpine.data('photoPicker', () => ({
    files: [],
    pick(event) {
        this.files.forEach((f) => URL.revokeObjectURL(f.url));
        this.files = [...event.target.files].map((file) => ({ name: file.name, url: URL.createObjectURL(file), big: file.size > 12 * 1024 * 1024 }));
    },
}));

// Unggahan galeri: foto diperkecil lalu dikirim satu per satu dengan progres.
Alpine.data('albumUploader', (url, initialItems, max) => ({
    items: initialItems,
    queue: [],
    max,
    dragging: false,
    get busy() { return this.queue.some((q) => q.state === 'waiting' || q.state === 'uploading'); },
    get failed() { return this.queue.filter((q) => q.state === 'error').length; },
    add(fileList) {
        const room = this.max - this.items.length - this.queue.filter((q) => q.state !== 'error').length;
        [...fileList].filter((f) => f.type.startsWith('image/')).slice(0, Math.max(0, room)).forEach((file) => {
            this.queue.push({ key: Math.random().toString(36).slice(2), name: file.name, file, progress: 0, state: 'waiting', message: '', preview: URL.createObjectURL(file) });
        });
        this.run();
    },
    async run() {
        if (this.running) return;
        this.running = true;
        // Dua unggahan bersamaan: cukup cepat, tetap ringan untuk hosting bersama.
        const worker = async () => {
            let job;
            while ((job = this.queue.find((q) => q.state === 'waiting'))) {
                job.state = 'uploading';
                await this.send(job);
            }
        };
        await Promise.all([worker(), worker()]);
        this.running = false;
        if (this.queue.length && !this.failed) {
            setTimeout(() => { this.queue = this.queue.filter((q) => q.state !== 'done'); }, 1200);
        }
    },
    async send(job) {
        const file = await shrinkImage(job.file);
        const body = new FormData();
        body.append('photo', file);
        await new Promise((resolve) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', url);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=csrf-token]')?.content ?? '');
            xhr.upload.onprogress = (e) => { if (e.lengthComputable) job.progress = Math.round((e.loaded / e.total) * 100); };
            xhr.onload = () => {
                let data = {};
                try { data = JSON.parse(xhr.responseText); } catch {}
                if (xhr.status === 201) {
                    job.state = 'done';
                    this.items.push({ ...data, removed: false });
                } else {
                    job.state = 'error';
                    job.message = data.errors?.photo?.[0] ?? data.message ?? (xhr.status === 413 ? 'Foto terlalu besar.' : 'Gagal diunggah.');
                }
                resolve();
            };
            xhr.onerror = () => { job.state = 'error'; job.message = 'Koneksi terputus.'; resolve(); };
            xhr.send(body);
        });
    },
    retry() {
        this.queue.filter((q) => q.state === 'error').forEach((q) => { q.state = 'waiting'; q.progress = 0; q.message = ''; });
        this.run();
    },
    move(i, d) {
        const j = i + d;
        if (j < 0 || j >= this.items.length) return;
        [this.items[i], this.items[j]] = [this.items[j], this.items[i]];
    },
}));

// Editor halaman berbasis blok. Isi dikirim sebagai JSON dan dibersihkan ulang di server.
Alpine.data('pageBuilder', (initial, blanks, uploadUrl) => ({
    blocks: (initial || []).map((b) => ({ ...b, key: b.id || Math.random().toString(36).slice(2) })),
    adding: false,
    busy: 0,
    error: '',
    uid() { return Math.random().toString(36).slice(2, 12); },
    add(type, at = null) {
        const block = { id: this.uid(), key: this.uid(), type, data: JSON.parse(JSON.stringify(blanks[type])) };
        at === null ? this.blocks.push(block) : this.blocks.splice(at + 1, 0, block);
        this.adding = false;
        this.$nextTick(() => document.getElementById('blk-' + block.key)?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
    },
    move(i, d) {
        const j = i + d;
        if (j < 0 || j >= this.blocks.length) return;
        [this.blocks[i], this.blocks[j]] = [this.blocks[j], this.blocks[i]];
    },
    moveItem(list, i, d) {
        const j = i + d;
        if (j < 0 || j >= list.length) return;
        [list[i], list[j]] = [list[j], list[i]];
    },
    serialized() {
        return JSON.stringify(this.blocks.map(({ id, type, data }) => ({ id, type, data })));
    },
    async send(file, kind) {
        const body = new FormData();
        body.append('kind', kind);
        body.append('file', kind === 'image' ? await shrinkImage(file) : file);
        const res = await fetch(uploadUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' },
            body,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.errors?.file?.[0] ?? data.message ?? (res.status === 413 ? 'Berkas terlalu besar.' : 'Gagal mengunggah.'));
        return data;
    },
    async uploadImage(block, event) {
        const file = event.target.files[0];
        event.target.value = '';
        if (!file) return;
        this.busy++;
        this.error = '';
        try {
            const data = await this.send(file, 'image');
            block.data.path = data.path;
            block.data.url = data.url;
        } catch (e) {
            this.error = e.message;
        } finally {
            this.busy--;
        }
    },
    async uploadFiles(block, event) {
        const files = [...event.target.files];
        event.target.value = '';
        for (const file of files) {
            this.busy++;
            this.error = '';
            try {
                const data = await this.send(file, 'file');
                block.data.items.push({ label: data.label, path: data.path, size: data.size, url: data.url });
            } catch (e) {
                this.error = file.name + ': ' + e.message;
            } finally {
                this.busy--;
            }
        }
    },
}));

enhanceResizeInputs();
Alpine.start();

// Animasi muncul saat di-scroll dan angka yang berhitung naik.
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function countUp(el) {
    const target = Number(el.dataset.count);
    if (!Number.isFinite(target) || reduceMotion) return;
    const fmt = new Intl.NumberFormat('id-ID');
    const start = performance.now();
    const duration = 1200;
    const tick = (now) => {
        const p = Math.min(1, (now - start) / duration);
        el.textContent = fmt.format(Math.round(target * (1 - Math.pow(1 - p, 3))));
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
}

// Pecah judul menjadi kata agar bisa muncul bergantian. Teks tetap utuh untuk pembaca layar.
function splitWords(el) {
    let i = 0;
    const wrap = (child, block = false) => {
        const outer = document.createElement('span');
        outer.className = block ? 'w w-block' : 'w';
        const inner = document.createElement('span');
        inner.style.setProperty('--i', i++);
        outer.append(inner);
        inner.append(child);
        return outer;
    };
    const walk = (node) => {
        [...node.childNodes].forEach((n) => {
            if (n.nodeType === Node.TEXT_NODE) {
                const frag = document.createDocumentFragment();
                n.textContent.split(/(\s+)/).forEach((part) => {
                    if (!part) return;
                    frag.append(/^\s+$/.test(part) ? ' ' : wrap(document.createTextNode(part)));
                });
                n.replaceWith(frag);
            } else if (n.nodeType === Node.ELEMENT_NODE) {
                if (n.hasAttribute('data-split-unit')) {
                    const block = getComputedStyle(n).display === 'block';
                    const placeholder = document.createComment('');
                    n.replaceWith(placeholder);
                    placeholder.replaceWith(wrap(n, block));
                } else {
                    walk(n);
                }
            }
        });
    };
    walk(el);
    el.classList.add('is-split');
}

if (!reduceMotion) {
    document.querySelectorAll('h2.display').forEach((h) => h.setAttribute('data-split', ''));
    document.querySelectorAll('[data-split]').forEach(splitWords);
}

if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-in');
            if (entry.target.dataset.count) countUp(entry.target);
            io.unobserve(entry.target);
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('[data-reveal], [data-count], [data-split], .rule, .grow-line').forEach((el) => io.observe(el));
} else {
    document.querySelectorAll('[data-reveal], [data-split], .rule, .grow-line').forEach((el) => el.classList.add('is-in'));
}

// Sorotan cahaya pada blok bento mengikuti posisi kursor.
if (!reduceMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    document.querySelectorAll('.tile-navy, .tile-light, .tile-soft, .tile-gold').forEach((tile) => {
        tile.addEventListener('pointermove', (e) => {
            const r = tile.getBoundingClientRect();
            tile.style.setProperty('--mx', `${e.clientX - r.left}px`);
            tile.style.setProperty('--my', `${e.clientY - r.top}px`);
        });
    });
}

// Parallax ringan untuk logo di hero.
const parallax = [...document.querySelectorAll('[data-parallax]')];
if (!reduceMotion && parallax.length) {
    let ticking = false;
    const update = () => {
        parallax.forEach((el) => {
            el.style.transform = `translate3d(0, ${window.scrollY * Number(el.dataset.parallax)}px, 0)`;
        });
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) { requestAnimationFrame(update); ticking = true; }
    }, { passive: true });
}

// Statistik klik: tautan keluar, unduhan berkas, telepon, WhatsApp, email, dan tombol bertanda data-track-label.
(() => {
    const endpoint = document.body?.dataset.track;
    if (!endpoint || !navigator.sendBeacon) return;
    const fileExt = /\.(pdf|docx?|xlsx?|pptx?|zip|rar|jpe?g|png)(\?|$)/i;
    document.addEventListener('click', (event) => {
        const link = event.target.closest?.('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        let kind = null;
        if (href.startsWith('tel:')) kind = 'telepon';
        else if (href.startsWith('mailto:')) kind = 'email';
        else if (/^https:\/\/(wa\.me|api\.whatsapp\.com)\//.test(href)) kind = 'whatsapp';
        else if (fileExt.test(link.pathname || '') || link.hasAttribute('download')) kind = 'unduhan';
        else if (link.host && link.host !== location.host) kind = 'keluar';
        else if (link.dataset.trackLabel) kind = 'tombol';
        if (!kind) return;
        const body = new FormData();
        body.append('kind', kind);
        body.append('target', link.href || href);
        body.append('label', (link.dataset.trackLabel || link.textContent || '').trim().slice(0, 200));
        body.append('page', location.pathname);
        navigator.sendBeacon(endpoint, body);
    }, { capture: true });
})();
