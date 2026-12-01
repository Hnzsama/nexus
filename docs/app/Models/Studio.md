# Studio

- **Path Sumber**: `app/Models/Studio.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `studios`
- **Peran Utama**: Model ruangan teater/studio di dalam suatu cabang bioskop (`Cinema`).

---

## 1. Gambaran Umum & Konsep Sederhana

`Studio` merepresentasikan **ruangan pemutaran film** di dalam sebuah cabang bioskop (`cinema_id`). Setiap studio memiliki nama (`name`, misalnya Studio 1), jenis/kelas studio (`studio_type`, misalnya reguler atau tipe khusus), serta kapasitas jumlah kursi (`capacity`).

Di dalam struktur data teater, `Studio` berada di antara `Cinema` (cabang bioskop) dan `Seat` (daftar kursi fisik di ruangan tersebut), serta menjadi lokasi penyelenggaraan `Showtime`.

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'studios'` |
| **`$fillable`** | `'cinema_id'`, `'name'`, `'studio_type'`, `'capacity'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key studio |
| `$cinema_id` | `int` | ID cabang bioskop induk (`cinemas`) |
| `$name` | `string` | Nama/nomor studio |
| `$studio_type` | `string` | Tipe atau kelas studio |
| `$capacity` | `int` | Kapasitas total kursi studio |
| `$created_at` | `string` | Waktu pembuatan data |
| `$updated_at` | `string` | Waktu pembaruan terakhir data |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Studio.php`.

*(Berdasarkan docblock `@property`, model ini merujuk ke `Cinema` melalui `cinema_id`.)*

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Sub-unit Operasional `Cinema`**: Satu bioskop dapat memiliki banyak studio dengan tipe (`studio_type`) dan kapasitas (`capacity`) yang berbeda.
- **Induk Denah Kursi & Jadwal**: Kursi fisik (`Seat`) terikat pada `studio_id`, dan penayangan film (`Showtime`) dijadwalkan per `studio_id` sehingga bentrok jadwal ruangan bisa dihindari.
- **Poin Presentasi**:
  - *"Model `Studio` memetakan setiap ruangan teater di bawah `Cinema`, lengkap dengan `studio_type` dan `capacity` sebagai wadah bagi `Seat` dan `Showtime`."*
