# `config/filesystems.php`

- **Path Sumber**: `config/filesystems.php`
- **Namespace / Jenis**: File Konfigurasi PHP (`return array`)
- **Peran Utama**: Mengatur daftar *disk* penyimpanan berkas aplikasi (`local` untuk file privat dan `public` untuk file yang bisa diakses publik) beserta driver, lokasi root, dan URL dasarnya.

---

## 1. Gambaran Umum & Konsep Sederhana

Bayangkan `config/filesystems.php` seperti pengaturan "lemari penyimpanan" aplikasi. Aplikasi memisahkan berkas menjadi dua area utama:
1. **Lemari Privat (`local`)**: Menyimpan berkas internal yang tidak boleh diakses langsung lewat URL browser (berada di `storage/app/private`).
2. **Lemari Publik (`public`)**: Menyimpan berkas unggahan seperti avatar atau lampiran yang perlu ditampilkan ke pengguna lewat web (berada di `storage/app/public` dan diakses melalui `/storage`).

Konfigurasi ini dipakai oleh class `Core\Storage\Storage` dan helper `storage()` saat aplikasi membaca, menyimpan, atau membuat URL berkas.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Key Konfigurasi | Tipe | Default / Nilai | Fungsi |
| :--- | :--- | :--- | :--- |
| `default` | `string` | `env('FILESYSTEM_DISK', 'local')` | Disk default yang digunakan ketika `Storage` dipanggil tanpa nama disk. |
| `disks` | `array` | `['local' => ..., 'public' => ...]` | Kumpulan konfigurasi disk yang tersedia. |
| `disks.local.driver` | `string` | `'local'` | Driver penyimpanan lokal untuk disk `local`. |
| `disks.local.root` | `string` | `storage_path('app/private')` | Direktori root fisik penyimpanan file privat. |
| `disks.local.throw` | `bool` | `false` | Penanda perilaku lempar exception pada konfigurasi disk `local`. |
| `disks.public.driver` | `string` | `'local'` | Driver penyimpanan lokal untuk disk `public`. |
| `disks.public.root` | `string` | `storage_path('app/public')` | Direktori root fisik penyimpanan file publik. |
| `disks.public.url` | `string` | `env('APP_URL', 'http://127.0.0.1:8000') . '/storage'` | Basis URL publik untuk mengakses berkas pada disk `public`. |
| `disks.public.visibility` | `string` | `'public'` | Menandai visibilitas disk sebagai publik. |
| `disks.public.throw` | `bool` | `false` | Penanda perilaku lempar exception pada konfigurasi disk `public`. |

---

## 3. Method / Fungsi Utama

File ini mengembalikan array konfigurasi secara langsung (`declare(strict_types=1);`) tanpa mendefinisikan class atau fungsi baru.

Helper yang dipakai di dalam konfigurasi ini:
- `env(string $key, mixed $default = null)`: Mengambil nilai `FILESYSTEM_DISK` dan `APP_URL` dari environment.
- `storage_path(string $path = '')`: Menentukan path absolut ke folder `storage/app/private` dan `storage/app/public`.

---

## 4. Alur Penggunaan & Interaksi

1. Saat `Core\Storage\Storage::disk()` atau helper `storage()` dipanggil, `Storage::getConfig()` memuat `config/filesystems.php`.
2. Jika nama disk tidak ditentukan, `Storage` membaca key `default` (bawaan `'local'`).
3. Konfigurasi disk terpilih (`root`, `url`, dll.) diteruskan untuk membuat instance `Core\Storage\Disk`.
4. Untuk disk `public`, agar file di `storage/app/public` bisa diakses lewat `APP_URL/storage`, dibuat symbolic link menuju `public/storage` (via `Storage::link()`).

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Pemisahan Keamanan Privat vs Publik**: Berkas sensitif otomatis terisolasi di `storage/app/private` (`local`), sedangkan berkas tampilan seperti avatar berada di `storage/app/public` (`public`).
- **Konsistensi URL Publik**: Disk `public` secara dinamis menggabungkan `APP_URL` dengan `/storage`, sehingga URL aset tetap akurat baik di lokal maupun saat berpindah domain.
- **Terintegrasi dengan `Storage` Facade**: Mengubah lokasi penyimpanan cukup dilakukan di file konfigurasi ini tanpa mengubah kode controller atau service.
