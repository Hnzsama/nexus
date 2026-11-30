/**
 * Nexus Cinema - Public Kiosk Camera QR Scanner & Physical Ticket Printer Simulation
 * Menggunakan WebRTC getUserMedia + jsQR untuk membaca QR terenkripsi (NXQR1.*) secara real-time.
 */
import jsQR from 'jsqr';
import { renderQrToCanvas } from './ticket-qr';

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? (meta.getAttribute('content') || '') : '';
}

class KioskScanner {
  constructor(rootEl) {
    this.root = rootEl;
    this.scanUrl = rootEl.dataset.scanUrl || '/api/kiosk/scan';
    this.video = document.getElementById('kiosk-video');
    this.canvas = document.getElementById('kiosk-scan-canvas');
    this.ctx = this.canvas ? this.canvas.getContext('2d', { willReadFrequently: true }) : null;

    this.btnStart = document.getElementById('btn-kiosk-start-cam');
    this.btnStop = document.getElementById('btn-kiosk-stop-cam');
    this.camSelect = document.getElementById('kiosk-camera-select');
    this.camStatus = document.getElementById('kiosk-cam-status');
    this.camPlaceholder = document.getElementById('kiosk-cam-placeholder');
    this.scanOverlay = document.getElementById('kiosk-scan-overlay');
    this.feedbackEl = document.getElementById('kiosk-scan-feedback');

    this.manualForm = document.getElementById('kiosk-manual-form');
    this.manualInput = document.getElementById('kiosk-manual-input');

    this.ticketEmpty = document.getElementById('kiosk-ticket-empty');
    this.ticketCard = document.getElementById('kiosk-printable-ticket');
    this.btnPrint = document.getElementById('btn-kiosk-print');
    this.btnRescan = document.getElementById('btn-kiosk-rescan');

    this.stream = null;
    this.rafId = null;
    this.isProcessing = false;
    this.pausedForResult = false;

    this.bindEvents();
  }

  bindEvents() {
    this.btnStart?.addEventListener('click', () => this.startCamera());
    this.btnStop?.addEventListener('click', () => this.stopCamera());
    this.camSelect?.addEventListener('change', () => {
      if (this.stream) {
        this.startCamera(this.camSelect.value);
      }
    });

    this.manualForm?.addEventListener('submit', (e) => {
      e.preventDefault();
      const val = this.manualInput?.value?.trim() || '';
      if (val) {
        this.verifyQrPayload(val);
      }
    });

    this.btnPrint?.addEventListener('click', () => {
      window.print();
    });

    this.btnRescan?.addEventListener('click', () => {
      this.pausedForResult = false;
      this.btnRescan?.classList.add('hidden');
      this.setFeedback('', null);
      if (this.stream) {
        this.setCamStatus('Memindai...', 'badge-success');
      }
    });
  }

  async populateCameras() {
    if (!navigator.mediaDevices?.enumerateDevices || !this.camSelect) return;
    try {
      const devices = await navigator.mediaDevices.enumerateDevices();
      const videoInputs = devices.filter((d) => d.kind === 'videoinput');
      if (videoInputs.length > 1) {
        const current = this.camSelect.value;
        this.camSelect.innerHTML = videoInputs
          .map((d, idx) => `<option value="${d.deviceId}">${d.label || `Kamera ${idx + 1}`}</option>`)
          .join('');
        if (current) this.camSelect.value = current;
        this.camSelect.classList.remove('hidden');
      }
    } catch {
      // Ignore enumerate errors
    }
  }

  async startCamera(deviceId = '') {
    if (!navigator.mediaDevices?.getUserMedia) {
      this.setFeedback('Browser ini tidak mendukung akses kamera. Gunakan input manual di bawah.', 'alert-error');
      return;
    }

    this.stopCamera();
    this.pausedForResult = false;

    try {
      const constraints = {
        audio: false,
        video: deviceId
          ? { deviceId: { exact: deviceId } }
          : { facingMode: { ideal: 'environment' } },
      };

      this.stream = await navigator.mediaDevices.getUserMedia(constraints);
      if (this.video) {
        this.video.srcObject = this.stream;
        await this.video.play();
        this.video.classList.remove('hidden');
      }

      this.camPlaceholder?.classList.add('hidden');
      this.scanOverlay?.classList.remove('hidden');
      this.btnStart?.classList.add('hidden');
      this.btnStop?.classList.remove('hidden');
      this.setCamStatus('Memindai...', 'badge-success');
      this.setFeedback('', null);

      await this.populateCameras();
      this.tickScan();
    } catch (err) {
      console.error('[Kiosk] Camera error:', err);
      this.setCamStatus('Izin Ditolak', 'badge-error');
      this.setFeedback('Tidak dapat mengakses kamera. Pastikan izin kamera diaktifkan atau gunakan HTTPS.', 'alert-error');
    }
  }

  stopCamera() {
    if (this.rafId) {
      cancelAnimationFrame(this.rafId);
      this.rafId = null;
    }
    if (this.stream) {
      this.stream.getTracks().forEach((t) => t.stop());
      this.stream = null;
    }
    if (this.video) {
      this.video.srcObject = null;
      this.video.classList.add('hidden');
    }
    this.camPlaceholder?.classList.remove('hidden');
    this.scanOverlay?.classList.add('hidden');
    this.btnStart?.classList.remove('hidden');
    this.btnStop?.classList.add('hidden');
    this.setCamStatus('Kamera Mati', 'badge-neutral');
  }

  tickScan() {
    if (!this.stream || !this.video || !this.canvas || !this.ctx) return;

    if (!this.pausedForResult && !this.isProcessing && this.video.readyState === this.video.HAVE_ENOUGH_DATA) {
      const w = this.video.videoWidth;
      const h = this.video.videoHeight;
      if (w > 0 && h > 0) {
        this.canvas.width = w;
        this.canvas.height = h;
        this.ctx.drawImage(this.video, 0, 0, w, h);
        const imgData = this.ctx.getImageData(0, 0, w, h);
        const code = jsQR(imgData.data, w, h, { inversionAttempts: 'dontInvert' });
        if (code && code.data) {
          this.verifyQrPayload(code.data);
        }
      }
    }

    this.rafId = requestAnimationFrame(() => this.tickScan());
  }

  playBeep() {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = 880;
      gain.gain.value = 0.08;
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.12);
    } catch {
      // Ignore audio errors
    }
  }

  async verifyQrPayload(qrPayload) {
    if (this.isProcessing) return;
    this.isProcessing = true;
    this.pausedForResult = true;

    try {
      const res = await fetch(this.scanUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ qr_payload: qrPayload }),
      });

      const data = await res.json().catch(() => ({}));
      if (!res.ok || data.status === 'error' || !data.ticket) {
        this.setFeedback(data.message || 'QR Tiket tidak valid.', 'alert-error');
        this.btnRescan?.classList.remove('hidden');
        return;
      }

      this.playBeep();
      this.renderPrintableTicket(data.ticket);
      this.setFeedback(
        data.message || 'Tiket berhasil diverifikasi.',
        data.already_printed ? 'alert-warning' : 'alert-success'
      );
      this.btnRescan?.classList.remove('hidden');
      if (this.stream) {
        this.setCamStatus('Terverifikasi', 'badge-primary');
      }
    } catch {
      this.setFeedback('Gangguan jaringan saat memverifikasi tiket.', 'alert-error');
      this.btnRescan?.classList.remove('hidden');
    } finally {
      this.isProcessing = false;
    }
  }

  renderPrintableTicket(ticket) {
    const set = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = val;
    };

    set('kt-cinema', `${ticket.cinema_name} (${ticket.cinema_city})`);
    set('kt-studio-type', ticket.studio_type);
    set('kt-movie', ticket.movie_title);
    set('kt-meta', `${ticket.age_rating} • ${ticket.duration_minutes} Menit`);
    set('kt-date', ticket.show_date);
    set('kt-time', ticket.show_time);
    set('kt-seat', ticket.seat_code);
    set('kt-studio', `${ticket.studio_name} • ${ticket.seat_type}`);
    set('kt-code', ticket.ticket_code);
    set('kt-order', `Order: ${ticket.order_number}`);
    set('kt-status', ticket.checkin_status);

    const qrCanvas = document.getElementById('kt-qr-canvas');
    if (qrCanvas && ticket.qr_payload) {
      renderQrToCanvas(qrCanvas, ticket.qr_payload);
    }

    this.ticketEmpty?.classList.add('hidden');
    this.ticketCard?.classList.remove('hidden');
    if (this.btnPrint) {
      this.btnPrint.disabled = false;
    }
  }

  setCamStatus(label, badgeClass) {
    if (!this.camStatus) return;
    this.camStatus.textContent = label;
    this.camStatus.className = `badge badge-sm font-mono ${badgeClass}`;
  }

  setFeedback(message, alertClass) {
    if (!this.feedbackEl) return;
    if (!message) {
      this.feedbackEl.classList.add('hidden');
      this.feedbackEl.textContent = '';
      return;
    }
    this.feedbackEl.className = `alert text-xs py-2.5 ${alertClass}`;
    this.feedbackEl.textContent = message;
    this.feedbackEl.classList.remove('hidden');
  }

  destroy() {
    this.stopCamera();
  }
}

let activeKioskScanner = null;

export function initKioskScanner() {
  if (activeKioskScanner) {
    activeKioskScanner.destroy();
    activeKioskScanner = null;
  }

  const root = document.getElementById('kiosk-scanner-root');
  if (root) {
    activeKioskScanner = new KioskScanner(root);
  }
}
