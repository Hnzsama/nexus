# `Core\Env`

- **Path Sumber**: `core/Env.php`
- **Namespace / Jenis**: `Core` / Class (`Core\Env`)
- **Peran Utama**: Parser `.env` native PHP tanpa dependensi pihak ketiga yang membaca file konfigurasi environment, menangani kutip, escape character, interpolasi variabel, dan konversi tipe primitif.

---

## 1. Gambaran Umum & Konsep Sederhana

Banyak framework PHP bergantung pada library eksternal (seperti `vlucas/phpdotenv`) hanya untuk membaca file `.env`. Di Nexus Framework, tugas tersebut ditangani secara native oleh `Core\Env`.

Class ini membaca baris demi baris file `.env`, mengabaikan komentar (`#`), mengenali awalan `export `, membedakan kutip tunggal vs kutip ganda, mengganti variabel seperti `${APP_URL}`, serta mengubah teks seperti `true`, `false`, dan `null` menjadi tipe data PHP asli (`bool`, `null`).

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti | Visibilitas & Tipe | Fungsi |
| :--- | :--- | :--- |
| `$variables` | `protected static array<string, mixed>` | Cache internal seluruh variabel environment yang telah diparsing beserta tipe datanya yang sudah dikonversi. |

---

## 3. Method / Fungsi Utama

### `public static function load(string $filePath, bool $override = true): bool`
- **Fungsi**: Memuat dan mem-parsing file `.env` ke environment PHP.
- **Alur logika**:
  1. Memeriksa `file_exists($filePath)` dan `is_readable($filePath)`; mengembalikan `false` jika tidak valid.
  2. Membaca baris dengan `file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)`.
  3. Untuk setiap baris: di-`trim()`, melewati baris kosong atau yang diawali `#`, menghapus awalan `'export '` jika ada, lalu memisahkan `$key` dan `$rawValue` pada tanda `=` pertama.
  4. Memanggil `self::parseValue($rawValue)` untuk memformat nilainya.
  5. Menyimpan lewat `self::set($key, $parsedValue)` jika `$override === true` atau key belum ada di `self::$variables`. Mengembalikan `true`.

### `protected static function parseValue(string $value): mixed`
- **Fungsi**: Mem-parsing nilai mentah string menjadi nilai terformat dan bertipe tepat.
- **Alur logika**:
  1. Jika string kosong, kembalikan `''`.
  2. **Kutip ganda (`"..."`)**: Membuang tanda kutip luar, mengonversi escape sequence `\n`, `\r`, `\t`, `\"`, dan `\\`, lalu memanggil `self::interpolateVariables()`.
  3. **Kutip tunggal (`'...'`)**: Diperlakukan sebagai string literal murni (tanpa unescape dan tanpa interpolasi variabel).
  4. **Tanpa kutip (unquoted)**: Memotong komentar inline yang diawali `' #'`, melakukan `interpolateVariables()`, lalu mengonversi nilai khusus (case-insensitive):
     - `'true'` / `'(true)'` -> `true`
     - `'false'` / `'(false)'` -> `false`
     - `'null'` / `'(null)'` -> `null`
     - `'empty'` / `'(empty)'` -> `''`
     - Selain itu -> dikembalikan sebagai string.

### `protected static function interpolateVariables(string $value): string`
- **Fungsi**: Mengganti placeholder `${VAR_NAME}` atau `$VAR_NAME` menggunakan nilai yang sudah tersedia lewat `self::get($varName, '')`.

### `public static function set(string $key, mixed $value): void`
- **Fungsi**: Menyimpan variabel ke empat tempat sekaligus: `self::$variables[$key]`, `$_ENV[$key]`, `$_SERVER[$key]`, serta `putenv("{$key}={$stringValue}")` (dengan boolean dikonversi ke `'true'`/`'false'` dan `null` ke `''` untuk `putenv`).

### `public static function get(string $key, mixed $default = null): mixed`
- **Fungsi**: Mengambil nilai environment berdasarkan urutan prioritas:
  1. `self::$variables` (mempertahankan tipe asli seperti `bool` / `null`)
  2. `$_ENV`
  3. `$_SERVER`
  4. `getenv($key)`
  5. `$default` jika tidak ditemukan di mana pun.

### `public static function all(): array`
- **Fungsi**: Mengembalikan seluruh array cache `self::$variables`.

---

## 4. Alur Penggunaan & Interaksi

1. `bootstrap/app.php` memanggil `Env::load($baseDir . '/.env')` (atau 1 level di atasnya).
2. Di seluruh aplikasi (termasuk file di `config/` dan `core/`), fungsi global `env($key, $default)` di `core/helpers.php` memanggil `Env::get($key, $default)`.
3. Karena `self::$variables` menyimpan tipe data asli (`true`/`false`/`null`), pengecekan seperti `(bool) env('APP_DEBUG', true)` bekerja akurat tanpa jebakan string `"false"` yang di PHP bernilai truthy.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Zero-Dependency Parser**: Dibangun 100% native PHP tanpa package tambahan.
- **Type-Safe untuk `true`, `false`, dan `null`**: Disimpan sebagai tipe asli di cache statis `$variables` sehingga nilai `false` di `.env` benar-benar bernilai boolean `false`, bukan string `"false"`.
- **Mendukung Sintaks Standar `.env`**: Menangani komentar baris penuh & inline (` #`), awalan `export `, kutip tunggal literal, kutip ganda dengan escape & interpolasi `${VAR}`.
