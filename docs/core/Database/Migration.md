# Migration

- **Path Sumber**: `core/Database/Migration.php`
- **Namespace**: `Core\Database`
- **Peran Utama**: Kelas abstrak dasar bagi seluruh file migrasi database, sekaligus penyedia *Dialect Normalizer* agar satu query SQL DDL dapat berjalan di SQLite, MySQL, maupun PostgreSQL.

---

## 1. Gambaran Umum & Konsep Sederhana

Saat membuat tabel database secara manual dengan SQL mentah, sintaks tiap database berbeda-beda. Misalnya, kolom *auto-increment* di MySQL ditulis `INT AUTO_INCREMENT PRIMARY KEY`, di SQLite ditulis `INTEGER PRIMARY KEY AUTOINCREMENT`, sedangkan di PostgreSQL ditulis `SERIAL PRIMARY KEY`.

`Migration` hadir sebagai kontrak dasar yang harus diwarisi setiap file migrasi (`up()` untuk menerapkan perubahan, `down()` untuk membatalkan perubahan). Keunggulannya ada pada method `execute()`: developer cukup menulis satu query SQL standar, dan `Migration::normalizeSql()` akan menerjemahkan perbedaan sintaks antar dialek (`sqlite`, `mysql`, `pgsql`) secara otomatis di belakang layar.

---

## 2. Properti & Konstanta Utama

Class `Migration` tidak mendefinisikan properti maupun konstanta sendiri.

---

## 3. Daftar Method & Penjelasan

### `up(PDO $pdo): void`
- **Visibilitas**: `abstract public`
- **Fungsi**: Kontrak wajib yang diimplementasikan subclass untuk menjalankan perubahan skema database (seperti membuat tabel, menambah kolom, atau indeks).

### `down(PDO $pdo): void`
- **Visibilitas**: `abstract public`
- **Fungsi**: Kontrak wajib yang diimplementasikan subclass untuk mengembalikan atau membatalkan perubahan yang dibuat di `up()` (seperti menghapus tabel).

### `execute(string $sql, ?PDO $pdo = null): int`
- **Visibilitas**: `public`
- **Fungsi**: Menjalankan query SQL mentah setelah menormalisasi sintaksnya sesuai driver PDO yang aktif.
- **Alur Logika**:
  1. Jika `$pdo` bernilai `null`, mengambil PDO default via `Connection::getPdo()`.
  2. Mendeteksi nama driver dengan `strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME))`.
  3. Memanggil `self::normalizeSql($sql, $driver)` untuk menyesuaikan dialek SQL.
  4. Mengeksekusi hasil query melalui `$pdo->exec($normalizedSql)` dan mengembalikan hasilnya sebagai `int`.

### `normalizeSql(string $sql, string $driver): string`
- **Visibilitas**: `public static`
- **Fungsi**: Menerjemahkan sintaks DDL/DML tertentu dari SQL mentah agar kompatibel dengan driver target (`'sqlite'`, `'pgsql'`, atau `'mysql'`/default).
- **Alur Logika**:
  1. Menghapus komentar SQL satu baris (`-- ...`) dengan regex agar tidak mengganggu parsing.
  2. Menjalankan transformasi berdasarkan `$driver`:
     - **`sqlite`**:
       - Mengubah `(INT|BIGINT|SMALLINT|TINYINT) AUTO_INCREMENT PRIMARY KEY` dan `(SERIAL|BIGSERIAL) PRIMARY KEY` menjadi `INTEGER PRIMARY KEY AUTOINCREMENT`.
       - Menghapus opsi tabel MySQL (`ENGINE=...`, `DEFAULT CHARSET=...`, `COLLATE=...`).
       - Mengubah `TINYINT(1)` menjadi `INTEGER`.
       - Mengubah `ENUM(...)` menjadi `VARCHAR(50)`.
       - Mengubah `JSON` menjadi `TEXT`.
       - Menghapus `ON UPDATE CURRENT_TIMESTAMP` dan `UNSIGNED`.
       - Mengubah `INSERT IGNORE INTO` menjadi `INSERT OR IGNORE INTO`.
     - **`pgsql`**:
       - Mengubah `INT AUTO_INCREMENT PRIMARY KEY` dan `INTEGER PRIMARY KEY AUTOINCREMENT` menjadi `SERIAL PRIMARY KEY`.
       - Mengubah `BIGINT AUTO_INCREMENT PRIMARY KEY` menjadi `BIGSERIAL PRIMARY KEY`.
       - Mengubah `DATETIME` menjadi `TIMESTAMP`.
       - Mengubah `TINYINT(1)` menjadi `BOOLEAN`.
       - Menghapus opsi tabel MySQL (`ENGINE=...`, `DEFAULT CHARSET=...`, `COLLATE=...`).
     - **`mysql` (atau `default`)**:
       - Mengubah `INTEGER PRIMARY KEY AUTOINCREMENT` dan `SERIAL PRIMARY KEY` menjadi `INT AUTO_INCREMENT PRIMARY KEY`.
       - Mengubah `BIGSERIAL PRIMARY KEY` menjadi `BIGINT AUTO_INCREMENT PRIMARY KEY`.
       - Mengubah `INSERT OR IGNORE INTO` menjadi `INSERT IGNORE INTO`.
  3. Mengembalikan string yang sudah di-`trim()`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\Migration;
use PDO;

class CreatePostsTable extends Migration
{
    public function up(PDO $pdo): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS posts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                is_published TINYINT(1) DEFAULT 0,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", $pdo);
    }

    public function down(PDO $pdo): void
    {
        $this->execute("DROP TABLE IF EXISTS posts", $pdo);
    }
}
```

**Interaksi dengan Komponen Lain**:
- Diinstansiasi dan dipanggil oleh `Migrator::run()` (memanggil `up($this->pdo)`) serta `Migrator::rollback()` (memanggil `down($this->pdo)`).
- Menggunakan `Connection::getPdo()` apabila `$pdo` tidak disuplai pada `execute()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Kontrak Dua Arah**: Setiap migrasi wajib memiliki `up()` (maju) dan `down()` (mundur/rollback) sehingga perubahan skema selalu bisa dilacak dan dibatalkan.
- **Dialect Normalizer Terintegrasi**: Melalui `execute()` dan `normalizeSql()`, developer tidak perlu menulis percabangan `if/switch` driver saat memakai raw SQL di file migrasi.
- **Mendukung Tiga DBMS Utama**: Menangani perbedaan penting antara SQLite, PostgreSQL, dan MySQL (mulai dari *auto increment*, tipe boolean, `DATETIME` vs `TIMESTAMP`, hingga opsi `ENGINE`/`CHARSET`).
