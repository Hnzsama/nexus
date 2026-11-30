<?php
/**
 * Kiosk Self-Service Ticket Scanner & Thermal Ticket Printer Simulation (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var string $scanApiUrl
 */

$this->layout('layouts/main');
$this->block('title', 'Kiosk Scan & Cetak Tiket');
?>

<style>
    @page {
        size: 80mm 145mm;
        margin: 0;
    }

    @media print {
        html, body {
            background: #ffffff !important;
            color: #0f172a !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 80mm !important;
        }

        header.navbar,
        footer,
        main > *:not(#kiosk-scanner-root),
        #kiosk-scanner-root > *:not(#kiosk-grid-layout),
        #kiosk-camera-col,
        #kiosk-preview-header,
        #kiosk-ticket-empty {
            display: none !important;
        }

        main,
        #kiosk-scanner-root,
        #kiosk-grid-layout,
        #kiosk-preview-col,
        #kiosk-preview-card,
        #kiosk-preview-card-body {
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
            box-shadow: none !important;
            background: #ffffff !important;
            width: 80mm !important;
            max-width: 80mm !important;
        }

        #kiosk-tickets-container {
            display: block !important;
            gap: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .kiosk-ticket-page {
            width: 80mm !important;
            height: 145mm !important;
            max-width: 80mm !important;
            margin: 0 !important;
            padding: 5.5mm !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: #ffffff !important;
            color: #0f172a !important;
            box-sizing: border-box !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
            page-break-after: always !important;
            break-after: page !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .kiosk-ticket-page:last-child {
            page-break-after: auto !important;
            break-after: auto !important;
        }
    }
</style>

<div
    id="kiosk-scanner-root"
    data-scan-url="<?= htmlspecialchars($scanApiUrl) ?>"
    class="space-y-4"
>
    <!-- Header Kiosk -->
    <div class="card bg-base-200/80 border border-primary/30 shadow-xl">
        <div class="card-body p-4 sm:p-5 flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="badge badge-primary font-mono font-bold text-xs">KIOSK SELF-SERVICE</span>
                    <span class="badge badge-success badge-soft font-mono text-xs">AES-256-GCM QR</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                    Scan &amp; Cetak Tiket Bioskop
                </h1>
                <p class="text-xs sm:text-sm text-base-content/70">
                    Scan 1 QR E-Tiket Order untuk mencetak seluruh tiket fisik (1 tiket = 1 halaman ukuran 80&times;145mm).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select id="kiosk-camera-select" class="select select-bordered select-sm hidden max-w-[200px]" aria-label="Pilih Kamera"></select>
                <button type="button" id="btn-kiosk-start-cam" class="btn btn-primary btn-sm gap-1.5">
                    <i data-lucide="camera" class="w-4 h-4"></i>
                    <span>Aktifkan Kamera</span>
                </button>
                <button type="button" id="btn-kiosk-stop-cam" class="btn btn-ghost btn-sm gap-1.5 hidden">
                    <i data-lucide="camera-off" class="w-4 h-4"></i>
                    <span>Matikan</span>
                </button>
            </div>
        </div>
    </div>

    <div id="kiosk-grid-layout" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Kolom Kiri: Kamera Scanner + Fallback Input -->
        <div id="kiosk-camera-col" class="lg:col-span-6 space-y-4">
            <div class="card bg-base-200/80 border border-base-content/10 shadow-xl overflow-hidden">
                <div class="card-body p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-sm flex items-center gap-2">
                            <i data-lucide="scan-line" class="w-4 h-4 text-primary"></i>
                            <span>Kamera Pemindai QR</span>
                        </h2>
                        <span id="kiosk-cam-status" class="badge badge-neutral badge-sm font-mono">Kamera Mati</span>
                    </div>

                    <div class="relative aspect-[4/3] w-full rounded-2xl overflow-hidden bg-base-300 border border-base-content/10 flex items-center justify-center">
                        <video id="kiosk-video" playsinline muted class="w-full h-full object-cover hidden"></video>
                        <canvas id="kiosk-scan-canvas" class="hidden"></canvas>

                        <div id="kiosk-cam-placeholder" class="text-center p-6 space-y-2">
                            <div class="w-12 h-12 rounded-2xl bg-primary/15 text-primary flex items-center justify-center mx-auto">
                                <i data-lucide="camera" class="w-6 h-6"></i>
                            </div>
                            <p class="text-xs text-base-content/70 max-w-xs">
                                Klik <strong>Aktifkan Kamera</strong> lalu arahkan QR Code pada e-tiket digital Anda ke kotak pemindai.
                            </p>
                        </div>

                        <!-- Framing Guide Overlay saat kamera aktif -->
                        <div id="kiosk-scan-overlay" class="hidden pointer-events-none absolute inset-0 flex items-center justify-center">
                            <div class="w-52 h-52 sm:w-60 sm:h-60 rounded-2xl border-2 border-primary shadow-[0_0_0_9999px_rgba(0,0,0,0.45)]"></div>
                        </div>
                    </div>

                    <div id="kiosk-scan-feedback" class="hidden alert text-xs py-2.5"></div>

                    <!-- Manual / Paste Encrypted QR Fallback -->
                    <form id="kiosk-manual-form" class="join w-full">
                        <input
                            type="text"
                            id="kiosk-manual-input"
                            placeholder="Atau tempel kode QR terenkripsi (NXORD1.... / NXQR1....)"
                            class="input input-bordered input-sm join-item w-full font-mono text-xs"
                        />
                        <button type="submit" class="btn btn-secondary btn-sm join-item gap-1">
                            <i data-lucide="search-check" class="w-3.5 h-3.5"></i>
                            <span>Verifikasi</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Pratinjau Tiket Fisik Siap Cetak (1 Tiket = 1 Halaman) -->
        <div id="kiosk-preview-col" class="lg:col-span-6 space-y-4">
            <div id="kiosk-preview-card" class="card bg-base-200/80 border border-base-content/10 shadow-xl">
                <div id="kiosk-preview-card-body" class="card-body p-4 sm:p-5 space-y-4">
                    <div id="kiosk-preview-header" class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-bold text-sm flex items-center gap-2">
                            <i data-lucide="printer" class="w-4 h-4 text-success"></i>
                            <span>Pratinjau Tiket Fisik</span>
                            <span id="kiosk-ticket-count-badge" class="badge badge-primary badge-xs font-mono hidden">0 Tiket</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btn-kiosk-rescan" class="btn btn-ghost btn-xs gap-1 hidden">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>Scan Berikutnya</span>
                            </button>
                            <button type="button" id="btn-kiosk-print" class="btn btn-success btn-sm gap-1.5" disabled>
                                <i data-lucide="printer" class="w-4 h-4"></i>
                                <span>Cetak / PDF</span>
                            </button>
                        </div>
                    </div>

                    <div id="kiosk-ticket-empty" class="py-12 text-center space-y-2 bg-base-300/50 rounded-2xl border border-dashed border-base-content/15">
                        <i data-lucide="ticket" class="w-8 h-8 mx-auto text-base-content/40"></i>
                        <p class="text-xs text-base-content/60">
                            Belum ada tiket yang dipindai. Scan 1 QR Order untuk menampilkan seluruh tiket siap cetak.
                        </p>
                    </div>

                    <!-- Container seluruh halaman tiket (1 elemen .kiosk-ticket-page = 1 halaman PDF 80x145mm) -->
                    <div id="kiosk-tickets-container" class="hidden space-y-4"></div>
                </div>
            </div>
        </div>
    </div>
</div>
