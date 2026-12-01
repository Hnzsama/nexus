# `config/swagger.php`

- **Path Sumber**: `config/swagger.php`
- **Namespace / Jenis**: File Konfigurasi PHP (`return array`)
- **Peran Utama**: Menyimpan metadata OpenAPI 3.0, daftar direktori yang dipindai untuk anotasi Swagger, dan lokasi file output `openapi.json`.

---

## 1. Gambaran Umum & Konsep Sederhana

File `config/swagger.php` adalah pusat pengaturan untuk pembuatan dokumentasi API otomatis (OpenAPI/Swagger) di Nexus Framework (yang menggunakan paket `zircote/swagger-php` di `composer.json`).

Daripada menulis dokumentasi API secara manual dan terpisah dari kode, developer cukup memberi anotasi OpenAPI di folder `app/OpenApi` atau `app/Handlers`, lalu konfigurasi ini menentukan judul API, versi, folder sumber yang dipindai, serta lokasi file JSON hasil generate (`public/openapi.json`).

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Key Konfigurasi | Tipe | Default / Nilai | Fungsi |
| :--- | :--- | :--- | :--- |
| `title` | `string` | `env('SWAGGER_TITLE', 'Nexus Framework API')` | Judul dokumentasi API pada spesifikasi OpenAPI. |
| `version` | `string` | `env('SWAGGER_VERSION', '1.0.0')` | Versi API yang ditampilkan pada dokumen OpenAPI. |
| `description` | `string` | `env('SWAGGER_DESCRIPTION', 'Dokumentasi interaktif OpenAPI 3.0 untuk Nexus MVC Framework')` | Deskripsi ringkas API di halaman dokumentasi. |
| `scan_paths` | `array<int, string>` | `[base_path('app/OpenApi'), base_path('app/Handlers')]` | Daftar direktori kode PHP yang dipindai untuk atribut/anotasi OpenAPI. |
| `output_file` | `string` | `public_path('openapi.json')` | Path tujuan penyimpanan file spesifikasi JSON hasil generate. |

---

## 3. Method / Fungsi Utama

File ini merupakan file konfigurasi statis yang mengembalikan array (`declare(strict_types=1);`) tanpa mendefinisikan method atau fungsi khusus.

Helper yang digunakan:
- `env(string $key, mixed $default = null)`: Mengambil nilai `SWAGGER_TITLE`, `SWAGGER_VERSION`, dan `SWAGGER_DESCRIPTION` jika diatur di environment.
- `base_path(string $path = '')`: Membentuk path absolut ke `app/OpenApi` dan `app/Handlers`.
- `public_path(string $path = '')`: Membentuk path absolut ke `openapi.json` di direktori public (mendukung mode standar maupun mode deployment aaPanel/custom `PUBLIC_PATH`).

---

## 4. Alur Penggunaan & Interaksi

1. Generator dokumentasi OpenAPI membaca konfigurasi dari `config/swagger.php`.
2. Direktori di `scan_paths` (`app/OpenApi` dan `app/Handlers`) dipindai untuk mengekstrak spesifikasi endpoint, skema, dan informasi API.
3. Informasi `title`, `version`, dan `description` disematkan ke metadata OpenAPI.
4. Hasil akhirnya ditulis ke path `output_file` (`public_path('openapi.json')`) agar dapat disajikan secara publik ke antarmuka Swagger UI.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Dokumentasi Dekat dengan Kode**: Pemindaian diarahkan langsung ke `app/OpenApi` dan `app/Handlers`, sehingga dokumentasi API tetap sinkron dengan implementasi handler.
- **Fleksibel via Environment**: Judul, versi, dan deskripsi bisa disesuaikan per environment melalui `SWAGGER_TITLE`, `SWAGGER_VERSION`, dan `SWAGGER_DESCRIPTION`.
- **Mendukung Multi-Deployment**: Karena `output_file` memakai `public_path('openapi.json')`, lokasi file output otomatis menyesuaikan struktur folder standar maupun aaPanel.
