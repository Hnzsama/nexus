# `Core\Storage\Storage`

- **Path Sumber**: `core/Storage/Storage.php`
- **Namespace / Jenis**: `Core\Storage` / Class Facade (`Core\Storage\Storage`)
- **Peran Utama**: Facade utama manajemen filesystem di Nexus Framework yang mengelola cache instance `Disk`, pemuatan `config/filesystems.php`, pembuatan symlink `public/storage`, dan penerusan pemanggilan method statis ke disk yang sesuai.

---

## 1. Gambaran Umum & Konsep Sederhana

`Core\Storage\Storage` adalah pintu gerbang statis yang membuat operasi file terasa semudah memanggil `Storage::put(...)`, `Storage::get(...)`, atau `Storage::disk('public')->putFile(...)`.

Di balik layar, class ini membaca `config/filesystems.php`, membuat dan menyimpan cache instance `Disk` agar tidak dibuat berulang kali, serta menyediakan perintah `Storage::link()` untuk menghubungkan `storage/app/public` ke `public/storage` agar file unggahan bisa diakses oleh browser.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti | Visibilitas & Tipe | Fungsi |
| :--- | :--- | :--- |
| `$disks` | `protected static array<string, Disk>` | Cache instance `Disk` yang sudah pernah diinisialisasi per nama disk. |
| `$config` | `protected static ?array<string, mixed>` | Cache isi konfigurasi `config/filesystems.php`. |

---

## 3. Method / Fungsi Utama

### Manajemen Disk & Konfigurasi
- `public static function disk(?string $name = null): Disk`:
  1. Memuat konfigurasi via `static::getConfig()`.
  2. Jika `$name` null/kosong, mengambil `$config['default'] ?? 'local'`.
  3. Mengembalikan instance dari `static::$disks[$diskName]` jika sudah di-cache.
  4. Jika definisi disk tidak ditemukan di `$config['disks']`, melempar `RuntimeException`.
  5. Membuat `new Disk($diskName, $diskConfig)`, menyimpannya di cache, dan mengembalikannya.
- `protected static function getConfig(): array`: Membaca `\base_path('config/filesystems.php')` sekali lalu menyimpannya di `static::$config`. Jika file konfigurasi tidak ditemukan, menyediakan fallback default untuk disk `'local'` (`storage/app/private`) dan `'public'` (`storage/app/public`, url `'/storage'`).
- `public static function link(): bool`:
  1. Menentukan `$target = \storage_path('app/public')` dan `$link = \public_path('storage')`.
  2. Membuat folder `$target` jika belum ada.
  3. Mengembalikan `true` jika `$link` sudah ada (`file_exists` atau `is_link`).
  4. Membuat symlink menggunakan `@symlink($target, $link)`, atau fallback `@exec('ln -s ...')` jika `symlink` tidak tersedia.

### Forwarding & Explicit Static Helper Methods
- `__callStatic(string $method, array $arguments): mixed`: Meneruskan pemanggilan method dinamis yang tidak tertulis eksplisit ke `static::disk()->{$method}(...$arguments)`.
- Method statis eksplisit (untuk auto-completion IDE) yang **meneruskan ke disk default (`static::disk()`)**:
  - `path()`, `exists()`, `missing()`, `get()`, `put()`, `prepend()`, `append()`, `delete()`, `copy()`, `move()`, `size()`, `lastModified()`, `mimeType()`, `files()`, `allFiles()`, `directories()`, `makeDirectory()`, `deleteDirectory()`.
- Method statis eksplisit yang **secara khusus meneruskan ke disk `'public'` (`static::disk('public')`)**:
  - `url(string $path): string`
  - `putFile(string $directory, UploadedFile|array $file, ?string $name = null): string|false`
  - `putFileAs(string $directory, UploadedFile|array $file, string $name): string|false`

---

## 4. Alur Penggunaan & Interaksi

1. Helper global `storage(?string $disk = null)` di `core/helpers.php` memanggil langsung `Storage::disk($disk)`.
2. Saat CLI menjalankan perintah pembuatan symlink storage, `Storage::link()` menghubungkan `storage/app/public` ke `public/storage`.
3. Ketika memanggil `Storage::putFile('avatars', $file)` atau `Storage::url($path)`, `Storage` otomatis mengarahkannya ke disk `'public'`, sedangkan `Storage::put(...)` atau `Storage::get(...)` menggunakan disk default (`'local'` secara bawaan).

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Smart Default Routing**: `putFile()`, `putFileAs()`, dan `url()` langsung diarahkan ke disk `'public'`, sementara operasi berkas umum diarahkan ke disk default (`local` privat) agar file sensitif tidak mudah bocor ke publik.
- **Caching Disk & Config**: Menghindari pembacaan ulang `config/filesystems.php` dan instansiasi objek `Disk` berulang kali dalam satu request.
- **IDE-Friendly Facade**: Meskipun memiliki `__callStatic`, seluruh method utama tetap dideklarasikan secara eksplisit dengan type hint lengkap.
