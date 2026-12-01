# `bootstrap/app.php`

- **Path Sumber:** `bootstrap/app.php`
- **Jenis:** Bootstrap Script (*Application Bootloader*)
- **Peran Utama:** Menyiapkan seluruh lingkungan runtime **Nexus Cinema** — mulai dari autoloading kelas PHP, pemuatan `.env`, penentuan base path Vite, inisialisasi IoC Container `Core\App`, registrasi middleware global, hingga memuat seluruh peta rute — lalu mengembalikan instance `$app`.

---

## 1. Gambaran Umum & Konsep Sederhana
Bayangkan `bootstrap/app.php` seperti **sakelar utama & daftar cek sebelum pesawat lepas landas**.
Sebelum sebuah *request* dari browser atau perintah dari CLI `php nexus` diproses, skrip ini memastikan 6 hal siap secara berurutan:
1. PHP tahu cara mencari file class (`vendor/autoload.php`).
2. Variabel rahasia & konfigurasi aplikasi (`.env`) sudah terbaca ke memori.
3. Engine aset `ViteAsset` tahu di mana letak root folder proyek.
4. "Otak" aplikasi (`Core\App`) tercipta beserta service bawaan (`router`, `request`).
5. Penjaga pintu global (`SessionMiddleware`, `CsrfMiddleware`) terpasang otomatis ke setiap rute.
6. Seluruh daftar alamat URL aplikasi (`routes/web.php` dan sub-modulnya) sudah terdaftar di `Router`.

---

## 2. Urutan Eksekusi Langkah demi Langkah (`bootstrap/app.php`)

| Urutan | Baris Kode Utama | Fungsi & Penjelasan |
| --- | --- | --- |
| **1. Strict Mode** | `declare(strict_types=1);` | Mengaktifkan pengecekan tipe data ketat di PHP. |
| **2. Autoloader** | `require_once dirname(__DIR__) . '/vendor/autoload.php';` | Mengaktifkan PSR-4 autoloading untuk namespace `Core\`, `App\`, `Database\`, serta library vendor (seperti `dompdf`, `swagger-php`). |
| **3. Pemuatan `.env`** | `Env::load($baseDir . '/.env')` (fallback ke `dirname($baseDir) . '/.env'`) | Membaca konfigurasi environment ke `$_ENV` / `$_SERVER` / `putenv()`. Fallback 1 tingkat ke atas mendukung struktur deployment aaPanel. |
| **4. Konfigurasi Vite** | `ViteAsset::setBasePath($baseDir);` | Memberi tahu `Core\View\ViteAsset` lokasi root proyek untuk mencari file marker `public/hot` maupun `public/build/.vite/manifest.json`. |
| **5. App Container** | `$app = new App($baseDir);` | Membuat instance singleton `Core\App` sekaligus memanggil `registerCoreServices()` (`router` & `request`). |
| **6. Middleware Global** | `$router->use([SessionMiddleware::class, CsrfMiddleware::class]);` | Memasang `SessionMiddleware` dan `CsrfMiddleware` ke `Router::getInstance()` agar otomatis berjalan di seluruh request. |
| **7. Pemuatan Rute** | `require_once $baseDir . '/routes/web.php';` | Mendaftarkan semua endpoint web, API, Swagger, Docs, Kiosk, Webhook, serta memuat `routes/auth.php`, `routes/customer.php`, `routes/admin.php`, dan `routes/pages.php`. |
| **8. Return Instance** | `return $app;` | Mengembalikan objek `$app` ke pemanggil (`public/index.php` atau skrip CLI `nexus`). |

---

## 3. Siapa yang Memanggil File Ini?
1. **HTTP Web (`public/index.php`):** Mendeteksi lokasi `bootstrap/app.php` (mendukung layout standar `/public`, root proyek, maupun struktur aaPanel), menampung hasilnya di `$app`, lalu memanggil `$app->handle($request)->send()`.
2. **CLI (`nexus`):** Pada baris ke-26 (`$app = require_once __DIR__ . '/bootstrap/app.php';`), CLI memuat file yang sama agar command seperti `migrate`, `db:seed`, `seats:cleanup`, dan `swagger:generate` memiliki koneksi database, `.env`, dan helper yang persis sama dengan aplikasi web.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)
- **Urutan itu Krusial:** `.env` wajib dimuat **sebelum** `new App()` dan sebelum rute/database dipakai agar helper `env()` sudah memiliki nilainya.
- **Global Middleware Otomatis:** Karena `SessionMiddleware` dan `CsrfMiddleware` didaftarkan via `$router->use(...)` di sini, developer tidak perlu mengulang keduanya pada setiap definisi rute di `routes/*.php`.
- **Satu Bootstrap untuk Web & CLI:** Tidak ada duplikasi inisialisasi antara browser request dan command line (`php nexus`).
