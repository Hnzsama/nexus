# ForgotPasswordController

- **Path Sumber**: `app/Handlers/Auth/ForgotPasswordController.php`
- **Namespace**: `App\Handlers\Auth`
- **Peran Utama**: Memproses permohonan lupa password dengan menerbitkan kode token reset 6 digit yang berlaku selama 15 menit.

---

## 1. Gambaran Umum & Konsep Sederhana

`ForgotPasswordController` menangani langkah pertama saat pengguna lupa kata sandinya.

Pengguna mengirimkan alamat email yang terdaftar. Sistem memvalidasi format permintaan lewat `ForgotPasswordRequest`, mencari akun terkait, lalu menghasilkan kode verifikasi numerik 6 digit yang hanya berlaku selama 15 menit (900 detik) dan menyimpannya ke database.

---

## 2. Daftar Endpoint / Method Handler

### `forgotPassword(ForgotPasswordRequest $request): Response`
- **OpenAPI Endpoint**: `POST /api/auth/forgot-password` (Tag: `Authentication & Accounts`)
- **Tujuan**: Membuat token reset password sementara (berlaku 15 menit) untuk akun pengguna.
- **Input**:
  - `email` (string, wajib, divalidasi oleh `ForgotPasswordRequest`).
- **Alur Logika**:
  1. Menormalisasi `email` dengan `strtolower(trim(...))`.
  2. Mencari akun lewat `User::where('email', $email)->first()`. Jika tidak ditemukan, kembalikan `404`.
  3. Menghasilkan kode acak 6 digit (`random_int(100000, 999999)`).
  4. Menetapkan waktu kedaluwarsa `$expiresAt = date('Y-m-d H:i:s', time() + 900)` (15 menit).
  5. Menyimpan `reset_password_token` dan `reset_password_expires_at` pada model `User`.
- **Output (JSON)**:
  - `200`: `status: 'success'`, `message`, `reset_token`, `expires_at`.
  - `404`: Alamat email tidak ditemukan di sistem.

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\User`
- **Requests**: `App\Requests\ForgotPasswordRequest`
- **HTTP & Metadata**: `Core\Http\Response`, `OpenApi\Attributes as OA`
- **Services**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Token OTP 6 Digit Berbatas Waktu**: Token reset menggunakan angka acak 6 digit (`random_int`) dengan masa kedaluwarsa ketat 15 menit (`+900` detik) sehingga membatasi jendela penyalahgunaan.
2. **Validasi Request Terpisah**: Validasi input email didelegasikan ke `ForgotPasswordRequest` sebelum masuk ke logic controller.
3. **Catatan Demo / Simulasi**: Saat ini `reset_token` dikembalikan langsung pada respons JSON API agar alur lupa password dapat diuji dan didemonstrasikan dengan mudah tanpa server SMTP eksternal.
