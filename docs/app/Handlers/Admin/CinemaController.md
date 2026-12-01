# CinemaController (Admin)

- **Path Sumber**: `app/Handlers/Admin/CinemaController.php`
- **Namespace**: `App\Handlers\Admin`
- **Peran Utama**: Mengelola operasi CRUD (lihat, tambah, ubah, hapus) data master cabang bioskop melalui API untuk Administrator.

---

## 1. Gambaran Umum & Konsep Sederhana

`Admin\CinemaController` adalah **API pengelola daftar cabang bioskop** di sisi backoffice.

Administrator dapat melihat seluruh cabang bioskop (baik yang aktif maupun non-aktif), mendaftarkan cabang baru dengan kode unik (otomatis diubah ke huruf kapital), memperbarui informasi nama/kota/alamat/status aktif, maupun menghapus cabang bioskop.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI Endpoint | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | `GET /api/admin/cinemas` | Tidak ada. | Mengambil seluruh record via `Cinema::all()`. | `200`: `status`, `data` (array bioskop). |
| `store(Request $request)` | `POST /api/admin/cinemas` | `code`, `name`, `city`, `address`, `is_active` (opsional, default `1`). | Trim input wajib (`code`, `name`, `city`, `address`). Jika ada yang kosong, return `422`. Simpan model `Cinema` dengan `code` dikonversi ke `strtoupper()`. | `201`: `status`, `message`, `data` (`Cinema`). |
| `update(Request $request, string $id)` | `PUT /api/admin/cinemas/{id}` | Path `id`; body opsional: `name`, `city`, `address`, `is_active`. | Cari `Cinema::find((int) $id)`. Jika tidak ditemukan, return `404`. Perbarui hanya field yang dikirim (`$request->has(...)`) lalu `save()`. | `200`: `status`, `message`, `data` (`Cinema`); `404` jika tidak ditemukan. |
| `destroy(Request $request, string $id)` | `DELETE /api/admin/cinemas/{id}` | Path `id`. | Cari `Cinema::find((int) $id)`. Jika tidak ditemukan, return `404`. Hapus via `$cinema->delete()`. | `200`: `status`, `message`; `404` jika tidak ditemukan. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\Cinema`
- **HTTP & Metadata**: `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`.
- **Services / Requests**: Tidak menggunakan Service atau FormRequest terpisah (validasi dilakukan inline di controller).

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Standarisasi Kode Cabang**: Saat membuat bioskop baru, `code` otomatis dinormalisasi ke huruf besar (`strtoupper`) agar seragam (contoh: `CGV-CP`).
2. **Partial Update yang Fleksibel**: Method `update()` mengecek `$request->has(...)` per field sehingga admin bisa mengubah satu atribut saja (misalnya menonaktifkan `is_active = 0`) tanpa harus mengirim ulang semua field.
3. **Dokumentasi OpenAPI Lengkap**: Seluruh endpoint CRUD sudah dilengkapi anotasi `#[OA\...]` dengan tag `Admin & Backoffice` dan skema keamanan `BearerAuth`.
