# SwaggerController

- **Path Sumber**: `app/Handlers/Swagger/SwaggerController.php`
- **Namespace**: `App\Handlers\Swagger`
- **Peran Utama**: Menyajikan antarmuka dokumentasi API interaktif (Swagger UI & Scalar) dan menghasilkan spesifikasi OpenAPI 3.0 JSON secara dinamis dari atribut PHP.

---

## 1. Gambaran Umum & Konsep Sederhana

`SwaggerController` bertugas sebagai **etalase dokumentasi API interaktif** untuk seluruh endpoint backend Nexus Cinema.

Alih-alih menulis file dokumentasi API JSON/YAML secara manual yang mudah usang, controller ini memindai atribut OpenAPI (`#[OA\...]`) yang tertulis langsung di dalam kode PHP (`app/OpenApi` dan `app/Handlers`) lalu menghasilkan spesifikasi OpenAPI 3.0 secara *real-time*. Spesifikasi tersebut dapat dibaca lewat dua tampilan antarmuka modern: **Swagger UI** atau **Scalar**.

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Aksi | Input | Alur Logika | Output (View / JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | Menampilkan halaman Swagger UI interaktif. | Tidak ada. | Mengirimkan judul halaman dan URL spesifikasi (`route('swagger.json')`) ke view. | View `pages/swagger`. |
| `scalar(Request $request)` | Menampilkan halaman dokumentasi API modern Scalar. | Tidak ada. | Mengirimkan judul halaman dan URL spesifikasi (`route('swagger.json')`) ke view. | View `pages/scalar`. |
| `spec(Request $request)` | Menghasilkan dokumen OpenAPI 3.0 dalam format JSON secara dinamis. | Tidak ada. | Membaca `config/swagger.php` (default `scan_paths`: `app/OpenApi` dan `app/Handlers`), memfilter path yang eksis, lalu menjalankan `OpenApi\Generator::generate($validPaths)`. | JSON OpenAPI `200` dengan header `Access-Control-Allow-Origin: *` dan `Cache-Control: no-cache, private`; atau JSON error `500` jika generator gagal/exception. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Library Eksternal**: `OpenApi\Generator` (`swagger-php` / `zircote/swagger-php`)
- **Konfigurasi**: `config/swagger.php` (opsional, untuk daftar `scan_paths`)
- **HTTP Core**: `Core\Http\Request`, `Core\Http\Response`
- **Services / Models / Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Single Source of Truth**: Dokumentasi API selalu sinkron dengan implementasi karena di-generate langsung dari atribut PHP `#[OA\...]` di masing-masing controller.
2. **Dua Pilihan UI Dokumentasi**: Menyediakan baik Swagger UI klasik maupun Scalar Modern API Reference dengan membaca sumber JSON yang sama (`route('swagger.json')`).
3. **Konfigurasi Fleksibel & Error Handling**: Daftar folder yang dipindai dapat diatur melalui `config/swagger.php` dengan validasi path eksis, dan jika terjadi kesalahan anotasi, endpoint `spec` mengembalikan detail error (`message`, `file`, `line`) dengan status `500` untuk memudahkan debugging.
