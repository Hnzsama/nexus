<?php
/**
 * Halaman Jadwal & Katalog Film Bioskop (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var \Core\Database\Collection|\App\Models\Cinema[] $cinemas
 * @var array<int, \App\Models\Movie> $movies
 * @var array<int, array<int, array<string, mixed>>> $showtimesByMovie
 * @var int $selectedCinemaId
 * @var string $searchQuery
 */

$this->layout('layouts/main');
$this->block('title', 'Jadwal Tayang & Katalog Film');

$flashError = flash('error');
$flashSuccess = flash('success');
?>

<div class="space-y-4">
    <!-- Compact Toolbar: Judul, Tab Bioskop & Pencarian Sejajar -->
    <div class="card bg-base-200/70 border border-base-content/10 shadow-lg">
        <div class="card-body p-3.5 sm:p-4 gap-3">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="clapperboard" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h1 class="text-lg sm:text-xl font-extrabold tracking-tight leading-tight">
                            Jadwal Tayang &amp; Katalog Film
                        </h1>
                        <p class="text-[11px] font-mono text-base-content/60">
                            <?= date('d M Y') ?> &bull; <?= count($movies) ?> Film Sedang Tayang
                        </p>
                    </div>
                </div>

                <form action="<?= route('cinema.movies') ?>" method="GET" class="flex items-center gap-2">
                    <?php if ($selectedCinemaId > 0): ?>
                        <input type="hidden" name="cinema_id" value="<?= (int) $selectedCinemaId ?>" />
                    <?php endif; ?>
                    <label class="input input-sm bg-base-300/80 flex items-center gap-2 w-full sm:w-56">
                        <i data-lucide="search" class="w-3.5 h-3.5 opacity-50"></i>
                        <input
                            type="text"
                            name="q"
                            value="<?= htmlspecialchars((string) $searchQuery) ?>"
                            placeholder="Cari judul film..."
                            class="grow"
                        />
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        <span>Cari</span>
                    </button>
                    <?php if ($searchQuery !== '' || $selectedCinemaId > 0): ?>
                        <a href="<?= route('cinema.movies') ?>" class="btn btn-ghost btn-sm">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Cinema Filter Tabs (Width Fits Content) -->
            <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-base-content/10">
                <span class="text-[11px] font-mono uppercase text-base-content/50 mr-1">Bioskop:</span>
                <div role="tablist" class="tabs tabs-box bg-base-300/70 p-1 overflow-x-auto max-w-full">
                    <a
                        role="tab"
                        href="<?= route('cinema.movies') . ($searchQuery !== '' ? '?q=' . urlencode($searchQuery) : '') ?>"
                        class="tab tab-xs sm:tab-sm font-medium <?= $selectedCinemaId === 0 ? 'tab-active bg-primary text-primary-content font-bold' : '' ?>"
                    >
                        Semua Bioskop
                    </a>
                    <?php foreach ($cinemas as $cinema): ?>
                        <?php
                            $tabUrl = route('cinema.movies') . '?cinema_id=' . (int) $cinema->id . ($searchQuery !== '' ? '&q=' . urlencode($searchQuery) : '');
                        ?>
                        <a
                            role="tab"
                            href="<?= $tabUrl ?>"
                            class="tab tab-xs sm:tab-sm font-medium whitespace-nowrap <?= (int) $cinema->id === (int) $selectedCinemaId ? 'tab-active bg-primary text-primary-content font-bold' : '' ?>"
                        >
                            <?= htmlspecialchars((string) $cinema->name) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($flashSuccess)): ?>
        <div role="alert" class="alert alert-success alert-soft py-2.5">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span class="text-xs sm:text-sm"><?= htmlspecialchars((string) $flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div role="alert" class="alert alert-error alert-soft py-2.5">
            <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0"></i>
            <span class="text-xs sm:text-sm"><?= htmlspecialchars((string) $flashError) ?></span>
        </div>
    <?php endif; ?>

    <!-- 2-Column Balanced Schedule Cards -->
    <?php if (empty($movies)): ?>
        <div class="card bg-base-200/60 border border-base-content/10">
            <div class="card-body items-center text-center py-10 space-y-2">
                <i data-lucide="film" class="w-8 h-8 text-base-content/40"></i>
                <h2 class="card-title text-base">Tidak Ada Film Ditemukan</h2>
                <p class="text-xs text-base-content/60">Coba ubah kata kunci pencarian atau pilih semua bioskop.</p>
                <a href="<?= route('cinema.movies') ?>" class="btn btn-outline btn-primary btn-xs mt-1">Reset Filter</a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <?php foreach ($movies as $movie): ?>
                <?php
                    $movieId = (int) $movie->id;
                    $slots = $showtimesByMovie[$movieId] ?? [];
                    $rating = (string) ($movie->age_rating ?? '13+');
                    $ratingBadge = match ($rating) {
                        '17+' => 'badge-error',
                        '13+' => 'badge-warning',
                        default => 'badge-success',
                    };
                    $posterUrl = !empty($movie->poster_url)
                        ? (string) $movie->poster_url
                        : 'https://picsum.photos/seed/movie-' . $movieId . '/600/800';

                    $byCinema = [];
                    foreach ($slots as $slot) {
                        $cId = (string) $slot['cinema_id'];
                        if (!isset($byCinema[$cId])) {
                            $byCinema[$cId] = [
                                'cinema_name' => $slot['cinema_name'],
                                'cinema_code' => $slot['cinema_code'],
                                'city'        => $slot['city'],
                                'slots'       => [],
                            ];
                        }
                        $byCinema[$cId]['slots'][] = $slot;
                    }
                ?>
                <div class="card bg-base-200/75 border border-base-content/10 shadow-xl hover:border-primary/45 transition-all">
                    <div class="card-body p-3.5 sm:p-4">
                        <div class="flex flex-col sm:flex-row gap-3.5">
                            <!-- Poster Wrapper (Bukan direct <figure> DaisyUI agar badge top-left presisi) -->
                            <a
                                href="<?= route('cinema.movie.detail', ['slug' => $movie->slug]) ?>"
                                class="relative w-full sm:w-36 h-48 sm:h-52 rounded-xl overflow-hidden bg-base-300 shrink-0 border border-base-content/10 group block"
                            >
                                <img
                                    src="<?= htmlspecialchars($posterUrl) ?>"
                                    alt="<?= htmlspecialchars((string) $movie->title) ?>"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    loading="lazy"
                                />
                                <div class="absolute top-2 left-2 flex items-center gap-1">
                                    <span class="badge badge-xs <?= $ratingBadge ?> font-mono font-bold shadow"><?= htmlspecialchars($rating) ?></span>
                                </div>
                                <div class="absolute bottom-2 left-2 right-2 flex justify-between items-center">
                                    <span class="badge badge-xs badge-neutral font-mono shadow gap-1">
                                        <i data-lucide="clock" class="w-2.5 h-2.5"></i>
                                        <?= (int) $movie->duration_minutes ?>m
                                    </span>
                                </div>
                            </a>

                            <!-- Right Content: Info & Compact Showtimes -->
                            <div class="flex-1 min-w-0 flex flex-col justify-between gap-2.5">
                                <div class="space-y-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h2 class="text-base sm:text-lg font-extrabold leading-snug line-clamp-1">
                                            <a href="<?= route('cinema.movie.detail', ['slug' => $movie->slug]) ?>" class="hover:text-primary transition-colors">
                                                <?= htmlspecialchars((string) $movie->title) ?>
                                            </a>
                                        </h2>
                                        <a href="<?= route('cinema.movie.detail', ['slug' => $movie->slug]) ?>" class="link link-primary text-[11px] font-semibold shrink-0 inline-flex items-center gap-0.5 mt-1">
                                            <span>Detail</span>
                                            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                    <p class="text-xs text-base-content/65 line-clamp-2 leading-relaxed">
                                        <?= htmlspecialchars((string) ($movie->synopsis ?? '')) ?>
                                    </p>
                                </div>

                                <?php if (empty($byCinema)): ?>
                                    <div class="text-xs text-base-content/50 italic py-2 border-t border-base-content/10">
                                        Belum ada jadwal tayang aktif pada bioskop terpilih.
                                    </div>
                                <?php else: ?>
                                    <div class="space-y-2 pt-2 border-t border-base-content/10">
                                        <?php foreach ($byCinema as $cGroup): ?>
                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                                    <div class="flex items-center gap-1.5 min-w-0">
                                                        <span class="badge badge-accent badge-soft badge-xs font-mono shrink-0"><?= htmlspecialchars((string) $cGroup['cinema_code']) ?></span>
                                                        <span class="font-bold text-base-content truncate"><?= htmlspecialchars((string) $cGroup['cinema_name']) ?></span>
                                                    </div>
                                                    <span class="text-base-content/50 shrink-0"><?= htmlspecialchars((string) $cGroup['city']) ?></span>
                                                </div>

                                                <div class="grid grid-cols-3 gap-1.5">
                                                    <?php foreach ($cGroup['slots'] as $slot): ?>
                                                        <?php
                                                            $ts = strtotime((string) $slot['start_time']);
                                                            $timeStr = date('H:i', $ts);
                                                            $avail = (int) ($slot['available_seats'] ?? 0);
                                                            $priceK = number_format((float) $slot['base_price'] / 1000, 0) . 'rb';
                                                        ?>
                                                        <a
                                                            href="<?= route('cinema.seats', ['id' => $slot['id']]) ?>"
                                                            title="<?= htmlspecialchars((string) $slot['studio_name'] . ' • Rp ' . number_format((float) $slot['base_price'], 0, ',', '.')) ?>"
                                                            class="flex flex-col px-2.5 py-1.5 rounded-lg bg-base-300/80 border border-base-content/10 hover:border-primary hover:bg-primary/15 transition-all"
                                                        >
                                                            <div class="flex items-center justify-between gap-1">
                                                                <span class="font-mono text-xs sm:text-sm font-extrabold text-primary"><?= htmlspecialchars($timeStr) ?></span>
                                                                <span class="text-[10px] font-mono font-bold text-success">Rp <?= htmlspecialchars($priceK) ?></span>
                                                            </div>
                                                            <div class="flex items-center justify-between gap-1 text-[10px] text-base-content/60">
                                                                <span class="font-mono truncate"><?= htmlspecialchars((string) $slot['studio_type']) ?></span>
                                                                <span class="font-mono <?= $avail <= 10 ? 'text-warning' : '' ?>"><?= $avail ?> kursi</span>
                                                            </div>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
