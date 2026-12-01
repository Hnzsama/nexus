# `bootstrap/app.php`

- **Path Sumber**: `bootstrap/app.php`
- **Namespace / Jenis**: Script Bootstrap Aplikasi PHP
- **Peran Utama**: Menyiapkan seluruh fondasi runtime Nexus Framework—mulai dari autoloading Composer, pemuatan `.env`, konfigurasi path Vite, inisialisasi container `Core\App`, registrasi middleware global, hingga memuat definisi rute web.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika `public/index.php` adalah pintu masuk tamu, maka `bootstrap/app.php` adalah "saklar utama" yang menyalakan seluruh sistem di dalam gedung sebelum tamu dilayani.

File ini memastikan semua komponen inti aktif dalam urutan yang benar: Composer mengenali class-class PHP, variabel `.env` terbaca, asset manager Vite tahu letak proyek, container `App` dibuat, middleware keamanan dasar (Session & CSRF) dipasang secara global, dan daftar rute dari `routes/web.php` dimuat. Setelah semua siap, instance `$app` dikembalikan ke pemanggil.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

Variabel dan komponen yang diinisialisasi di dalam file ini:

| Simbol / Variabel | Tipe / Class | Peran |
| :--- | :--- | :--- |
| `$baseDir` | `string` | Menyimpan path root proyek (`dirname(__DIR__)`). |
| `$app` | `Core\App` | Instance utama IoC Container dan pengatur lifecycle aplikasi. |
| `$router` | `Core\Http\Router` | Instance singleton router aplikasi (`Router::getInstance()`). |
| Middleware Global | `array<int, class-string>` | `App\Middlewares\SessionMiddleware::class` dan `App\Middlewares\CsrfMiddleware::class`. |

---

## 3. Method / Fungsi Utama

File ini tidak mendeklarasikan class atau fungsi baru, melainkan mengeksekusi 6 langkah bootstrap secara berurutan:

1. **Aktivasi Autoloader**: Memuat `vendor/autoload.php` dari `$baseDir`.
2. **Pemuatan `.env`**:
   - Mengecek `$baseDir . '/.env'`. Jika ada, memanggil `Env::load($baseDir . '/.env')`.
   - Jika tidak ditemukan, mengecek 1 level di atas root proyek (`dirname($baseDir) . '/.env'`) dan memanggil `Env::load(...)` jika tersedia.
3. **Konfigurasi Path Vite**: Memanggil `ViteAsset::setBasePath($baseDir)`.
4. **Inisialisasi App Container**: Membuat `$app = new App($baseDir)`.
5. **Registrasi Middleware Global**: Mengambil `$router = Router::getInstance()` lalu mendaftarkan `[SessionMiddleware::class, CsrfMiddleware::class]` lewat `$router->use(...)`.
6. **Pemuatan Rute & Return**: Memuat `routes/web.php` dengan `require_once` dan mengembalikan `$app`.

---

## 4. Alur Penggunaan & Interaksi

1. `public/index.php` (atau entry point lain seperti CLI) melakukan `require_once` terhadap `bootstrap/app.php`.
2. `bootstrap/app.php` memanggil `Core\Env::load()` sehingga fungsi `env()` dapat bekerja sebelum container dan rute berjalan.
3. `Core\View\ViteAsset::setBasePath()` memastikan resolusi manifest Vite mengacu pada root proyek yang benar.
4. `Core\App` diinstansiasi sekaligus mendaftarkan service inti (`router` dan `request`).
5. `Core\Http\Router` menerima middleware global (`SessionMiddleware` dan `CsrfMiddleware`) serta seluruh definisi endpoint di `routes/web.php`.
6. Objek `$app` dikembalikan ke `public/index.php` untuk menjalankan `$app->handle($request)`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Urutan Inisialisasi yang Aman**: `.env` dimuat sebelum `App` dan `routes/web.php`, sehingga konfigurasi environment sudah tersedia sejak awal.
- **Fallback Lokasi `.env`**: Mendukung file `.env` di dalam root proyek maupun satu tingkat di luar folder proyek (berguna saat struktur shared hosting/aaPanel).
- **Keamanan Default**: `SessionMiddleware` dan `CsrfMiddleware` langsung didaftarkan secara global pada router di tahap bootstrap.
