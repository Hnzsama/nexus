# Showtime

- **Path Sumber**: `app/Models/Showtime.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `showtimes`
- **Peran Utama**: Model jadwal penayangan film di sebuah studio pada rentang waktu dan harga dasar tertentu.

---

## 1. Gambaran Umum & Konsep Sederhana

`Showtime` adalah **titik temu antara film dan ruangan studio pada waktu tertentu**. Jika `Movie` menjawab *"film apa?"* dan `Studio` menjawab *"di ruangan mana?"*, maka `Showtime` menjawab *"kapan tayang dan berapa harga dasarnya?"*.

Model ini menyimpan `movie_id`, `studio_id`, waktu mulai (`start_time`), waktu selesai (`end_time`), harga dasar tiket (`base_price`), dan status jadwal (`status`).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'showtimes'` |
| **`$fillable`** | `'movie_id'`, `'studio_id'`, `'start_time'`, `'end_time'`, `'base_price'`, `'status'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key jadwal tayang |
| `$movie_id` | `int` | ID film yang ditayangkan (`movies`) |
| `$studio_id` | `int` | ID studio tempat penayangan (`studios`) |
| `$start_time` | `string` | Waktu mulai penayangan |
| `$end_time` | `string` | Waktu selesai penayangan |
| `$base_price` | `float` | Harga dasar tiket untuk jadwal ini |
| `$status` | `string` | Status jadwal penayangan |
| `$created_at` | `string` | Waktu pembuatan data |
| `$updated_at` | `string` | Waktu pembaruan terakhir data |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Showtime.php`.

*(Berdasarkan docblock `@property`, model ini merujuk ke `Movie` via `movie_id` dan `Studio` via `studio_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Penghubung Katalog Film & Infrastruktur Bioskop**: Mengikat `movie_id` dan `studio_id` menjadi sesi penayangan yang bisa dibeli pelanggan.
- **Konteks Ketersediaan Kursi & Pemesanan**: Baik `SeatHold` maupun `Order` selalu terikat ke `showtime_id`, karena ketersediaan kursi dan transaksi tiket hanya valid untuk satu sesi tayang spesifik.
- **Acuan Harga Dasar**: `base_price` menjadi nilai awal sebelum dikombinasikan dengan aturan harga (seperti `PricingTier`) saat menghitung harga item pesanan.
- **Poin Presentasi**:
  - *"Model `Showtime` menghubungkan `Movie` dan `Studio` dengan rentang `start_time`–`end_time` serta `base_price`, menjadi unit sesi yang dipilih user saat memesan kursi."*
