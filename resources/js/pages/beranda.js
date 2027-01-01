import { apiFetch } from '../core/api';
import { fetchMalangWeather, loadLeaflet } from '../core/externalApis';
import { createInfiniteScroll, debounce, escapeHTML, renderStarsHTML } from '../core/ui';

export function initBerandaPage() {
    const gridEl = document.getElementById('gerai-grid');
    if (!gridEl) return;

    const searchInput = document.getElementById('search-gerai');
    const clearSearchBtn = document.getElementById('btn-clear-search');
    const sortSelect = document.getElementById('sort-gerai');
    const categoryContainer = document.getElementById('category-chips');
    const filterBukaBtn = document.getElementById('btn-filter-buka');
    const counterEl = document.getElementById('gerai-counter');
    const resetInlineBtn = document.getElementById('btn-reset-filters-inline');
    const resetEmptyBtn = document.getElementById('btn-reset-filters-empty');
    const retryBtn = document.getElementById('btn-retry-gerai');

    const errorState = document.getElementById('gerai-error-state');
    const errorMsg = document.getElementById('gerai-error-message');
    const emptyState = document.getElementById('gerai-empty-state');
    const loadingMoreEl = document.getElementById('gerai-loading-more');
    const loadMoreBtn = document.getElementById('btn-load-more-gerai');
    const endNoteEl = document.getElementById('gerai-end-note');
    const sentinelEl = document.getElementById('gerai-sentinel');

    const btnViewGrid = document.getElementById('btn-view-grid');
    const btnViewMap = document.getElementById('btn-view-map');
    const gridSection = document.getElementById('gerai-grid-section');
    const mapSection = document.getElementById('gerai-map-section');
    const mapCanvas = document.getElementById('beranda-map-canvas');
    const mapFallback = document.getElementById('beranda-map-fallback');
    const mapMarkerCount = document.getElementById('map-marker-count');

    const state = {
        search: '',
        kategori: 'Semua',
        onlyOpen: false,
        sort: 'default',
        viewMode: 'grid',
        page: 1,
        hasMore: true,
        total: 0,
        loadedCount: 0,
        loading: false,
        reqSeq: 0,
        leafletMap: null,
        markerLayer: null,
    };

    function renderSkeletonCards(count = 6) {
        let html = '';
        for (let i = 0; i < count; i += 1) {
            html += `
                <article class="neo-card overflow-hidden">
                    <div class="h-44 skeleton-pulse border-b-2 border-neo-ink"></div>
                    <div class="p-4 space-y-3">
                        <div class="h-5 w-3/4 skeleton-pulse"></div>
                        <div class="h-4 w-1/2 skeleton-pulse"></div>
                        <div class="h-4 w-full skeleton-pulse"></div>
                        <div class="h-9 w-full skeleton-pulse"></div>
                    </div>
                </article>
            `;
        }
        gridEl.innerHTML = html;
    }

    function createGeraiCardHTML(item) {
        const isBuka = Boolean(item.is_buka);
        const statusClass = isBuka ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900';
        const statusText = isBuka ? 'BUKA' : 'TUTUP';
        const ratingNum = Number(item.rating_rata_rata || 0).toFixed(1);
        const ulasanCount = Number(item.jumlah_ulasan || 0);
        const menuCount = Number(item.jumlah_menu || 0);
        const fotoUrl = escapeHTML(item.foto_url || '/images/petarasa-logo.png');

        return `
            <article class="neo-card flex flex-col justify-between overflow-hidden group">
                <div>
                    <a href="/gerai/${encodeURIComponent(item.id)}" class="block relative h-44 border-b-2 border-neo-ink bg-neo-surface overflow-hidden">
                        <img src="${fotoUrl}" alt="${escapeHTML(item.nama_usaha)}"
                             loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <span class="neo-badge ${statusClass} absolute top-2.5 right-2.5">
                            ${statusText}
                        </span>
                        <span class="neo-badge bg-neo-mint absolute top-2.5 left-2.5">
                            Skor ${escapeHTML(item.skor_total)}
                        </span>
                    </a>

                    <div class="p-4 space-y-2.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="neo-badge bg-white">${escapeHTML(item.kategori)}</span>
                            <span class="font-mono text-[10px] font-bold text-neo-muted uppercase">
                                ${escapeHTML(item.jam_buka)}–${escapeHTML(item.jam_tutup)}
                            </span>
                        </div>

                        <h2 class="text-base font-black uppercase tracking-tight leading-snug line-clamp-2">
                            <a href="/gerai/${encodeURIComponent(item.id)}" class="hover:underline">
                                ${escapeHTML(item.nama_usaha)}
                            </a>
                        </h2>

                        <div class="flex items-center gap-1.5 text-xs font-mono font-bold">
                            <span>${renderStarsHTML(item.rating_rata_rata)}</span>
                            <span>${escapeHTML(ratingNum)}</span>
                            <span class="text-neo-muted">(${escapeHTML(ulasanCount)} ulasan &bull; ${escapeHTML(menuCount)} menu)</span>
                        </div>

                        <p class="text-xs text-neo-muted line-clamp-2 leading-relaxed">
                            ${escapeHTML(item.lokasi_kota)}
                        </p>
                    </div>
                </div>

                <div class="px-4 pb-4 pt-1">
                    <a href="/gerai/${encodeURIComponent(item.id)}" class="neo-btn neo-btn-primary w-full">
                        Lihat Detail &rarr;
                    </a>
                </div>
            </article>
        `;
    }

    function buildQueryParams(pageNum) {
        const params = new URLSearchParams();
        params.set('per_page', '6');
        params.set('page', String(pageNum));
        if (state.search) params.set('search', state.search);
        if (state.kategori && state.kategori !== 'Semua') params.set('kategori', state.kategori);
        if (state.onlyOpen) params.set('is_buka', '1');
        if (state.sort && state.sort !== 'default') params.set('sort', state.sort);
        return params;
    }

    function syncFilterIndicators() {
        const hasActiveFilter =
            state.search !== '' ||
            state.kategori !== 'Semua' ||
            state.onlyOpen ||
            state.sort !== 'default';
        resetInlineBtn?.classList.toggle('hidden', !hasActiveFilter);
        clearSearchBtn?.classList.toggle('hidden', state.search === '');
    }

    async function fetchGeraiPage({ reset = false } = {}) {
        if (state.loading && !reset) return;
        if (!reset && !state.hasMore) return;

        const targetPage = reset ? 1 : state.page + 1;
        const seq = ++state.reqSeq;
        state.loading = true;

        errorState?.classList.add('hidden');
        emptyState?.classList.add('hidden');
        loadMoreBtn?.classList.add('hidden');
        endNoteEl?.classList.add('hidden');

        if (reset) {
            state.page = 1;
            state.hasMore = true;
            state.loadedCount = 0;
            renderSkeletonCards(6);
            if (counterEl) counterEl.textContent = 'Memuat katalog gerai...';
        } else {
            loadingMoreEl?.classList.remove('hidden');
            loadingMoreEl?.classList.add('flex');
        }

        try {
            const params = buildQueryParams(targetPage);
            const res = await apiFetch(`/gerai?${params.toString()}`, { skipAuthRedirect: true });
            if (seq !== state.reqSeq) return;

            const rows = Array.isArray(res?.data) ? res.data : [];
            const meta = res?.meta || {};
            state.page = Number(meta.current_page || targetPage);
            state.total = Number(meta.total ?? rows.length);
            state.hasMore = Boolean(res?.has_more ?? (state.page < Number(meta.last_page || 1)));

            if (reset) {
                gridEl.innerHTML = '';
            }

            if (rows.length > 0) {
                const fragmentHtml = rows.map(createGeraiCardHTML).join('');
                gridEl.insertAdjacentHTML('beforeend', fragmentHtml);
                state.loadedCount += rows.length;
            }

            if (state.loadedCount === 0) {
                emptyState?.classList.remove('hidden');
                if (counterEl) counterEl.textContent = 'Menampilkan 0 dari 0 gerai';
            } else {
                if (counterEl) {
                    counterEl.textContent = `Menampilkan ${state.loadedCount} dari ${state.total} gerai UMKM`;
                }
                if (state.hasMore) {
                    loadMoreBtn?.classList.remove('hidden');
                } else {
                    endNoteEl?.classList.remove('hidden');
                    if (endNoteEl) {
                        endNoteEl.textContent = `Semua ${state.total} gerai telah ditampilkan`;
                    }
                }
            }
        } catch (err) {
            if (seq !== state.reqSeq) return;
            if (reset) {
                gridEl.innerHTML = '';
                errorState?.classList.remove('hidden');
                if (errorMsg) errorMsg.textContent = err?.message || 'Gagal menghubungi API katalog gerai.';
                if (counterEl) counterEl.textContent = 'Gagal memuat data';
            } else {
                loadMoreBtn?.classList.remove('hidden');
                if (loadMoreBtn) loadMoreBtn.textContent = 'Gagal Memuat — Coba Lagi';
            }
        } finally {
            if (seq === state.reqSeq) {
                state.loading = false;
                loadingMoreEl?.classList.add('hidden');
                loadingMoreEl?.classList.remove('flex');
            }
        }
    }

    async function refreshMapMarkers() {
        if (state.viewMode !== 'map') return;
        const params = new URLSearchParams();
        if (state.search) params.set('search', state.search);
        if (state.kategori && state.kategori !== 'Semua') params.set('kategori', state.kategori);
        if (state.onlyOpen) params.set('is_buka', '1');

        try {
            const res = await apiFetch(`/gerai/peta?${params.toString()}`, { skipAuthRedirect: true });
            const markers = Array.isArray(res?.data) ? res.data : [];
            if (mapMarkerCount) mapMarkerCount.textContent = `${markers.length} Lokasi`;

            try {
                const L = await loadLeaflet();
                mapFallback?.classList.add('hidden');
                mapCanvas?.classList.remove('hidden');

                if (!state.leafletMap) {
                    state.leafletMap = L.map(mapCanvas).setView([-7.9212, 112.5993], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors',
                    }).addTo(state.leafletMap);
                    state.markerLayer = L.layerGroup().addTo(state.leafletMap);
                }

                state.markerLayer.clearLayers();
                const bounds = [];

                markers.forEach((m) => {
                    if (m.latitude == null || m.longitude == null) return;
                    const latLng = [Number(m.latitude), Number(m.longitude)];
                    bounds.push(latLng);
                    const popupHtml = `
                        <div style="font-family:sans-serif;min-width:170px;">
                            <strong style="text-transform:uppercase;display:block;margin-bottom:4px;">${escapeHTML(m.nama_usaha)}</strong>
                            <div style="font-size:11px;margin-bottom:4px;">
                                ${m.is_buka ? '🟢 BUKA' : '🔴 TUTUP'} &bull; ★ ${Number(m.rating_rata_rata || 0).toFixed(1)} (${m.jumlah_ulasan})
                            </div>
                            <div style="font-size:11px;color:#555;margin-bottom:6px;">${escapeHTML(m.lokasi_kota)}</div>
                            <a href="/gerai/${encodeURIComponent(m.id)}" style="display:inline-block;padding:4px 8px;background:#52B79B;color:#111;border:1.5px solid #111;font-weight:800;font-size:11px;text-decoration:none;">
                                BUKA DETAIL →
                            </a>
                        </div>
                    `;
                    L.marker(latLng).bindPopup(popupHtml).addTo(state.markerLayer);
                });

                setTimeout(() => {
                    state.leafletMap?.invalidateSize();
                    if (bounds.length > 0) {
                        state.leafletMap?.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
                    }
                }, 120);
            } catch {
                // Fallback peta jika OpenStreetMap / Leaflet gagal dimuat
                mapCanvas?.classList.add('hidden');
                if (mapFallback) {
                    mapFallback.classList.remove('hidden');
                    const listHtml = markers
                        .map(
                            (m) => `
                            <li class="py-1.5 flex items-center justify-between gap-2 border-b border-neo-ink/15 last:border-0">
                                <span><strong>${escapeHTML(m.nama_usaha)}</strong> — ${escapeHTML(m.lokasi_kota)}</span>
                                <a href="/gerai/${encodeURIComponent(m.id)}" class="underline font-mono font-bold shrink-0">Detail &rarr;</a>
                            </li>
                        `
                        )
                        .join('');
                    mapFallback.innerHTML = `
                        <p class="font-mono font-black uppercase mb-2">Mode Fallback Peta (OpenStreetMap tidak terjangkau)</p>
                        <ul>${listHtml || '<li>Tidak ada lokasi untuk filter ini.</li>'}</ul>
                    `;
                }
            }
        } catch {
            if (mapMarkerCount) mapMarkerCount.textContent = 'Offline';
        }
    }

    function applyFilterChange() {
        syncFilterIndicators();
        fetchGeraiPage({ reset: true });
        if (state.viewMode === 'map') {
            refreshMapMarkers();
        }
    }

    function resetAllFilters() {
        state.search = '';
        state.kategori = 'Semua';
        state.onlyOpen = false;
        state.sort = 'default';
        if (searchInput) searchInput.value = '';
        if (sortSelect) sortSelect.value = 'default';
        filterBukaBtn?.classList.remove('neo-chip-active');
        filterBukaBtn?.setAttribute('aria-pressed', 'false');
        categoryContainer?.querySelectorAll('[data-kategori]').forEach((btn) => {
            btn.classList.toggle('neo-chip-active', btn.dataset.kategori === 'Semua');
        });
        applyFilterChange();
    }

    // Event bindings
    const debouncedSearch = debounce((val) => {
        state.search = val.trim();
        applyFilterChange();
    }, 300);

    searchInput?.addEventListener('input', (e) => {
        debouncedSearch(e.target.value);
    });

    clearSearchBtn?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        state.search = '';
        applyFilterChange();
    });

    sortSelect?.addEventListener('change', (e) => {
        state.sort = e.target.value;
        applyFilterChange();
    });

    categoryContainer?.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-kategori]');
        if (!chip) return;
        state.kategori = chip.dataset.kategori || 'Semua';
        categoryContainer.querySelectorAll('[data-kategori]').forEach((btn) => {
            btn.classList.toggle('neo-chip-active', btn === chip);
        });
        applyFilterChange();
    });

    filterBukaBtn?.addEventListener('click', () => {
        state.onlyOpen = !state.onlyOpen;
        filterBukaBtn.classList.toggle('neo-chip-active', state.onlyOpen);
        filterBukaBtn.setAttribute('aria-pressed', String(state.onlyOpen));
        applyFilterChange();
    });

    resetInlineBtn?.addEventListener('click', resetAllFilters);
    resetEmptyBtn?.addEventListener('click', resetAllFilters);
    retryBtn?.addEventListener('click', () => fetchGeraiPage({ reset: true }));
    loadMoreBtn?.addEventListener('click', () => {
        if (loadMoreBtn) loadMoreBtn.textContent = 'Muat Lebih Banyak Gerai';
        fetchGeraiPage({ reset: false });
    });

    btnViewGrid?.addEventListener('click', () => {
        state.viewMode = 'grid';
        btnViewGrid.classList.add('bg-neo-mint', 'font-black');
        btnViewGrid.classList.remove('bg-neo-card');
        btnViewMap?.classList.remove('bg-neo-mint', 'font-black');
        btnViewMap?.classList.add('bg-neo-card');
        gridSection?.classList.remove('hidden');
        mapSection?.classList.add('hidden');
    });

    btnViewMap?.addEventListener('click', () => {
        state.viewMode = 'map';
        btnViewMap.classList.add('bg-neo-mint', 'font-black');
        btnViewMap.classList.remove('bg-neo-card');
        btnViewGrid?.classList.remove('bg-neo-mint', 'font-black');
        btnViewGrid?.classList.add('bg-neo-card');
        gridSection?.classList.add('hidden');
        mapSection?.classList.remove('hidden');
        refreshMapMarkers();
    });

    // Scroll Pagination Observer untuk Katalog Gerai
    createInfiniteScroll({
        sentinelEl,
        onLoadMore: () => {
            if (state.viewMode === 'grid' && !state.loading && state.hasMore && state.loadedCount > 0) {
                fetchGeraiPage({ reset: false });
            }
        },
    });

    // Muat Cuaca Malang (Open-Meteo + Fallback)
    fetchMalangWeather().then((weather) => {
        const iconEl = document.getElementById('weather-icon');
        const titleEl = document.getElementById('weather-title');
        const subEl = document.getElementById('weather-subtitle');
        const ctaBtn = document.getElementById('weather-cta-btn');

        if (iconEl) iconEl.textContent = weather.icon;
        if (titleEl) {
            titleEl.textContent = weather.ok
                ? `Cuaca Kampus UMM Malang: ${weather.temperature}°C • ${weather.label}`
                : 'Rekomendasi Kuliner Sekitar Kampus UMM (Mode Fallback)';
        }
        if (subEl) subEl.textContent = weather.saran;

        if (ctaBtn) {
            ctaBtn.textContent = `Filter: ${weather.kategori}`;
            ctaBtn.classList.remove('hidden');
            ctaBtn.onclick = () => {
                state.kategori = weather.kategori;
                categoryContainer?.querySelectorAll('[data-kategori]').forEach((btn) => {
                    btn.classList.toggle('neo-chip-active', btn.dataset.kategori === weather.kategori);
                });
                applyFilterChange();
            };
        }
    });

    syncFilterIndicators();
    fetchGeraiPage({ reset: true });
}
