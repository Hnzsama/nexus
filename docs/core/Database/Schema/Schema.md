# Schema

- **Path Sumber**: `core/Database/Schema/Schema.php`
- **Namespace**: `Core\Database\Schema`
- **Peran Utama**: Facade ringan Schema Builder untuk membuat tabel, menghapus tabel, dan memeriksa keberadaan tabel di berbagai driver database.

---

## 1. Gambaran Umum & Konsep Sederhana

`Schema` adalah pintu masuk statis yang paling sering digunakan di dalam file migrasi saat developer ingin membuat atau menghapus tabel tanpa menulis SQL mentah.

Anda cukup memanggil `Schema::create('nama_tabel', function (Blueprint $table) { ... })`, dan `Schema` akan mengurus sisanya: mengambil koneksi `PDO`, mendeteksi jenis driver (`sqlite`, `mysql`, `pgsql`), menyiapkan objek `Blueprint`, menjalankan callback definisi kolom, lalu mengeksekusi SQL hasilnya ke database. Selain `create()`, tersedia pula `dropIfExists()` dan `hasTable()`.

---

## 2. Properti & Konstanta Utama

Class `Schema` tidak memiliki properti maupun konstanta; seluruh fungsionalitasnya berupa method statis.

---

## 3. Daftar Method & Penjelasan

### `create(string $table, Closure $callback, ?PDO $pdo = null): void`
- **Visibilitas**: `public static`
- **Fungsi**: Membuat tabel baru menggunakan callback `Blueprint`.
- **Alur Logika**:
  1. Jika `$pdo` bernilai `null`, mengambil koneksi default via `Connection::getPdo()`.
  2. Membaca nama driver dengan `$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)`.
  3. Membuat instance `new Blueprint($table)` dan memanggil `$callback($blueprint)`.
  4. Mengompilasi SQL lewat `$blueprint->toSql($driver)` lalu mengeksekusinya dengan `$pdo->exec($sql)`.

### `dropIfExists(string $table, ?PDO $pdo = null): void`
- **Visibilitas**: `public static`
- **Fungsi**: Menghapus tabel jika ada dengan mengeksekusi `"DROP TABLE IF EXISTS {$table};"` pada `$pdo` (atau `Connection::getPdo()` jika `null`).

### `hasTable(string $table, ?PDO $pdo = null): bool`
- **Visibilitas**: `public static`
- **Fungsi**: Mengecek apakah tabel tertentu sudah ada di database.
- **Alur Logika**:
  1. Mengambil `$pdo ??= Connection::getPdo()` dan mendeteksi `$driver`.
  2. Memilih query pemeriksaan sesuai driver:
     - `'sqlite'`: `"SELECT count(*) FROM sqlite_master WHERE type='table' AND name = ?"`
     - `'pgsql'`: `"SELECT count(*) FROM information_schema.tables WHERE table_name = ?"`
     - `default` (MySQL/MariaDB): `"SELECT count(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?"`
  3. Menjalankan prepared statement dengan parameter `[$table]` dan mengembalikan `(int) $stmt->fetchColumn() > 0`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\Schema\Blueprint;
use Core\Database\Schema\Schema;

if (!Schema::hasTable('articles')) {
    Schema::create('articles', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->text('body')->nullable();
        $table->boolean('published')->default(false);
        $table->timestamps();
    });
}

// Menghapus tabel saat rollback
Schema::dropIfExists('articles');
```

**Interaksi dengan Komponen Lain**:
- Menggunakan `Core\Database\Connection::getPdo()` saat argumen `$pdo` tidak disediakan.
- Menginstansiasi `Core\Database\Schema\Blueprint` di dalam `Schema::create()`.
- Dipanggil oleh `Migrator::ensureMigrationsTable()` untuk membuat tabel `migrations`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Abstraksi Lintas DBMS**: Baik `create()` maupun `hasTable()` mendeteksi driver PDO secara otomatis dan menyesuaikan query-nya untuk SQLite, PostgreSQL, serta MySQL.
- **Injeksi `$pdo` Opsional**: Parameter `?$pdo = null` memudahkan penggunaan standar (otomatis ke `Connection::getPdo()`) sekaligus fleksibel jika ingin menargetkan koneksi database tertentu (seperti yang dilakukan `Migrator`).
- **Prepared Statement di `hasTable()`**: Pengecekan nama tabel tetap menggunakan placeholder `?` agar aman.
