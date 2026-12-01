# CsrfMiddleware

- **Path Sumber**: `app/Middlewares/CsrfMiddleware.php`
- **Namespace**: `App\Middlewares`
- **Peran Utama**: Middleware keamanan untuk melindungi aplikasi dari serangan Cross-Site Request Forgery (CSRF) pada request yang mengubah state server (`POST`, `PUT`, `PATCH`, `DELETE`).

---

## 1. Gambaran Umum & Konsep Sederhana

Bayangkan seseorang membuat situs palsu lalu menyuruh browser pengguna mengirimkan formulir diam-diam ke website kita (misalnya mengubah password atau melakukan aksi tertentu) karena browser otomatis membawa cookie session. Itulah serangan **CSRF**.

`CsrfMiddleware` bekerja seperti **stempel rahasia di setiap formulir**. Server membuat kode acak unik (`_csrf_token`) di session pengguna, lalu menaruhnya di form HTML atau header AJAX. Saat form dikirim (`POST`, dll.), server mencocokkan kode tersebut dengan yang ada di session:
- Jika cocok, request diproses.
- Jika tidak cocok atau tidak ada, request ditolak dengan status `419` (Page Expired).
- Untuk endpoint tertentu yang memang dipanggil dari luar (seperti webhook pembayaran atau `/api/*`), rute tersebut dikecualikan agar tidak terblokir.

---

## 2. Properti, Konstanta, atau Aturan Validasi

### Properti

| Properti | Visibilitas | Tipe | Nilai Default / Isi | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$except` | `protected` | `array<int, string>` | `['api/*', 'payment/*', 'payment/webhook', 'checkout/*']` | Daftar pola URI yang dikecualikan dari validasi token CSRF (mendukung wildcard `*` di akhir pola). |

### Aturan Validasi Token

- **Method yang dilewati tanpa cek token**: `GET`, `HEAD`, `OPTIONS`.
- **Sumber token yang diterima**:
  1. Input body `_token` (`$request->input('_token')`)
  2. Header `x-csrf-token` (`$request->header('x-csrf-token')`)
  3. Header `x-xsrf-token` (`$request->header('x-xsrf-token')`)
- **Perbandingan token**: Wajib berupa `string` dan lolos `hash_equals((string) $_SESSION['_csrf_token'], $token)` (tahan terhadap *timing attack*).

---

## 3. Daftar Method & Alur Kerja

### `public function handle(Request $request, Closure $next): Response`

- **Fungsi**: Menginisialisasi token CSRF di session dan memvalidasi token pada request non-baca yang tidak dikecualikan.
- **Alur Logika**:
  1. Memulai session jika `session_status() === PHP_SESSION_NONE` via `@session_start()`.
  2. Jika `$_SESSION['_csrf_token']` kosong, membuat token acak 64 karakter hex dengan `bin2hex(random_bytes(32))`.
  3. Jika `$request->method()` termasuk `['GET', 'HEAD', 'OPTIONS']`, langsung meneruskan `$next($request)`.
  4. Jika `$this->isExcluded($request)` bernilai `true`, langsung meneruskan `$next($request)`.
  5. Mengambil `$token` dari input `_token`, lalu fallback ke header `x-csrf-token`, lalu `x-xsrf-token`.
  6. Memvalidasi `!is_string($token) || !hash_equals((string) $_SESSION['_csrf_token'], $token)`:
     - Jika gagal dan `$request->wantsJson() || $request->isJson()`, mengembalikan JSON status **419** (`error: 'CSRF token mismatch or expired'`, `code: 419`).
     - Jika gagal pada request HTML biasa, mengembalikan halaman HTML **419 | Page Expired** (`Response::html(..., 419)`).
  7. Jika valid, meneruskan `$next($request)`.

### `public static function token(): string`

- **Fungsi**: Helper statis untuk mengambil token CSRF aktif di session (sekaligus membuatnya jika belum ada).
- **Alur Logika**:
  1. Memulai session jika belum aktif.
  2. Jika `$_SESSION['_csrf_token']` kosong, generate `bin2hex(random_bytes(32))`.
  3. Mengembalikan nilai `$_SESSION['_csrf_token']`.

### `public static function field(): string`

- **Fungsi**: Menghasilkan tag HTML `<input type="hidden" name="_token" value="...">` untuk disisipkan langsung ke dalam form HTML.
- **Alur Logika**: Memanggil `self::token()`, melakukan sanitasi dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, lalu memformatnya dengan `sprintf`.

### `protected function isExcluded(Request $request): bool`

- **Fungsi**: Mengecek apakah URI request saat ini cocok dengan salah satu pola di `$this->except`.
- **Alur Logika**:
  1. Menormalisasi `$uri = trim($request->uri(), '/')`.
  2. Melakukan iterasi pada `$this->except`, menormalisasi `$pattern = trim($pattern, '/')`.
  3. Jika `$pattern === $uri`, mengembalikan `true`.
  4. Jika `$pattern` diakhiri `*`, mengambil prefix sebelum `*` dan mengecek `str_starts_with($uri, $prefix)`; jika cocok, mengembalikan `true`.
  5. Jika tidak ada yang cocok, mengembalikan `false`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\MiddlewareInterface`**: Kontrak middleware yang diimplementasikan.
- **`Core\Http\Request`**: Digunakan untuk membaca `method()`, `uri()`, `input('_token')`, `header()`, `wantsJson()`, dan `isJson()`.
- **`Core\Http\Response`**: Digunakan untuk mengirim respons error status `419` (baik JSON maupun HTML).
- **View / Template Form HTML**: Memanfaatkan `CsrfMiddleware::field()` atau `CsrfMiddleware::token()` agar pengiriman form maupun request AJAX memiliki token yang valid.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Keamanan kriptografis**: Token dibuat dengan `random_bytes(32)` dan dibandingkan memakai `hash_equals()` untuk mencegah *timing attack*.
- **Pengecualian terukur (`$except`)**: Jalur `api/*`, `payment/*`, `payment/webhook`, dan `checkout/*` dikecualikan agar integrasi API/webhook Midtrans tidak terhalang CSRF cookie browser.
- **Mendukung Form & SPA/AJAX**: Mendukung input form `_token` serta header `x-csrf-token` dan `x-xsrf-token`, dengan respons `419` yang menyesuaikan apakah klien meminta JSON atau HTML.
