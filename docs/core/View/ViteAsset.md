# `Core\View\ViteAsset`

- **Path Sumber**: `core/View/ViteAsset.php`
- **Namespace / Jenis**: `Core\View` / Class (`Core\View\ViteAsset`)
- **Peran Utama**: Pengelola integrasi aset frontend Vite untuk PHP native yang secara otomatis beralih antara mode Development (Hot Module Replacement / HMR) dan mode Production (pembacaan `manifest.json`).

---

## 1. Gambaran Umum & Konsep Sederhana

`Core\View\ViteAsset` adalah "jembatan penghubung" antara backend PHP dan bundler Vite. Di layout HTML, developer cukup memanggil `vite(['resources/css/app.css', 'resources/js/app.js'])`, tanpa perlu pusing mengganti tag `<script>` atau `<link>` secara manual saat pindah dari komputer lokal ke server produksi.

Cara kerjanya otomatis:
- **Jika Vite Dev Server aktif** (ada file penanda `hot` atau port `5173` terbuka), `ViteAsset` menyuntikkan `@vite/client` dan memuat file sumber langsung dari `VITE_DEV_SERVER_URL` sebagai ES module untuk fitur HMR.
- **Jika Vite Dev Server mati (Production)**, `ViteAsset` membaca file `manifest.json` di folder `build/` lalu merender tag `<link rel="stylesheet">` dan `<script type="module">` dengan nama file ber-hash produksi.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti | Visibilitas & Tipe | Fungsi |
| :--- | :--- | :--- |
| `$isDevRunning` | `protected static ?bool` | Cache status apakah Vite dev server sedang aktif selama siklus request. |
| `$clientInjected` | `protected static bool` | Penanda agar tag `<script type="module" src=".../@vite/client">` hanya disuntikkan satu kali per halaman. |
| `$manifest` | `protected static ?array<string, array<string, mixed>>` | Cache hasil decode `manifest.json` pada mode production. |
| `$basePath` | `protected static ?string` | Path direktori root proyek (diset oleh `bootstrap/app.php` atau fallback `dirname(__DIR__, 2)`). |

---

## 3. Method / Fungsi Utama

### Konfigurasi Path & Dev Server URL
- `public static function setBasePath(string $path): void` & `getBasePath(): string`: Mengatur dan mengambil root direktori proyek.
- `public static function getDevServerUrl(): string`: Mengambil `env('VITE_DEV_SERVER_URL', 'http://localhost:5173')` tanpa trailing slash.

### Deteksi Mode Development (`isDevServerRunning`)
- `public static function isDevServerRunning(): bool`:
  1. Mengembalikan nilai cache `self::$isDevRunning` jika sudah dicek sebelumnya.
  2. Mengecek keberadaan file marker `hot` (melalui `public_path('hot')` atau `basePath/public/hot`); jika ada dan tidak kosong, mengembalikan `true`.
  3. Mem-parsing host & port dari `getDevServerUrl()` (mengonversi `'localhost'` menjadi `'127.0.0.1'` untuk menghindari delay resolusi DNS).
  4. Membuka koneksi socket TCP singkat via `@fsockopen($host, $port, ..., 0.03)` (timeout 30ms). Jika berhasil terhubung, menutup socket dan mengembalikan `true`; jika gagal, mengembalikan `false`.

### Rendering Tag HTML (`render`)
- `public static function render(string|array $entries): string`:
  - **Mode Dev (`isDevServerRunning() === true`)**:
    1. Menyisipkan `<script type="module" src="{$devUrl}/@vite/client"></script>` satu kali (`$clientInjected`).
    2. Untuk setiap entry (termasuk `.css`), merender `<script type="module" src="{$devUrl}/{$entry}"></script>`.
  - **Mode Production**:
    1. Memanggil `self::getManifest()`.
    2. Jika `$manifest[$entry]` tidak ditemukan, melempar `RuntimeException`.
    3. Jika item memiliki array `'css'` dependen (CSS yang di-import dari file JS), merender tag `<link rel="stylesheet" href="/build/...">` untuk tiap file.
    4. Untuk file aset utama (`$item['file']`): jika `isCssFile($entry)` atau `isCssFile($buildFile)`, merender `<link rel="stylesheet" href="/build/...">`; selain itu merender `<script type="module" src="/build/...">`.
    5. Menghapus duplikat dengan `array_unique($html)` dan menggabungkan dengan `"\n    "`.

### Pembacaan Manifest & Utilitas
- `public static function getManifest(): array`: Mencari manifest di `public_path('build') . '/.vite/manifest.json'` (Vite 5+) atau fallback `public_path('build') . '/manifest.json'` (Vite 4/legacy), lalu men-decode JSON-nya ke `self::$manifest`. Melempar `RuntimeException` jika manifest belum ada, gagal dibaca, atau format JSON tidak valid.
- `protected static function isCssFile(string $file): bool`: Mengecek ekstensi `.css`, `.scss`, `.sass`, `.less`, atau `.styl` (case-insensitive).
- `public static function reset(): void`: Me-reset `$isDevRunning`, `$clientInjected`, dan `$manifest` (berguna untuk unit testing).

---

## 4. Alur Penggunaan & Interaksi

1. `bootstrap/app.php` memanggil `ViteAsset::setBasePath($baseDir)`.
2. Saat `npm run dev` berjalan, `vite.config.js` membuat file marker `hot` di folder public.
3. Di template view/layout, helper global `vite(...)` di `core/helpers.php` memanggil `ViteAsset::render($entries)`.
4. Di produksi (`npm run build`), `ViteAsset` membaca `.vite/manifest.json` hasil build Vite di `public_path('build')`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Deteksi Dev Server Super Cepat**: Memprioritaskan pengecekan file marker `hot` dan memakai socket TCP dengan timeout hanya `30ms` serta konversi `localhost -> 127.0.0.1` agar tidak memperlambat loading halaman.
- **Kompatibel Vite 4 & Vite 5+**: Otomatis mengecek `.vite/manifest.json` maupun `manifest.json`.
- **Anti Duplikasi Script/Style**: Menjaga `@vite/client` hanya muncul sekali lewat `$clientInjected` serta menyaring tag ganda menggunakan `array_unique()`.
