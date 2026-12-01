# PaymentLog

- **Path Sumber**: `app/Models/PaymentLog.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `payment_logs`
- **Peran Utama**: Model *immutable audit trail* untuk mencatat setiap payload notifikasi/webhook pembayaran yang diterima sistem.

---

## 1. Gambaran Umum & Konsep Sederhana

Sesuai keterangan pada docblock-nya (*"Immutable audit trail untuk setiap payload notifikasi / webhook yang diterima"*), `PaymentLog` berfungsi sebagai **buku catatan permanen (audit log)** setiap kali server menerima notifikasi atau webhook pembayaran.

Berbeda dengan `Payment` yang menyimpan status terkini suatu transaksi, `PaymentLog` merekam setiap kejadian (`event_type`) beserta isi payload mentah (`raw_payload`), kode status HTTP/gateway (`status_code`), alamat IP pengirim (`ip_address`), dan hasil validasi tanda tangan keamanan (`signature_valid`).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'payment_logs'` |
| **`$fillable`** | `'order_number'`, `'event_type'`, `'status_code'`, `'raw_payload'`, `'ip_address'`, `'signature_valid'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key log pembayaran |
| `$order_number` | `string` | Nomor pesanan referensi dari payload |
| `$event_type` | `string` | Jenis event notifikasi/webhook |
| `$status_code` | `string\|null` | Kode status yang diterima (nullable) |
| `$raw_payload` | `string` | Isi payload mentah notifikasi/webhook |
| `$ip_address` | `string\|null` | Alamat IP pengirim webhook (nullable) |
| `$signature_valid` | `int` | Penanda apakah signature webhook valid |
| `$created_at` | `string` | Waktu pencatatan log |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/PaymentLog.php`.

*(Berdasarkan docblock `@property`, keterkaitan log ke pesanan menggunakan kolom `order_number`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Keamanan & Verifikasi Webhook**: Menyimpan `ip_address` dan `signature_valid` agar sistem memiliki bukti apakah suatu webhook berasal dari sumber tepercaya dengan signature sah.
- **Audit Trail yang Tidak Diubah (*Immutable*)**: Setiap webhook masuk dicatat sebagai baris baru lengkap dengan `raw_payload`, memudahkan investigasi apabila terjadi sengketa pembayaran atau kegagalan sinkronisasi.
- **Korelasi via `order_number`**: Memungkinkan pelacakan kronologis seluruh event webhook untuk satu transaksi tertentu.
- **Poin Presentasi**:
  - *"`PaymentLog` adalah immutable audit trail yang mencatat seluruh payload webhook mentah, IP pengirim, dan status validasi signature (`signature_valid`)."*
  - *"Keberadaan log ini krusial untuk keamanan integrasi pembayaran dan audit forensik apabila terjadi anomali transaksi."*
