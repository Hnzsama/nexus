# SessionMiddleware

- **Path Sumber**: `app/Middlewares/SessionMiddleware.php`
- **Namespace**: `App\Middlewares`
- **Peran Utama**: Middleware global/web untuk memastikan PHP Session dimulai dengan konfigurasi cookie yang aman serta membersihkan flash data setelah halaman selesai dirender pada request `GET`.

---

## 1. Gambaran Umum & Konsep Sederhana

`SessionMiddleware` bertugas seperti **pengurus loker dan papan pengumuman sementara** untuk setiap pengunjung web:
1. **Sebelum request diproses**, ia memastikan loker session dibuka dengan pengamanan cookie yang ketat (`HttpOnly`, `SameSite=Lax`, dan `Secure` jika memakai HTTPS).
2. **Setelah response selesai dibuat**, khusus untuk request `GET`, ia menghapus catatan sementara (*flash data*) seperti error validasi form (`_errors`), input lama (`_old`), dan kunci session berawalan `_flash_*` agar pesan error tidak muncul lagi saat halaman di-refresh.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `SessionMiddleware` mengimplementasikan `Core\Http\MiddlewareInterface` dan **tidak mendefinisikan properti maupun konstanta**.

Konfigurasi parameter cookie session yang diterapkan lewat `session_set_cookie_params(...)`:

| Parameter Cookie | Nilai | Penjelasan |
| :--- | :--- | :--- |
| `lifetime` | `7200` | Masa berlaku cookie session 7200 detik (2 jam). |
| `path` | `'/'` | Berlaku di seluruh path domain. |
| `domain` | `''` | Default host saat ini. |
| `secure` | `isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'` | Cookie hanya dikirim via HTTPS jika koneksi menggunakan HTTPS. |
| `httponly` | `true` | Mencegah cookie dibaca oleh JavaScript (mitigasi XSS). |
| `samesite` | `'Lax'` | Memberikan perlindungan dasar terhadap pengiriman cookie lintas situs. |

---

## 3. Daftar Method & Alur Kerja

### `public function handle(Request $request, Closure $next): Response`

- **Fungsi**: Mengonfigurasi & memulai PHP Session sebelum controller berjalan, lalu membersihkan flash data setelah request `GET` selesai diproses.
- **Alur Logika**:
  1. Jika `session_status() === PHP_SESSION_NONE`:
     - Jika `!headers_sent()`, memanggil `session_set_cookie_params([...])` dengan parameter keamanan di atas, lalu menjalankan `@session_start()`.
     - Jika header sudah terkirim tetapi `php_sapi_name() === 'cli'`, tetap menjalankan `@session_start()` untuk kebutuhan lingkungan CLI/testing.
  2. Mengeksekusi handler berikutnya: `$response = $next($request);`.
  3. **Pembersihan Flash Data Pasca-Response**:
     - Jika `$request->method() === 'GET'` dan `isset($_SESSION)`:
       - Menghapus `$_SESSION['_errors']` dan `$_SESSION['_old']`.
       - Melakukan loop `array_keys($_SESSION)` dan menghapus semua key yang diawali `'_flash_'` (`str_starts_with((string) $sessionKey, '_flash_')`).
  4. Mengembalikan `$response`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\MiddlewareInterface`**: Kontrak middleware yang diimplementasikan.
- **`Core\Http\Request`**: Diperiksa method-nya (`$request->method() === 'GET'`) untuk menentukan kapan flash data dibersihkan.
- **`Core\Http\Response`**: Nilai `$response` dari `$next($request)` diteruskan kembali ke pemanggil setelah pembersihan session selesai.
- **Sistem Validasi / FormRequest & View**: Bergantung pada `$_SESSION['_errors']`, `$_SESSION['_old']`, dan `$_SESSION['_flash_*']` yang bertahan tepat untuk 1 siklus redirect-lalu-GET.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Keamanan cookie bawaan**: Menetapkan `httponly: true`, `samesite: 'Lax'`, masa berlaku 2 jam (`7200` detik), dan `secure` adaptif berdasarkan HTTPS.
- **Siklus hidup Flash Data (PRG Pattern)**: Error validasi dan input lama hanya dibersihkan *setelah* `$next($request)` selesai pada request `GET`, sehingga halaman hasil redirect tetap bisa menampilkan error sekali lalu otomatis bersih saat reload berikutnya.
- **Ramah CLI/Unit Test**: Tetap menangani kondisi `php_sapi_name() === 'cli'` ketika `headers_sent()` bernilai true.
