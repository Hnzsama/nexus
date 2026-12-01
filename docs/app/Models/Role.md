# Role

- **Path Sumber**: `app/Models/Role.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `roles`
- **Peran Utama**: Model peran (*role*) pengguna dalam sistem (misalnya `'admin'` dan `'customer'`) untuk kontrol hak akses.

---

## 1. Gambaran Umum & Konsep Sederhana

`Role` merepresentasikan **daftar peran pengguna** di dalam aplikasi (`Core\Database\Model`). Bayangkan model ini sebagai label jabatan atau tingkat akses: setiap pengguna (`User`) dapat dikaitkan dengan sebuah peran seperti `admin` (pengelola sistem) atau `customer` (pembeli tiket).

Selain memetakan tabel `roles`, model ini mendefinisikan konstanta nama role bawaan serta satu method relasi untuk mengambil seluruh pengguna yang memiliki peran tersebut.

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'roles'` |
| **`$fillable`** | `'name'`, `'display_name'`, `'description'` |
| **`$hidden`** | Tidak didefinisikan di file |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | `public const ADMIN = 'admin';`<br>`public const CUSTOMER = 'customer';` |

### Daftar Properti (`@property` pada Docblock)

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int\|string` | Primary key role |
| `$name` | `string` | Nama kode/identitas role (misal `'admin'`, `'customer'`) |
| `$display_name` | `string` | Nama tampilan role yang ramah dibaca |
| `$description` | `string\|null` | Deskripsi peran (nullable) |
| `$created_at` | `string` | Waktu pembuatan data |
| `$updated_at` | `string` | Waktu pembaruan terakhir data |

---

## 3. Relasi & Method Helper

Method yang didefinisikan di dalam `app/Models/Role.php`:

- **`users(): array`** (Relasi *one-to-many* ke `User`)
  - Mengambil seluruh instance `User` yang memiliki `role_id` sesuai `$this->id` melalui query `User::where('role_id', $this->id)->get()`.
  - Nilai kembalian: `User[]` (array of `User`).

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Standarisasi Nama Role via Konstanta**: Konstanta `Role::ADMIN` (`'admin'`) dan `Role::CUSTOMER` (`'customer'`) mencegah typo string peran di kode kontrol akses.
- **Relasi Dua Arah dengan `User`**: `Role::users()` membalikkan pencarian dari sisi peran ke daftar penggunanya, melengkapi `User::roleModel()`.
- **Poin Presentasi**:
  - *"Model `Role` mengatur identitas peran pengguna dengan konstanta `ADMIN` dan `CUSTOMER` serta menyediakan method `users()` untuk mengambil daftar pengguna per role."*
