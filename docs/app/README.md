# Indeks Dokumentasi Application Layer (`app/`)

Direktori `app/` berisi seluruh logika bisnis **Nexus Cinema**: pengendali HTTP (*Handlers*), penjaga rute (*Middlewares*), validasi form (*Requests*), entitas database (*Models*), layanan inti (*Services*), dan spesifikasi *OpenAPI/Swagger*.

---

## Ringkasan Sub-Modul `app/`

| Sub-Modul | Jumlah File Kode | Indeks / Daftar File | Fokus Utama |
| --- | --- | --- | --- |
| **Handlers** | 24 | [Handlers/README.md](./Handlers/README.md) | Menangani request halaman web & API (Admin, Auth, Customer, Kiosk, Webhook, Docs, Swagger) |
| **Models** | 15 | [Models/README.md](./Models/README.md) | Representasi tabel database (User, Movie, Cinema, Studio, Showtime, Seat, Order, Ticket, Payment, dll.) |
| **Services** | 5 | Lihat daftar di bawah | Logika transaksi berat: Seat Locking, State Machine, Midtrans, Kriptografi QR, & Cetak PDF |
| **Middlewares** | 6 | Lihat daftar di bawah | Penjaga request: Session, CSRF, Auth, Guest, Admin, & Role |
| **Requests** | 8 | Lihat daftar di bawah | FormRequest validasi input registrasi, login, checkout, profil, & password |
| **OpenApi** | 2 | Lihat daftar di bawah | Skema & atribut anotasi OpenAPI 3.0 untuk Swagger UI |

---

## Daftar File: Services (`app/Services/`)
- [BookingService.md](./Services/BookingService.md) — Pembuatan order, penguncian kursi (*pessimistic lock* + hold 10 menit), & pembersihan kedaluwarsa
- [MidtransService.md](./Services/MidtransService.md) — Integrasi Midtrans Core API / Snap (QRIS, BCA VA, BRI VA) & mode simulasi (Mock)
- [OrderStateMachine.md](./Services/OrderStateMachine.md) — Transisi status order (`UNPAID` -> `PAID` / `EXPIRED` / `CANCELLED`), penerbitan tiket QR, & audit log idempoten
- [TicketQrCryptoService.md](./Services/TicketQrCryptoService.md) — Enkripsi/dekripsi payload QR E-Tiket dengan AES-256-GCM + tanda tangan HMAC
- [TicketPdfService.md](./Services/TicketPdfService.md) — Generasi PDF tiket termal 80×125 mm berbasis Dompdf untuk Kiosk

## Daftar File: Middlewares (`app/Middlewares/`)
- [SessionMiddleware.md](./Middlewares/SessionMiddleware.md) — Inisialisasi sesi & injeksi user aktif ke request
- [CsrfMiddleware.md](./Middlewares/CsrfMiddleware.md) — Perlindungan CSRF token untuk mutasi form & API web
- [AuthMiddleware.md](./Middlewares/AuthMiddleware.md) — Memastikan pengguna sudah login
- [GuestMiddleware.md](./Middlewares/GuestMiddleware.md) — Membatasi halaman login/register khusus tamu yang belum login
- [AdminMiddleware.md](./Middlewares/AdminMiddleware.md) — Membatasi akses panel & API khusus Administrator
- [RoleMiddleware.md](./Middlewares/RoleMiddleware.md) — Pemeriksaan hak akses berbasis role dinamis

## Daftar File: Requests (`app/Requests/`)
- [RegisterRequest.md](./Requests/RegisterRequest.md) — Validasi pendaftaran akun baru
- [LoginRequest.md](./Requests/LoginRequest.md) — Validasi kredensial login
- [ForgotPasswordRequest.md](./Requests/ForgotPasswordRequest.md) — Validasi permintaan reset password
- [ResetPasswordRequest.md](./Requests/ResetPasswordRequest.md) — Validasi token & password baru
- [VerifyEmailRequest.md](./Requests/VerifyEmailRequest.md) — Validasi token verifikasi email
- [UpdateProfileRequest.md](./Requests/UpdateProfileRequest.md) — Validasi pembaruan profil & upload avatar
- [ChangePasswordRequest.md](./Requests/ChangePasswordRequest.md) — Validasi ubah password saat ini ke password baru
- [CheckoutRequest.md](./Requests/CheckoutRequest.md) — Validasi pemilihan jadwal, daftar `seat_ids`, data pemesan, & metode bayar

## Daftar File: OpenApi (`app/OpenApi/`)
- [OpenApiSpec.md](./OpenApi/OpenApiSpec.md) — Informasi dasar, server, skema keamanan & tag OpenAPI 3.0
- [Endpoints/ApiEndpoints.md](./OpenApi/Endpoints/ApiEndpoints.md) — Anotasi endpoint RESTful API untuk scanner Swagger
