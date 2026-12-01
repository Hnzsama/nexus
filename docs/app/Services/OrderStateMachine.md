# OrderStateMachine

- **Path Sumber**: `app/Services/OrderStateMachine.php`
- **Namespace**: `App\Services`
- **Peran Utama**: Mesin transisi status pesanan (*State Machine*) yang memproses notifikasi status pembayaran dari Midtrans secara atomik, idempoten, mencatat audit log, memperbarui status order & hold kursi, serta menerbitkan e-ticket beserta token QR-nya.

---

## 1. Gambaran Umum & Konsep Sederhana

Ketika pelanggan selesai membayar (atau ketika pembayaran batal/kedaluwarsa), Midtrans mengirimkan sinyal notifikasi (*webhook*) ke server kita. Terkadang webhook yang sama bisa dikirim ulang oleh Midtrans lebih dari sekali.

`OrderStateMachine` bertugas seperti **pengendali status pesanan yang anti-ganda**:
- Setiap webhook dicatat terlebih dahulu ke tabel audit `payment_logs`.
- Baris order dikunci (`FOR UPDATE`) agar tidak diproses dua thread bersamaan.
- Jika order sudah berstatus `PAID`, permintaan kedua langsung dijawab sukses tanpa mencetak tiket dua kali (**Idempotency Guard**).
- Jika pembayaran sukses (`settlement` atau `capture` + `accept`), status order berubah jadi `PAID`, hold kursi diubah menjadi `CONVERTED`, dan tiket untuk setiap kursi langsung diterbitkan.
- Jika pembayaran gagal/batal/kedaluwarsa (`expire`, `cancel`, `deny`), order menjadi `EXPIRED`/`CANCELLED` dan kursi langsung dilepaskan (`RELEASED`) agar bisa dibeli penonton lain.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `OrderStateMachine` tidak mendefinisikan properti maupun konstanta class. Aturan transisi statusnya tertulis sebagai berikut:

| `transaction_status` Midtrans | `fraud_status` | Perubahan `orders.status` | Perubahan `seat_holds.status` | Aksi Tambahan |
| :--- | :--- | :--- | :--- | :--- |
| *(Order sudah `PAID`)* | *(apa pun)* | Tetap `'PAID'` | Tidak diubah | Return langsung dengan `idempotent: true` |
| `'settlement'` | *(apa pun)* | `'PAID'` (`paid_at` diisi) | `'CONVERTED'` | Menerbitkan baris di `tickets` untuk tiap `order_items` |
| `'capture'` | `'accept'` | `'PAID'` (`paid_at` diisi) | `'CONVERTED'` | Menerbitkan baris di `tickets` untuk tiap `order_items` |
| `'expire'` | *(apa pun)* | `'EXPIRED'` (`cancelled_at` diisi) | `'RELEASED'` | Kursi tersedia kembali |
| `'cancel'` atau `'deny'` | *(apa pun)* | `'CANCELLED'` (`cancelled_at` diisi) | `'RELEASED'` | Kursi tersedia kembali |
| Status lain (mis. `'pending'`) | *(apa pun)* | Tetap `'UNPAID'` (dalam return payload) | Tidak diubah | Audit tabel `payments` tetap diperbarui |

---

## 3. Daftar Method & Alur Kerja

### `public function processMidtransNotification(string $orderNumber, string $transactionStatus, ?string $fraudStatus, array $rawPayload, ?string $clientIp = null): array`

- **Fungsi**: Memproses notifikasi status transaksi Midtrans secara atomik dan idempoten.
- **Alur Logika**:
  1. Mengambil koneksi PDO dan mendeteksi driver (`sqlite` memakai `datetime('now')`, driver lain memakai `NOW()`).
  2. **Audit Log Awal**: Mencoba `INSERT` ke `payment_logs` (`event_type = 'webhook'`, `status_code`, `raw_payload`, `ip_address`, `signature_valid = 1`) di dalam blok `try-catch (\Throwable)` agar tidak menggagalkan proses utama bila tabel log bermasalah.
  3. **Transaksi & Pessimistic Lock**: Memulai `$pdo->beginTransaction()`. Menghapus sufiks pergantian metode pembayaran (`preg_replace('/-R[0-9A-F]{4}$/', '', $orderNumber)`) untuk mendapatkan `$lookupOrderNumber`, lalu melakukan `SELECT * FROM orders WHERE order_number = ?` (ditambah `FOR UPDATE` pada non-SQLite). Jika order tidak ditemukan, rollback dan lempar `Exception` kode `404`.
  4. **Idempotency Guard**: Jika `$order['status'] === 'PAID'`, langsung commit transaksi dan kembalikan `['status' => 'success', 'order_status' => 'PAID', 'idempotent' => true]`.
  5. **Update Audit Tabel `payments`**: Memperbarui `midtrans_transaction_id`, `payment_type`, `transaction_status`, `fraud_status`, `settlement_time`, `raw_response_json`, dan `updated_at`.
  6. **Transisi Sukses (`PAID`)**: Jika `$transactionStatus === 'settlement'` atau (`$transactionStatus === 'capture' && $fraudStatus === 'accept'`):
     - Mengubah `orders.status = 'PAID'` dan mengisi `paid_at`.
     - Mengubah `seat_holds.status = 'CONVERTED'`.
     - Mengambil daftar `order_items` join `seats`, lalu untuk setiap kursi menghasilkan `ticket_code` (`TCK-{row}{num}-{6 hex acak}`) dan `qr_token` (`hash('sha256', ...)`), kemudian menyisipkannya ke `tickets` dengan `checkin_status = 'UNCLAIMED'`.
     - Commit dan kembalikan `idempotent: false`.
  7. **Transisi Gagal/Batal/Kedaluwarsa (`EXPIRED`/`CANCELLED`)**: Jika `$transactionStatus` berada di `['expire', 'cancel', 'deny']`:
     - Menentukan `$newStatus = ($transactionStatus === 'expire') ? 'EXPIRED' : 'CANCELLED'`.
     - Memperbarui `orders.status` dan `cancelled_at`.
     - Memperbarui `seat_holds.status = 'RELEASED'` agar kursi dapat dipesan kembali.
     - Commit dan kembalikan `order_status => $newStatus`.
  8. **Status Lain (misalnya `pending`)**: Commit transaksi dan kembalikan `order_status => 'UNPAID'`.
  9. **Error Handling**: Jika terjadi `Exception`, melakukan `rollBack()` bila masih dalam transaksi, lalu melempar ulang exception.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Database\Connection`**: Menyediakan koneksi PDO untuk transaksi atomik dan deteksi driver.
- **`App\Services\BookingService`**: Order yang dibuat dengan sufiks `-Rxxxx` saat ganti metode pembayaran tetap dikenali oleh regex `-R[0-9A-F]{4}$` di `OrderStateMachine`.
- **Webhook / Payment Controller**: Memanggil `processMidtransNotification()` setelah signature webhook diverifikasi oleh `MidtransService`.
- **Tabel Database**: `payment_logs`, `orders`, `payments`, `seat_holds`, `order_items`, `seats`, dan `tickets`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Idempotensi Terjamin**: Webhook duplikat untuk order yang sudah `PAID` tidak akan membuat tiket ganda berkat pengecekan status di dalam baris yang dikunci (`FOR UPDATE`).
- **Normalisasi Order ID Retry (`-Rxxxx`)**: Mendukung pemetaan balik nomor transaksi Midtrans saat user mengganti metode pembayaran di tengah jalan.
- **Pelepasan Kursi Instan**: Ketika Midtrans mengirim status `expire`, `cancel`, atau `deny`, kursi langsung dilepas (`RELEASED`) tanpa harus menunggu cron job pembersihan.
- **Penerbitan Tiket Otomatis & Kriptografis**: Setiap kursi langsung mendapat `ticket_code` unik dan `qr_token` berbasis SHA-256 + `random_bytes(16)`.
