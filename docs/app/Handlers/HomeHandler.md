# HomeHandler

- **Path Sumber**: `app/Handlers/HomeHandler.php`
- **Namespace**: `App\Handlers`
- **Peran Utama**: Menampilkan halaman beranda utama (*landing page*) Nexus Cinema lengkap dengan daftar bioskop aktif, film yang sedang tayang, jadwal tayang, dan ringkasan jumlah studio.

---

## 1. Gambaran Umum & Konsep Sederhana

`HomeHandler` adalah **gerbang utama pengunjung** ketika membuka situs Nexus Cinema.

Secara sederhana, handler ini mengumpulkan semua informasi penting untuk halaman depan dalam satu kali muat: daftar cabang bioskop yang aktif, daftar film berstatus `NOW_PLAYING`, jadwal tayang berstatus `ACTIVE` (bisa difilter berdasarkan cabang bioskop tertentu), serta total jumlah studio per bioskop dan keseluruhan.

---

## 2. Daftar Endpoint / Method Handler

### `index(Request $request): Response`
- **Tujuan**: Menampilkan halaman beranda utama bioskop (`pages/welcome`).
- **Input**:
  - Query parameter opsional `cinema_id` (integer, default `0`) untuk menyaring jadwal tayang berdasarkan cabang bioskop tertentu.
- **Alur Logika**:
  1. Mengambil seluruh bioskop aktif (`Cinema::where('is_active', 1)->get()`).
  2. Mengambil film yang sedang tayang (`Movie::where('status', '=', 'NOW_PLAYING')->orderBy('id', 'DESC')->get()`).
  3. Mengambil jadwal tayang (`showtimes`) berstatus `ACTIVE` dengan melakukan `JOIN` ke tabel `studios` dan `cinemas`. Jika `cinema_id > 0`, tambahkan filter `AND c.id = ?`. Hasil diurutkan berdasarkan `st.start_time ASC`.
  4. Mengelompokkan daftar jadwal tersebut ke dalam array `$showtimesByMovie` berdasarkan `movie_id`.
  5. Menghitung jumlah studio per `cinema_id` (`SELECT cinema_id, COUNT(*) as cnt FROM studios GROUP BY cinema_id`) sekaligus menghitung `$totalStudios`.
- **Output**: Merender view `pages/welcome` dengan variabel `cinemas`, `movies`, `showtimesByMovie`, `selectedCinemaId`, `studioCountsByCinema`, `studioCount`, dan `totalShowtimes`.

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**:
  - `App\Models\Cinema`
  - `App\Models\Movie`
- **Database & HTTP Core**:
  - `Core\Database\Connection` (PDO untuk query join jadwal dan agregasi studio)
  - `Core\Http\Request`, `Core\Http\Response`
- **Services / Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Optimasi Pengelompokan Data di PHP**: Jadwal tayang diambil dalam satu query SQL terurut (`ORDER BY st.start_time ASC`), lalu dikelompokkan berdasarkan `movie_id` di memori PHP (`$showtimesByMovie`) agar view dapat langsung menampilkan jam tayang di bawah masing-masing film tanpa query berulang (*N+1 problem*).
2. **Filter Cabang Bioskop Dinamis**: Pengunjung bisa memilih cabang bioskop melalui query parameter `?cinema_id=...` menggunakan prepared statement PDO yang aman dari SQL injection.
3. **Statistik Studio Real-Time**: Handler menghitung jumlah studio per cabang dan total studio aktif secara langsung dari tabel `studios` untuk kebutuhan info pengalaman studio di beranda.
