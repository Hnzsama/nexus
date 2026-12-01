# Ticket

- **Path Sumber**: `app/Models/Ticket.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `tickets`
- **Peran Utama**: Model tiket resmi bioskop yang diterbitkan setelah pembayaran transaksi lunas (*Settlement*), lengkap dengan token QR dan status check-in.

---

## 1. Gambaran Umum & Konsep Sederhana

`Ticket` merepresentasikan **e-ticket sah** yang diterima penonton setelah pembayaran diselesaikan. Sesuai docblock-nya (*"Tiket resmi bioskop pasca pelunasan transaksi (Settlement)"*), setiap tiket terhubung ke satu `OrderItem` (`order_item_id`)—artinya satu kursi yang sudah dibayar menghasilkan satu tiket resmi.

Di dalamnya terdapat kode tiket yang terbaca manusia (`ticket_code`), token unik untuk QR code (`qr_token`), status check-in (`checkin_status` bernilai `'UNCLAIMED'` atau `'CHECKED_IN'`), dan waktu check-in (`checked_in_at`).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'tickets'` |
| **`$fillable`** | `'order_item_id'`, `'ticket_code'`, `'qr_token'`, `'checkin_status'`, `'checked_in_at'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key tiket |
| `$order_item_id` | `int` | ID item pesanan terkait (`order_items`) |
| `$ticket_code` | `string` | Kode unik tiket |
| `$qr_token` | `string` | Token unik untuk verifikasi/scan QR |
| `$checkin_status` | `string` | Status check-in: `'UNCLAIMED'` atau `'CHECKED_IN'` |
| `$checked_in_at` | `string\|null` | Waktu tiket di-scan/check-in di pintu masuk (nullable) |
| `$created_at` | `string` | Waktu penerbitan tiket |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Ticket.php`.

*(Berdasarkan docblock `@property`, model ini merujuk ke `OrderItem` melalui `order_item_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Output Akhir Alur Pembelian**: Tiket hanya diterbitkan setelah status pembayaran mencapai pelunasan (*settlement*), terikat 1-ke-1 dengan `OrderItem`.
- **Validasi Masuk Studio**: Kombinasi `ticket_code`, `qr_token`, `checkin_status` (`'UNCLAIMED'` -> `'CHECKED_IN'`), dan `checked_in_at` mencegah tiket yang sama dipakai masuk lebih dari satu kali.
- **Poin Presentasi**:
  - *"`Ticket` adalah artefak akhir pasca-settlement yang terikat ke `order_item_id`, membawa `ticket_code`, `qr_token`, dan pelacakan check-in (`UNCLAIMED` / `CHECKED_IN`)."*
