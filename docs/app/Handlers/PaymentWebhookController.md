# PaymentWebhookController

- **Path Sumber**: `app/Handlers/PaymentWebhookController.php`
- **Namespace**: `App\Handlers`
- **Peran Utama**: Menangani notifikasi callback HTTP (*webhook*) dari payment gateway Midtrans secara aman (verifikasi SHA-512) dan idempoten.

---

## 1. Gambaran Umum & Konsep Sederhana

`PaymentWebhookController` adalah **pintu penerima laporan otomatis dari Midtrans** setiap kali status pembayaran pelanggan berubah (misalnya sukses dibayar, kedaluwarsa, atau dibatalkan).

Bayangkan kurir resmi dari bank/Midtrans yang datang mengetuk pintu server kita. Sebelum menerima laporannya, satpam (`PaymentWebhookController`) memeriksa tanda tangan kriptografis (`signature_key` SHA-512) untuk memastikan laporan tersebut benar-benar berasal dari Midtrans dan tidak dipalsukan. Setelah lolos, laporan diteruskan ke mesin status (`OrderStateMachine`) untuk mengubah order menjadi `PAID` dan menerbitkan e-tiket, atau melepas kursi jika batal/kedaluwarsa—secara idempoten (aman jika Midtrans mengirim notifikasi yang sama lebih dari satu kali).

---

## 2. Daftar Endpoint / Method Handler

### `handle(Request $request): Response`
- **OpenAPI Endpoint**: `POST /api/payment/webhook` (Tag: `Payment & Webhook Engine`)
- **Tujuan**: Menerima notifikasi transaksi Midtrans, memverifikasi signature SHA-512, dan mengeksekusi transisi status order secara atomik.
- **Input (Payload JSON Midtrans)**:
  - Wajib: `order_id`, `status_code`, `gross_amount`, `signature_key`.
  - Pendukung: `transaction_status`, `fraud_status` (opsional), `payment_type`, `transaction_id`, dll.
- **Alur Logika**:
  1. Membaca raw body JSON dari `php://input` (fallback ke `$request->all()` jika gagal parse).
  2. Validasi keberadaan field wajib (`order_id`, `status_code`, `gross_amount`, `signature_key`). Jika kurang, kembalikan `400`.
  3. Memeriksa `MIDTRANS_SERVER_KEY` dari `env()`. Jika bukan mock server (`SB-Mid-server-TESTKEY...`), verifikasi `signature_key` melalui `$this->midtransService->verifyWebhookSignature(...)`. Jika tidak valid, catat `SECURITY ALERT` ke `error_log` beserta IP pengirim dan kembalikan `403`.
  4. Memanggil `$this->orderStateMachine->processMidtransNotification($orderNumber, $transactionStatus, $fraudStatus, $data, $request->ip())`.
  5. Menangkap exception (`Throwable`) dan memetakan kode error HTTP (`400–599`, default `500`).
- **Output**:
  - `200`: JSON hasil dari `OrderStateMachine` (misal `status`, `message`, `order_status`, `idempotent`).
  - `400`: Payload webhook tidak lengkap.
  - `403`: Signature Key SHA-512 tidak valid.
  - `404` / `500`: Error dari state machine (misal order tidak ditemukan).

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Services**:
  - `App\Services\MidtransService` (verifikasi signature SHA-512 webhook)
  - `App\Services\OrderStateMachine` (eksekusi transisi status order, penerbitan tiket, dan pelepasan kursi secara atomik/idempoten)
- **HTTP & Metadata**: `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`.
- **Models / Requests**: Tidak digunakan langsung oleh controller ini (ditangani di dalam Service).

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Verifikasi Signature SHA-512**: Melindungi endpoint publik webhook agar pihak luar tidak bisa memalsukan notifikasi pembayaran sukses. Di `MidtransService`, verifikasi menggunakan perbandingan aman terhadap *timing attack* (`hash_equals()`).
2. **Mode Mock Sandbox Dev**: Bypass verifikasi signature hanya diizinkan jika `MIDTRANS_SERVER_KEY` berawalan `SB-Mid-server-TESTKEY` untuk memudahkan pengujian lokal.
3. **Pemisahan Tanggung Jawab (*Thin Controller*)**: Controller fokus pada validasi payload HTTP dan keamanan signature, sedangkan seluruh logika transaksi database dan idempotensi didelegasikan ke `OrderStateMachine`.
4. **Audit Log Keamanan**: Percobaan webhook dengan signature invalid langsung dicatat ke log server beserta nomor order dan alamat IP pengirim.
