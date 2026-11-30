<?php
/**
 * Order Detail, Custom Payment Instruction & Luxury Digital E-Ticket View (DaisyUI 5 + Lucide Icons + Canvas QR)
 *
 * @var \Core\View\ViewEngine $this
 * @var array<string, mixed> $order
 * @var array<string, mixed>|null $payment
 * @var array<string, mixed> $paymentMeta
 * @var array<int, array<string, mixed>> $tickets
 * @var array<int, array<string, mixed>> $orderItems
 * @var bool $isMockMidtrans
 * @var bool $justPaid
 */

$this->layout('layouts/main');
$this->block('title', 'Order ' . (string) $order['order_number']);

$status = strtoupper((string) ($order['status'] ?? 'UNPAID'));
$startTs = strtotime((string) $order['start_time']);
$dateFormatted = date('d M Y', $startTs);
$timeFormatted = date('H:i', $startTs);

$channel = strtolower((string) ($paymentMeta['channel'] ?? ($payment['payment_type'] ?? 'qris')));
$subtotalAmount = (float) ($paymentMeta['subtotal'] ?? $order['total_amount']);
$adminFeeAmount = (float) ($paymentMeta['admin_fee'] ?? 0);
$qrUrl = (string) ($paymentMeta['qr_url'] ?? '');
$qrString = (string) ($paymentMeta['qr_string'] ?? '');
$vaNumber = (string) ($paymentMeta['va_number'] ?? '');
$vaBank = strtoupper((string) ($paymentMeta['bank'] ?? $channel));
?>

<div class="space-y-4">
    <!-- Breadcrumbs -->
    <div class="breadcrumbs text-xs text-base-content/60 py-0">
        <ul>
            <li><a href="<?= route('home') ?>"><i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i> Beranda</a></li>
            <li><a href="<?= route('cinema.tickets') ?>">E-Tiket Saya</a></li>
            <li class="font-mono"><?= htmlspecialchars((string) $order['order_number']) ?></li>
        </ul>
    </div>

    <!-- Status Alert Banner -->
    <?php if ($status === 'PAID'): ?>
        <div role="alert" class="alert alert-success shadow-xl">
            <i data-lucide="check-circle-2" class="w-6 h-6 shrink-0"></i>
            <div class="flex-1">
                <h3 class="font-extrabold text-base">Pembayaran Berhasil &amp; E-Tiket Terbit!</h3>
                <p class="text-xs sm:text-sm opacity-90">
                    <?= $justPaid ? 'Terima kasih! Pembayaran Anda telah dikonfirmasi. ' : '' ?>Tunjukkan QR Code pada tiket digital di bawah ini kepada petugas pintu studio.
                </p>
            </div>
            <a href="<?= route('cinema.tickets') ?>" class="btn btn-sm btn-neutral gap-1.5">
                <i data-lucide="ticket" class="w-4 h-4"></i> Semua Tiket Saya
            </a>
        </div>
    <?php elseif ($status === 'UNPAID'): ?>
        <div role="alert" class="alert alert-warning shadow-xl">
            <i data-lucide="clock" class="w-6 h-6 animate-pulse shrink-0"></i>
            <div class="flex-1">
                <h3 class="font-extrabold text-base">Menunggu Pembayaran</h3>
                <p class="text-xs sm:text-sm opacity-90">
                    Order <span class="font-mono font-bold"><?= htmlspecialchars((string) $order['order_number']) ?></span> belum dibayar. Batas waktu hold hingga <span class="font-mono font-bold"><?= htmlspecialchars((string) $order['expires_at']) ?></span>.
                </p>
            </div>
            <button
                type="button"
                id="btn-order-check-status"
                data-order-number="<?= htmlspecialchars((string) $order['order_number']) ?>"
                data-status-url="<?= route('api.orders.status', ['orderNumber' => $order['order_number']]) ?>"
                class="btn btn-sm btn-neutral gap-1.5"
            >
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Cek Status Pembayaran
            </button>
        </div>

        <!-- Custom Payment Instruction Card (QRIS / BCA VA / BRI VA) -->
        <div class="card bg-base-200/80 border border-primary/35 shadow-xl">
            <div class="card-body p-4 sm:p-5">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    <div class="lg:col-span-5 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="badge badge-primary font-mono font-bold uppercase">
                                <?= $channel === 'qris' ? 'QRIS' : htmlspecialchars($vaBank . ' Virtual Account') ?>
                            </span>
                            <span class="badge badge-warning badge-soft font-mono text-xs">Menunggu Transfer</span>
                        </div>
                        <h2 class="text-lg font-extrabold">Selesaikan Pembayaran</h2>
                        <div class="bg-base-300/80 rounded-xl p-3.5 border border-base-content/10 space-y-1.5 text-xs">
                            <div class="flex justify-between">
                                <span class="text-base-content/60">Subtotal Kursi</span>
                                <span class="font-mono">Rp <?= number_format($subtotalAmount, 0, ',', '.') ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-base-content/60">Biaya Admin (<?= $channel === 'qris' ? '0.7%' : 'Flat VA' ?>)</span>
                                <span class="font-mono text-warning">Rp <?= number_format($adminFeeAmount, 0, ',', '.') ?></span>
                            </div>
                            <div class="divider my-0.5"></div>
                            <div class="flex justify-between items-center">
                                <span class="font-bold text-sm">Total Bayar</span>
                                <span class="font-mono text-lg font-black text-success">Rp <?= number_format((float) $order['total_amount'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                        <?php if ($isMockMidtrans): ?>
                            <button
                                type="button"
                                id="btn-order-mock-settle"
                                data-order-number="<?= htmlspecialchars((string) $order['order_number']) ?>"
                                class="btn btn-success btn-soft btn-sm w-full gap-2"
                            >
                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                <span>Simulasi Bayar Lunas (Mode Mock)</span>
                            </button>
                        <?php endif; ?>

                        <div class="pt-1 space-y-1.5">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-base-content/60">
                                Ganti Metode Pembayaran
                            </div>
                            <div class="join w-full grid grid-cols-3" id="order-switch-payment-group">
                                <?php foreach (['qris' => 'QRIS', 'bca' => 'BCA VA', 'bri' => 'BRI VA'] as $mKey => $mLabel): ?>
                                    <button
                                        type="button"
                                        data-payment-method="<?= $mKey ?>"
                                        data-order-number="<?= htmlspecialchars((string) $order['order_number']) ?>"
                                        data-change-url="<?= route('api.orders.change_payment', ['orderNumber' => $order['order_number']]) ?>"
                                        class="btn btn-xs join-item btn-order-switch-method <?= $channel === $mKey ? 'btn-primary' : 'btn-outline border-base-content/20' ?>"
                                    >
                                        <?= $mLabel ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7">
                        <?php if ($channel === 'qris'): ?>
                            <div class="flex flex-col sm:flex-row items-center gap-5 bg-base-300/60 p-4 rounded-2xl border border-base-content/10">
                                <div class="p-3 bg-white rounded-2xl shadow shrink-0">
                                    <?php if ($qrUrl !== ''): ?>
                                        <img src="<?= htmlspecialchars($qrUrl) ?>" alt="QRIS Midtrans" class="w-44 h-44 object-contain" />
                                    <?php else: ?>
                                        <canvas width="176" height="176" data-qr-value="<?= htmlspecialchars($qrString ?: (string) $order['order_number']) ?>" class="w-44 h-44 block"></canvas>
                                    <?php endif; ?>
                                </div>
                                <div class="space-y-2 text-xs text-base-content/80">
                                    <h3 class="font-bold text-sm text-base-content">Scan QRIS Midtrans</h3>
                                    <p>Buka GoPay, OVO, DANA, ShopeePay, BCA Mobile, atau BRImo lalu scan QR di samping. Status tiket otomatis terbit setelah pembayaran terkonfirmasi.</p>
                                    <a href="https://simulator.sandbox.midtrans.com/qris/index" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-primary btn-xs gap-1">
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Buka Simulator QRIS Midtrans
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="bg-base-300/70 p-4 sm:p-5 rounded-2xl border border-primary/30 space-y-3">
                                <div class="text-xs text-base-content/60">Nomor Virtual Account <?= htmlspecialchars($vaBank) ?></div>
                                <div class="flex items-center justify-between gap-2 bg-base-200 px-3.5 py-2.5 rounded-xl border border-base-content/10">
                                    <span class="font-mono text-lg sm:text-xl font-black tracking-wider text-primary select-all">
                                        <?= htmlspecialchars($vaNumber !== '' ? $vaNumber : '-') ?>
                                    </span>
                                    <?php if ($vaNumber !== ''): ?>
                                        <button type="button" data-copy-text="<?= htmlspecialchars($vaNumber) ?>" class="btn btn-primary btn-xs gap-1 btn-copy-text">
                                            <i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin VA
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-base-content/70">
                                    <span>Transfer tepat Rp <?= number_format((float) $order['total_amount'], 0, ',', '.') ?></span>
                                    <a
                                        href="<?= $channel === 'bri' ? 'https://simulator.sandbox.midtrans.com/bri/va/index' : 'https://simulator.sandbox.midtrans.com/bca/va/index' ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="link link-primary inline-flex items-center gap-1"
                                    >
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Simulator VA Midtrans
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div role="alert" class="alert alert-error shadow-xl">
            <i data-lucide="x-circle" class="w-6 h-6 shrink-0"></i>
            <div class="flex-1">
                <h3 class="font-extrabold text-base">Order <?= htmlspecialchars($status) ?></h3>
                <p class="text-xs sm:text-sm opacity-90">
                    Transaksi ini telah berakhir atau dibatalkan, sehingga kursi telah dilepas kembali.
                </p>
            </div>
            <a href="<?= route('cinema.movies') ?>" class="btn btn-sm btn-neutral gap-1.5">
                <i data-lucide="clapperboard" class="w-4 h-4"></i> Pesan Lagi
            </a>
        </div>
    <?php endif; ?>

    <!-- Order Overview Stats Card -->
    <div class="card bg-base-200/70 border border-base-content/10 shadow-xl">
        <div class="card-body p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-primary font-mono"><?= htmlspecialchars((string) $order['order_number']) ?></span>
                    <span class="badge <?= $status === 'PAID' ? 'badge-success' : ($status === 'UNPAID' ? 'badge-warning' : 'badge-error') ?> font-mono font-bold">
                        <?= htmlspecialchars($status) ?>
                    </span>
                </div>
                <h1 class="text-2xl font-extrabold"><?= htmlspecialchars((string) $order['movie_title']) ?></h1>
                <p class="text-xs sm:text-sm text-base-content/70">
                    <?= htmlspecialchars((string) $order['cinema_name']) ?> (<?= htmlspecialchars((string) $order['city']) ?>) &bull;
                    <?= htmlspecialchars((string) $order['studio_name']) ?> &bull;
                    <span class="font-mono"><?= htmlspecialchars($dateFormatted) ?> <?= htmlspecialchars($timeFormatted) ?> WIB</span>
                </p>
            </div>

            <div class="stats stats-horizontal bg-base-300/70 border border-base-content/10 shadow">
                <div class="stat py-3 px-4">
                    <div class="stat-title text-[11px]">Jumlah Kursi</div>
                    <div class="stat-value text-xl font-mono text-primary"><?= (int) $order['total_seats'] ?></div>
                </div>
                <div class="stat py-3 px-4">
                    <div class="stat-title text-[11px]">Total Bayar</div>
                    <div class="stat-value text-xl font-mono text-success">Rp <?= number_format((float) $order['total_amount'], 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Luxury Digital E-Ticket Section (Jika PAID) -->
    <?php if ($status === 'PAID' && !empty($tickets)): ?>
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-extrabold flex items-center gap-2">
                    <i data-lucide="crown" class="w-5 h-5 text-warning"></i>
                    <span>Luxury Digital E-Ticket</span>
                </h2>
                <button type="button" onclick="window.print()" class="btn btn-outline btn-sm gap-2">
                    <i data-lucide="printer" class="w-4 h-4"></i> Cetak / Simpan PDF
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($tickets as $ticket): ?>
                    <?php
                        $seatCode = (string) $ticket['row_label'] . (string) $ticket['seat_number'];
                        $checkin = strtoupper((string) ($ticket['checkin_status'] ?? 'UNCLAIMED'));
                    ?>
                    <div class="card bg-gradient-to-br from-base-200 via-base-200 to-base-300 border border-primary/30 shadow-2xl overflow-hidden">
                        <!-- Ticket Top Header -->
                        <div class="card-body p-4 sm:p-5 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <span class="badge badge-primary badge-soft font-mono text-[11px]">
                                        <?= htmlspecialchars((string) $order['cinema_name']) ?>
                                    </span>
                                    <h3 class="text-lg font-extrabold leading-tight">
                                        <?= htmlspecialchars((string) $order['movie_title']) ?>
                                    </h3>
                                </div>
                                <span class="badge badge-secondary font-mono font-bold">
                                    <?= htmlspecialchars((string) $order['studio_type']) ?>
                                </span>
                            </div>

                            <div class="grid grid-cols-3 gap-3 bg-base-300/60 p-3.5 rounded-xl border border-base-content/10 text-xs">
                                <div>
                                    <div class="text-base-content/50 text-[10px] uppercase">Tanggal</div>
                                    <div class="font-mono font-bold mt-0.5"><?= htmlspecialchars($dateFormatted) ?></div>
                                </div>
                                <div>
                                    <div class="text-base-content/50 text-[10px] uppercase">Jam Tayang</div>
                                    <div class="font-mono font-bold text-primary mt-0.5"><?= htmlspecialchars($timeFormatted) ?> WIB</div>
                                </div>
                                <div>
                                    <div class="text-base-content/50 text-[10px] uppercase">Kursi</div>
                                    <div class="font-mono text-base font-black text-success mt-0.5"><?= htmlspecialchars($seatCode) ?></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs text-base-content/70">
                                <span><?= htmlspecialchars((string) $order['studio_name']) ?> &bull; <?= htmlspecialchars((string) $ticket['seat_type']) ?></span>
                                <span class="badge <?= $checkin === 'CHECKED_IN' ? 'badge-neutral' : 'badge-success badge-outline' ?> badge-xs font-mono">
                                    <?= htmlspecialchars($checkin) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Perforated Divider -->
                        <div class="ticket-perforation mx-0"></div>

                        <!-- Ticket Bottom QR Stub -->
                        <div class="card-body p-4 sm:p-5 pt-4 flex-row items-center justify-between gap-4 bg-base-300/40">
                            <div class="space-y-1.5 min-w-0">
                                <div class="text-[10px] uppercase tracking-wider text-base-content/50 font-mono">Kode Tiket</div>
                                <div class="font-mono font-extrabold text-sm text-primary truncate">
                                    <?= htmlspecialchars((string) $ticket['ticket_code']) ?>
                                </div>
                                <div class="text-[10px] font-mono text-base-content/50 truncate">
                                    Order: <?= htmlspecialchars((string) $order['order_number']) ?>
                                </div>
                                <div class="text-[11px] text-base-content/60 pt-1">
                                    Scan QR ini di gate studio
                                </div>
                            </div>

                            <?php
                                $encryptedQr = \App\Services\TicketQrCryptoService::encryptTicketPayload(
                                    (string) $ticket['ticket_code'],
                                    (string) $ticket['qr_token'],
                                    (int) ($ticket['ticket_id'] ?? 0)
                                );
                            ?>
                            <div class="p-2 bg-white rounded-xl shadow-inner shrink-0">
                                <canvas
                                    width="112"
                                    height="112"
                                    data-qr-value="<?= htmlspecialchars($encryptedQr) ?>"
                                    class="block w-24 h-24"
                                    aria-label="QR Code Tiket <?= htmlspecialchars((string) $ticket['ticket_code']) ?>"
                                ></canvas>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php elseif (!empty($orderItems)): ?>
        <!-- Ringkasan Kursi pada Order -->
        <div class="card bg-base-200/60 border border-base-content/10 shadow-lg">
            <div class="card-body p-6">
                <h2 class="card-title text-base mb-3">Rincian Kursi Dipesan</h2>
                <div class="overflow-x-auto">
                    <table class="table table-zebra w-full">
                        <thead>
                            <tr>
                                <th>Kursi</th>
                                <th>Tipe</th>
                                <th class="text-right">Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td class="font-mono font-bold"><?= htmlspecialchars((string) $item['row_label'] . (string) $item['seat_number']) ?></td>
                                    <td><span class="badge badge-neutral badge-sm font-mono"><?= htmlspecialchars((string) $item['seat_type']) ?></span></td>
                                    <td class="text-right font-mono">Rp <?= number_format((float) $item['price'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
