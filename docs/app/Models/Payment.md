# Payment

- **Path Sumber**: `app/Models/Payment.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `payments`
- **Peran Utama**: Model transaksi pembayaran yang menyimpan status, token, nominal, dan respons dari payment gateway (Midtrans).

---

## 1. Gambaran Umum & Konsep Sederhana

`Payment` merepresentasikan **catatan pembayaran** untuk sebuah `Order`. Di dalamnya tersimpan data integrasi dengan Midtrans seperti `snap_token`, metode pembayaran (`payment_type`), status transaksi (`transaction_status`), status deteksi fraud (`fraud_status`), ID transaksi Midtrans (`midtrans_transaction_id`), nominal tagihan (`gross_amount`), waktu pelunasan (`settlement_time`), hingga respons mentah JSON (`raw_response_json`).

Dengan model ini, detail teknis payment gateway terpisah rapi dari tabel `orders`.

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'payments'` |
| **`$fillable`** | `'order_id'`, `'snap_token'`, `'payment_type'`, `'transaction_status'`, `'fraud_status'`, `'midtrans_transaction_id'`, `'gross_amount'`, `'settlement_time'`, `'raw_response_json'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key pembayaran |
| `$order_id` | `int` | ID pesanan terkait (`orders`) |
| `$snap_token` | `string\|null` | Token Midtrans Snap untuk antarmuka pembayaran (nullable) |
| `$payment_type` | `string\|null` | Jenis/metode pembayaran yang digunakan (nullable) |
| `$transaction_status` | `string` | Status transaksi pembayaran |
| `$fraud_status` | `string\|null` | Status evaluasi fraud dari gateway (nullable) |
| `$midtrans_transaction_id` | `string\|null` | ID transaksi unik dari Midtrans (nullable) |
| `$gross_amount` | `float` | Nominal kotor pembayaran |
| `$settlement_time` | `string\|null` | Waktu penyelesaian/pelunasan pembayaran (nullable) |
| `$raw_response_json` | `string\|null` | Payload JSON mentah respons gateway (nullable) |
| `$created_at` | `string` | Waktu pembuatan record |
| `$updated_at` | `string` | Waktu pembaruan terakhir record |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Payment.php`.

*(Berdasarkan docblock `@property`, model ini terhubung ke `Order` melalui `order_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Integrasi Midtrans Snap**: Menyimpan `snap_token` untuk memunculkan popup/halaman pembayaran, serta `midtrans_transaction_id` dan `payment_type` setelah transaksi diproses.
- **Sinkronisasi Status Pembayaran**: Kolom `transaction_status`, `fraud_status`, dan `settlement_time` menjadi penentu apakah `Order` sudah boleh dikonversi menjadi `Ticket`.
- **Jejak Debugging Gateway**: `raw_response_json` menyimpan respons utuh terakhir dari gateway bila dibutuhkan pengecekan ulang.
- **Poin Presentasi**:
  - *"Model `Payment` memisahkan detail integrasi payment gateway (Midtrans Snap, status transaksi, fraud status, dan `raw_response_json`) dari model `Order`."*
  - *"Data `settlement_time` dan `transaction_status` menjadi pemicu utama dalam alur pelunasan tiket."*
