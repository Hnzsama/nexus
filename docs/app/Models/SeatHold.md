# SeatHold

- **Path Sumber**: `app/Models/SeatHold.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `seat_holds`
- **Peran Utama**: Model penguncian sementara kursi (*Pessimistic Lock & Time-to-Live*) selama proses checkout berlangsung.

---

## 1. Gambaran Umum & Konsep Sederhana

`SeatHold` adalah mekanisme **"pegang kursi sementara"** agar dua penonton tidak bisa membeli kursi yang sama di jadwal tayang yang sama secara bersamaan. Sesuai docblock-nya (*"Model state penguncian sementara kursi (Pessimistic Lock & Time-to-Live)"*), setiap baris mencatat kursi mana (`seat_id`), untuk jadwal mana (`showtime_id`), oleh siapa (`user_id`), untuk pesanan mana (`order_id`), kapan mulai ditahan (`held_at`), dan kapan batas waktunya habis (`expires_at`).

Status `SeatHold` dapat bernilai `'HELD'` (sedang dikunci sementara), `'RELEASED'` (dilepaskan karena batal/kedaluwarsa), atau `'CONVERTED'` (berhasil dikonversi menjadi pembelian sah).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'seat_holds'` |
| **`$fillable`** | `'showtime_id'`, `'seat_id'`, `'order_id'`, `'user_id'`, `'status'`, `'held_at'`, `'expires_at'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key record penguncian kursi |
| `$showtime_id` | `int` | ID jadwal tayang (`showtimes`) |
| `$seat_id` | `int` | ID kursi yang dikunci (`seats`) |
| `$order_id` | `int` | ID pesanan terkait (`orders`) |
| `$user_id` | `int` | ID pengguna yang menahan kursi (`users`) |
| `$status` | `string` | Status lock: `'HELD'`, `'RELEASED'`, `'CONVERTED'` |
| `$held_at` | `string` | Waktu mulai penguncian kursi |
| `$expires_at` | `string` | Batas waktu kedaluwarsa penguncian (TTL) |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/SeatHold.php`.

*(Berdasarkan docblock `@property`, model ini memiliki referensi ke `showtime_id`, `seat_id`, `order_id`, dan `user_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Pencegahan *Double Booking***: Menjamin kursi yang sedang dalam proses pembayaran oleh satu user tidak dapat dipilih user lain untuk `showtime_id` yang sama.
- **Mekanisme *Time-to-Live* (TTL)**: Kolom `held_at` dan `expires_at` memberi batas waktu jelas; jika pengguna tidak menyelesaikan pembayaran hingga `expires_at`, kursi dapat berstatus `'RELEASED'` agar bisa dibeli pengguna lain.
- **Transisi ke Pembelian Sah**: Saat pembayaran berhasil, status hold berubah menjadi `'CONVERTED'`.
- **Poin Presentasi**:
  - *"`SeatHold` mengimplementasikan pessimistic seat locking berbasis TTL (`held_at` & `expires_at`) per kombinasi `showtime_id` dan `seat_id`."*
  - *"Siklus statusnya jelas: `'HELD'` saat checkout, `'RELEASED'` jika batal/timeout, dan `'CONVERTED'` setelah pembayaran lunas."*
