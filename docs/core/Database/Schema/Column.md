# Column

- **Path Sumber**: `core/Database/Schema/Column.php`
- **Namespace**: `Core\Database\Schema`
- **Peran Utama**: Representasi satu definisi kolom tabel database yang mendukung *fluent modifiers* (`nullable`, `default`, `unique`, `primary`, `autoIncrement`).

---

## 1. Gambaran Umum & Konsep Sederhana

`Column` adalah objek data sederhana (*Value/Builder Object*) yang menyimpan seluruh spesifikasi dari satu kolom di tabel database—seperti namanya, tipe datanya, panjang karakternya, apakah boleh bernilai `NULL`, nilai bawaannya, serta apakah kolom tersebut `UNIQUE` atau `PRIMARY KEY`.

Setiap kali Anda memanggil method seperti `$table->string('email')` di `Blueprint`, `Blueprint` mengembalikan objek `Column`. Berkat pola *fluent interface* (setiap modifier mengembalikan `$this`), Anda bisa langsung menyambung pemanggilannya menjadi `$table->string('email')->unique()->nullable()`.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$name` | `public` (constructor promotion) | `string` | *(Wajib)* | Nama kolom pada tabel. |
| `$type` | `public` (constructor promotion) | `string` | *(Wajib)* | Tipe abstrak kolom (misal `'id'`, `'string'`, `'text'`, `'integer'`, `'bigInteger'`, `'boolean'`, `'dateTime'`). |
| `$length` | `public` (constructor promotion) | `?int` | `null` | Panjang kolom (misal panjang `VARCHAR`). |
| `$nullable` | `public` | `bool` | `false` | Menandakan apakah kolom boleh bernilai `NULL`. |
| `$default` | `public` | `mixed` | `null` | Nilai default kolom jika diaktifkan. |
| `$hasDefault` | `public` | `bool` | `false` | Penanda eksplisit bahwa kolom memiliki nilai default (membedakan "tanpa default" dengan `default(null)`). |
| `$unique` | `public` | `bool` | `false` | Menandakan apakah kolom memiliki constraint `UNIQUE`. |
| `$primary` | `public` | `bool` | `false` | Menandakan apakah kolom merupakan Primary Key. |
| `$autoIncrement` | `public` | `bool` | `false` | Menandakan apakah kolom bersifat auto-increment. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### `__construct(public string $name, public string $type, public ?int $length = null)`
- **Visibilitas**: `public`
- **Fungsi**: Menginisialisasi identitas dasar kolom berupa nama, tipe, dan panjang opsional.

### `nullable(bool $value = true): self`
- **Visibilitas**: `public`
- **Fungsi**: Mengatur `$this->nullable = $value` dan mengembalikan `$this`.

### `default(mixed $value): self`
- **Visibilitas**: `public`
- **Fungsi**: Mengatur nilai bawaan `$this->default = $value`, menyalakan penanda `$this->hasDefault = true`, dan mengembalikan `$this`.

### `unique(bool $value = true): self`
- **Visibilitas**: `public`
- **Fungsi**: Mengatur `$this->unique = $value` dan mengembalikan `$this`.

### `primary(bool $value = true): self`
- **Visibilitas**: `public`
- **Fungsi**: Mengatur `$this->primary = $value` dan mengembalikan `$this`.

### `autoIncrement(bool $value = true): self`
- **Visibilitas**: `public`
- **Fungsi**: Mengatur `$this->autoIncrement = $value` dan mengembalikan `$this`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\Schema\Column;

// Biasanya dibuat secara internal oleh Blueprint:
$emailColumn = (new Column('email', 'string', 150))
    ->unique()
    ->nullable(false);

$roleColumn = (new Column('role', 'string', 30))
    ->default('member');
```

**Interaksi dengan Komponen Lain**:
- Dibuat dan dikumpulkan oleh `Core\Database\Schema\Blueprint`.
- Dibaca properti publiknya oleh `Blueprint::compileColumn()` saat menyusun string DDL SQL.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Fluent API (`return $this`)**: Seluruh method modifier mengembalikan `$this`, sehingga konfigurasi kolom dapat dirangkai dalam satu baris yang rapi.
- **Pemisahan `$default` dan `$hasDefault`**: Keberadaan flag `$hasDefault` memastikan nilai `default(null)` tetap dikenali sebagai `DEFAULT NULL`, bukan dianggap "tidak punya nilai default".
- **Struktur Ringan**: Semua properti bersifat `public` agar `Blueprint` dapat langsung membacanya saat proses kompilasi SQL tanpa boilerplate getter.
