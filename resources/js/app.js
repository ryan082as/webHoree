import { apiFetch, clearSession, getToken, syncCurrentUser } from './core/api';
import { consumeFlashToast, openConfirmModal, setFlashToast, showToast } from './core/ui';
import { initBerandaPage } from './pages/beranda';
import { initDetailPage } from './pages/detail';
import { initAuthPage } from './pages/auth';
import { initKelolaPage } from './pages/kelola';
import { initAdminPemilikPage } from './pages/admin-pemilik';

const ROLE_LABELS = {
    pengguna: 'PENGGUNA',
    pemilik_umkm: 'PEMILIK UMKM',
    admin: 'ADMIN',
};

function revealAppShell() {
    document.getElementById('app-header')?.classList.remove('hidden');
    document.getElementById('app-main')?.classList.remove('hidden');
    document.getElementById('app-footer')?.classList.remove('hidden');
}

function redirectByRole(user) {
    if (user?.role === 'admin') {
        window.location.replace('/admin/pemilik');
    } else if (user?.role === 'pemilik_umkm') {
        window.location.replace('/kelola');
    } else {
        window.location.replace('/');
    }
}

function renderNavbar(user) {
    const page = document.body.dataset.page || '';
    const userEl = document.getElementById('nav-auth-user');
    const nameEl = document.getElementById('nav-user-name');
    const roleEl = document.getElementById('nav-user-role');
    const mobileInfo = document.getElementById('mobile-user-info');
    const mobileLabel = document.getElementById('mobile-user-label');

    const navKelolaDesktop = document.getElementById('nav-kelola-desktop');
    const navKelolaMobile = document.getElementById('nav-kelola-mobile');
    const navAdminDesktop = document.getElementById('nav-admin-desktop');
    const navAdminMobile = document.getElementById('nav-admin-mobile');

    // Highlight active nav item
    document.querySelectorAll('[data-nav]').forEach((link) => {
        if (link.getAttribute('data-nav') === page) {
            link.classList.add('border-neo-ink', 'bg-white');
        }
    });

    if (user && getToken()) {
        userEl?.classList.remove('hidden');
        userEl?.classList.add('flex');

        if (nameEl) nameEl.textContent = user.name || user.email;
        if (roleEl) roleEl.textContent = ROLE_LABELS[user.role] || user.role;

        mobileInfo?.classList.remove('hidden');
        if (mobileLabel) mobileLabel.textContent = `${user.name} (${ROLE_LABELS[user.role] || user.role})`;

        const isOwner = user.role === 'pemilik_umkm';
        const isAdmin = user.role === 'admin';

        navKelolaDesktop?.classList.toggle('hidden', !isOwner);
        navKelolaMobile?.classList.toggle('hidden', !isOwner);
        navKelolaMobile?.classList.toggle('block', isOwner);

        navAdminDesktop?.classList.toggle('hidden', !isAdmin);
        navAdminMobile?.classList.toggle('hidden', !isAdmin);
        navAdminMobile?.classList.toggle('block', isAdmin);
    } else {
        userEl?.classList.add('hidden');
        userEl?.classList.remove('flex');
        mobileInfo?.classList.add('hidden');

        navKelolaDesktop?.classList.add('hidden');
        navKelolaMobile?.classList.add('hidden');
        navAdminDesktop?.classList.add('hidden');
        navAdminMobile?.classList.add('hidden');
    }
}

async function handleLogout() {
    const confirmed = await openConfirmModal({
        title: 'Konfirmasi Keluar',
        message: 'Keluar dari sesi petaRasa?',
        confirmLabel: 'Keluar',
        variant: 'danger',
    });

    if (!confirmed) return;

    try {
        await apiFetch('/auth/logout', { method: 'POST', skipAuthRedirect: true });
    } catch {
        // Token tetap dibersihkan di sisi klien meski sudah kedaluwarsa di server
    } finally {
        clearSession();
        renderNavbar(null);
        setFlashToast('Sesi diakhiri.', 'info');
        window.location.replace('/login');
    }
}

function setupGlobalEvents() {
    window.addEventListener('petarasa:toast', (e) => {
        const { message, type } = e.detail || {};
        if (message) showToast(message, type || 'info');
    });

    window.addEventListener('petarasa:auth-changed', (e) => {
        renderNavbar(e.detail?.user || null);
    });

    document.getElementById('btn-logout-desktop')?.addEventListener('click', handleLogout);

    const mobileBtn = document.getElementById('btn-mobile-menu');
    const mobileDrawer = document.getElementById('mobile-nav-drawer');
    mobileBtn?.addEventListener('click', () => {
        const isHidden = mobileDrawer?.classList.toggle('hidden');
        mobileBtn.setAttribute('aria-expanded', String(!isHidden));
    });
}

async function bootstrapApp() {
    const page = document.body.dataset.page || 'beranda';
    setupGlobalEvents();

    const hadToken = Boolean(getToken());
    const verifiedUser = hadToken ? await syncCurrentUser() : null;

    // Wajib autentikasi untuk seluruh halaman selain /login
    if (page !== 'auth' && !verifiedUser) {
        clearSession();
        if (hadToken) {
            setFlashToast('Sesi berakhir. Masuk kembali untuk melanjutkan.', 'error');
        }
        window.location.replace('/login');
        return;
    }

    // Jika sudah masuk dan membuka /login, arahkan ke halaman sesuai peran
    if (page === 'auth' && verifiedUser) {
        redirectByRole(verifiedUser);
        return;
    }

    revealAppShell();
    renderNavbar(verifiedUser);
    consumeFlashToast();

    switch (page) {
        case 'beranda':
            initBerandaPage();
            break;
        case 'detail':
            initDetailPage(verifiedUser);
            break;
        case 'auth':
            initAuthPage(verifiedUser);
            break;
        case 'kelola':
            initKelolaPage(verifiedUser);
            break;
        case 'admin-pemilik':
            initAdminPemilikPage(verifiedUser);
            break;
        default:
            break;
    }
}

document.addEventListener('DOMContentLoaded', bootstrapApp);
