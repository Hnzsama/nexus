# MidtransService

- **Path Sumber**: `app/Services/MidtransService.php`
- **Namespace**: `App\Services`
- **Peran Utama**: Layanan server-side untuk integrasi Midtrans Core API (`/v2/charge` untuk QRIS, BCA VA, BRI VA), Midtrans Snap API, pengecekan status transaksi, perhitungan biaya admin, mode simulasi lokal (*Mock Mode*), dan verifikasi signature webhook SHA-512.

---

## 1. Gambaran Umum & Konsep Sederhana

`MidtransService` adalah **jembatan resmi antara aplikasi bioskop dengan payment gateway Midtrans**. Semua komunikasi sensitif dengan Midtrans—seperti meminta kode QRIS atau nomor Virtual Account (VA), mengecek status pembayaran, dan memverifikasi keaslian notifikasi webhook—dilakukan di sisi server lewat class ini.

Jika aplikasi dijalankan di lingkungan pengembangan tanpa Server Key Midtrans asli (`SB-Mid-server-TESTKEY...` atau kosong), `MidtransService` otomatis masuk ke **Mock Mode** agar proses checkout dan pengujian tetap berjalan lancar tanpa koneksi ke server Midtrans sungguhan.

---

## 2. Properti, Konstanta, atau Aturan Validasi

### Konstanta

| Konstanta | Visibilitas | Tipe | Nilai | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `METHOD_QRIS` | `public` | `string` | `'qris'` | Konstanta metode pembayaran QRIS. |
| `METHOD_BCA` | `public` | `string` | `'bca'` | Konstanta metode pembayaran BCA Virtual Account. |
| `METHOD_BRI` | `public` | `string` | `'bri'` | Konstanta metode pembayaran BRI Virtual Account. |

### Properti

| Properti | Visibilitas | Tipe | Sumber Nilai |
| :--- | :--- | :--- | :--- |
| `$serverKey` | `private` | `string` | `env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-TESTKEY123456')` |
| `$clientKey` | `private` | `string` | `env('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-TESTKEY123456')` |
| `$isProduction` | `private` | `bool` | `(bool) env('MIDTRANS_IS_PRODUCTION', false)` |
| `$snapBaseUrl` | `private` | `string` | Production: `https://app.midtrans.com/snap/v1/transactions`; Sandbox: `https://app.sandbox.midtrans.com/snap/v1/transactions` |
| `$coreApiBaseUrl` | `private` | `string` | Production: `https://api.midtrans.com/v2`; Sandbox: `https://api.sandbox.midtrans.com/v2` |

### Aturan Biaya Admin (`calculateAdminFee`)

| Metode Pembayaran | Aturan Biaya Admin |
| :--- | :--- |
| `bca` / `bri` | Flat `4000.0` (IDR 4.000) per transaksi |
| `qris` (dan fallback default jika metode tak dikenal) | `ceil($subtotal * 0.007)` (0,7% dari subtotal, dibulatkan ke atas) |

---

## 3. Daftar Method & Alur Kerja

### `public function __construct()`

- **Fungsi**: Memuat konfigurasi kredensial Midtrans dari environment (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`) serta menentukan endpoint URL Sandbox atau Production untuk Snap dan Core API.

### `public function getClientKey(): string`

- **Fungsi**: Mengembalikan `$this->clientKey` publik untuk kebutuhan frontend.

### `public function isMockMode(): bool`

- **Fungsi**: Mengecek apakah layanan berjalan dalam mode simulasi lokal.
- **Alur Logika**: Mengembalikan `true` jika `$this->serverKey === ''` atau diawali `'SB-Mid-server-TESTKEY'`.

### `public static function calculateAdminFee(float $subtotal, string $paymentMethod): array`

- **Fungsi**: Menghitung biaya admin dan total akhir pembayaran sebelum checkout.
- **Alur Logika**:
  1. Menormalisasi `$paymentMethod` (`strtolower(trim(...))`); jika bukan `qris`, `bca`, atau `bri`, fallback ke `'qris'`.
  2. Menghitung `$adminFee`: `4000.0` untuk `bca`/`bri`, atau `(float) ceil($subtotal * 0.007)` untuk `qris`.
  3. Mengembalikan `['payment_method', 'subtotal', 'admin_fee', 'total_amount']`.

### `public function chargeCoreTransaction(string $paymentMethod, string $orderNumber, float $totalAmount, array $items, array $customer): array`

- **Fungsi**: Mengirim request ke Midtrans Core API (`/v2/charge`) untuk membuat transaksi QRIS, BCA VA, atau BRI VA dengan `custom_expiry` 9 menit (540 detik).
- **Alur Logika**:
  1. Memvalidasi `$paymentMethod` harus salah satu dari `qris`, `bca`, atau `bri` (jika tidak, lempar `Exception` kode `422`).
  2. Menyusun payload `transaction_details`, `item_details` (nama item dipotong maksimal 50 karakter via `mb_substr`), `customer_details`, dan `custom_expiry` (`expiry_duration: 9`, `unit: 'minute'`).
  3. Menetapkan `payment_type: 'qris'` atau `payment_type: 'bank_transfer'` dengan `bank_transfer.bank`.
  4. Jika `isMockMode()`, langsung mengembalikan data simulasi (`MOCK-CORE-...`, QR string sintetis untuk QRIS atau nomor VA deterministik awalan `31764` untuk BCA / `88810` untuk BRI, expiry +540 detik).
  5. Jika live mode, memanggil `$this->requestCoreApi('POST', '/charge', $payload)`. Jika `status_code` bukan `'200'` atau `'201'`, melempar `Exception` kode `502`.
  6. Mengekstrak `qr_url` (prioritas action `'generate-qr-code'`), `va_number`, dan `bank`, lalu mengembalikan array terstandarisasi.

### `public function getTransactionStatus(string $orderNumber): ?array`

- **Fungsi**: Mengecek status transaksi langsung ke `/v2/{order_id}/status`.
- **Alur Logika**: Mengembalikan `null` jika dalam `isMockMode()`; jika tidak, memanggil `$this->requestCoreApi('GET', '/' . rawurlencode($orderNumber) . '/status')` dan menangkap `Exception` menjadi `null`.

### `protected function requestCoreApi(string $method, string $path, ?array $payload = null): array`

- **Fungsi**: Helper cURL internal untuk komunikasi HTTP JSON dengan Midtrans Core API memakai autentikasi Basic (`base64_encode($this->serverKey . ':')`) dan timeout 15 detik.
- **Alur Logika**: Menjalankan request cURL `GET` atau `POST`, melempar `Exception` kode `502` jika terjadi error cURL atau respons bukan JSON array valid.

### `public function createSnapTransaction(string $orderNumber, float $totalAmount, array $items, array $customer): array`

- **Fungsi**: Meminta Snap Token dan `redirect_url` dari Midtrans Snap API dengan `expiry` 9 menit.
- **Alur Logika**: Menyusun payload Snap, mengembalikan token mock (`MOCK-SNAP-...`) jika `isMockMode()`, atau melakukan HTTP POST cURL ke `$this->snapBaseUrl` (memastikan HTTP status `200`/`201` dan key `token` tersedia).

### `public function verifyWebhookSignature(string $orderNumber, string $statusCode, string|float $grossAmount, string $receivedSignature): bool`

- **Fungsi**: Memverifikasi keaslian `signature_key` SHA-512 dari webhook Midtrans secara tahan *timing attack*.
- **Alur Logika**:
  1. Membentuk `$formattedAmount` dua desimal dan menyiapkan 4 variasi format `grossAmount` saat digabung menjadi `$orderNumber . $statusCode . <amount> . $this->serverKey`.
  2. Untuk setiap variasi, menghitung `hash('sha512', $var)` dan membandingkannya dengan `$receivedSignature` memakai `hash_equals()`.
  3. Mengembalikan `true` jika salah satu variasi cocok, atau `false` jika tidak ada yang cocok.

---

## 4. Interaksi dengan Komponen Lain

- **`App\Services\BookingService`**: Memanggil `MidtransService::calculateAdminFee()` dan `chargeCoreTransaction()` saat checkout maupun ganti metode pembayaran.
- **Payment / Webhook Controller**: Memanggil `verifyWebhookSignature()` dan `getTransactionStatus()` sebelum meneruskan pembaruan status ke `OrderStateMachine`.
- **Helper Global `env()`**: Membaca konfigurasi environment Midtrans.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Keamanan Webhook SHA-512**: Menggunakan `hash_equals()` untuk mencegah *timing attack* dan menangani variasi format desimal `gross_amount` dari Midtrans.
- **Asymmetric Expiry 9 Menit**: Baik `chargeCoreTransaction()` maupun `createSnapTransaction()` menyetel durasi kedaluwarsa 9 menit (540 detik), lebih pendek 1 menit dari kunci kursi 10 menit di database.
- **Mock Mode Otomatis**: Memungkinkan pengembangan dan demo lokal berjalan penuh tanpa kunci API production/sandbox asli.
- **Transparansi Biaya Admin**: Mendukung kalkulasi biaya admin berbeda antara QRIS (0,7% pembulatan ke atas) dan Virtual Account BCA/BRI (flat Rp 4.000).
