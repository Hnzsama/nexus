<?php
/**
 * My E-Tickets List Page (DaisyUI 5 + Lucide Icons + Canvas QR)
 *
 * @var \Core\View\ViewEngine $this
 * @var array<int, array<string, mixed>> $tickets
 * @var array<int, array<string, mixed>> $pendingOrders
 */

$this->layout('layouts/main');
$this->block('title', 'E-Tiket Digital Saya');
?>

<div class="space-y-4">
    <div class="breadcrumbs text-xs text-base-content/60 py-0">
        <ul>
            <li><a href="<?= route('home') ?>"><i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i> Beranda</a></li>
            <li>E-Tiket Digital Saya</li>
        </ul>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-base-content/10">
        <div>
            <span class="badge badge-primary badge-soft font-mono text-xs mb-2">LUXURY E-TICKET WALLET</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">E-Tiket Digital Saya</h1>
            <p class="text-xs sm:text-sm text-base-content/70 mt-1">
                Koleksi tiket resmi yang siap di-scan di pintu studio bioskop.
            </p>
        </div>

        <a href="<?= route('cinema.movies') ?>" class="btn btn-primary btn-sm gap-2">
            <i data-lucide="clapperboard" class="w-4 h-4"></i>
            <span>Pesan Tiket Baru</span>
        </a>
    </div>

    <?php if (!empty($pendingOrders)): ?>
        <div class="space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-warning flex items-center gap-2">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span>Menunggu Pembayaran</span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($pendingOrders as $po): ?>
                    <div class="card bg-base-200/90 border border-warning/40 shadow-lg hover:border-warning transition-colors">
                        <div class="card-body p-4 flex-row items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="badge badge-warning badge-xs font-mono font-bold">UNPAID</span>
                                    <span class="badge badge-neutral badge-xs font-mono"><?= htmlspecialchars((string) $po['order_number']) ?></span>
                                </div>
                                <div class="font-bold text-sm text-base-content truncate">
                                    <?= htmlspecialchars((string) $po['movie_title']) ?>
                                </div>
                                <div class="text-xs font-mono text-base-content/75">
                                    <?= (int) $po['total_seats'] ?> Kursi &bull;
                                    <span class="text-success font-bold">Rp <?= number_format((float) $po['total_amount'], 0, ',', '.') ?></span>
                                </div>
                            </div>
                            <a href="<?= route('cinema.order.detail', ['orderNumber' => $po['order_number']]) ?>" class="btn btn-warning btn-sm font-bold gap-1.5 shrink-0 shadow">
                                <span>Lihat Order</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($tickets)): ?>
        <div class="card bg-base-200/60 border border-base-content/10 shadow-xl">
            <div class="card-body items-center text-center py-14 space-y-3">
                <div class="w-14 h-14 rounded-2xl bg-base-300 flex items-center justify-center text-base-content/50">
                    <i data-lucide="ticket" class="w-7 h-7"></i>
                </div>
                <h2 class="card-title text-lg">Belum Ada E-Tiket Aktif</h2>
                <p class="text-xs sm:text-sm text-base-content/60 max-w-md">
                    Anda belum memiliki tiket bioskop yang sudah dibayar. Jelajahi film yang sedang tayang untuk memilih kursi favorit Anda.
                </p>
                <a href="<?= route('cinema.movies') ?>" class="btn btn-primary btn-sm gap-2 mt-2">
                    <i data-lucide="clapperboard" class="w-4 h-4"></i>
                    <span>Jelajahi Film Sekarang</span>
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php
            // Gabungkan tiket per Order agar 1 transaksi = 1 QR Code gabungan
            $groupedPasses = [];
            foreach ($tickets as $t) {
                $ordNo = (string) $t['order_number'];
                if (!isset($groupedPasses[$ordNo])) {
                    $groupedPasses[$ordNo] = [
                        'order_number'  => $ordNo,
                        'movie_title'   => (string) $t['movie_title'],
                        'cinema_name'   => (string) $t['cinema_name'],
                        'studio_name'   => (string) $t['studio_name'],
                        'studio_type'   => (string) $t['studio_type'],
                        'seat_type'     => (string) $t['seat_type'],
                        'start_time'    => (string) $t['start_time'],
                        'first_qr_token'=> (string) $t['qr_token'],
                        'seats'         => [],
                        'ticket_codes'  => [],
                        'all_checked_in'=> true,
                    ];
                }
                $groupedPasses[$ordNo]['seats'][] = (string) $t['row_label'] . (string) $t['seat_number'];
                $groupedPasses[$ordNo]['ticket_codes'][] = (string) $t['ticket_code'];
                if (strtoupper((string) ($t['checkin_status'] ?? 'UNCLAIMED')) !== 'CHECKED_IN') {
                    $groupedPasses[$ordNo]['all_checked_in'] = false;
                }
            }
        ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach ($groupedPasses as $pass): ?>
                <?php
                    $startTs = strtotime($pass['start_time']);
                    $dateStr = date('d M Y', $startTs);
                    $timeStr = date('H:i', $startTs);
                    $seatListStr = implode(', ', $pass['seats']);
                    $seatCount = count($pass['seats']);
                    $checkinLabel = $pass['all_checked_in'] ? 'CHECKED_IN' : 'UNCLAIMED';
                    $encryptedOrderQr = \App\Services\TicketQrCryptoService::encryptOrderPayload(
                        $pass['order_number'],
                        $pass['first_qr_token']
                    );
                ?>
                <div class="card bg-gradient-to-br from-base-200 via-base-200 to-base-300 border border-primary/25 shadow-xl overflow-hidden">
                    <div class="card-body p-5 sm:p-6 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <span class="badge badge-primary badge-soft font-mono text-[11px]">
                                    <?= htmlspecialchars($pass['cinema_name']) ?>
                                </span>
                                <h3 class="text-lg font-extrabold leading-snug">
                                    <a href="<?= route('cinema.order.detail', ['orderNumber' => $pass['order_number']]) ?>" class="hover:text-primary transition-colors">
                                        <?= htmlspecialchars($pass['movie_title']) ?>
                                    </a>
                                </h3>
                            </div>
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <span class="badge badge-secondary font-mono font-bold">
                                    <?= htmlspecialchars($pass['studio_type']) ?>
                                </span>
                                <span class="badge badge-neutral badge-xs font-mono">
                                    <?= $seatCount ?> Tiket
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 bg-base-300/60 p-3 rounded-xl border border-base-content/10 text-xs">
                            <div>
                                <div class="text-base-content/50 text-[10px] uppercase">Tanggal</div>
                                <div class="font-mono font-bold mt-0.5"><?= htmlspecialchars($dateStr) ?></div>
                            </div>
                            <div>
                                <div class="text-base-content/50 text-[10px] uppercase">Jam</div>
                                <div class="font-mono font-bold text-primary mt-0.5"><?= htmlspecialchars($timeStr) ?> WIB</div>
                            </div>
                            <div>
                                <div class="text-base-content/50 text-[10px] uppercase">Kursi (<?= $seatCount ?>)</div>
                                <div class="font-mono text-sm font-black text-success mt-0.5"><?= htmlspecialchars($seatListStr) ?></div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs text-base-content/70">
                            <span><?= htmlspecialchars($pass['studio_name']) ?> &bull; <?= htmlspecialchars($pass['seat_type']) ?></span>
                            <span class="badge <?= $checkinLabel === 'CHECKED_IN' ? 'badge-neutral' : 'badge-success badge-outline' ?> badge-xs font-mono">
                                <?= htmlspecialchars($checkinLabel) ?>
                            </span>
                        </div>
                    </div>

                    <div class="ticket-perforation mx-0"></div>

                    <div class="card-body p-5 pt-4 flex-row items-center justify-between gap-4 bg-base-300/40">
                        <div class="space-y-1 min-w-0">
                            <div class="text-[10px] font-mono uppercase text-base-content/50">Order &amp; Kode Tiket</div>
                            <div class="font-mono font-bold text-xs text-primary truncate">
                                <?= htmlspecialchars($pass['order_number']) ?>
                            </div>
                            <div class="text-[11px] font-mono text-base-content/70 truncate">
                                <?= htmlspecialchars(implode(', ', $pass['ticket_codes'])) ?>
                            </div>
                            <a href="<?= route('cinema.order.detail', ['orderNumber' => $pass['order_number']]) ?>" class="link link-hover text-xs text-base-content/80 inline-flex items-center gap-1 pt-1">
                                <span>Detail Order</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        </div>

                        <div class="p-2 bg-white rounded-xl shrink-0 shadow-inner">
                            <canvas
                                width="120"
                                height="120"
                                data-qr-value="<?= htmlspecialchars($encryptedOrderQr) ?>"
                                class="block w-24 h-24"
                                aria-label="QR Code Order <?= htmlspecialchars($pass['order_number']) ?>"
                            ></canvas>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
