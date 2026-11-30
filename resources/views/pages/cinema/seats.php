<?php
/**
 * Interactive Cinema Seating Grid & Custom Midtrans Core API Checkout Page (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var array<string, mixed> $layout
 * @var bool $isMockMidtrans
 * @var array<string, mixed>|null $activeUnpaidBooking
 * @var object|null $currentUser
 */

$this->layout('layouts/main');

$showtime = $layout['showtime'];
$summary = $layout['summary'];
$seats = $layout['seats'];

$this->block('title', 'Pilih Kursi - ' . (string) $showtime['movie_title']);

$isLoggedIn = $currentUser !== null && isset($currentUser->id);
$userName = $isLoggedIn ? (string) ($currentUser->name ?? '') : '';
$userEmail = $isLoggedIn ? (string) ($currentUser->email ?? '') : '';
$userPhone = $isLoggedIn ? (string) ($currentUser->phone ?? '') : '';

$startTs = strtotime((string) $showtime['start_time']);
$dateFormatted = date('d M Y', $startTs);
$timeFormatted = date('H:i', $startTs);

$currentSeatUrl = route('cinema.seats', ['id' => $showtime['id']]);
$loginRedirectUrl = route('auth.login.form') . '?redirect=' . urlencode($currentSeatUrl);

// Kelompokkan kursi per baris (A-G) untuk SSR render awal
$rows = [];
foreach ($seats as $seat) {
    $rows[$seat['row']][] = $seat;
}

$bookingConfig = [
    'showtimeId'           => (int) $showtime['id'],
    'basePrice'            => (float) $showtime['base_price'],
    'maxSeats'             => 6,
    'seatsApiUrl'          => route('api.showtimes.seats', ['id' => $showtime['id']]),
    'checkoutUrl'          => route('api.checkout.create'),
    'statusUrlBase'        => '/api/orders',
    'simulateUrlBase'      => '/orders',
    'loginUrl'             => $loginRedirectUrl,
    'isLoggedIn'           => $isLoggedIn,
    'isMockMidtrans'       => $isMockMidtrans,
    'activeUnpaidBooking'  => $activeUnpaidBooking,
    'serverTime'           => (string) $layout['server_time'],
    'seats'                => $seats,
    'summary'              => $summary,
];
?>

<div
    id="booking-engine-root"
    data-booking-config="<?= htmlspecialchars((string) json_encode($bookingConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
    class="space-y-3 pb-20"
>
    <!-- Breadcrumbs -->
    <div class="breadcrumbs text-xs text-base-content/60 py-0">
        <ul>
            <li><a href="<?= route('home') ?>"><i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i> Beranda</a></li>
            <li><a href="<?= route('cinema.movies') ?>">Jadwal &amp; Film</a></li>
            <li>Pilih Kursi</li>
        </ul>
    </div>

    <!-- Showtime Summary Header -->
    <div class="card bg-base-200/70 border border-base-content/10 shadow-lg">
        <div class="card-body p-3.5 sm:p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-start sm:items-center gap-4">
                <?php if (!empty($showtime['poster_url'])): ?>
                    <div class="avatar shrink-0">
                        <div class="w-16 h-22 rounded-xl border border-base-content/10 shadow-md">
                            <img src="<?= htmlspecialchars((string) $showtime['poster_url']) ?>" alt="<?= htmlspecialchars((string) $showtime['movie_title']) ?>" />
                        </div>
                    </div>
                <?php endif; ?>
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge badge-primary font-mono text-xs"><?= htmlspecialchars((string) $showtime['studio_type']) ?></span>
                        <span class="badge badge-neutral font-mono text-xs"><?= htmlspecialchars((string) ($showtime['age_rating'] ?? '13+')) ?></span>
                        <span class="text-xs font-mono text-success font-bold">
                            Rp <?= number_format((float) $showtime['base_price'], 0, ',', '.') ?> / kursi
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                        <?= htmlspecialchars((string) $showtime['movie_title']) ?>
                    </h1>
                    <p class="text-xs sm:text-sm text-base-content/70 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="inline-flex items-center gap-1">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary"></i>
                            <?= htmlspecialchars((string) $showtime['cinema_name']) ?> (<?= htmlspecialchars((string) $showtime['city']) ?>)
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <i data-lucide="tv" class="w-3.5 h-3.5 text-accent"></i>
                            <?= htmlspecialchars((string) $showtime['studio_name']) ?>
                        </span>
                        <span class="inline-flex items-center gap-1 font-mono">
                            <i data-lucide="calendar-clock" class="w-3.5 h-3.5 text-secondary"></i>
                            <?= htmlspecialchars($dateFormatted) ?> &bull; <?= htmlspecialchars($timeFormatted) ?> WIB
                        </span>
                    </p>
                </div>
            </div>

            <!-- Live Seat Stats -->
            <div class="stats stats-horizontal bg-base-300/70 border border-base-content/10 shadow w-full lg:w-auto">
                <div class="stat py-2.5 px-4">
                    <div class="stat-title text-[11px]">Tersedia</div>
                    <div class="stat-value text-lg font-mono text-success" id="stat-available"><?= (int) $summary['available'] ?></div>
                </div>
                <div class="stat py-2.5 px-4">
                    <div class="stat-title text-[11px]">Di-hold</div>
                    <div class="stat-value text-lg font-mono text-warning" id="stat-held"><?= (int) $summary['held'] ?></div>
                </div>
                <div class="stat py-2.5 px-4">
                    <div class="stat-title text-[11px]">Terjual</div>
                    <div class="stat-value text-lg font-mono text-error" id="stat-booked"><?= (int) $summary['booked'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Synchronized Countdown Timer Alert (Muncul setelah hold dibuat / aktif) -->
    <div id="countdown-container" role="alert" class="alert alert-warning shadow-xl hidden">
        <i data-lucide="clock" class="w-5 h-5 animate-pulse shrink-0"></i>
        <div class="flex-1 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h4 class="font-bold text-sm">Kursi Terkunci! Segera Selesaikan Pembayaran</h4>
                <div class="text-xs opacity-90">
                    Order <span id="active-order-number" class="font-mono font-bold">-</span> sedang menunggu pembayaran. Jika waktu habis, kursi otomatis dilepas.
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span id="countdown-timer" class="font-mono font-extrabold text-xl bg-base-300/60 px-3 py-1 rounded-lg">10:00</span>
                <button type="button" id="btn-reopen-payment" class="btn btn-sm btn-neutral gap-1.5">
                    <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>
                    <span>Bayar Sekarang</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Interactive Theater Seat Map Card -->
    <div class="card bg-base-200/70 border border-base-content/10 shadow-xl">
        <div class="card-body p-3 sm:p-4 items-center text-center space-y-3">
            <!-- Curved Cinema Screen Arc -->
            <div class="w-full max-w-2xl mx-auto space-y-1.5 pt-1">
                <div class="cinema-screen-arc w-full"></div>
                <p class="text-[11px] sm:text-xs uppercase tracking-[0.25em] text-base-content/50 font-semibold font-mono">
                    Layar Bioskop &bull; <?= htmlspecialchars((string) $showtime['studio_name']) ?>
                </p>
            </div>

            <!-- Matriks Layout Kursi Dinamis (Baris A-G, Nomor 1-14 + Lorong Tengah) -->
            <div class="w-full overflow-x-auto py-2">
                <div id="seating-grid" class="inline-flex flex-col gap-2 min-w-max mx-auto px-3">
                    <!-- Penomoran Kolom Atas -->
                    <div class="flex items-center justify-center gap-1.5 sm:gap-2 pb-1 text-[10px] font-mono text-base-content/50 select-none">
                        <span class="w-6"></span>
                        <?php for ($col = 1; $col <= 14; $col++): ?>
                            <?php if ($col === 8): ?>
                                <div class="w-5 sm:w-9 shrink-0"></div>
                            <?php endif; ?>
                            <span class="w-8 sm:w-10 text-center"><?= $col ?></span>
                        <?php endfor; ?>
                        <span class="w-6"></span>
                    </div>

                    <?php foreach ($rows as $rowLabel => $rowSeats): ?>
                        <?php $isSweetboxRow = in_array($rowLabel, ['F', 'G'], true); ?>
                        <?php if ($rowLabel === 'F'): ?>
                            <div class="flex items-center justify-center gap-3 py-1.5">
                                <div class="h-px flex-1 max-w-[140px] bg-secondary/30"></div>
                                <span class="badge badge-secondary badge-soft badge-xs font-mono tracking-wider">SWEETBOX ZONE (BARIS F–G)</span>
                                <div class="h-px flex-1 max-w-[140px] bg-secondary/30"></div>
                            </div>
                        <?php endif; ?>
                        <div class="flex items-center justify-center gap-1.5 sm:gap-2">
                            <span class="w-6 text-xs font-mono font-bold <?= $isSweetboxRow ? 'text-secondary' : 'text-base-content/75' ?> text-center">
                                <?= htmlspecialchars((string) $rowLabel) ?>
                            </span>

                            <?php foreach ($rowSeats as $idx => $seat): ?>
                                <?php if ($idx === 7): ?>
                                    <!-- Aisle Gap / Lorong Tengah Bioskop -->
                                    <div class="w-5 sm:w-9 shrink-0 flex items-center justify-center text-[10px] font-mono text-base-content/25 select-none">|</div>
                                <?php endif; ?>

                                <?php
                                    $status = (string) $seat['status'];
                                    $isMine = !empty($seat['is_mine']);
                                    $isSweetbox = ($seat['type'] === 'SWEETBOX');
                                    $seatClass = $isSweetbox
                                        ? 'btn-soft btn-secondary border border-secondary/60 hover:bg-secondary/35 hover:border-secondary'
                                        : 'bg-slate-800/85 border border-slate-500/70 text-slate-100 hover:bg-primary/25 hover:border-primary hover:text-white';
                                    $disabledAttr = '';

                                    if ($status === 'BOOKED') {
                                        $seatClass = 'btn-error btn-soft btn-disabled opacity-50 line-through';
                                        $disabledAttr = 'disabled aria-disabled="true"';
                                    } elseif ($status === 'HELD' && !$isMine) {
                                        $seatClass = 'btn-warning text-warning-content font-bold cursor-not-allowed opacity-85';
                                        $disabledAttr = 'disabled aria-disabled="true"';
                                    } elseif ($status === 'HELD' && $isMine) {
                                        $seatClass = 'btn-warning text-warning-content font-bold shadow-md ring-2 ring-warning/50';
                                        $disabledAttr = 'disabled aria-disabled="true"';
                                    }
                                ?>
                                <button
                                    type="button"
                                    data-seat-id="<?= (int) $seat['id'] ?>"
                                    data-seat-code="<?= htmlspecialchars((string) $seat['code']) ?>"
                                    data-seat-status="<?= htmlspecialchars($status) ?>"
                                    data-seat-type="<?= htmlspecialchars((string) $seat['type']) ?>"
                                    data-seat-mine="<?= $isMine ? '1' : '0' ?>"
                                    <?= $disabledAttr ?>
                                    title="Kursi <?= htmlspecialchars((string) $seat['code']) ?> (<?= htmlspecialchars((string) $seat['type']) ?>)"
                                    class="seat-btn btn btn-xs sm:btn-sm w-8 sm:w-10 rounded-t-lg rounded-b-sm font-mono transition-all duration-150 <?= $seatClass ?>"
                                >
                                    <?= htmlspecialchars((string) $seat['code']) ?>
                                </button>
                            <?php endforeach; ?>

                            <span class="w-6 text-xs font-mono font-bold <?= $isSweetboxRow ? 'text-secondary' : 'text-base-content/75' ?> text-center">
                                <?= htmlspecialchars((string) $rowLabel) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Seating Legend Bar -->
            <div class="w-full flex flex-wrap items-center justify-center gap-4 sm:gap-6 pt-4 border-t border-base-content/10 text-xs">
                <div class="flex items-center gap-2">
                    <span class="btn btn-xs bg-slate-800/85 border border-slate-500/70 text-slate-100 rounded-t-md rounded-b-sm pointer-events-none font-mono">A1</span>
                    <span class="text-base-content/80">Tersedia</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="btn btn-xs btn-primary font-bold shadow-md ring-1 ring-primary/60 rounded-t-md rounded-b-sm pointer-events-none font-mono">A2</span>
                    <span class="text-base-content/80">Pilihan Anda</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="btn btn-xs btn-warning text-warning-content font-bold opacity-85 rounded-t-md rounded-b-sm pointer-events-none font-mono">A3</span>
                    <span class="text-base-content/80">Sedang Di-hold</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="btn btn-xs btn-error btn-soft btn-disabled opacity-50 line-through rounded-t-md rounded-b-sm pointer-events-none font-mono">A4</span>
                    <span class="text-base-content/80">Terjual</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="btn btn-xs btn-soft btn-secondary border border-secondary/60 rounded-t-md rounded-b-sm pointer-events-none font-mono">F1</span>
                    <span class="text-secondary font-medium">Baris F-G Sweetbox</span>
                </div>
            </div>

            <div class="flex items-center justify-center gap-2 text-[11px] font-mono text-base-content/50">
                <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>
                <span id="poller-status-text">Sinkronisasi kursi real-time aktif (tiap 15 detik) &bull; Maksimal 6 kursi per transaksi</span>
            </div>
        </div>
    </div>

    <!-- Floating Checkout Summary Bar -->
    <div class="sticky bottom-3 z-40">
        <div class="card bg-base-300/95 backdrop-blur-xl border border-primary/30 shadow-2xl">
            <div class="card-body p-3 sm:p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="space-y-1.5 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs text-base-content/60">
                            Kursi Dipilih (<span id="selected-count" class="font-mono font-bold text-primary">0</span>/6):
                        </span>
                        <div id="selected-seats-badges" class="flex flex-wrap gap-1.5">
                            <span class="text-xs text-base-content/40 italic">Belum ada kursi dipilih</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                        <div>
                            <span class="text-xs text-base-content/60">Total Pembayaran:</span>
                            <span class="text-xl sm:text-2xl font-black font-mono text-primary ml-1" id="total-price-display">Rp 0</span>
                        </div>
                        <span class="text-[11px] font-mono text-base-content/50" id="price-breakdown-text">
                            Subtotal Rp 0 &bull; Biaya admin QRIS 0.7% / Bank VA Rp 4.000
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <button type="button" id="btn-clear-seats" class="btn btn-ghost btn-sm hidden">
                        <i data-lucide="x" class="w-4 h-4"></i>
                        <span>Reset</span>
                    </button>
                    <button type="button" id="btn-checkout" class="btn btn-primary btn-md px-6 gap-2 shadow-lg shadow-primary/25 w-full md:w-auto" disabled>
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        <span>Lanjut Pembayaran</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 1: Konfirmasi Order, Pemilihan Metode Bayar & Biaya Admin -->
    <dialog id="modal-checkout-confirm" class="modal">
        <div class="modal-box bg-base-200 border border-base-content/10 max-w-lg space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-extrabold text-lg flex items-center gap-2">
                    <i data-lucide="ticket-check" class="w-5 h-5 text-primary"></i>
                    <span>Konfirmasi &amp; Metode Pembayaran</span>
                </h3>
                <form method="dialog">
                    <button class="btn btn-sm btn-circle btn-ghost" aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>

            <?php if (!$isLoggedIn): ?>
                <div role="alert" class="alert alert-warning alert-soft">
                    <i data-lucide="lock" class="w-5 h-5 shrink-0"></i>
                    <div class="text-xs sm:text-sm">
                        Anda harus masuk terlebih dahulu untuk mengunci kursi dan menerima E-Tiket digital.
                    </div>
                </div>
                <div class="modal-action">
                    <form method="dialog"><button class="btn btn-ghost">Batal</button></form>
                    <a href="<?= htmlspecialchars($loginRedirectUrl) ?>" class="btn btn-primary gap-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>Masuk Sekarang</span>
                    </a>
                </div>
            <?php else: ?>
                <form id="checkout-confirm-form" class="space-y-4" data-turbo="false">
                    <!-- Pilihan Metode Pembayaran (QRIS / BCA VA / BRI VA) -->
                    <div class="space-y-2">
                        <div class="text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Pilih Metode Pembayaran <span class="text-error">*</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="qris" class="peer sr-only" checked />
                                <div class="card bg-base-300/70 border border-base-content/15 peer-checked:border-primary peer-checked:bg-primary/15 transition-all p-3 space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-extrabold text-sm">QRIS</span>
                                        <i data-lucide="qr-code" class="w-4 h-4 text-primary"></i>
                                    </div>
                                    <div class="text-[11px] font-mono text-success">Admin 0.7%</div>
                                    <div class="text-[10px] text-base-content/60">Semua e-wallet &amp; bank</div>
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="bca" class="peer sr-only" />
                                <div class="card bg-base-300/70 border border-base-content/15 peer-checked:border-primary peer-checked:bg-primary/15 transition-all p-3 space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-extrabold text-sm">Bank BCA</span>
                                        <i data-lucide="landmark" class="w-4 h-4 text-info"></i>
                                    </div>
                                    <div class="text-[11px] font-mono text-warning">Admin Rp 4.000</div>
                                    <div class="text-[10px] text-base-content/60">Virtual Account BCA</div>
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="bri" class="peer sr-only" />
                                <div class="card bg-base-300/70 border border-base-content/15 peer-checked:border-primary peer-checked:bg-primary/15 transition-all p-3 space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-extrabold text-sm">Bank BRI</span>
                                        <i data-lucide="landmark" class="w-4 h-4 text-accent"></i>
                                    </div>
                                    <div class="text-[11px] font-mono text-warning">Admin Rp 4.000</div>
                                    <div class="text-[10px] text-base-content/60">Virtual Account BRI</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Rincian Tagihan + Biaya Admin -->
                    <div class="card bg-base-300/70 border border-base-content/10">
                        <div class="card-body p-3.5 space-y-1.5 text-xs sm:text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="text-base-content/60">Film &amp; Kursi</span>
                                <span class="font-bold text-right">
                                    <?= htmlspecialchars((string) $showtime['movie_title']) ?>
                                    (<span id="modal-summary-seats" class="font-mono text-primary">-</span>)
                                </span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-base-content/60">Subtotal Tiket</span>
                                <span id="modal-summary-subtotal" class="font-mono">Rp 0</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-base-content/60" id="modal-summary-fee-label">Biaya Admin (QRIS 0.7%)</span>
                                <span id="modal-summary-fee" class="font-mono text-warning">Rp 0</span>
                            </div>
                            <div class="divider my-0.5"></div>
                            <div class="flex justify-between items-center">
                                <span class="font-bold">Total Pembayaran</span>
                                <span id="modal-summary-total" class="font-mono text-lg font-extrabold text-success">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Data Pemesan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <fieldset class="fieldset">
                            <legend class="fieldset-legend text-[11px] font-semibold uppercase text-base-content/70">Nama Pemesan</legend>
                            <input type="text" id="checkout-name" name="customer_name" value="<?= htmlspecialchars($userName) ?>" minlength="3" required class="input input-sm w-full bg-base-300/80" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <legend class="fieldset-legend text-[11px] font-semibold uppercase text-base-content/70">WhatsApp / HP</legend>
                            <input type="tel" id="checkout-phone" name="customer_phone" value="<?= htmlspecialchars($userPhone) ?>" placeholder="081234567890" minlength="9" required class="input input-sm w-full bg-base-300/80" />
                        </fieldset>
                    </div>
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-[11px] font-semibold uppercase text-base-content/70">Email E-Tiket</legend>
                        <input type="email" id="checkout-email" name="customer_email" value="<?= htmlspecialchars($userEmail) ?>" required class="input input-sm w-full bg-base-300/80" />
                    </fieldset>

                    <div class="modal-action pt-1">
                        <button type="button" id="btn-cancel-confirm" class="btn btn-ghost btn-sm">Batal</button>
                        <button type="submit" id="btn-confirm-lock-pay" class="btn btn-primary btn-sm sm:btn-md gap-2">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                            <span>Kunci Kursi &amp; Buat Pembayaran</span>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>

    <!-- MODAL 2: Peringatan Waktu Hold Hampir Habis (< 2 Menit) -->
    <dialog id="modal-hold-warning" class="modal">
        <div class="modal-box bg-base-200 border border-warning/40 space-y-4">
            <div class="flex items-center gap-3 text-warning">
                <i data-lucide="alarm-clock" class="w-6 h-6 animate-bounce"></i>
                <h3 class="font-bold text-lg">Waktu Pembayaran Hampir Habis!</h3>
            </div>
            <p class="text-sm text-base-content/80">
                Sisa waktu penguncian kursi Anda tinggal kurang dari <strong>2 menit</strong>. Segera selesaikan pembayaran agar kursi tidak otomatis dilepas ke publik.
            </p>
            <div class="modal-action">
                <form method="dialog">
                    <button class="btn btn-warning">Mengerti, Lanjutkan</button>
                </form>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>

    <!-- MODAL 3: Waktu Pembayaran Habis (00:00) -->
    <dialog id="modal-hold-expired" class="modal">
        <div class="modal-box bg-base-200 border border-error/40 space-y-4">
            <div class="flex items-center gap-3 text-error">
                <i data-lucide="clock-alert" class="w-6 h-6"></i>
                <h3 class="font-bold text-lg">Waktu Pembayaran Habis</h3>
            </div>
            <p class="text-sm text-base-content/80">
                Batas waktu hold kursi 10 menit telah berakhir. Kursi yang Anda pilih telah dilepaskan kembali ke publik.
            </p>
            <div class="modal-action">
                <button type="button" id="btn-expired-refresh" class="btn btn-primary gap-2">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Muat Ulang Denah Kursi</span>
                </button>
            </div>
        </div>
    </dialog>

    <!-- MODAL 4: Error / Konflik Kursi (409) -->
    <dialog id="modal-checkout-error" class="modal">
        <div class="modal-box bg-base-200 border border-error/40 space-y-4">
            <div class="flex items-center gap-3 text-error">
                <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                <h3 class="font-bold text-lg">Gagal Mengunci Kursi</h3>
            </div>
            <p id="modal-error-message" class="text-sm text-base-content/80">
                Kursi pilihan Anda baru saja diambil pelanggan lain.
            </p>
            <div class="modal-action">
                <form method="dialog">
                    <button class="btn btn-primary" id="btn-error-refresh">Perbarui Denah Kursi</button>
                </form>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>

    <!-- MODAL 5: Custom Luxury Payment UI (QRIS & BCA/BRI Virtual Account Dinamis dari Midtrans) -->
    <dialog id="modal-custom-payment" class="modal">
        <div class="modal-box bg-base-200 border border-primary/35 max-w-md space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span id="pay-channel-badge" class="badge badge-primary font-mono font-bold text-xs uppercase">QRIS</span>
                    <h3 class="font-extrabold text-base">Instruksi Pembayaran</h3>
                </div>
                <div class="flex items-center gap-2">
                    <span id="pay-modal-timer" class="badge badge-warning font-mono font-bold">10:00</span>
                    <button type="button" id="btn-pay-modal-close" class="btn btn-sm btn-circle btn-ghost" aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Ringkasan Nominal -->
            <div class="card bg-base-300/80 border border-base-content/10">
                <div class="card-body p-3.5 space-y-1 text-xs">
                    <div class="flex justify-between">
                        <span class="text-base-content/60">Nomor Order</span>
                        <span id="pay-order-number" class="font-mono font-bold">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-base-content/60">Subtotal Tiket</span>
                        <span id="pay-subtotal" class="font-mono">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-base-content/60">Biaya Admin</span>
                        <span id="pay-admin-fee" class="font-mono text-warning">Rp 0</span>
                    </div>
                    <div class="divider my-0.5"></div>
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-sm">Total Bayar</span>
                        <span id="pay-total-amount" class="font-mono text-lg font-black text-success">Rp 0</span>
                    </div>
                </div>
            </div>

            <!-- Panel QRIS Dinamis -->
            <div id="pay-qris-panel" class="hidden space-y-3 text-center">
                <div class="inline-flex flex-col items-center p-4 bg-white rounded-2xl shadow-lg mx-auto">
                    <img id="pay-qris-img" src="" alt="QRIS Pembayaran Midtrans" class="w-52 h-52 object-contain hidden" />
                    <canvas id="pay-qris-canvas" width="208" height="208" class="w-52 h-52 hidden"></canvas>
                    <div class="text-[11px] font-mono font-bold text-slate-700 mt-2">SCAN QRIS MIDTRANS</div>
                </div>
                <p class="text-xs text-base-content/75">
                    Scan QRIS di atas menggunakan GoPay, OVO, DANA, ShopeePay, BCA Mobile, BRImo, atau aplikasi perbankan berlogo QRIS.
                </p>
                <div class="flex flex-wrap justify-center gap-2">
                    <button type="button" id="btn-copy-qris" class="btn btn-ghost btn-xs font-mono gap-1">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin Kode QRIS
                    </button>
                    <a href="https://simulator.sandbox.midtrans.com/qris/index" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-primary btn-xs gap-1">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Simulator QRIS Midtrans
                    </a>
                </div>
            </div>

            <!-- Panel Virtual Account Dinamis (BCA / BRI) -->
            <div id="pay-va-panel" class="hidden space-y-3">
                <div class="card bg-base-300 border border-primary/30">
                    <div class="card-body p-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-base-content/60" id="pay-va-bank-label">Virtual Account</span>
                            <span class="badge badge-info badge-soft badge-xs font-mono">Otomatis Terverifikasi</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 bg-base-200 px-3 py-2.5 rounded-xl border border-base-content/10">
                            <span id="pay-va-number" class="font-mono text-base sm:text-lg font-extrabold tracking-wider text-primary select-all">-</span>
                            <button type="button" id="btn-copy-va" class="btn btn-primary btn-xs gap-1 shrink-0">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                <span>Salin</span>
                            </button>
                        </div>
                        <div class="flex justify-end">
                            <a id="link-va-simulator" href="https://simulator.sandbox.midtrans.com/bca/va/index" target="_blank" rel="noopener noreferrer" class="link link-primary text-[11px] inline-flex items-center gap-1">
                                <i data-lucide="external-link" class="w-3 h-3"></i>
                                <span>Buka Midtrans Sandbox VA Simulator</span>
                            </a>
                        </div>
                    </div>
                </div>
                <p class="text-xs text-base-content/70 leading-relaxed">
                    Transfer sesuai nominal tepat hingga digit terakhir melalui m-Banking, ATM, atau Internet Banking ke nomor Virtual Account di atas.
                </p>
            </div>

            <!-- Auto Status Check & Action -->
            <div class="space-y-2 pt-1">
                <div class="flex items-center justify-center gap-2 text-[11px] font-mono text-base-content/60">
                    <span class="loading loading-dots loading-xs text-primary"></span>
                    <span id="pay-poll-status">Memantau status pembayaran otomatis...</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="btn-check-payment-status" class="btn btn-primary flex-1 gap-2 btn-sm sm:btn-md">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>Cek Status Pembayaran</span>
                    </button>
                    <a id="btn-pay-view-order" href="#" class="btn btn-outline btn-sm sm:btn-md">
                        Detail Order
                    </a>
                </div>
                <?php if ($isMockMidtrans): ?>
                    <button type="button" id="btn-mock-pay-success" class="btn btn-success btn-soft btn-sm w-full gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                        <span>Simulasi Bayar Lunas (Mode Mock Lokal)</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </dialog>
</div>
