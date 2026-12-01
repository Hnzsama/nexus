# `.env.example`

- **Path Sumber**: `.env.example`
- **Namespace / Jenis**: Template Konfigurasi Environment (`.env`)
- **Peran Utama**: Menyediakan templat dan daftar variabel environment standar yang dibutuhkan untuk menjalankan Nexus Framework di lingkungan lokal maupun produksi.

---

## 1. Gambaran Umum & Konsep Sederhana

File `.env.example` adalah "daftar isian contoh" berisi seluruh variabel lingkungan yang dikenali oleh aplikasi—mulai dari identitas aplikasi, mode debug, server Vite, koneksi database, penyimpanan berkas, integrasi payment gateway Midtrans, hingga opsi deployment aaPanel.

File ini aman disimpan di repositori Git karena hanya berisi nilai contoh/kosong tanpa kredensial rahasia. Saat menyiapkan proyek baru, developer menyalin file ini menjadi `.env` lalu mengisi nilai sesuai lingkungan masing-masing. File `.env` tersebut nantinya dibaca oleh `Core\Env::load()` saat proses bootstrap.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Variabel | Nilai Contoh | Kategori | Fungsi |
| :--- | :--- | :--- | :--- |
| `APP_NAME` | `"Nexus Framework"` | Aplikasi | Nama aplikasi. |
| `APP_ENV` | `local` | Aplikasi | Nama lingkungan eksekusi aplikasi (misal `local`). |
| `APP_DEBUG` | `true` | Aplikasi | Mengaktifkan tampilan error detail/debug (`Core\App`). |
| `APP_URL` | `http://localhost:8000` | Aplikasi | URL dasar aplikasi (dipakai oleh `asset()`, disk `public`, dll.). |
| `VITE_DEV_SERVER_URL` | `http://localhost:5173` | Frontend / Vite | URL server Vite HMR saat mode development (`Core\View\ViteAsset`). |
| `DB_CONNECTION` | `sqlite` | Database | Pilihan driver database default (`sqlite`, mendukung MySQL/PostgreSQL via PDO). |
| `DB_DATABASE` | `database/nexus.sqlite` | Database | Lokasi file SQLite atau nama database. |
| `DB_HOST` | `127.0.0.1` | Database | Host server database (untuk MySQL/PostgreSQL). |
| `DB_PORT` | `3306` | Database | Port server database (contoh default MySQL `3306`). |
| `DB_USERNAME` | `root` | Database | Username koneksi database. |
| `DB_PASSWORD` | `""` | Database | Password koneksi database (kosong di template). |
| `FILESYSTEM_DISK` | `local` | Storage | Disk default yang digunakan oleh `Core\Storage\Storage`. |
| `MIDTRANS_SERVER_KEY` | *(kosong)* | Payment Gateway | Server key Midtrans (diisi di `.env` lokal/produksi). |
| `MIDTRANS_CLIENT_KEY` | *(kosong)* | Payment Gateway | Client key Midtrans (diisi di `.env` lokal/produksi). |
| `MIDTRANS_IS_PRODUCTION` | `false` | Payment Gateway | Menentukan mode sandbox (`false`) atau produksi (`true`) Midtrans. |
| `IS_AAPANEL` | `false` | Deployment | Menandakan struktur deployment aaPanel (web root berada 1 tingkat di luar folder proyek). |
| `PUBLIC_PATH` | `../` *(dikomentari `#`)* | Deployment | Kustomisasi path direktori `public` jika lokasinya tidak di standar atau bukan `../`. |

---

## 3. Method / Fungsi Utama

File `.env.example` adalah file teks key-value (bukan kode program), sehingga tidak memiliki method atau fungsi. Nilai-nilai dari file `.env` (yang disalin dari template ini) diparsing oleh `Core\Env::load()` dan diakses di seluruh aplikasi lewat fungsi helper `env($key, $default)` atau `Core\Env::get()`.

---

## 4. Alur Penggunaan & Interaksi

1. Developer menyalin `.env.example` menjadi `.env` di root proyek (atau 1 level di atas root proyek pada skenario deployment tertentu).
2. Saat request masuk, `bootstrap/app.php` memanggil `Env::load(...)` untuk membaca file `.env`.
3. Nilai variabel otomatis tersedia untuk:
   - `config/database.php` (`DB_*`)
   - `config/filesystems.php` (`FILESYSTEM_DISK`, `APP_URL`)
   - `core/helpers.php` (`APP_URL`, `IS_AAPANEL`, `PUBLIC_PATH`)
   - `core/App.php` (`APP_DEBUG`)
   - `core/View/ViteAsset.php` (`VITE_DEV_SERVER_URL`)
   - `vite.config.js` (`IS_AAPANEL`, `PUBLIC_PATH`)

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Keamanan & Kolaborasi Tim**: `.env.example` menjaga agar struktur konfigurasi tetap terdokumentasi di Git tanpa membocorkan password atau `MIDTRANS_SERVER_KEY` yang sebenarnya.
- **Konfigurasi Lintas Stack (PHP + Node/Vite)**: Variabel seperti `IS_AAPANEL` dan `PUBLIC_PATH` dibaca oleh kedua sisi—baik PHP (`public_path()`) maupun Vite (`vite.config.js`).
- **Siap Pakai Lokal**: Nilai bawaan sudah disetel untuk pengembangan lokal (`APP_DEBUG=true`, `DB_CONNECTION=sqlite`, `VITE_DEV_SERVER_URL=http://localhost:5173`).
