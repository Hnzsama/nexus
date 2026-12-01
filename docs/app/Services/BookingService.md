# BookingService

- **Path Sumber**: `app/Services/BookingService.php`
- **Namespace**: `App\Services`
- **Peran Utama**: Mesin inti pemesanan kursi bioskop yang menangani denah ketersediaan kursi secara dinamis (*Lazy Expiry*), penguncian kursi atomik (*Pessimistic Row Locking* & *Canonical Sorting* anti-deadlock), pembuatan order & tagihan Midtrans Core API, pergantian metode pembayaran, serta pembersihan hold kedaluwarsa.

---

## 1. Gambaran Umum & Konsep Sederhana

Bayangkan dua penonton berebut memilih kursi **A1 dan A2** di waktu yang persis bersamaan. Tanpa pengamanan khusus, bisa terjadi dua masalah besar:
1. **Double-booking**: Dua orang membayar kursi yang sama.
2. **Deadlock**: Penonton 1 mengunci A1 sambil menunggu A2, sedangkan Penonton 2 mengunci A2 sambil menunggu A1—keduanya saling tunggu sampai database macet.

`BookingService` menyelesaikan keduanya dengan 3 jurus utama:
- **Canonical Sorting**: Sebelum mengunci kursi di database, ID kursi selalu diurutkan menaik (`sort(..., SORT_NUMERIC)`). Jadi semua transaksi mengunci dari ID kecil ke besar sehingga tidak pernah terjadi saling kunci melingkar (*deadlock*).
- **Pessimistic Locking (`SELECT ... FOR UPDATE`)**: Pada driver non-SQLite (seperti MySQL), baris kursi, status `PAID`, `seat_holds` aktif, dan `showtimes` dikunci selama transaksi berlangsung (dengan `innodb_lock_wait_timeout = 3` di MySQL).
- **Hold 10 Menit vs Expiry Midtrans 9 Menit (*Asymmetric Buffer*)**: Kursi dikunci di database selama **600 detik (10 menit)**, sementara tagihan Midtrans diberi waktu **540 detik (9 menit)** sehingga ada selisih pengaman **60 detik** agar webhook tidak bertabrakan dengan batas kedaluwarsa.

---

## 2. Properti, Konstanta, atau Aturan Validasi

### Konstanta

| Konstanta | Visibilitas | Tipe | Nilai | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `HOLD_DURATION_SECONDS` | `public` | `int` | `600` | Lama penguncian sementara kursi di database (10 menit TTL). |
| `MIDTRANS_EXPIRY_BUFFER_SECONDS` | `public` | `int` | `60` | Selisih buffer asimetris antara hold DB (600s) dan expiry Midtrans (540s). |

### Aturan Validasi & Batasan Transaksi

- `showtimeId` harus `> 0` dan `seatIds` tidak boleh kosong (error `422`).
- Jumlah kursi maksimal per transaksi adalah **6 kursi** (`count($seatIds) > 6` melempar exception `422`).
- `seatIds` dideduplikasi (`array_unique`), dikonversi ke `int`, dan diurutkan ascending (`sort($seatIds, SORT_NUMERIC)`).
- Harga dasar kursi diambil dari `showtimes.base_price`; jika `<= 0`, fallback ke `50000.00`.
- Pada `changeOrderPaymentMethod()`: metode pembayaran wajib salah satu dari `qris`, `bca`, atau `bri` (`422`), order harus milik `$userId` (`403`), berstatus `UNPAID` (`422`), dan `expires_at > time()` (`410`).

---

## 3. Daftar Method & Alur Kerja

### `public function getShowtimeSeatLayout(int $showtimeId, ?int $currentUserId = null): array`

- **Fungsi**: Mengambil detail jadwal tayang, ringkasan jumlah kursi, dan peta status seluruh kursi aktif di studio dengan *Lazy Expiry Checking*.
- **Alur Logika**:
  1. Mengambil detail `showtimes` yang di-join dengan `movies`, `studios`, dan `cinemas`. Jika tidak ditemukan, melempar `RuntimeException`.
  2. Mengambil seluruh kursi fisik aktif (`seats.is_active = 1`) untuk `studio_id` tersebut, diurutkan `row_label ASC, seat_number ASC`.
  3. Mengambil `seat_id` yang sudah terjual dari `order_items` yang berelasi ke `orders` berstatus `'PAID'`.
  4. Mengambil kursi yang sedang di-hold aktif dari `seat_holds` (`status = 'HELD' AND expires_at > NOW()` atau `datetime('now')` di SQLite) sekaligus menghitung `remaining_seconds`.
  5. Memetakan tiap kursi menjadi status `'BOOKED'`, `'HELD'` (beserta flag `is_mine` jika `user_id === $currentUserId` dan `remaining_seconds`), atau `'AVAILABLE'`.
  6. Mengembalikan array berisi `showtime`, `summary` (`total_seats`, `available`, `held`, `booked`), `seats`, dan `server_time`.

### `public function lockSeatsAndCreateOrder(int $showtimeId, array $seatIds, int $userId, array $customer, string $paymentMethod = 'qris'): array`

- **Fungsi**: Mengunci kursi secara atomik, membuat entri order beserta item dan hold-nya, lalu melakukan charge ke Midtrans Core API.
- **Alur Logika**:
  1. Validasi dasar: `$showtimeId > 0`, `!empty($seatIds)`, dan `count($seatIds) <= 6`.
  2. Normalisasi & *Canonical Sorting* `$seatIds` (unik, integer, `sort(..., SORT_NUMERIC)`).
  3. Jika driver MySQL, mencoba menyetel `SET innodb_lock_wait_timeout = 3;`, lalu membuka `$pdo->beginTransaction()`.
  4. Mengunci baris kursi di `seats` (`ORDER BY id ASC`, ditambah `FOR UPDATE` pada non-SQLite). Jika jumlah kursi ditemukan tidak sama dengan `$seatCount`, rollback dan lempar `404`.
  5. *Double-check conflict* pada `order_items` join `orders` (`status = 'PAID'`); jika ada baris cocok (`rowCount() > 0`), rollback dan lempar `409`.
  6. *Double-check conflict* pada `seat_holds` (`status = 'HELD' AND expires_at > NOW()/datetime('now')`); jika ada hold aktif, rollback dan lempar `409`.
  7. Mengambil `base_price` dari `showtimes` (fallback `50000.00`), menghitung `$subtotal`, lalu memanggil `MidtransService::calculateAdminFee($subtotal, $paymentMethod)` untuk memperoleh `payment_method`, `admin_fee`, dan `total_amount`.
  8. Membuat nomor order `NX-YYYYmmddHHiiss-XXXXXX`, menghitung `$expiresAt = time() + 600`, dan melakukan `INSERT` ke `orders` (status `'UNPAID'`), `order_items`, dan `seat_holds` (status `'HELD'`).
  9. Menyusun `$itemDetails` (tiap kursi + item `'ADMIN-FEE'` jika `$adminFee > 0`), lalu memanggil `(new MidtransService())->chargeCoreTransaction(...)`.
  10. Menyimpan hasil pembayaran ke tabel `payments` (`snap_token = NULL`, metadata JSON di `raw_response_json`), lalu `$pdo->commit()`.
  11. Jika terjadi `Exception`, melakukan `rollBack()` jika masih dalam transaksi, lalu melempar ulang exception tersebut.
  12. Mengembalikan `order_number`, `payment_method`, `subtotal`, `admin_fee`, `total_amount`, `expires_at`, `expires_in_seconds`, dan `payment_instruction`.

### `public function cleanupExpiredHolds(): array`

- **Fungsi**: Menjalankan pembersihan terjadwal (*Layer 2 Scheduled Background Worker*) untuk melepaskan hold yang sudah melewati `expires_at` dan menandai order `UNPAID` yang kedaluwarsa menjadi `EXPIRED`.
- **Alur Logika**:
  1. `UPDATE seat_holds SET status = 'RELEASED' WHERE status = 'HELD' AND expires_at <= ?`.
  2. `UPDATE orders SET status = 'EXPIRED', updated_at = ? WHERE status = 'UNPAID' AND expires_at <= ?`.
  3. Mengembalikan `['released_holds' => int, 'expired_orders' => int]`.

### `public function changeOrderPaymentMethod(string $orderNumber, int $userId, string $newMethod): array`

- **Fungsi**: Mengubah metode pembayaran (`qris`, `bca`, atau `bri`) pada order berstatus `UNPAID` yang belum kedaluwarsa.
- **Alur Logika**:
  1. Validasi `$newMethod` harus `qris`, `bca`, atau `bri`.
  2. Memulai transaksi dan mengunci baris `orders` berdasarkan `order_number` (`FOR UPDATE` pada non-SQLite).
  3. Memastikan order ada (`404`), milik `$userId` (`403`), berstatus `'UNPAID'` (`422`), dan belum melewati `expires_at` (jika sudah lewat, rollback, panggil `$this->cleanupExpiredHolds()`, dan lempar `410`).
  4. Mengambil item kursi dari `order_items` join `seats` untuk menghitung ulang `$subtotal` dan `$itemDetails`, lalu menghitung ulang biaya admin lewat `MidtransService::calculateAdminFee(...)`.
  5. Mengambil profil user (`name`, `email`, `phone`) dari tabel `users` sebagai `customer_details`.
  6. Membuat ID tagihan Midtrans baru `$orderNumber . '-R' . strtoupper(bin2hex(random_bytes(2)))` dan memanggil `MidtransService::chargeCoreTransaction(...)`.
  7. Memperbarui `orders.total_amount` dan memperbarui (atau menyisipkan jika belum ada) record di tabel `payments`.
  8. Commit transaksi dan mengembalikan payload instruksi pembayaran terbaru beserta `expires_in_seconds` yang tersisa.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Database\Connection`**: Menyediakan instance `PDO` dan deteksi driver (`sqlite` vs `mysql`).
- **`App\Services\MidtransService`**: Digunakan untuk menghitung biaya admin (`calculateAdminFee`) dan mengeksekusi transaksi Core API (`chargeCoreTransaction`).
- **`App\Services\OrderStateMachine`**: Bekerja berpasangan dalam alur transaksi—`OrderStateMachine` mengenali sufiks `-Rxxxx` dari `changeOrderPaymentMethod()` ketika menerima webhook Midtrans.
- **Tabel Database**: `showtimes`, `movies`, `studios`, `cinemas`, `seats`, `orders`, `order_items`, `seat_holds`, `payments`, dan `users`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Anti-Deadlock & Anti-Double Booking**: Menggabungkan *Canonical Sorting* ID kursi secara ascending dengan *Pessimistic Row Locking* (`SELECT ... FOR UPDATE`) dan pengecekan ulang tabel `orders` serta `seat_holds`.
- **Kompatibel SQLite & MySQL**: Menyesuaikan ekspresi waktu (`datetime('now')` vs `NOW()`, `strftime` vs `TIMESTAMPDIFF`) serta hanya menambahkan `FOR UPDATE` pada driver non-SQLite.
- **Asymmetric Expiry Buffer (10 menit vs 9 menit)**: Memberikan jeda 60 detik antara kadaluarsa payment gateway dan pelepasan kursi di database.
- **Ganti metode pembayaran tanpa kehilangan kursi**: `changeOrderPaymentMethod()` membuat charge baru berakhiran `-Rxxxx` di Midtrans sambil mempertahankan `expires_at` asli order.
