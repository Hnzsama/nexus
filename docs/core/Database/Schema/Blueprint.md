# Blueprint

- **Path Sumber**: `core/Database/Schema/Blueprint.php`
- **Namespace**: `Core\Database\Schema`
- **Peran Utama**: Skema builder tabel database untuk mendefinisikan kolom secara deklaratif dan mengompilasinya menjadi query SQL `CREATE TABLE` sesuai dialek DBMS.

---

## 1. Gambaran Umum & Konsep Sederhana

`Blueprint` ibarat "cetak biru arsitek" untuk sebuah tabel database. Ketika Anda memanggil `Schema::create('users', function (Blueprint $table) { ... })`, Anda sebenarnya sedang mengisi daftar kolom ke dalam objek `Blueprint`.

Anda cukup memanggil method ramah-developer seperti `$table->id()`, `$table->string('email')->unique()`, dan `$table->timestamps()`. Setelah definisi selesai, `Blueprint::toSql($driver)` akan menerjemahkan seluruh kolom tersebut menjadi sintaks `CREATE TABLE IF NOT EXISTS ...` yang sesuai untuk SQLite, PostgreSQL, maupun MySQL.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$columns` | `protected` | `array<int, Column>` | `[]` | Kumpulan objek `Column` yang didaftarkan pada tabel. |
| `$table` | `protected` (via constructor promotion) | `string` | *(Wajib di `__construct`)* | Nama tabel yang sedang didefinisikan. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### `__construct(protected string $table)`
- **Visibilitas**: `public`
- **Fungsi**: Menyimpan nama tabel target ke properti `$this->table`.

### Method Pembuat Kolom
Setiap method di bawah ini membuat objek `Column` baru, menambahkannya ke `$this->columns`, lalu mengembalikan objek `Column` tersebut (kecuali `timestamps()`) agar bisa dirangkai dengan modifier seperti `->nullable()` atau `->unique()`:
- **`id(string $name = 'id'): Column`**: Membuat `Column($name, 'id')`, memanggil `->primary()->autoIncrement()`, menyimpannya ke `$columns`, lalu mengembalikannya.
- **`string(string $name, int $length = 255): Column`**: Membuat kolom bertipe `'string'` dengan panjang default `255`.
- **`text(string $name): Column`**: Membuat kolom bertipe `'text'`.
- **`integer(string $name): Column`**: Membuat kolom bertipe `'integer'`.
- **`bigInteger(string $name): Column`**: Membuat kolom bertipe `'bigInteger'`.
- **`boolean(string $name): Column`**: Membuat kolom bertipe `'boolean'`.
- **`dateTime(string $name): Column`**: Membuat kolom bertipe `'dateTime'`.
- **`timestamps(): void`**: Shortcut yang langsung menambahkan dua kolom tidak nullable: `dateTime('created_at')->nullable(false)` dan `dateTime('updated_at')->nullable(false)`.

### `toSql(string $driver): string`
- **Visibilitas**: `public`
- **Fungsi**: Mengompilasi seluruh kolom menjadi query SQL `CREATE TABLE IF NOT EXISTS`.
- **Alur Logika**:
  1. Memanggil `$this->compileColumn($column, $driver)` untuk setiap item di `$this->columns`.
  2. Menggabungkan seluruh definisi kolom dengan pemisah `",\n    "`.
  3. Membungkusnya dengan template `CREATE TABLE IF NOT EXISTS {$this->table} (...)`:
     - `'sqlite'` dan `'pgsql'`: diakhiri `);`
     - `default` (MySQL/MariaDB): diakhiri `) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;`

### `compileColumn(Column $column, string $driver): string`
- **Visibilitas**: `protected`
- **Fungsi**: Mengonversi satu objek `Column` menjadi potongan DDL SQL sesuai driver.
- **Alur Logika**:
  1. Jika `$column->type === 'id'`, langsung menghasilkan sintaks primary key auto-increment:
     - `'sqlite'`: `INTEGER PRIMARY KEY AUTOINCREMENT`
     - `'pgsql'`: `SERIAL PRIMARY KEY`
     - `default`: `INT AUTO_INCREMENT PRIMARY KEY`
  2. Memetakan tipe data lain:
     - `'string'` -> `VARCHAR(<length ?? 255>)`
     - `'text'` -> `TEXT`
     - `'integer'` -> `INTEGER` (sqlite) / `INT` (lainnya)
     - `'bigInteger'` -> `INTEGER` (sqlite) / `BIGINT` (lainnya)
     - `'boolean'` -> `INTEGER` (sqlite) / `BOOLEAN` (pgsql) / `TINYINT(1)` (lainnya)
     - `'dateTime'` -> `TIMESTAMP` (pgsql) / `DATETIME` (lainnya)
     - `default` -> `VARCHAR(255)`
  3. Menambahkan modifier `NULL` atau `NOT NULL` berdasarkan `$column->nullable`.
  4. Jika `$column->hasDefault` bernilai `true`, menambahkan `DEFAULT ...` (boolean dikonversi ke `'TRUE'`/`'FALSE'` untuk `pgsql` atau `'1'`/`'0'` untuk driver lain; string dibungkus tanda petik tunggal; `null` menjadi `'NULL'`).
  5. Jika `$column->unique` bernilai `true`, menambahkan `UNIQUE`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\Schema\Blueprint;

$blueprint = new Blueprint('products');
$blueprint->id();
$blueprint->string('sku', 50)->unique();
$blueprint->string('name');
$blueprint->integer('stock')->default(0);
$blueprint->boolean('is_active')->default(true);
$blueprint->text('description')->nullable();
$blueprint->timestamps();

$sqliteSql = $blueprint->toSql('sqlite');
$mysqlSql = $blueprint->toSql('mysql');
```

**Interaksi dengan Komponen Lain**:
- Membuat dan mengelola kumpulan objek `Core\Database\Schema\Column`.
- Diinstansiasi dan dieksekusi oleh `Core\Database\Schema\Schema::create()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Deklaratif & Fluent**: Developer mendefinisikan struktur tabel layaknya kode PHP biasa, sambil tetap bisa merangkai modifier per kolom (`->nullable()`, `->default()`, `->unique()`).
- **Kompilasi Multi-Driver Otomatis**: Tipe data seperti `id`, `boolean`, `dateTime`, hingga nilai default boolean (`TRUE`/`FALSE` vs `1`/`0`) dan `ENGINE=InnoDB` otomatis disesuaikan menurut driver target.
- **Aman untuk Eksekusi Ulang**: Selalu menghasilkan `CREATE TABLE IF NOT EXISTS`, sehingga pemanggilan seperti `Migrator::ensureMigrationsTable()` aman dijalankan berkali-kali.
