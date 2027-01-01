const WEATHER_CODE_MAP = {
    0: { label: 'Cerah', icon: '☀', kategori: 'Minuman & Kopi', saran: 'Cocok menikmati minuman dingin atau kopi segar' },
    1: { label: 'Cerah Berawan', icon: '🌤', kategori: 'Minuman & Kopi', saran: 'Pas untuk nongkrong santai sambil ngopi' },
    2: { label: 'Berawan', icon: '⛅', kategori: 'Snack & Oleh-oleh', saran: 'Cuaca adem pas untuk camilan dan pastry' },
    3: { label: 'Mendung', icon: '☁', kategori: 'Bakery & Pastry', saran: 'Enak ditemani roti hangat atau bakso' },
    45: { label: 'Berkabut', icon: '🌫', kategori: 'Makanan Berat', saran: 'Hangatkan badan dengan soto atau bakso kuah' },
    51: { label: 'Gerimis Ringan', icon: '🌦', kategori: 'Makanan Berat', saran: 'Cocok menyantap bakso atau soto hangat' },
    61: { label: 'Hujan Ringan', icon: '🌧', kategori: 'Makanan Berat', saran: 'Saatnya cari bakso kuah atau warteg hangat' },
    63: { label: 'Hujan Sedang', icon: '🌧', kategori: 'Makanan Berat', saran: 'Rekomendasi makanan berkuah hangat sekitar UMM' },
    65: { label: 'Hujan Lebat', icon: '⛈', kategori: 'Makanan Berat', saran: 'Pesan makanan hangat dari gerai terdekat' },
    80: { label: 'Hujan Lokal', icon: '🌦', kategori: 'Makanan Berat', saran: 'Pas untuk bakso kuah atau soto Lamongan' },
    95: { label: 'Hujan Petir', icon: '⛈', kategori: 'Makanan Berat', saran: 'Tetap aman, pilih gerai dengan layanan pesan antar' },
};

function interpretWeatherCode(code) {
    if (WEATHER_CODE_MAP[code]) return WEATHER_CODE_MAP[code];
    if (code >= 51 && code <= 99) {
        return { label: 'Hujan', icon: '🌧', kategori: 'Makanan Berat', saran: 'Cocok menyantap makanan hangat sekitar UMM' };
    }
    return { label: 'Berawan', icon: '⛅', kategori: 'Makanan Berat', saran: 'Jelajahi kuliner UMKM pilihan sekitar Kampus UMM' };
}

/**
 * API Eksternal #1: Open-Meteo Weather API (area Kampus UMM Malang) dengan fallback aman.
 */
export async function fetchMalangWeather() {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 5000);

    try {
        const url =
            'https://api.open-meteo.com/v1/forecast?latitude=-7.9212&longitude=112.5993&current=temperature_2m,weather_code&timezone=Asia%2FJakarta';
        const res = await fetch(url, { signal: controller.signal });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const data = await res.json();
        const temp = Math.round(Number(data?.current?.temperature_2m ?? 25));
        const code = Number(data?.current?.weather_code ?? 2);
        const info = interpretWeatherCode(code);

        return {
            ok: true,
            temperature: temp,
            label: info.label,
            icon: info.icon,
            kategori: info.kategori,
            saran: info.saran,
        };
    } catch {
        return {
            ok: false,
            temperature: null,
            label: 'Mode Offline / Fallback',
            icon: '🍽',
            kategori: 'Makanan Berat',
            saran: 'Data cuaca live tidak tersedia saat ini. Tetap jelajahi kuliner pilihan sekitar Kampus UMM!',
        };
    } finally {
        clearTimeout(timer);
    }
}

/**
 * API Eksternal #2: OpenStreetMap Nominatim Geocoding dengan fallback aman.
 */
export async function geocodeAddress(address) {
    const clean = String(address || '').trim();
    if (clean.length < 4) {
        return { ok: false, message: 'Masukkan alamat minimal 4 karakter terlebih dahulu.' };
    }

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 6000);

    try {
        const query = encodeURIComponent(`${clean}, Malang, Indonesia`);
        const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${query}`;
        const res = await fetch(url, {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const list = await res.json();
        if (!Array.isArray(list) || list.length === 0) {
            return {
                ok: false,
                message: 'Koordinat alamat tidak ditemukan otomatis. Anda dapat mengisi Latitude & Longitude secara manual.',
            };
        }

        return {
            ok: true,
            latitude: Number(parseFloat(list[0].lat).toFixed(7)),
            longitude: Number(parseFloat(list[0].lon).toFixed(7)),
            displayName: list[0].display_name || clean,
        };
    } catch {
        return {
            ok: false,
            message: 'Layanan Nominatim sedang tidak terjangkau (fallback aktif). Silakan isi koordinat manual.',
        };
    } finally {
        clearTimeout(timer);
    }
}

let leafletPromise = null;

/**
 * Memuat pustaka Leaflet (OpenStreetMap) secara dinamis dengan fallback bersih jika CDN offline.
 */
export function loadLeaflet() {
    if (window.L) return Promise.resolve(window.L);
    if (leafletPromise) return leafletPromise;

    leafletPromise = new Promise((resolve, reject) => {
        const timeoutId = setTimeout(() => {
            leafletPromise = null;
            reject(new Error('Batas waktu muat peta OpenStreetMap habis.'));
        }, 6500);

        if (!document.getElementById('leaflet-css-cdn')) {
            const link = document.createElement('link');
            link.id = 'leaflet-css-cdn';
            link.rel = 'stylesheet';
            link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(link);
        }

        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.async = true;
        script.onload = () => {
            clearTimeout(timeoutId);
            if (window.L) resolve(window.L);
            else {
                leafletPromise = null;
                reject(new Error('Leaflet tidak tersedia.'));
            }
        };
        script.onerror = () => {
            clearTimeout(timeoutId);
            leafletPromise = null;
            reject(new Error('Gagal memuat pustaka peta OpenStreetMap.'));
        };
        document.head.appendChild(script);
    });

    return leafletPromise;
}
