# Dokumentasi Handler Aplikasi (`app/Handlers/`)

Direktori ini berisi dokumentasi lengkap untuk seluruh **24 file Handler/Controller** di dalam `app/Handlers/`. Setiap dokumen disusun berdasarkan pembacaan langsung kode sumber dengan struktur seragam yang mudah dipresentasikan: gambaran umum, daftar endpoint/method beserta alur logika, ketergantungan (*dependencies*), dan poin penting (*talking points*).

---

## Indeks Handler per Kategori

### 1. Root Handlers (`App\Handlers`)
Handler inti dan fitur umum lintas peran (base controller, beranda, dokumentasi, kiosk self-service, webhook pembayaran, dan profil API).

| Handler | Path Sumber | Peran Ringkas | Dokumentasi |
| :--- | :--- | :--- | :--- |
| `Controller` | `app/Handlers/Controller.php` | Base controller abstrak seluruh handler aplikasi. | [Controller.md](Controller.md) |
| `DocsHandler` | `app/Handlers/DocsHandler.php` | Portal dokumentasi Markdown SPA & tracker progres jobdesk tim berbasis JSON. | [DocsHandler.md](DocsHandler.md) |
| `HomeHandler` | `app/Handlers/HomeHandler.php` | Halaman beranda utama Nexus Cinema (bioskop, film `NOW_PLAYING`, jadwal, statistik studio). | [HomeHandler.md](HomeHandler.md) |
| `KioskController` | `app/Handlers/KioskController.php` | Simulasi Kiosk Self-Service: scan QR terenkripsi, check-in tiket, dan cetak PDF tiket fisik. | [KioskController.md](KioskController.md) |
| `PaymentWebhookController` | `app/Handlers/PaymentWebhookController.php` | Penerima webhook Midtrans dengan verifikasi SHA-512 dan transisi order idempoten. | [PaymentWebhookController.md](PaymentWebhookController.md) |
| `ProfileController` | `app/Handlers/ProfileController.php` | API profil pengguna, upload avatar ke `Storage` public, dan ganti password. | [ProfileController.md](ProfileController.md) |

---

### 2. Admin Handlers (`App\Handlers\Admin`)
Handler untuk dashboard Backoffice Administrator serta API manajemen data master dan pelaporan transaksi.

| Handler | Path Sumber | Peran Ringkas | Dokumentasi |
| :--- | :--- | :--- | :--- |
| `AdminPageController` | `app/Handlers/Admin/AdminPageController.php` | Penyaji seluruh section dashboard admin (overview, orders, movies, showtimes, cinemas, studios, users). | [Admin/AdminPageController.md](Admin/AdminPageController.md) |
| `CinemaController` | `app/Handlers/Admin/CinemaController.php` | API CRUD data master cabang bioskop. | [Admin/CinemaController.md](Admin/CinemaController.md) |
| `MovieController` | `app/Handlers/Admin/MovieController.php` | API CRUD katalog film serta upload & konversi poster ke format WebP. | [Admin/MovieController.md](Admin/MovieController.md) |
| `OrderController` | `app/Handlers/Admin/OrderController.php` | API laporan transaksi pesanan tiket (filter status) dan total pendapatan `PAID`. | [Admin/OrderController.md](Admin/OrderController.md) |
| `ShowtimeController` | `app/Handlers/Admin/ShowtimeController.php` | API daftar, pembuatan, dan penghapusan slot jadwal tayang film. | [Admin/ShowtimeController.md](Admin/ShowtimeController.md) |
| `StudioController` | `app/Handlers/Admin/StudioController.php` | API CRUD data master studio dengan validasi tipe dan proteksi jadwal aktif. | [Admin/StudioController.md](Admin/StudioController.md) |
| `UserController` | `app/Handlers/Admin/UserController.php` | API CRUD pengguna (`admin`/`customer`) dengan proteksi self-delete dan riwayat transaksi. | [Admin/UserController.md](Admin/UserController.md) |

---

### 3. Auth Handlers (`App\Handlers\Auth`)
Handler untuk halaman web autentikasi dan API pendaftaran, login/logout, verifikasi email, serta pemulihan kata sandi.

| Handler | Path Sumber | Peran Ringkas | Dokumentasi |
| :--- | :--- | :--- | :--- |
| `AuthPageController` | `app/Handlers/Auth/AuthPageController.php` | Penyaji halaman web Login, Register, Forgot Password, Reset Password, dan Profil. | [Auth/AuthPageController.md](Auth/AuthPageController.md) |
| `ForgotPasswordController` | `app/Handlers/Auth/ForgotPasswordController.php` | API penerbitan token reset password 6 digit (berlaku 15 menit). | [Auth/ForgotPasswordController.md](Auth/ForgotPasswordController.md) |
| `LoginController` | `app/Handlers/Auth/LoginController.php` | API login (API Bearer Token + PHP Session) dan logout pengguna. | [Auth/LoginController.md](Auth/LoginController.md) |
| `RegisterController` | `app/Handlers/Auth/RegisterController.php` | API registrasi akun `customer`, pembuatan token verifikasi email, dan auto-login. | [Auth/RegisterController.md](Auth/RegisterController.md) |
| `ResetPasswordController` | `app/Handlers/Auth/ResetPasswordController.php` | API validasi token reset password, pembaruan hash password, dan pencabutan token API. | [Auth/ResetPasswordController.md](Auth/ResetPasswordController.md) |
| `VerificationController` | `app/Handlers/Auth/VerificationController.php` | API verifikasi kepemilikan email dan pengiriman ulang kode verifikasi 6 digit. | [Auth/VerificationController.md](Auth/VerificationController.md) |

---

### 4. Customer Handlers (`App\Handlers\Customer`)
Handler untuk pengalaman pelanggan menjelajah film & kursi, melakukan checkout transaksi Midtrans, hingga melihat e-tiket.

| Handler | Path Sumber | Peran Ringkas | Dokumentasi |
| :--- | :--- | :--- | :--- |
| `CheckoutController` | `app/Handlers/Customer/CheckoutController.php` | API checkout atomik, detail order, sinkronisasi status Midtrans, dan ganti metode bayar. | [Customer/CheckoutController.md](Customer/CheckoutController.md) |
| `CinemaController` | `app/Handlers/Customer/CinemaController.php` | API daftar bioskop aktif, katalog film, jadwal film, dan peta kursi real-time. | [Customer/CinemaController.md](Customer/CinemaController.md) |
| `CinemaPageController` | `app/Handlers/Customer/CinemaPageController.php` | Penyaji halaman web katalog, detail jadwal, denah kursi interaktif, detail order, tiket saya, & mock sandbox. | [Customer/CinemaPageController.md](Customer/CinemaPageController.md) |
| `TicketController` | `app/Handlers/Customer/TicketController.php` | API riwayat e-tiket digital berstatus `PAID` milik pengguna yang sedang login. | [Customer/TicketController.md](Customer/TicketController.md) |

---

### 5. Swagger Handler (`App\Handlers\Swagger`)
Handler dokumentasi API interaktif berbasis OpenAPI 3.0.

| Handler | Path Sumber | Peran Ringkas | Dokumentasi |
| :--- | :--- | :--- | :--- |
| `SwaggerController` | `app/Handlers/Swagger/SwaggerController.php` | Penyaji Swagger UI, Scalar API Studio, dan generator spesifikasi OpenAPI 3.0 JSON dinamis. | [Swagger/SwaggerController.md](Swagger/SwaggerController.md) |
