# Alur Utama & Lifecycle Aplikasi (Core System, Bootstrap, Vite, & Frontend)

- **Judul:** Arsitektur Eksekusi End-to-End **Nexus Cinema**
- **Cakupan:** `public/index.php` → `bootstrap/app.php` → `Core\` Framework → `App\` Domain → `Vite` Asset Pipeline → Modular Vanilla JS (`app.js`, `turbo.js`, `theme.js`) → `nexus` CLI
- **Tujuan Dokumen:** Menjelaskan dalam **satu alur utuh** bagaimana aplikasi ini dinyalakan dan memproses permintaan dari awal (*request masuk*) hingga tampil interaktif di browser (*response + CSS/JS Vite*).

---

## 1. Gambaran Besar (Big Picture)

Aplikasi **Nexus Cinema** memiliki **dua pintu masuk** utama yang keduanya berbagi fondasi `bootstrap/app.php` yang sama:

```mermaid
flowchart TD
    Browser["Browser / API Client"] -->|HTTP Request| Index["public/index.php (Front Controller)"]
    Terminal["Terminal Developer / Cron"] -->|php nexus command| Cli["nexus (CLI Runner)"]

    Index --> Boot["bootstrap/app.php"]
    Cli --> Boot

    subgraph BootPhase["Tahap Bootstrapping"]
        Boot --> Autoload["vendor/autoload.php (PSR-4 & Composer)"]
        Autoload --> Env["Core\Env::load(.env)"]
        Env --> VitePath["Core\View\ViteAsset::setBasePath()"]
        VitePath --> AppInit["new Core\App($baseDir)"]
        AppInit --> GlobalMW["Router::use([SessionMiddleware, CsrfMiddleware])"]
        GlobalMW --> LoadRoutes["require routes/web.php (+ auth, customer, admin, pages)"]
    end

    LoadRoutes -->|$app returned to web| Capture["Request::capture()"]
    Capture --> Handle["$app->handle($request)"]
    Handle --> Router["Router::dispatch($request)"]
    Router --> Pipeline["Middleware Pipeline"]
    Pipeline --> Controller["App Handler / Controller"]
    Controller --> Service["App Services & Models / PDO"]
    Controller --> ViewOrJson{"Tipe Respons?"}
    ViewOrJson -->|HTML View| ViewEngine["Core\View\ViewEngine + ViteAsset"]
    ViewOrJson -->|JSON / PDF| Response["Core\Http\Response::send()"]
    ViewEngine --> Response
    Response --> Browser

    LoadRoutes -->|$app returned to CLI| CliMatch["match ($command): dev, migrate, db:seed, seats:cleanup, dll."]
```

---

## 2. Tahap 1 — Front Controller & Bootstrapping

### A. `public/index.php` (Gerbang Semua HTTP Request)
Semua trafik web (kecuali file statis asli di `public/` seperti `/favicon.svg` atau `/build/*` yang ditangani `.htaccess`/web server) diarahkan ke [public/index.php](file:///home/Akuma/projects/nexus/public/index.php):
1. Mencatat timestamp mulai eksekusi (`define('NEXUS_START', microtime(true))`).
2. **Auto-detect lokasi `bootstrap/app.php`** melalui 3 skenario:
   - Skenario A (standar): `dirname(__DIR__) . '/bootstrap/app.php'` (ketika web root menunjuk ke `public/`).
   - Skenario B (root): `__DIR__ . '/bootstrap/app.php'`.
   - Skenario C (aaPanel): membaca env `AAPANEL_PROJECT_DIR` / `PROJECT_DIR` atau memindai subfolder langsung untuk menemukan `bootstrap/app.php`.
3. Memuat `$app = require_once $bootstrapFile`.
4. Menangkap objek request (`$request = Request::capture()`), memprosesnya (`$response = $app->handle($request)`), lalu mengirim header, status code, dan body ke browser (`$response->send()`).

### B. `bootstrap/app.php` (Menyalakan Mesin Framework)
Di dalam [bootstrap/app.php](file:///home/Akuma/projects/nexus/bootstrap/app.php), framework menyiapkan komponen berikut secara berurutan:
1. **`vendor/autoload.php`**: Mengaktifkan Composer PSR-4 autoloading untuk `Core\`, `App\`, `Database\`, `Dompdf`, `OpenApi` (`zircote/swagger-php`), dll.
2. **`Core\Env::load()`**: Mem-parsing `.env` (atau `dirname($baseDir)/.env` jika di subfolder) sehingga fungsi global `env('KEY', 'default')` dan `$_ENV` siap dipakai oleh konfigurasi database, Midtrans, enkripsi QR, dan Vite.
3. **`ViteAsset::setBasePath($baseDir)`**: Menentukan root folder agar `ViteAsset` tahu lokasi `public/hot` (dev) dan `public/build/.vite/manifest.json` (produksi).
4. **`$app = new Core\App($baseDir)`**:
   - Menyimpan instance singleton `App::$instance`.
   - Memanggil `registerCoreServices()` untuk mendaftarkan singleton `'router'` (`Router::getInstance()`) dan `'request'` (`Request::capture()`).
5. **Global Middleware (`$router->use(...)`)**:
   - Memasang `SessionMiddleware` dan `CsrfMiddleware` ke seluruh rute secara global.
6. **Registrasi Rute (`routes/web.php`)**:
   - Memuat rute inti (`/`, `/api/ping`, `/docs/*`, `/swagger/*`, `/payment/webhook`, `/kiosk/*`) lalu menggabungkan sub-modul:
     - `routes/auth.php` (register, login, logout, verify, forgot/reset password)
     - `routes/customer.php` (API daftar film, detail jadwal/kursi, checkout, ganti metode bayar, cek status)
     - `routes/admin.php` (API CRUD bioskop, studio, film + upload poster, jadwal, order, user)
     - `routes/pages.php` (halaman UI web customer, profil, e-tiket, dan halaman admin)

---

## 3. Tahap 2 — Siklus Request di Core System (`App` → `Router` → `Middleware` → `Handler`)

```mermaid
sequenceDiagram
    autonumber
    participant C as Browser / Client
    participant I as public/index.php
    participant A as Core\App
    participant R as Core\Http\Router
    participant MW as Middlewares (Session, CSRF, Auth/Admin)
    participant H as Handler / FormRequest
    participant S as Service / Model / DB
    participant V as ViewEngine & ViteAsset

    C->>I: HTTP GET/POST ke URL
    I->>A: $app->handle(Request::capture())
    A->>R: $router->dispatch($request)
    R->>R: Cocokkan HTTP Method + URI Pattern + Ekstrak {param}
    R->>MW: Susun Middleware Pipeline (Global + Route)
    MW->>MW: SessionMiddleware (start session & muat user)
    MW->>MW: CsrfMiddleware (cek token pada POST/PUT/DELETE, skip API/Webhook tertentu)
    MW->>MW: Auth / Guest / Admin / Role Middleware (jika rute terproteksi)
    MW->>H: Panggil Method Controller/Handler
    H->>H: Validasi input via FormRequest (Core\Validation\Validator)
    H->>S: Jalankan logika bisnis / query PDO (Connection & QueryBuilder)
    S-->>H: Data / Entitas / Hasil Transaksi
    H-->>A: Return Core\Http\Response (HTML / JSON / PDF / Redirect)
    alt HTML Response
        H->>V: $this->view('pages/...', $data)
        V->>V: Render View + Layout + panggil vite(...)
    end
    A-->>I: Return Response (atau ValidationException 422 / Debug 500)
    I->>C: $response->send() (Header + Cookie + Body)
```

### Poin Kunci di Core System:
- **Container & Auto-Resolution (`Core\App`):** Saat `Router` mengeksekusi `[Controller::class, 'method']`, instance controller dibuat lalu parameter method diperiksa menggunakan *PHP Reflection*. Jika parameter bertipe subclass `Core\Http\FormRequest`, framework otomatis membuat instance-nya dan menjalankan aturan `rules()` sebelum masuk ke badan method! Jika gagal validasi, `ValidationException` dilempar dan ditangkap oleh `App::handle()` untuk mengembalikan HTTP `422` (JSON atau redirect dengan flash error).
- **Database Layer (`Core\Database\*`):** `Connection::getPdo()` membuat koneksi PDO tunggal (lazy singleton) membaca `config/database.php` (mendukung **SQLite** maupun **MySQL**). Query Builder (`QueryBuilder`) dan Active Record (`Model`) selalu memakai prepared statement untuk mencegah SQL injection, sementara layanan kritis seperti `BookingService` memakai transaksi SQL (`beginTransaction()`, `commit()`, `rollBack()`) dan *Pessimistic Locking* (`FOR UPDATE` pada MySQL / transaksi eksklusif).
- **Storage Layer (`Core\Storage\Storage`):** Operasi berkas (upload avatar, upload poster film WebP, log/progress) melalui `Storage::disk('public')` atau `Storage::disk('local')` berbasis `config/filesystems.php`, dengan URL publik mengarah ke symlink `/storage/...` (`php nexus storage:link`).
- **Global Error Shield (`App::handleException`):** Jika terjadi exception tak terduga:
  - Request JSON/API menerima payload JSON status `500` (lengkap dengan trace jika `APP_DEBUG=true`, atau pesan aman jika `false`).
  - Request HTML biasa menerima halaman debug terformat atau halaman `500 | Server Error`.

---

## 4. Tahap 3 — View Rendering & Vite Asset Pipeline (Dev HMR vs Production)

Bagaimana CSS (Tailwind CSS v4 + DaisyUI 5) dan JavaScript modular (`resources/js/app.js`) diproses oleh **Vite** dan dihubungkan ke PHP?

### A. Sisi Server PHP (`Core\View\ViewEngine` & `Core\View\ViteAsset`)
1. Controller memanggil `$this->view('pages/welcome', $data)`.
2. `ViewEngine` merender berkas PHP di `resources/views/pages/welcome.php`, lalu membungkusnya ke layout induk (misal `resources/views/layouts/main.php` atau `layouts/admin.php`) lewat mekanisme `$this->layout(...)`, `$this->block(...)`, dan `$this->yield(...)`.
3. Di dalam tag `<head>` layout, dipanggil helper:
   ```php
   <?= vite(['resources/css/app.css', 'resources/js/app.js']) ?>
   ```
4. Helper `vite()` (di `core/helpers.php`) memanggil `ViteAsset::render($entries)` yang bekerja dalam **2 mode otomatis**:

| Kondisi | Cara Deteksi `ViteAsset` | Output HTML yang Dihasilkan | Manfaat |
| --- | --- | --- | --- |
| **Mode Development** (`php nexus dev` atau `npm run dev`) | Ada file marker `public/hot` **atau** socket TCP port `5173` terbuka (`fsockopen` 30ms) | `<script type="module" src="http://localhost:5173/@vite/client"></script>` + `<script type="module" src="http://localhost:5173/resources/...">` | **Hot Module Replacement (HMR)**: ubah CSS/JS langsung ter-update di browser tanpa reload penuh |
| **Mode Production** (`npm run build`) | File `public/hot` tidak ada & port `5173` mati; membaca `public/build/.vite/manifest.json` | `<link rel="stylesheet" href="/build/assets/app-HASH.css">` + `<script type="module" src="/build/assets/app-HASH.js">` | Aset terkompresi, *tree-shaken*, dan ber-hash untuk *cache-busting* |

### B. Sisi Konfigurasi Build (`vite.config.js`)
Di [vite.config.js](file:///home/Akuma/projects/nexus/vite.config.js):
- Menggunakan plugin `@tailwindcss/vite` (Tailwind v4 + DaisyUI 5) dan plugin kustom `nexusHotReloadPlugin(publicDir)`.
- Saat `npm run dev` menyala, `nexusHotReloadPlugin` menulis URL server Vite ke `public/hot`, lalu menghapusnya saat server dimatikan (`SIGINT` / `SIGTERM` / `exit`).
- Saat `npm run build` dijalankan, Vite mengompilasi 2 entry point (`resources/css/app.css` dan `resources/js/app.js`) ke `public/build/` (atau `../build` jika `IS_AAPANEL=true`) dan menghasilkan `public/build/.vite/manifest.json`.

### C. Sisi Client Browser (`resources/js/app.js` + Modular JS)
Begitu browser memuat `app.js`, arsitektur frontend **Modular Vanilla JS** bekerja dalam siklus:
1. **`bootApplication()`** (saat `DOMContentLoaded` pertama):
   - `initTheme()` — menerapkan tema Light/Dark dari `localStorage` (`nx-theme`) & mengikat tombol toggle.
   - `initLucideIcons()` — mengonversi seluruh `<i data-lucide="...">` menjadi ikon SVG.
   - `initTurboRouter()` — mengaktifkan **NexusTurboRouter** (navigasi SPA lintas halaman tanpa reload penuh, progress bar atas, View Transitions API, prefetch saat hover). Untuk halaman khusus seperti `/swagger`, `/docs`, atau perpindahan layout `admin` ↔ `customer`, router otomatis melakukan *full page reload* agar skrip/layout eksternal bersih.
   - Modul halaman: `initSwaggerUi()`, `initAuthModule()` (form auth & tombol lihat password), `initBookingEngine()` (denah kursi polling, countdown hold 10 menit, pembayaran), `initTicketQrCodes()`, `initAdminDashboard()` (DataTable, filter, modal, cropper poster WebP), `initKioskScanner()` (kamera WebRTC scan QR & cetak PDF).
2. **`nexus:navigated` Event**: Setiap kali `NexusTurboRouter` selesai mengganti konten `<main>` tanpa full reload, event `nexus:navigated` dipicu agar seluruh modul (`initLucideIcons`, `initBookingEngine`, `initAdminDashboard`, `initTheme`, dll.) ter-inisialisasi ulang pada DOM baru.

---

## 5. Tahap 4 — CLI Runner Lifecycle (`nexus`)

Saat developer atau cron job menjalankan `php nexus <perintah>`:
1. Skrip [nexus](file:///home/Akuma/projects/nexus/nexus) memastikan ia berjalan di PHP CLI (`php_sapi_name() === 'cli'`).
2. Memuat `vendor/autoload.php` dan `$app = require_once __DIR__ . '/bootstrap/app.php'` — artinya CLI punya akses penuh ke `.env`, `Connection`, `Migrator`, `Schema`, `Storage`, dan `BookingService`.
3. Mencocokkan argumen pertama (`match ($command)`):
   - **`php nexus dev`**: Menjalankan PHP Built-in Server (`127.0.0.1:8000` atau `8080`) dan `npm run dev` (Vite HMR) secara paralel dalam satu terminal, dan otomatis membersihkan keduanya saat `Ctrl+C`.
   - **`php nexus migrate` / `migrate:fresh [--seed]` / `migrate:rollback` / `migrate:status`**: Menjalankan `Core\Database\Migrator` untuk mengelola tabel.
   - **`php nexus db:seed` / `cinema:seed`**: Menjalankan `DatabaseSeeder` (memanggil `RoleSeeder` + `CinemaSeeder`).
   - **`php nexus storage:link`**: Membuat symlink `public/storage` → `storage/app/public`.
   - **`php nexus seats:cleanup`**: Memanggil `BookingService::cleanupExpiredHolds()` untuk melepas kursi yang lewat hold 10 menit dan menandai order `UNPAID` menjadi `EXPIRED`.
   - **`php nexus swagger:generate`**: Memindai atribut PHP OpenAPI di `app/` menggunakan `zircote/swagger-php` dan menyimpan spesifikasi ke `public/openapi.json`.
   - **`php nexus make:controller|model|request|migration`**: Code generator template cepat.

---

## 6. Contoh Alur Nyata End-to-End (1 Transaksi Pelanggan)

Untuk menjelaskan cara semua komponen ini bekerja bersama dalam skenario nyata:
1. **Buka Katalog:** Browser buka `/` → `public/index.php` → `bootstrap/app.php` → `Router` memanggil `HomeHandler::index()` → query film & jadwal aktif → `ViewEngine` merender `welcome.php` + `main.php` → `ViteAsset` menyisipkan CSS/JS → user melihat daftar film.
2. **Pilih Kursi:** User klik jadwal → navigasi SPA via `turbo.js` ke `/showtimes/{id}/seats` → `CinemaPageController::seats()` mengambil status kursi aktif → `booking-engine.js` menyalakan polling 15 detik + interaksi klik kursi.
3. **Checkout & Kunci Kursi:** User klik *Lanjut Pembayaran* → `POST /api/checkout` → `AuthMiddleware` & `CsrfMiddleware` meloloskan → `CheckoutRequest` memvalidasi input → `CheckoutController::createTransaction()` memanggil `BookingService` → transaksi database mengunci baris kursi secara deterministik (`seat_id ASC`), membuat `orders` (`UNPAID`, hold 10 menit) & `seat_holds` (`HELD`), lalu `MidtransService` membuat transaksi QRIS / VA.
4. **Pembayaran & Penerbitan E-Tiket:** Webhook dari Midtrans masuk ke `POST /api/payment/webhook` → `PaymentWebhookController` + `OrderStateMachine` memverifikasi signature SHA-512 secara idempoten → mengubah order jadi `PAID`, mengubah kursi jadi `BOOKED`, lalu `TicketQrCryptoService` mengenkripsi token QR (`AES-256-GCM` + `HMAC-SHA256`) untuk masing-masing tiket.
5. **Check-in di Kiosk:** Petugas/pengunjung mengarahkan QR di `/kiosk` → `kiosk-scanner.js` membaca QR via kamera → `POST /api/kiosk/scan` → `KioskController` mendekripsi & memverifikasi token QR, menandai `CHECKED_IN`, lalu `GET /kiosk/pdf?qr=...` memanggil `TicketPdfService` (Dompdf) untuk mengunduh e-tiket termal `80×125 mm`.

---

## 7. Cheat-Sheet Cara Menjelaskan Saat Presentasi

- **Ringkasan 30 Detik:**
  > *"Nexus Cinema dibangun di atas custom PHP MVC framework di folder `core/` yang di-boot lewat satu titik (`bootstrap/app.php`) untuk web dan CLI. Di lapisan aplikasi (`app/`), request melewati `Router` dan `Middleware`, divalidasi oleh `FormRequest`, lalu diproses `Service` (seperti `BookingService` dengan Pessimistic Lock dan `OrderStateMachine` untuk Midtrans). Tampilan dirender oleh `ViewEngine` bersama `ViteAsset` yang otomatis beralih antara HMR saat development dan asset manifest ber-hash saat produksi, dipadukan dengan `NexusTurboRouter` dan DaisyUI 5."*
- **Urutan Demo Kode yang Paling Enak Diikuti:**
  1. `public/index.php` → lihat betapa ringkasnya pintu masuk web.
  2. `bootstrap/app.php` → tunjukkan bagaimana `.env`, `ViteAsset`, `App`, middleware global, dan `routes/web.php` dirangkai.
  3. `core/Http/Router.php` & `core/App.php` → jelaskan cara rute dipetakan, middleware disusun bertingkat, dan `FormRequest` otomatis divalidasi.
  4. `core/View/ViteAsset.php` & `vite.config.js` → tunjukkan mekanisme `public/hot` vs `public/build/.vite/manifest.json`.
  5. `resources/js/app.js` → tunjukkan bagaimana `DOMContentLoaded` dan `nexus:navigated` mengorkestrasi seluruh modul Vanilla JS.
