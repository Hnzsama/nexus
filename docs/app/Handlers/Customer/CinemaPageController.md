# CinemaPageController (Customer)

- **Path Sumber**: `app/Handlers/Customer/CinemaPageController.php`
- **Namespace**: `App\Handlers\Customer`
- **Peran Utama**: Menyajikan halaman web antarmuka pelanggan (Katalog Film, Detail Film & Jadwal, Denah Kursi Interaktif + UI Pembayaran, Detail Order & E-Ticket, Daftar Tiket Saya) serta endpoint simulasi pembayaran sandbox lokal.

---

## 1. Gambaran Umum & Konsep Sederhana

`Customer\CinemaPageController` adalah **pengendali seluruh halaman utama pengalaman menonton pelanggan di browser**.

Mulai dari memilih film dan mencari judul di katalog, melihat jadwal tayang per cabang bioskop beserta sisa kursi real-time, memilih kursi di denah interaktif sambil memulihkan pesanan `UNPAID` yang masih aktif jika halaman di-refresh, melihat halaman detail order/e-ticket, sampai halaman "Tiket Saya". Selain itu, controller ini juga menyediakan endpoint `simulateMockPayment()` untuk mensimulasikan callback pembayaran Midtrans saat aplikasi berjalan dalam mode development/mock lokal.

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Aksi | Input | Alur Logika | Output (View / JSON / Redirect) |
| :--- | :--- | :--- | :--- | :--- |
| `movies(Request $request)` | Menampilkan halaman Katalog Film Sedang Tayang. | Query opsional `cinema_id` (int), `q` (string pencarian judul). | Ambil bioskop aktif dan film `NOW_PLAYING`, filter judul secara case-insensitive jika `q` diisi. Query `showtimes` aktif (filter `cinema_id` jika `> 0`), hitung kursi terpakai (`getSeatAvailabilityByShowtime()`) lalu hitung `available_seats = max(0, capacity - used)` dan kelompokkan per `movie_id`. | View `pages/cinema/movies`. |
| `movieDetail(Request $request, string $slug)` | Menampilkan halaman Detail Film & Jadwal per Bioskop. | Path `slug`. | Cari `Movie` via `slug`; jika tidak ada, set flash error & redirect ke `route('cinema.movies')`. Query `showtimes` aktif untuk film tersebut, hitung `available_seats`, lalu kelompokkan slot jadwal berdasarkan `cinema_id`. | View `pages/cinema/movie-detail`. |
| `seats(Request $request, string $id)` | Menampilkan halaman Denah Kursi Interaktif & UI Pembayaran. | Path `id` (Showtime ID). | Panggil `BookingService::getShowtimeSeatLayout($showtimeId, $userId)` (jika error, flash error & redirect ke `route('cinema.movies')`). Jika user login, cek apakah ada order `UNPAID` yang belum kedaluwarsa (`expires_at > NOW`) pada showtime ini di tabel `orders` + `payments` agar UI bisa memulihkan countdown & instruksi pembayaran. | View `pages/cinema/seats` dengan `layout`, `isMockMidtrans`, `activeUnpaidBooking`, dan `currentUser`. |
| `orderDetail(Request $request, string $orderNumber)` | Menampilkan halaman Detail Order & Digital E-Ticket. | Path `orderNumber`, query opsional `paid`. | Panggil `BookingService::cleanupExpiredHolds()`. Query detail order join `showtimes`, `movies`, `studios`, `cinemas` (redirect jika tidak ditemukan). Ambil data `payments`, `tickets` (untuk `PAID`), dan `order_items` (untuk kursi pada status lain). Decode `paymentMeta` JSON. | View `pages/cinema/order-detail` (termasuk flag `justPaid`). |
| `simulateMockPayment(Request $request, string $orderNumber)` | Mensimulasikan notifikasi pembayaran Midtrans di mode sandbox/mock lokal. | Path `orderNumber`; body `transaction_status` (default `'settlement'`), `payment_type` (default `'qris'`). | Cek apakah `MIDTRANS_SERVER_KEY` kosong atau berawalan `SB-Mid-server-TESTKEY` (`403` jika bukan mode mock). Wajib login (`401`) dan cek kepemilikan order (`403` jika bukan milik user). Bangun payload simulasi dan jalankan `OrderStateMachine::processMidtransNotification(...)`. | JSON `200` hasil transisi state machine; atau `401`/`403`/`404`. |
| `myTickets(Request $request)` | Menampilkan halaman Daftar E-Tiket Digital & order pending milik user. | User terautentikasi. | Jika belum login, redirect ke `route('auth.login.form')`. Jalankan `cleanupExpiredHolds()`. Ambil seluruh tiket dari order berstatus `'PAID'` milik user, serta maksimal 5 order berstatus `'UNPAID'` milik user. | View `pages/cinema/tickets` dengan `tickets` dan `pendingOrders`. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Services**:
  - `App\Services\BookingService` (`getShowtimeSeatLayout()`, `cleanupExpiredHolds()`)
  - `App\Services\MidtransService` (`isMockMode()`)
  - `App\Services\OrderStateMachine` (`processMidtransNotification()` pada `simulateMockPayment()`)
- **Models**:
  - `App\Models\Cinema`
  - `App\Models\Movie`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO, mendukung `sqlite` vs `NOW()`), `Core\Http\Request`, `Core\Http\Response`.
- **Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Perhitungan Sisa Kursi Akurat (`getSeatAvailabilityByShowtime`)**: Sisa kursi pada katalog dan detail film dihitung dari kapasitas studio dikurangi kursi yang sudah `PAID` (`order_items`) ditambah kursi yang sedang `HELD` dan belum kedaluwarsa (`seat_holds` dengan `expires_at > NOW`), sehingga angka ketersediaan selalu realistis.
2. **Session Recovery Saat Refresh (`seats()`)**: Jika pelanggan me-refresh halaman pemilihan kursi saat masih memiliki transaksi `UNPAID` yang aktif, controller otomatis memuat ulang data `activeUnpaidBooking` beserta instruksi pembayaran (QRIS/VA) dan sisa waktu kedaluwarsanya.
3. **Konsistensi Status via Lazy Cleanup**: Sebelum menampilkan detail order (`orderDetail`) maupun daftar tiket (`myTickets`), controller memanggil `cleanupExpiredHolds()` agar order yang baru saja melewati batas waktu tidak tampil sebagai masih menunggu pembayaran.
4. **Simulasi Pembayaran Terproteksi**: `simulateMockPayment()` hanya aktif jika server key adalah kunci mock dev (`SB-Mid-server-TESTKEY*`) dan hanya boleh dipanggil oleh pemilik order yang sah (`user_id` cocok).
