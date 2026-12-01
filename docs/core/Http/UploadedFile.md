# UploadedFile

- **Path Sumber**: `core/Http/UploadedFile.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Pembungkus objek file unggahan dari superglobal `$_FILES` untuk inspeksi metadata, validasi status upload, pembuatan nama hash unik, dan penyimpanan langsung ke `Core\Storage\Storage`.

---

## 1. Gambaran Umum & Konsep Sederhana

Di PHP standar, file yang di-upload user melalui form berada di dalam array `$_FILES` yang struktur datanya terasa mentah (seperti `$file['tmp_name']`, `$file['error']`, `$file['size']`). Memindahkannya secara manual dengan `move_uploaded_file` juga rentan terhadap bentrokan nama file atau salah path direktori.

`UploadedFile` membungkus satu entri `$_FILES` menjadi objek berorientasi objek yang aman dan nyaman dipakai. Ketika Anda memanggil `$request->file('avatar')`, Anda mendapatkan objek `UploadedFile`. Dari objek ini, Anda bisa memeriksa apakah upload sukses (`isValid()`), mendeteksi tipe MIME asli di sisi server (`getMimeType()`), mengecek ukuran (`getSize()`), hingga langsung menyimpannya ke disk penyimpanan (`$file->store('avatars', 'public')`).

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$originalName` | `protected` | `string` | `''` (dari `$file['name']`) | Nama asli berkas dari client. |
| `$mimeType` | `protected` | `string` | `'application/octet-stream'` (dari `$file['type']`) | MIME type yang dilaporkan oleh client/browser. |
| `$tmpName` | `protected` | `string` | `''` (dari `$file['tmp_name']`) | Path sementara berkas di server. |
| `$error` | `protected` | `int` | `UPLOAD_ERR_NO_FILE` (dari `$file['error']`) | Kode error upload PHP. |
| `$size` | `protected` | `int` | `0` (dari `$file['size']`) | Ukuran berkas dalam satuan byte. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### `__construct(array $file)`
- **Visibilitas**: `public`
- **Fungsi**: Menginisialisasi seluruh properti dari elemen array standar `$_FILES` (`name`, `type`, `tmp_name`, `error`, `size`).

### Inspeksi Nama, Ekstensi, Ukuran, & MIME Type
- **`getClientOriginalName(): string`**: Mengembalikan `$this->originalName`.
- **`getClientOriginalExtension(): string`**: Mengambil ekstensi dari `$this->originalName` menggunakan `pathinfo(..., PATHINFO_EXTENSION)` dalam huruf kecil (`strtolower`).
- **`extension(): string`**: Alias untuk `$this->getClientOriginalExtension()`.
- **`getClientMimeType(): string`**: Mengembalikan `$this->mimeType` (MIME yang dikirim oleh client).
- **`getMimeType(): string`**: Mendeteksi MIME type secara *server-side* jika `$this->tmpName` dapat dibaca dan fungsi `mime_content_type()` tersedia; jika gagal atau tidak tersedia, fallback ke `$this->mimeType`.
- **`getSize(): int`**: Mengembalikan ukuran file dalam byte (`$this->size`).
- **`getError(): int`**: Mengembalikan kode error PHP (`$this->error`).
- **`isValid(): bool`**: Mengembalikan `true` hanya jika `$this->error === UPLOAD_ERR_OK` dan `is_readable($this->tmpName)`.
- **`getRealPath(): string`**: Mengembalikan path sementara `$this->tmpName`.

### Penamaan & Penyimpanan ke Storage
- **`hashName(?string $extension = null): string`**: Membuat nama file acak 32 karakter hex menggunakan `bin2hex(random_bytes(16))`. Jika ekstensi tidak kosong (pakai `$extension` jika diberikan, atau `$this->extension()`), mengembalikan `"{$random}.{$ext}"`.
- **`store(string $directory = '', string $disk = 'public'): string|false`**: Menyimpan file ke disk melalui `Storage::disk($disk)->putFile($directory, $this)`. Mengembalikan path relatif file atau `false` jika gagal.
- **`storeAs(string $directory, string $name, string $disk = 'public'): string|false`**: Menyimpan file dengan nama khusus melalui `Storage::disk($disk)->putFileAs($directory, $this, $name)`.
- **`toArray(): array`**: Mengembalikan ringkasan properti berkas dalam array asosiatif (`name`, `type`, `tmp_name`, `error`, `size`, `extension`, `valid`).

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Http\Request;
use Core\Storage\Storage;

// Di dalam Controller:
$file = $request->file('avatar');

if ($file && $file->isValid()) {
    $mime = $file->getMimeType();
    $path = $file->store('avatars', 'public'); // contoh: 'avatars/a1b2c3...jpg'
    $publicUrl = Storage::url($path);
}
```

**Interaksi dengan Komponen Lain**:
- Diinstansiasi oleh `Core\Http\Request::file()` dan `Core\Http\Request::allFiles()`.
- Berinteraksi langsung dengan `Core\Storage\Storage::disk()` (`putFile` dan `putFileAs`) untuk menyimpan file secara terpusat.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Deteksi MIME Server-Side**: Membedakan `getClientMimeType()` (header browser yang bisa dipalsukan) dengan `getMimeType()` (menggunakan `mime_content_type()` pada file sementara di server).
- **Nama Unik Anti-Collision**: `hashName()` menggunakan `random_bytes(16)` yang aman secara kriptografis untuk mencegah file saling menimpa saat di-upload bersamaan.
- **Terintegrasi dengan `Core\Storage\Storage`**: Developer cukup memanggil `$file->store('avatars', 'public')` sesuai standar filesystem Nexus tanpa menulis `move_uploaded_file()` manual.
