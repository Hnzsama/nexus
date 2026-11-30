<!DOCTYPE html>
<html lang="id" data-theme="dark" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">

    <?php
        $pageTitle = $this->yield('title', 'Overview');
        $fullTitle = $pageTitle . ' • Nexus Admin';
    ?>
    <title><?= $this->e($fullTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">

    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96x96.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <meta name="theme-color" content="#090d16">

    <!-- Anti-flash: apply saved theme BEFORE first paint -->
    <script>
        (function(){
            var t = localStorage.getItem('nx-theme') || 'dark';
            var h = document.documentElement;
            h.setAttribute('data-theme', t);
            if (t === 'dark') { h.classList.add('dark'); h.style.colorScheme = 'dark'; }
            else { h.classList.remove('dark'); h.style.colorScheme = 'light'; }
        })();
    </script>

    <style>
        html[data-theme="dark"], html[data-theme="dark"] body {
            background-color: #090d16;
            color-scheme: dark;
        }
        html[data-theme="light"], html[data-theme="light"] body {
            background-color: #f8fafc;
            color-scheme: light;
        }
        html:not([data-theme="light"]) body { background-color: #090d16; }
        #nexus-progress-bar {
            position: fixed; top: 0; left: 0; height: 3px; width: 0%;
            background: linear-gradient(90deg, #6366f1, #38bdf8, #818cf8);
            z-index: 999999; pointer-events: none; opacity: 0;
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.2s ease;
        }
    </style>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <?= vite(['resources/css/app.css', 'resources/js/app.js']) ?>
    <?= $this->yield('head') ?>
</head>
<body class="min-h-screen font-sans antialiased text-base-content">
    <div id="nexus-progress-bar"></div>

    <?php
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        $sessionUser = $_SESSION['user'] ?? null;
        if (is_object($sessionUser)) {
            $sessionUser = (array) $sessionUser;
        }
        $userDisplayName = is_array($sessionUser) ? (string) ($sessionUser['name'] ?? 'Administrator') : 'Administrator';
        $userInitial = strtoupper(mb_substr($userDisplayName !== '' ? $userDisplayName : 'A', 0, 1));

        $currentUri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH) ?: '/admin');
        $isOverview  = ($currentUri === '/admin');
        $isOrders    = str_starts_with($currentUri, '/admin/orders');
        $isMovies    = str_starts_with($currentUri, '/admin/movies');
        $isShowtimes = str_starts_with($currentUri, '/admin/showtimes');
        $isCinemas   = str_starts_with($currentUri, '/admin/cinemas');
        $isStudios   = str_starts_with($currentUri, '/admin/studios');
        $isUsers     = str_starts_with($currentUri, '/admin/users');
    ?>

    <div class="drawer lg:drawer-open min-h-screen">
        <input id="admin-drawer-toggle" type="checkbox" class="drawer-toggle" />

        <!-- Main Workspace -->
        <div class="drawer-content flex flex-col min-w-0 bg-base-100">
            <!-- Top Admin Bar -->
            <header class="navbar bg-base-200/90 backdrop-blur-xl border-b border-base-content/10 sticky top-0 z-30 px-4 min-h-14">
                <div class="navbar-start gap-3">
                    <label for="admin-drawer-toggle" class="btn btn-ghost btn-square btn-sm lg:hidden" aria-label="Buka menu admin">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </label>
                    <label class="input input-bordered input-sm bg-base-200/70 border-base-content/10 hidden sm:flex items-center gap-2 w-64">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-base-content/50"></i>
                        <input type="text" id="admin-quick-search" class="grow text-xs" placeholder="Cari film, order, bioskop..." />
                    </label>
                </div>

                <div class="navbar-end gap-2">
                    <span class="badge badge-success badge-soft badge-sm font-mono gap-1.5 hidden md:inline-flex">
                        <span class="w-1.5 h-1.5 rounded-full bg-success animate-pulse"></span>
                        LIVE
                    </span>
                    <!-- Theme Toggle -->
                    <button type="button" data-theme-toggle
                        class="btn btn-ghost btn-xs sm:btn-sm btn-square"
                        title="Ganti tema">
                        <i data-lucide="sun" data-theme-icon="sun" class="w-4 h-4"></i>
                        <i data-lucide="moon" data-theme-icon="moon" class="w-4 h-4 hidden"></i>
                    </button>
                    <a href="<?= route('kiosk.index') ?>" data-native class="btn btn-ghost btn-xs sm:btn-sm gap-1.5" title="Buka Simulasi Kiosk">
                        <i data-lucide="scan-line" class="w-4 h-4 text-primary"></i>
                        <span class="hidden sm:inline text-xs">Kiosk</span>
                    </a>
                    <a href="<?= route('home') ?>" data-native class="btn btn-ghost btn-xs sm:btn-sm gap-1.5" title="Lihat Situs Publik">
                        <i data-lucide="globe" class="w-4 h-4 text-base-content/70"></i>
                        <span class="hidden sm:inline text-xs">Situs</span>
                    </a>

                    <div class="dropdown dropdown-end">
                        <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-2 px-2 hover:bg-base-content/10">
                            <div class="avatar avatar-placeholder">
                                <div class="bg-primary text-primary-content w-7 rounded-full text-xs font-bold">
                                    <span><?= htmlspecialchars($userInitial) ?></span>
                                </div>
                            </div>
                            <div class="hidden md:block text-left leading-tight">
                                <div class="text-xs font-bold max-w-[110px] truncate"><?= htmlspecialchars($userDisplayName) ?></div>
                                <div class="text-[10px] font-mono text-base-content/50">Admin</div>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 opacity-60"></i>
                        </div>
                        <ul tabindex="0" class="menu menu-sm dropdown-content bg-base-200 rounded-box z-50 mt-2 w-48 p-2 shadow-2xl border border-base-content/10">
                            <li><a href="<?= route('profile.index') ?>"><i data-lucide="user" class="w-4 h-4"></i> Profil Saya</a></li>
                            <li><a href="<?= route('home') ?>"><i data-lucide="home" class="w-4 h-4"></i> Halaman Publik</a></li>
                            <li>
                                <form action="<?= route('auth.logout') ?>" method="POST" data-turbo="false" class="p-0">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="w-full text-left flex items-center gap-2 px-3 py-2 text-error hover:bg-error/10 rounded-lg text-xs font-semibold">
                                        <i data-lucide="log-out" class="w-4 h-4"></i> Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Subheader Breadcrumb Row -->
            <div class="px-4 sm:px-6 pt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 max-w-[1440px] w-full mx-auto">
                <div id="admin-subheader-title" class="text-sm font-bold text-base-content/90"><?= $this->e($pageTitle) ?></div>
                <div class="breadcrumbs text-xs text-base-content/50 py-0">
                    <ul>
                        <li><a href="<?= route('admin.dashboard') ?>">Nexus</a></li>
                        <li>Admin</li>
                        <li id="admin-breadcrumb-current" class="text-base-content/80"><?= $this->e($pageTitle) ?></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main id="nexus-main-content" class="flex-1 p-4 sm:p-6 pt-3 max-w-[1440px] w-full mx-auto space-y-5">
                <?php if ($msg = flash('success')): ?>
                    <div role="alert" class="alert alert-success alert-soft shadow-lg">
                        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                        <span><?= htmlspecialchars((string) $msg) ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($msg = flash('error')): ?>
                    <div role="alert" class="alert alert-error alert-soft shadow-lg">
                        <i data-lucide="alert-circle" class="w-5 h-5"></i>
                        <span><?= htmlspecialchars((string) $msg) ?></span>
                    </div>
                <?php endif; ?>

                <?= $this->yield('content') ?>
            </main>
        </div>

        <!-- Dedicated Left Sidebar -->
        <aside class="drawer-side z-40">
            <label for="admin-drawer-toggle" aria-label="Tutup sidebar" class="drawer-overlay"></label>
            <div class="w-60 min-h-full bg-base-200 border-r border-base-content/10 flex flex-col justify-between">
                <div>
                    <!-- Brand -->
                    <div class="h-14 px-4 flex items-center justify-between border-b border-base-content/10">
                        <a href="<?= route('admin.dashboard') ?>" class="flex items-center gap-2.5">
                            <img src="/favicon.svg" alt="Nexus" class="w-7 h-7 rounded-lg object-contain" />
                            <span class="font-extrabold text-base tracking-tight text-base-content">Nexus<span class="text-primary font-normal text-sm ml-1">Admin</span></span>
                        </a>
                        <span class="badge badge-primary badge-soft badge-xs font-mono">v2</span>
                    </div>

                    <!-- Navigation Groups -->
                    <ul id="admin-sidebar-nav" class="menu p-3 gap-0.5 w-full text-[13px]">
                        <li class="menu-title text-[10px] font-mono uppercase tracking-wider text-base-content/40 px-2 pt-1">Dashboards</li>
                        <li>
                            <a href="<?= route('admin.dashboard') ?>" data-admin-nav="overview" class="<?= $isOverview ? 'bg-primary/15 text-primary font-semibold border-l-2 border-primary rounded-l-none' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/5' ?>">
                                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                <span>Overview</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= route('admin.orders') ?>" data-admin-nav="orders" class="<?= $isOrders ? 'bg-primary/15 text-primary font-semibold border-l-2 border-primary rounded-l-none' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/5' ?>">
                                <i data-lucide="receipt" class="w-4 h-4"></i>
                                <span>Transaksi &amp; Order</span>
                            </a>
                        </li>

                        <li class="menu-title text-[10px] font-mono uppercase tracking-wider text-base-content/40 px-2 pt-3">Operasional</li>
                        <li>
                            <a href="<?= route('admin.movies') ?>" data-admin-nav="movies" class="<?= $isMovies ? 'bg-primary/15 text-primary font-semibold border-l-2 border-primary rounded-l-none' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/5' ?>">
                                <i data-lucide="clapperboard" class="w-4 h-4"></i>
                                <span>Kelola Film</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= route('admin.showtimes') ?>" data-admin-nav="showtimes" class="<?= $isShowtimes ? 'bg-primary/15 text-primary font-semibold border-l-2 border-primary rounded-l-none' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/5' ?>">
                                <i data-lucide="calendar-clock" class="w-4 h-4"></i>
                                <span>Kelola Jadwal</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= route('admin.cinemas') ?>" data-admin-nav="cinemas" class="<?= $isCinemas ? 'bg-primary/15 text-primary font-semibold border-l-2 border-primary rounded-l-none' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/5' ?>">
                                <i data-lucide="building-2" class="w-4 h-4"></i>
                                <span>Kelola Bioskop</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= route('admin.studios') ?>" data-admin-nav="studios" class="<?= $isStudios ? 'bg-primary/15 text-primary font-semibold border-l-2 border-primary rounded-l-none' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/5' ?>">
                                <i data-lucide="monitor-play" class="w-4 h-4"></i>
                                <span>Kelola Studio</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= route('admin.users') ?>" data-admin-nav="users" class="<?= $isUsers ? 'bg-primary/15 text-primary font-semibold border-l-2 border-primary rounded-l-none' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/5' ?>">
                                <i data-lucide="users" class="w-4 h-4"></i>
                                <span>Kelola User</span>
                            </a>
                        </li>

                        <li class="menu-title text-[10px] font-mono uppercase tracking-wider text-base-content/40 px-2 pt-3">Tools &amp; Gate</li>
                        <li>
                            <a href="<?= route('kiosk.index') ?>" data-native class="text-base-content/70 hover:text-base-content hover:bg-base-content/5 justify-between">
                                <span class="flex items-center gap-2"><i data-lucide="scan-line" class="w-4 h-4 text-info"></i> Kiosk Scanner</span>
                                <span class="badge badge-info badge-soft badge-xs font-mono">Live</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= route('swagger.index') ?>" data-native class="text-base-content/70 hover:text-base-content hover:bg-base-content/5">
                                <i data-lucide="braces" class="w-4 h-4"></i>
                                <span>API Swagger</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= route('docs.index') ?>" data-native class="text-base-content/70 hover:text-base-content hover:bg-base-content/5">
                                <i data-lucide="book-open" class="w-4 h-4"></i>
                                <span>Dokumentasi</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Sidebar Footer -->
                <div class="p-3 border-t border-base-content/10">
                    <a href="<?= route('home') ?>" data-native class="btn btn-ghost btn-sm w-full justify-start gap-2 text-xs text-base-content/70">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        <span>Situs Customer</span>
                    </a>
                </div>
            </div>
        </aside>
    </div>

    <div id="nexus-toast-container" class="toast toast-end toast-bottom z-50"></div>
</body>
</html>
