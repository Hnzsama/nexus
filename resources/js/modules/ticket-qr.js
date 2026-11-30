/**
 * Nexus Cinema - Real QR Code Canvas Renderer (Zero Inline SVG)
 * Merender QR Code standar ISO yang dapat di-scan kamera dari nilai terenkripsi / QRIS ke elemen <canvas>.
 */
import QRCode from 'qrcode';

export function renderQrToCanvas(canvas, value) {
  if (!canvas || !value) return;
  const size = Number(canvas.getAttribute('width') || canvas.width || 128);

  QRCode.toCanvas(
    canvas,
    String(value),
    {
      width: size,
      margin: 1,
      errorCorrectionLevel: 'M',
      color: {
        dark: '#0f172a',
        light: '#ffffff',
      },
    },
    (err) => {
      if (err) {
        console.error('[TicketQR] Gagal merender QR Code:', err);
      }
    }
  );
}

export function initTicketQrCodes() {
  document.querySelectorAll('canvas[data-qr-value]').forEach((canvas) => {
    const val = canvas.getAttribute('data-qr-value');
    if (val) {
      renderQrToCanvas(canvas, val);
    }
  });
}
