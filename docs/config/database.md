# `config/database.php`

- **Path Sumber**: `config/database.php`
- **Namespace / Jenis**: File Konfigurasi PHP (`return array`)
- **Peran Utama**: Mendefinisikan koneksi database default dan detail konfigurasi driver database (`sqlite`, `mysql`, `pgsql`) yang dipakai oleh `QueryBuilder` dan `Model`.

---

## 1. Gambaran Umum & Konsep Sederhana

File `config/database.php` berfungsi seperti "buku alamat dan kredensial dapur" bagi aplikasi untuk terhubung ke database. Semua pengaturan koneksi dipusatkan di satu tempat agar kode aplikasi tidak perlu menulis ulang host, port, nama database, atau username secara hardcoded.

Framework ini mendukung tiga jenis database berbasis PDO: **SQLite** (bawaan/default), **MySQL**, dan **PostgreSQL**. Sebagian besar nilainya diambil dari environment variable melalui helper `env()`, sehingga pengaturan dapat diubah dengan mudah lewat file `.env` tanpa menyentuh kode konfigurasi.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Key Konfigurasi | Tipe | Default / Nilai | Fungsi |
| :--- | :--- | :--- | :--- |
| `default` | `string` | `env('DB_CONNECTION', 'sqlite')` | Menentukan nama koneksi utama yang dipakai secara default. |
| `connections` | `array` | Daftar koneksi (`sqlite`, `mysql`, `pgsql`) | Menyimpan konfigurasi masing-masing driver database. |
| `connections.sqlite.driver` | `string` | `'sqlite'` | Nama driver koneksi SQLite. |
| `connections.sqlite.database` | `string` | `env('DB_DATABASE', base_path('database/nexus.sqlite'))` | Lokasi file database SQLite. |
| `connections.sqlite.prefix` | `string` | `''` | Awalan (prefix) nama tabel untuk koneksi SQLite. |
| `connections.sqlite.foreign_key_constraints` | `bool` | `true` | Mengaktifkan dukungan constraint foreign key pada SQLite. |
| `connections.mysql.driver` | `string` | `'mysql'` | Nama driver koneksi MySQL. |
| `connections.mysql.host` | `string` | `env('DB_HOST', '127.0.0.1')` | Alamat host server MySQL. |
| `connections.mysql.port` | `int` | `(int) env('DB_PORT', 3306)` | Port koneksi MySQL (di-cast ke `int`). |
| `connections.mysql.database` | `string` | `env('DB_DATABASE', 'nexus_db')` | Nama database MySQL. |
| `connections.mysql.username` | `string` | `env('DB_USERNAME', 'root')` | Username akun database MySQL. |
| `connections.mysql.password` | `string` | `env('DB_PASSWORD', '')` | Password akun database MySQL. |
| `connections.mysql.charset` | `string` | `'utf8mb4'` | Encoding karakter untuk mendukung Unicode penuh/emoji. |
| `connections.mysql.collation` | `string` | `'utf8mb4_unicode_ci'` | Aturan pengurutan dan perbandingan string MySQL. |
| `connections.mysql.prefix` | `string` | `''` | Prefix nama tabel untuk koneksi MySQL. |
| `connections.mysql.options` | `array` | `[PDO::ATTR_TIMEOUT => 5]` | Opsi tambahan PDO, mengatur batas waktu koneksi 5 detik. |
| `connections.pgsql.driver` | `string` | `'pgsql'` | Nama driver koneksi PostgreSQL. |
| `connections.pgsql.host` | `string` | `env('DB_HOST', '127.0.0.1')` | Alamat host server PostgreSQL. |
| `connections.pgsql.port` | `int` | `(int) env('DB_PORT', 5432)` | Port koneksi PostgreSQL (di-cast ke `int`). |
| `connections.pgsql.database` | `string` | `env('DB_DATABASE', 'nexus_db')` | Nama database PostgreSQL. |
| `connections.pgsql.username` | `string` | `env('DB_USERNAME', 'postgres')` | Username akun database PostgreSQL. |
| `connections.pgsql.password` | `string` | `env('DB_PASSWORD', '')` | Password akun database PostgreSQL. |
| `connections.pgsql.charset` | `string` | `'utf8'` | Encoding karakter untuk PostgreSQL. |
| `connections.pgsql.prefix` | `string` | `''` | Prefix nama tabel untuk koneksi PostgreSQL. |
| `connections.pgsql.schema` | `string` | `'public'` | Schema default PostgreSQL yang digunakan. |

---

## 3. Method / Fungsi Utama

File ini adalah file konfigurasi murni yang tidak mendefinisikan class atau fungsi baru, melainkan langsung mengembalikan array asosiatif (`return [...]`) dengan `declare(strict_types=1);`.

Fungsi helper yang dipanggil di dalamnya:
- `env(string $key, mixed $default = null)`: Membaca variabel dari environment (`.env`) dengan nilai cadangan (fallback).
- `base_path(string $path = '')`: Menghasilkan path absolut ke lokasi `database/nexus.sqlite` sebagai lokasi default database SQLite.

---

## 4. Alur Penggunaan & Interaksi

1. Saat aplikasi melakukan bootstrap (`bootstrap/app.php`), konfigurasi `.env` dimuat terlebih dahulu melalui `Core\Env::load()`.
2. Ketika lapisan database (`QueryBuilder` dan `Model` sesuai komentar file) membutuhkan koneksi, file `config/database.php` dibaca.
3. Sistem mengecek nilai `default` (dari `DB_CONNECTION`, bawaan `'sqlite'`), lalu mengambil blok konfigurasi yang sesuai di dalam array `connections`.
4. Parameter seperti `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` otomatis terisi dari environment atau menggunakan nilai fallback.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Zero-config saat pengembangan lokal**: Default-nya langsung memakai `sqlite` di `database/nexus.sqlite` dengan `foreign_key_constraints => true`, sehingga developer bisa langsung menjalankan aplikasi tanpa setup server database terpisah.
- **Siap pindah ke database produksi**: Cukup ubah `DB_CONNECTION` di `.env` ke `mysql` atau `pgsql` tanpa mengubah kode aplikasi.
- **Konfigurasi aman dan terstandar**: Menggunakan `env()` agar kredensial tidak tertanam langsung di kode, memakai `utf8mb4` pada MySQL, serta menetapkan `PDO::ATTR_TIMEOUT => 5` untuk mencegah koneksi menggantung terlalu lama.
