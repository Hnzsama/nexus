<?php
/**
 * Movie Detail & Showtime Selection Page (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var \App\Models\Movie $movie
 * @var array<string, array<string, mixed>> $groupedShowtimes
 * @var int $totalSlots
 */

$this->layout('layouts/main');
$this->block('title', (string) $movie->title);

// SEO Open Graph overrides for this movie page
$appUrl = rtrim((string) env('APP_URL', 'http://localhost'), '/');
$ogTitle = $movie->title ?? '';
$ogDescription = $movie->synopsis ?? '';
$ogImage = !empty($movie->poster_url) ? (string) $movie->poster_url : '/web-app-manifest-512x512.png';
if (!preg_match('~^https?://~i', $ogImage)) {
    $ogImage = $appUrl . $ogImage;
}
$ogUrlPath = route('cinema.movie.detail', ['slug' => $movie->slug]);
$ogUrl = preg_match('~^https?://~i', $ogUrlPath) ? $ogUrlPath : $appUrl . $ogUrlPath;
$this->block('og_title', $ogTitle);
$this->block('og_description', $ogDescription);
$this->block('og_image', $ogImage);
$this->block('og_url', $ogUrl);
$this->block('og_type', 'video.movie');

$rating = (string) ($movie->age_rating ?? '13+');
$ratingBadge = match ($rating) {
    '17+' => 'badge-error',
    '13+' => 'badge-warning',
    default => 'badge-success',
};
$posterUrl = !empty($movie->poster_url)
    ? (string) $movie->poster_url
    : 'https://picsum.photos/seed/movie-' . (int) $movie->id . '/600/800';
?>

<div class="space-y-4">
    <div class="breadcrumbs text-xs text-base-content/60 py-0">
        <ul>
            <li><a href="<?= route('home') ?>"><i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i> Beranda</a></li>
            <li><a href="<?= route('cinema.movies') ?>">Jadwal &amp; Film</a></li>
            <li><?= htmlspecialchars((string) $movie->title) ?></li>
        </ul>
    </div>

    <!-- Compact Movie Hero Detail Card -->
    <div class="card lg:card-side bg-base-200/70 border border-base-content/10 shadow-xl overflow-hidden">
        <figure class="lg:w-52 shrink-0 bg-base-300">
            <img
                src="<?= htmlspecialchars($posterUrl) ?>"
                alt="<?= htmlspecialchars((string) $movie->title) ?>"
                class="w-full h-60 lg:h-full object-cover"
            />
        </figure>
        <div class="card-body p-4 sm:p-5 justify-between gap-3">
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="badge badge-sm <?= $ratingBadge ?> font-mono font-bold"><?= htmlspecialchars($rating) ?></span>
                    <span class="badge badge-sm badge-primary badge-soft font-mono gap-1">
                        <i data-lucide="clock" class="w-3 h-3"></i>
                        <?= (int) $movie->duration_minutes ?> Menit
                    </span>
                    <span class="badge badge-sm badge-neutral font-mono"><?= htmlspecialchars((string) ($movie->status ?? 'NOW_PLAYING')) ?></span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    <?= htmlspecialchars((string) $movie->title) ?>
                </h1>

                <p class="text-xs sm:text-sm text-base-content/80 leading-relaxed max-w-3xl">
                    <?= htmlspecialchars((string) ($movie->synopsis ?? 'Tidak ada sinopsis tersedia untuk film ini.')) ?>
                </p>
            </div>

            <div class="card-actions flex-wrap items-center justify-between gap-2 pt-3 border-t border-base-content/10">
                <div class="text-xs font-mono text-base-content/60 flex items-center gap-1.5">
                    <i data-lucide="calendar-clock" class="w-4 h-4 text-primary"></i>
                    <span><?= (int) $totalSlots ?> Slot Jadwal Aktif Tersedia</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    <?php if (!empty($movie->trailer_url)): ?>
                        <a href="<?= htmlspecialchars((string) $movie->trailer_url) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-xs sm:btn-sm gap-1.5">
                            <i data-lucide="play-circle" class="w-4 h-4 text-secondary"></i>
                            <span>Tonton Trailer</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= route('cinema.movies') ?>" class="btn btn-ghost btn-xs sm:btn-sm gap-1.5">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        <span>Semua Jadwal</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Showtime Schedule List by Cinema -->
    <div class="space-y-3">
        <h2 class="text-lg font-extrabold flex items-center gap-2">
            <i data-lucide="map-pin" class="w-5 h-5 text-primary"></i>
            <span>Pilih Bioskop &amp; Jam Tayang</span>
        </h2>

        <?php if (empty($groupedShowtimes)): ?>
            <div role="alert" class="alert alert-info alert-soft">
                <i data-lucide="info" class="w-5 h-5"></i>
                <span>Belum ada jadwal penayangan aktif untuk film ini.</span>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($groupedShowtimes as $group): ?>
                    <div class="card bg-base-200/70 border border-base-content/10 shadow-lg">
                        <div class="card-body p-4 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 pb-2.5 border-b border-base-content/10">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="badge badge-primary badge-sm font-mono"><?= htmlspecialchars((string) $group['cinema_code']) ?></span>
                                        <h3 class="font-bold text-base"><?= htmlspecialchars((string) $group['cinema_name']) ?></h3>
                                    </div>
                                    <p class="text-xs text-base-content/60 mt-0.5">
                                        <?= htmlspecialchars((string) $group['city']) ?> &bull; <?= htmlspecialchars((string) ($group['cinema_address'] ?? '')) ?>
                                    </p>
                                </div>
                                <span class="badge badge-neutral badge-outline badge-sm font-mono">
                                    <?= count($group['slots']) ?> Jadwal
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                <?php foreach ($group['slots'] as $slot): ?>
                                    <?php
                                        $startTs = strtotime((string) $slot['start_time']);
                                        $dateStr = date('d M Y', $startTs);
                                        $timeStr = date('H:i', $startTs);
                                        $avail = (int) ($slot['available_seats'] ?? 0);
                                        $priceStr = 'Rp ' . number_format((float) $slot['base_price'], 0, ',', '.');
                                    ?>
                                    <a
                                        href="<?= route('cinema.seats', ['id' => $slot['id']]) ?>"
                                        class="card bg-base-300/70 border border-base-content/10 hover:border-primary hover:bg-primary/15 transition-all group"
                                    >
                                        <div class="card-body p-3 flex-row items-center justify-between gap-2">
                                            <div class="space-y-0.5">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono text-base font-extrabold text-primary"><?= htmlspecialchars($timeStr) ?></span>
                                                    <span class="badge badge-secondary badge-soft badge-xs font-mono"><?= htmlspecialchars((string) $slot['studio_type']) ?></span>
                                                </div>
                                                <div class="text-xs text-base-content/75"><?= htmlspecialchars((string) $slot['studio_name']) ?></div>
                                                <div class="text-[11px] font-mono text-base-content/55">
                                                    <?= htmlspecialchars($dateStr) ?> &bull; <?= $avail ?> kursi tersisa
                                                </div>
                                            </div>
                                            <div class="text-right space-y-1 shrink-0">
                                                <div class="font-mono text-xs font-bold text-success"><?= htmlspecialchars($priceStr) ?></div>
                                                <span class="btn btn-primary btn-xs gap-1 group-hover:translate-x-0.5 transition-transform">
                                                    <span>Pilih Kursi</span>
                                                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
