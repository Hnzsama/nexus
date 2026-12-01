# StudioController (Admin)

- **Path Sumber**: `app/Handlers/Admin/StudioController.php`
- **Namespace**: `App\Handlers\Admin`
- **Peran Utama**: Mengelola operasi CRUD data master studio (ruang tayang di dalam suatu bioskop) untuk Administrator dengan validasi tipe studio, duplikasi nama, dan proteksi jadwal aktif.

---

## 1. Gambaran Umum & Konsep Sederhana

`Admin\StudioController` adalah **API manajemen ruang studio bioskop**.

Satu cabang bioskop bisa memiliki beberapa studio (misalnya Studio 1 Regular, Studio 2 IMAX, Studio 3 Premiere). Controller ini memastikan tipe studio hanya boleh dipilih dari daftar tipe resmi (`REGULAR`, `PREMIERE`, `IMAX`, `DELUXE`, `SWEETBOX`, `4DX`), mencegah nama studio kembar di cabang bioskop yang sama, dan melarang penghapusan studio jika masih ada jadwal tayang berstatus `ACTIVE` yang memakainya.

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Aksi | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | Mengambil seluruh daftar studio beserta nama & kode bioskopnya. | Tidak ada. | Query PDO `studios` join `cinemas`, diurutkan `c.name ASC, s.name ASC`. | `200`: `status`, `data`. |
| `store(Request $request)` | Menambah studio baru pada suatu bioskop. | `cinema_id` (int), `name` (string), `studio_type` (default `'REGULAR'`), `capacity` (int). | Validasi `cinema_id > 0`, `name` tidak kosong, `capacity > 0` (`422`). Cek `studio_type` masuk dalam `VALID_TYPES` (`422`). Pastikan `cinema_id` ada di `cinemas` (`404`). Cek duplikat `name` di `cinema_id` yang sama (`422`). `INSERT INTO studios` lalu ambil kembali baris lengkapnya. | `201`: `status`, `message`, `data` (row studio + info cinema). |
| `update(Request $request, string $id)` | Memperbarui data studio secara parsial. | Path `id`; body opsional: `cinema_id`, `name`, `studio_type`, `capacity`. | Cek eksistensi studio (`404`). Bangun query `UPDATE` dinamis untuk field yang dikirim: validasi `cinema_id` ada (`404`), `studio_type` valid (`422`), `capacity > 0` (`422`). Jika tidak ada field yang diubah, return `422`. Eksekusi `UPDATE` dengan `updated_at` terbaru dan kembalikan data terbaru. | `200`: `status`, `message`, `data`. |
| `destroy(Request $request, string $id)` | Menghapus studio. | Path `id`. | Cek eksistensi studio (`404`). Hitung jadwal aktif (`SELECT COUNT(*) FROM showtimes WHERE studio_id = ? AND status = 'ACTIVE'`). Jika `> 0`, tolak penghapusan (`422`). Jika aman, jalankan `DELETE FROM studios WHERE id = ?`. | `200`: `status`, `message`; `422` jika masih dipakai jadwal aktif. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO langsung), `Core\Http\Request`, `Core\Http\Response`.
- **Services / Models / Requests**: Tidak menggunakan Service, Model ORM, FormRequest, maupun anotasi OpenAPI.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Whitelist Tipe Studio**: Konstanta `VALID_TYPES` membatasi tipe studio hanya ke `REGULAR`, `PREMIERE`, `IMAX`, `DELUXE`, `SWEETBOX`, dan `4DX`.
2. **Integritas Data & Pencegahan Duplikasi**: Sebelum menyimpan studio baru, sistem mengecek apakah cabang bioskop tujuan ada dan memastikan tidak ada dua studio bernama sama di cabang yang sama.
3. **Referential Safety saat Hapus**: Studio tidak dapat dihapus begitu saja apabila masih memiliki jadwal tayang berstatus `ACTIVE`, sehingga menghindari data jadwal atau pemesanan menjadi yatim (*orphan*).
