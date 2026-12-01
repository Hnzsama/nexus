# OrderItem

- **Path Sumber**: `app/Models/OrderItem.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `order_items`
- **Peran Utama**: Model item detail yang merepresentasikan satu kursi dan harganya di dalam sebuah `Order`.

---

## 1. Gambaran Umum & Konsep Sederhana

`OrderItem` adalah **baris rincian pesanan**. Jika `Order` adalah nota belanja utamanya, maka `OrderItem` adalah daftar per item di dalam nota tersebut—di mana setiap baris mewakili **satu kursi spesifik** (`seat_id`) beserta harga satuan (`price`) pada saat transaksi dibuat.

Pemisahan ini membuat satu pesanan yang berisi banyak kursi tetap terstruktur rapi, sekaligus menjadi dasar penerbitan tiket per kursi (`Ticket` memiliki `order_item_id`).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'order_items'` |
| **`$fillable`** | `'order_id'`, `'seat_id'`, `'price'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key item pesanan |
| `$order_id` | `int` | ID pesanan induk (`orders`) |
| `$seat_id` | `int` | ID kursi yang dipesan (`seats`) |
| `$price` | `float` | Harga kursi pada transaksi tersebut |
| `$created_at` | `string` | Waktu pembuatan record |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/OrderItem.php`.

*(Berdasarkan docblock `@property`, model ini memiliki foreign key `order_id` dan `seat_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Granularitas 1 Kursi = 1 Item**: Memungkinkan pelacakan harga per kursi (`price`) secara historis sehingga perubahan tarif di masa depan tidak mengubah nilai transaksi lama.
- **Jembatan ke Penerbitan Tiket**: Setiap `OrderItem` berhubungan langsung dengan penerbitan `Ticket` (`order_item_id`) setelah pembayaran dinyatakan lunas.
- **Dasar Validasi Ketersediaan Kursi**: Sesuai catatan pada `Seat.php`, status kursi dihitung secara dinamis dari `showtime_id`, `seat_holds`, dan `order_items`.
- **Poin Presentasi**:
  - *"Model `OrderItem` memecah satu `Order` menjadi rincian per kursi beserta harga historisnya (`price`)."*
  - *"Struktur ini memastikan setiap kursi yang dibeli dapat diterbitkan menjadi satu tiket terpisah."*
