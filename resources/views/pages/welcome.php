<?php
/**
 * Nexus Cinema Home Page (Luxury Cinema Experience - DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var \Core\Database\Collection|\App\Models\Cinema[] $cinemas
 * @var \Core\Database\Collection|\App\Models\Movie[] $movies
 * @var array<int, array<int, array<string, mixed>>> $showtimesByMovie
 * @var int $selectedCinemaId
 * @var array<int, int> $studioCountsByCinema
 * @var int $studioCount
 * @var int $totalShowtimes
 */

$this->layout('layouts/main');
$this->block('title', 'Beranda Bioskop & Pemesanan Kursi Real-Time');

$movieList = [];
foreach ($movies as $m) {
    $movieList[] = $m;
}
$featuredMovie = $movieList[0] ?? null;
$featuredPoster = ($featuredMovie && !empty($featuredMovie->poster_url))
    ? (string) $featuredMovie->poster_url
    : 'https://picsum.photos/seed/cinema-hero/1200/600';
$featuredSlots = $featuredMovie ? ($showtimesByMovie[(int) $featuredMovie->id] ?? []) : [];
?>

<div class="space-y-4">
    <!-- Full-Bleed Atmospheric Cinema Spotlight Hero -->
    <div class="relative rounded-box overflow-hidden border border-base-content/15 shadow-xl bg-base-200">
        <!-- Backdrop Image + Luxury Dark Gradient Mask -->
        <div class="absolute inset-0 pointer-events-none">
            <img
                src="<?= htmlspecialchars($featuredPoster) ?>"
                alt="Featured Backdrop"
                class="w-full h-full object-cover object-center opacity-35 scale-105 blur-[2px]"
            />
            <div class="absolute inset-0 bg-gradient-to-r from-[#0b0f19] via-[#0b0f19]/90 to-[#0b0f19]/45"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#0b0f19] via-transparent to-transparent"></div>
        </div>

        <div class="relative z-10 p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
            <!-- Left Spotlight Copy -->
            <div class="lg:col-span-7 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-primary font-mono text-[11px] font-bold gap-1.5 shadow-md shadow-primary/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-success animate-pulse"></span>
                        NOW PLAYING SPOTLIGHT
                    </span>
                    <?php if ($featuredMovie): ?>
                        <span class="badge badge-neutral font-mono text-[11px]"><?= htmlspecialchars((string) ($featuredMovie->age_rating ?? '13+')) ?></span>
                        <span class="badge badge-ghost font-mono text-[11px] gap-1">
                            <i data-lucide="clock" class="w-3 h-3"></i>
                            <?= (int) $featuredMovie->duration_minutes ?> Menit
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.1]">
                    <?php if ($featuredMovie): ?>
                        <?= htmlspecialchars((string) $featuredMovie->title) ?>
                    <?php else: ?>
                        Pesan Kursi Bioskop <span class="text-primary">Real-Time</span>
                    <?php endif; ?>
                </h1>

                <p class="text-xs sm:text-sm text-base-content/80 max-w-xl leading-relaxed line-clamp-3">
                    <?= $featuredMovie
                        ? htmlspecialchars((string) ($featuredMovie->synopsis ?? 'Nikmati tayangan layar lebar IMAX & Deluxe dengan sistem penguncian kursi real-time 10 menit dan E-Tiket QR instan.'))
                        : 'Pilih film favorit, kunci kursi secara real-time selama 10 menit, dan bayar instan lewat QRIS atau Virtual Account.' ?>
                </p>

                <?php if (!empty($featuredSlots)): ?>
                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                        <span class="text-[11px] font-mono uppercase text-base-content/60 mr-1">Jadwal Cepat:</span>
                        <?php foreach (array_slice($featuredSlots, 0, 3) as $fSlot): ?>
                            <a
                                href="<?= route('cinema.seats', ['id' => $fSlot['id']]) ?>"
                                class="btn btn-xs sm:btn-sm btn-soft btn-primary font-mono gap-1.5"
                            >
                                <span><?= htmlspecialchars(date('H:i', strtotime((string) $fSlot['start_time']))) ?></span>
                                <span class="badge badge-primary badge-xs"><?= htmlspecialchars((string) $fSlot['studio_type']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <?php if ($featuredMovie): ?>
                        <a href="<?= route('cinema.movie.detail', ['slug' => $featuredMovie->slug]) ?>" class="btn btn-primary btn-sm sm:btn-md shadow-lg shadow-primary/30 gap-2">
                            <i data-lucide="ticket" class="w-4 h-4"></i>
                            <span>Pesan Tiket Sekarang</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= route('cinema.movies') ?>" class="btn btn-outline btn-sm sm:btn-md border-base-content/25 hover:border-primary gap-2">
                        <i data-lucide="clapperboard" class="w-4 h-4"></i>
                        <span>Semua Film (<?= count($movieList) ?>)</span>
                    </a>
                    <?php if ($featuredMovie && !empty($featuredMovie->trailer_url)): ?>
                        <a href="<?= htmlspecialchars((string) $featuredMovie->trailer_url) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm sm:btn-md gap-1.5">
                            <i data-lucide="play-circle" class="w-4 h-4 text-secondary"></i>
                            <span>Trailer</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Interactive Poster Deck -->
            <div class="lg:col-span-5">
                <?php if (!empty($movieList)): ?>
                    <div class="grid grid-cols-3 gap-3 items-end">
                        <?php foreach (array_slice($movieList, 0, 3) as $idx => $hm): ?>
                            <?php
                                $hmPoster = !empty($hm->poster_url)
                                    ? (string) $hm->poster_url
                                    : 'https://picsum.photos/seed/movie-' . (int) $hm->id . '/400/600';
                            ?>
                            <a
                                href="<?= route('cinema.movie.detail', ['slug' => $hm->slug]) ?>"
                                class="group relative block rounded-xl overflow-hidden border <?= $idx === 0 ? 'border-primary ring-2 ring-primary/30 shadow-2xl shadow-primary/20' : 'border-base-content/15 hover:border-primary/50' ?> bg-base-300 aspect-[2/3] transition-all duration-300 hover:-translate-y-1"
                            >
                                <img
                                    src="<?= htmlspecialchars($hmPoster) ?>"
                                    alt="<?= htmlspecialchars((string) $hm->title) ?>"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                />
                                <div class="absolute inset-x-0 bottom-0 p-2 bg-gradient-to-t from-[#0b0f19] via-[#0b0f19]/85 to-transparent">
                                    <span class="badge badge-xs <?= $idx === 0 ? 'badge-primary' : 'badge-neutral' ?> font-mono mb-0.5">
                                        <?= htmlspecialchars((string) ($hm->age_rating ?? '13+')) ?>
                                    </span>
                                    <div class="text-[11px] font-bold leading-tight line-clamp-2 text-slate-100">
                                        <?= htmlspecialchars((string) $hm->title) ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Slim Value Proposition Bar -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
        <div class="flex items-center gap-2.5 bg-base-200/60 border border-base-content/10 rounded-box px-3 py-2.5">
            <div class="w-8 h-8 rounded-lg bg-primary/15 text-primary flex items-center justify-center shrink-0">
                <i data-lucide="armchair" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold truncate">Denah Kursi Live</div>
                <div class="text-[11px] text-base-content/60 truncate">Update otomatis 15 detik</div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 bg-base-200/60 border border-base-content/10 rounded-box px-3 py-2.5">
            <div class="w-8 h-8 rounded-lg bg-warning/15 text-warning flex items-center justify-center shrink-0">
                <i data-lucide="timer" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold truncate">Hold Eksklusif 10 Menit</div>
                <div class="text-[11px] text-base-content/60 truncate">Anti bentrok &amp; double-book</div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 bg-base-200/60 border border-base-content/10 rounded-box px-3 py-2.5">
            <div class="w-8 h-8 rounded-lg bg-success/15 text-success flex items-center justify-center shrink-0">
                <i data-lucide="qr-code" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold truncate">QRIS, BCA &amp; BRI VA</div>
                <div class="text-[11px] text-base-content/60 truncate">Verifikasi otomatis</div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 bg-base-200/60 border border-base-content/10 rounded-box px-3 py-2.5">
            <div class="w-8 h-8 rounded-lg bg-secondary/15 text-secondary flex items-center justify-center shrink-0">
                <i data-lucide="ticket" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold truncate">E-Tiket Digital QR</div>
                <div class="text-[11px] text-base-content/60 truncate">Langsung siap scan di gate</div>
            </div>
        </div>
    </div>

    <!-- Now Playing Section with Cinema Filter Tabs -->
    <section class="space-y-3">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight flex items-center gap-2">
                    <i data-lucide="flame" class="w-5 h-5 text-primary"></i>
                    <span>Sedang Tayang di Bioskop</span>
                </h2>
                <p class="text-xs text-base-content/60 mt-0.5">
                    Menampilkan <?= count($movieList) ?> film &bull; <?= (int) $totalShowtimes ?> jadwal tayang tersedia
                </p>
            </div>

            <!-- Filter Tab Bioskop -->
            <div role="tablist" class="tabs tabs-box bg-base-200/80 border border-base-content/10 p-1 self-start md:self-auto overflow-x-auto max-w-full">
                <a
                    role="tab"
                    href="<?= route('home') ?>"
                    class="tab tab-sm font-medium <?= $selectedCinemaId === 0 ? 'tab-active bg-primary text-primary-content font-bold' : '' ?>"
                >
                    Semua Bioskop
                </a>
                <?php foreach ($cinemas as $cinema): ?>
                    <a
                        role="tab"
                        href="<?= route('home') . '?cinema_id=' . (int) $cinema->id ?>"
                        class="tab tab-sm font-medium whitespace-nowrap <?= (int) $cinema->id === $selectedCinemaId ? 'tab-active bg-primary text-primary-content font-bold' : '' ?>"
                    >
                        <?= htmlspecialchars((string) $cinema->name) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($movieList)): ?>
            <div role="alert" class="alert alert-info alert-soft">
                <i data-lucide="info" class="w-5 h-5"></i>
                <span>Belum ada film aktif saat ini.</span>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($movieList as $movie): ?>
                    <?php
                        $mId = (int) $movie->id;
                        $slots = $showtimesByMovie[$mId] ?? [];
                        $rating = (string) ($movie->age_rating ?? '13+');
                        $ratingBadge = match ($rating) {
                            '17+' => 'badge-error',
                            '13+' => 'badge-warning',
                            default => 'badge-success',
                        };
                        $poster = !empty($movie->poster_url)
                            ? (string) $movie->poster_url
                            : 'https://picsum.photos/seed/movie-' . $mId . '/600/800';

                        $minPrice = null;
                        $cinemaLabels = [];
                        $studioTypes = [];
                        foreach ($slots as $sl) {
                            $p = (float) $sl['base_price'];
                            if ($minPrice === null || $p < $minPrice) {
                                $minPrice = $p;
                            }
                            $cinemaLabels[$sl['cinema_name']] = true;
                            $studioTypes[$sl['studio_type']] = true;
                        }
                    ?>
                    <div class="card bg-base-200/70 border border-base-content/10 shadow-xl hover:border-primary/50 transition-all overflow-hidden group flex flex-col">
                        <figure class="relative h-56 bg-base-300 overflow-hidden">
                            <img
                                src="<?= htmlspecialchars($poster) ?>"
                                alt="<?= htmlspecialchars((string) $movie->title) ?>"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                loading="lazy"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-base-200 via-transparent to-black/30 pointer-events-none"></div>
                            <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                                <span class="badge badge-sm <?= $ratingBadge ?> font-mono font-bold shadow"><?= htmlspecialchars($rating) ?></span>
                                <span class="badge badge-sm badge-neutral font-mono gap-1 shadow">
                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                    <?= (int) $movie->duration_minutes ?>m
                                </span>
                            </div>
                            <?php if ($minPrice !== null): ?>
                                <div class="absolute bottom-2.5 right-2.5">
                                    <span class="badge badge-sm badge-success font-mono font-bold shadow">
                                        Mulai Rp <?= number_format($minPrice, 0, ',', '.') ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </figure>

                        <div class="card-body p-4 flex-1 justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-[11px] text-base-content/60">
                                    <span class="truncate inline-flex items-center gap-1">
                                        <i data-lucide="map-pin" class="w-3 h-3 text-accent shrink-0"></i>
                                        <?= !empty($cinemaLabels) ? htmlspecialchars(implode(', ', array_keys($cinemaLabels))) : 'Jadwal belum tersedia' ?>
                                    </span>
                                    <?php if (!empty($studioTypes)): ?>
                                        <span class="badge badge-xs badge-secondary badge-soft font-mono shrink-0">
                                            <?= htmlspecialchars(implode('/', array_keys($studioTypes))) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h3 class="card-title text-base font-extrabold leading-snug">
                                    <a href="<?= route('cinema.movie.detail', ['slug' => $movie->slug]) ?>" class="hover:text-primary transition-colors">
                                        <?= htmlspecialchars((string) $movie->title) ?>
                                    </a>
                                </h3>

                                <p class="text-xs text-base-content/70 line-clamp-2 leading-relaxed">
                                    <?= htmlspecialchars((string) ($movie->synopsis ?? '')) ?>
                                </p>
                            </div>

                            <div class="space-y-2.5 pt-2.5 border-t border-base-content/10">
                                <?php if (!empty($slots)): ?>
                                    <div class="flex flex-wrap gap-1.5">
                                        <?php foreach (array_slice($slots, 0, 3) as $slot): ?>
                                            <a
                                                href="<?= route('cinema.seats', ['id' => $slot['id']]) ?>"
                                                title="<?= htmlspecialchars((string) $slot['cinema_name'] . ' • ' . $slot['studio_name'] . ' (Rp ' . number_format((float) $slot['base_price'], 0, ',', '.') . ')') ?>"
                                                class="btn btn-xs btn-outline btn-primary font-mono gap-1"
                                            >
                                                <span><?= htmlspecialchars(date('H:i', strtotime((string) $slot['start_time']))) ?></span>
                                                <span class="badge badge-primary badge-xs"><?= htmlspecialchars((string) $slot['studio_type']) ?></span>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-[11px] text-base-content/50 italic">Tidak ada jadwal di bioskop terpilih.</p>
                                <?php endif; ?>

                                <a href="<?= route('cinema.movie.detail', ['slug' => $movie->slug]) ?>" class="btn btn-primary btn-sm w-full gap-1.5">
                                    <i data-lucide="armchair" class="w-4 h-4"></i>
                                    <span>Pilih Jadwal &amp; Kursi</span>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Active Cinemas & Payment Channels -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 pt-1">
        <div class="lg:col-span-7 space-y-3">
            <h2 class="text-lg font-extrabold flex items-center gap-2">
                <i data-lucide="building-2" class="w-5 h-5 text-accent"></i>
                <span>Jaringan Bioskop Aktif (<?= count($cinemas) ?> Cabang &bull; <?= (int) $studioCount ?> Studio)</span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($cinemas as $cinema): ?>
                    <?php $cStudios = $studioCountsByCinema[(int) $cinema->id] ?? 0; ?>
                    <a
                        href="<?= route('cinema.movies') . '?cinema_id=' . (int) $cinema->id ?>"
                        class="card bg-base-200/60 border border-base-content/10 hover:border-accent/50 transition-all"
                    >
                        <div class="card-body p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="badge badge-accent badge-soft badge-xs font-mono"><?= htmlspecialchars((string) $cinema->code) ?></span>
                                <span class="text-[11px] font-mono text-base-content/50"><?= $cStudios ?> Studio</span>
                            </div>
                            <div class="font-bold text-sm leading-snug"><?= htmlspecialchars((string) $cinema->name) ?></div>
                            <p class="text-xs text-base-content/60 line-clamp-2">
                                <?= htmlspecialchars((string) $cinema->city) ?> &bull; <?= htmlspecialchars((string) $cinema->address) ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lg:col-span-5 space-y-3">
            <h2 class="text-lg font-extrabold flex items-center gap-2">
                <i data-lucide="wallet" class="w-5 h-5 text-success"></i>
                <span>Pembayaran Instan &amp; Transparan</span>
            </h2>
            <div class="card bg-base-200/60 border border-base-content/10">
                <div class="card-body p-4 space-y-3">
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-base-300/70 border border-base-content/10">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="qr-code" class="w-4 h-4 text-primary"></i>
                            <div>
                                <div class="text-xs font-bold">QRIS Dinamis</div>
                                <div class="text-[11px] text-base-content/60">Semua e-wallet &amp; m-banking</div>
                            </div>
                        </div>
                        <span class="badge badge-success badge-soft badge-sm font-mono">Admin 0.7%</span>
                    </div>

                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-base-300/70 border border-base-content/10">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="landmark" class="w-4 h-4 text-info"></i>
                            <div>
                                <div class="text-xs font-bold">Bank BCA Virtual Account</div>
                                <div class="text-[11px] text-base-content/60">Nomor VA otomatis per order</div>
                            </div>
                        </div>
                        <span class="badge badge-warning badge-soft badge-sm font-mono">Admin Rp 4.000</span>
                    </div>

                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-base-300/70 border border-base-content/10">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="landmark" class="w-4 h-4 text-accent"></i>
                            <div>
                                <div class="text-xs font-bold">Bank BRI Virtual Account</div>
                                <div class="text-[11px] text-base-content/60">Nomor VA otomatis per order</div>
                            </div>
                        </div>
                        <span class="badge badge-warning badge-soft badge-sm font-mono">Admin Rp 4.000</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
