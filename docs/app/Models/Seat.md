# Seat

- **Path Sumber**: `app/Models/Seat.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `seats`
- **Peran Utama**: Model master representasi fisik kursi di dalam suatu studio bioskop.

---

## 1. Gambaran Umum & Konsep Sederhana

`Seat` merepresentasikan **kursi fisik permanen** yang terpasang di sebuah studio (`studio_id`), lengkap dengan label baris (`row_label`, misalnya A, B, C), nomor kursi (`seat_number`), tipe kursi (`seat_type`), dan status aktif/tidaknya kursi tersebut (`is_active`).

Docblock pada file ini memuat aturan arsitektur yang sangat penting: **dilarang keras menyimpan status `LOCKED` atau `BOOKED` pada tabel master `seats`**. Alasannya sederhana: satu kursi fisik yang sama dipakai untuk banyak jadwal tayang (`Showtime`) yang berbeda, sehingga status ketersediaan kursi selalu dihitung secara dinamis per `showtime_id` dari `seat_holds` dan `order_items`.

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'seats'` |
| **`$fillable`** | `'studio_id'`, `'row_label'`, `'seat_number'`, `'seat_type'`, `'is_active'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key kursi |
| `$studio_id` | `int` | ID studio tempat kursi berada (`studios`) |
| `$row_label` | `string` | Label baris kursi |
| `$seat_number` | `int` | Nomor urut kursi pada baris tersebut |
| `$seat_type` | `string` | Kategori/tipe kursi |
| `$is_active` | `int` | Penanda apakah kursi fisik aktif digunakan |
| `$created_at` | `string` | Waktu pembuatan data |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Seat.php`.

*(Berdasarkan docblock `@property`, model ini merujuk ke `Studio` melalui `studio_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Peta Tata Letak Studio**: Menyediakan data fisik kursi (`row_label`, `seat_number`, `seat_type`) untuk dirender sebagai denah pemilihan kursi di antarmuka pengguna.
- **Prinsip Integritas Data (*Stateless Availability on Master Table*)**: Status kursi tidak disimpan di `seats`, melainkan dievaluasi secara dinamis berdasarkan `showtime_id`, `seat_holds`, dan `order_items`. Ini mencegah bentrok antar jadwal tayang di studio yang sama.
- **Manajemen Kursi Rusak/Nonaktif**: Kolom `is_active` memungkinkan menonaktifkan kursi tertentu (misal sedang perbaikan) tanpa mengubah struktur denah studio.
- **Poin Presentasi**:
  - *"`Seat` adalah master data fisik kursi per studio—bukan penyimpan status booking."*
  - *"Poin arsitektur kunci: status tersedia/terkunci/terpesan tidak ditaruh di tabel `seats`, melainkan dihitung dinamis per `showtime_id` lewat `seat_holds` dan `order_items`."*
