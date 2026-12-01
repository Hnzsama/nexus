# `package.json`

- **Path Sumber**: `package.json`
- **Namespace / Jenis**: Manifes Proyek & Dependensi Node.js (npm)
- **Peran Utama**: Mendefinisikan skrip build/dev frontend serta daftar dependensi CSS, ikon, bundler, dan utilitas JavaScript di Nexus Framework.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika `composer.json` mengatur paket di sisi PHP (backend), maka `package.json` mengatur paket di sisi JavaScript & CSS (frontend).

Di file ini didefinisikan perintah untuk menyalakan server pengembangan frontend (`npm run dev`) dan membangun aset siap produksi (`npm run build`), serta paket UI yang menjadi standar proyek: **Tailwind CSS v4**, **DaisyUI v5**, dan **Lucide Icons**, ditambah library QR (`qrcode` dan `jsqr`).

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Key Konfigurasi | Nilai | Kategori | Fungsi |
| :--- | :--- | :--- | :--- |
| `name` | `"nexus-framework"` | Identitas | Nama paket proyek Node.js. |
| `private` | `true` | Identitas | Mencegah paket terpublikasi secara tidak sengaja ke npm registry. |
| `version` | `"1.0.0"` | Identitas | Versi proyek frontend. |
| `type` | `"module"` | Konfigurasi Modul | Mengaktifkan ES Modules (ESM) secara default untuk file `.js` seperti `vite.config.js`. |
| `scripts.dev` | `"vite"` | Script | Menjalankan Vite dev server dengan HMR. |
| `scripts.build` | `"vite build"` | Script | Mengompilasi dan mem-bundle aset CSS/JS produksi ke folder `build`. |
| `scripts.preview` | `"vite preview"` | Script | Menjalankan preview lokal dari hasil build Vite. |
| `devDependencies.@tailwindcss/vite` | `"^4.3.3"` | Build Tool | Plugin resmi Tailwind CSS v4 untuk Vite. |
| `devDependencies.daisyui` | `"^5.7.50"` | UI Library | Pustaka komponen UI DaisyUI v5 di atas Tailwind CSS. |
| `devDependencies.tailwindcss` | `"^4.3.3"` | CSS Framework | Core Tailwind CSS v4. |
| `devDependencies.vite` | `"^6.4.4"` | Bundler | Bundler dan dev server frontend Vite v6. |
| `dependencies.jsqr` | `"^1.4.0"` | Utilitas QR | Library JavaScript untuk membaca/memindai QR code dari data gambar. |
| `dependencies.lucide` | `"^1.57.0"` | Ikon | Library ikon Lucide untuk antarmuka web. |
| `dependencies.qrcode` | `"^1.5.4"` | Utilitas QR | Library JavaScript untuk membuat QR code di sisi browser. |

---

## 3. Method / Fungsi Utama

File ini berformat JSON deklaratif tanpa fungsi pemrograman, namun menyediakan tiga perintah CLI utama melalui `scripts`:
- `npm run dev` -> menjalankan `vite` (dipadukan dengan `vite.config.js` dan menghasilkan marker `hot`).
- `npm run build` -> menjalankan `vite build` (menghasilkan aset produksi ter-hash + `manifest.json`).
- `npm run preview` -> menjalankan `vite preview` untuk meninjau output build.

---

## 4. Alur Penggunaan & Interaksi

1. Developer menjalankan `npm install` untuk mengunduh Vite, Tailwind CSS, DaisyUI, Lucide, serta library QR (`qrcode`, `jsqr`).
2. Selama pengembangan, developer menjalankan `npm run dev` secara paralel dengan server PHP; Vite memuat konfigurasi dari `vite.config.js`.
3. Sebelum rilis produksi, developer menjalankan `npm run build` agar `Core\View\ViteAsset` dapat menyajikan file CSS/JS terkompilasi dari direktori `build/`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Stack UI Modern Tanpa Framework JS Berat**: Menggunakan Vite v6 + Tailwind CSS v4 + DaisyUI v5 + Lucide, tanpa ketergantungan React/Vue/Angular.
- **Dukungan QR Lengkap di Client**: Dilengkapi `qrcode` (pembuatan QR) dan `jsqr` (pemindaian QR) langsung di sisi frontend.
- **ES Module Native (`"type": "module"`)**: Mendukung sintaks `import`/`export` modern baik pada `vite.config.js` maupun modul JS di `resources/js/`.
