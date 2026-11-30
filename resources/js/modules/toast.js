/**
 * Nexus Cinema - DaisyUI Toast Notification Helper
 */

import { initLucideIcons } from './icons.js';

const VARIANT_META = {
  success: { cls: 'alert-success', icon: 'check-circle-2' },
  error: { cls: 'alert-error', icon: 'alert-circle' },
  warning: { cls: 'alert-warning', icon: 'alert-triangle' },
  info: { cls: 'alert-info', icon: 'info' },
};

/**
 * Tampilkan toast notifikasi DaisyUI di pojok kanan bawah.
 *
 * @param {string} message
 * @param {'success'|'error'|'warning'|'info'} type
 * @param {number} durationMs
 */
export function showToast(message, type = 'info', durationMs = 4200) {
  const container = document.getElementById('nexus-toast-container');
  if (!container) return;

  const meta = VARIANT_META[type] || VARIANT_META.info;
  const alertEl = document.createElement('div');
  alertEl.setAttribute('role', 'alert');
  alertEl.className = `alert ${meta.cls} shadow-2xl pointer-events-auto max-w-sm transition-all duration-200`;

  const iconEl = document.createElement('i');
  iconEl.setAttribute('data-lucide', meta.icon);
  iconEl.className = 'w-5 h-5 shrink-0';

  const textEl = document.createElement('span');
  textEl.className = 'text-xs sm:text-sm font-medium';
  textEl.textContent = message;

  alertEl.appendChild(iconEl);
  alertEl.appendChild(textEl);
  container.appendChild(alertEl);

  initLucideIcons(alertEl);

  setTimeout(() => {
    alertEl.style.opacity = '0';
    alertEl.style.transform = 'translateY(8px)';
    setTimeout(() => alertEl.remove(), 220);
  }, durationMs);
}
