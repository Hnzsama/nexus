# `Core\Validation\ValidationException`

- **Path Sumber**: `core/Validation/ValidationException.php`
- **Namespace / Jenis**: `Core\Validation` / Class (`ValidationException extends Exception`)
- **Peran Utama**: Exception khusus kegagalan validasi yang secara otomatis membangun `Response` HTTP 422 JSON untuk request API/AJAX, atau menyimpan error dan input lama ke session lalu melakukan redirect kembali untuk request web/Turbo SPA.

---

## 1. Gambaran Umum & Konsep Sederhana

Saat formulir yang dikirim pengguna gagal divalidasi (misalnya email kosong atau password terlalu pendek), aplikasi tidak perlu menulis logika `if ($validator->fails()) { return ... }` yang sama berulang-ulang di setiap controller.

Cukup lempar `ValidationException`, lalu `Core\App::handle()` akan menangkapnya dan memanggil `$e->getResponse($request)`. Exception ini cerdas membedakan jenis pengirimnya:
- Jika pengirimnya **klien API/JSON** (dan bukan navigasi SPA internal), ia membalas **JSON HTTP 422** lengkap dengan daftar `errors`.
- Jika pengirimnya **form web biasa atau Turbo SPA**, ia menyimpan `$_SESSION['_errors']` serta `$_SESSION['_old']` (tanpa password dan token CSRF!), lalu me-redirect pengguna kembali ke halaman formulir.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti / Session Key | Tipe | Fungsi |
| :--- | :--- | :--- |
| `$validator` | `protected Validator` | Instance `Validator` yang memicu exception (promoted property). |
| `$redirectTo` | `protected ?string` | URL tujuan redirect kustom jika tidak ingin kembali ke `referer` (promoted property). |
| HTTP Status Code | `422` | Kode exception default pada `parent::__construct($firstMessage, 422)` dan status response JSON. |
| Header `'x-nexus-spa'` | Request header | Penanda navigasi Turbo SPA agar diperlakukan sebagai redirect web alih-alih API JSON murni. |
| `$_SESSION['_errors']` | Session array | Menyimpan seluruh pesan error validasi untuk ditampilkan oleh `error()` / `errors()` / `has_error()`. |
| `$_SESSION['_old']` | Session array | Menyimpan input lama (kecuali `password`, `password_confirmation`, `_token`) untuk helper `old()`. |

---

## 3. Method / Fungsi Utama

### `__construct(protected Validator $validator, protected ?string $redirectTo = null)`
- **Fungsi**: Mengambil pesan error pertama dari `$validator->first()` (fallback `'Validasi input data gagal.'`) dan meneruskannya ke `Exception::__construct()` dengan kode `422`.

### `public function validator(): Validator`
- **Fungsi**: Mengembalikan instance `Validator` terkait.

### `public function errors(): array`
- **Fungsi**: Mengembalikan seluruh array error dari `$this->validator->errors()`.

### `public function getResponse(?Request $request = null): Response`
- **Fungsi**: Menghasilkan `Core\Http\Response` yang tepat sesuai tipe request.
- **Alur logika**:
  1. Jika `$request` `null`, menangkap request saat ini via `Request::capture()`.
  2. Mengecek `$isSpa = (bool) $request->header('x-nexus-spa')`.
  3. **Cabang API JSON**: Jika `!$isSpa && ($request->wantsJson() || $request->isJson())`, mengembalikan `Response::json(['status' => 'error', 'message' => 'Data formulir yang diberikan tidak valid.', 'errors' => $this->errors()], 422)`.
  4. **Cabang Web / Turbo SPA**:
     - Memulai session jika `session_status() === PHP_SESSION_NONE && !headers_sent()`.
     - Mengisi `$_SESSION['_errors'] = $this->errors()`.
     - Mengambil `$oldInput = $request->input()`, menghapus `'password'`, `'password_confirmation'`, dan `'_token'`, lalu menyimpan ke `$_SESSION['_old']`.
     - Memanggil `session_write_close()` agar data session pasti tertulis ke disk sebelum redirect dikirim.
     - Menentukan `$targetUrl = $this->redirectTo ?? $request->header('referer') ?: $request->uri() ?: '/'` dan mengembalikan `Response::redirect($targetUrl)`.

---

## 4. Alur Penggunaan & Interaksi

1. `FormRequest` atau controller menjalankan validasi dengan `Validator` dan melempar `new ValidationException($validator)` jika gagal.
2. `Core\App::handle()` memiliki blok `catch (\Core\Validation\ValidationException $e)` khusus yang langsung mengembalikan `$e->getResponse($request)`.
3. Pada request web, setelah redirect, view memanggil helper `error('field')`, `has_error('field')`, dan `old('field')` dari `core/helpers.php` untuk menampilkan pesan kesalahan dan mempertahankan isian pengguna.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Keamanan Input Lama**: Secara otomatis membuang `password`, `password_confirmation`, dan `_token` sebelum menyimpan `$_SESSION['_old']` agar kredensial tidak pernah tersimpan di flash session.
- **Dukungan Turbo SPA (`x-nexus-spa`)**: Tidak salah mengembalikan JSON mentah saat form dikirim lewat navigasi SPA internal.
- **Anti Race-Condition Session**: Memanggil `session_write_close()` sebelum `Response::redirect()` untuk memastikan error validasi tidak hilang saat browser langsung memuat ulang halaman tujuan.
