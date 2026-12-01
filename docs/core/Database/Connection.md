# Connection

- **Path Sumber**: `core/Database/Connection.php`
- **Namespace**: `Core\Database`
- **Peran Utama**: Pengelola koneksi database berbasis PDO dengan pola Singleton per nama koneksi, lengkap dengan auto-creation file SQLite dan helper transaksi atomik.

---

## 1. Gambaran Umum & Konsep Sederhana

Bayangkan `Connection` seperti "manajer sambungan telepon" ke database. Setiap kali bagian aplikasi (seperti `QueryBuilder`, `Migrator`, atau `Schema`) ingin berbicara dengan database, mereka tidak perlu membuka koneksi baru dari awal terus-menerus—cukup meminta objek `PDO` ke `Connection::getPdo()`.

`Connection` menyimpan koneksi yang sudah pernah dibuka di dalam cache statis (`$instances`), sehingga permintaan berikutnya untuk koneksi yang sama akan memakai ulang objek `PDO` tersebut (hemat memori dan waktu). Selain itu, class ini sudah mendukung tiga driver utama (`sqlite`, `mysql`, `pgsql`), otomatis membuat direktori dan file database SQLite jika belum tersedia, serta menyediakan pembungkus transaksi (`transaction()`) agar beberapa query berjalan secara atomik (berhasil semua atau batal semua).

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$instances` | `protected static` | `array<string, PDO>` | `[]` | Cache instance `PDO` yang sudah aktif berdasarkan nama koneksinya (`'sqlite'`, `'mysql'`, `'pgsql'`, dll.). |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### `getPdo(?string $name = null): PDO`
- **Visibilitas**: `public static`
- **Fungsi**: Mengambil instance `PDO` untuk koneksi tertentu atau koneksi default aplikasi.
- **Alur Logika**:
  1. Menentukan lokasi file `config/database.php` (menggunakan `base_path('config/database.php')` jika tersedia, atau `dirname(__DIR__, 2) . '/config/database.php'`), lalu memuatnya jika file ada.
  2. Menentukan nama koneksi: memakai `$name` jika diberikan, jika `null` memakai `$config['default']`, atau fallback ke `env('DB_CONNECTION', 'sqlite')` / `'sqlite'`.
  3. Jika `$instances[$connectionName]` sudah ada di cache, langsung mengembalikannya.
  4. Jika belum ada, mengambil konfigurasi dari `$config['connections'][$connectionName]` atau fallback ke `self::getDefaultConfig($connectionName)`.
  5. Membuat instance baru melalui `self::createPdoInstance()`, menyimpannya ke `self::$instances[$connectionName]`, lalu mengembalikannya.

### `createPdoInstance(string $driver, array $config): PDO`
- **Visibilitas**: `protected static`
- **Fungsi**: Membuat instance `PDO` baru sesuai driver (`sqlite`, `mysql`, atau `pgsql`).
- **Alur Logika**:
  1. Menyiapkan opsi default PDO: `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`, dan `PDO::ATTR_EMULATE_PREPARES => false`.
  2. Memeriksa `$driver` dalam blok `try-catch`:
     - **`sqlite`**: Mengambil path `database` (default `'database/nexus.sqlite'`). Jika bukan `':memory:'` dan bukan path absolut (tidak diawali `'/'`), path diubah menjadi relatif terhadap root framework. Jika bukan `':memory:'`, direktori dibuat otomatis (`mkdir(..., 0755, true)`) dan file disentuh (`touch()`) jika belum ada. Membuat `PDO("sqlite:{$database}", null, null, $defaultOptions)`. Jika `!empty($config['foreign_key_constraints'])`, menjalankan `PRAGMA foreign_keys = ON;`.
     - **`mysql`**: Membaca `host` (default `'127.0.0.1'`), `port` (default `3306`), `database` (default `'nexus_db'`), `charset` (default `'utf8mb4'`), `username` (default `'root'`), `password` (default `''`), serta menggabungkan `$defaultOptions` dengan `$config['options'] ?? []` via `array_replace()`. Membuat DSN `mysql:host=...;port=...;dbname=...;charset=...`.
     - **`pgsql`**: Membaca `host` (default `'127.0.0.1'`), `port` (default `5432`), `database` (default `'nexus_db'`), `username` (default `'postgres'`), `password` (default `''`). Membuat DSN `pgsql:host=...;port=...;dbname=...` dengan `$defaultOptions`.
     - **Driver lain**: Melempar `RuntimeException` dengan pesan bahwa driver tidak didukung.
  3. Jika terjadi `PDOException`, membungkusnya ke dalam `RuntimeException`.

### `getDefaultConfig(string $driver): array`
- **Visibilitas**: `protected static`
- **Fungsi**: Menyediakan konfigurasi fallback apabila `config/database.php` belum termuat atau key koneksi tidak ditemukan.
- **Alur Logika**:
  - Menggunakan ekspresi `match ($driver)`:
    - `'sqlite'`: Mengembalikan `driver`, `database` (dari `env('DB_DATABASE', 'database/nexus.sqlite')`), dan `foreign_key_constraints => true`.
    - `'mysql'`: Mengembalikan `driver`, `host`, `port`, `database`, `username`, `password` (dari helper `env()` jika tersedia), dan `charset => 'utf8mb4'`.
    - `default`: Mengembalikan `['driver' => $driver]`.

### `transaction(callable $callback, ?string $connection = null): mixed`
- **Visibilitas**: `public static`
- **Fungsi**: Menjalankan sebuah callback di dalam transaksi database yang atomik.
- **Alur Logika**:
  1. Mengambil `$pdo = self::getPdo($connection)`.
  2. Memulai transaksi dengan `$pdo->beginTransaction()`.
  3. Menjalankan `$result = $callback($pdo)`.
  4. Jika sukses, memanggil `$pdo->commit()` dan mengembalikan `$result`.
  5. Jika terjadi `Throwable`, memanggil `$pdo->rollBack()` lalu melempar ulang exception tersebut (`throw $e`).

### `disconnect(): void`
- **Visibilitas**: `public static`
- **Fungsi**: Mereset seluruh cache koneksi PDO yang tersimpan (`self::$instances = []`), berguna untuk kebutuhan CLI atau pengujian (testing).

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\Connection;

// 1. Mengambil koneksi default (sesuai config/database.php atau .env)
$pdo = Connection::getPdo();

// 2. Mengambil koneksi bernama spesifik
$mysqlPdo = Connection::getPdo('mysql');

// 3. Menjalankan beberapa operasi dalam transaksi atomik
$orderId = Connection::transaction(function (\PDO $pdo) {
    $stmt = $pdo->prepare('INSERT INTO orders (user_id, total) VALUES (?, ?)');
    $stmt->execute([1, 150000]);

    $id = $pdo->lastInsertId();

    $stmtItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id) VALUES (?, ?)');
    $stmtItem->execute([$id, 10]);

    return $id;
});

// 4. Memutus dan membersihkan cache koneksi
Connection::disconnect();
```

**Interaksi dengan Komponen Lain**:
- Dipanggil secara internal oleh `QueryBuilder`, `Migrator`, `Migration::execute()`, dan `Schema` untuk mendapatkan instance `PDO` aktif.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Singleton per Koneksi**: `Connection` menyimpan instance `PDO` di `self::$instances` agar tidak membuat koneksi berulang kali dalam satu siklus request.
- **Zero-Setup untuk SQLite**: File dan direktori SQLite otomatis dibuat saat pertama kali koneksi dipanggil (kecuali `:memory:`), serta mendukung pengaktifan `PRAGMA foreign_keys = ON;`.
- **Keamanan Default PDO**: Semua koneksi otomatis mengaktifkan mode error `ERRMODE_EXCEPTION`, fetch mode `FETCH_ASSOC`, dan `ATTR_EMULATE_PREPARES => false` untuk prepared statement asli di level database.
- **Transaksi Aman**: `Connection::transaction()` otomatis melakukan `commit()` saat berhasil dan `rollBack()` jika muncul `Throwable` apa pun.
