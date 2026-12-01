# `Core\Storage\Disk`

- **Path Sumber**: `core/Storage/Disk.php`
- **Namespace / Jenis**: `Core\Storage` / Class (`Core\Storage\Disk`)
- **Peran Utama**: Merepresentasikan satu disk penyimpanan berkas dengan direktori root terisolasi serta menyediakan API lengkap untuk membaca, menulis, menyalin, memindahkan, menghapus, memeriksa metadata, dan mengunggah file.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika `Core\Storage\Storage` adalah manajer gudang, maka `Core\Storage\Disk` adalah "satu unit ruang penyimpanan fisik" (misalnya ruang `local` privat atau ruang `public`).

Setiap `Disk` mengunci seluruh operasi file di dalam direktori `$root` miliknya agar terorganisir. Di dalamnya tersedia method intuitif untuk pekerjaan sehari-hari: cek file (`exists`, `missing`), baca/tulis (`get`, `put`, `prepend`, `append`), manajemen folder (`files`, `allFiles`, `directories`, `makeDirectory`, `deleteDirectory`), info file (`size`, `lastModified`, `mimeType`), hingga penyimpanan file upload (`putFile`, `putFileAs`).

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti | Visibilitas & Tipe | Fungsi |
| :--- | :--- | :--- |
| `$name` | `protected string` | Nama identifikasi disk (promoted property dari konstruktor). |
| `$config` | `protected array<string, mixed>` | Konfigurasi disk dari `config/filesystems.php` (promoted property). |
| `$root` | `protected string` | Path absolut direktori root disk (default fallback `\storage_path('app')`). |
| `$baseUrl` | `protected string` | Basis URL publik dari `$config['url']` (tanpa trailing slash). |

---

## 3. Method / Fungsi Utama

### Konstruktor & Path/URL
- `__construct(protected string $name, protected array $config)`: Mengatur `$this->root` dan `$this->baseUrl`, lalu otomatis membuat direktori root (`mkdir(..., 0755, true)`) jika belum ada.
- `path(string $path = ''): string`: Menggabungkan `$this->root` dengan `$path` relatif menggunakan `DIRECTORY_SEPARATOR`.
- `url(string $path): string`: Mengembalikan `$this->baseUrl . '/' . ltrim($path, '/')`, atau `'/storage/' . ltrim($path, '/')` jika `$baseUrl` kosong.

### Operasi Baca, Tulis & Eksistensi
- `exists(string $path): bool` / `missing(string $path): bool`: Mengecek keberadaan berkas/direktori lewat `file_exists()`.
- `get(string $path): ?string`: Membaca isi file (`file_get_contents`) jika `is_file()` dan `is_readable()`; mengembalikan `null` jika tidak ada atau gagal.
- `put(string $path, mixed $contents): bool`: Membuat parent directory otomatis bila perlu, lalu menulis isi file (mendukung `resource` stream via `stream_get_contents()` maupun string).
- `prepend(string $path, string $data): bool`: Menambahkan `$data` di awal isi file yang sudah ada, atau membuat file baru jika belum ada.
- `append(string $path, string $data): bool`: Menambahkan `$data` ke akhir file menggunakan flag `FILE_APPEND`.

### Manipulasi & Metadata Berkas
- `delete(string|array $paths): bool`: Menghapus satu atau beberapa file; mengembalikan `false` jika ada file yang gagal di-`unlink()`.
- `copy(string $from, string $to): bool`: Menyalin file di dalam disk yang sama (membuat direktori tujuan otomatis jika belum ada).
- `move(string $from, string $to): bool`: Memindahkan/mengubah nama file dengan `rename()`.
- `size(string $path): int`: Mengembalikan ukuran file dalam byte (`filesize`), atau `0`.
- `lastModified(string $path): int`: Mengembalikan timestamp modifikasi terakhir (`filemtime`), atau `0`.
- `mimeType(string $path): ?string`: Mendeteksi tipe MIME menggunakan `finfo_open(FILEINFO_MIME_TYPE)` dan `finfo_file()`.

### Manajemen Direktori
- `files(string $directory = '', bool $recursive = false): array`: Mengambil daftar path relatif file (dengan separator `/`) menggunakan `FilesystemIterator` atau `RecursiveIteratorIterator`.
- `allFiles(string $directory = ''): array`: Pintasan untuk `$this->files($directory, true)`.
- `directories(string $directory = '', bool $recursive = false): array`: Mengambil daftar path relatif subdirektori.
- `makeDirectory(string $path): bool`: Membuat direktori secara rekursif (`0755`).
- `deleteDirectory(string $directory): bool`: Menghapus direktori beserta seluruh subdirektori dan isinya (`RecursiveIteratorIterator::CHILD_FIRST`).

### Upload File
- `putFile(string $directory, UploadedFile|array $file, ?string $name = null): string|false`:
  1. Jika `$file` berbentuk array (`$_FILES`), membungkusnya dengan `new UploadedFile($file)`.
  2. Memastikan `$file->isValid()`, jika tidak kembalikan `false`.
  3. Menentukan nama target (`$name ?: $file->hashName()`), membuat direktori tujuan jika belum ada.
  4. Memindahkan via `move_uploaded_file()` jika `is_uploaded_file()`, atau fallback `copy()`. Mengembalikan path relatif file jika sukses, atau `false` jika gagal.
- `putFileAs(string $directory, UploadedFile|array $file, string $name): string|false`: Memanggil `putFile()` dengan nama file kustom wajib.

---

## 4. Alur Penggunaan & Interaksi

1. `Core\Storage\Storage::disk('public')` menginstansiasi `new Disk('public', $diskConfig)` dan menyimpannya di cache.
2. Controller memanggil `$disk->putFile('avatars', $uploadedFile)` atau `$disk->url($path)` untuk menyimpan dan menampilkan berkas unggahan.
3. `Core\Http\UploadedFile` berinteraksi langsung dengan `Disk::putFile()` saat validasi upload dan pembuatan nama hash unik.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Auto-Create Direktori**: `put()`, `append()`, `copy()`, `move()`, dan `putFile()` otomatis membuat direktori induk jika belum tersedia, sehingga mengurangi boilerplate kode.
- **Upload Aman & Fleksibel**: Mendukung objek `Core\Http\UploadedFile` maupun array mentah, dengan penamaan acak otomatis (`hashName()`) atau nama kustom (`putFileAs()`).
- **Normalisasi Path Lintas OS**: `files()` dan `directories()` menormalkan separator `\` menjadi `/`.
