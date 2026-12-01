# MovieController (Admin)

- **Path Sumber**: `app/Handlers/Admin/MovieController.php`
- **Namespace**: `App\Handlers\Admin`
- **Peran Utama**: Mengelola operasi CRUD katalog film serta mengunggah dan mengonversi poster film ke format WebP di `Storage` public untuk Administrator.

---

## 1. Gambaran Umum & Konsep Sederhana

`Admin\MovieController` adalah **pengendali katalog film di panel backoffice**.

Selain operasi standar untuk melihat semua film (`NOW_PLAYING`, `UPCOMING`, `ARCHIVED`), menambah film baru (lengkap dengan pembuatan slug otomatis), mengubah data film, dan menghapus film, controller ini memiliki fitur khusus `uploadPoster()` yang menerima file gambar poster, memvalidasi ukuran (maks 5 MB) serta formatnya, lalu mengonversinya di sisi server ke format ringan **WebP** menggunakan ekstensi PHP GD sebelum disimpan ke `storage/app/public/posters`.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI / Tujuan | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | `GET /api/admin/movies` — Daftar seluruh film. | Tidak ada. | Mengambil semua film via `Movie::orderBy('id', 'DESC')->get()`. | `200`: `status`, `data`. |
| `store(Request $request)` | `POST /api/admin/movies` — Tambah film baru. | `title`, `duration_minutes`, opsional: `age_rating` (`13+`), `synopsis`, `poster_url`, `trailer_url`, `status` (`NOW_PLAYING`). | Validasi `title` tidak kosong dan `duration_minutes > 0` (`422` jika gagal). Membuat `slug` dari judul + 3 digit angka acak (`random_int(100, 999)`). Simpan model `Movie`. | `201`: `status`, `message`, `data`. |
| `update(Request $request, string $id)` | `PUT /api/admin/movies/{id}` — Perbarui data film. | Path `id`; field opsional: `title`, `duration_minutes`, `age_rating`, `synopsis`, `poster_url`, `status`. | Cari `Movie::find((int) $id)` (`404` jika tidak ada). Perbarui field yang dikirim (`$request->has(...)`) dan simpan. | `200`: `status`, `message`, `data`. |
| `destroy(Request $request, string $id)` | `DELETE /api/admin/movies/{id}` — Hapus film. | Path `id`. | Cari `Movie::find((int) $id)` (`404` jika tidak ada) lalu panggil `$movie->delete()`. | `200`: `status`, `message`. |
| `uploadPoster(Request $request)` | Upload & konversi poster film ke WebP *(tanpa anotasi OpenAPI)*. | Multipart file `poster`. | Validasi file valid (`422`), ukuran maksimal 5 MB (`422`), bisa dibaca, dan MIME termasuk `image/webp`, `image/jpeg`, `image/jpg`, `image/png`, `image/gif` (`422`). Jika bukan WebP dan fungsi GD (`imagecreatefromstring`, `imagewebp`) tersedia, konversi gambar ke WebP kualitas `86` (fallback ke ekstensi asli jika gagal). Simpan ke `posters/poster-{timestamp}-{random}.{ext}` melalui `Storage::disk('public')->put(...)`. | `201`: `status`, `message`, `url` (`Storage::disk('public')->url(...)`), `path`; atau `500` jika gagal tulis. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\Movie`
- **Storage & Core**: `Core\Storage\Storage`, `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`
- **Ekstensi PHP Opsional**: GD (`imagecreatefromstring`, `imagewebp`) untuk konversi gambar ke WebP.
- **Services / Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Generator Slug Anti-Tabrakan**: Saat menambah film baru, `slug` dibentuk dari judul dengan regex alfanumerik dan ditambahkan 3 digit angka acak untuk mengurangi risiko duplikasi slug.
2. **Optimasi Poster Otomatis ke WebP**: Endpoint `uploadPoster` tidak hanya menyimpan file mentah, tetapi mengonversinya menjadi format `.webp` (kualitas 86) di server agar ukuran gambar katalog tetap ringan dan cepat dimuat.
3. **Kepatuhan Storage Facade**: File poster disimpan ke `Storage::disk('public')` dan URL publiknya langsung dihasilkan oleh `Storage::disk('public')->url($filename)`.
