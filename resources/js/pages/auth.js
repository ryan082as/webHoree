import { apiFetch, setSession } from '../core/api';
import { clearFieldErrors, showFieldErrors, showToast } from '../core/ui';

export function initAuthPage(currentUser) {
    const form = document.getElementById('form-auth');
    if (!form) return;

    if (currentUser) {
        if (currentUser.role === 'admin') {
            window.location.href = '/admin/pemilik';
            return;
        }
        if (currentUser.role === 'pemilik_umkm') {
            window.location.href = '/kelola';
            return;
        }
        window.location.href = '/';
        return;
    }

    const tabLogin = document.getElementById('tab-login');
    const tabRegister = document.getElementById('tab-register');
    const heading = document.getElementById('auth-heading');
    const subheading = document.getElementById('auth-subheading');
    const nameWrap = document.getElementById('field-name-wrap');
    const submitBtn = document.getElementById('btn-submit-auth');
    const alertBox = document.getElementById('auth-alert');
    const pwInput = document.getElementById('auth-password');
    const togglePwBtn = document.getElementById('btn-toggle-pw');

    let mode = 'login';

    function setMode(nextMode) {
        mode = nextMode;
        clearFieldErrors(form);
        alertBox?.classList.add('hidden');

        const isRegister = mode === 'register';
        tabLogin?.classList.toggle('bg-neo-mint', !isRegister);
        tabLogin?.classList.toggle('font-black', !isRegister);
        tabLogin?.classList.toggle('bg-neo-surface', isRegister);

        tabRegister?.classList.toggle('bg-neo-mint', isRegister);
        tabRegister?.classList.toggle('font-black', isRegister);
        tabRegister?.classList.toggle('bg-neo-surface', !isRegister);

        nameWrap?.classList.toggle('hidden', !isRegister);
        if (heading) heading.textContent = isRegister ? 'Daftar Pengguna Baru' : 'Masuk petaRasa';
        if (subheading) {
            subheading.textContent = isRegister
                ? 'Buat akun Pengguna untuk menulis, mengedit, dan mengelola ulasan gerai.'
                : 'Masuk sebagai Pengguna, Pemilik UMKM, atau Admin untuk mengakses fitur lengkap.';
        }
        if (submitBtn) submitBtn.textContent = isRegister ? 'Daftar Sekarang →' : 'Masuk →';
    }

    tabLogin?.addEventListener('click', () => setMode('login'));
    tabRegister?.addEventListener('click', () => setMode('register'));

    togglePwBtn?.addEventListener('click', () => {
        if (!pwInput) return;
        const hidden = pwInput.type === 'password';
        pwInput.type = hidden ? 'text' : 'password';
        togglePwBtn.textContent = hidden ? 'Tutup' : 'Lihat';
    });

    document.querySelectorAll('.quick-fill-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            setMode('login');
            document.getElementById('auth-email').value = btn.dataset.quickEmail || '';
            document.getElementById('auth-password').value = 'petarasa123';
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearFieldErrors(form);
        alertBox?.classList.add('hidden');

        const payload = {
            email: document.getElementById('auth-email')?.value || '',
            password: document.getElementById('auth-password')?.value || '',
        };
        if (mode === 'register') {
            payload.name = document.getElementById('auth-name')?.value || '';
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses...';
        }

        try {
            const endpoint = mode === 'register' ? '/auth/register' : '/auth/login';
            const res = await apiFetch(endpoint, {
                method: 'POST',
                body: JSON.stringify(payload),
                skipAuthRedirect: true,
            });

            setSession(res.token, res.user);
            showToast(res.message || 'Berhasil masuk!', 'success');

            const role = res.user?.role;
            setTimeout(() => {
                if (role === 'admin') window.location.href = '/admin/pemilik';
                else if (role === 'pemilik_umkm') window.location.href = '/kelola';
                else window.location.href = '/';
            }, 350);
        } catch (err) {
            if (err.status === 422 && err.errors) {
                showFieldErrors(form, err.errors);
            } else if (alertBox) {
                alertBox.textContent = err.message || 'Gagal autentikasi.';
                alertBox.classList.remove('hidden');
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = mode === 'register' ? 'Daftar Sekarang →' : 'Masuk →';
            }
        }
    });
}
