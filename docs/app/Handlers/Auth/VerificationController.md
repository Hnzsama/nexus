# VerificationController

- **Path Sumber**: `app/Handlers/Auth/VerificationController.php`
- **Namespace**: `App\Handlers\Auth`
- **Peran Utama**: Menangani verifikasi kepemilikan alamat email melalui kode token 6 digit serta fitur pengiriman ulang (*resend*) kode verifikasi.

---

## 1. Gambaran Umum & Konsep Sederhana

`VerificationController` bertugas memastikan **email yang didaftarkan pengguna benar-benar aktif dan valid**.

Pengguna dapat mengirimkan kode verifikasi 6 digit yang diterima saat registrasi untuk menandai akunnya sebagai terverifikasi (`markEmailAsVerified()`). Jika kode belum diterima atau hilang, pengguna bisa meminta kode verifikasi baru selama akun tersebut belum terverifikasi sebelumnya.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI Endpoint | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `verifyEmail(Request $request)` | `POST /api/auth/verify-email` | `token` (wajib, dari input body atau query), `email` (opsional, dari input body atau query). | Jika `token` kosong, return `422`. Query `User::where('verification_token', $token)`; jika `email` disertakan, tambahkan filter `where('email', $email)`. Jika user tidak ditemukan, return `400`. Panggil `$user->markEmailAsVerified()`. | `200`: `status`, `message`, `user` (`toSafeArray()`); `400` jika token tidak valid; `422` jika token kosong. |
| `resendVerification(Request $request)` | `POST /api/auth/resend-verification` | `email` (wajib). | Jika `email` kosong, return `422`. Cari `User::where('email', $email)->first()` (`404` jika tidak ditemukan). Cek `$user->isEmailVerified()`; jika sudah terverifikasi, return `400`. Generate token baru 6 digit (`random_int(100000, 999999)`), simpan ke `verification_token`. | `200`: `status`, `message`, `verification_token`; `400` jika sudah terverifikasi; `404` jika email tidak ada. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\User` (memanfaatkan method `markEmailAsVerified()` dan `isEmailVerified()`)
- **HTTP & Metadata**: `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`
- **Services / Requests**: Tidak menggunakan Service atau FormRequest terpisah.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Fleksibilitas Input Token**: `verifyEmail()` membaca `token` dan `email` baik dari request body (`$request->input`) maupun query string (`$request->query`), sehingga kompatibel untuk form API maupun klik tautan verifikasi.
2. **Pencegahan Resend Berlebihan pada Akun Terverifikasi**: `resendVerification()` mengecek `$user->isEmailVerified()` terlebih dahulu agar akun yang sudah terverifikasi tidak perlu membuat token baru lagi.
3. **Enkapsulasi Logika di Model `User`**: Perubahan status verifikasi dan pengecekannya didelegasikan ke method model (`markEmailAsVerified()` dan `isEmailVerified()`), menjaga kode controller tetap bersih.
