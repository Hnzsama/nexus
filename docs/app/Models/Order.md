# Order

- **Path Sumber**: `app/Models/Order.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `orders`
- **Peran Utama**: Model header transaksi pemesanan tiket oleh pengguna untuk satu jadwal tayang tertentu.

---

## 1. Gambaran Umum & Konsep Sederhana

`Order` merepresentasikan **nota/pesanan utama** ketika seorang pengguna memesan kursi untuk suatu jadwal film (`Showtime`). Bayangkan `Order` sebagai "keranjang checkout" yang mengikat siapa pembelinya (`user_id`), jadwal mana yang dipilih (`showtime_id`), berapa total kursi (`total_seats`), total harga (`total_amount`), status pesanan (`status`), dan batas waktu pembayaran (`expires_at`).

Detail masing-masing kursi yang dipesan dalam satu `Order` dicatat di `OrderItem`, sedangkan status pembayarannya terhubung dengan `Payment`.

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'orders'` |
| **`$fillable`** | `'order_number'`, `'user_id'`, `'showtime_id'`, `'total_seats'`, `'total_amount'`, `'status'`, `'expires_at'`, `'paid_at'`, `'cancelled_at'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key pesanan |
| `$order_number` | `string` | Nomor/kode unik transaksi pesanan |
| `$user_id` | `int` | ID pengguna pemesan |
| `$showtime_id` | `int` | ID jadwal tayang yang dipesan |
| `$total_seats` | `int` | Jumlah kursi yang dipesan |
| `$total_amount` | `float` | Total nominal tagihan pesanan |
| `$status` | `string` | Status siklus hidup pesanan |
| `$expires_at` | `string` | Batas waktu kedaluwarsa pesanan |
| `$paid_at` | `string\|null` | Waktu pelunasan pesanan (nullable) |
| `$cancelled_at` | `string\|null` | Waktu pembatalan pesanan (nullable) |
| `$created_at` | `string` | Waktu pembuatan pesanan |
| `$updated_at` | `string` | Waktu pembaruan terakhir pesanan |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Order.php`.

*(Secara atribut berdasarkan docblock, `Order` menyimpan referensi `user_id` dan `showtime_id`, serta menjadi induk referensi bagi `OrderItem`, `SeatHold`, dan `Payment` melalui `order_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Pusat Orkestrasi Checkout**: `Order` menjadi titik temu antara pengguna (`user_id`), jadwal tayang (`showtime_id`), penguncian kursi (`SeatHold`), rincian kursi (`OrderItem`), dan transaksi pembayaran (`Payment`).
- **Kontrol Batas Waktu (TTL)**: Adanya `expires_at` bersama `paid_at` dan `cancelled_at` memudahkan pelacakan siklus hidup pesanan (menunggu bayar, lunas, batal, atau kedaluwarsa).
- **Nomor Order Unik**: Kolom `order_number` digunakan sebagai referensi lintas sistem, termasuk saat berintegrasi dengan payment gateway dan audit log (`PaymentLog`).
- **Poin Presentasi**:
  - *"Model `Order` adalah header transaksi yang mengikat user, showtime, total kursi, total tagihan, dan jejak waktu (`expires_at`, `paid_at`, `cancelled_at`)."*
  - *"Nomor unik `order_number` menjadi kunci pelacakan transaksi hingga proses pembayaran dan penerbitan tiket."*
