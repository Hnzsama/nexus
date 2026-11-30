/**
 * Nexus Cinema - Modular Auth & Profile Handler
 * Mengelola login, register, logout, lupa/reset password, verifikasi email, dan profil.
 */

import { initLucideIcons } from './icons.js';
import { showToast } from './toast.js';

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function renderAuthFeedback(type, message, extraHtml = '') {
  const box = document.getElementById('auth-feedback');
  if (!box) {
    showToast(message, type);
    return;
  }

  const clsMap = {
    success: 'alert alert-success alert-soft shadow-md',
    error: 'alert alert-error alert-soft shadow-md',
    warning: 'alert alert-warning alert-soft shadow-md',
    info: 'alert alert-info alert-soft shadow-md',
  };
  const iconMap = {
    success: 'check-circle-2',
    error: 'alert-circle',
    warning: 'alert-triangle',
    info: 'info',
  };

  box.className = clsMap[type] || clsMap.info;
  box.innerHTML = '';

  const icon = document.createElement('i');
  icon.setAttribute('data-lucide', iconMap[type] || 'info');
  icon.className = 'w-5 h-5 shrink-0';

  const wrapper = document.createElement('div');
  wrapper.className = 'space-y-1 text-xs sm:text-sm';

  const msgSpan = document.createElement('div');
  msgSpan.className = 'font-medium';
  msgSpan.textContent = message;
  wrapper.appendChild(msgSpan);

  if (extraHtml) {
    const extraEl = document.createElement('div');
    extraEl.innerHTML = extraHtml;
    wrapper.appendChild(extraEl);
  }

  box.appendChild(icon);
  box.appendChild(wrapper);
  initLucideIcons(box);
}

function extractErrorMessage(payload, fallback = 'Terjadi kesalahan saat memproses permintaan.') {
  if (!payload || typeof payload !== 'object') return fallback;
  if (payload.errors && typeof payload.errors === 'object') {
    const firstField = Object.values(payload.errors)[0];
    if (Array.isArray(firstField) && firstField.length > 0) {
      return String(firstField[0]);
    }
  }
  return payload.message || payload.error || fallback;
}

async function handleAuthFormSubmit(form) {
  const mode = form.dataset.authForm;
  const submitBtn = form.querySelector('button[type="submit"]');
  const originalHtml = submitBtn ? submitBtn.innerHTML : '';

  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="loading loading-spinner loading-xs"></span><span>Memproses...</span>';
  }

  try {
    const formData = new FormData(form);
    const isMultipart = form.enctype === 'multipart/form-data' || mode === 'profile-update';

    const fetchOptions = {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
    };

    if (isMultipart) {
      fetchOptions.body = formData;
    } else {
      const jsonBody = {};
      formData.forEach((value, key) => {
        if (key !== '_token') {
          jsonBody[key] = value;
        }
      });
      fetchOptions.headers['Content-Type'] = 'application/json';
      fetchOptions.body = JSON.stringify(jsonBody);
    }

    const res = await fetch(form.action, fetchOptions);
    const data = await res.json().catch(() => ({}));

    if (!res.ok || data.status === 'error') {
      renderAuthFeedback('error', extractErrorMessage(data));
      return;
    }

    if (mode === 'login') {
      renderAuthFeedback('success', data.message || 'Login berhasil! Mengalihkan...');
      const target = form.dataset.redirect || '/';
      setTimeout(() => {
        window.location.href = target;
      }, 450);
      return;
    }

    if (mode === 'register') {
      const verifNote = data.verification_token
        ? `<div class="font-mono text-xs mt-1">Kode verifikasi email Anda: <strong>${String(data.verification_token)}</strong></div>`
        : '';
      renderAuthFeedback('success', data.message || 'Registrasi berhasil! Mengalihkan...', verifNote);
      const target = form.dataset.redirect || '/';
      setTimeout(() => {
        window.location.href = target;
      }, 900);
      return;
    }

    if (mode === 'forgot-password') {
      const emailVal = String(formData.get('email') || '');
      const resetBase = form.dataset.resetUrl || '/reset-password';
      const tokenVal = String(data.reset_token || '');
      const linkUrl = `${resetBase}?email=${encodeURIComponent(emailVal)}&token=${encodeURIComponent(tokenVal)}`;
      const extra = tokenVal
        ? `<div class="font-mono text-xs mt-1 space-y-1">
             <div>Kode Token: <strong>${tokenVal}</strong> (berlaku s/d ${String(data.expires_at || '')})</div>
             <div><a href="${linkUrl}" class="link link-primary font-semibold">Lanjut ke Halaman Reset Password &rarr;</a></div>
           </div>`
        : '';
      renderAuthFeedback('success', data.message || 'Token reset berhasil dibuat.', extra);
      return;
    }

    if (mode === 'reset-password') {
      renderAuthFeedback('success', data.message || 'Password berhasil diperbarui! Mengalihkan ke login...');
      setTimeout(() => {
        window.location.href = form.dataset.redirect || '/login';
      }, 850);
      return;
    }

    if (mode === 'profile-update' || mode === 'verify-email') {
      renderAuthFeedback('success', data.message || 'Data akun berhasil diperbarui!');
      setTimeout(() => {
        window.location.reload();
      }, 700);
      return;
    }

    if (mode === 'change-password') {
      renderAuthFeedback('success', data.message || 'Password berhasil diperbarui.');
      form.reset();
    }
  } catch (err) {
    console.error('[AuthModule] Submit error:', err);
    renderAuthFeedback('error', 'Terjadi gangguan jaringan. Silakan coba beberapa saat lagi.');
  } finally {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalHtml;
      initLucideIcons(submitBtn);
    }
  }
}

async function handleLogout(btn) {
  const url = btn.dataset.logoutUrl || '/api/auth/logout';
  btn.disabled = true;
  try {
    await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
    });
  } catch (_) {
    // Tetap arahkan keluar
  }
  window.location.href = '/';
}

async function handleResendVerification(btn) {
  const url = btn.dataset.resendUrl || '/api/auth/resend-verification';
  const email = btn.dataset.email || '';
  btn.disabled = true;

  try {
    const res = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({ email }),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      renderAuthFeedback('error', extractErrorMessage(data));
      return;
    }
    const extra = data.verification_token
      ? `<div class="font-mono text-xs mt-1">Kode verifikasi baru: <strong>${String(data.verification_token)}</strong></div>`
      : '';
    renderAuthFeedback('success', data.message || 'Kode verifikasi baru dikirim.', extra);
  } catch (_) {
    renderAuthFeedback('error', 'Gagal mengirim ulang kode verifikasi.');
  } finally {
    btn.disabled = false;
  }
}

function initPasswordToggles() {
  document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    if (btn.dataset.pwBound === '1') return;
    btn.dataset.pwBound = '1';

    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const wrapper = btn.closest('label, .fieldset, div');
      const input = wrapper?.querySelector('input[type="password"], input[type="text"]');
      if (!input) return;

      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      btn.setAttribute('aria-label', showing ? 'Lihat kata sandi' : 'Sembunyikan kata sandi');

      const icon = btn.querySelector('i, svg');
      if (icon) {
        const nextIcon = document.createElement('i');
        nextIcon.setAttribute('data-lucide', showing ? 'eye' : 'eye-off');
        nextIcon.className = icon.getAttribute('class') || 'w-4 h-4';
        icon.replaceWith(nextIcon);
        initLucideIcons(btn);
      }
    });
  });
}

export function initAuthModule() {
  initPasswordToggles();

  document.querySelectorAll('form[data-auth-form]').forEach((form) => {
    if (form.dataset.authBound === '1') return;
    form.dataset.authBound = '1';
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      handleAuthFormSubmit(form);
    });
  });

  const logoutBtn = document.getElementById('btn-navbar-logout');
  if (logoutBtn && logoutBtn.dataset.authBound !== '1') {
    logoutBtn.dataset.authBound = '1';
    logoutBtn.addEventListener('click', () => handleLogout(logoutBtn));
  }

  const resendBtn = document.getElementById('btn-resend-verification');
  if (resendBtn && resendBtn.dataset.authBound !== '1') {
    resendBtn.dataset.authBound = '1';
    resendBtn.addEventListener('click', () => handleResendVerification(resendBtn));
  }
}
