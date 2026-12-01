# ApiEndpoints

- **Path Sumber**: `app/OpenApi/Endpoints/ApiEndpoints.php`
- **Namespace**: `App\OpenApi\Endpoints`
- **Peran Utama**: Kelas stub/spesifikasi atribut OpenAPI untuk mendokumentasikan endpoint RESTful API dasar bawaan Nexus MVC Framework (`GET /api/ping`, `GET /api/v1/version`, dan `POST /submit`).

---

## 1. Gambaran Umum & Konsep Sederhana

`ApiEndpoints` berfungsi seperti **katalog spesifikasi untuk tiga endpoint dasar sistem**. Method-method di dalam class ini memiliki tubuh fungsi kosong (`{}`) karena tidak mengeksekusi logika bisnis saat runtime—perannya adalah menyediakan anotasi/atribut OpenAPI (`#[OA\Get]`, `#[OA\Post]`) agar Swagger UI bisa menampilkan dokumentasi lengkap beserta contoh request dan response untuk endpoint bawaan framework.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `ApiEndpoints` tidak mendefinisikan properti atau konstanta. Spesifikasi endpoint yang dideklarasikan melalui atribut OpenAPI:

| Method & Path | Tag | Ringkasan | Skema Request / Response |
| :--- | :--- | :--- | :--- |
| `GET /api/ping` | `General` | Heartbeat & Framework Status Check | Response `200`: JSON berisi `status`, `framework`, `environment`, `timestamp` (`date-time`), `client_ip` |
| `GET /api/v1/version` | `General` | Nexus API Version | Response `200`: JSON berisi `version` (contoh `'1.0.0'`) |
| `POST /submit` | `General` | Contoh POST Request Payload | RequestBody wajib JSON (`title`, `message`); Response `200`: JSON berisi `message`, `payload` |

---

## 3. Daftar Method & Alur Kerja

### `public function ping(): void`

- **Fungsi**: Menampung atribut OpenAPI `#[OA\Get]` untuk endpoint `/api/ping` (cek kesehatan sistem, runtime PHP, environment aktif, dan IP client).
- **Alur Logika**: Tubuh method kosong; hanya sebagai pembawa metadata OpenAPI.

### `public function version(): void`

- **Fungsi**: Menampung atribut OpenAPI `#[OA\Get]` untuk endpoint `/api/v1/version` (mengembalikan versi API v1 saat ini).
- **Alur Logika**: Tubuh method kosong; hanya sebagai pembawa metadata OpenAPI.

### `public function submit(): void`

- **Fungsi**: Menampung atribut OpenAPI `#[OA\Post]` untuk endpoint `/submit` (demonstrasi pengiriman payload form/JSON dengan proteksi CSRF di web browser).
- **Alur Logika**: Tubuh method kosong; hanya sebagai pembawa metadata OpenAPI.

---

## 4. Interaksi dengan Komponen Lain

- **`OpenApi\Attributes`**: Menyediakan atribut `OA\Get`, `OA\Post`, `OA\RequestBody`, `OA\Response`, `OA\JsonContent`, dan `OA\Property`.
- **`App\OpenApi\OpenApiSpec`**: Menggunakan tag `'General'` yang dideklarasikan di `OpenApiSpec`.
- **Rute Aplikasi (`routes/web.php` / `routes/api.php`)**: Dokumentasi ini berkorespondensi dengan implementasi rute aktual `/api/ping`, `/api/v1/version`, dan `/submit`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Dokumentasi terpisah dari controller runtime**: Menggunakan method stub ber-atribut `#[OA\...]` sehingga controller tetap bersih dan spesifikasi dasar framework tetap terdokumentasi di Swagger UI.
- **Mencakup 3 endpoint dasar**: Health check (`/api/ping`), versi API (`/api/v1/version`), dan contoh pengiriman payload POST (`/submit`).
