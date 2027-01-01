import { apiFetch } from '../core/api';
import { loadLeaflet } from '../core/externalApis';
import {
    clearFieldErrors,
    createInfiniteScroll,
    debounce,
    escapeHTML,
    formatRupiah,
    openConfirmModal,
    renderStarsHTML,
    showFieldErrors,
    showToast,
} from '../core/ui';

export function initDetailPage(currentUser) {
    const root = document.getElementById('detail-root');
    if (!root) return;

    const geraiId = root.dataset.geraiId;
    const skeletonEl = document.getElementById('detail-skeleton');
    const errorEl = document.getElementById('detail-error');
    const errorMsgEl = document.getElementById('detail-error-msg');
    const contentEl = document.getElementById('detail-content');

    const tabBtns = document.querySelectorAll('.detail-tab-btn');
    const panelMenu = document.getElementById('panel-menu');
    const panelUlasan = document.getElementById('panel-ulasan');
    const panelAudit = document.getElementById('panel-audit');
    const tabTitle = document.getElementById('detail-tab-title');
    const tabSubtitle = document.getElementById('detail-tab-subtitle');

    const menuState = {
        search: '',
        sort: 'default',
        page: 1,
        hasMore: true,
        loaded: 0,
        total: 0,
        loading: false,
        seq: 0,
    };

    const ulasanState = {
        rating: '',
        page: 1,
        hasMore: true,
        loaded: 0,
        total: 0,
        loading: false,
        seq: 0,
        initialized: false,
    };

    let activeTab = 'menu';

    function updateSummaryBadges(ratingAvg, ulasanCount, menuCount = null) {
        const ratingPill = document.getElementById('detail-rating-pill');
        if (ratingPill) {
            ratingPill.textContent = `★ ${Number(ratingAvg || 0).toFixed(1)} (${ulasanCount} ulasan)`;
        }
        const tabUlasanCount = document.getElementById('tab-count-ulasan');
        if (tabUlasanCount) tabUlasanCount.textContent = String(ulasanCount);
        if (menuCount !== null) {
            const tabMenuCount = document.getElementById('tab-count-menu');
            if (tabMenuCount) tabMenuCount.textContent = String(menuCount);
        }
    }

    async function renderMiniMap(gerai) {
        const canvas = document.getElementById('detail-map-canvas');
        const fallback = document.getElementById('detail-map-fallback');
        const coordsEl = document.getElementById('detail-coords');

        if (gerai.latitude == null || gerai.longitude == null) {
            canvas?.classList.add('hidden');
            if (fallback) {
                fallback.classList.remove('hidden');
                fallback.textContent = `Alamat: ${gerai.lokasi_kota} (koordinat belum tersedia).`;
            }
            return;
        }

        if (coordsEl) {
            coordsEl.textContent = `${Number(gerai.latitude).toFixed(5)}, ${Number(gerai.longitude).toFixed(5)}`;
        }

        try {
            const L = await loadLeaflet();
            const map = L.map(canvas).setView([Number(gerai.latitude), Number(gerai.longitude)], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            L.marker([Number(gerai.latitude), Number(gerai.longitude)])
                .addTo(map)
                .bindPopup(`<strong>${escapeHTML(gerai.nama_usaha)}</strong><br>${escapeHTML(gerai.lokasi_kota)}`)
                .openPopup();
        } catch {
            canvas?.classList.add('hidden');
            if (fallback) {
                fallback.classList.remove('hidden');
                fallback.innerHTML = `
                    <p class="font-mono font-black uppercase mb-1">Mode Fallback Peta</p>
                    <p>${escapeHTML(gerai.lokasi_kota)} (${escapeHTML(gerai.latitude)}, ${escapeHTML(gerai.longitude)})</p>
                `;
            }
        }
    }

    function renderAuditTab(gerai) {
        const grid = document.getElementById('audit-pillars-grid');
        const rek = document.getElementById('audit-rekomendasi');
        const aspek = gerai.skor_aspek || {};

        const pillars = [
            { label: 'Higiene & Sanitasi (Bobot 30%)', val: aspek.higiene_sanitasi ?? 0 },
            { label: 'Keuangan & HPP (Bobot 30%)', val: aspek.keuangan_hpp ?? 0 },
            { label: 'Pemasaran Digital (Bobot 20%)', val: aspek.pemasaran_digital ?? 0 },
            { label: 'Operasional Dapur (Bobot 20%)', val: aspek.operasional_dapur ?? 0 },
        ];

        if (grid) {
            grid.innerHTML = pillars
                .map(
                    (p) => `
                <div class="border-2 border-neo-ink bg-white p-4">
                    <div class="flex items-center justify-between font-mono text-xs font-extrabold uppercase mb-2">
                        <span>${escapeHTML(p.label)}</span>
                        <span class="bg-neo-mint px-1.5 py-0.5 border border-neo-ink">${escapeHTML(p.val)}/100</span>
                    </div>
                    <div class="w-full h-3.5 border-2 border-neo-ink bg-neo-surface">
                        <div class="h-full bg-neo-mint" style="width:${Math.max(0, Math.min(100, Number(p.val)))}%"></div>
                    </div>
                </div>
            `
                )
                .join('');
        }
        if (rek) {
            rek.textContent = gerai.rekomendasi_asesor || 'Belum ada catatan rekomendasi asesor.';
        }
    }

    // ============ MENU SCROLL PAGINATION ============
    const menuListEl = document.getElementById('detail-menu-list');
    const menuEmptyEl = document.getElementById('detail-menu-empty');
    const menuLoadingEl = document.getElementById('detail-menu-loading');
    const menuLoadMoreBtn = document.getElementById('btn-load-more-menu');
    const menuEndEl = document.getElementById('detail-menu-end');
    const menuSentinel = document.getElementById('detail-menu-sentinel');

    async function fetchMenus({ reset = false } = {}) {
        if (menuState.loading && !reset) return;
        if (!reset && !menuState.hasMore) return;

        const targetPage = reset ? 1 : menuState.page + 1;
        const seq = ++menuState.seq;
        menuState.loading = true;

        menuEmptyEl?.classList.add('hidden');
        menuLoadMoreBtn?.classList.add('hidden');
        menuEndEl?.classList.add('hidden');
        menuLoadingEl?.classList.remove('hidden');
        menuLoadingEl?.classList.add('flex');

        if (reset && menuListEl) {
            menuState.page = 1;
            menuState.hasMore = true;
            menuState.loaded = 0;
            menuListEl.innerHTML = '';
        }

        try {
            const params = new URLSearchParams({
                per_page: '8',
                page: String(targetPage),
                sort: menuState.sort,
            });
            if (menuState.search) params.set('search', menuState.search);

            const res = await apiFetch(`/gerai/${geraiId}/menus?${params.toString()}`, { skipAuthRedirect: true });
            if (seq !== menuState.seq) return;

            const rows = Array.isArray(res?.data) ? res.data : [];
            const meta = res?.meta || {};
            menuState.page = Number(meta.current_page || targetPage);
            menuState.total = Number(meta.total ?? rows.length);
            menuState.hasMore = Boolean(res?.has_more ?? (menuState.page < Number(meta.last_page || 1)));

            if (rows.length > 0 && menuListEl) {
                const html = rows
                    .map(
                        (m) => `
                    <div class="p-4 flex items-start justify-between gap-4 hover:bg-neo-surface/50 transition">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-extrabold text-sm text-neo-ink">${escapeHTML(m.nama)}</h3>
                                ${
                                    m.is_favorit
                                        ? '<span class="neo-badge bg-neo-mint !text-[10px] !py-0.5">FAVORIT</span>'
                                        : ''
                                }
                            </div>
                            <p class="text-xs text-neo-muted mt-1 leading-relaxed">${escapeHTML(m.deskripsi)}</p>
                        </div>
                        <span class="font-mono text-sm font-black text-neo-ink whitespace-nowrap shrink-0">
                            ${escapeHTML(formatRupiah(m.harga))}
                        </span>
                    </div>
                `
                    )
                    .join('');
                menuListEl.insertAdjacentHTML('beforeend', html);
                menuState.loaded += rows.length;
            }

            if (menuState.loaded === 0) {
                menuEmptyEl?.classList.remove('hidden');
            } else if (menuState.hasMore) {
                menuLoadMoreBtn?.classList.remove('hidden');
            } else {
                menuEndEl?.classList.remove('hidden');
                if (menuEndEl) menuEndEl.textContent = `Semua ${menuState.total} menu telah ditampilkan`;
            }
        } catch {
            if (seq === menuState.seq) {
                menuLoadMoreBtn?.classList.remove('hidden');
                if (menuLoadMoreBtn) menuLoadMoreBtn.textContent = 'Gagal Memuat Menu — Coba Lagi';
            }
        } finally {
            if (seq === menuState.seq) {
                menuState.loading = false;
                menuLoadingEl?.classList.add('hidden');
                menuLoadingEl?.classList.remove('flex');
            }
        }
    }

    // ============ ULASAN SCROLL PAGINATION & CRUD ============
    const ulasanListEl = document.getElementById('detail-ulasan-list');
    const ulasanEmptyEl = document.getElementById('detail-ulasan-empty');
    const ulasanLoadingEl = document.getElementById('detail-ulasan-loading');
    const ulasanLoadMoreBtn = document.getElementById('btn-load-more-ulasan');
    const ulasanEndEl = document.getElementById('detail-ulasan-end');
    const ulasanSentinel = document.getElementById('detail-ulasan-sentinel');
    const ulasanSummaryNote = document.getElementById('ulasan-summary-note');

    function renderUlasanCardHTML(u) {
        const isOwn = Boolean(currentUser && currentUser.role === 'pengguna' && Number(currentUser.id) === Number(u.user_id));
        const replies = Array.isArray(u.balasan) ? u.balasan : [];
        const repliesHtml =
            replies.length > 0
                ? `
                <div class="mt-3 pt-3 border-t-2 border-neo-ink/15 space-y-2">
                    <p class="font-mono text-[10px] font-black uppercase text-neo-muted">
                        Balasan Resmi Pemilik Gerai (${replies.length})
                    </p>
                    ${replies
                        .map(
                            (b) => `
                        <div class="border-2 border-neo-ink bg-neo-mint/20 p-3">
                            <div class="flex items-center justify-between gap-2 text-[11px] font-mono font-extrabold mb-1">
                                <span>${escapeHTML(b.pengirim_nama)} <span class="neo-badge bg-neo-mint !text-[9px] !py-0 ml-1">PEMILIK</span></span>
                                <span class="text-neo-muted">${escapeHTML(b.waktu_kirim || '')}</span>
                            </div>
                            <p class="text-xs leading-relaxed">${escapeHTML(b.teks_pesan)}</p>
                        </div>
                    `
                        )
                        .join('')}
                </div>
            `
                : '';

        return `
            <article class="border-2 border-neo-ink bg-white p-4" data-ulasan-id="${escapeHTML(u.id)}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-extrabold text-sm">${escapeHTML(u.nama_pengulas)}</p>
                        <div class="flex flex-wrap items-center gap-2 text-xs font-mono font-bold mt-0.5">
                            <span>${renderStarsHTML(u.rating_bintang)} (${escapeHTML(u.rating_bintang)}/5)</span>
                            <span class="text-neo-muted">&bull; ${escapeHTML(u.tanggal_ulasan || '')}</span>
                            ${u.is_edited ? '<span class="text-[10px] text-neo-muted">(disunting)</span>' : ''}
                        </div>
                    </div>
                    ${
                        isOwn
                            ? `
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" class="btn-edit-own-ulasan neo-btn neo-btn-outline !px-2.5 !py-1 !text-[10px]"
                                    data-id="${escapeHTML(u.id)}"
                                    data-rating="${escapeHTML(u.rating_bintang)}"
                                    data-isi="${escapeHTML(u.isi_ulasan)}">
                                Edit
                            </button>
                            <button type="button" class="btn-delete-own-ulasan neo-btn neo-btn-danger !px-2.5 !py-1 !text-[10px]"
                                    data-id="${escapeHTML(u.id)}">
                                Hapus
                            </button>
                        </div>
                    `
                            : ''
                    }
                </div>
                <p class="text-sm mt-2.5 leading-relaxed">${escapeHTML(u.isi_ulasan)}</p>
                ${repliesHtml}
            </article>
        `;
    }

    async function fetchUlasan({ reset = false } = {}) {
        if (ulasanState.loading && !reset) return;
        if (!reset && !ulasanState.hasMore) return;

        const targetPage = reset ? 1 : ulasanState.page + 1;
        const seq = ++ulasanState.seq;
        ulasanState.loading = true;
        ulasanState.initialized = true;

        ulasanEmptyEl?.classList.add('hidden');
        ulasanLoadMoreBtn?.classList.add('hidden');
        ulasanEndEl?.classList.add('hidden');
        ulasanLoadingEl?.classList.remove('hidden');
        ulasanLoadingEl?.classList.add('flex');

        if (reset && ulasanListEl) {
            ulasanState.page = 1;
            ulasanState.hasMore = true;
            ulasanState.loaded = 0;
            ulasanListEl.innerHTML = '';
        }

        try {
            const params = new URLSearchParams({
                per_page: '5',
                page: String(targetPage),
            });
            if (ulasanState.rating) params.set('rating', ulasanState.rating);

            const res = await apiFetch(`/gerai/${geraiId}/ulasan?${params.toString()}`, { skipAuthRedirect: true });
            if (seq !== ulasanState.seq) return;

            const rows = Array.isArray(res?.data) ? res.data : [];
            const meta = res?.meta || {};
            const summary = res?.summary;

            ulasanState.page = Number(meta.current_page || targetPage);
            ulasanState.total = Number(meta.total ?? rows.length);
            ulasanState.hasMore = Boolean(res?.has_more ?? (ulasanState.page < Number(meta.last_page || 1)));

            if (summary) {
                updateSummaryBadges(summary.rating_rata_rata, summary.jumlah_ulasan);
                if (ulasanSummaryNote) {
                    ulasanSummaryNote.textContent = `Rata-rata ★ ${Number(summary.rating_rata_rata || 0).toFixed(1)} dari ${summary.jumlah_ulasan} ulasan`;
                }
            }

            if (rows.length > 0 && ulasanListEl) {
                ulasanListEl.insertAdjacentHTML('beforeend', rows.map(renderUlasanCardHTML).join(''));
                ulasanState.loaded += rows.length;
            }

            if (ulasanState.loaded === 0) {
                ulasanEmptyEl?.classList.remove('hidden');
            } else if (ulasanState.hasMore) {
                ulasanLoadMoreBtn?.classList.remove('hidden');
            } else {
                ulasanEndEl?.classList.remove('hidden');
                if (ulasanEndEl) ulasanEndEl.textContent = `Semua ${ulasanState.total} ulasan telah ditampilkan`;
            }
        } catch {
            if (seq === ulasanState.seq) {
                ulasanLoadMoreBtn?.classList.remove('hidden');
                if (ulasanLoadMoreBtn) ulasanLoadMoreBtn.textContent = 'Gagal Memuat Ulasan — Coba Lagi';
            }
        } finally {
            if (seq === ulasanState.seq) {
                ulasanState.loading = false;
                ulasanLoadingEl?.classList.add('hidden');
                ulasanLoadingEl?.classList.remove('flex');
            }
        }
    }

    // Star picker helper
    function bindStarPicker(containerSelector, btnClass, inputId, labelId) {
        const container = document.querySelector(containerSelector);
        const hiddenInput = document.getElementById(inputId);
        const label = document.getElementById(labelId);

        function paint(val) {
            if (hiddenInput) hiddenInput.value = String(val);
            if (label) label.textContent = `(${val} / 5)`;
            container?.querySelectorAll(`.${btnClass}`).forEach((b) => {
                const s = Number(b.dataset.star);
                b.classList.toggle('bg-amber-300', s <= val);
                b.classList.toggle('bg-neo-surface', s > val);
            });
        }

        container?.addEventListener('click', (e) => {
            const btn = e.target.closest(`.${btnClass}`);
            if (!btn) return;
            paint(Number(btn.dataset.star));
        });

        return paint;
    }

    const paintCreateStars = bindStarPicker('#star-picker-create', 'star-btn', 'input-rating-create', 'star-label-create');
    const paintEditStars = bindStarPicker('#star-picker-edit', 'star-edit-btn', 'edit-rating-input', 'star-label-edit');

    // Review form visibility based on role
    const reviewFormBox = document.getElementById('review-form-box');
    const reviewGuestCta = document.getElementById('review-guest-cta');
    if (currentUser?.role === 'pengguna') {
        reviewFormBox?.classList.remove('hidden');
    } else if (!currentUser) {
        reviewGuestCta?.classList.remove('hidden');
    }

    // Create review submit
    const formCreateUlasan = document.getElementById('form-create-ulasan');
    const btnSubmitUlasan = document.getElementById('btn-submit-ulasan');
    formCreateUlasan?.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearFieldErrors(formCreateUlasan);
        if (btnSubmitUlasan) {
            btnSubmitUlasan.disabled = true;
            btnSubmitUlasan.textContent = 'Mengirim...';
        }

        try {
            const rating = Number(document.getElementById('input-rating-create')?.value || 5);
            const isi = document.getElementById('input-isi-ulasan')?.value || '';
            const res = await apiFetch(`/gerai/${geraiId}/ulasan`, {
                method: 'POST',
                body: JSON.stringify({ rating_bintang: rating, isi_ulasan: isi }),
            });
            showToast(res?.message || 'Ulasan berhasil dikirim.', 'success');
            formCreateUlasan.reset();
            paintCreateStars(5);
            fetchUlasan({ reset: true });
        } catch (err) {
            if (err.status === 422 && err.errors) {
                showFieldErrors(formCreateUlasan, err.errors);
            } else {
                showToast(err.message || 'Gagal mengirim ulasan.', 'error');
            }
        } finally {
            if (btnSubmitUlasan) {
                btnSubmitUlasan.disabled = false;
                btnSubmitUlasan.textContent = 'Kirim Ulasan →';
            }
        }
    });

    // Edit & Delete own review delegation
    const editModal = document.getElementById('modal-edit-ulasan');
    const formEditUlasan = document.getElementById('form-edit-ulasan');
    const btnCancelEdit = document.getElementById('btn-cancel-edit-ulasan');
    const btnSaveEdit = document.getElementById('btn-save-edit-ulasan');

    ulasanListEl?.addEventListener('click', async (e) => {
        const editBtn = e.target.closest('.btn-edit-own-ulasan');
        if (editBtn) {
            clearFieldErrors(formEditUlasan, 'error-edit-');
            document.getElementById('edit-ulasan-id').value = editBtn.dataset.id || '';
            document.getElementById('edit-isi-ulasan').value = editBtn.dataset.isi || '';
            paintEditStars(Number(editBtn.dataset.rating || 5));
            editModal?.classList.remove('hidden');
            editModal?.classList.add('flex');
            return;
        }

        const delBtn = e.target.closest('.btn-delete-own-ulasan');
        if (delBtn) {
            const ulasanId = delBtn.dataset.id;
            const confirmed = await openConfirmModal({
                title: 'Hapus Ulasan',
                message: 'Yakin ingin menghapus ulasan Anda ini? Tindakan ini tidak dapat dibatalkan.',
                confirmLabel: 'Hapus Ulasan',
                variant: 'danger',
            });
            if (!confirmed) return;

            try {
                const res = await apiFetch(`/ulasan/${ulasanId}`, { method: 'DELETE' });
                showToast(res?.message || 'Ulasan berhasil dihapus.', 'success');
                fetchUlasan({ reset: true });
            } catch (err) {
                showToast(err.message || 'Gagal menghapus ulasan.', 'error');
            }
        }
    });

    btnCancelEdit?.addEventListener('click', () => {
        editModal?.classList.add('hidden');
        editModal?.classList.remove('flex');
    });

    formEditUlasan?.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearFieldErrors(formEditUlasan, 'error-edit-');
        const ulasanId = document.getElementById('edit-ulasan-id')?.value;
        if (!ulasanId) return;

        if (btnSaveEdit) {
            btnSaveEdit.disabled = true;
            btnSaveEdit.textContent = 'Menyimpan...';
        }
        try {
            const res = await apiFetch(`/ulasan/${ulasanId}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    rating_bintang: Number(document.getElementById('edit-rating-input')?.value || 5),
                    isi_ulasan: document.getElementById('edit-isi-ulasan')?.value || '',
                }),
            });
            showToast(res?.message || 'Ulasan berhasil diperbarui.', 'success');
            editModal?.classList.add('hidden');
            editModal?.classList.remove('flex');
            fetchUlasan({ reset: true });
        } catch (err) {
            if (err.status === 422 && err.errors) {
                showFieldErrors(formEditUlasan, err.errors, 'error-edit-');
            } else {
                showToast(err.message || 'Gagal memperbarui ulasan.', 'error');
            }
        } finally {
            if (btnSaveEdit) {
                btnSaveEdit.disabled = false;
                btnSaveEdit.textContent = 'Simpan Perubahan';
            }
        }
    });

    // Tab switching
    function switchTab(nextTab) {
        activeTab = nextTab;
        tabBtns.forEach((btn) => {
            const isSelected = btn.dataset.tab === nextTab;
            btn.classList.toggle('bg-neo-mint', isSelected);
            btn.classList.toggle('font-black', isSelected);
            btn.classList.toggle('bg-neo-card', !isSelected);
        });

        panelMenu?.classList.toggle('hidden', nextTab !== 'menu');
        panelUlasan?.classList.toggle('hidden', nextTab !== 'ulasan');
        panelAudit?.classList.toggle('hidden', nextTab !== 'audit');

        if (nextTab === 'menu') {
            if (tabTitle) tabTitle.textContent = 'Daftar Menu Gerai';
            if (tabSubtitle) tabSubtitle.textContent = 'Scroll ke bawah untuk memuat daftar menu berikutnya secara otomatis.';
        } else if (nextTab === 'ulasan') {
            if (tabTitle) tabTitle.textContent = 'Ulasan Pelanggan & Balasan Gerai';
            if (tabSubtitle) tabSubtitle.textContent = 'Scroll ke bawah untuk memuat ulasan lainnya secara otomatis.';
            if (!ulasanState.initialized) {
                fetchUlasan({ reset: true });
            }
        } else {
            if (tabTitle) tabTitle.textContent = 'Rapor Kelayakan 4 Pilar UMKM';
            if (tabSubtitle) tabSubtitle.textContent = 'Formula terbobot: Higiene 30% + Keuangan/HPP 30% + Pemasaran 20% + Operasional 20%.';
        }
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });

    // Menu search & sort bindings
    const menuSearchInput = document.getElementById('detail-menu-search');
    const menuSortSelect = document.getElementById('detail-menu-sort');
    const debouncedMenuSearch = debounce((val) => {
        menuState.search = val.trim();
        fetchMenus({ reset: true });
    }, 300);

    menuSearchInput?.addEventListener('input', (e) => debouncedMenuSearch(e.target.value));
    menuSortSelect?.addEventListener('change', (e) => {
        menuState.sort = e.target.value;
        fetchMenus({ reset: true });
    });
    menuLoadMoreBtn?.addEventListener('click', () => {
        if (menuLoadMoreBtn) menuLoadMoreBtn.textContent = 'Muat Menu Lainnya';
        fetchMenus({ reset: false });
    });

    // Rating filter chips
    const ratingChips = document.getElementById('rating-filter-chips');
    ratingChips?.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-rating]');
        if (!chip) return;
        ulasanState.rating = chip.dataset.rating || '';
        ratingChips.querySelectorAll('[data-rating]').forEach((b) => {
            b.classList.toggle('neo-chip-active', b === chip);
        });
        fetchUlasan({ reset: true });
    });
    ulasanLoadMoreBtn?.addEventListener('click', () => {
        if (ulasanLoadMoreBtn) ulasanLoadMoreBtn.textContent = 'Muat Ulasan Lainnya';
        fetchUlasan({ reset: false });
    });

    // Scroll Pagination Observers untuk Menu dan Ulasan
    createInfiniteScroll({
        sentinelEl: menuSentinel,
        onLoadMore: () => {
            if (activeTab === 'menu' && !menuState.loading && menuState.hasMore && menuState.loaded > 0) {
                fetchMenus({ reset: false });
            }
        },
    });

    createInfiniteScroll({
        sentinelEl: ulasanSentinel,
        onLoadMore: () => {
            if (activeTab === 'ulasan' && !ulasanState.loading && ulasanState.hasMore && ulasanState.loaded > 0) {
                fetchUlasan({ reset: false });
            }
        },
    });

    // Initial load Gerai detail
    apiFetch(`/gerai/${geraiId}`, { skipAuthRedirect: true })
        .then((res) => {
            const g = res?.data;
            if (!g) throw new Error('Data gerai tidak ditemukan.');

            document.title = `${g.nama_usaha} — petaRasa`;
            document.getElementById('detail-foto').src = g.foto_url || '/images/petarasa-logo.png';
            document.getElementById('detail-foto').alt = g.nama_usaha;
            document.getElementById('detail-status-kelayakan').textContent = g.status_kelayakan;

            const openBadge = document.getElementById('detail-open-badge');
            if (openBadge) {
                openBadge.textContent = g.is_buka ? 'SEDANG BUKA' : 'SEDANG TUTUP';
                openBadge.className = `neo-badge absolute top-3 right-3 ${
                    g.is_buka ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900'
                }`;
            }

            document.getElementById('detail-kategori').textContent = g.kategori;
            document.getElementById('detail-skor-pill').textContent = `Skor Audit ${g.skor_total}/100`;
            document.getElementById('detail-nama').textContent = g.nama_usaha;
            document.getElementById('detail-meta').textContent = `PEMILIK: ${g.nama_pemilik} • BERDIRI ${g.tahun_berdiri}`;
            document.getElementById('detail-alamat').textContent = g.lokasi_kota;
            document.getElementById('detail-jam').textContent = `Jam Operasional: ${g.jam_buka} - ${g.jam_tutup} WIB`;

            const gmaps = document.getElementById('detail-gmaps-link');
            if (gmaps) {
                const q =
                    g.latitude != null && g.longitude != null
                        ? `${g.latitude},${g.longitude}`
                        : encodeURIComponent(g.lokasi_kota);
                gmaps.href = `https://www.google.com/maps/search/?api=1&query=${q}`;
            }

            const legalEl = document.getElementById('detail-legal-badges');
            if (legalEl) {
                const items = [
                    g.sertifikat_halal ? '✓ Sertifikat Halal' : null,
                    g.izin_pirt_bpom ? '✓ Izin P-IRT / BPOM' : null,
                    g.terdaftar_online_food ? '✓ Online Food' : null,
                    g.adopsi_qris ? '✓ Pembayaran QRIS' : null,
                ].filter(Boolean);
                legalEl.innerHTML = items
                    .map((label) => `<span class="neo-badge bg-white">${escapeHTML(label)}</span>`)
                    .join('');
            }

            updateSummaryBadges(g.rating_rata_rata, g.jumlah_ulasan, g.jumlah_menu);
            renderAuditTab(g);
            renderMiniMap(g);

            skeletonEl?.classList.add('hidden');
            contentEl?.classList.remove('hidden');

            fetchMenus({ reset: true });
        })
        .catch((err) => {
            skeletonEl?.classList.add('hidden');
            errorEl?.classList.remove('hidden');
            if (errorMsgEl) errorMsgEl.textContent = err?.message || 'Gerai tidak ditemukan.';
        });
}
