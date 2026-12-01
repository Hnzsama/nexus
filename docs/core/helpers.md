# `core/helpers.php`

- **Path Sumber**: `core/helpers.php`
- **Namespace / Jenis**: Kumpulan Fungsi Helper Global (`declare(strict_types=1);`)
- **Peran Utama**: Menyediakan fungsi-fungsi pintasan global (seperti `env()`, `view()`, `route()`, `storage()`, `vite()`, `csrf_field()`, `old()`, `error()`) yang dimuat otomatis di setiap request oleh Composer.

---

## 1. Gambaran Umum & Konsep Sederhana

File `core/helpers.php` adalah "kotak perkakas cepat" milik Nexus Framework. Daripada harus terus-menerus memanggil class lengkap dengan namespace panjang seperti `\Core\Http\Router::getInstance()->url(...)` atau `new \Core\View\ViewEngine()`, developer bisa cukup memanggil fungsi singkat seperti `route('users.index')` atau `view('pages/welcome')`.

Seluruh fungsi di file ini dibungkus dengan pengecekan `if (!function_exists(...))` untuk mencegah konflik deklarasi ganda, dan dimuat otomatis oleh `composer.json` melalui bagian `autoload.files`.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

File ini tidak mendefinisikan konstanta atau class, namun membaca beberapa key session dan variabel environment berikut:

| Kunci / Sumber | Tipe | Dipakai Oleh |
| :--- | :--- | :--- |
| `PUBLIC_PATH`, `IS_AAPANEL` | Environment (`env()`) | `public_path()` untuk menentukan lokasi direktori web root. |
| `APP_URL` | Environment (`env()`) | `asset()` (default `'http://127.0.0.1:8000'`). |
| `$_SESSION['_old']` | Session array | `old()` untuk mengambil input formulir sebelumnya. |
| `$_SESSION['_errors']` | Session array | `error()`, `errors()`, dan `has_error()` untuk pesan error validasi. |
| `$_SESSION['_flash_' . $key]` | Session key | `flash()` dan `set_flash()` untuk data flash session. |
| `$_SERVER['HTTP_REFERER']` | Server header | `back()` untuk URL redirect kembali. |

---

## 3. Method / Fungsi Utama

### Environment & Path
- `env(string $key, mixed $default = null): mixed` — Memanggil `Core\Env::get($key, $default)`.
- `base_path(string $path = ''): string` — Menghasilkan path absolut ke root proyek (`dirname(__DIR__)`) dengan opsional subpath.
- `public_path(string $path = ''): string` — Menghasilkan path absolut ke direktori `public`:
  1. Jika `PUBLIC_PATH` terisi: gunakan path tersebut (absolut atau relatif terhadap `base_path()`), diselesaikan dengan `realpath()`.
  2. Jika `IS_AAPANEL` bernilai truthy: gunakan 1 level di atas root proyek (`dirname(base_path())`).
  3. Default: gunakan `base_path('public')`.
- `storage_path(string $path = ''): string` — Mengarah ke `base_path('storage/...')`.

### View, Aset & Storage
- `vite(string|array $entries): string` — Memanggil `Core\View\ViteAsset::render($entries)` untuk menghasilkan tag `<script>` / `<link>` Vite (mode HMR atau production manifest).
- `view(string $template, array $data = [], int $status = 200, array $headers = []): \Core\Http\Response` — Membuat `ViewEngine`, merender template, lalu mengembalikannya dalam `Response::html()`.
- `storage(?string $disk = null): \Core\Storage\Disk` — Mengembalikan instance disk melalui `Core\Storage\Storage::disk($disk)`.
- `asset(string $path): string` — Membentuk URL publik berdasarkan `APP_URL` + path relatif berkas.

### HTTP, Routing & Keamanan
- `response(mixed $content = '', int $status = 200, array $headers = []): \Core\Http\Response` — Membungkus `Response::make($content, $status, $headers)`.
- `back(string $fallback = '/'): \Core\Http\Response` — Mengembalikan `Response::redirect()` ke `$_SERVER['HTTP_REFERER']` atau `$fallback`.
- `route(string $name, mixed $parameters = []): string` — Menghasilkan URL dari nama rute lewat `Router::getInstance()->url($name, $parameters)`.
- `csrf_token(): string` — Memanggil `App\Middlewares\CsrfMiddleware::token()`.
- `csrf_field(): string` — Memanggil `App\Middlewares\CsrfMiddleware::field()`.

### Form Input, Validasi & Flash Session
- `old(string $key, mixed $default = null): mixed` — Mengambil `$_SESSION['_old'][$key] ?? $default`.
- `errors(?string $field = null): array` — Mengambil semua `$_SESSION['_errors']` atau khusus satu `$field`.
- `error(string $field): ?string` — Mengambil pesan error pertama (`$errs[0]`) dari `errors($field)` atau `null`.
- `has_error(string $field): bool` — Mengecek `!empty($_SESSION['_errors'][$field])`.
- `flash(string $key, mixed $default = null): mixed` — Mengambil `$_SESSION['_flash_' . $key] ?? $default`.
- `set_flash(string $key, mixed $value): void` — Memulai session jika belum aktif (dan header belum terkirim), lalu mengisi `$_SESSION['_flash_' . $key] = $value`.

---

## 4. Alur Penggunaan & Interaksi

1. `composer.json` mendaftarkan `core/helpers.php` di `autoload.files`, sehingga seluruh fungsi langsung aktif setelah `vendor/autoload.php` dimuat.
2. Controller memakai `view()`, `route()`, `back()`, `set_flash()`, dan `storage()`.
3. Template view memakai `vite()`, `csrf_field()`, `old()`, `error()`, `has_error()`, `flash()`, `route()`, dan `asset()`.
4. `config/*.php` dan `core/*` memakai `env()`, `base_path()`, `public_path()`, dan `storage_path()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Ergonomi ala Laravel**: Memberikan fungsi familiar (`view()`, `route()`, `old()`, `csrf_field()`, `storage()`) di atas arsitektur PHP murni.
- **Deployment-Aware (`public_path`)**: Logika penentuan web root di `public_path()` selaras dengan `vite.config.js`, mendukung lokal standar, `PUBLIC_PATH` kustom, dan aaPanel.
- **Aman dari Redeklarasi**: Setiap fungsi dijaga oleh `function_exists()`.
