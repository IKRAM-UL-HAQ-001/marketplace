import '../css/app.css';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const csrf = () => $('meta[name="csrf-token"]')?.content ?? '';
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Header shadow once the page scrolls ------------------------------------ */
const top = $('[data-top]');
if (top) {
    const onScroll = () => top.classList.toggle('is-scrolled', scrollY > 6);
    onScroll();
    addEventListener('scroll', onScroll, { passive: true });
}

/* Reveal-on-scroll (progressive: content is visible without JS) ---------- */
if (!reduceMotion && 'IntersectionObserver' in window) {
    const targets = $$('.versus__list li, .track li, .cat, .safe__list li, .phone, .about__why-grid > div, .about__principles li, .faq details, .sellers__viz, .safety__col');
    const io = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('in');
                io.unobserve(entry.target);
            }
        }
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    targets.forEach((el, i) => {
        el.setAttribute('data-r', '');
        el.style.setProperty('--ri', String(i % 4));
        io.observe(el);
    });
}

/* Toast ------------------------------------------------------------------ */
const toast = $('[data-toast]');
if (toast) {
    const close = () => toast.classList.add('is-gone');
    $('[data-toast-close]', toast)?.addEventListener('click', close);
    setTimeout(close, 6000);
}

/* Password reveal -------------------------------------------------------- */
$$('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.closest('.field__control').querySelector('input');
        input.type = input.type === 'password' ? 'text' : 'password';
    });
});

/* Confirm destructive actions ------------------------------------------- */
$$('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
});

/* Save / unsave without a page reload ----------------------------------- */
$$('form[data-save]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = $('button', form);
        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(String(response.status));
            const { saved } = await response.json();
            button.setAttribute('aria-pressed', saved ? 'true' : 'false');
            $('svg', button)?.setAttribute('fill', saved ? 'currentColor' : 'none');
            const label = $('.btn-label', button);
            if (label) label.textContent = saved ? label.dataset.on : label.dataset.off;
        } catch {
            form.submit(); // fall back to a normal post
        } finally {
            button.disabled = false;
        }
    });
});

/* Filters: collapsed on phones, always open on larger screens ----------- */
const narrow = matchMedia('(max-width: 899px)');
const syncFilters = () => $$('details.filters__more').forEach((d) => { d.open = !narrow.matches; });
syncFilters();
narrow.addEventListener('change', syncFilters);

/* Listing gallery ------------------------------------------------------- */
$$('[data-gallery]').forEach((gallery) => {
    const track = $('.gallery__track', gallery);
    const slides = $$('.gallery__slide', track);
    const count = $('[data-gallery-count]', gallery);
    const thumbs = $$('[data-gallery-go]', gallery.parentElement);
    const go = (index) => {
        const i = Math.max(0, Math.min(slides.length - 1, index));
        track.scrollTo({ left: slides[i].offsetLeft - track.offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' });
    };
    const current = () => Math.round(track.scrollLeft / track.clientWidth);
    const sync = () => {
        const i = current();
        if (count) count.textContent = `${i + 1} / ${slides.length}`;
        thumbs.forEach((t, n) => t.classList.toggle('is-on', n === i));
    };
    track.addEventListener('scroll', () => requestAnimationFrame(sync), { passive: true });
    $('[data-gallery-prev]', gallery)?.addEventListener('click', () => go(current() - 1));
    $('[data-gallery-next]', gallery)?.addEventListener('click', () => go(current() + 1));
    thumbs.forEach((t) => t.addEventListener('click', () => go(Number(t.dataset.galleryGo))));
    track.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') { e.preventDefault(); go(current() + 1); }
        if (e.key === 'ArrowLeft') { e.preventDefault(); go(current() - 1); }
    });
    sync();

    /* Full-size viewer: tap the photo (or the expand button) ------------- */
    const box = $('[data-lightbox]');
    if (box && slides.length && typeof box.showModal === 'function') {
        const big = $('[data-lightbox-img]', box);
        const counter = $('[data-lightbox-count]', box);
        let index = 0;
        const show = (i) => {
            index = (i + slides.length) % slides.length;
            const photo = $('img', slides[index]);
            big.src = photo.currentSrc || photo.src;
            big.alt = photo.alt;
            counter.textContent = slides.length > 1 ? `${index + 1} / ${slides.length}` : '';
        };
        const open = (i) => { show(i); box.showModal(); };
        $$('img', track).forEach((photo, n) => photo.addEventListener('click', () => open(n)));
        $('[data-gallery-zoom]', gallery)?.addEventListener('click', () => open(current()));
        $('[data-lightbox-close]', box).addEventListener('click', () => box.close());
        $('[data-lightbox-prev]', box)?.addEventListener('click', () => show(index - 1));
        $('[data-lightbox-next]', box)?.addEventListener('click', () => show(index + 1));
        // A click on the dark area closes; arrow keys and swipe move between photos.
        box.addEventListener('click', (e) => { if (e.target === box || e.target.classList.contains('lightbox__stage')) box.close(); });
        box.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') show(index + 1);
            if (e.key === 'ArrowLeft') show(index - 1);
        });
        let startX = null;
        box.addEventListener('pointerdown', (e) => { startX = e.clientX; });
        box.addEventListener('pointerup', (e) => {
            if (startX !== null && slides.length > 1 && Math.abs(e.clientX - startX) > 60 && e.target === big) show(index + (e.clientX < startX ? 1 : -1));
            startX = null;
        });
        // Leave the gallery on the photo that was being looked at.
        box.addEventListener('close', () => { track.scrollTo({ left: slides[index].offsetLeft - track.offsetLeft, behavior: 'auto' }); });
    }
});

/* In-app back button: one step back in history (keeps filters and scroll) when the visitor came from this site. */
$$('[data-back]').forEach((link) => {
    link.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        let cameFromHere = false;
        try {
            const from = new URL(document.referrer);
            cameFromHere = from.origin === location.origin && from.pathname !== location.pathname && !/\/(login|register|logout)\b/.test(from.pathname);
        } catch { /* no referrer */ }
        if (cameFromHere && history.length > 1) { e.preventDefault(); history.back(); }
    });
});

/* Count call / WhatsApp / e-mail taps for the seller's dashboard -------- */
$$('[data-contact]').forEach((box) => {
    $$('[data-channel]', box).forEach((link) => {
        link.addEventListener('click', () => {
            const body = new FormData();
            body.append('channel', link.dataset.channel);
            body.append('_token', csrf());
            navigator.sendBeacon?.(box.dataset.endpoint, body);
        });
    });
});

/* Share ----------------------------------------------------------------- */
$$('[data-share]').forEach((button) => {
    button.addEventListener('click', async () => {
        const { title, url, copied } = button.dataset;
        if (navigator.share) {
            try { await navigator.share({ title, url }); } catch { /* cancelled */ }
            return;
        }
        try {
            await navigator.clipboard.writeText(url);
            const label = button.lastChild;
            const original = label.textContent;
            label.textContent = copied;
            setTimeout(() => { label.textContent = original; }, 2000);
        } catch { /* ignore */ }
    });
});

/* Seller role needs a phone number -------------------------------------- */
$$('[data-register]').forEach((form) => {
    const phone = $('[data-phone]', form);
    const sync = () => {
        const seller = form.elements.role.value === 'seller';
        phone.required = seller;
        form.classList.toggle('is-seller', seller);
    };
    $$('input[name="role"]', form).forEach((r) => r.addEventListener('change', sync));
    sync();
});

/* Photo uploader: shrink on the phone, preview, remove ------------------- */
async function shrink(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) return file;
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size < 1.2 * 1024 * 1024) { bitmap.close?.(); return file; }
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        let blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.85));
        if (!blob || blob.type !== 'image/webp') blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.86));
        if (!blob || blob.size >= file.size) return file;
        const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.' + ext, { type: blob.type });
    } catch {
        return file;
    }
}

$$('[data-uploader]').forEach((input) => {
    const form = input.closest('form');
    const list = $('[data-previews]', form);
    const drop = input.closest('[data-drop]');
    const max = Number(input.dataset.max) || 8;
    const room = () => max - Number(input.dataset.existingCount || 0) - files.length;
    let files = [];

    const render = () => {
        list.innerHTML = '';
        files.forEach((file, index) => {
            const li = document.createElement('li');
            const img = document.createElement('img');
            img.alt = '';
            img.src = URL.createObjectURL(file);
            img.onload = () => URL.revokeObjectURL(img.src);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Remove');
            remove.textContent = '×';
            remove.addEventListener('click', () => { files.splice(index, 1); commit(); });
            li.append(img, remove);
            list.append(li);
        });
        drop.classList.toggle('is-full', room() <= 0);
    };
    const commit = () => {
        const transfer = new DataTransfer();
        files.forEach((f) => transfer.items.add(f));
        input.files = transfer.files;
        render();
    };
    const add = async (picked) => {
        drop.classList.add('is-busy');
        for (const file of [...picked]) {
            if (room() <= 0) break;
            if (!file.type.startsWith('image/')) continue;
            files.push(await shrink(file));
        }
        drop.classList.remove('is-busy');
        commit();
    };

    input.addEventListener('change', () => add(input.files));
    ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.remove('is-over'); }));
    drop.addEventListener('drop', (e) => add(e.dataTransfer.files));
});

/* PWA: service worker + install prompt ---------------------------------- */
if ('serviceWorker' in navigator && import.meta.env.PROD) {
    addEventListener('load', () => navigator.serviceWorker.register('/service-worker.js').catch(() => {}));
}

let installEvent = null;
const installButtons = $$('[data-install]');
const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installEvent = event;
    if (!standalone) installButtons.forEach((b) => { b.hidden = false; });
});
installButtons.forEach((button) => button.addEventListener('click', async () => {
    if (!installEvent) return;
    installEvent.prompt();
    await installEvent.userChoice;
    installEvent = null;
    installButtons.forEach((b) => { b.hidden = true; });
}));
addEventListener('appinstalled', () => installButtons.forEach((b) => { b.hidden = true; }));
if (/iphone|ipad|ipod/i.test(navigator.userAgent) && !standalone) {
    $$('[data-ios-hint]').forEach((el) => { el.hidden = false; });
}
