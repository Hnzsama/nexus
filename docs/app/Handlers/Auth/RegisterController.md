# RegisterController

- **Path Sumber**: `app/Handlers/Auth/RegisterController.php`
- **Namespace**: `App\Handlers\Auth`
- **Peran Utama**: Menangani pendaftaran akun pelanggan (*customer*) baru lengkap dengan hashing password, pembuatan token verifikasi email, API token, dan inisialisasi sesi login.

---

## 1. Gambaran Umum & Konsep Sederhana

`RegisterController` mengurus **alur pembuatan akun baru bagi pelanggan**.

Ketika pengguna mendaftar, controller memastikan email belum pernah dipakai sebelumnya (`409 Conflict` jika sudah ada), mengenkripsi kata sandi dengan `bcrypt`, menetapkan peran default `'customer'`, membuat kode verifikasi 6 digit dan API token acak, lalu langsung meloginkan pengguna tersebut ke dalam sesi aktif.

---

## 2. Daftar Endpoint / Method Handler

### `register(RegisterRequest $request): Response`
- **OpenAPI Endpoint**: `POST /api/auth/register` (Tag: `Authentication & Accounts`)
- **Tujuan**: Mendaftarkan akun pelanggan baru dan menerbitkan API Token serta token verifikasi email.
- **Input**:
  - `name` (string, wajib)
  - `email` (string, wajib)
  - `password` (string, wajib)
  - `phone` (string, opsional, default `''`)
  - *(Divalidasi terlebih dahulu oleh `RegisterRequest`)*
- **Alur Logika**:
  1. Normalisasi `email` (`strtolower(trim(...))`), `name`, dan `phone`.
  2. Cek duplikasi email dengan `User::where('email', $email)->first()`. Jika sudah ada, return `409`.
  3. Buat kode verifikasi 6 digit (`random_int(100000, 999999)`).
  4. Buat instance `User` baru: hash password via `password_hash($password, PASSWORD_BCRYPT)`, set `role = 'customer'`, set `verification_token`, dan buat `api_token = bin2hex(random_bytes(32))`, lalu `save()`.
  5. Mulai PHP session jika belum aktif, lalu simpan `$_SESSION['user_id']` dan `$_SESSION['user'] = $user->toSafeArray()`.
- **Output (JSON)**:
  - `201`: `status: 'success'`, `message`, `token`, `verification_token`, `user` (`toSafeArray()`).
  - `409`: Email sudah terdaftar.

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\User`
- **Requests**: `App\Requests\RegisterRequest`
- **HTTP & Metadata**: `Core\Http\Response`, `OpenApi\Attributes as OA`
- **Services**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Role Default Terkunci ke `customer`**: Registrasi publik selalu menetapkan `$user->role = 'customer'` sehingga tidak ada celah *privilege escalation* menjadi admin lewat formulir pendaftaran.
2. **Status HTTP Semantik (`409` & `201`)**: Mengembalikan `409 Conflict` bila email sudah terdaftar dan `201 Created` bila akun baru berhasil dibuat.
3. **Kriptografi Standar**: Password di-hash memakai `PASSWORD_BCRYPT` dan API token dibuat dengan `bin2hex(random_bytes(32))` (256-bit cryptographically secure random).
4. **Auto-Login Setelah Registrasi**: Pengguna langsung memperoleh sesi aktif dan `api_token` sehingga bisa langsung melanjutkan ke pemesanan tiket tanpa harus login ulang.
