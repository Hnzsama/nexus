# AdminPageController

- **Path Sumber**: `app/Handlers/Admin/AdminPageController.php`
- **Namespace**: `App\Handlers\Admin`
- **Peran Utama**: Menyajikan halaman dashboard Backoffice Administrator (`/admin/*`) dengan berbagai bagian (*section*) serta menyiapkan seluruh data agregasi statistik dan master data.

---

## 1. Gambaran Umum & Konsep Sederhana

`AdminPageController` adalah **pengendali tampilan halaman panel Admin**.

Alih-alih membuat template terpisah dari nol untuk setiap menu backoffice, semua menu di panel admin (Overview, Transaksi/Orders, Film, Jadwal Tayang, Bioskop, Studio, dan Pengguna) diarahkan ke satu method internal `renderSection(string $activeSection)`. Method tersebut mengumpulkan ringkasan pendapatan, statistik status order, top 5 film terlaris, performa per cabang bioskop, serta daftar data master, lalu merender view `pages/admin/index` dengan penanda section aktif.

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Section Aktif | Input | Alur Logika | Output (View) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | Halaman Overview Dashboard Admin. | Tidak ada. | Memanggil `renderSection('overview')`. | View `pages/admin/index` (`activeSection = 'overview'`). |
| `orders(Request $request)` | Halaman manajemen Transaksi/Orders. | Tidak ada. | Memanggil `renderSection('orders')`. | View `pages/admin/index` (`activeSection = 'orders'`). |
| `movies(Request $request)` | Halaman manajemen Film. | Tidak ada. | Memanggil `renderSection('movies')`. | View `pages/admin/index` (`activeSection = 'movies'`). |
| `showtimes(Request $request)` | Halaman manajemen Jadwal Tayang. | Tidak ada. | Memanggil `renderSection('showtimes')`. | View `pages/admin/index` (`activeSection = 'showtimes'`). |
| `cinemas(Request $request)` | Halaman manajemen Bioskop. | Tidak ada. | Memanggil `renderSection('cinemas')`. | View `pages/admin/index` (`activeSection = 'cinemas'`). |
| `studios(Request $request)` | Halaman manajemen Studio. | Tidak ada. | Memanggil `renderSection('studios')`. | View `pages/admin/index` (`activeSection = 'studios'`). |
| `users(Request $request)` | Halaman manajemen Pengguna. | Tidak ada. | Memanggil `renderSection('users')`. | View `pages/admin/index` (`activeSection = 'users'`). |

### Data yang Disiapkan oleh `renderSection(string $activeSection)`
1. **Data Master**: Seluruh `cinemas`, `movies` (urut `id DESC`), `studios` (join `cinemas`), `showtimes` (join `movies`, `studios`, `cinemas`), `orders` (100 terbaru, join `users`, `showtimes`, `movies`, `studios`, `cinemas`, left join `payments`), dan `users` (dengan agregasi `COUNT(o.id) AS total_orders`).
2. **Metrik Ringkasan**:
   - `totalRevenue`: total `total_amount` dari order berstatus `PAID`.
   - `paidCount`, `unpaidCount`, `expiredCount` (`EXPIRED` atau `CANCELLED`).
   - `ticketsCount` dan `checkedInCount` (`checkin_status = 'CHECKED_IN'`).
3. **Analitik**:
   - `topMovies`: 5 film dengan pendapatan (`revenue`) tertinggi dari order `PAID`.
   - `cinemaStats`: jumlah studio, kursi terjual, dan pendapatan per cabang bioskop.

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**:
  - `App\Models\Cinema`
  - `App\Models\Movie`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO), `Core\Http\Request`, `Core\Http\Response`.
- **Services / Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Single-Layout Multi-Section Pattern**: Ketujuh halaman admin menggunakan satu engine view (`pages/admin/index`) dengan parameter `activeSection`, sehingga navigasi sidebar dan konsistensi dashboard sangat terjaga.
2. **Query Analitik Teragregasi**: Perhitungan omzet total, status pesanan, tingkat check-in tiket, Top 5 film, dan performa bioskop dihitung langsung di level SQL menggunakan `SUM`, `COUNT`, dan `COALESCE`.
3. **Pembatasan Daftar Transaksi**: Daftar transaksi pada view awal dibatasi `LIMIT 100` terbaru agar pemuatan halaman admin tetap ringan.
