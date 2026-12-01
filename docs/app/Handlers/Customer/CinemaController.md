# CinemaController (Customer)

- **Path Sumber**: `app/Handlers/Customer/CinemaController.php`
- **Namespace**: `App\Handlers\Customer`
- **Peran Utama**: Menyediakan endpoint API publik bagi pelanggan untuk mengambil daftar bioskop aktif, katalog film yang sedang tayang, detail film beserta jadwalnya, dan peta kursi *real-time* per jadwal.

---

## 1. Gambaran Umum & Konsep Sederhana

`Customer\CinemaController` adalah **penyedia data JSON bagi aplikasi pelanggan** (maupun konsumsi API eksternal/mobile) sebelum masuk ke tahap checkout.

Pelanggan dapat melihat cabang bioskop mana saja yang aktif, daftar film `NOW_PLAYING`, jadwal tayang aktif untuk suatu film berdasarkan `slug`-nya, serta peta denah kursi *real-time* untuk satu jadwal (`showtime`) tertentu—lengkap dengan status kursi (`AVAILABLE`, `HELD`, `BOOKED`, `SELECTED`) yang diperhitungkan berdasarkan ID user yang sedang melihat.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI Endpoint | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `cinemas(Request $request)` | `GET /api/cinemas` | Tidak ada. | Mengambil semua bioskop aktif (`Cinema::where('is_active', 1)->get()`). | `200`: `status`, `data`. |
| `movies(Request $request)` | `GET /api/movies` | Tidak ada. | Mengambil film berstatus `'NOW_PLAYING'` diurutkan `id DESC`. | `200`: `status`, `data`. |
| `movieDetail(Request $request, string $slug)` | `GET /api/movies/{slug}` | Path `slug`. | Cari film berdasarkan `slug` (`404` jika tidak ada). Query PDO seluruh `showtimes` berstatus `'ACTIVE'` untuk film tersebut (join `studios` & `cinemas`, urut `st.start_time ASC`). | `200`: `status`, `movie`, `showtimes`. |
| `seats(Request $request, string $id)` | `GET /api/showtimes/{id}/seats` | Path `id` (Showtime ID); opsional user login. | Ambil `userId` dari `$request->user()` (atau `null` jika tamu). Panggil `$this->bookingService->getShowtimeSeatLayout($showtimeId, $userId > 0 ? $userId : null)`. Tangkap error dan kembalikan `404` jika jadwal tidak ditemukan. | `200`: `status`, `data` (layout kursi real-time); `404` jika gagal. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Services**: `App\Services\BookingService` (`getShowtimeSeatLayout()`)
- **Models**:
  - `App\Models\Cinema`
  - `App\Models\Movie`
  - `App\Models\Showtime` (di-import pada file)
- **Database & HTTP Core**: `Core\Database\Connection` (PDO untuk `movieDetail`), `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`.
- **Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Peta Kursi Kontekstual per User**: Pada `seats()`, jika user login, `userId` diteruskan ke `BookingService::getShowtimeSeatLayout()` agar kursi yang sedang di-hold oleh dirinya sendiri dapat dibedakan dari kursi yang di-hold oleh pengguna lain.
2. **Hanya Menampilkan Data Siap Tayang**: Daftar bioskop difilter `is_active = 1`, katalog film difilter `NOW_PLAYING`, dan jadwal difilter `ACTIVE` agar pelanggan tidak melihat entitas arsip atau non-aktif.
3. **Clean Error Response**: Ketidaksesuaian slug film atau ID jadwal tayang langsung ditangani dengan status `404` dan pesan JSON yang jelas.
