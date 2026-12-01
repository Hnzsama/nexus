# Movie

- **Path Sumber**: `app/Models/Movie.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `movies`
- **Peran Utama**: Model katalog film yang menyimpan informasi utama film, media promosi, durasi, batas usia, dan status penayangan.

---

## 1. Gambaran Umum & Konsep Sederhana

`Movie` merepresentasikan **entitas film** yang dikelola dan ditayangkan di aplikasi bioskop (turunan dari `Core\Database\Model`). Sederhananya, model ini adalah "kartu katalog film" yang memuat judul, slug URL, sinopsis, durasi dalam menit, rating usia, tautan poster dan trailer, serta status film.

Data dari `Movie` menjadi rujukan utama pada halaman daftar film maupun saat penyusunan jadwal tayang (`Showtime`).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'movies'` |
| **`$fillable`** | `'title'`, `'slug'`, `'synopsis'`, `'duration_minutes'`, `'age_rating'`, `'poster_url'`, `'trailer_url'`, `'status'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key film |
| `$title` | `string` | Judul film |
| `$slug` | `string` | Slug ramah-URL untuk identitas film |
| `$synopsis` | `string\|null` | Ringkasan cerita film (opsional/nullable) |
| `$duration_minutes` | `int` | Durasi film dalam satuan menit |
| `$age_rating` | `string` | Klasifikasi batas usia penonton |
| `$poster_url` | `string\|null` | URL gambar poster film (opsional/nullable) |
| `$trailer_url` | `string\|null` | URL video trailer film (opsional/nullable) |
| `$status` | `string` | Status penayangan/ketersediaan film |
| `$created_at` | `string` | Waktu pembuatan data |
| `$updated_at` | `string` | Waktu pembaruan terakhir data |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Movie.php`.

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Titik Awal Penjelajahan Pengguna**: Pelanggan pertama kali berinteraksi dengan katalog `Movie` (judul, poster, sinopsis, rating usia, trailer) sebelum memilih jadwal tayang.
- **Dasar Penjadwalan Studio**: Atribut `duration_minutes` menjadi acuan penting untuk menghitung rentang waktu tayang (`start_time` hingga `end_time`) pada model `Showtime`.
- **URL Bersih dengan Slug**: Kehadiran field `slug` mendukung routing halaman detail film yang rapi dan mudah dibaca.
- **Poin Presentasi**:
  - *"Model `Movie` menyimpan seluruh metadata katalog film, termasuk `duration_minutes`, `age_rating`, media poster/trailer, dan `status`."*
  - *"Pemisahan `Movie` dari `Showtime` memungkinkan satu film dijadwalkan berkali-kali di berbagai studio dan jam tayang."*
