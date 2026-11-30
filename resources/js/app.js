/**
 * Nexus Cinema - Main JavaScript Gateway (Entry Point)
 */

import '../css/app.css';
import { initLucideIcons } from './modules/icons.js';
import { initTurboRouter } from './modules/turbo.js';
import { initHmrListener } from './modules/hmr.js';
import { initSwaggerUi } from './modules/swagger.js';
import { initAuthModule } from './modules/auth.js';
import { initBookingEngine } from './modules/booking-engine.js';
import { initTicketQrCodes } from './modules/ticket-qr.js';
import { initAdminDashboard } from './modules/admin.js';
import { initTheme } from './modules/theme.js';
import { initKioskScanner } from './modules/kiosk-scanner.js';

function bootApplication() {
  initTheme();
  initLucideIcons();
  initTurboRouter();
  initSwaggerUi();
  initAuthModule();
  initBookingEngine();
  initTicketQrCodes();
  initAdminDashboard();
  initKioskScanner();

  initHmrListener(() => {
    initLucideIcons();
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootApplication);
} else {
  bootApplication();
}

document.addEventListener('nexus:navigated', (e) => {
  initLucideIcons(e.detail?.container || document);
  initSwaggerUi();
  initAuthModule();
  initBookingEngine();
  initTicketQrCodes();
  initAdminDashboard();
  initTheme();
  initKioskScanner();
});

export { initLucideIcons } from './modules/icons.js';
export { initTurboRouter, NexusTurboRouter } from './modules/turbo.js';
export { initHmrListener, updateHmrBadge } from './modules/hmr.js';
export { initSwaggerUi } from './modules/swagger.js';
export { initAuthModule } from './modules/auth.js';
export { initBookingEngine, BookingEngine } from './modules/booking-engine.js';
export { initTicketQrCodes, renderQrToCanvas } from './modules/ticket-qr.js';
export { initAdminDashboard } from './modules/admin.js';
export { initTheme } from './modules/theme.js';
export { initKioskScanner } from './modules/kiosk-scanner.js';
export { showToast } from './modules/toast.js';
