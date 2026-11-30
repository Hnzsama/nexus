/**
 * Nexus Cinema - Booking Client Engine, Clock Drift Timer, Custom Midtrans Core UI & Poller
 *
 * 1. State lokal kursi + pembatasan maksimal 6 kursi per transaksi.
 * 2. Kalkulasi subtotal & biaya admin sebelum pembayaran (QRIS 0.7%, BCA/BRI Rp 4.000).
 * 3. Sinkronisasi timer presisi dengan kompensasi clock drift (T_server - T_local).
 * 4. Custom DaisyUI Payment Modal (QRIS & BCA/BRI VA dinamis dari Midtrans Core API).
 * 5. Real-Time Seat Poller (15s) & Payment Status Poller (5s).
 */

import { initLucideIcons } from './icons.js';
import { renderQrToCanvas } from './ticket-qr.js';
import { showToast } from './toast.js';

function formatRupiah(amount) {
  return 'Rp ' + Math.round(Number(amount) || 0).toLocaleString('id-ID');
}

function parseServerTimestampMs(dateTimeStr) {
  if (!dateTimeStr) return Date.now();
  const normalized = String(dateTimeStr).trim().replace(' ', 'T');
  const parsed = Date.parse(normalized);
  return Number.isNaN(parsed) ? Date.now() : parsed;
}

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function calculateAdminFee(subtotal, method) {
  const ch = String(method || 'qris').toLowerCase();
  if (ch === 'bca' || ch === 'bri') {
    return {
      method: ch,
      label: `Biaya Admin (${ch.toUpperCase()} VA)`,
      adminFee: 4000,
      totalAmount: subtotal + 4000,
    };
  }
  const fee = Math.ceil(subtotal * 0.007);
  return {
    method: 'qris',
    label: 'Biaya Admin (QRIS 0.7%)',
    adminFee: fee,
    totalAmount: subtotal + fee,
  };
}

async function copyTextToClipboard(text, successMsg = 'Berhasil disalin!') {
  if (!text) return;
  try {
    await navigator.clipboard.writeText(text);
    showToast(successMsg, 'success', 2500);
  } catch (_) {
    showToast('Salin manual: ' + text, 'info', 4000);
  }
}

export class BookingEngine {
  /**
   * @param {HTMLElement} rootEl
   * @param {Record<string, any>} config
   */
  constructor(rootEl, config) {
    this.rootEl = rootEl;
    this.config = config;
    this.showtimeId = Number(config.showtimeId);
    this.basePrice = Number(config.basePrice || 0);
    this.maxSeats = Number(config.maxSeats || 6);

    /** @type {Map<number, any>} */
    this.seatsById = new Map();
    /** @type {Set<number>} */
    this.selectedSeatIds = new Set();

    this.serverOffsetMs = 0; // Δ_drift = T_server - T_local_client
    this.timerInterval = null;
    this.pollerInterval = null;
    this.paymentPollerInterval = null;
    this.warningShown = false;
    this.activeBooking = config.activeUnpaidBooking || null;

    this.boundVisibilityHandler = () => this.handleVisibilityChange();

    this.initDOMElements();
    this.syncServerTime(config.serverTime);
    this.ingestSeats(config.seats || [], false);
    this.bindEvents();
    this.updateSummaryUI();
    this.resumeExistingHoldIfAny();
    this.startSeatPoller();
  }

  initDOMElements() {
    this.gridEl = document.getElementById('seating-grid');
    this.btnCheckout = document.getElementById('btn-checkout');
    this.btnClearSeats = document.getElementById('btn-clear-seats');
    this.totalPriceEl = document.getElementById('total-price-display');
    this.breakdownEl = document.getElementById('price-breakdown-text');
    this.selectedCountEl = document.getElementById('selected-count');
    this.selectedBadgesEl = document.getElementById('selected-seats-badges');

    this.statAvailableEl = document.getElementById('stat-available');
    this.statHeldEl = document.getElementById('stat-held');
    this.statBookedEl = document.getElementById('stat-booked');

    this.timerContainer = document.getElementById('countdown-container');
    this.timerDisplay = document.getElementById('countdown-timer');
    this.payModalTimerEl = document.getElementById('pay-modal-timer');
    this.activeOrderEl = document.getElementById('active-order-number');
    this.btnReopenPayment = document.getElementById('btn-reopen-payment');

    // Modals
    this.modalConfirm = document.getElementById('modal-checkout-confirm');
    this.modalWarning = document.getElementById('modal-hold-warning');
    this.modalExpired = document.getElementById('modal-hold-expired');
    this.modalError = document.getElementById('modal-checkout-error');
    this.modalErrorMsg = document.getElementById('modal-error-message');
    this.modalPayment = document.getElementById('modal-custom-payment');

    this.confirmForm = document.getElementById('checkout-confirm-form');
  }

  bindEvents() {
    if (this.gridEl) {
      this.gridEl.addEventListener('click', (e) => {
        const btn = e.target.closest('button.seat-btn[data-seat-id]');
        if (!btn) return;
        const seatId = Number(btn.dataset.seatId);
        this.toggleSeatSelection(seatId);
      });
    }

    if (this.btnClearSeats) {
      this.btnClearSeats.addEventListener('click', () => {
        this.selectedSeatIds.clear();
        this.renderSeatGrid();
        this.updateSummaryUI();
      });
    }

    if (this.btnCheckout) {
      this.btnCheckout.addEventListener('click', () => this.openConfirmModal());
    }

    const cancelConfirmBtn = document.getElementById('btn-cancel-confirm');
    if (cancelConfirmBtn && this.modalConfirm) {
      cancelConfirmBtn.addEventListener('click', () => this.modalConfirm.close());
    }

    // Update biaya admin real-time saat memilih QRIS / BCA / BRI
    if (this.confirmForm) {
      this.confirmForm.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
        radio.addEventListener('change', () => this.updateConfirmFeePreview());
      });
      this.confirmForm.addEventListener('submit', (e) => {
        e.preventDefault();
        this.handleCheckoutSubmit();
      });
    }

    if (this.btnReopenPayment) {
      this.btnReopenPayment.addEventListener('click', () => {
        if (this.activeBooking) {
          this.openCustomPaymentModal(this.activeBooking);
        }
      });
    }

    const expiredRefreshBtn = document.getElementById('btn-expired-refresh');
    if (expiredRefreshBtn) {
      expiredRefreshBtn.addEventListener('click', async () => {
        this.modalExpired?.close();
        await this.refreshSeatLayout();
      });
    }

    const errorRefreshBtn = document.getElementById('btn-error-refresh');
    if (errorRefreshBtn) {
      errorRefreshBtn.addEventListener('click', () => {
        this.refreshSeatLayout();
      });
    }

    this.bindCustomPaymentModalEvents();
    document.addEventListener('visibilitychange', this.boundVisibilityHandler);
  }

  bindCustomPaymentModalEvents() {
    const closeBtn = document.getElementById('btn-pay-modal-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        this.stopPaymentStatusPoller();
        this.modalPayment?.close();
        showToast('Instruksi pembayaran disembunyikan. Timer hold 10 menit tetap berjalan.', 'info');
      });
    }

    const copyVaBtn = document.getElementById('btn-copy-va');
    if (copyVaBtn) {
      copyVaBtn.addEventListener('click', () => {
        const vaNum = document.getElementById('pay-va-number')?.textContent?.trim() || '';
        copyTextToClipboard(vaNum, 'Nomor Virtual Account disalin!');
      });
    }

    const copyQrisBtn = document.getElementById('btn-copy-qris');
    if (copyQrisBtn) {
      copyQrisBtn.addEventListener('click', () => {
        const qrStr = this.activeBooking?.payment_instruction?.qr_string || '';
        copyTextToClipboard(qrStr, 'Kode string QRIS disalin!');
      });
    }

    const checkStatusBtn = document.getElementById('btn-check-payment-status');
    if (checkStatusBtn) {
      checkStatusBtn.addEventListener('click', () => this.checkActiveOrderPaymentStatus(true));
    }

    const mockSettleBtn = document.getElementById('btn-mock-pay-success');
    if (mockSettleBtn) {
      mockSettleBtn.addEventListener('click', () => this.simulateMockSettlement());
    }
  }

  syncServerTime(serverTimeStr) {
    if (!serverTimeStr) return;
    const serverMs = parseServerTimestampMs(serverTimeStr);
    this.serverOffsetMs = serverMs - Date.now();
  }

  getSynchronizedNow() {
    return Date.now() + this.serverOffsetMs;
  }

  ingestSeats(seats, reconcileSelection = true) {
    const lostSeats = [];
    this.seatsById.clear();

    for (const seat of seats) {
      const id = Number(seat.id);
      this.seatsById.set(id, seat);
      if (reconcileSelection && this.selectedSeatIds.has(id) && seat.status !== 'AVAILABLE') {
        this.selectedSeatIds.delete(id);
        lostSeats.push(seat.code);
      }
    }

    if (lostSeats.length > 0) {
      showToast(
        `Kursi ${lostSeats.join(', ')} baru saja dipilih atau dibeli oleh pengguna lain.`,
        'warning',
        5000
      );
    }

    this.renderSeatGrid();
    this.updateSummaryUI();
  }

  toggleSeatSelection(seatId) {
    const seat = this.seatsById.get(seatId);
    if (!seat || seat.status !== 'AVAILABLE') {
      return;
    }

    if (this.selectedSeatIds.has(seatId)) {
      this.selectedSeatIds.delete(seatId);
    } else {
      if (this.selectedSeatIds.size >= this.maxSeats) {
        showToast(`Maksimal pemilihan ${this.maxSeats} kursi per transaksi untuk mencegah seat hoarding.`, 'warning');
        return;
      }
      this.selectedSeatIds.add(seatId);
    }

    this.updateSeatButtonVisual(seatId);
    this.updateSummaryUI();
  }

  getSeatVisualClasses(seat) {
    const id = Number(seat.id);
    const status = String(seat.status);
    const isMine = Boolean(seat.is_mine);
    const baseShape =
      'seat-btn btn btn-xs sm:btn-sm w-8 sm:w-10 rounded-t-lg rounded-b-sm font-mono transition-all duration-150';

    if (status === 'BOOKED') {
      return {
        cls: `${baseShape} btn-error btn-soft btn-disabled opacity-50 line-through`,
        disabled: true,
      };
    }

    if (status === 'HELD') {
      return {
        cls: isMine
          ? `${baseShape} btn-warning text-warning-content font-bold shadow-md ring-2 ring-warning/50`
          : `${baseShape} btn-warning text-warning-content font-bold cursor-not-allowed opacity-85`,
        disabled: true,
      };
    }

    if (this.selectedSeatIds.has(id)) {
      return {
        cls: `${baseShape} btn-primary text-primary-content font-bold shadow-lg shadow-primary/40 ring-2 ring-primary/70 scale-105`,
        disabled: false,
      };
    }

    if (seat.type === 'SWEETBOX') {
      return {
        cls: `${baseShape} btn-soft btn-secondary border border-secondary/60 hover:bg-secondary/35 hover:border-secondary`,
        disabled: false,
      };
    }

    return {
      cls: `${baseShape} bg-base-300 border border-base-content/30 text-base-content hover:bg-primary/25 hover:border-primary hover:text-primary`,
      disabled: false,
    };
  }

  updateSeatButtonVisual(seatId) {
    if (!this.gridEl) return;
    const seat = this.seatsById.get(seatId);
    const btn = this.gridEl.querySelector(`button.seat-btn[data-seat-id="${seatId}"]`);
    if (!seat || !btn) return;

    const { cls, disabled } = this.getSeatVisualClasses(seat);
    btn.className = cls;
    btn.disabled = disabled;
    if (disabled) {
      btn.setAttribute('aria-disabled', 'true');
    } else {
      btn.removeAttribute('aria-disabled');
    }
  }

  renderSeatGrid() {
    if (!this.gridEl) return;
    for (const seat of this.seatsById.values()) {
      this.updateSeatButtonVisual(Number(seat.id));
    }
  }

  updateSummaryUI() {
    const selectedSeats = Array.from(this.selectedSeatIds)
      .map((id) => this.seatsById.get(id))
      .filter(Boolean)
      .sort((a, b) => {
        if (a.row !== b.row) return a.row.localeCompare(b.row);
        return a.number - b.number;
      });

    const count = selectedSeats.length;
    const subtotal = count * this.basePrice;

    if (this.selectedCountEl) {
      this.selectedCountEl.textContent = String(count);
    }
    if (this.totalPriceEl) {
      this.totalPriceEl.textContent = formatRupiah(subtotal);
    }
    if (this.breakdownEl) {
      this.breakdownEl.textContent = `Subtotal ${formatRupiah(subtotal)} • Biaya admin QRIS 0.7% / Bank VA Rp 4.000`;
    }
    if (this.btnCheckout) {
      this.btnCheckout.disabled = count === 0;
    }
    if (this.btnClearSeats) {
      this.btnClearSeats.classList.toggle('hidden', count === 0);
    }

    if (this.selectedBadgesEl) {
      this.selectedBadgesEl.innerHTML = '';
      if (count === 0) {
        const emptySpan = document.createElement('span');
        emptySpan.className = 'text-xs text-base-content/50';
        emptySpan.textContent = 'Klik kursi pada denah di atas (maks. 6 kursi)';
        this.selectedBadgesEl.appendChild(emptySpan);
      } else {
        for (const s of selectedSeats) {
          const badge = document.createElement('button');
          badge.type = 'button';
          badge.className =
            'badge badge-primary font-mono font-bold badge-sm gap-1 cursor-pointer hover:badge-error transition-colors';
          badge.title = `Hapus pilihan ${s.code}`;
          badge.textContent = `${s.code} ×`;
          badge.addEventListener('click', () => this.toggleSeatSelection(Number(s.id)));
          this.selectedBadgesEl.appendChild(badge);
        }
      }
    }
  }

  updateSummaryStats(summary) {
    if (!summary) return;
    if (this.statAvailableEl) this.statAvailableEl.textContent = String(summary.available ?? 0);
    if (this.statHeldEl) this.statHeldEl.textContent = String(summary.held ?? 0);
    if (this.statBookedEl) this.statBookedEl.textContent = String(summary.booked ?? 0);
  }

  getSelectedPaymentMethod() {
    const checked = this.confirmForm?.querySelector('input[name="payment_method"]:checked');
    return checked ? String(checked.value) : 'qris';
  }

  updateConfirmFeePreview() {
    const subtotal = this.selectedSeatIds.size * this.basePrice;
    const fee = calculateAdminFee(subtotal, this.getSelectedPaymentMethod());

    const subEl = document.getElementById('modal-summary-subtotal');
    const feeLabelEl = document.getElementById('modal-summary-fee-label');
    const feeEl = document.getElementById('modal-summary-fee');
    const totalEl = document.getElementById('modal-summary-total');

    if (subEl) subEl.textContent = formatRupiah(fee.subtotal);
    if (feeLabelEl) feeLabelEl.textContent = fee.label;
    if (feeEl) feeEl.textContent = formatRupiah(fee.adminFee);
    if (totalEl) totalEl.textContent = formatRupiah(fee.totalAmount);
  }

  openConfirmModal() {
    if (this.selectedSeatIds.size === 0 || !this.modalConfirm) return;

    const codes = Array.from(this.selectedSeatIds)
      .map((id) => this.seatsById.get(id)?.code)
      .filter(Boolean);

    const seatsEl = document.getElementById('modal-summary-seats');
    if (seatsEl) seatsEl.textContent = codes.join(', ');
    this.updateConfirmFeePreview();

    this.modalConfirm.showModal();
  }

  async handleCheckoutSubmit() {
    if (this.selectedSeatIds.size === 0) return;

    const submitBtn = document.getElementById('btn-confirm-lock-pay');
    const originalHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML =
        '<span class="loading loading-spinner loading-xs"></span><span>Membuat Pembayaran Midtrans...</span>';
    }

    const nameInput = document.getElementById('checkout-name');
    const emailInput = document.getElementById('checkout-email');
    const phoneInput = document.getElementById('checkout-phone');
    const paymentMethod = this.getSelectedPaymentMethod();

    try {
      const response = await fetch(this.config.checkoutUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({
          showtime_id: this.showtimeId,
          seat_ids: Array.from(this.selectedSeatIds),
          payment_method: paymentMethod,
          customer_name: nameInput?.value?.trim() || '',
          customer_email: emailInput?.value?.trim() || '',
          customer_phone: phoneInput?.value?.trim() || '',
        }),
      });

      const rawText = await response.text();
      let payload = null;
      try {
        payload = rawText ? JSON.parse(rawText) : null;
      } catch (parseErr) {
        console.error('[BookingEngine] Non-JSON checkout response:', {
          status: response.status,
          url: response.url,
          redirected: response.redirected,
          bodyPreview: rawText.slice(0, 500),
        });
      }

      if (response.status === 401) {
        window.location.href = this.config.loginUrl;
        return;
      }

      if (!response.ok || !payload || typeof payload !== 'object' || payload.status === 'error') {
        this.modalConfirm?.close();
        let errMsg =
          (payload && typeof payload === 'object' && payload.message) ||
          `Server mengembalikan respons tidak valid (HTTP ${response.status}).`;
        if (payload?.errors && typeof payload.errors === 'object') {
          const firstErr = Object.values(payload.errors)[0];
          if (Array.isArray(firstErr) && firstErr.length > 0) {
            errMsg = String(firstErr[0]);
          }
        }
        if (this.modalErrorMsg) {
          this.modalErrorMsg.textContent = errMsg;
        }
        this.modalError?.showModal();
        await this.refreshSeatLayout();
        return;
      }

      const booking = payload.data && typeof payload.data === 'object' ? payload.data : payload;
      if (!booking || !booking.order_number) {
        this.modalConfirm?.close();
        if (this.modalErrorMsg) {
          this.modalErrorMsg.textContent = 'Data transaksi Midtrans tidak lengkap dari server (order_number kosong).';
        }
        this.modalError?.showModal();
        await this.refreshSeatLayout();
        return;
      }

      this.activeBooking = booking;
      this.modalConfirm?.close();
      this.selectedSeatIds.clear();
      await this.refreshSeatLayout();

      // Jalankan synchronized countdown timer 10 menit
      this.warningShown = false;
      this.startVisualCountdown(booking.expires_at, booking.expires_in_seconds || 600, booking.order_number);

      // Tampilkan Custom Payment UI (QRIS / BCA VA / BRI VA)
      this.openCustomPaymentModal(booking);
    } catch (err) {
      console.error('[BookingEngine] Checkout error:', err);
      this.modalConfirm?.close();
      if (this.modalErrorMsg) {
        this.modalErrorMsg.textContent = 'Terjadi gangguan jaringan saat menghubungi server checkout.';
      }
      this.modalError?.showModal();
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalHtml;
        initLucideIcons(submitBtn);
      }
    }
  }

  resumeExistingHoldIfAny() {
    if (this.activeBooking && this.activeBooking.expires_at) {
      this.startVisualCountdown(this.activeBooking.expires_at, 600, this.activeBooking.order_number);
      return;
    }

    let maxRemaining = 0;
    for (const seat of this.seatsById.values()) {
      if (seat.status === 'HELD' && seat.is_mine && Number(seat.remaining_seconds || 0) > maxRemaining) {
        maxRemaining = Number(seat.remaining_seconds);
      }
    }
    if (maxRemaining > 0) {
      this.startVisualCountdown(null, maxRemaining, 'AKTIF');
      if (this.btnReopenPayment) {
        this.btnReopenPayment.classList.add('hidden');
      }
    }
  }

  startVisualCountdown(expiresAtStr, fallbackSeconds = 600, orderNumber = '-') {
    if (this.timerContainer) {
      this.timerContainer.classList.remove('hidden', 'alert-error');
      this.timerContainer.classList.add('alert-warning');
    }
    if (this.activeOrderEl && orderNumber) {
      this.activeOrderEl.textContent = orderNumber;
    }
    if (this.btnReopenPayment) {
      this.btnReopenPayment.disabled = false;
      this.btnReopenPayment.classList.toggle('hidden', !this.activeBooking);
    }

    const targetEndTime = expiresAtStr
      ? parseServerTimestampMs(expiresAtStr)
      : this.getSynchronizedNow() + fallbackSeconds * 1000;

    clearInterval(this.timerInterval);
    const updateTick = () => {
      const remainingMs = targetEndTime - this.getSynchronizedNow();

      if (remainingMs <= 0) {
        clearInterval(this.timerInterval);
        this.timerInterval = null;
        this.stopPaymentStatusPoller();
        if (this.timerDisplay) this.timerDisplay.textContent = '00:00';
        if (this.payModalTimerEl) this.payModalTimerEl.textContent = '00:00';
        if (this.btnReopenPayment) this.btnReopenPayment.disabled = true;
        if (this.btnCheckout) this.btnCheckout.disabled = true;
        this.activeBooking = null;

        this.modalPayment?.close();
        this.modalExpired?.showModal();
        this.refreshSeatLayout();
        return;
      }

      const totalSec = Math.ceil(remainingMs / 1000);
      const minutes = String(Math.floor(totalSec / 60)).padStart(2, '0');
      const seconds = String(totalSec % 60).padStart(2, '0');
      const formatted = `${minutes}:${seconds}`;

      if (this.timerDisplay) this.timerDisplay.textContent = formatted;
      if (this.payModalTimerEl) this.payModalTimerEl.textContent = formatted;

      if (totalSec <= 120 && !this.warningShown) {
        this.warningShown = true;
        if (this.timerContainer) {
          this.timerContainer.classList.remove('alert-warning');
          this.timerContainer.classList.add('alert-error');
        }
        if (this.modalWarning && !this.modalPayment?.open) {
          this.modalWarning.showModal();
        }
      }
    };

    updateTick();
    this.timerInterval = setInterval(updateTick, 250);
  }

  openCustomPaymentModal(booking) {
    if (!this.modalPayment || !booking || !booking.order_number) return;

    const instruction = booking.payment_instruction || {};
    const channel = String(instruction.channel || booking.payment_method || 'qris').toLowerCase();
    const orderNumber = String(booking.order_number || '');

    const channelBadgeEl = document.getElementById('pay-channel-badge');
    const orderEl = document.getElementById('pay-order-number');
    const subEl = document.getElementById('pay-subtotal');
    const feeEl = document.getElementById('pay-admin-fee');
    const totalEl = document.getElementById('pay-total-amount');
    const viewOrderBtn = document.getElementById('btn-pay-view-order');

    if (channelBadgeEl) {
      channelBadgeEl.textContent = channel === 'qris' ? 'QRIS' : `${channel.toUpperCase()} VA`;
    }
    if (orderEl) orderEl.textContent = orderNumber;
    if (subEl) subEl.textContent = formatRupiah(booking.subtotal ?? booking.total_amount ?? 0);
    if (feeEl) feeEl.textContent = formatRupiah(booking.admin_fee ?? 0);
    if (totalEl) totalEl.textContent = formatRupiah(booking.total_amount ?? 0);
    if (viewOrderBtn) viewOrderBtn.setAttribute('href', `/orders/${encodeURIComponent(orderNumber)}`);

    document.querySelectorAll('.btn-modal-switch-method').forEach((btn) => {
      const m = btn.getAttribute('data-modal-switch-method');
      btn.classList.toggle('btn-primary', m === channel);
      btn.classList.toggle('btn-outline', m !== channel);
      if (btn.dataset.bound !== '1') {
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
          const targetMethod = btn.getAttribute('data-modal-switch-method');
          if (targetMethod) this.switchPaymentMethod(targetMethod);
        });
      }
    });

    const qrisPanel = document.getElementById('pay-qris-panel');
    const vaPanel = document.getElementById('pay-va-panel');

    if (channel === 'qris') {
      qrisPanel?.classList.remove('hidden');
      vaPanel?.classList.add('hidden');

      const qrImg = document.getElementById('pay-qris-img');
      const qrCanvas = document.getElementById('pay-qris-canvas');
      const qrUrl = instruction.qr_url || '';
      const qrString = instruction.qr_string || orderNumber;

      if (qrUrl && qrImg) {
        qrImg.src = qrUrl;
        qrImg.classList.remove('hidden');
        qrCanvas?.classList.add('hidden');
        qrImg.onerror = () => {
          qrImg.classList.add('hidden');
          if (qrCanvas) {
            qrCanvas.classList.remove('hidden');
            renderQrToCanvas(qrCanvas, qrString);
          }
        };
      } else if (qrCanvas) {
        qrImg?.classList.add('hidden');
        qrCanvas.classList.remove('hidden');
        renderQrToCanvas(qrCanvas, qrString);
      }
    } else {
      qrisPanel?.classList.add('hidden');
      vaPanel?.classList.remove('hidden');

      const bankLabel = document.getElementById('pay-va-bank-label');
      const vaNumEl = document.getElementById('pay-va-number');
      const simLink = document.getElementById('link-va-simulator');

      if (bankLabel) bankLabel.textContent = `${channel.toUpperCase()} Virtual Account`;
      if (vaNumEl) vaNumEl.textContent = instruction.va_number || '-';
      if (simLink) {
        simLink.setAttribute(
          'href',
          channel === 'bri'
            ? 'https://simulator.sandbox.midtrans.com/bri/va/index'
            : 'https://simulator.sandbox.midtrans.com/bca/va/index'
        );
      }
    }

    this.modalPayment.showModal();
    initLucideIcons(this.modalPayment);
    this.startPaymentStatusPoller();
  }

  async switchPaymentMethod(newMethod) {
    const orderNumber = this.activeBooking?.order_number;
    if (!orderNumber || String(this.activeBooking?.payment_method || '').toLowerCase() === newMethod) {
      return;
    }

    const buttons = document.querySelectorAll('.btn-modal-switch-method');
    buttons.forEach((b) => {
      b.disabled = true;
    });

    try {
      const res = await fetch(`/api/orders/${encodeURIComponent(orderNumber)}/change-payment`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ payment_method: newMethod }),
      });

      const data = await res.json().catch(() => ({}));
      if (!res.ok || data.status === 'error' || !data.data) {
        showToast(data.message || 'Gagal mengganti metode pembayaran.', 'error');
        return;
      }

      this.activeBooking = data.data;
      this.openCustomPaymentModal(this.activeBooking);
      showToast(`Metode pembayaran diubah ke ${newMethod.toUpperCase()}.`, 'success');
    } catch {
      showToast('Gangguan jaringan saat mengganti metode pembayaran.', 'error');
    } finally {
      buttons.forEach((b) => {
        b.disabled = false;
      });
    }
  }

  startPaymentStatusPoller() {
    this.stopPaymentStatusPoller();
    this.paymentPollerInterval = setInterval(() => {
      if (!document.hidden && this.modalPayment?.open && this.activeBooking?.order_number) {
        this.checkActiveOrderPaymentStatus(false);
      }
    }, 5000);
  }

  stopPaymentStatusPoller() {
    clearInterval(this.paymentPollerInterval);
    this.paymentPollerInterval = null;
  }

  async checkActiveOrderPaymentStatus(manual = false) {
    const orderNumber = this.activeBooking?.order_number;
    if (!orderNumber) return;

    const btn = document.getElementById('btn-check-payment-status');
    const statusText = document.getElementById('pay-poll-status');
    if (manual && btn) btn.disabled = true;

    try {
      const url = `${this.config.statusUrlBase}/${encodeURIComponent(orderNumber)}/status`;
      const res = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const data = await res.json().catch(() => ({}));

      if (res.ok && data.paid) {
        this.stopPaymentStatusPoller();
        clearInterval(this.timerInterval);
        if (statusText) statusText.textContent = 'Pembayaran diterima! Mengalihkan ke E-Tiket...';
        window.location.href = `/orders/${encodeURIComponent(orderNumber)}?paid=1`;
        return;
      }

      if (res.ok && (data.order_status === 'EXPIRED' || data.order_status === 'CANCELLED')) {
        this.stopPaymentStatusPoller();
        clearInterval(this.timerInterval);
        this.modalPayment?.close();
        this.modalExpired?.showModal();
        await this.refreshSeatLayout();
        return;
      }

      if (manual) {
        showToast('Pembayaran belum masuk (masih PENDING). Selesaikan transfer lalu cek kembali.', 'info');
      }
    } catch (err) {
      if (manual) {
        showToast('Gagal memeriksa status pembayaran.', 'error');
      }
    } finally {
      if (manual && btn) btn.disabled = false;
    }
  }

  async simulateMockSettlement() {
    const orderNumber = this.activeBooking?.order_number;
    if (!orderNumber) return;

    const btn = document.getElementById('btn-mock-pay-success');
    if (btn) btn.disabled = true;

    try {
      const res = await fetch(`${this.config.simulateUrlBase}/${encodeURIComponent(orderNumber)}/simulate-payment`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ transaction_status: 'settlement' }),
      });

      if (res.ok) {
        this.stopPaymentStatusPoller();
        clearInterval(this.timerInterval);
        window.location.href = `/orders/${encodeURIComponent(orderNumber)}?paid=1`;
      } else {
        const data = await res.json().catch(() => ({}));
        showToast(data.message || 'Gagal mensimulasikan pembayaran.', 'error');
      }
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  async refreshSeatLayout() {
    try {
      const res = await fetch(this.config.seatsApiUrl, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      if (!res.ok) return;
      const payload = await res.json();
      const data = payload.data;
      if (!data) return;

      this.syncServerTime(data.server_time);
      this.updateSummaryStats(data.summary);
      this.ingestSeats(data.seats || [], true);
    } catch (err) {
      console.warn('[BookingEngine] Poller fetch skipped:', err);
    }
  }

  startSeatPoller() {
    clearInterval(this.pollerInterval);
    this.pollerInterval = setInterval(() => {
      if (!document.hidden) {
        this.refreshSeatLayout();
      }
    }, 15000);
  }

  handleVisibilityChange() {
    if (!document.hidden) {
      this.refreshSeatLayout();
    }
  }

  destroy() {
    clearInterval(this.timerInterval);
    clearInterval(this.pollerInterval);
    this.stopPaymentStatusPoller();
    document.removeEventListener('visibilitychange', this.boundVisibilityHandler);
  }
}

let activeBookingEngine = null;

function bindOrderDetailActions() {
  // Tombol copy VA pada halaman order-detail
  document.querySelectorAll('.btn-copy-text[data-copy-text]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', () => {
      copyTextToClipboard(btn.dataset.copyText || '', 'Nomor Virtual Account disalin!');
    });
  });

  // Tombol cek status pembayaran pada halaman order-detail
  const checkBtn = document.getElementById('btn-order-check-status');
  if (checkBtn && checkBtn.dataset.bound !== '1') {
    checkBtn.dataset.bound = '1';
    checkBtn.addEventListener('click', async () => {
      const statusUrl = checkBtn.dataset.statusUrl;
      const orderNumber = checkBtn.dataset.orderNumber;
      if (!statusUrl) return;

      checkBtn.disabled = true;
      try {
        const res = await fetch(statusUrl, {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.paid) {
          window.location.href = `/orders/${encodeURIComponent(orderNumber)}?paid=1`;
          return;
        }
        if (res.ok && (data.order_status === 'EXPIRED' || data.order_status === 'CANCELLED')) {
          window.location.reload();
          return;
        }
        showToast('Pembayaran masih berstatus PENDING. Selesaikan pembayaran terlebih dahulu.', 'info');
      } finally {
        checkBtn.disabled = false;
      }
    });
  }

  // Tombol simulasi lunas khusus mode mock pada halaman order-detail
  const mockBtn = document.getElementById('btn-order-mock-settle');
  if (mockBtn && mockBtn.dataset.bound !== '1') {
    mockBtn.dataset.bound = '1';
    mockBtn.addEventListener('click', async () => {
      const orderNumber = mockBtn.dataset.orderNumber;
      mockBtn.disabled = true;
      try {
        const res = await fetch(`/orders/${encodeURIComponent(orderNumber)}/simulate-payment`, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
          },
          body: JSON.stringify({ transaction_status: 'settlement' }),
        });
        if (res.ok) {
          window.location.href = `/orders/${encodeURIComponent(orderNumber)}?paid=1`;
        } else {
          const data = await res.json().catch(() => ({}));
          showToast(data.message || 'Gagal mensimulasikan pembayaran.', 'error');
        }
      } finally {
        mockBtn.disabled = false;
      }
    });
  }

  // Tombol ganti metode pembayaran pada halaman order-detail
  document.querySelectorAll('.btn-order-switch-method').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', async () => {
      if (btn.classList.contains('btn-primary')) return;
      const changeUrl = btn.dataset.changeUrl;
      const method = btn.dataset.paymentMethod;
      if (!changeUrl || !method) return;

      const allBtns = document.querySelectorAll('.btn-order-switch-method');
      allBtns.forEach((b) => {
        b.disabled = true;
      });

      try {
        const res = await fetch(changeUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
          },
          body: JSON.stringify({ payment_method: method }),
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.status === 'success') {
          showToast(`Metode pembayaran diubah ke ${method.toUpperCase()}. Memuat ulang...`, 'success');
          window.location.reload();
        } else {
          showToast(data.message || 'Gagal mengganti metode pembayaran.', 'error');
          allBtns.forEach((b) => {
            b.disabled = false;
          });
        }
      } catch {
        showToast('Gangguan jaringan saat mengganti metode pembayaran.', 'error');
        allBtns.forEach((b) => {
          b.disabled = false;
        });
      }
    });
  });
}

export function initBookingEngine() {
  if (activeBookingEngine) {
    activeBookingEngine.destroy();
    activeBookingEngine = null;
  }

  const rootEl = document.getElementById('booking-engine-root');
  if (rootEl) {
    try {
      const config = JSON.parse(rootEl.getAttribute('data-booking-config') || '{}');
      activeBookingEngine = new BookingEngine(rootEl, config);
    } catch (err) {
      console.error('[BookingEngine] Invalid config JSON:', err);
    }
  }

  bindOrderDetailActions();
}
