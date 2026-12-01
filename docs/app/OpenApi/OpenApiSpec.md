# OpenApiSpec

- **Path Sumber**: `app/OpenApi/OpenApiSpec.php`
- **Namespace**: `App\OpenApi`
- **Peran Utama**: File definisi metadata root OpenAPI 3.0 (Swagger UI) untuk Nexus Framework API, mencakup informasi aplikasi, daftar server, kategori tag endpoint, dan skema autentikasi `BearerAuth`.

---

## 1. Gambaran Umum & Konsep Sederhana

`OpenApiSpec` bisa diibaratkan sebagai **sampul depan dan daftar isi resmi buku panduan API (Swagger UI)**. Class ini sengaja memiliki tubuh class kosong karena seluruh isinya berbentuk **PHP Attributes (`#[OA\...]`)** yang dipindai oleh generator OpenAPI (`swagger-php`) untuk menyusun spesifikasi API interaktif.

Di sinilah nama API, versi, alamat server (lokal maupun Cloudflare Tunnel), pengelompokan modul (*Tags*), serta cara memasukkan token Bearer di tombol *Authorize* pada Swagger UI dideklarasikan secara terpusat.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `OpenApiSpec` **tidak memiliki properti, konstanta, maupun method**. Seluruh konfigurasi didefinisikan melalui atribut `OpenApi\Attributes` (`OA`) pada deklarasi class:

### Metadata `#[OA\Info]`

| Atribut | Nilai |
| :--- | :--- |
| `title` | `'Nexus Framework API'` |
| `version` | `'1.0.0'` |
| `description` | `'Dokumentasi interaktif OpenAPI 3.0 / Swagger UI untuk RESTful API Nexus MVC Framework.'` |

### Daftar Server `#[OA\Server]`

| URL | Deskripsi |
| :--- | :--- |
| `'/'` | `'Local Environment (Current Host)'` |
| `'https://persons-copies-intelligent-freelance.trycloudflare.com'` | `'Cloudflare Tunnel (Testing Server)'` |

### Daftar Tag `#[OA\Tag]`

| Nama Tag | Deskripsi |
| :--- | :--- |
| `'Authentication & Accounts'` | Sistem autentikasi: Register, Login, Logout, Forgot Password, Reset Password, & Email Verification |
| `'User Profile & Settings'` | Pengelolaan profil pengguna, upload avatar, dan ganti password akun |
| `'Transactions & Checkout'` | Pessimistic locking, Canonical sorting anti-deadlock, dan Midtrans Snap token |
| `'Seats & Real-Time Engine'` | Denah kursi real-time, status dinamis (Available, Held, Booked), dan Lazy Expiry |
| `'Cinema & Movies'` | Katalog film, sinopsis, poster, dan slot jadwal tayang bioskop |
| `'Payment & Webhook Engine'` | Webhook Midtrans idempoten, verifikasi kriptografi SHA-512, dan penerbitan tiket |
| `'General'` | System health, heartbeat & framework metadata endpoints |

### Skema Keamanan `#[OA\SecurityScheme]`

| Properti | Nilai |
| :--- | :--- |
| `securityScheme` | `'BearerAuth'` |
| `type` | `'http'` |
| `name` | `'Authorization'` |
| `in` | `'header'` |
| `scheme` | `'bearer'` |
| `bearerFormat` | `'API Token'` |
| `description` | `'Masukkan API Token yang didapatkan setelah login (contoh: Bearer e2b10a9f...)'` |

---

## 3. Daftar Method & Alur Kerja

Class `OpenApiSpec` **tidak memiliki method sama sekali** (tubuh class kosong `{}`). Fungsinya murni sebagai wadah dekorator atribut OpenAPI tingkat global.

---

## 4. Interaksi dengan Komponen Lain

- **`OpenApi\Attributes` (`swagger-php`)**: Library yang membaca atribut PHP 8+ pada class ini saat menghasilkan dokumen JSON/YAML OpenAPI.
- **`App\OpenApi\Endpoints\ApiEndpoints` & Controller API lain**: Endpoint-endpoint API mengacu pada tag (`tags`) dan skema keamanan (`BearerAuth`) yang sudah didefinisikan di `OpenApiSpec`.
- **Swagger UI**: Menampilkan informasi judul, pilihan server, pengelompokan tag, dan tombol otorisasi Bearer Token berdasarkan file ini.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Berbasis PHP 8 Attributes**: Spesifikasi OpenAPI ditulis langsung dengan atribut `#[OA\...]` yang bersih tanpa komentar anotasi docblock lama.
- **Pengelompokan 7 Domain Tag**: Mengorganisasi dokumentasi mulai dari `General`, `Authentication & Accounts`, `Cinema & Movies`, `Seats & Real-Time Engine`, `Transactions & Checkout`, `Payment & Webhook Engine`, hingga `User Profile & Settings`.
- **Siap Uji via Swagger UI**: Sudah menyertakan `BearerAuth` dan 2 target server (host lokal `/` serta URL Cloudflare Tunnel untuk testing).
