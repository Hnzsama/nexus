<!DOCTYPE html>
<html lang="id" data-theme="dark" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">

    <?php
        $pageTitle   = $this->yield('title', 'Nexus Cinema');
        $siteName    = 'Nexus Cinema';
        $fullTitle   = ($pageTitle !== 'Nexus Cinema') ? $pageTitle . ' • ' . $siteName : $siteName;
        $appUrl      = rtrim((string) env('APP_URL', 'http://localhost'), '/');

        // Default meta (akan di-override halaman-halaman tertentu via block 'og')
        $ogTitle       = $this->yield('og_title',       $fullTitle);
        $ogDescription = $this->yield('og_description', 'Pesan tiket bioskop online dengan mudah. Real-time seat booking, e-tiket digital, dan pengalaman menonton terbaik.');
        $ogImage       = $this->yield('og_image',       $appUrl . '/web-app-manifest-512x512.png');
        $ogUrl         = $this->yield('og_url',         $appUrl . (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
        $ogType        = $this->yield('og_type',        'website');
    ?>

    <title><?= $this->e($fullTitle) ?></title>

    <!-- SEO: Primary Meta Tags -->
    <meta name="title" content="<?= $this->e($ogTitle) ?>">
    <meta name="description" content="<?= $this->e($ogDescription) ?>">
    <meta name="keywords" content="bioskop, tiket online, jadwal film, seat booking, nexus cinema, e-tiket">
    <meta name="robots" content="index, follow">
    <meta name="language" content="Indonesian">
    <meta name="author" content="Nexus Cinema">
    <link rel="canonical" href="<?= $this->e($ogUrl) ?>">

    <!-- SEO: Open Graph / Facebook -->
    <meta property="og:type" content="<?= $this->e($ogType) ?>">
    <meta property="og:url" content="<?= $this->e($ogUrl) ?>">
    <meta property="og:title" content="<?= $this->e($ogTitle) ?>">
    <meta property="og:description" content="<?= $this->e($ogDescription) ?>">
    <meta property="og:image" content="<?= $this->e($ogImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="<?= $this->e($siteName) ?>">
    <meta property="og:locale" content="id_ID">

    <!-- SEO: Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?= $this->e($ogUrl) ?>">
    <meta name="twitter:title" content="<?= $this->e($ogTitle) ?>">
    <meta name="twitter:description" content="<?= $this->e($ogDescription) ?>">
    <meta name="twitter:image" content="<?= $this->e($ogImage) ?>">

    <!-- Favicon & App Icons -->
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96x96.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="theme-color" content="#0b0f19">
    <meta name="msapplication-TileColor" content="#0b0f19">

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

    <!-- Critical Dark Shield & Smooth View Transitions to Prevent White Flashbang (FOUC) -->
    <style>
        /* Default (dark) — overridden by DaisyUI once CSS loads */
        html[data-theme="dark"], html[data-theme="dark"] body {
            background-color: #0b0f19;
            color-scheme: dark;
        }
        html[data-theme="light"], html[data-theme="light"] body {
            background-color: #f8fafc;
            color-scheme: light;
        }
        /* Only before Vite CSS loads — prevent white flash */
        html:not([data-theme="light"]) body { background-color: #0b0f19; }
        #nexus-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            background: linear-gradient(90deg, #6366f1, #38bdf8, #818cf8);
            box-shadow: 0 0 12px rgba(99, 102, 241, 0.8), 0 0 4px rgba(56, 189, 248, 0.8);
            z-index: 999999;
            pointer-events: none;
            opacity: 0;
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.2s ease;
        }
        ::view-transition-old(root) {
            animation: 90ms cubic-bezier(0.4, 0, 1, 1) both nexusFadeOut;
        }
        ::view-transition-new(root) {
            animation: 140ms cubic-bezier(0, 0, 0.2, 1) both nexusFadeIn;
        }
        @keyframes nexusFadeOut { from { opacity: 1; } to { opacity: 0; } }
        @keyframes nexusFadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>

    <!-- Google Fonts Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Vite Asset Pipeline -->
    <?= vite(['resources/css/app.css', 'resources/js/app.js']) ?>

    <?= $this->yield('head') ?>
</head>
<body class="min-h-screen flex flex-col font-sans antialiased text-base-content">
    <div id="nexus-progress-bar"></div>

    <?php
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        $sessionUser = $_SESSION['user'] ?? null;
        if (is_object($sessionUser)) {
            $sessionUser = (array) $sessionUser;
        }
        $isLoggedIn = is_array($sessionUser) && !empty($sessionUser['id']);
        $isAdminUser = $isLoggedIn && (strtolower((string) ($sessionUser['role'] ?? '')) === 'admin' || (int) ($sessionUser['role_id'] ?? 0) === 1);
        $userDisplayName = $isLoggedIn ? (string) ($sessionUser['name'] ?? 'User') : '';
        $userAvatarUrl = $isLoggedIn ? (string) ($sessionUser['avatar_url'] ?? '') : '';
        $userInitial = strtoupper(mb_substr($userDisplayName !== '' ? $userDisplayName : 'U', 0, 1));

        $currentUri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $isHome = ($currentUri === '/');
        $isMovies = str_starts_with($currentUri, '/movies') || str_starts_with($currentUri, '/showtimes');
        $isTickets = str_starts_with($currentUri, '/tickets') || str_starts_with($currentUri, '/orders');
        $isAdmin = str_starts_with($currentUri, '/admin');
    ?>

    <!-- Navbar Header with DaisyUI -->
    <header class="navbar bg-base-300/75 backdrop-blur-xl border-b border-base-content/10 sticky top-0 z-50 px-3 sm:px-5 min-h-13">
        <div class="navbar-start gap-2">
            <!-- Mobile Hamburger Menu -->
            <div class="dropdown lg:hidden">
                <div tabindex="0" role="button" class="btn btn-ghost btn-square btn-sm" aria-label="Buka menu navigasi">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </div>
                <ul tabindex="0" class="menu menu-sm dropdown-content bg-base-200 rounded-box z-50 mt-3 w-56 p-2 shadow-xl border border-base-content/10 gap-1">
                    <li><a href="<?= route('home') ?>"><i data-lucide="home" class="w-4 h-4"></i> Beranda</a></li>
                    <li><a href="<?= route('cinema.movies') ?>"><i data-lucide="clapperboard" class="w-4 h-4"></i> Film &amp; Jadwal</a></li>
                    <li><a href="<?= route('cinema.tickets') ?>"><i data-lucide="ticket" class="w-4 h-4"></i> E-Tiket Saya</a></li>
                    <?php if ($isAdminUser): ?>
                        <li><a href="<?= route('admin.dashboard') ?>"><i data-lucide="shield" class="w-4 h-4 text-warning"></i> Admin Panel</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <a href="<?= route('home') ?>" class="btn btn-ghost text-left px-2 gap-2 normal-case hover:bg-base-content/10">
                <img src="/favicon.svg" alt="Nexus Cinema Logo" class="w-9 h-9 rounded-xl object-contain shadow-lg shadow-primary/20" />
                <span class="font-bold text-lg tracking-tight">Nexus<span class="text-primary font-light">Cinema</span></span>
            </a>
        </div>

        <div class="navbar-center hidden lg:flex">
            <ul class="menu menu-horizontal bg-base-200/90 rounded-box p-1 border border-base-content/10 gap-1 text-xs" id="main-nav">
                <li>
                    <a href="<?= route('home') ?>" data-nav="home" class="<?= $isHome ? 'bg-primary text-primary-content font-bold shadow-md shadow-primary/25' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/10 font-medium' ?> gap-2 transition-all">
                        <i data-lucide="home" class="w-3.5 h-3.5"></i>
                        <span>Beranda</span>
                    </a>
                </li>
                <li>
                    <a href="<?= route('cinema.movies') ?>" data-nav="movies" class="<?= $isMovies ? 'bg-primary text-primary-content font-bold shadow-md shadow-primary/25' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/10 font-medium' ?> gap-2 transition-all">
                        <i data-lucide="clapperboard" class="w-3.5 h-3.5"></i>
                        <span>Film &amp; Jadwal</span>
                    </a>
                </li>
                <li>
                    <a href="<?= route('cinema.tickets') ?>" data-nav="tickets" class="<?= $isTickets ? 'bg-primary text-primary-content font-bold shadow-md shadow-primary/25' : 'text-base-content/70 hover:text-base-content hover:bg-base-content/10 font-medium' ?> gap-2 transition-all">
                        <i data-lucide="ticket" class="w-3.5 h-3.5"></i>
                        <span>Tiket Saya</span>
                    </a>
                </li>
                <?php if ($isAdminUser): ?>
                    <li>
                        <a href="<?= route('admin.dashboard') ?>" data-nav="admin" class="<?= $isAdmin ? 'bg-primary text-primary-content font-bold shadow-md shadow-primary/25' : 'text-warning hover:text-warning hover:bg-warning/10 font-semibold' ?> gap-2 transition-all">
                            <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                            <span>Admin Panel</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="navbar-end gap-2 sm:gap-3">
            <!-- Theme Toggle -->
            <button type="button" data-theme-toggle
                class="btn btn-ghost btn-sm btn-square"
                title="Ganti tema">
                <i data-lucide="sun" data-theme-icon="sun" class="w-4 h-4"></i>
                <i data-lucide="moon" data-theme-icon="moon" class="w-4 h-4 hidden"></i>
            </button>
            <?php if ($isLoggedIn): ?>
                <div class="dropdown dropdown-end">
                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-2 px-2 border border-base-content/10 bg-base-200/70 hover:bg-base-200">
                        <?php if ($userAvatarUrl !== ''): ?>
                            <div class="avatar">
                                <div class="w-6 rounded-full ring ring-primary/40 ring-offset-base-100 ring-offset-1">
                                    <img src="<?= htmlspecialchars($userAvatarUrl) ?>" alt="<?= htmlspecialchars($userDisplayName) ?>" />
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="avatar avatar-placeholder">
                                <div class="bg-primary text-primary-content w-6 rounded-full text-xs font-bold">
                                    <span><?= htmlspecialchars($userInitial) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                        <span class="text-xs font-semibold max-w-[110px] truncate hidden sm:inline"><?= htmlspecialchars($userDisplayName) ?></span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 opacity-60"></i>
                    </div>
                    <ul tabindex="0" class="menu menu-sm dropdown-content bg-base-200 rounded-box z-50 mt-2 w-56 p-2 shadow-2xl border border-base-content/10 gap-1">
                        <li class="menu-title px-3 py-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-base-content truncate"><?= htmlspecialchars($userDisplayName) ?></span>
                                <span class="badge badge-xs <?= $isAdminUser ? 'badge-warning' : 'badge-primary' ?> font-mono uppercase">
                                    <?= htmlspecialchars((string) ($sessionUser['role'] ?? 'customer')) ?>
                                </span>
                            </div>
                        </li>
                        <li><a href="<?= route('profile.index') ?>"><i data-lucide="user-cog" class="w-4 h-4"></i> Profil &amp; Akun</a></li>
                        <li><a href="<?= route('cinema.tickets') ?>"><i data-lucide="ticket" class="w-4 h-4"></i> E-Tiket Saya</a></li>
                        <?php if ($isAdminUser): ?>
                            <li><a href="<?= route('admin.dashboard') ?>" class="text-warning font-semibold"><i data-lucide="shield" class="w-4 h-4"></i> Admin Backoffice</a></li>
                        <?php endif; ?>
                        <div class="divider my-0.5"></div>
                        <li>
                            <button type="button" id="btn-navbar-logout" data-logout-url="<?= route('api.auth.logout') ?>" class="text-error hover:bg-error/10">
                                <i data-lucide="log-out" class="w-4 h-4"></i> Keluar (Logout)
                            </button>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="<?= route('auth.login.form') ?>" class="btn btn-ghost btn-sm gap-1.5 font-medium">
                    <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                    <span>Masuk</span>
                </a>
                <a href="<?= route('auth.register.form') ?>" class="btn btn-primary btn-sm gap-1.5 font-semibold shadow-md shadow-primary/20">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Daftar</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Main Content Slot -->
    <main id="app-main" class="flex-1 max-w-[1440px] w-full mx-auto px-3 sm:px-5 py-3 sm:py-4 transition-opacity duration-150">
        <?= $this->yield('content') ?>
    </main>

    <!-- Global DaisyUI Toast Container -->
    <div id="nexus-toast-container" class="toast toast-end toast-bottom z-50 pointer-events-none"></div>

    <!-- Footer with DaisyUI -->
    <footer class="footer footer-center py-3 px-4 bg-base-300/40 text-base-content/60 border-t border-base-content/10 text-xs">
        <aside class="flex flex-col sm:flex-row items-center justify-between w-full max-w-[1440px] mx-auto px-1 gap-2">
            <div class="flex items-center gap-2">
                <i data-lucide="clapperboard" class="w-4 h-4 text-primary"></i>
                <span><strong class="text-primary font-semibold">Nexus Cinema</strong> &bull; Real-Time Seat Booking &amp; Digital E-Ticket</span>
            </div>
            <div class="font-mono text-xs opacity-75">
                &copy; <?= date('Y') ?> Nexus Cinema
            </div>
        </aside>
    </footer>

    <?= $this->yield('scripts') ?>
</body>
</html>
