import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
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
