# PricingTier

- **Path Sumber**: `app/Models/PricingTier.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `pricing_tiers`
- **Peran Utama**: Model aturan tingkatan harga (pengali dan biaya tambahan) untuk perhitungan tarif tiket dinamis.

---

## 1. Gambaran Umum & Konsep Sederhana

`PricingTier` merepresentasikan **lapisan/kategori aturan harga** yang memodifikasi harga dasar tiket (`base_price` pada `Showtime`). Bayangkan fitur seperti tarif akhir pekan, tipe studio premium, atau kategori kursi khusus: alih-alih menulis angka harga secara kaku di banyak tempat, sistem menyimpan formula sederhana berupa faktor pengali (`multiplier`) dan biaya tambahan (`surcharge`).

Model ini juga dilengkapi kode unik (`code`), nama (`name`), deskripsi (`description`), serta status aktif (`is_active`).

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'pricing_tiers'` |
| **`$fillable`** | `'code'`, `'name'`, `'multiplier'`, `'surcharge'`, `'description'`, `'is_active'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int` | Primary key pricing tier |
| `$code` | `string` | Kode unik aturan harga |
| `$name` | `string` | Nama tingkatan harga |
| `$multiplier` | `float` | Faktor pengali harga dasar |
| `$surcharge` | `float` | Biaya tambahan nominal tetap |
| `$description` | `string\|null` | Penjelasan aturan harga (nullable) |
| `$is_active` | `int` | Penanda status aktif aturan harga |
| `$created_at` | `string` | Waktu pembuatan data |
| `$updated_at` | `string` | Waktu pembaruan terakhir data |

---

## 3. Relasi & Method Helper

Tidak ada method relasi maupun method helper yang didefinisikan langsung di dalam file `app/Models/PricingTier.php`.

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Fleksibilitas Penetapan Harga**: Kombinasi `multiplier` dan `surcharge` mendukung variasi harga tanpa harus mengubah `base_price` jadwal tayang secara manual satu per satu.
- **Aktivasi Terkontrol**: Kolom `is_active` mempermudah mengaktifkan atau menonaktifkan skema tarif tertentu kapan saja.
- **Poin Presentasi**:
  - *"Model `PricingTier` menyediakan komponen penyesuaian harga berbasis data (`multiplier` dan `surcharge`), sehingga struktur tarif mudah dikelola tanpa hardcode."*
