# Migrator

- **Path Sumber**: `core/Database/Migrator.php`
- **Namespace**: `Core\Database`
- **Peran Utama**: Pengelola eksekusi, pelacakan *batch*, status, dan *rollback* file-file migrasi database.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika `Migration` adalah "buku instruksi" perubahan tabel untuk satu langkah tertentu, maka `Migrator` adalah "mandor"-nya. `Migrator` bertugas memeriksa tabel `migrations` di database untuk mengetahui file migrasi mana yang sudah dijalankan dan mana yang belum (*pending*).

Saat migrasi dijalankan (`run()`), `Migrator` memberi nomor *batch* yang sama untuk semua migrasi yang dieksekusi bersamaan. Jika suatu saat terjadi kesalahan atau ingin mundur satu langkah (`rollback()`), `Migrator` hanya akan membatalkan migrasi dari *batch* terakhir dengan urutan terbalik. Tersedia juga `fresh()` untuk menghapus semua tabel dan membangun ulang database dari awal, serta `status()` untuk melihat laporan lengkap kondisi migrasi.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$pdo` | `protected` | `PDO` | Diisi dari `Connection::getPdo()` jika `null` | Koneksi database aktif yang digunakan untuk menjalankan migrasi. |
| `$migrationsPath` | `protected` | `string` | `database/migrations` di root proyek | Lokasi direktori tempat file-file `.php` migrasi disimpan. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### `__construct(?PDO $pdo = null, ?string $migrationsPath = null)`
- **Visibilitas**: `public`
- **Fungsi**: Menginisialisasi instance `Migrator`.
- **Alur Logika**: Mengisi `$this->pdo` dengan `$pdo` atau `Connection::getPdo()`, dan mengisi `$this->migrationsPath` dengan `$migrationsPath` atau path `database/migrations` (via `base_path()` jika tersedia, atau `dirname(__DIR__, 2) . '/database/migrations'`).

### `ensureMigrationsTable(): void`
- **Visibilitas**: `public`
- **Fungsi**: Memastikan tabel pelacak `migrations` sudah ada di database.
- **Alur Logika**: Memanggil `Schema::create('migrations', ..., $this->pdo)` dengan kolom `id()`, `string('migration')`, `integer('batch')`, dan `dateTime('executed_at')`.

### `run(): array`
- **Visibilitas**: `public`
- **Fungsi**: Menjalankan seluruh file migrasi yang belum pernah dieksekusi dan mengembalikan daftar nama file yang berhasil dijalankan.
- **Alur Logika**:
  1. Memanggil `ensureMigrationsTable()`.
  2. Mengambil seluruh file dari `getMigrationFiles()` dan yang sudah jalan dari `getRanMigrations()`, lalu menghitung selisihnya dengan `array_diff($allFiles, $ranMigrations)`.
  3. Jika tidak ada yang *pending*, mengembalikan `[]`.
  4. Menghitung nomor batch baru lewat `getNextBatchNumber()`.
  5. Untuk setiap file pending: `require_once` file tersebut, mengubah nama file ke nama class via `resolveClassName($file)`, memvalidasi keberadaan class (melempar `RuntimeException` jika tidak ada), membuat instance dan memanggil `$migration->up($this->pdo)`, lalu mencatatnya ke tabel `migrations` (`migration`, `batch`, `executed_at`).

### `fresh(): array`
- **Visibilitas**: `public`
- **Fungsi**: Menghapus seluruh tabel di database lalu menjalankan ulang semua migrasi dari awal.
- **Alur Logika**: Memanggil `$this->dropAllTables()` diikuti `return $this->run()`.

### `dropAllTables(): void`
- **Visibilitas**: `public`
- **Fungsi**: Menghapus seluruh tabel pada database secara aman lintas driver (`sqlite`, `pgsql`, atau MySQL/MariaDB).
- **Alur Logika**:
  - **`sqlite`**: Mematikan `PRAGMA foreign_keys = OFF;`, mengambil tabel dari `sqlite_master` (`name NOT LIKE 'sqlite_%'`), menjalankan `DROP TABLE IF EXISTS "{$table}";` untuk setiap tabel, lalu menyalakan kembali `PRAGMA foreign_keys = ON;`.
  - **`pgsql`**: Mengambil daftar `tablename` dari `pg_tables WHERE schemaname = 'public'`, lalu menjalankan `DROP TABLE IF EXISTS "{$table}" CASCADE;`.
  - **MySQL / MariaDB**: Menjalankan `SET FOREIGN_KEY_CHECKS = 0;`, mengambil tabel dari `SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'`, menghapus setiap tabel dengan `DROP TABLE IF EXISTS \`{$table}\`;`, lalu mengembalikan `SET FOREIGN_KEY_CHECKS = 1;`.

### `rollback(): array`
- **Visibilitas**: `public`
- **Fungsi**: Membatalkan seluruh migrasi pada *batch* terakhir dan mengembalikan daftar file yang di-rollback.
- **Alur Logika**:
  1. Memanggil `ensureMigrationsTable()` dan memeriksa `getLastBatchNumber()`. Jika `0`, mengembalikan `[]`.
  2. Mengambil daftar migrasi pada batch tersebut dengan urutan `ORDER BY id DESC` (dieksekusi mundur).
  3. Untuk setiap migrasi: memuat file jika ada, menginstansiasi class-nya jika ditemukan, memanggil `$migration->down($this->pdo)`, lalu menghapus barisnya dari tabel `migrations`.

### `status(): array`
- **Visibilitas**: `public`
- **Fungsi**: Mengembalikan daftar status seluruh file migrasi (`migration`, `ran`, `batch`, `executed_at`).
- **Alur Logika**: Memastikan tabel `migrations` ada, membaca seluruh file migrasi, mencocokkannya dengan data yang tercatat di tabel `migrations`, lalu menyusun array status tiap file.

### `getMigrationFiles(): array`
- **Visibilitas**: `protected`
- **Fungsi**: Membaca semua file `*.php` di `$migrationsPath` (membuat direktori jika belum ada), mengambil nama dasar tanpa `.php`, dan mengurutkannya secara alfabetis (`sort()`).

### `getRanMigrations(): array`
- **Visibilitas**: `protected`
- **Fungsi**: Mengambil daftar kolom `migration` dari tabel `migrations` diurutkan berdasarkan `id ASC`.

### `getNextBatchNumber(): int`
- **Visibilitas**: `protected`
- **Fungsi**: Mengembalikan `getLastBatchNumber() + 1`.

### `getLastBatchNumber(): int`
- **Visibilitas**: `protected`
- **Fungsi**: Menjalankan `SELECT MAX(batch) as max_batch FROM migrations` dan mengembalikan nilainya sebagai `int` (default `0`).

### `resolveClassName(string $fileName): string`
- **Visibilitas**: `protected`
- **Fungsi**: Mengonversi nama file migrasi menjadi nama class PascalCase dengan menghapus prefix tanggal `YYYY_MM_DD_HHMMSS_` (contoh: `2026_10_14_000001_create_users_table` menjadi `CreateUsersTable`).

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\Migrator;

$migrator = new Migrator();

// Menjalankan migrasi yang belum dieksekusi
$executed = $migrator->run();

// Mengecek status setiap file migrasi
$statuses = $migrator->status();

// Membatalkan batch migrasi terakhir
$rolledBack = $migrator->rollback();

// Menghapus semua tabel dan migrasi ulang dari awal
$freshRun = $migrator->fresh();
```

**Interaksi dengan Komponen Lain**:
- Menggunakan `Connection::getPdo()` secara default.
- Menggunakan `Core\Database\Schema\Schema` dan `Core\Database\Schema\Blueprint` untuk membuat tabel `migrations`.
- Menginstansiasi turunan `Core\Database\Migration` dan memanggil `up()` / `down()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Pelacakan Berbasis Batch**: Setiap eksekusi `run()` diberi nomor batch, sehingga `rollback()` bisa membatalkan tepat satu grup migrasi terakhir secara terurut terbalik (`ORDER BY id DESC`).
- **Konvensi Penamaan File ke Class**: Prefix timestamp (`YYYY_MM_DD_HHMMSS_`) otomatis dibuang dan sisanya diubah dari `snake_case` menjadi `PascalCase`.
- **Lintas Driver pada `dropAllTables()`**: Penanganan *foreign key check* disesuaikan per driver (`PRAGMA foreign_keys` di SQLite, `CASCADE` di PostgreSQL, dan `FOREIGN_KEY_CHECKS` di MySQL) agar `fresh()` berjalan mulus tanpa error relasi.
