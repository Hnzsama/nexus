# `vite.config.js`

- **Path Sumber**: `vite.config.js`
- **Namespace / Jenis**: Konfigurasi Vite (ES Module JavaScript)
- **Peran Utama**: Mengatur proses bundling aset frontend (`resources/css/app.css` dan `resources/js/app.js`), integrasi Tailwind CSS v4, manajemen file marker `hot` untuk HMR, serta penyesuaian folder output untuk mode standar maupun aaPanel.

---

## 1. Gambaran Umum & Konsep Sederhana

File `vite.config.js` adalah "pengatur jalur produksi" aset frontend (CSS dan JavaScript) di Nexus Framework.

Saat mode pengembangan (`npm run dev`), Vite menjalankan server lokal di port `5173` dan membuat file penanda bernama `hot` di direktori publik (misalnya `public/hot`) berisi URL dev server. File penanda inilah yang dibaca oleh PHP (`Core\View\ViteAsset`) agar browser otomatis mendapat fitur *Hot Module Replacement* (perubahan UI langsung terlihat tanpa refresh penuh). Saat server dimatikan, file `hot` otomatis dihapus agar aplikasi kembali memakai file hasil build produksi di folder `build/`.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Key / Opsi Konfigurasi | Nilai / Ekspresi | Fungsi |
| :--- | :--- | :--- |
| `publicDir` (root config) | `false` | Menonaktifkan penyalinan folder `public` bawaan Vite karena aset publik dikelola langsung oleh PHP/framework. |
| `publicDir` (variabel dinamis) | `env.PUBLIC_PATH` -> `..` (jika `IS_AAPANEL` = `'true'`/`'1'`) -> `public` | Menentukan lokasi direktori web root tempat file `hot` dan folder `build` diletakkan. |
| `plugins` | `[tailwindcss(), nexusHotReloadPlugin(publicDir)]` | Mengaktifkan plugin `@tailwindcss/vite` dan plugin custom hot-reload Nexus. |
| `build.outDir` | `resolve(publicDir, 'build')` | Lokasi hasil build produksi (`public/build` atau `../build`). |
| `build.emptyOutDir` | `true` | Membersihkan isi `outDir` sebelum build baru dijalankan. |
| `build.manifest` | `true` | Menghasilkan `manifest.json` agar PHP (`ViteAsset`) bisa memetakan nama entry ke file ber-hash. |
| `build.rollupOptions.input` | `['resources/css/app.css', 'resources/js/app.js']` | Daftar entry point CSS dan JS yang dibundle oleh Vite. |
| `server.host` | `'localhost'` | Host dev server Vite. |
| `server.port` | `5173` | Port dev server Vite. |
| `server.strictPort` | `true` | Memastikan Vite gagal alih-alih pindah ke port lain jika 5173 sudah terpakai. |
| `server.origin` | `'http://localhost:5173'` | Origin URL yang dipakai Vite untuk melayani aset dev. |
| `server.cors` | `true` | Mengaktifkan CORS agar halaman dari server PHP (misal port 8000) bisa memuat modul dari port 5173. |
| `server.hmr.host` | `'localhost'` | Host koneksi WebSocket HMR. |

---

## 3. Method / Fungsi Utama

### `nexusHotReloadPlugin(publicDir)`
Plugin internal Vite untuk mengelola siklus hidup file marker `hot` di dalam `publicDir`:
- **`configureServer(server)`**:
  - `writeHotFile()`: Mengambil alamat & port dari `server.httpServer?.address()` (fallback ke `localhost` dan `5173`), menentukan protokol (`https` atau `http`), membuat folder `publicDir` secara rekursif jika belum ada, lalu menulis origin URL ke file `hot`. Dipicu sekali saat event `listening`.
  - `removeHotFile()`: Menghapus file `hot` jika masih ada (dengan `try/catch` agar aman bila sudah terhapus). Dipicu pada event proses `exit`, `SIGINT`, `SIGTERM`, dan `SIGHUP`.

### `defineConfig(({ mode }) => ...)`
Fungsi konfigurasi utama Vite yang:
1. Memuat seluruh variabel `.env` di `process.cwd()` menggunakan `loadEnv(mode, process.cwd(), '')`.
2. Mengecek `IS_AAPANEL === 'true' || IS_AAPANEL === '1'` serta `PUBLIC_PATH` untuk menentukan `publicDir` dan `outDir`.
3. Mengembalikan objek konfigurasi Vite lengkap (`plugins`, `build`, `server`).

---

## 4. Alur Penggunaan & Interaksi

1. **Saat Development (`npm run dev`)**:
   - `vite.config.js` menyalakan dev server di `http://localhost:5173` dengan CORS aktif.
   - `nexusHotReloadPlugin` menulis file `hot` berisi `http://localhost:5173`.
   - `Core\View\ViteAsset::isDevServerRunning()` mendeteksi file `hot` atau port `5173` dan memuat `@vite/client` + entry dari dev server.
   - Saat server dihentikan (`Ctrl+C`), file `hot` otomatis dihapus.
2. **Saat Production (`npm run build`)**:
   - Vite mengompilasi `resources/css/app.css` dan `resources/js/app.js` ke `publicDir/build` sekaligus membuat file manifest.
   - `Core\View\ViteAsset` membaca manifest tersebut di mode produksi.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Integrasi Native Tanpa Node di Production**: Pada mode produksi, PHP cukup membaca `manifest.json` hasil `vite build`—tidak perlu menjalankan Node.js di server produksi.
- **Sinkron dengan Deployment aaPanel**: Pembacaan `IS_AAPANEL` dan `PUBLIC_PATH` dari `.env` memastikan hasil build dan marker `hot` otomatis jatuh ke folder web root yang sama dengan `public_path()` di PHP.
- **Strict Port & CORS**: `strictPort: true` dan `cors: true` mencegah ketidaksesuaian port antara server PHP dan Vite HMR.
