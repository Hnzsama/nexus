# `composer.json`

- **Path Sumber**: `composer.json`
- **Namespace / Jenis**: Manifes Proyek & Dependensi PHP (Composer)
- **Peran Utama**: Mendefinisikan identitas paket PHP Nexus Framework, versi PHP minimum, dependensi library eksternal, serta aturan autoloading PSR-4 dan file helper global.

---

## 1. Gambaran Umum & Konsep Sederhana

File `composer.json` adalah "daftar belanja dan peta nama class" untuk sisi backend PHP. Composer menggunakannya untuk dua hal utama:
1. Mengunduh pustaka pihak ketiga yang dibutuhkan aplikasi (pembuat QR code, pembuat PDF, dan generator dokumentasi OpenAPI/Swagger).
2. Mengatur **autoloader** sehingga PHP tahu bahwa namespace `App\` ada di folder `app/`, `Core\` ada di `core/`, `Database\Seeders\` ada di `database/seeders/`, serta memuat otomatis fungsi-fungsi helper global di `core/helpers.php`.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Key Konfigurasi | Nilai | Fungsi |
| :--- | :--- | :--- |
| `name` | `"nexus/framework"` | Nama identitas paket Composer. |
| `description` | `"Handcrafted Modern MVC Framework with Native Vite Integration & Pure PHP Architecture"` | Deskripsi singkat proyek. |
| `type` | `"project"` | Menandakan paket ini adalah proyek aplikasi (bukan library). |
| `license` | `"MIT"` | Lisensi proyek. |
| `require.php` | `">=8.2"` | Versi PHP minimum yang disyaratkan. |
| `require.chillerlan/php-qrcode` | `"^6.0"` | Library PHP untuk menghasilkan QR code. |
| `require.dompdf/dompdf` | `"^3.1"` | Library PHP untuk merender dokumen PDF dari HTML. |
| `require.zircote/swagger-php` | `"^6.17"` | Library PHP untuk memindai anotasi dan menghasilkan spesifikasi OpenAPI/Swagger. |
| `autoload.psr-4."App\\"` | `"app/"` | Memetakan namespace `App\` ke direktori `app/`. |
| `autoload.psr-4."Core\\"` | `"core/"` | Memetakan namespace `Core\` ke direktori `core/`. |
| `autoload.psr-4."Database\\Seeders\\"` | `"database/seeders/"` | Memetakan namespace `Database\Seeders\` ke `database/seeders/`. |
| `autoload.files` | `["core/helpers.php"]` | Memuat otomatis file fungsi helper global di setiap eksekusi aplikasi. |
| `config.optimize-autoloader` | `true` | Mengoptimalkan classmap autoloader saat install/dump-autoload. |
| `config.preferred-install` | `"dist"` | Mengutamakan instalasi paket versi distribusi (arsip) dibanding clone source. |
| `config.sort-packages` | `true` | Mengurutkan daftar dependensi secara alfabetis saat menambah paket baru. |

---

## 3. Method / Fungsi Utama

File ini berbentuk JSON deklaratif sehingga tidak memiliki method atau fungsi. Namun efek runtime utamanya diaktifkan ketika `vendor/autoload.php` dimuat pada `bootstrap/app.php`:
- Mengaktifkan resolusi otomatis seluruh class pada namespace `App\`, `Core\`, dan `Database\Seeders\`.
- Mengeksekusi `core/helpers.php` satu kali sehingga fungsi seperti `env()`, `view()`, `route()`, `storage()`, `vite()`, dan lainnya langsung tersedia secara global.

---

## 4. Alur Penggunaan & Interaksi

1. Saat setup proyek, `composer install` membaca `composer.json` untuk menginstal PHP >= 8.2 packages (`php-qrcode`, `dompdf`, `swagger-php`) ke `vendor/` dan menghasilkan `vendor/autoload.php`.
2. Saat aplikasi berjalan, `bootstrap/app.php` memanggil `require_once dirname(__DIR__) . '/vendor/autoload.php'`.
3. Sejak titik itu, class seperti `Core\App`, `App\Middlewares\SessionMiddleware`, dan seluruh fungsi di `core/helpers.php` siap dipanggil tanpa perlu `require` manual satu per satu.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Arsitektur Ringan & Modern**: Hanya mengandalkan 3 library eksternal yang esensial (QR code, PDF, Swagger), sedangkan inti MVC, router, env parser, storage, validasi, dan view engine dibangun secara native di `core/`.
- **Syarat PHP >= 8.2**: Memungkinkan penggunaan fitur PHP modern seperti strict types, typed properties, union types, dan `match` expression di seluruh `core/`.
- **Autoload Terstruktur**: Pemisahan jelas antara kode framework (`Core\` -> `core/`), kode aplikasi (`App\` -> `app/`), dan seeder (`Database\Seeders\` -> `database/seeders/`).
