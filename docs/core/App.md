# `Core\App`

- **Path Sumber**: `core/App.php`
- **Namespace / Jenis**: `Core` / Class (`Core\App`)
- **Peran Utama**: IoC (Inversion of Control) Container ringan, penyimpan instance global aplikasi, pengatur siklus hidup (lifecycle) penanganan HTTP request, serta penangan exception terpusat.

---

## 1. Gambaran Umum & Konsep Sederhana

`Core\App` adalah "jantung sekaligus manajer utama" dari Nexus Framework. Ia punya tiga tugas besar:
1. **Menyimpan & menyediakan layanan (IoC Container)**: Seperti gudang peralatan, komponen aplikasi bisa didaftarkan dengan `bind()` atau `singleton()` lalu diambil kapan saja dengan `make()`.
2. **Mengatur alur Request -> Response**: Saat request masuk ke `handle($request)`, `App` menyerahkannya ke `Router` untuk diproses menjadi `Response`.
3. **Menjadi jaring pengaman error (Exception Handler)**: Jika terjadi error validasi (`ValidationException`), `App` mengembalikan response validasi yang rapi (JSON 422 atau redirect + flash error). Jika terjadi error tak terduga (`Throwable`), `App` menampilkan JSON error (untuk API) atau halaman HTML debug/500 (untuk web).

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti | Visibilitas & Tipe | Fungsi |
| :--- | :--- | :--- |
| `$instance` | `protected static ?self` | Menyimpan instance global `App` yang aktif (diisi saat konstruktor dipanggil). |
| `$bindings` | `protected array<string, mixed>` | Daftar service/factory yang didaftarkan melalui `bind()` atau `singleton()`. |
| `$instances` | `protected array<string, mixed>` | Cache objek hasil resolusi service yang sudah pernah dibuat. |
| `$basePath` | `protected string` | Path absolut direktori root proyek (tanpa trailing slash). |

---

## 3. Method / Fungsi Utama

### `__construct(string $basePath)`
- **Fungsi**: Menginisialisasi instance `App`, menyimpan `$basePath` (membersihkan `/` atau `\` di akhir), menetapkan `self::$instance = $this`, dan memanggil `registerCoreServices()`.

### `public static function instance(): self`
- **Fungsi**: Mengambil instance global `App` yang sedang berjalan.
- **Alur**: Jika `self::$instance === null`, melempar `RuntimeException("App belum diinisialisasi.")`.

### `public function basePath(string $path = ''): string`
- **Fungsi**: Menghasilkan path absolut root aplikasi atau menggabungkannya dengan `$path` relatif.

### `public function bind(string $key, mixed $concrete): self`
- **Fungsi**: Mendaftarkan binding service ke `$this->bindings[$key]` dan menghapus cache `$this->instances[$key]` jika sebelumnya ada. Mengembalikan `$this` (chainable).

### `public function singleton(string $key, mixed $concrete): self`
- **Fungsi**: Mendaftarkan service ke `$this->bindings[$key]` (tanpa menghapus cache yang ada) dan mengembalikan `$this`.

### `public function make(string $key): mixed`
- **Fungsi**: Melakukan resolusi dan mengambil service dari container.
- **Alur logika**:
  1. Jika sudah ada di `$this->instances[$key]`, langsung kembalikan dari cache.
  2. Jika tidak terdaftar di `$this->bindings`: jika `class_exists($key)` bernilai true, langsung buat `new $key()`; jika tidak, lempar `RuntimeException`.
  3. Jika `$concrete` berupa `Closure`, eksekusi `$concrete($this)`, simpan hasilnya ke `$this->instances[$key]`, dan kembalikan.
  4. Jika `$concrete` sudah berupa objek, simpan di `$this->instances[$key]` dan kembalikan.
  5. Jika `$concrete` berupa nama class valid (`is_string` & `class_exists`), instansiasi `new $concrete()`, simpan ke `$this->instances[$key]`, dan kembalikan.
  6. Selain itu, kembalikan nilai `$concrete` apa adanya.

### `protected function registerCoreServices(): void`
- **Fungsi**: Mendaftarkan dua service bawaan sebagai singleton:
  - `'router'` -> `fn() => Router::getInstance()`
  - `'request'` -> `fn() => Request::capture()`

### `public function handle(Request $request): Response`
- **Fungsi**: Menjalankan siklus penanganan request utama.
- **Alur logika**:
  1. Mengambil `'router'` via `$this->make('router')` dan memanggil `$router->dispatch($request)`.
  2. Menangkap `\Core\Validation\ValidationException` -> mengembalikan `$e->getResponse($request)`.
  3. Menangkap `Throwable` -> memanggil `$this->handleException($e, $request)`.

### `protected function handleException(Throwable $e, Request $request): Response`
- **Fungsi**: Mengonversi exception tak terduga menjadi `Response` HTTP 500.
- **Alur logika**:
  1. Mengecek `APP_DEBUG` melalui `(bool) env('APP_DEBUG', true)`.
  2. Jika `$request->wantsJson() || $request->isJson()`: mengembalikan `Response::json([...], 500)` berisi `error`, `exception`, `file`, `line`, dan `trace` saat debug aktif, atau pesan generik `'Internal Server Error'` dengan field detail bernilai `null` saat debug nonaktif.
  3. Untuk request HTML biasa: merender `renderDebugErrorPage($e)` jika debug aktif, atau halaman HTML `500 | Server Error` sederhana jika debug mati.

### `protected function renderDebugErrorPage(Throwable $e): string`
- **Fungsi**: Merender halaman HTML detail error (nama class exception, pesan ter-escape dengan `htmlspecialchars`, file, baris, dan stack trace) dengan tema gelap untuk keperluan debugging lokal.

---

## 4. Alur Penggunaan & Interaksi

1. `bootstrap/app.php` membuat instance `$app = new App($baseDir)`.
2. `public/index.php` menangkap `$request = Request::capture()` lalu memanggil `$app->handle($request)`.
3. `App` mendelegasikan routing ke `Core\Http\Router` dan bertindak sebagai penangkap terpusat bagi `Core\Validation\ValidationException` maupun error `Throwable` lainnya.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Pusat Lifecycle Aplikasi**: Semua request masuk dan seluruh exception yang lolos dari controller bermuara di `App::handle()`.
- **Respon Error Adaptif (Web vs API)**: Otomatis membedakan klien JSON/API dan klien browser HTML, serta menyembunyikan detail sensitif stack trace ketika `APP_DEBUG=false`.
- **Container Sederhana & Cepat**: Mendukung auto-instansiasi class yang ada maupun registrasi `Closure`/singleton tanpa overhead refleksi kompleks.
