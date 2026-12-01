# CheckoutController (Customer)

- **Path Sumber**: `app/Handlers/Customer/CheckoutController.php`
- **Namespace**: `App\Handlers\Customer`
- **Peran Utama**: Mengorkestrasi alur transaksi pelanggan: penguncian kursi secara atomik & pembuatan transaksi Midtrans, pemeriksaan detail order, sinkronisasi status pembayaran ke Midtrans Core API, serta penggantian metode pembayaran untuk order `UNPAID`.

---

## 1. Gambaran Umum & Konsep Sederhana

`Customer\CheckoutController` adalah **otak transaksi API di sisi pelanggan** ketika memesan kursi bioskop hingga menyelesaikan pembayaran.

Begitu pelanggan memilih kursi dan menekan checkout, controller ini memastikan pengguna sudah login, lalu menyerahkan proses penguncian kursi atomik (mengurutkan `seat_ids`, melakukan row-level locking di database, mencegah *double-booking*, dan meminta token/instruksi pembayaran ke Midtrans) kepada `BookingService`. Setelah order terbentuk, pelanggan juga dapat mengecek detail order beserta tiketnya, melakukan *polling* sinkronisasi status pembayaran langsung ke server Midtrans, atau mengganti metode pembayaran (misal dari QRIS ke BCA VA / BRI VA) selama order masih berstatus `UNPAID`.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI / Tujuan | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `createTransaction(CheckoutRequest $request)` | `POST /api/checkout/create-transaction` — Checkout atomik & buat transaksi Midtrans. | `showtime_id`, `seat_ids` (array), `customer_name`, `customer_email`, `customer_phone`, opsional `payment_method` (default `'qris'`). | Validasi via `CheckoutRequest`. Pastikan `seat_ids` tidak kosong (`422`) dan user sudah login (`401` jika belum). Panggil `$this->bookingService->lockSeatsAndCreateOrder(...)`. Tangkap `Throwable` dan petakan kode error HTTP (`400–599`, default `500`). | `201`: `status`, `message` ("Kursi berhasil dikunci selama 10 menit..."), `data` (hasil dari `BookingService`). |
| `orderDetail(Request $request, string $orderNumber)` | `GET /api/orders/{orderNumber}` — Detail order, pembayaran, dan tiket. | Path `orderNumber`. | Query `orders` join `showtimes`, `movies`, `studios`, `cinemas` berdasarkan `order_number` (`404` jika tidak ada). Ambil data pembayaran dari `payments` dan daftar tiket dari `tickets` join `order_items` & `seats`. | `200`: `status`, `order`, `payment`, `tickets`. |
| `syncPaymentStatus(Request $request, string $orderNumber)` | Sinkronisasi status pembayaran langsung ke Midtrans Core API *(tanpa anotasi OpenAPI)*. | Path `orderNumber`. | Ambil status order dari `orders` (`404` jika tidak ditemukan). Jika masih `UNPAID`, cek `midtrans_order_id` dari `payments.raw_response_json`, panggil `MidtransService::getTransactionStatus(...)`. Jika status Midtrans final (`settlement`, `capture`, `expire`, `cancel`, `deny`), proses transisi lewat `OrderStateMachine::processMidtransNotification(...)`. Jika tetap `UNPAID` namun `expires_at <= time()`, panggil `BookingService::cleanupExpiredHolds()` dan set status `'EXPIRED'`. | `200`: `status`, `order_number`, `order_status`, `paid` (boolean). |
| `changePaymentMethod(Request $request, string $orderNumber)` | Mengganti metode pembayaran order `UNPAID` *(tanpa anotasi OpenAPI)*. | Path `orderNumber`; body `payment_method`. | Pastikan user login (`401`). Panggil `$this->bookingService->changeOrderPaymentMethod($orderNumber, $user->id, $newMethod)`. Tangkap error dan petakan HTTP code. | `200`: `status`, `message`, `data`. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Services**:
  - `App\Services\BookingService` (penguncian kursi atomik, pembersihan hold kedaluwarsa, pergantian metode pembayaran)
  - `App\Services\MidtransService` (cek status transaksi ke Midtrans Core API)
  - `App\Services\OrderStateMachine` (pemrosesan transisi status transaksi saat sinkronisasi)
- **Requests**: `App\Requests\CheckoutRequest`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO), `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`.
- **Models**: Tidak digunakan langsung.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Orkestrasi Bebas Race Condition**: Penguncian kursi (*Canonical Sorting* & *Row Locking*) tidak ditulis berantakan di controller, melainkan dienkapsulasi di `BookingService::lockSeatsAndCreateOrder()` sehingga controller tetap ringkas.
2. **Mekanisme Fallback selain Webhook (`syncPaymentStatus`)**: Jika webhook Midtrans terlambat atau berjalan di lingkungan lokal tanpa akses publik, frontend bisa memicu `syncPaymentStatus()` untuk bertanya langsung ke Midtrans Core API dan langsung menerbitkan tiket atau membersihkan kursi kedaluwarsa secara sinkron.
3. **Otorisasi Ketat pada Mutasi Transaksi**: Baik `createTransaction()` maupun `changePaymentMethod()` mewajibkan pengguna terautentikasi (`401` jika tidak ada user), dan pergantian metode pembayaran diverifikasi terhadap `user_id` pemilik order.
4. **Mapping Error Transparan**: Exception dari service layer (seperti konflik kursi `409`) diteruskan kode HTTP-nya dengan aman (`400–599`) agar frontend bisa menampilkan pesan konflik yang akurat.
