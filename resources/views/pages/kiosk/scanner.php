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
    @media print {
        body * {
            visibility: hidden !important;
        }
        #kiosk-printable-ticket,
        #kiosk-printable-ticket * {
            visibility: visible !important;
        }
        #kiosk-printable-ticket {
            position: fixed !important;
            left: 50% !important;
            top: 24px !important;
            transform: translateX(-50%) !important;
            width: 320px !important;
            background: #ffffff !important;
            color: #0f172a !important;
            border: 2px dashed #0f172a !important;
            box-shadow: none !important;
            padding: 16px !important;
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
                    Arahkan QR Code E-Tiket Digital ke kamera untuk dekripsi, validasi gate, dan cetak tiket fisik.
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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Kolom Kiri: Kamera Scanner + Fallback Input -->
        <div class="lg:col-span-6 space-y-4">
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
                            placeholder="Atau tempel kode QR terenkripsi (NXQR1....)"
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

        <!-- Kolom Kanan: Pratinjau Tiket Fisik Siap Cetak -->
        <div class="lg:col-span-6 space-y-4">
            <div class="card bg-base-200/80 border border-base-content/10 shadow-xl">
                <div class="card-body p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-bold text-sm flex items-center gap-2">
                            <i data-lucide="printer" class="w-4 h-4 text-success"></i>
                            <span>Pratinjau Tiket Fisik Bioskop</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btn-kiosk-rescan" class="btn btn-ghost btn-xs gap-1 hidden">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>Scan Berikutnya</span>
                            </button>
                            <button type="button" id="btn-kiosk-print" class="btn btn-success btn-sm gap-1.5" disabled>
                                <i data-lucide="printer" class="w-4 h-4"></i>
                                <span>Cetak Tiket</span>
                            </button>
                        </div>
                    </div>

                    <div id="kiosk-ticket-empty" class="py-12 text-center space-y-2 bg-base-300/50 rounded-2xl border border-dashed border-base-content/15">
                        <i data-lucide="ticket" class="w-8 h-8 mx-auto text-base-content/40"></i>
                        <p class="text-xs text-base-content/60">
                            Belum ada tiket yang dipindai. Hasil scan akan muncul di sini dalam format tiket siap cetak.
                        </p>
                    </div>

                    <!-- Printable Thermal Cinema Ticket -->
                    <div id="kiosk-printable-ticket" class="hidden bg-white text-slate-900 rounded-2xl p-5 shadow-2xl border-2 border-dashed border-slate-300 max-w-sm mx-auto w-full space-y-3 font-sans">
                        <div class="flex items-center justify-between border-b border-dashed border-slate-300 pb-2.5">
                            <div>
                                <div class="font-black text-base tracking-tight text-slate-900">NEXUS CINEMA</div>
                                <div id="kt-cinema" class="text-[11px] font-semibold text-slate-600">-</div>
                            </div>
                            <span id="kt-studio-type" class="badge badge-neutral badge-sm font-mono font-bold">-</span>
                        </div>

                        <div>
                            <div class="text-[10px] font-mono uppercase text-slate-500">Film</div>
                            <div id="kt-movie" class="font-extrabold text-lg leading-tight text-slate-900">-</div>
                            <div id="kt-meta" class="text-[11px] font-mono text-slate-600 mt-0.5">-</div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 bg-slate-100 rounded-xl p-3 border border-slate-200">
                            <div>
                                <div class="text-[10px] font-mono uppercase text-slate-500">Tanggal</div>
                                <div id="kt-date" class="font-mono font-bold text-xs text-slate-900">-</div>
                            </div>
                            <div>
                                <div class="text-[10px] font-mono uppercase text-slate-500">Jam</div>
                                <div id="kt-time" class="font-mono font-bold text-xs text-slate-900">-</div>
                            </div>
                            <div>
                                <div class="text-[10px] font-mono uppercase text-slate-500">Kursi</div>
                                <div id="kt-seat" class="font-mono font-black text-lg text-indigo-700 leading-none">-</div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs border-t border-dashed border-slate-300 pt-2.5">
                            <div>
                                <div id="kt-studio" class="font-bold text-slate-800">-</div>
                                <div id="kt-code" class="font-mono text-[11px] text-slate-600">-</div>
                                <div id="kt-order" class="font-mono text-[10px] text-slate-500">-</div>
                            </div>
                            <canvas id="kt-qr-canvas" width="88" height="88" class="w-20 h-20 block shrink-0"></canvas>
                        </div>

                        <div class="text-center text-[10px] font-mono text-slate-500 border-t border-dashed border-slate-300 pt-2">
                            STATUS: <span id="kt-status" class="font-bold text-emerald-700">CHECKED_IN</span> &bull; TERIMA KASIH
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
