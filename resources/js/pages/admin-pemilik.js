import { apiFetch } from '../core/api';
import {
    clearFieldErrors,
    createInfiniteScroll,
    debounce,
    escapeHTML,
    openConfirmModal,
    setFlashToast,
    showFieldErrors,
    showToast,
} from '../core/ui';

export function initAdminPemilikPage(currentUser) {
    const loadingEl = document.getElementById('admin-loading');
    const errorEl = document.getElementById('admin-error');
    const errorMsgEl = document.getElementById('admin-error-msg');
    const contentEl = document.getElementById('admin-content');
    if (!loadingEl || !contentEl) return;

    // Route guard: khusus Admin
    if (!currentUser) {
        setFlashToast('Silakan masuk sebagai Admin terlebih dahulu.', 'error');
        window.location.href = '/login';
        return;
    }
    if (currentUser.role !== 'admin') {
        setFlashToast('Halaman Kelola Pemilik UMKM hanya dapat diakses oleh Admin.', 'error');
        window.location.href = '/';
        return;
    }

    const tbody = document.getElementById('admin-owner-tbody');
    const emptyEl = document.getElementById('admin-owner-empty');
    const counterEl = document.getElementById('admin-owner-counter');
    const searchInput = document.getElementById('admin-owner-search');
    const loadingMoreEl = document.getElementById('admin-owner-loading');
    const loadMoreBtn = document.getElementById('btn-admin-load-more');
    const endEl = document.getElementById('admin-owner-end');
    const sentinelEl = document.getElementById('admin-owner-sentinel');

    const state = {
        search: '',
        page: 1,
        hasMore: true,
        loaded: 0,
        total: 0,
        loading: false,
        seq: 0,
        initialized: false,
    };

    function renderRowHTML(owner) {
        const statusBadge = owner.is_buka
            ? '<span class="neo-badge bg-green-100 text-green-900">BUKA</span>'
            : '<span class="neo-badge bg-red-100 text-red-900">TUTUP</span>';

        return `
            <tr class="hover:bg-neo-surface/50 transition" data-owner-row="${escapeHTML(owner.id)}">
                <td class="py-3.5 px-4">
                    <div class="font-extrabold text-neo-ink">${escapeHTML(owner.nama_umkm)}</div>
                    ${
                        owner.gerai_id
                            ? `<a href="/gerai/${encodeURIComponent(owner.gerai_id)}" class="font-mono text-[10px] font-bold underline text-neo-muted hover:text-neo-ink">Lihat di Beranda &nearr;</a>`
                            : ''
                    }
                </td>
                <td class="py-3.5 px-4 font-mono text-xs font-semibold break-all">
                    ${escapeHTML(owner.email)}
                </td>
                <td class="py-3.5 px-4 hidden md:table-cell">
                    ${statusBadge}
                </td>
                <td class="py-3.5 px-4 hidden sm:table-cell font-mono text-xs font-bold text-neo-muted">
                    ${escapeHTML(owner.jumlah_menu)} menu &bull; ${escapeHTML(owner.jumlah_ulasan)} ulasan
                </td>
                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5">
                        <button type="button" class="btn-edit-owner neo-btn neo-btn-outline !px-2.5 !py-1 !text-[10px]"
                                data-id="${escapeHTML(owner.id)}"
                                data-nama="${escapeHTML(owner.nama_umkm)}"
                                data-email="${escapeHTML(owner.email)}">
                            Edit
                        </button>
                        <button type="button" class="btn-delete-owner neo-btn neo-btn-danger !px-2.5 !py-1 !text-[10px]"
                                data-id="${escapeHTML(owner.id)}"
                                data-nama="${escapeHTML(owner.nama_umkm)}"
                                data-email="${escapeHTML(owner.email)}">
                            Hapus
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    async function fetchOwners({ reset = false } = {}) {
        if (state.loading && !reset) return;
        if (!reset && !state.hasMore) return;

        const targetPage = reset ? 1 : state.page + 1;
        const seq = ++state.seq;
        state.loading = true;

        emptyEl?.classList.add('hidden');
        loadMoreBtn?.classList.add('hidden');
        endEl?.classList.add('hidden');

        if (!state.initialized) {
            loadingEl.classList.remove('hidden');
            errorEl?.classList.add('hidden');
            contentEl.classList.add('hidden');
        } else {
            loadingMoreEl?.classList.remove('hidden');
            loadingMoreEl?.classList.add('flex');
        }

        if (reset && tbody) {
            state.page = 1;
            state.hasMore = true;
            state.loaded = 0;
            tbody.innerHTML = '';
        }

        try {
            const params = new URLSearchParams({
                per_page: '8',
                page: String(targetPage),
            });
            if (state.search) params.set('search', state.search);

            const res = await apiFetch(`/admin/pemilik-umkm?${params.toString()}`);
            if (seq !== state.seq) return;

            state.initialized = true;
            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');

            const rows = Array.isArray(res?.data) ? res.data : [];
            const meta = res?.meta || {};
            state.page = Number(meta.current_page || targetPage);
            state.total = Number(meta.total ?? rows.length);
            state.hasMore = Boolean(res?.has_more ?? (state.page < Number(meta.last_page || 1)));

            if (counterEl) counterEl.textContent = `Total: ${state.total} Pemilik UMKM`;

            if (rows.length > 0 && tbody) {
                tbody.insertAdjacentHTML('beforeend', rows.map(renderRowHTML).join(''));
                state.loaded += rows.length;
            }

            if (state.loaded === 0) {
                emptyEl?.classList.remove('hidden');
            } else if (state.hasMore) {
                loadMoreBtn?.classList.remove('hidden');
            } else {
                endEl?.classList.remove('hidden');
                if (endEl) endEl.textContent = `Semua ${state.total} pemilik UMKM telah ditampilkan`;
            }
        } catch (err) {
            if (seq !== state.seq) return;
            if (!state.initialized) {
                loadingEl.classList.add('hidden');
                errorEl?.classList.remove('hidden');
                if (errorMsgEl) errorMsgEl.textContent = err.message || 'Gagal memuat daftar pemilik UMKM.';
            } else {
                showToast(err.message || 'Gagal memuat data berikutnya.', 'error');
                loadMoreBtn?.classList.remove('hidden');
            }
        } finally {
            if (seq === state.seq) {
                state.loading = false;
                loadingMoreEl?.classList.add('hidden');
                loadingMoreEl?.classList.remove('flex');
            }
        }
    }

    // ============ MODAL TAMBAH / EDIT PEMILIK UMKM (HANYA NAMA UMKM, EMAIL, PASSWORD) ============
    const modalOwner = document.getElementById('modal-owner');
    const formOwner = document.getElementById('form-owner');
    const modalTitle = document.getElementById('modal-owner-title');
    const passwordHint = document.getElementById('owner-password-hint');
    const btnSaveOwner = document.getElementById('btn-save-owner');

    function openOwnerModal(owner = null) {
        clearFieldErrors(formOwner, 'error-owner-');
        document.getElementById('owner-edit-id').value = owner?.id || '';
        document.getElementById('owner-nama-umkm').value = owner?.nama || '';
        document.getElementById('owner-email').value = owner?.email || '';
        document.getElementById('owner-password').value = '';

        const isEdit = Boolean(owner);
        if (modalTitle) modalTitle.textContent = isEdit ? 'Edit Pemilik UMKM' : 'Tambah Pemilik UMKM';
        if (btnSaveOwner) btnSaveOwner.textContent = isEdit ? 'Simpan Perubahan' : 'Buat Akun Pemilik';
        passwordHint?.classList.toggle('hidden', !isEdit);

        modalOwner?.classList.remove('hidden');
        modalOwner?.classList.add('flex');
    }

    function closeOwnerModal() {
        modalOwner?.classList.add('hidden');
        modalOwner?.classList.remove('flex');
    }

    document.getElementById('btn-open-add-owner')?.addEventListener('click', () => openOwnerModal(null));
    document.getElementById('btn-cancel-owner')?.addEventListener('click', closeOwnerModal);
    document.getElementById('btn-retry-admin')?.addEventListener('click', () => fetchOwners({ reset: true }));

    formOwner?.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearFieldErrors(formOwner, 'error-owner-');

        const editId = document.getElementById('owner-edit-id')?.value;
        const payload = {
            nama_umkm: document.getElementById('owner-nama-umkm')?.value || '',
            email: document.getElementById('owner-email')?.value || '',
            password: document.getElementById('owner-password')?.value || '',
        };

        if (btnSaveOwner) {
            btnSaveOwner.disabled = true;
            btnSaveOwner.textContent = 'Menyimpan...';
        }

        try {
            const endpoint = editId ? `/admin/pemilik-umkm/${editId}` : '/admin/pemilik-umkm';
            const method = editId ? 'PATCH' : 'POST';
            const res = await apiFetch(endpoint, {
                method,
                body: JSON.stringify(payload),
            });
            closeOwnerModal();
            showToast(res.message || 'Data pemilik UMKM berhasil disimpan.', 'success');
            fetchOwners({ reset: true });
        } catch (err) {
            if (err.status === 422 && err.errors) {
                showFieldErrors(formOwner, err.errors, 'error-owner-');
            } else {
                showToast(err.message || 'Gagal menyimpan akun pemilik UMKM.', 'error');
            }
        } finally {
            if (btnSaveOwner) {
                btnSaveOwner.disabled = false;
                btnSaveOwner.textContent = editId ? 'Simpan Perubahan' : 'Buat Akun Pemilik';
            }
        }
    });

    tbody?.addEventListener('click', async (e) => {
        const editBtn = e.target.closest('.btn-edit-owner');
        if (editBtn) {
            openOwnerModal({
                id: editBtn.dataset.id,
                nama: editBtn.dataset.nama,
                email: editBtn.dataset.email,
            });
            return;
        }

        const delBtn = e.target.closest('.btn-delete-owner');
        if (delBtn) {
            const ok = await openConfirmModal({
                title: 'Hapus Pemilik UMKM',
                message: `Yakin ingin menghapus "${delBtn.dataset.nama}" (${delBtn.dataset.email})? Seluruh data gerai, menu, dan ulasannya akan ikut terhapus permanen.`,
                confirmLabel: 'Hapus Permanen',
                variant: 'danger',
            });
            if (!ok) return;

            try {
                const res = await apiFetch(`/admin/pemilik-umkm/${delBtn.dataset.id}`, { method: 'DELETE' });
                showToast(res.message || 'Pemilik UMKM berhasil dihapus.', 'success');
                fetchOwners({ reset: true });
            } catch (err) {
                showToast(err.message || 'Gagal menghapus pemilik UMKM.', 'error');
            }
        }
    });

    const debouncedSearch = debounce((val) => {
        state.search = val.trim();
        fetchOwners({ reset: true });
    }, 300);

    searchInput?.addEventListener('input', (e) => debouncedSearch(e.target.value));
    loadMoreBtn?.addEventListener('click', () => fetchOwners({ reset: false }));

    createInfiniteScroll({
        sentinelEl,
        onLoadMore: () => {
            if (!state.loading && state.hasMore && state.loaded > 0) {
                fetchOwners({ reset: false });
            }
        },
    });

    fetchOwners({ reset: true });
}
