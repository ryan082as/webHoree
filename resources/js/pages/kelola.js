import { apiFetch } from '../core/api';
import { geocodeAddress } from '../core/externalApis';
import {
    clearFieldErrors,
    createInfiniteScroll,
    debounce,
    escapeHTML,
    formatRupiah,
    openConfirmModal,
    renderStarsHTML,
    setFlashToast,
    showFieldErrors,
    showToast,
} from '../core/ui';

export function initKelolaPage(currentUser) {
    const loadingEl = document.getElementById('kelola-loading');
    const errorEl = document.getElementById('kelola-error');
    const errorMsgEl = document.getElementById('kelola-error-msg');
    const contentEl = document.getElementById('kelola-content');
    if (!loadingEl || !contentEl) return;

    // Route guard: khusus Pemilik UMKM
    if (!currentUser) {
        setFlashToast('Silakan masuk sebagai Pemilik UMKM terlebih dahulu.', 'error');
        window.location.href = '/login';
        return;
    }
    if (currentUser.role !== 'pemilik_umkm') {
        setFlashToast('Halaman Kelola Toko hanya dapat diakses oleh akun Pemilik UMKM.', 'error');
        window.location.href = '/';
        return;
    }

    let gerai = null;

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

    const ownerUlasanState = {
        page: 1,
        hasMore: true,
        loaded: 0,
        total: 0,
        loading: false,
        seq: 0,
    };

    function renderStoreCard(g) {
        document.getElementById('kelola-foto').src = g.foto_url || '/images/petarasa-logo.png';
        document.getElementById('kelola-nama-usaha').textContent = g.nama_usaha;
        document.getElementById('kelola-kategori-badge').textContent = g.kategori;
        document.getElementById('kelola-skor-badge').textContent = `Skor Audit: ${g.skor_total}/100 (${g.status_kelayakan})`;
        document.getElementById('kelola-meta-line').textContent =
            `PEMILIK: ${g.nama_pemilik} • JAM ${g.jam_buka} - ${g.jam_tutup} • ★ ${Number(g.rating_rata_rata || 0).toFixed(1)}`;
        document.getElementById('kelola-alamat').textContent = g.lokasi_kota;
        document.getElementById('kelola-ulasan-count').textContent = String(g.jumlah_ulasan ?? 0);
        document.getElementById('kelola-menu-total').textContent = String(g.jumlah_menu ?? 0);

        const statusBadge = document.getElementById('kelola-status-badge');
        const toggleBtn = document.getElementById('btn-toggle-status');
        if (statusBadge) {
            statusBadge.textContent = g.is_buka ? 'GERAI BUKA' : 'GERAI TUTUP';
            statusBadge.className = `neo-badge ${
                g.is_buka ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900'
            }`;
        }
        if (toggleBtn) {
            toggleBtn.textContent = g.is_buka ? 'Tutup Gerai' : 'Buka Gerai';
            toggleBtn.className = `neo-btn ${g.is_buka ? 'neo-btn-danger' : 'neo-btn-primary'}`;
        }
    }

    // ============ MENU LIST (SCROLL PAGINATION) ============
    const menuListEl = document.getElementById('kelola-menu-list');
    const menuEmptyEl = document.getElementById('kelola-menu-empty');
    const menuLoadingEl = document.getElementById('kelola-menu-loading');
    const menuLoadMoreBtn = document.getElementById('btn-kelola-load-more-menu');
    const menuEndEl = document.getElementById('kelola-menu-end');
    const menuSentinel = document.getElementById('kelola-menu-sentinel');

    async function fetchMenus({ reset = false } = {}) {
        if (!gerai) return;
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

            const res = await apiFetch(`/gerai/${gerai.id}/menus?${params.toString()}`);
            if (seq !== menuState.seq) return;

            const rows = Array.isArray(res?.data) ? res.data : [];
            const meta = res?.meta || {};
            menuState.page = Number(meta.current_page || targetPage);
            menuState.total = Number(meta.total ?? rows.length);
            menuState.hasMore = Boolean(res?.has_more ?? (menuState.page < Number(meta.last_page || 1)));

            if (!menuState.search) {
                document.getElementById('kelola-menu-total').textContent = String(menuState.total);
            }

            if (rows.length > 0 && menuListEl) {
                const html = rows
                    .map(
                        (m) => `
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-extrabold text-sm">${escapeHTML(m.nama)}</span>
                                ${m.is_favorit ? '<span class="neo-badge bg-neo-mint !text-[10px] !py-0.5">FAVORIT</span>' : ''}
                            </div>
                            <p class="text-xs text-neo-muted mt-0.5">${escapeHTML(m.deskripsi)}</p>
                            <p class="font-mono text-xs font-black mt-1 sm:hidden">${escapeHTML(formatRupiah(m.harga))}</p>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                            <span class="hidden sm:inline font-mono text-sm font-black">${escapeHTML(formatRupiah(m.harga))}</span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" class="btn-edit-menu neo-btn neo-btn-outline !px-2.5 !py-1 !text-[10px]"
                                        data-id="${escapeHTML(m.id)}"
                                        data-nama="${escapeHTML(m.nama)}"
                                        data-deskripsi="${escapeHTML(m.deskripsi)}"
                                        data-harga="${escapeHTML(m.harga)}"
                                        data-favorit="${m.is_favorit ? '1' : '0'}">
                                    Edit
                                </button>
                                <button type="button" class="btn-delete-menu neo-btn neo-btn-danger !px-2.5 !py-1 !text-[10px]"
                                        data-id="${escapeHTML(m.id)}"
                                        data-nama="${escapeHTML(m.nama)}">
                                    Hapus
                                </button>
                            </div>
                        </div>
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
        } catch (err) {
            if (seq === menuState.seq) {
                showToast(err.message || 'Gagal memuat daftar menu.', 'error');
                menuLoadMoreBtn?.classList.remove('hidden');
            }
        } finally {
            if (seq === menuState.seq) {
                menuState.loading = false;
                menuLoadingEl?.classList.add('hidden');
                menuLoadingEl?.classList.remove('flex');
            }
        }
    }

    // ============ TOGGLE BUKA / TUTUP ============
    const btnToggleStatus = document.getElementById('btn-toggle-status');
    btnToggleStatus?.addEventListener('click', async () => {
        if (!gerai) return;
        btnToggleStatus.disabled = true;
        try {
            const res = await apiFetch(`/pemilik/gerai/${gerai.id}/status`, {
                method: 'PATCH',
                body: JSON.stringify({ is_buka: !gerai.is_buka }),
            });
            gerai = res.data;
            renderStoreCard(gerai);
            showToast(res.message || 'Status gerai diperbarui.', 'success');
        } catch (err) {
            showToast(err.message || 'Gagal mengubah status gerai.', 'error');
        } finally {
            btnToggleStatus.disabled = false;
        }
    });

    // ============ EDIT TOKO MODAL (FormData + _method=PATCH + Nominatim) ============
    const modalEditToko = document.getElementById('modal-edit-toko');
    const formEditToko = document.getElementById('form-edit-toko');
    const fotoInput = document.getElementById('edit-toko-foto');
    const fotoPreview = document.getElementById('edit-toko-foto-preview');
    const btnSaveToko = document.getElementById('btn-save-edit-toko');
    const btnGeocode = document.getElementById('btn-geocode-alamat');

    function openEditTokoModal() {
        if (!gerai) return;
        clearFieldErrors(formEditToko, 'error-toko-');
        document.getElementById('edit-toko-nama-usaha').value = gerai.nama_usaha || '';
        document.getElementById('edit-toko-pemilik').value = gerai.nama_pemilik || '';
        document.getElementById('edit-toko-kategori').value = gerai.kategori || 'Makanan Berat';
        document.getElementById('edit-toko-lokasi').value = gerai.lokasi_kota || '';
        document.getElementById('edit-toko-lat').value = gerai.latitude ?? '';
        document.getElementById('edit-toko-lng').value = gerai.longitude ?? '';
        document.getElementById('edit-toko-tahun').value = gerai.tahun_berdiri || 2024;
        document.getElementById('edit-toko-buka').value = gerai.jam_buka || '08:00';
        document.getElementById('edit-toko-tutup').value = gerai.jam_tutup || '21:00';
        document.getElementById('edit-toko-halal').checked = Boolean(gerai.sertifikat_halal);
        document.getElementById('edit-toko-pirt').checked = Boolean(gerai.izin_pirt_bpom);
        document.getElementById('edit-toko-online').checked = Boolean(gerai.terdaftar_online_food);
        document.getElementById('edit-toko-qris').checked = Boolean(gerai.adopsi_qris);
        if (fotoInput) fotoInput.value = '';
        if (fotoPreview) fotoPreview.src = gerai.foto_url || '/images/petarasa-logo.png';

        modalEditToko?.classList.remove('hidden');
        modalEditToko?.classList.add('flex');
    }

    function closeEditTokoModal() {
        modalEditToko?.classList.add('hidden');
        modalEditToko?.classList.remove('flex');
    }

    document.getElementById('btn-open-edit-toko')?.addEventListener('click', openEditTokoModal);
    document.getElementById('btn-close-edit-toko')?.addEventListener('click', closeEditTokoModal);
    document.getElementById('btn-cancel-edit-toko')?.addEventListener('click', closeEditTokoModal);

    fotoInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (file && fotoPreview) {
            fotoPreview.src = URL.createObjectURL(file);
        }
    });

    btnGeocode?.addEventListener('click', async () => {
        const alamat = document.getElementById('edit-toko-lokasi')?.value || '';
        btnGeocode.disabled = true;
        btnGeocode.textContent = 'Mencari...';
        try {
            const res = await geocodeAddress(alamat);
            if (res.ok) {
                document.getElementById('edit-toko-lat').value = String(res.latitude);
                document.getElementById('edit-toko-lng').value = String(res.longitude);
                showToast('Koordinat lokasi ditemukan dari OpenStreetMap Nominatim.', 'success');
            } else {
                showToast(res.message, 'info');
            }
        } finally {
            btnGeocode.disabled = false;
            btnGeocode.textContent = 'Cari Koordinat Otomatis';
        }
    });

    formEditToko?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!gerai) return;
        clearFieldErrors(formEditToko, 'error-toko-');

        const formData = new FormData();
        formData.append('_method', 'PATCH');
        formData.append('nama_pemilik', document.getElementById('edit-toko-pemilik').value);
        formData.append('kategori', document.getElementById('edit-toko-kategori').value);
        formData.append('lokasi_kota', document.getElementById('edit-toko-lokasi').value);
        formData.append('latitude', document.getElementById('edit-toko-lat').value);
        formData.append('longitude', document.getElementById('edit-toko-lng').value);
        formData.append('tahun_berdiri', document.getElementById('edit-toko-tahun').value);
        formData.append('jam_buka', document.getElementById('edit-toko-buka').value);
        formData.append('jam_tutup', document.getElementById('edit-toko-tutup').value);
        formData.append('sertifikat_halal', document.getElementById('edit-toko-halal').checked ? '1' : '0');
        formData.append('izin_pirt_bpom', document.getElementById('edit-toko-pirt').checked ? '1' : '0');
        formData.append('terdaftar_online_food', document.getElementById('edit-toko-online').checked ? '1' : '0');
        formData.append('adopsi_qris', document.getElementById('edit-toko-qris').checked ? '1' : '0');

        if (fotoInput?.files?.[0]) {
            formData.append('foto', fotoInput.files[0]);
        }

        if (btnSaveToko) {
            btnSaveToko.disabled = true;
            btnSaveToko.textContent = 'Menyimpan...';
        }

        try {
            const res = await apiFetch(`/pemilik/gerai/${gerai.id}`, {
                method: 'POST',
                body: formData,
            });
            gerai = res.data;
            renderStoreCard(gerai);
            closeEditTokoModal();
            showToast(res.message || 'Profil & foto gerai berhasil diperbarui.', 'success');
        } catch (err) {
            if (err.status === 422 && err.errors) {
                showFieldErrors(formEditToko, err.errors, 'error-toko-');
            } else {
                showToast(err.message || 'Gagal memperbarui profil toko.', 'error');
            }
        } finally {
            if (btnSaveToko) {
                btnSaveToko.disabled = false;
                btnSaveToko.textContent = 'Simpan Perubahan';
            }
        }
    });

    // ============ MENU ADD / EDIT / DELETE ============
    const modalMenu = document.getElementById('modal-menu');
    const formMenu = document.getElementById('form-menu');
    const modalMenuTitle = document.getElementById('modal-menu-title');
    const btnSaveMenu = document.getElementById('btn-save-menu');

    function openMenuModal(menu = null) {
        clearFieldErrors(formMenu, 'error-menu-');
        document.getElementById('menu-edit-id').value = menu?.id || '';
        document.getElementById('menu-nama').value = menu?.nama || '';
        document.getElementById('menu-harga').value = menu?.harga || '18000';
        document.getElementById('menu-deskripsi').value = menu?.deskripsi || '';
        document.getElementById('menu-favorit').checked = Boolean(menu?.isFavorit);
        if (modalMenuTitle) modalMenuTitle.textContent = menu ? 'Edit Menu' : 'Tambah Menu Baru';
        if (btnSaveMenu) btnSaveMenu.textContent = menu ? 'Simpan Perubahan' : 'Simpan Menu';
        modalMenu?.classList.remove('hidden');
        modalMenu?.classList.add('flex');
    }

    function closeMenuModal() {
        modalMenu?.classList.add('hidden');
        modalMenu?.classList.remove('flex');
    }

    document.getElementById('btn-open-add-menu')?.addEventListener('click', () => openMenuModal(null));
    document.getElementById('btn-empty-add-menu')?.addEventListener('click', () => openMenuModal(null));
    document.getElementById('btn-cancel-menu')?.addEventListener('click', closeMenuModal);

    formMenu?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!gerai) return;
        clearFieldErrors(formMenu, 'error-menu-');

        const editId = document.getElementById('menu-edit-id')?.value;
        const payload = {
            nama: document.getElementById('menu-nama')?.value || '',
            harga: Number(document.getElementById('menu-harga')?.value || 0),
            deskripsi: document.getElementById('menu-deskripsi')?.value || '',
            is_favorit: Boolean(document.getElementById('menu-favorit')?.checked),
        };

        if (btnSaveMenu) {
            btnSaveMenu.disabled = true;
            btnSaveMenu.textContent = 'Menyimpan...';
        }

        try {
            const endpoint = editId ? `/pemilik/menus/${editId}` : `/pemilik/gerai/${gerai.id}/menus`;
            const method = editId ? 'PATCH' : 'POST';
            const res = await apiFetch(endpoint, {
                method,
                body: JSON.stringify(payload),
            });
            closeMenuModal();
            showToast(res.message || 'Menu berhasil disimpan.', 'success');
            fetchMenus({ reset: true });
        } catch (err) {
            if (err.status === 422 && err.errors) {
                showFieldErrors(formMenu, err.errors, 'error-menu-');
            } else {
                showToast(err.message || 'Gagal menyimpan menu.', 'error');
            }
        } finally {
            if (btnSaveMenu) {
                btnSaveMenu.disabled = false;
                btnSaveMenu.textContent = editId ? 'Simpan Perubahan' : 'Simpan Menu';
            }
        }
    });

    menuListEl?.addEventListener('click', async (e) => {
        const editBtn = e.target.closest('.btn-edit-menu');
        if (editBtn) {
            openMenuModal({
                id: editBtn.dataset.id,
                nama: editBtn.dataset.nama,
                deskripsi: editBtn.dataset.deskripsi,
                harga: editBtn.dataset.harga,
                isFavorit: editBtn.dataset.favorit === '1',
            });
            return;
        }

        const delBtn = e.target.closest('.btn-delete-menu');
        if (delBtn) {
            const id = delBtn.dataset.id;
            const nama = delBtn.dataset.nama || 'menu ini';
            const ok = await openConfirmModal({
                title: 'Hapus Menu',
                message: `Yakin ingin menghapus "${nama}" dari daftar menu gerai Anda?`,
                confirmLabel: 'Hapus Menu',
                variant: 'danger',
            });
            if (!ok) return;

            try {
                const res = await apiFetch(`/pemilik/menus/${id}`, { method: 'DELETE' });
                showToast(res.message || 'Menu dihapus.', 'success');
                fetchMenus({ reset: true });
            } catch (err) {
                showToast(err.message || 'Gagal menghapus menu.', 'error');
            }
        }
    });

    // Menu search & sort listeners
    const menuSearchInput = document.getElementById('kelola-menu-search');
    const debouncedSearch = debounce((val) => {
        menuState.search = val.trim();
        fetchMenus({ reset: true });
    }, 300);
    menuSearchInput?.addEventListener('input', (e) => debouncedSearch(e.target.value));

    document.querySelectorAll('.kelola-sort-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            menuState.sort = btn.dataset.menuSort || 'default';
            document.querySelectorAll('.kelola-sort-btn').forEach((b) => {
                const active = b === btn;
                b.classList.toggle('bg-neo-mint', active);
                b.classList.toggle('font-black', active);
                b.classList.toggle('bg-neo-card', !active);
            });
            fetchMenus({ reset: true });
        });
    });

    menuLoadMoreBtn?.addEventListener('click', () => fetchMenus({ reset: false }));

    createInfiniteScroll({
        sentinelEl: menuSentinel,
        onLoadMore: () => {
            if (!menuState.loading && menuState.hasMore && menuState.loaded > 0) {
                fetchMenus({ reset: false });
            }
        },
    });

    // ============ OWNER ULASAN MODAL (SCROLL PAGINATION + MULTI-REPLY + DELETE) ============
    const modalUlasan = document.getElementById('modal-ulasan-owner');
    const ownerUlasanScrollRoot = document.getElementById('owner-ulasan-scroll-container');
    const ownerUlasanListEl = document.getElementById('owner-ulasan-list');
    const ownerUlasanEmpty = document.getElementById('owner-ulasan-empty');
    const ownerUlasanLoading = document.getElementById('owner-ulasan-loading');
    const ownerUlasanLoadMore = document.getElementById('btn-owner-load-more-ulasan');
    const ownerUlasanEnd = document.getElementById('owner-ulasan-end');
    const ownerUlasanSentinel = document.getElementById('owner-ulasan-sentinel');

    function renderOwnerReviewHTML(u) {
        const replies = Array.isArray(u.balasan) ? u.balasan : [];
        return `
            <div class="border-2 border-neo-ink bg-white p-4 space-y-2.5" data-owner-ulasan-id="${escapeHTML(u.id)}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-extrabold text-sm">${escapeHTML(u.nama_pengulas)}</p>
                        <p class="font-mono text-xs font-bold">
                            ${renderStarsHTML(u.rating_bintang)} (${escapeHTML(u.rating_bintang)}/5) &bull; ${escapeHTML(u.tanggal_ulasan || '')}
                        </p>
                    </div>
                    <button type="button" class="btn-owner-delete-review neo-btn neo-btn-danger !px-2.5 !py-1 !text-[10px]"
                            data-id="${escapeHTML(u.id)}" data-nama="${escapeHTML(u.nama_pengulas)}">
                        Hapus
                    </button>
                </div>
                <p class="text-xs leading-relaxed">${escapeHTML(u.isi_ulasan)}</p>
                ${
                    replies.length > 0
                        ? `<div class="space-y-1.5 pt-2 border-t border-neo-ink/15">
                            ${replies
                                .map(
                                    (b) => `
                                <div class="bg-neo-mint/20 border border-neo-ink p-2.5 text-xs">
                                    <p class="font-mono text-[10px] font-black uppercase">${escapeHTML(b.pengirim_nama)} &bull; ${escapeHTML(b.waktu_kirim || '')}</p>
                                    <p class="mt-0.5">${escapeHTML(b.teks_pesan)}</p>
                                </div>
                            `
                                )
                                .join('')}
                        </div>`
                        : ''
                }
                <form class="owner-reply-form flex flex-col sm:flex-row gap-2 pt-2" data-ulasan-id="${escapeHTML(u.id)}">
                    <input type="text" name="teks_pesan" placeholder="Tulis balasan resmi gerai..."
                           class="neo-input !py-1.5 text-xs flex-1">
                    <button type="submit" class="neo-btn neo-btn-primary !py-1.5 !text-[10px] shrink-0">
                        Kirim Balasan
                    </button>
                </form>
            </div>
        `;
    }

    async function fetchOwnerUlasan({ reset = false } = {}) {
        if (!gerai) return;
        if (ownerUlasanState.loading && !reset) return;
        if (!reset && !ownerUlasanState.hasMore) return;

        const targetPage = reset ? 1 : ownerUlasanState.page + 1;
        const seq = ++ownerUlasanState.seq;
        ownerUlasanState.loading = true;

        ownerUlasanEmpty?.classList.add('hidden');
        ownerUlasanLoadMore?.classList.add('hidden');
        ownerUlasanEnd?.classList.add('hidden');
        ownerUlasanLoading?.classList.remove('hidden');
        ownerUlasanLoading?.classList.add('flex');

        if (reset && ownerUlasanListEl) {
            ownerUlasanState.page = 1;
            ownerUlasanState.hasMore = true;
            ownerUlasanState.loaded = 0;
            ownerUlasanListEl.innerHTML = '';
        }

        try {
            const res = await apiFetch(`/gerai/${gerai.id}/ulasan?per_page=5&page=${targetPage}`);
            if (seq !== ownerUlasanState.seq) return;

            const rows = Array.isArray(res?.data) ? res.data : [];
            const meta = res?.meta || {};
            ownerUlasanState.page = Number(meta.current_page || targetPage);
            ownerUlasanState.total = Number(meta.total ?? rows.length);
            ownerUlasanState.hasMore = Boolean(res?.has_more ?? (ownerUlasanState.page < Number(meta.last_page || 1)));

            document.getElementById('owner-ulasan-total').textContent = String(ownerUlasanState.total);
            document.getElementById('kelola-ulasan-count').textContent = String(ownerUlasanState.total);

            if (rows.length > 0 && ownerUlasanListEl) {
                ownerUlasanListEl.insertAdjacentHTML('beforeend', rows.map(renderOwnerReviewHTML).join(''));
                ownerUlasanState.loaded += rows.length;
            }

            if (ownerUlasanState.loaded === 0) {
                ownerUlasanEmpty?.classList.remove('hidden');
            } else if (ownerUlasanState.hasMore) {
                ownerUlasanLoadMore?.classList.remove('hidden');
            } else {
                ownerUlasanEnd?.classList.remove('hidden');
            }
        } catch (err) {
            if (seq === ownerUlasanState.seq) {
                showToast(err.message || 'Gagal memuat ulasan.', 'error');
            }
        } finally {
            if (seq === ownerUlasanState.seq) {
                ownerUlasanState.loading = false;
                ownerUlasanLoading?.classList.add('hidden');
                ownerUlasanLoading?.classList.remove('flex');
            }
        }
    }

    document.getElementById('btn-open-ulasan-modal')?.addEventListener('click', () => {
        modalUlasan?.classList.remove('hidden');
        modalUlasan?.classList.add('flex');
        fetchOwnerUlasan({ reset: true });
    });

    document.getElementById('btn-close-ulasan-owner')?.addEventListener('click', () => {
        modalUlasan?.classList.add('hidden');
        modalUlasan?.classList.remove('flex');
    });

    ownerUlasanLoadMore?.addEventListener('click', () => fetchOwnerUlasan({ reset: false }));

    createInfiniteScroll({
        sentinelEl: ownerUlasanSentinel,
        rootEl: ownerUlasanScrollRoot,
        onLoadMore: () => {
            if (!ownerUlasanState.loading && ownerUlasanState.hasMore && ownerUlasanState.loaded > 0) {
                fetchOwnerUlasan({ reset: false });
            }
        },
    });

    ownerUlasanListEl?.addEventListener('submit', async (e) => {
        const form = e.target.closest('.owner-reply-form');
        if (!form) return;
        e.preventDefault();

        const ulasanId = form.dataset.ulasanId;
        const input = form.querySelector('input[name="teks_pesan"]');
        const btn = form.querySelector('button[type="submit"]');
        const teks = input?.value?.trim() || '';
        if (!teks) {
            showToast('Tulis isi balasan terlebih dahulu.', 'error');
            return;
        }

        if (btn) btn.disabled = true;
        try {
            const res = await apiFetch(`/pemilik/ulasan/${ulasanId}/balasan`, {
                method: 'POST',
                body: JSON.stringify({ teks_pesan: teks }),
            });
            if (input) input.value = '';
            showToast(res.message || 'Balasan berhasil dikirim.', 'success');
            await fetchOwnerUlasan({ reset: true });
        } catch (err) {
            showToast(err.message || 'Gagal mengirim balasan.', 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    });

    ownerUlasanListEl?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.btn-owner-delete-review');
        if (!delBtn) return;

        const ok = await openConfirmModal({
            title: 'Hapus Ulasan Pelanggan',
            message: `Hapus ulasan dari "${delBtn.dataset.nama}" beserta seluruh balasannya?`,
            confirmLabel: 'Hapus Ulasan',
            variant: 'danger',
        });
        if (!ok) return;

        try {
            const res = await apiFetch(`/ulasan/${delBtn.dataset.id}`, { method: 'DELETE' });
            showToast(res.message || 'Ulasan dihapus.', 'success');
            fetchOwnerUlasan({ reset: true });
        } catch (err) {
            showToast(err.message || 'Gagal menghapus ulasan.', 'error');
        }
    });

    // ============ INITIAL STORE FETCH ============
    async function loadStore() {
        loadingEl.classList.remove('hidden');
        errorEl?.classList.add('hidden');
        contentEl.classList.add('hidden');

        try {
            const res = await apiFetch('/pemilik/gerai');
            gerai = res.data;
            renderStoreCard(gerai);
            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');
            fetchMenus({ reset: true });
        } catch (err) {
            loadingEl.classList.add('hidden');
            errorEl?.classList.remove('hidden');
            if (errorMsgEl) errorMsgEl.textContent = err.message || 'Gagal memuat data gerai.';
        }
    }

    document.getElementById('btn-retry-kelola')?.addEventListener('click', loadStore);
    loadStore();
}
