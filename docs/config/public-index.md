# `public/index.php`

- **Path Sumber**: `public/index.php`
- **Namespace / Jenis**: Front Controller PHP (`declare(strict_types=1);`)
- **Peran Utama**: Titik masuk (entry point) seluruh HTTP request yang masuk ke Nexus Framework, mendeteksi lokasi `bootstrap/app.php`, menangkap request, memprosesnya melalui `App`, dan mengirimkan response ke client.

---

## 1. Gambaran Umum & Konsep Sederhana

File `public/index.php` adalah "resepsionis utama" untuk semua permintaan web. Setiap kali pengguna membuka URL aplikasi di browser atau mengirim request API, web server mengarahkan permintaan tersebut ke file ini.

Keunggulan utama file ini adalah kemampuan deteksi otomatisnya: baik saat proyek dijalankan dengan struktur standar (`<project>/public/index.php`), langsung di root proyek, maupun pada mode deployment aaPanel (di mana `index.php` berada di web root luar dan folder proyek berada di subdirektori), file ini tetap bisa menemukan `bootstrap/app.php` secara otomatis.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Simbol / Variabel | Tipe | Fungsi |
| :--- | :--- | :--- |
| `NEXUS_START` | `float` (konstanta) | Mencatat timestamp awal eksekusi request menggunakan `microtime(true)`. |
| `$bootstrapFile` | `?string` | Menyimpan path menuju `bootstrap/app.php` yang berhasil dideteksi. |
| `AAPANEL_PROJECT_DIR` / `PROJECT_DIR` | Environment variable (`getenv`) | Opsional: menentukan nama subdirektori proyek Nexus pada skenario deployment aaPanel. |
| `$app` | `Core\App` | Instance aplikasi hasil pemuatan `$bootstrapFile`. |
| `$request` | `Core\Http\Request` | Objek request HTTP saat ini hasil tangkapan `Request::capture()`. |
| `$response` | `Core\Http\Response` | Objek response HTTP yang dihasilkan oleh `$app->handle($request)`. |

---

## 3. Method / Fungsi Utama

File ini tidak mendefinisikan class atau fungsi baru, tetapi menjalankan alur prosedural Front Controller sebagai berikut:

1. **Mencatat Waktu Mulai**: `define('NEXUS_START', microtime(true))`.
2. **Deteksi Lokasi `bootstrap/app.php`** (3 skenario):
   - **Skenario A (Mode Standar)**: Mengecek `dirname(__DIR__) . '/bootstrap/app.php'` (ketika `index.php` berada di dalam `<project>/public/`).
   - **Skenario B (Root Project)**: Mengecek `__DIR__ . '/bootstrap/app.php'` (ketika `index.php` berada langsung di root proyek).
   - **Skenario C (Mode aaPanel)**: Membaca `getenv('AAPANEL_PROJECT_DIR') ?: getenv('PROJECT_DIR')`. Jika belum ditemukan, memindai seluruh subdirektori langsung (`glob(__DIR__ . '/*', GLOB_ONLYDIR)`) untuk mencari folder yang memiliki `bootstrap/app.php`.
3. **Penanganan Error Bootstrap**: Jika `$bootstrapFile` tetap `null`, mengirim HTTP status `500`, header `Content-Type: text/plain; charset=utf-8`, pesan error instruktif, lalu `exit(1)`.
4. **Bootstrapping Framework**: `$app = require_once $bootstrapFile`.
5. **Lifecycle Request-Response**:
   - `$request = Request::capture()`
   - `$response = $app->handle($request)`
   - `$response->send()`

---

## 4. Alur Penggunaan & Interaksi

1. Web server menerima HTTP request dan mengeksekusi `public/index.php`.
2. `public/index.php` menemukan dan menjalankan `bootstrap/app.php` untuk memperoleh instance `Core\App`.
3. `Core\Http\Request::capture()` membungkus data request PHP (`$_GET`, `$_POST`, header, URI, dll.) menjadi objek `Request`.
4. `$app->handle($request)` meneruskan request ke `Router` dan pipeline middleware hingga menghasilkan `Response`.
5. `$response->send()` mengirimkan status code, header, dan body HTML/JSON ke browser atau client API.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Single Entry Point (Front Controller)**: Menjaga keamanan dan konsistensi karena semua request melewati satu gerbang yang sama sebelum masuk ke router dan middleware.
- **Deploy-Friendly (Standar & aaPanel)**: Otomatis mengenali tata letak folder lokal, root project, maupun hosting aaPanel tanpa perlu menyunting path manual di kode PHP.
- **Fail-Fast Error Handling**: Jika folder proyek belum tertata atau `bootstrap/app.php` tidak ditemukan, langsung mengembalikan HTTP 500 yang informatif.
