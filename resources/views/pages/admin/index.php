<?php
/**
 * Admin Backoffice Dashboard (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var \Core\Database\Collection|\App\Models\Cinema[] $cinemas
 * @var array<int, array<string, mixed>> $studios
 * @var \Core\Database\Collection|\App\Models\Movie[] $movies
 * @var array<int, array<string, mixed>> $showtimes
 * @var array<int, array<string, mixed>> $orders
 * @var float $totalRevenue
 */

$this->layout('layouts/main');
$this->block('title', 'Admin Backoffice');

$adminConfig = [
    'apiCinemas'   => route('api.admin.cinemas.index'),
    'apiMovies'    => route('api.admin.movies.index'),
    'apiShowtimes' => route('api.admin.showtimes.index'),
    'apiOrders'    => route('api.admin.orders.index'),
    'cinemas'      => $cinemas,
    'studios'      => $studios,
    'movies'       => $movies,
    'showtimes'    => $showtimes,
    'orders'       => $orders,
    'totalRevenue' => $totalRevenue,
];
?>

<div
    id="admin-dashboard-root"
    data-admin-config="<?= htmlspecialchars((string) json_encode($adminConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
    class="space-y-4"
>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-base-content/10">
        <div>
            <div class="flex items-center gap-2">
                <span class="badge badge-warning badge-xs font-mono font-bold">ADMIN BACKOFFICE</span>
                <span class="text-[11px] font-mono text-base-content/60">Manajemen Master &amp; Transaksi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight mt-0.5">
                Panel Kontrol Nexus Cinema
            </h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" id="btn-admin-refresh" class="btn btn-outline btn-sm gap-1.5">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                <span>Muat Ulang Data</span>
            </button>
        </div>
    </div>

    <!-- KPI Stats -->
    <div class="stats stats-vertical sm:stats-horizontal shadow-lg bg-base-200/70 border border-base-content/10 w-full">
        <div class="stat py-3 px-4">
            <div class="stat-figure text-success"><i data-lucide="wallet" class="w-5 h-5"></i></div>
            <div class="stat-title text-[11px] font-mono">PENDAPATAN (PAID)</div>
            <div class="stat-value text-xl font-mono text-success" id="admin-stat-revenue">
                Rp <?= number_format($totalRevenue, 0, ',', '.') ?>
            </div>
            <div class="stat-desc text-base-content/60" id="admin-stat-orders"><?= count($orders) ?> transaksi tercatat</div>
        </div>

        <div class="stat py-3 px-4">
            <div class="stat-figure text-primary"><i data-lucide="film" class="w-5 h-5"></i></div>
            <div class="stat-title text-[11px] font-mono">KATALOG FILM</div>
            <div class="stat-value text-xl font-mono text-primary" id="admin-stat-movies"><?= count($movies) ?></div>
            <div class="stat-desc text-base-content/60">Judul film terdaftar</div>
        </div>

        <div class="stat py-3 px-4">
            <div class="stat-figure text-accent"><i data-lucide="building-2" class="w-5 h-5"></i></div>
            <div class="stat-title text-[11px] font-mono">BIOSKOP &amp; STUDIO</div>
            <div class="stat-value text-xl font-mono text-accent" id="admin-stat-cinemas"><?= count($cinemas) ?></div>
            <div class="stat-desc text-base-content/60"><?= count($studios) ?> studio aktif</div>
        </div>

        <div class="stat py-3 px-4">
            <div class="stat-figure text-secondary"><i data-lucide="calendar-clock" class="w-5 h-5"></i></div>
            <div class="stat-title text-[11px] font-mono">JADWAL TAYANG</div>
            <div class="stat-value text-xl font-mono text-secondary" id="admin-stat-showtimes"><?= count($showtimes) ?></div>
            <div class="stat-desc text-base-content/60">Slot tayang aktif</div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div role="tablist" class="tabs tabs-box bg-base-200/80 border border-base-content/10 p-1 overflow-x-auto" id="admin-tabs">
        <button type="button" role="tab" data-admin-tab="orders" class="tab tab-sm font-semibold tab-active bg-primary text-primary-content gap-1.5">
            <i data-lucide="receipt" class="w-3.5 h-3.5"></i> Laporan Transaksi
        </button>
        <button type="button" role="tab" data-admin-tab="movies" class="tab tab-sm font-semibold gap-1.5">
            <i data-lucide="clapperboard" class="w-3.5 h-3.5"></i> Kelola Film
        </button>
        <button type="button" role="tab" data-admin-tab="showtimes" class="tab tab-sm font-semibold gap-1.5">
            <i data-lucide="calendar-clock" class="w-3.5 h-3.5"></i> Kelola Jadwal
        </button>
        <button type="button" role="tab" data-admin-tab="cinemas" class="tab tab-sm font-semibold gap-1.5">
            <i data-lucide="building-2" class="w-3.5 h-3.5"></i> Kelola Bioskop
        </button>
    </div>

    <!-- TAB 1: ORDERS & TRANSACTIONS -->
    <section data-admin-panel="orders" class="card bg-base-200/70 border border-base-content/10 shadow-xl">
        <div class="card-body p-3.5 sm:p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="receipt" class="w-4 h-4 text-primary"></i>
                    <span>Monitoring Transaksi &amp; Order</span>
                </h2>
                <div class="flex items-center gap-2">
                    <select id="admin-order-status-filter" class="select select-sm bg-base-300/80 w-40">
                        <option value="">Semua Status</option>
                        <option value="PAID">PAID</option>
                        <option value="UNPAID">UNPAID</option>
                        <option value="EXPIRED">EXPIRED</option>
                        <option value="CANCELLED">CANCELLED</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Film &amp; Studio</th>
                            <th>Kursi</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody id="admin-orders-tbody">
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="7" class="text-center text-xs text-base-content/50 py-6">Belum ada transaksi tercatat.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $o): ?>
                                <?php
                                    $st = strtoupper((string) $o['status']);
                                    $stBadge = match ($st) {
                                        'PAID' => 'badge-success',
                                        'UNPAID' => 'badge-warning',
                                        default => 'badge-error',
                                    };
                                ?>
                                <tr>
                                    <td class="font-mono text-xs font-bold"><?= htmlspecialchars((string) $o['order_number']) ?></td>
                                    <td>
                                        <div class="font-semibold text-xs"><?= htmlspecialchars((string) $o['user_name']) ?></div>
                                        <div class="text-[11px] text-base-content/60 font-mono"><?= htmlspecialchars((string) $o['user_email']) ?></div>
                                    </td>
                                    <td>
                                        <div class="font-semibold text-xs"><?= htmlspecialchars((string) $o['movie_title']) ?></div>
                                        <div class="text-[11px] text-base-content/60"><?= htmlspecialchars((string) $o['cinema_name']) ?> &bull; <?= htmlspecialchars((string) $o['studio_name']) ?></div>
                                    </td>
                                    <td class="font-mono text-xs"><?= (int) $o['total_seats'] ?></td>
                                    <td class="font-mono text-xs font-bold text-success">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="badge <?= $stBadge ?> badge-xs font-mono font-bold"><?= htmlspecialchars($st) ?></span>
                                        <?php if (!empty($o['payment_type'])): ?>
                                            <span class="badge badge-ghost badge-xs font-mono ml-1"><?= htmlspecialchars((string) $o['payment_type']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right">
                                        <a href="<?= route('cinema.order.detail', ['orderNumber' => $o['order_number']]) ?>" class="btn btn-ghost btn-xs">
                                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- TAB 2: MOVIES CRUD -->
    <section data-admin-panel="movies" class="card bg-base-200/70 border border-base-content/10 shadow-xl hidden">
        <div class="card-body p-3.5 sm:p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="clapperboard" class="w-4 h-4 text-primary"></i>
                    <span>Katalog Film</span>
                </h2>
                <button type="button" id="btn-open-movie-modal" class="btn btn-primary btn-sm gap-1.5">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Film
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr>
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
        </div>
    </section>

    <!-- TAB 3: SHOWTIMES CRUD -->
    <section data-admin-panel="showtimes" class="card bg-base-200/70 border border-base-content/10 shadow-xl hidden">
        <div class="card-body p-3.5 sm:p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="calendar-clock" class="w-4 h-4 text-secondary"></i>
                    <span>Jadwal Penayangan</span>
                </h2>
                <button type="button" id="btn-open-showtime-modal" class="btn btn-primary btn-sm gap-1.5">
                    <i data-lucide="plus" class="w-4 h-4"></i> Buat Jadwal
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr>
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
        </div>
    </section>

    <!-- TAB 4: CINEMAS CRUD -->
    <section data-admin-panel="cinemas" class="card bg-base-200/70 border border-base-content/10 shadow-xl hidden">
        <div class="card-body p-3.5 sm:p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-base flex items-center gap-2">
                    <i data-lucide="building-2" class="w-4 h-4 text-accent"></i>
                    <span>Cabang Bioskop</span>
                </h2>
                <button type="button" id="btn-open-cinema-modal" class="btn btn-primary btn-sm gap-1.5">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Bioskop
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-base-content/10">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr>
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
        </div>
    </section>

    <!-- MODAL: Tambah / Edit Film -->
    <dialog id="modal-admin-movie" class="modal">
        <div class="modal-box bg-base-200 border border-base-content/10 max-w-lg space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-base" id="modal-movie-title">Tambah Film Baru</h3>
                <form method="dialog"><button class="btn btn-xs btn-circle btn-ghost"><i data-lucide="x" class="w-4 h-4"></i></button></form>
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
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">URL Poster</legend>
                    <input type="url" name="poster_url" id="movie-poster" placeholder="https://..." class="input input-sm w-full bg-base-300/80" />
                </fieldset>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend text-xs">Sinopsis</legend>
                    <textarea name="synopsis" id="movie-synopsis" rows="2" class="textarea textarea-sm w-full bg-base-300/80"></textarea>
                </fieldset>
                <div class="modal-action pt-1">
                    <form method="dialog"><button class="btn btn-ghost btn-sm">Batal</button></form>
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
                <form method="dialog"><button class="btn btn-xs btn-circle btn-ghost"><i data-lucide="x" class="w-4 h-4"></i></button></form>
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
                    <form method="dialog"><button class="btn btn-ghost btn-sm">Batal</button></form>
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
                <form method="dialog"><button class="btn btn-xs btn-circle btn-ghost"><i data-lucide="x" class="w-4 h-4"></i></button></form>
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
                    <form method="dialog"><button class="btn btn-ghost btn-sm">Batal</button></form>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan Bioskop
                    </button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>
</div>
