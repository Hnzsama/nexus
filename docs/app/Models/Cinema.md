# Cinema

- **Path Sumber**: `app/Models/Cinema.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `cinemas`
- **Peran Utama**: Model master cabang/lokasi bioskop tempat studio dan jadwal tayang beroperasi.

---

## 1. Gambaran Umum & Konsep Sederhana

`Cinema` merepresentasikan entitas **cabang bioskop fisik** di dalam sistem (sebagai turunan dari `Core\Database\Model`). Bayangkan model ini sebagai data induk lokasi bioskop—berisi kode cabang, nama bioskop, kota, alamat lengkap, serta status aktif/tidaknya cabang tersebut.

Dalam hirarki data teater, `Cinema` berada di level paling atas untuk lokasi penayangan sebelum diturunkan ke ruangan studio (`Studio`) dan kursi (`Seat`).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'cinemas'` |
| **`$fillable`** | `'code'`, `'name'`, `'city'`, `'address'`, `'is_active'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key record bioskop |
| `$code` | `string` | Kode unik identitas cabang bioskop |
| `$name` | `string` | Nama bioskop |
| `$city` | `string` | Kota lokasi bioskop |
| `$address` | `string` | Alamat lengkap bioskop |
| `$is_active` | `int` | Penanda status aktif cabang bioskop |
| `$created_at` | `string` | Waktu pembuatan data |
| `$updated_at` | `string` | Waktu pembaruan terakhir data |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/Cinema.php`.

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Fondasi Lokasi Penayangan**: Pengguna memilih cabang bioskop (`cinemas`) atau melihat jadwal berdasarkan lokasi kota dan nama bioskop.
- **Hierarki Teater yang Bersih**: `Cinema` menyimpan identitas lokasi dan status operasional (`is_active`), sementara kapasitas dan tipe ruangan dikelola terpisah di model `Studio` (yang memiliki `cinema_id`).
- **Kontrol Operasional Cabang**: Kolom `is_active` memudahkan pengelola menonaktifkan cabang bioskop tertentu tanpa harus menghapus data historis transaksi.
- **Poin Presentasi**:
  - *"Model `Cinema` adalah root lokasi fisik bioskop yang menyimpan kode, nama, kota, alamat, dan status aktif."*
  - *"Model ini tetap ramping (pure Active Record mapping ke tabel `cinemas`) tanpa logika bisnis tercampur di dalamnya."*
