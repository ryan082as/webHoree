import { apiFetch } from '../core/api';
import { escapeHTML } from '../core/ui';

export function initRegulasiPage() {
    const root = document.getElementById('regulasi-root');
    const card = document.getElementById('regulasi-card');
    if (!root || !card) return;

    let activeSlug = root.dataset.activeSlug || 'halal';
    const tabs = document.querySelectorAll('.reg-tab-btn');

    function highlightTabs() {
        tabs.forEach((btn) => {
            const active = btn.dataset.slug === activeSlug;
            btn.classList.toggle('bg-neo-mint', active);
            btn.classList.toggle('font-black', active);
            btn.classList.toggle('bg-neo-card', !active);
        });
    }

    async function loadRegulasi(slug) {
        activeSlug = slug;
        highlightTabs();
        window.history.replaceState({}, '', `/docs/${encodeURIComponent(slug)}`);

        try {
            const res = await apiFetch(`/regulasi/${encodeURIComponent(slug)}`, { skipAuthRedirect: true });
            const doc = res?.data;
            if (!doc) throw new Error('Panduan tidak ditemukan.');

            const itemsHtml = (doc.isi_lengkap || [])
                .map(
                    (poin, idx) => `
                <li class="flex items-start gap-3 p-3.5 border-2 border-neo-ink bg-white">
                    <span class="w-7 h-7 shrink-0 flex items-center justify-center border-2 border-neo-ink bg-neo-mint font-mono text-xs font-black">
                        ${idx + 1}
                    </span>
                    <span class="text-sm leading-relaxed">${escapeHTML(poin)}</span>
                </li>
            `
                )
                .join('');

            card.innerHTML = `
                <div class="flex flex-wrap items-center gap-2">
                    <span class="neo-badge bg-neo-mint">${escapeHTML(doc.kategori)}</span>
                    <span class="font-mono text-xs font-bold text-neo-muted uppercase">SOP ${escapeHTML(doc.slug)}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight">${escapeHTML(doc.judul)}</h1>
                <p class="text-sm text-neo-muted leading-relaxed">${escapeHTML(doc.ringkasan)}</p>
                <ol class="space-y-2.5 pt-2">${itemsHtml}</ol>
            `;
        } catch (err) {
            card.innerHTML = `
                <p class="font-mono text-sm font-black uppercase text-red-700">Gagal Memuat Panduan</p>
                <p class="text-xs text-neo-muted">${escapeHTML(err.message || 'Dokumen tidak ditemukan.')}</p>
            `;
        }
    }

    tabs.forEach((btn) => {
        btn.addEventListener('click', () => loadRegulasi(btn.dataset.slug || 'halal'));
    });

    loadRegulasi(activeSlug);
}
