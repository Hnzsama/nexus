# ResetPasswordController

- **Path Sumber**: `app/Handlers/Auth/ResetPasswordController.php`
- **Namespace**: `App\Handlers\Auth`
- **Peran Utama**: Memvalidasi token reset password beserta masa berlakunya, memperbarui kata sandi pengguna dengan hash baru, dan mencabut seluruh sesi token API aktif.

---

## 1. Gambaran Umum & Konsep Sederhana

`ResetPasswordController` adalah **tahap kedua (eksekusi) dari alur lupa kata sandi**.

Setelah pengguna memperoleh kode token 6 digit dari `ForgotPasswordController`, pengguna mengirimkan email, token tersebut, dan password barunya ke sini. Jika token cocok dan belum kedaluwarsa, password diperbarui, token reset langsung dihapus agar tidak bisa dipakai dua kali, dan `api_token` lama di-reset ke `null` demi keamanan.

---

## 2. Daftar Endpoint / Method Handler

### `resetPassword(ResetPasswordRequest $request): Response`
- **OpenAPI Endpoint**: `POST /api/auth/reset-password` (Tag: `Authentication & Accounts`)
- **Tujuan**: Mengganti kata sandi pengguna setelah verifikasi token reset.
- **Input**:
  - `email`, `token`, `password` (divalidasi oleh `ResetPasswordRequest`).
- **Alur Logika**:
  1. Normalisasi `email` dan `token`, lalu cari user dengan `User::where('email', $email)->first()` (`404` jika tidak ada).
  2. Validasi token: pastikan `reset_password_token` tidak kosong dan sama persis (`!==`) dengan `$token` (`400` jika tidak cocok).
  3. Validasi masa berlaku: jika `reset_password_expires_at` sudah lewat (`strtotime(...) < time()`), return `400`.
  4. Hash password baru menggunakan `password_hash($newPassword, PASSWORD_BCRYPT)`, kosongkan `reset_password_token = null`, `reset_password_expires_at = null`, serta `api_token = null`, lalu `save()`.
- **Output (JSON)**:
  - `200`: `status: 'success'`, `message`.
  - `400`: Token tidak valid atau telah kedaluwarsa.
  - `404`: Akun dengan email tersebut tidak ditemukan.

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\User`
- **Requests**: `App\Requests\ResetPasswordRequest`
- **HTTP & Metadata**: `Core\Http\Response`, `OpenApi\Attributes as OA`
- **Services**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Token Sekali Pakai (*One-Time Use*)**: Setelah password berhasil diubah, `reset_password_token` dan `reset_password_expires_at` langsung di-set `null` sehingga token tidak dapat digunakan ulang.
2. **Pencabutan Sesi API (`api_token = null`)**: Begitu password direset, semua token API sebelumnya ikut dibatalkan sehingga jika akun sempat diakses pihak lain, aksesnya otomatis terputus dan pengguna wajib login ulang dengan password baru.
3. **Pengecekan Expiry Server-Side**: Kedaluwarsa token selalu dicek terhadap waktu server (`time()`).
