/**
 * Nexus Cinema - Canvas QR Matrix Renderer (Zero Inline SVG)
 * Merender QR-style verification matrix deterministik dari qr_token ke elemen <canvas>.
 */

function hashString32(str) {
  let h = 2166136261 >>> 0;
  for (let i = 0; i < str.length; i++) {
    h ^= str.charCodeAt(i);
    h = Math.imul(h, 16777619);
  }
  return h >>> 0;
}

function drawFinderPattern(ctx, ox, oy, cellSize) {
  ctx.fillStyle = '#0f172a';
  ctx.fillRect(ox * cellSize, oy * cellSize, 7 * cellSize, 7 * cellSize);
  ctx.fillStyle = '#ffffff';
  ctx.fillRect((ox + 1) * cellSize, (oy + 1) * cellSize, 5 * cellSize, 5 * cellSize);
  ctx.fillStyle = '#0f172a';
  ctx.fillRect((ox + 2) * cellSize, (oy + 2) * cellSize, 3 * cellSize, 3 * cellSize);
}

function isReservedZone(r, c, gridSize) {
  // Top-left finder + separator
  if (r <= 7 && c <= 7) return true;
  // Top-right finder + separator
  if (r <= 7 && c >= gridSize - 8) return true;
  // Bottom-left finder + separator
  if (r >= gridSize - 8 && c <= 7) return true;
  // Timing patterns
  if (r === 6 || c === 6) return true;
  return false;
}

export function renderQrToCanvas(canvas, value) {
  if (!canvas || !value) return;
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const gridSize = 21;
  const padding = 1;
  const totalModules = gridSize + padding * 2;
  const size = canvas.width || 96;
  const cellSize = size / totalModules;

  // Background putih bersih
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(0, 0, size, size);

  ctx.save();
  ctx.translate(padding * cellSize, padding * cellSize);

  // 3 Finder Patterns standar QR
  drawFinderPattern(ctx, 0, 0, cellSize);
  drawFinderPattern(ctx, gridSize - 7, 0, cellSize);
  drawFinderPattern(ctx, 0, gridSize - 7, cellSize);

  // Timing strips
  ctx.fillStyle = '#0f172a';
  for (let i = 8; i < gridSize - 8; i++) {
    if (i % 2 === 0) {
      ctx.fillRect(i * cellSize, 6 * cellSize, cellSize, cellSize);
      ctx.fillRect(6 * cellSize, i * cellSize, cellSize, cellSize);
    }
  }

  // Deterministic PRNG dari qr_token untuk modul data
  let seed = hashString32(String(value));
  for (let r = 0; r < gridSize; r++) {
    for (let c = 0; c < gridSize; c++) {
      if (isReservedZone(r, c, gridSize)) continue;
      seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0;
      if ((seed >>> 28) % 2 === 0) {
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(c * cellSize, r * cellSize, Math.ceil(cellSize), Math.ceil(cellSize));
      }
    }
  }

  ctx.restore();
}

export function initTicketQrCodes() {
  document.querySelectorAll('canvas[data-qr-value]').forEach((canvas) => {
    const val = canvas.getAttribute('data-qr-value');
    if (val) {
      renderQrToCanvas(canvas, val);
    }
  });
}
