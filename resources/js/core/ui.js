/**
 * Sanitasi string sebelum dirender ke HTML untuk mencegah celah XSS.
 */
export function escapeHTML(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function formatRupiah(nominal) {
    const num = Number(nominal) || 0;
    return `Rp ${num.toLocaleString('id-ID')}`;
}

export function renderStarsHTML(rating) {
    const val = Math.max(0, Math.min(5, Math.round(Number(rating) || 0)));
    let html = '';
    for (let i = 1; i <= 5; i += 1) {
        html += `<span class="${i <= val ? 'text-amber-500' : 'text-gray-300'}">★</span>`;
    }
    return html;
}

export function debounce(fn, delayMs = 300) {
    let timer = null;
    return (...args) => {
        if (timer) clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delayMs);
    };
}

export function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toneClass =
        type === 'error'
            ? 'bg-red-100 text-red-900 border-red-800'
            : type === 'info'
                ? 'bg-amber-50 text-neo-ink border-neo-ink'
                : 'bg-neo-mint text-neo-ink border-neo-ink';

    const toast = document.createElement('div');
    toast.className = `pointer-events-auto border-2 shadow-[3px_3px_0_#111111] px-4 py-3 flex items-start justify-between gap-3 text-xs font-bold ${toneClass}`;
    toast.innerHTML = `
        <span class="leading-snug">${escapeHTML(message)}</span>
        <button type="button" class="font-mono font-black text-sm leading-none cursor-pointer shrink-0" aria-label="Tutup">&times;</button>
    `;

    const closeBtn = toast.querySelector('button');
    const remove = () => toast.remove();
    closeBtn?.addEventListener('click', remove);
    container.appendChild(toast);

    setTimeout(remove, 4200);
}

const FLASH_TOAST_KEY = 'petarasa_flash_toast';

export function setFlashToast(message, type = 'info') {
    try {
        sessionStorage.setItem(FLASH_TOAST_KEY, JSON.stringify({ message, type }));
    } catch {
        // Abaikan jika sessionStorage tidak tersedia
    }
}

export function consumeFlashToast() {
    try {
        const raw = sessionStorage.getItem(FLASH_TOAST_KEY);
        if (!raw) return;
        sessionStorage.removeItem(FLASH_TOAST_KEY);
        const parsed = JSON.parse(raw);
        if (parsed?.message) {
            showToast(parsed.message, parsed.type || 'info');
        }
    } catch {
        // Abaikan galat parsing
    }
}

/**
 * Modal konfirmasi Neo-Brutalism pengganti window.confirm().
 */
export function openConfirmModal({
    title = 'Konfirmasi Tindakan',
    message = 'Apakah Anda yakin ingin melanjutkan?',
    confirmLabel = 'Ya, Lanjutkan',
    variant = 'danger',
}) {
    return new Promise((resolve) => {
        const modal = document.getElementById('confirm-modal');
        const titleEl = document.getElementById('confirm-modal-title');
        const msgEl = document.getElementById('confirm-modal-message');
        const cancelBtn = document.getElementById('confirm-modal-cancel');
        const okBtn = document.getElementById('confirm-modal-ok');

        if (!modal || !titleEl || !msgEl || !cancelBtn || !okBtn) {
            resolve(false);
            return;
        }

        titleEl.textContent = title;
        msgEl.textContent = message;
        okBtn.textContent = confirmLabel;
        okBtn.className = `neo-btn ${variant === 'primary' ? 'neo-btn-primary' : 'neo-btn-danger'}`;

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        const cleanup = (result) => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            cancelBtn.removeEventListener('click', onCancel);
            okBtn.removeEventListener('click', onConfirm);
            modal.removeEventListener('click', onBackdrop);
            resolve(result);
        };

        const onCancel = () => cleanup(false);
        const onConfirm = () => cleanup(true);
        const onBackdrop = (e) => {
            if (e.target === modal) cleanup(false);
        };

        cancelBtn.addEventListener('click', onCancel);
        okBtn.addEventListener('click', onConfirm);
        modal.addEventListener('click', onBackdrop);
    });
}

export function clearFieldErrors(form, prefix = 'error-') {
    if (!form) return;
    form.querySelectorAll(`[id^="${prefix}"]`).forEach((el) => {
        el.textContent = '';
    });
    form.querySelectorAll('.neo-input-error').forEach((el) => {
        el.classList.remove('neo-input-error');
    });
}

export function showFieldErrors(form, errors, prefix = 'error-') {
    if (!form || !errors || typeof errors !== 'object') return;
    Object.entries(errors).forEach(([field, messages]) => {
        const msg = Array.isArray(messages) ? messages[0] : String(messages);
        const errEl = form.querySelector(`#${prefix}${field}`);
        if (errEl) {
            errEl.textContent = msg;
        }
        const inputEl = form.querySelector(`[name="${field}"]`);
        if (inputEl) {
            inputEl.classList.add('neo-input-error');
        }
    });
}

/**
 * Controller Scroll Pagination berbasis IntersectionObserver yang reusable
 * untuk Gerai, Menu, Ulasan, maupun daftar Pemilik UMKM.
 */
export function createInfiniteScroll({ sentinelEl, rootEl = null, onLoadMore }) {
    if (!sentinelEl || typeof IntersectionObserver === 'undefined') {
        return { disconnect() {} };
    }

    const observer = new IntersectionObserver(
        (entries) => {
            const first = entries[0];
            if (first && first.isIntersecting) {
                onLoadMore();
            }
        },
        {
            root: rootEl,
            rootMargin: '220px 0px',
            threshold: 0.01,
        }
    );

    observer.observe(sentinelEl);
    return {
        disconnect() {
            observer.disconnect();
        },
    };
}
