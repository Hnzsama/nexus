# TicketQrCryptoService

- **Path Sumber**: `app/Services/TicketQrCryptoService.php`
- **Namespace**: `App\Services`
- **Peran Utama**: Layanan kriptografi untuk mengenkripsi dan mendekripsi payload QR code e-ticket (tiket satuan maupun gabungan per order) menggunakan **AES-256-GCM** dan tanda tangan **HMAC-SHA256** agar QR tidak dapat dibaca secara mentah atau dipalsukan.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika QR code tiket hanya berisi teks polos seperti `TCK-A1-1234`, siapa saja yang memindai QR dengan kamera HP biasa bisa langsung melihat polanya atau bahkan mencoba menebak/memalsukan kode tiket orang lain.

`TicketQrCryptoService` bekerja seperti **amplop besi tersegel kriptografi**:
1. **Tiket Tunggal (`NXQR1.*`)**: Data tiket dibungkus dalam format JSON, lalu dikunci dengan enkripsi terautentikasi **AES-256-GCM** (menggunakan IV acak 12 byte dan tag autentikasi 16 byte) sehingga hasilnya tampak acak dan hanya bisa dibuka oleh server/scanner kiosk Nexus Cinema.
2. **QR Gabungan Satu Order (`NXORD1.*`)**: Satu kode QR dapat mewakili seluruh tiket dalam satu pesanan dengan menambahkan segel HMAC-SHA256 yang diverifikasi terhadap `qr_token` tiket pertama.

---

## 2. Properti, Konstanta, atau Aturan Validasi

### Konstanta

| Konstanta | Visibilitas | Tipe | Nilai | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `PREFIX` | `private` | `string` | `'NXQR1.'` | Awalan format token QR terenkripsi untuk tiket tunggal. |
| `ORDER_PREFIX` | `private` | `string` | `'NXORD1.'` | Awalan format token QR terenkripsi untuk satu order gabungan. |
| `CIPHER` | `private` | `string` | `'aes-256-gcm'` | Algoritma enkripsi simetris terautentikasi (AEAD). |

### Derivasi Kunci & Format Biner

- **Kunci enkripsi**: Diambil dari `env('APP_KEY', '')`; jika kosong, fallback ke `env('MIDTRANS_SERVER_KEY', 'nexus-cinema-ticket-secret-2026')`, lalu diturunkan menjadi kunci biner 256-bit via `hash('sha256', 'nexus-ticket-qr|' . $secret, true)`.
- **Susunan biner sebelum Base64URL**: `IV (12 byte)` + `GCM Tag (16 byte)` + `Ciphertext` (total minimal harus `> 28` byte saat didekripsi).

---

## 3. Daftar Method & Alur Kerja

### `private static function getEncryptionKey(): string`

- **Fungsi**: Menghasilkan kunci biner 32-byte (256-bit) untuk AES-256-GCM dan HMAC-SHA256.
- **Alur Logika**: Membaca `APP_KEY` (fallback ke `MIDTRANS_SERVER_KEY` atau `'nexus-cinema-ticket-secret-2026'`), lalu melakukan `hash('sha256', 'nexus-ticket-qr|' . $secret, true)`.

### `private static function base64UrlEncode(string $data): string`

- **Fungsi**: Mengkodekan data biner menjadi Base64 ramah-URL (mengganti `+/` ke `-_` dan menghapus `=`).

### `private static function base64UrlDecode(string $data): string|false`

- **Fungsi**: Mendekodekan string Base64URL kembali ke biner (menambahkan padding `=` sesuai sisa bagi 4 lalu `base64_decode(..., true)`).

### `public static function encryptTicketPayload(string $ticketCode, string $qrToken, int $ticketId = 0): string`

- **Fungsi**: Mengenkripsi data tiket tunggal menjadi string berformat `NXQR1.<base64url>`.
- **Alur Logika**:
  1. Membuat JSON berisi `['v' => 1, 'id' => $ticketId, 'tc' => $ticketCode, 'qt' => $qrToken]`.
  2. Menghasilkan `$iv = random_bytes(12)` dan mengenkripsi dengan `openssl_encrypt(..., 'aes-256-gcm', ..., OPENSSL_RAW_DATA, $iv, $tag, '', 16)`.
  3. Jika enkripsi gagal atau panjang tag bukan 16 byte, fallback mengembalikan `$qrToken`.
  4. Mengembalikan `self::PREFIX . self::base64UrlEncode($iv . $tag . $ciphertext)`.

### `public static function decryptTicketPayload(string $qrString): ?array`

- **Fungsi**: Mendekripsi token QR tiket tunggal (`NXQR1.*`) dari hasil scan kiosk.
- **Alur Logika**:
  1. Memastikan string diawali `NXQR1.`.
  2. Mendekode Base64URL dan memastikan panjang biner `> 28` byte.
  3. Memecah 12 byte IV, 16 byte tag, dan sisa byte sebagai ciphertext, lalu menjalankan `openssl_decrypt`.
  4. Mendekode JSON dan memastikan `tc` serta `qt` tidak kosong; mengembalikan `['v', 'id', 'tc', 'qt']` atau `null` jika tidak valid/tertamper.

### `public static function encryptOrderPayload(string $orderNumber, string $firstQrToken): string`

- **Fungsi**: Mengenkripsi payload QR gabungan untuk satu order menjadi format `NXORD1.<base64url>`.
- **Alur Logika**:
  1. Menghitung signature HMAC-SHA256 atas `$orderNumber . '|' . $firstQrToken` menggunakan `getEncryptionKey()`, lalu mengambil 24 karakter pertama (`substr($sig, 0, 24)`).
  2. Mengenkripsi JSON `['v' => 1, 'on' => $orderNumber, 'sig' => ...]` dengan AES-256-GCM (IV 12 byte, tag 16 byte).
  3. Mengembalikan `NXORD1.` + Base64URL gabungan IV, tag, dan ciphertext (atau `$orderNumber` jika enkripsi gagal).

### `public static function decryptAnyPayload(string $qrString): ?array`

- **Fungsi**: Mendekripsi token QR jenis order (`NXORD1.*`) maupun tiket tunggal (`NXQR1.*`) dalam satu pintu.
- **Alur Logika**:
  1. Jika diawali `NXORD1.`, mendekode dan mendekripsi payload order, lalu mengembalikan `['type' => 'order', 'order_number' => ..., 'sig' => ...]`.
  2. Jika bukan order, memanggil `self::decryptTicketPayload($trimmed)`; bila berhasil, mengembalikan `['type' => 'ticket', 'tc' => ..., 'qt' => ...]`.
  3. Jika keduanya gagal, mengembalikan `null`.

### `public static function verifyOrderSignature(string $orderNumber, string $firstQrToken, string $sig): bool`

- **Fungsi**: Memverifikasi bahwa signature pada QR order cocok dengan `qr_token` tiket pertama milik order tersebut.
- **Alur Logika**: Menghitung ulang 24 karakter awal HMAC-SHA256 dari `$orderNumber . '|' . $firstQrToken` dan membandingkannya dengan `$sig` menggunakan `hash_equals()`.

---

## 4. Interaksi dengan Komponen Lain

- **Kiosk Check-in / Scanner Controller**: Memanggil `decryptAnyPayload()` dan `verifyOrderSignature()` saat petugas memindai QR pengunjung.
- **`App\Services\TicketPdfService` / View E-Ticket**: Menggunakan token hasil `encryptTicketPayload()` atau `encryptOrderPayload()` sebagai `qr_payload` sebelum digambar menjadi QR code.
- **Helper `env()`**: Membaca `APP_KEY` atau `MIDTRANS_SERVER_KEY` sebagai bahan kunci rahasia.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Enkripsi Terautentikasi (AES-256-GCM)**: Selain menyembunyikan isi QR dari pembaca publik, GCM Tag 16-byte menjamin payload langsung gagal didekripsi (`null`) jika dimodifikasi 1 bit pun.
- **IV Acak per Enkripsi**: Penggunaan `random_bytes(12)` membuat ciphertext berbeda setiap kali di-generate meski datanya sama.
- **Dukungan QR Tunggal & QR Order**: Satu fungsi `decryptAnyPayload()` otomatis membedakan `NXQR1.` (per kursi) dan `NXORD1.` (satu order banyak kursi), dengan verifikasi HMAC-SHA256 anti-timing-attack (`hash_equals`).
