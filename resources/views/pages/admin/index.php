<?php
/**
 * Admin Backoffice Dashboard (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var string $activeSection
 * @var \Core\Database\Collection|\App\Models\Cinema[] $cinemas
 * @var array<int, array<string, mixed>> $studios
 * @var \Core\Database\Collection|\App\Models\Movie[] $movies
 * @var array<int, array<string, mixed>> $showtimes
 * @var array<int, array<string, mixed>> $orders
 * @var float $totalRevenue
 * @var int $paidCount
 * @var int $unpaidCount
 * @var int $ticketsCount
 * @var int $checkedInCount
 * @var array<int, array<string, mixed>> $topMovies
 */

$activeSection = $activeSection ?? 'overview';
$sectionTitles = [
    'overview'  => 'Dashboard Overview',
    'orders'    => 'Transaksi & Order',
    'movies'    => 'Kelola Film',
    'showtimes' => 'Kelola Jadwal',
    'cinemas'   => 'Kelola Bioskop',
    'studios'   => 'Kelola Studio',
    'users'     => 'Kelola User',
];

$this->layout('layouts/admin');
$this->block('title', $sectionTitles[$activeSection] ?? 'Admin Backoffice');

$adminConfig = [
    'apiCinemas'      => route('api.admin.cinemas.index'),
    'apiStudios'      => route('api.admin.studios.index'),
    'apiMovies'       => route('api.admin.movies.index'),
    'apiUploadPoster' => route('api.admin.movies.upload_poster'),
    'apiShowtimes'    => route('api.admin.showtimes.index'),
    'apiOrders'       => route('api.admin.orders.index'),
    'apiUsers'        => route('api.admin.users.index'),
    'cinemas'      => $cinemas,
    'studios'      => $studios,
    'movies'       => $movies,
    'showtimes'    => $showtimes,
    'orders'       => $orders,
    'users'        => $users ?? [],
    'totalRevenue' => $totalRevenue,
];
?>

<div
    id="admin-dashboard-root"
    data-admin-config="<?= htmlspecialchars((string) json_encode($adminConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
    class="space-y-5"
>
    <!-- Command Header Card -->
    <div class="card bg-base-200/90 border border-base-content/10 shadow-xl">
        <div class="card-body p-4 sm:p-5 flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary/15 border border-primary/30 flex items-center justify-center text-primary shrink-0">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-extrabold tracking-tight">
                        <?= htmlspecialchars($sectionTitles[$activeSection] ?? 'Nexus Cinema Command') ?>
                    </h1>
                    <p class="text-xs text-base-content/60">
                        Operasional real-time bioskop, katalog film, jadwal tayang, &amp; audit transaksi Midtrans.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= route('admin.movies') ?>" class="btn btn-primary btn-xs sm:btn-sm gap-1.5">
                    <i data-lucide="clapperboard" class="w-3.5 h-3.5"></i> Film
                </a>
                <a href="<?= route('admin.showtimes') ?>" class="btn btn-secondary btn-soft btn-xs sm:btn-sm gap-1.5">
                    <i data-lucide="calendar-clock" class="w-3.5 h-3.5"></i> Jadwal
                </a>
                <button type="button" id="btn-admin-refresh" class="btn btn-outline btn-xs sm:btn-sm gap-1.5">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Refresh</span>
                </button>
            </div>
        </div>
    </div>

    <?php if ($activeSection === 'overview'): ?>
        <?php
            $totalOrdersAll = max(1, (int) $paidCount + (int) $unpaidCount + (int) ($expiredCount ?? 0));
            $paidPct = (int) round(((int) $paidCount / $totalOrdersAll) * 100);
            $unpaidPct = (int) round(((int) $unpaidCount / $totalOrdersAll) * 100);
            $checkinPct = $ticketsCount > 0 ? (int) round(((int) $checkedInCount / (int) $ticketsCount) * 100) : 0;
            $maxMovieRev = !empty($topMovies) ? max(1.0, (float) $topMovies[0]['revenue']) : 1.0;
        ?>

        <!-- 5-Column KPI Stats Row -->
        <div class="stats stats-vertical lg:stats-horizontal shadow-xl bg-base-200/80 border border-base-content/10 w-full">
            <div class="stat py-3.5 px-4">
                <div class="stat-figure text-success"><i data-lucide="wallet" class="w-5 h-5"></i></div>
                <div class="stat-title text-[11px] font-mono">PENDAPATAN (PAID)</div>
                <div class="stat-value text-xl font-mono text-success" id="admin-stat-revenue">
                    Rp <?= number_format($totalRevenue, 0, ',', '.') ?>
                </div>
                <div class="stat-desc text-success/80 font-mono text-[11px]" id="admin-stat-orders"><?= (int) $paidCount ?> transaksi sukses</div>
            </div>

            <div class="stat py-3.5 px-4">
                <div class="stat-figure text-warning"><i data-lucide="clock" class="w-5 h-5"></i></div>
                <div class="stat-title text-[11px] font-mono">MENUNGGU BAYAR</div>
                <div class="stat-value text-xl font-mono text-warning"><?= (int) $unpaidCount ?></div>
                <div class="stat-desc text-base-content/60 font-mono text-[11px]"><?= (int) ($expiredCount ?? 0) ?> expired/batal</div>
            </div>

            <div class="stat py-3.5 px-4">
                <div class="stat-figure text-info"><i data-lucide="ticket" class="w-5 h-5"></i></div>
                <div class="stat-title text-[11px] font-mono">E-TIKET TERBIT</div>
                <div class="stat-value text-xl font-mono text-info"><?= (int) $ticketsCount ?></div>
                <div class="stat-desc text-base-content/60 font-mono text-[11px]"><?= (int) $checkedInCount ?> sudah check-in</div>
            </div>

            <div class="stat py-3.5 px-4">
                <div class="stat-figure text-primary"><i data-lucide="film" class="w-5 h-5"></i></div>
                <div class="stat-title text-[11px] font-mono">KATALOG FILM</div>
                <div class="stat-value text-xl font-mono text-primary" id="admin-stat-movies"><?= count($movies) ?></div>
                <div class="stat-desc text-base-content/60 font-mono text-[11px]" id="admin-stat-showtimes"><?= count($showtimes) ?> jadwal tayang</div>
            </div>

            <div class="stat py-3.5 px-4">
                <div class="stat-figure text-accent"><i data-lucide="building-2" class="w-5 h-5"></i></div>
                <div class="stat-title text-[11px] font-mono">BIOSKOP &amp; STUDIO</div>
                <div class="stat-value text-xl font-mono text-accent" id="admin-stat-cinemas"><?= count($cinemas) ?></div>
                <div class="stat-desc text-base-content/60 font-mono text-[11px]"><?= count($studios) ?> studio aktif</div>
            </div>
        </div>

        <!-- Analytics Row: Cinema Performance + Radial Status Rings -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7 card bg-base-200/80 border border-base-content/10 shadow-xl">
                <div class="card-body p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-sm flex items-center gap-2">
                                <i data-lucide="building-2" class="w-4 h-4 text-accent"></i>
                                <span>Performa Bioskop &amp; Penjualan Kursi</span>
                            </h2>
                            <p class="text-[11px] text-base-content/50">Akumulasi kursi terjual dan omzet per cabang bioskop</p>
                        </div>
                        <a href="<?= route('admin.cinemas') ?>" class="btn btn-ghost btn-xs font-mono">Kelola &rarr;</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table table-sm w-full">
                            <thead>
                                <tr class="text-[10px] font-mono uppercase text-base-content/50 border-b border-base-content/10">
                                    <th>Kode</th>
                                    <th>Cabang Bioskop</th>
                                    <th class="text-center">Studio</th>
                                    <th class="text-right">Kursi Terjual</th>
                                    <th class="text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($cinemaStats ?? []) as $cs): ?>
                                    <tr class="border-b border-base-content/5">
                                        <td><span class="badge badge-primary badge-soft badge-xs font-mono"><?= htmlspecialchars((string) $cs['code']) ?></span></td>
                                        <td>
                                            <div class="font-semibold text-xs"><?= htmlspecialchars((string) $cs['name']) ?></div>
                                            <div class="text-[10px] text-base-content/50"><?= htmlspecialchars((string) $cs['city']) ?></div>
                                        </td>
                                        <td class="text-center font-mono text-xs"><?= (int) $cs['studio_count'] ?></td>
                                        <td class="text-right font-mono text-xs font-bold text-info"><?= (int) $cs['seats_sold'] ?></td>
                                        <td class="text-right font-mono text-xs font-bold text-success">Rp <?= number_format((float) $cs['revenue'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Radial Status Rings -->
            <div class="lg:col-span-5 card bg-base-200/80 border border-base-content/10 shadow-xl">
                <div class="card-body p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-sm flex items-center gap-2">
                                <i data-lucide="activity" class="w-4 h-4 text-primary"></i>
                                <span>Kesehatan Transaksi &amp; Gate</span>
                            </h2>
                            <p class="text-[11px] text-base-content/50">Rasio konversi pembayaran &amp; check-in kiosk</p>
                        </div>
                        <span class="badge badge-success badge-soft badge-xs font-mono">Real-Time</span>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center py-2">
                        <div class="flex flex-col items-center gap-2">
                            <div class="radial-progress text-success font-mono text-xs font-bold" style="--value:<?= $paidPct ?>; --size:4.5rem; --thickness:5px;" role="progressbar"><?= $paidPct ?>%</div>
                            <div class="text-[11px] font-semibold">Order PAID</div>
                            <div class="text-[10px] font-mono text-base-content/50"><?= (int) $paidCount ?> order</div>
                        </div>
                        <div class="flex flex-col items-center gap-2">
                            <div class="radial-progress text-warning font-mono text-xs font-bold" style="--value:<?= $unpaidPct ?>; --size:4.5rem; --thickness:5px;" role="progressbar"><?= $unpaidPct ?>%</div>
                            <div class="text-[11px] font-semibold">Pending</div>
                            <div class="text-[10px] font-mono text-base-content/50"><?= (int) $unpaidCount ?> order</div>
                        </div>
                        <div class="flex flex-col items-center gap-2">
                            <div class="radial-progress text-info font-mono text-xs font-bold" style="--value:<?= $checkinPct ?>; --size:4.5rem; --thickness:5px;" role="progressbar"><?= $checkinPct ?>%</div>
                            <div class="text-[11px] font-semibold">Check-In</div>
                            <div class="text-[10px] font-mono text-base-content/50"><?= (int) $checkedInCount ?>/<?= (int) $ticketsCount ?> tiket</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Top Movies + Recent Orders -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-5 card bg-base-200/80 border border-base-content/10 shadow-xl">
                <div class="card-body p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-sm flex items-center gap-2">
                            <i data-lucide="trending-up" class="w-4 h-4 text-success"></i>
                            <span>Top Film Terlaris</span>
                        </h2>
                        <a href="<?= route('admin.movies') ?>" class="btn btn-ghost btn-xs font-mono">Film &rarr;</a>
                    </div>
                    <?php if (empty($topMovies)): ?>
                        <p class="text-xs text-base-content/60">Belum ada transaksi PAID.</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($topMovies as $tm): ?>
                                <?php $barPct = (int) round(((float) $tm['revenue'] / $maxMovieRev) * 100); ?>
                                <div class="space-y-1">
                                    <div class="flex justify-between text-xs">
                                        <span class="font-semibold truncate max-w-[190px]"><?= htmlspecialchars((string) $tm['title']) ?></span>
                                        <span class="font-mono font-bold text-success">Rp <?= number_format((float) $tm['revenue'], 0, ',', '.') ?></span>
                                    </div>
                                    <progress class="progress progress-primary w-full h-1.5" value="<?= $barPct ?>" max="100"></progress>
                                    <div class="text-[10px] font-mono text-base-content/50"><?= (int) $tm['seats_sold'] ?> kursi terjual &bull; <?= (int) $tm['paid_orders'] ?> order</div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="lg:col-span-7 card bg-base-200/80 border border-base-content/10 shadow-xl">
                <div class="card-body p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-bold text-sm flex items-center gap-2">
                            <i data-lucide="receipt" class="w-4 h-4 text-primary"></i>
                            <span>Transaksi Terbaru</span>
                        </h2>
                        <a href="<?= route('admin.orders') ?>" class="btn btn-ghost btn-xs font-mono">Semua Order &rarr;</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table table-sm table-zebra w-full">
                            <thead>
                                <tr class="text-[10px] font-mono uppercase text-base-content/50">
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Film</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($orders, 0, 6) as $ro): ?>
                                    <?php
                                        $st = strtoupper((string) ($ro['status'] ?? 'UNPAID'));
                                        $badge = match ($st) {
                                            'PAID' => 'badge-success',
                                            'UNPAID' => 'badge-warning',
                                            default => 'badge-error',
                                        };
                                    ?>
                                    <tr>
                                        <td class="font-mono text-xs font-bold">
                                            <a href="<?= route('cinema.order.detail', ['orderNumber' => $ro['order_number']]) ?>" class="hover:text-primary">
                                                <?= htmlspecialchars((string) $ro['order_number']) ?>
                                            </a>
                                        </td>
                                        <td class="text-xs max-w-[110px] truncate"><?= htmlspecialchars((string) ($ro['user_name'] ?? '-')) ?></td>
                                        <td class="text-xs max-w-[150px] truncate"><?= htmlspecialchars((string) $ro['movie_title']) ?></td>
                                        <td class="font-mono text-xs">Rp <?= number_format((float) $ro['total_amount'], 0, ',', '.') ?></td>
                                        <td><span class="badge <?= $badge ?> badge-xs font-mono font-bold"><?= htmlspecialchars($st) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 1: ORDERS & TRANSACTIONS -->
    <section data-admin-panel="orders" class="card bg-base-200/80 border border-base-content/10 shadow-xl <?= $activeSection === 'orders' ? '' : 'hidden' ?>">
        <div class="card-body p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="receipt" class="w-4 h-4 text-primary"></i>
                    <span>Monitoring Transaksi &amp; Order</span>
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="input input-bordered input-sm bg-base-300/70 flex items-center gap-1.5 w-full sm:w-56">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-base-content/50"></i>
                        <input type="text" id="admin-orders-search" class="grow text-xs" placeholder="Cari order, nama, film..." />
                    </label>
                    <select id="admin-order-status-filter" class="select select-bordered select-sm bg-base-300/70 w-36 text-xs">
                        <option value="">Semua Status</option>
                        <option value="PAID">PAID</option>
                        <option value="UNPAID">UNPAID</option>
                        <option value="EXPIRED">EXPIRED</option>
                        <option value="CANCELLED">CANCELLED</option>
                    </select>
                    <select id="admin-orders-perpage" class="select select-bordered select-sm bg-base-300/70 w-20 text-xs font-mono">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr class="text-[11px] font-mono uppercase text-base-content/60">
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Film &amp; Studio</th>
                            <th>Kursi</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody id="admin-orders-tbody"></tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-1 text-xs text-base-content/60">
                <div id="admin-orders-info" class="font-mono">Menampilkan 0 data</div>
                <div id="admin-orders-pagination" class="join"></div>
            </div>
        </div>
    </section>

    <!-- TAB 2: MOVIES CRUD -->
    <section data-admin-panel="movies" class="card bg-base-200/80 border border-base-content/10 shadow-xl <?= $activeSection === 'movies' ? '' : 'hidden' ?>">
        <div class="card-body p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="clapperboard" class="w-4 h-4 text-primary"></i>
                    <span>Katalog Film</span>
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="input input-bordered input-sm bg-base-300/70 flex items-center gap-1.5 w-full sm:w-52">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-base-content/50"></i>
                        <input type="text" id="admin-movies-search" class="grow text-xs" placeholder="Cari judul film..." />
                    </label>
                    <select id="admin-movies-status-filter" class="select select-bordered select-sm bg-base-300/70 w-36 text-xs">
                        <option value="">Semua Status</option>
                        <option value="NOW_PLAYING">NOW_PLAYING</option>
                        <option value="UPCOMING">UPCOMING</option>
                        <option value="COMING_SOON">COMING_SOON</option>
                        <option value="ARCHIVED">ARCHIVED</option>
                    </select>
                    <select id="admin-movies-perpage" class="select select-bordered select-sm bg-base-300/70 w-20 text-xs font-mono">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                    <button type="button" id="btn-open-movie-modal" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i> Tambah Film
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr class="text-[11px] font-mono uppercase text-base-content/60">
                            <th>Film</th>
                            <th>Rating</th>
                            <th>Durasi</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="admin-movies-tbody"></tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-1 text-xs text-base-content/60">
                <div id="admin-movies-info" class="font-mono">Menampilkan 0 data</div>
                <div id="admin-movies-pagination" class="join"></div>
            </div>
        </div>
    </section>

    <!-- TAB 3: SHOWTIMES CRUD -->
    <section data-admin-panel="showtimes" class="card bg-base-200/80 border border-base-content/10 shadow-xl <?= $activeSection === 'showtimes' ? '' : 'hidden' ?>">
        <div class="card-body p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="calendar-clock" class="w-4 h-4 text-secondary"></i>
                    <span>Jadwal Penayangan</span>
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="input input-bordered input-sm bg-base-300/70 flex items-center gap-1.5 w-full sm:w-52">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-base-content/50"></i>
                        <input type="text" id="admin-showtimes-search" class="grow text-xs" placeholder="Cari film, studio..." />
                    </label>
                    <select id="admin-showtimes-cinema-filter" class="select select-bordered select-sm bg-base-300/70 w-44 text-xs">
                        <option value="">Semua Bioskop</option>
                    </select>
                    <select id="admin-showtimes-perpage" class="select select-bordered select-sm bg-base-300/70 w-20 text-xs font-mono">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                    <button type="button" id="btn-open-showtime-modal" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i> Buat Jadwal
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr class="text-[11px] font-mono uppercase text-base-content/60">
                            <th>Film</th>
                            <th>Bioskop &amp; Studio</th>
                            <th>Waktu Tayang</th>
                            <th>Harga Dasar</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="admin-showtimes-tbody"></tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-1 text-xs text-base-content/60">
                <div id="admin-showtimes-info" class="font-mono">Menampilkan 0 data</div>
                <div id="admin-showtimes-pagination" class="join"></div>
            </div>
        </div>
    </section>

    <!-- TAB 4: CINEMAS CRUD -->
    <section data-admin-panel="cinemas" class="card bg-base-200/80 border border-base-content/10 shadow-xl <?= $activeSection === 'cinemas' ? '' : 'hidden' ?>">
        <div class="card-body p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="building-2" class="w-4 h-4 text-accent"></i>
                    <span>Cabang Bioskop</span>
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="input input-bordered input-sm bg-base-300/70 flex items-center gap-1.5 w-full sm:w-52">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-base-content/50"></i>
                        <input type="text" id="admin-cinemas-search" class="grow text-xs" placeholder="Cari nama, kode, kota..." />
                    </label>
                    <select id="admin-cinemas-city-filter" class="select select-bordered select-sm bg-base-300/70 w-40 text-xs">
                        <option value="">Semua Kota</option>
                    </select>
                    <select id="admin-cinemas-perpage" class="select select-bordered select-sm bg-base-300/70 w-20 text-xs font-mono">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                    <button type="button" id="btn-open-cinema-modal" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i> Tambah Bioskop
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr class="text-[11px] font-mono uppercase text-base-content/60">
                            <th>Kode</th>
                            <th>Nama Bioskop</th>
                            <th>Kota</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="admin-cinemas-tbody"></tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-1 text-xs text-base-content/60">
                <div id="admin-cinemas-info" class="font-mono">Menampilkan 0 data</div>
                <div id="admin-cinemas-pagination" class="join"></div>
            </div>
        </div>
    </section>

    <!-- TAB 5: STUDIOS CRUD -->
    <section data-admin-panel="studios" class="card bg-base-200/80 border border-base-content/10 shadow-xl <?= $activeSection === 'studios' ? '' : 'hidden' ?>">
        <div class="card-body p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="monitor-play" class="w-4 h-4 text-primary"></i>
                    <span>Manajemen Studio</span>
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="input input-bordered input-sm bg-base-300/70 flex items-center gap-1.5 w-full sm:w-52">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-base-content/50"></i>
                        <input type="text" id="admin-studios-search" class="grow text-xs" placeholder="Cari nama studio, bioskop..." />
                    </label>
                    <select id="admin-studios-cinema-filter" class="select select-bordered select-sm bg-base-300/70 w-44 text-xs">
                        <option value="">Semua Bioskop</option>
                    </select>
                    <select id="admin-studios-type-filter" class="select select-bordered select-sm bg-base-300/70 w-36 text-xs">
                        <option value="">Semua Tipe</option>
                        <option value="REGULAR">REGULAR</option>
                        <option value="PREMIERE">PREMIERE</option>
                        <option value="IMAX">IMAX</option>
                        <option value="DELUXE">DELUXE</option>
                        <option value="SWEETBOX">SWEETBOX</option>
                        <option value="4DX">4DX</option>
                    </select>
                    <select id="admin-studios-perpage" class="select select-bordered select-sm bg-base-300/70 w-20 text-xs font-mono">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                    <button type="button" id="btn-open-studio-modal" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i> Tambah Studio
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr class="text-[11px] font-mono uppercase text-base-content/60">
                            <th>Bioskop</th>
                            <th>Nama Studio</th>
                            <th>Tipe</th>
                            <th class="text-center">Kapasitas</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="admin-studios-tbody"></tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-1 text-xs text-base-content/60">
                <div id="admin-studios-info" class="font-mono">Menampilkan 0 data</div>
                <div id="admin-studios-pagination" class="join"></div>
            </div>
        </div>
    </section>

    <!-- TAB 6: USERS CRUD -->
    <section data-admin-panel="users" class="card bg-base-200/80 border border-base-content/10 shadow-xl <?= $activeSection === 'users' ? '' : 'hidden' ?>">
        <div class="card-body p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="users" class="w-4 h-4 text-info"></i>
                    <span>Manajemen Pengguna</span>
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="input input-bordered input-sm bg-base-300/70 flex items-center gap-1.5 w-full sm:w-56">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-base-content/50"></i>
                        <input type="text" id="admin-users-search" class="grow text-xs" placeholder="Cari nama, email, no HP..." />
                    </label>
                    <select id="admin-users-role-filter" class="select select-bordered select-sm bg-base-300/70 w-36 text-xs">
                        <option value="">Semua Role</option>
                        <option value="admin">Admin</option>
                        <option value="customer">Customer</option>
                    </select>
                    <select id="admin-users-perpage" class="select select-bordered select-sm bg-base-300/70 w-20 text-xs font-mono">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                    <button type="button" id="btn-open-user-modal" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="user-plus" class="w-4 h-4"></i> Tambah User
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr class="text-[11px] font-mono uppercase text-base-content/60">
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Telepon</th>
                            <th>Verifikasi</th>
                            <th class="text-center">Order</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="admin-users-tbody"></tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-1 text-xs text-base-content/60">
                <div id="admin-users-info" class="font-mono">Menampilkan 0 data</div>
                <div id="admin-users-pagination" class="join"></div>
            </div>
        </div>
    </section>

    <!-- MODAL: Tambah / Edit Film -->
    <dialog id="modal-admin-movie" class="modal">
        <div class="modal-box bg-base-200 border border-base-content/10 max-w-lg space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-base" id="modal-movie-title">Tambah Film Baru</h3>
                <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-xs btn-circle btn-ghost" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="form-admin-movie" class="space-y-2.5" data-turbo="false">
                <input type="hidden" name="id" id="movie-id" value="" />
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Judul Film *</legend>
                    <input type="text" name="title" id="movie-title" required class="input input-sm w-full bg-base-300/80" />
                </fieldset>
                <div class="grid grid-cols-3 gap-2.5">
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Durasi (Menit) *</legend>
                        <input type="number" name="duration_minutes" id="movie-duration" min="30" value="120" required class="input input-sm w-full bg-base-300/80" />
                    </fieldset>
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Rating Usia</legend>
                        <select name="age_rating" id="movie-rating" class="select select-sm w-full bg-base-300/80">
                            <option value="SU">SU</option>
                            <option value="13+" selected>13+</option>
                            <option value="17+">17+</option>
                        </select>
                    </fieldset>
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Status</legend>
                        <select name="status" id="movie-status" class="select select-sm w-full bg-base-300/80">
                            <option value="NOW_PLAYING">NOW_PLAYING</option>
                            <option value="UPCOMING">UPCOMING</option>
                            <option value="ARCHIVED">ARCHIVED</option>
                        </select>
                    </fieldset>
                </div>
                <fieldset class="fieldset space-y-2">
                    <legend class="fieldset-legend text-xs">Poster Film (Upload + Crop 2:3 + WebP)</legend>
                    <div class="flex items-start gap-3">
                        <div class="relative w-20 aspect-[2/3] rounded-lg border border-base-content/15 bg-base-300 overflow-hidden shrink-0">
                            <img id="movie-poster-preview" src="" alt="Preview Poster" class="w-full h-full object-cover hidden" />
                            <div id="movie-poster-empty" class="w-full h-full flex flex-col items-center justify-center text-base-content/40 text-[10px] text-center p-1.5">
                                <i data-lucide="image" class="w-5 h-5 mb-1 opacity-60"></i>
                                <span>Tanpa Poster</span>
                            </div>
                            <span id="movie-poster-badge" class="hidden absolute bottom-1 inset-x-1 text-center text-[9px] font-mono bg-base-100/90 text-base-content rounded px-1 py-0.5 truncate shadow">Saat ini</span>
                        </div>
                        <div class="flex-1 space-y-1.5 min-w-0">
                            <input type="text" name="poster_url" id="movie-poster" placeholder="https://... atau /storage/posters/..." class="input input-sm w-full bg-base-300/80 font-mono text-xs" />
                            <input type="file" id="movie-poster-file" accept="image/*" class="file-input file-input-bordered file-input-xs w-full bg-base-300/80" />
                            <p class="text-[11px] text-base-content/50">Preview poster tampil di kiri. Upload file baru untuk mengganti &amp; crop 2:3.</p>
                        </div>
                    </div>

                    <!-- Interactive 2:3 Image Cutter & WebP Converter -->
                    <div id="poster-cropper-box" class="hidden bg-base-300/80 border border-primary/30 rounded-xl p-3 space-y-2.5">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-primary flex items-center gap-1">
                                <i data-lucide="crop" class="w-3.5 h-3.5"></i> Potong Poster (2:3 &rarr; 600&times;900 WebP)
                            </span>
                            <span id="poster-cropper-meta" class="font-mono text-base-content/60">WebP 86%</span>
                        </div>
                        <div class="flex flex-col sm:flex-row items-center gap-3">
                            <canvas
                                id="poster-cropper-canvas"
                                width="180"
                                height="270"
                                class="rounded-lg border-2 border-primary/60 bg-base-100 cursor-grab active:cursor-grabbing touch-none shrink-0"
                            ></canvas>
                            <div class="flex-1 w-full space-y-2.5">
                                <div class="text-[11px] text-base-content/70">
                                    Geser gambar di dalam bingkai untuk mengatur posisi crop, lalu atur zoom di bawah.
                                </div>
                                <div class="space-y-1">
                                    <div class="flex justify-between text-[10px] font-mono text-base-content/60">
                                        <span>Zoom</span>
                                        <span id="poster-cropper-zoom-val">1.00x</span>
                                    </div>
                                    <input type="range" id="poster-cropper-zoom" min="1" max="3" step="0.05" value="1" class="range range-primary range-xs w-full" />
                                </div>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <button type="button" id="btn-crop-upload-poster" class="btn btn-primary btn-xs gap-1">
                                        <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                                        <span>Crop, Convert WebP &amp; Upload</span>
                                    </button>
                                    <button type="button" id="btn-crop-cancel" class="btn btn-ghost btn-xs">Batal</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Sinopsis</legend>
                    <textarea name="synopsis" id="movie-synopsis" rows="2" class="textarea textarea-sm w-full bg-base-300/80"></textarea>
                </fieldset>
                <div class="modal-action pt-1">
                    <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-ghost btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan Film
                    </button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>

    <!-- MODAL: Buat Jadwal Tayang -->
    <dialog id="modal-admin-showtime" class="modal">
        <div class="modal-box bg-base-200 border border-base-content/10 max-w-md space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-base">Buat Jadwal Tayang Baru</h3>
                <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-xs btn-circle btn-ghost" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="form-admin-showtime" class="space-y-2.5" data-turbo="false">
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Pilih Film *</legend>
                    <select name="movie_id" id="showtime-movie-id" required class="select select-sm w-full bg-base-300/80"></select>
                </fieldset>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Pilih Studio *</legend>
                    <select name="studio_id" id="showtime-studio-id" required class="select select-sm w-full bg-base-300/80"></select>
                </fieldset>
                <div class="grid grid-cols-2 gap-2.5">
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Waktu Mulai *</legend>
                        <input type="text" name="start_time" id="showtime-start" value="<?= date('Y-m-d 19:00:00') ?>" required class="input input-sm w-full bg-base-300/80 font-mono" />
                    </fieldset>
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Waktu Selesai *</legend>
                        <input type="text" name="end_time" id="showtime-end" value="<?= date('Y-m-d 21:30:00') ?>" required class="input input-sm w-full bg-base-300/80 font-mono" />
                    </fieldset>
                </div>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Harga Dasar Tiket (Rp) *</legend>
                    <input type="number" name="base_price" id="showtime-price" value="55000" min="10000" step="1000" required class="input input-sm w-full bg-base-300/80 font-mono" />
                </fieldset>
                <div class="modal-action pt-1">
                    <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-ghost btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>

    <!-- MODAL: Tambah / Edit Bioskop -->
    <dialog id="modal-admin-cinema" class="modal">
        <div class="modal-box bg-base-200 border border-base-content/10 max-w-md space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-base" id="modal-cinema-title">Tambah Bioskop Baru</h3>
                <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-xs btn-circle btn-ghost" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="form-admin-cinema" class="space-y-2.5" data-turbo="false">
                <input type="hidden" name="id" id="cinema-id" value="" />
                <div class="grid grid-cols-3 gap-2.5">
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Kode *</legend>
                        <input type="text" name="code" id="cinema-code" placeholder="CGV-CP" required class="input input-sm w-full bg-base-300/80 font-mono uppercase" />
                    </fieldset>
                    <fieldset class="fieldset col-span-2">
                        <legend class="fieldset-legend text-xs">Nama Bioskop *</legend>
                        <input type="text" name="name" id="cinema-name" placeholder="CGV Central Park" required class="input input-sm w-full bg-base-300/80" />
                    </fieldset>
                </div>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Kota *</legend>
                    <input type="text" name="city" id="cinema-city" placeholder="Jakarta Barat" required class="input input-sm w-full bg-base-300/80" />
                </fieldset>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Alamat Lengkap *</legend>
                    <textarea name="address" id="cinema-address" rows="2" required class="textarea textarea-sm w-full bg-base-300/80"></textarea>
                </fieldset>
                <label class="label cursor-pointer justify-start gap-2 pt-1">
                    <input type="checkbox" name="is_active" id="cinema-active" class="toggle toggle-primary toggle-sm" checked />
                    <span class="text-xs font-medium">Bioskop Aktif</span>
                </label>
                <div class="modal-action pt-1">
                    <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-ghost btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan Bioskop
                    </button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>

    <!-- MODAL: Tambah / Edit Studio -->
    <dialog id="modal-admin-studio" class="modal">
        <div class="modal-box bg-base-200 border border-base-content/10 max-w-md space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-base" id="modal-studio-title">Tambah Studio Baru</h3>
                <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-xs btn-circle btn-ghost" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="form-admin-studio" class="space-y-2.5" data-turbo="false">
                <input type="hidden" name="id" id="studio-id" value="" />
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Cabang Bioskop *</legend>
                    <select name="cinema_id" id="studio-cinema-id" required class="select select-sm w-full bg-base-300/80"></select>
                </fieldset>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Nama Studio *</legend>
                    <input type="text" name="name" id="studio-name" placeholder="Studio 3 (IMAX)" required class="input input-sm w-full bg-base-300/80" />
                </fieldset>
                <div class="grid grid-cols-2 gap-2.5">
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Tipe Studio *</legend>
                        <select name="studio_type" id="studio-type" required class="select select-sm w-full bg-base-300/80">
                            <option value="REGULAR">REGULAR</option>
                            <option value="PREMIERE">PREMIERE</option>
                            <option value="IMAX">IMAX</option>
                            <option value="DELUXE">DELUXE</option>
                            <option value="SWEETBOX">SWEETBOX</option>
                            <option value="4DX">4DX</option>
                        </select>
                    </fieldset>
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Kapasitas Kursi *</legend>
                        <input type="number" name="capacity" id="studio-capacity" value="98" min="10" max="500" required class="input input-sm w-full bg-base-300/80 font-mono" />
                    </fieldset>
                </div>
                <div class="modal-action pt-1">
                    <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-ghost btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan Studio
                    </button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>

    <!-- MODAL: Tambah / Edit User -->
    <dialog id="modal-admin-user" class="modal">
        <div class="modal-box bg-base-200 border border-base-content/10 max-w-md space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-base" id="modal-user-title">Tambah User Baru</h3>
                <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-xs btn-circle btn-ghost" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form id="form-admin-user" class="space-y-2.5" data-turbo="false">
                <input type="hidden" name="id" id="user-id" value="" />
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Nama Lengkap *</legend>
                    <input type="text" name="name" id="user-name" placeholder="Nama lengkap" required class="input input-sm w-full bg-base-300/80" />
                </fieldset>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Alamat Email *</legend>
                    <input type="email" name="email" id="user-email" placeholder="user@nexus.test" required class="input input-sm w-full bg-base-300/80 font-mono" />
                </fieldset>
                <div class="grid grid-cols-2 gap-2.5">
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">Role *</legend>
                        <select name="role" id="user-role" required class="select select-sm w-full bg-base-300/80">
                            <option value="customer">Customer</option>
                            <option value="admin">Admin</option>
                        </select>
                    </fieldset>
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs">No. Telepon</legend>
                        <input type="text" name="phone" id="user-phone" placeholder="0812..." class="input input-sm w-full bg-base-300/80 font-mono" />
                    </fieldset>
                </div>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs" id="user-password-label">Password *</legend>
                    <label class="input input-sm w-full bg-base-300/80 flex items-center gap-2">
                        <input type="password" name="password" id="user-password" placeholder="Minimal 6 karakter" minlength="6" class="grow" />
                        <button type="button" data-password-toggle class="btn btn-ghost btn-xs btn-circle opacity-60 hover:opacity-100" aria-label="Lihat password">
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                        </button>
                    </label>
                </fieldset>
                <label class="label cursor-pointer justify-start gap-2 pt-1">
                    <input type="checkbox" name="is_verified" id="user-verified" class="toggle toggle-success toggle-sm" checked />
                    <span class="text-xs font-medium">Email Terverifikasi</span>
                </label>
                <div class="modal-action pt-1">
                    <button type="button" onclick="this.closest('dialog')?.close()" class="btn btn-ghost btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan User
                    </button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>
</div>
