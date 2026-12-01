# AuthPageController

- **Path Sumber**: `app/Handlers/Auth/AuthPageController.php`
- **Namespace**: `App\Handlers\Auth`
- **Peran Utama**: Menyajikan halaman antarmuka web (HTML View) untuk alur autentikasi dan halaman profil pengguna.

---

## 1. Gambaran Umum & Konsep Sederhana

`AuthPageController` adalah **penyaji halaman antarmuka (UI) untuk urusan akun pengguna**, sedangkan proses API-nya (submit form login, register, lupa password, reset password, dan update profil) ditangani oleh controller API masing-masing.

Controller ini menampilkan halaman login, registrasi, lupa kata sandi, reset kata sandi, serta halaman profil pengguna. Khusus untuk halaman profil, controller memastikan pengguna sudah login; jika belum, pengguna otomatis diarahkan ke halaman login.

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Aksi | Input | Alur Logika | Output (View / Redirect) |
| :--- | :--- | :--- | :--- | :--- |
| `showLogin(Request $request)` | Menampilkan halaman Login. | Query opsional `redirect` (default `'/'`). | Mengambil `redirect` dan pesan flash (`success`, `error`). | View `pages/auth/login`. |
| `showRegister(Request $request)` | Menampilkan halaman Registrasi Customer. | Query opsional `redirect` (default `'/'`). | Meneruskan parameter `redirect` ke view. | View `pages/auth/register`. |
| `showForgotPassword(Request $request)` | Menampilkan halaman Lupa Password. | Tidak ada. | Merender form lupa password. | View `pages/auth/forgot-password`. |
| `showResetPassword(Request $request)` | Menampilkan halaman Reset Password. | Query opsional `email`, `token`. | Meneruskan `email` dan `token` dari URL ke view agar bisa otomatis mengisi form. | View `pages/auth/reset-password`. |
| `showProfile(Request $request)` | Menampilkan halaman Profil Pengguna & Keamanan Akun. | User terautentikasi (`$request->user()`). | Cek apakah user login dan ditemukan di `User::find(...)`. Jika tidak, redirect ke `route('auth.login.form')`. Menghitung total order dan order berstatus `'PAID'` milik user tersebut. | View `pages/profile/index` dengan `profile` (`$user->toSafeArray()`), `totalOrders`, dan `paidOrders`; atau redirect ke halaman login. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**:
  - `App\Models\User`
  - `App\Models\Order`
- **HTTP Core**: `Core\Http\Request`, `Core\Http\Response`
- **Services / Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Pemisahan Page Controller vs API Controller**: `AuthPageController` hanya bertanggung jawab me-render halaman HTML dan redirect, sementara aksi autentikasi berjalan lewat endpoint API (`LoginController`, `RegisterController`, dll.).
2. **Proteksi Halaman Profil**: `showProfile()` memverifikasi keberadaan user baik dari objek request maupun database sebelum menampilkan statistik order dan data profil aman (`toSafeArray()`).
3. **Mendukung Redirect & Pre-fill Parameter**: Halaman login/register membawa parameter `?redirect=...` agar pengguna bisa kembali ke halaman sebelumnya setelah login, dan halaman reset password membaca `?email=...&token=...` dari tautan email/query.
