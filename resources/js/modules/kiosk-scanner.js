/**
 * Nexus Cinema - Public Kiosk Camera QR Scanner & Physical Ticket Printer Simulation
 * Menggunakan WebRTC getUserMedia + jsQR untuk membaca QR terenkripsi (NXORD1.* / NXQR1.*)
 * dan merender setiap tiket menjadi 1 halaman pas ukuran tiket thermal (80x145mm).
 */
import jsQR from 'jsqr';
import { renderQrToCanvas } from './ticket-qr';

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? (meta.getAttribute('content') || '') : '';
}

function escapeHtml(str) {
  return String(str ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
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
    this.ticketsContainer = document.getElementById('kiosk-tickets-container');
    this.countBadge = document.getElementById('kiosk-ticket-count-badge');
    this.btnPrint = document.getElementById('btn-kiosk-print');
    this.btnRescan = document.getElementById('btn-kiosk-rescan');

    this.stream = null;
    this.rafId = null;
    this.isProcessing = false;
    this.pausedForResult = false;
    this.currentPdfUrl = '';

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
      if (this.currentPdfUrl) {
        const a = document.createElement('a');
        a.href = this.currentPdfUrl;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
      }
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
          .map((d, idx) => `<option value="${escapeHtml(d.deviceId)}">${escapeHtml(d.label || `Kamera ${idx + 1}`)}</option>`)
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
      const ticketList = Array.isArray(data.tickets) ? data.tickets : (data.ticket ? [data.ticket] : []);

      if (!res.ok || data.status === 'error' || ticketList.length === 0) {
        this.setFeedback(data.message || 'QR Tiket tidak valid.', 'alert-error');
        this.btnRescan?.classList.remove('hidden');
        return;
      }

      this.playBeep();
      this.currentPdfUrl = data.pdf_url || '';
      this.renderPrintableTickets(ticketList);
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

  renderPrintableTickets(tickets) {
    if (!this.ticketsContainer) return;
    const total = tickets.length;

    this.ticketsContainer.innerHTML = tickets
      .map((t, idx) => {
        const canvasId = `kiosk-qr-${idx}`;
        return `
          <div class="kiosk-ticket-page bg-white text-slate-900 rounded-xl p-5 shadow-xl border border-slate-300 mx-auto w-full max-w-[302px] flex flex-col justify-between gap-3 font-sans">
            <!-- Header Bioskop -->
            <div class="flex items-start justify-between border-b-2 border-slate-900 pb-2">
              <div>
                <div class="font-black text-base tracking-tight text-slate-900 leading-none">NEXUS CINEMA</div>
                <div class="text-[10px] font-semibold text-slate-600 mt-1">${escapeHtml(t.cinema_name)} (${escapeHtml(t.cinema_city)})</div>
              </div>
              <div class="text-right">
                <span class="inline-block px-1.5 py-0.5 bg-slate-900 text-white font-mono font-bold text-[10px] rounded">${escapeHtml(t.studio_type)}</span>
                <div class="text-[9px] font-mono text-slate-500 mt-0.5">TIKET ${idx + 1}/${total}</div>
              </div>
            </div>

            <!-- Judul Film -->
            <div class="space-y-0.5">
              <div class="text-[9px] font-mono uppercase tracking-wider text-slate-500">JUDUL FILM</div>
              <div class="font-extrabold text-base leading-tight text-slate-900">${escapeHtml(t.movie_title)}</div>
              <div class="text-[10px] font-mono text-slate-600">${escapeHtml(t.age_rating)} &bull; ${escapeHtml(t.duration_minutes)} MENIT</div>
            </div>

            <!-- Grid Tanggal, Jam, Kursi -->
            <div class="grid grid-cols-3 gap-1.5 bg-slate-100 rounded-lg p-2.5 border border-slate-300">
              <div>
                <div class="text-[9px] font-mono uppercase text-slate-500">TANGGAL</div>
                <div class="font-mono font-bold text-[11px] text-slate-900 mt-0.5">${escapeHtml(t.show_date)}</div>
              </div>
              <div>
                <div class="text-[9px] font-mono uppercase text-slate-500">JAM</div>
                <div class="font-mono font-bold text-[11px] text-slate-900 mt-0.5">${escapeHtml(t.show_time)}</div>
              </div>
              <div class="text-right">
                <div class="text-[9px] font-mono uppercase text-slate-500">KURSI</div>
                <div class="font-mono font-black text-xl text-slate-900 leading-none mt-0.5">${escapeHtml(t.seat_code)}</div>
              </div>
            </div>

            <!-- Studio & QR Gate -->
            <div class="flex items-center justify-between gap-2 border-t border-dashed border-slate-400 pt-2.5">
              <div class="min-w-0 space-y-0.5">
                <div class="font-bold text-xs text-slate-900 truncate">${escapeHtml(t.studio_name)}</div>
                <div class="text-[10px] font-mono text-slate-600">${escapeHtml(t.seat_type)}</div>
                <div class="text-[10px] font-mono font-bold text-slate-800 pt-1">${escapeHtml(t.ticket_code)}</div>
                <div class="text-[9px] font-mono text-slate-500 truncate">${escapeHtml(t.order_number)}</div>
              </div>
              <div class="p-1 bg-white border border-slate-300 rounded shrink-0">
                <canvas id="${canvasId}" width="84" height="84" class="w-20 h-20 block"></canvas>
              </div>
            </div>

            <!-- Tear-off Footer -->
            <div class="border-t border-dashed border-slate-400 pt-2 flex items-center justify-between text-[9px] font-mono text-slate-600">
              <span>STATUS: <strong class="text-slate-900">${escapeHtml(t.checkin_status)}</strong></span>
              <span>GATE PASS</span>
            </div>
          </div>
        `;
      })
      .join('');

    tickets.forEach((t, idx) => {
      const qrCanvas = document.getElementById(`kiosk-qr-${idx}`);
      if (qrCanvas && t.qr_payload) {
        renderQrToCanvas(qrCanvas, t.qr_payload);
      }
    });

    this.ticketEmpty?.classList.add('hidden');
    this.ticketsContainer.classList.remove('hidden');
    if (this.countBadge) {
      this.countBadge.textContent = `${total} Tiket`;
      this.countBadge.classList.remove('hidden');
    }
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
