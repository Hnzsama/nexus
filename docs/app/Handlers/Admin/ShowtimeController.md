# ShowtimeController (Admin)

- **Path Sumber**: `app/Handlers/Admin/ShowtimeController.php`
- **Namespace**: `App\Handlers\Admin`
- **Peran Utama**: Mengelola daftar, pembuatan, dan penghapusan slot jadwal penayangan film (`showtimes`) oleh Administrator.

---

## 1. Gambaran Umum & Konsep Sederhana

`Admin\ShowtimeController` adalah **pengendali penjadwalan film** untuk backoffice.

Melalui controller ini, admin menentukan film mana yang diputar di studio mana, jam mulai dan jam selesainya, serta harga dasar tiketnya (`base_price`). Setiap jadwal baru otomatis diberi status `'ACTIVE'`.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI Endpoint | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | `GET /api/admin/showtimes` | Tidak ada. | Menjalankan query PDO join `showtimes`, `movies`, `studios`, dan `cinemas` diurutkan `st.start_time DESC`. | `200`: `status`, `data` (daftar jadwal tayang). |
| `store(Request $request)` | `POST /api/admin/showtimes` | `movie_id` (int), `studio_id` (int), `start_time` (string), `end_time` (string), `base_price` (float). | Validasi semua parameter (`movie_id > 0`, `studio_id > 0`, `start_time` & `end_time` tidak kosong, `base_price > 0`); jika gagal return `422`. Buat model `Showtime` baru dengan `status = 'ACTIVE'` dan `save()`. | `201`: `status`, `message`, `data` (`Showtime`). |
| `destroy(Request $request, string $id)` | `DELETE /api/admin/showtimes/{id}` | Path `id`. | Cari `Showtime::find((int) $id)`. Jika tidak ada, return `404`. Hapus via `$showtime->delete()`. | `200`: `status`, `message`; `404` jika tidak ditemukan. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\Showtime`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO untuk `index`), `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`.
- **Services / Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Hybrid PDO + Active Record**: Untuk listing (`index`), controller memakai query PDO join agar nama film, studio, dan bioskop langsung tersedia; sedangkan untuk penulisan (`store`, `destroy`) menggunakan Model Active Record `Showtime`.
2. **Validasi Dasar Parameter**: Memastikan `movie_id`, `studio_id`, rentang waktu, dan `base_price` bernilai valid sebelum jadwal diaktifkan (`status = 'ACTIVE'`).
3. **Catatan Cakupan Endpoint**: Controller ini menyediakan `index`, `store`, dan `destroy` (belum memiliki method `update`).
