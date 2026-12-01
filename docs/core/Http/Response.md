# Response

- **Path Sumber**: `core/Http/Response.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Representasi HTTP Response (status code, header, dan body) beserta factory helper untuk JSON, HTML, redirect, dan pengiriman output ke client.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika `Request` adalah "surat permintaan" dari browser, maka `Response` adalah "amplop balasan" dari server. Alih-alih langsung memanggil `header(...)` dan `echo ...` secara acak di dalam Controller (yang menyulitkan middleware untuk memodifikasi hasil akhir), seluruh Controller mengembalikan objek `Response`.

`Response` menyimpan tiga bagian utama: kode status HTTP (misalnya `200`, `404`), daftar header HTTP, dan isi kontennya. Saat seluruh pipeline middleware selesai, entry point aplikasi cukup memanggil `$response->send()` satu kali untuk mengirim semuanya ke browser.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$content` | `protected` (promoted) | `mixed` | `''` | Isi body response (string, array, objek, dll.). |
| `$status` | `protected` (promoted) | `int` | `200` | Kode status HTTP (contoh: `200`, `302`, `404`). |
| `$headers` | `protected` (promoted) | `array<string, string>` | `[]` | Daftar pasangan nama-nilai header HTTP. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### Pembuatan & Factory Methods
- **`__construct(mixed $content = '', int $status = 200, array $headers = [])`**: Menginisialisasi isi konten, status HTTP, dan header awal.
- **`make(mixed $content = '', int $status = 200, array $headers = []): self`** (`public static`): Factory statis untuk membuat instance `Response` baru.
- **`json(mixed $data, int $status = 200, array $headers = []): self`** (`public static`): Menetapkan header `'Content-Type' => 'application/json; charset=utf-8'`, meng-encode `$data` dengan flag `JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES` (fallback `'{}'` jika gagal), dan mengembalikan instance `Response`.
- **`html(string $html, int $status = 200, array $headers = []): self`** (`public static`): Menetapkan header `'Content-Type' => 'text/html; charset=utf-8'` dan mengembalikan instance `Response`.
- **`redirect(string $url, int $status = 302): self`** (`public static`): Membuat `Response` kosong dengan status redirect (default `302`) dan menambahkan header `'Location' => $url`.

### Pengaturan & Pembacaan Status, Header, dan Konten
- **`setStatus(int $status): self`**: Mengubah HTTP status code dan mengembalikan `$this`.
- **`getStatus(): int`**: Mengembalikan `$this->status`.
- **`getStatusCode(): int`**: Alias `getStatus()` untuk kompatibilitas penamaan PSR standar.
- **`header(string $name, string $value): self`**: Menambahkan atau menimpa satu header HTTP dan mengembalikan `$this`.
- **`getHeader(string $name, ?string $default = null): ?string`**: Mencari nilai header secara *case-insensitive* (membandingkan `strtolower($key)`), mengembalikan `$default` jika tidak ditemukan.
- **`withHeaders(array $headers): self`**: Menambahkan banyak header sekaligus dari array asosiatif dan mengembalikan `$this`.
- **`getHeaders(): array`**: Mengembalikan seluruh array `$this->headers`.
- **`setContent(mixed $content): self`**: Mengubah `$this->content` dan mengembalikan `$this`.
- **`getContent(): mixed`**: Mengembalikan `$this->content`.

### Pengiriman ke Client
- **`send(): void`**:
  1. Jika `!headers_sent()`, mengatur kode status melalui `http_response_code($this->status)` dan mengirim setiap header dengan `header("{$name}: {$value}")`.
  2. Jika `$this->content` bertipe `array` atau `object`, mencetak hasil `json_encode($this->content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)`. Jika tidak, mencetak `(string) $this->content`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Http\Response;

// Response JSON dengan header tambahan
$res = Response::json(['status' => 'ok', 'items' => [1, 2, 3]], 200)
    ->header('X-Api-Version', '1.0');

// Response Redirect
$redirect = Response::redirect('/dashboard');

// Mengirim ke output browser
$res->send();
```

**Interaksi dengan Komponen Lain**:
- Menjadi tipe nilai kembalian wajib bagi `MiddlewareInterface::handle()`, `Router::dispatch()`, `Router::invokeAction()`, dan method helper di `Controller`.
- `Router::invokeAction()` otomatis membungkus nilai kembalian non-`Response`: array/object menjadi `Response::json()`, dan tipe lainnya menjadi `Response::html()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Fluent Interface**: Method mutator seperti `setStatus()`, `header()`, `withHeaders()`, dan `setContent()` mengembalikan `$this` sehingga mudah dirangkai.
- **Factory Semantik**: `Response::json()`, `Response::html()`, dan `Response::redirect()` otomatis mengatur `Content-Type` atau `Location` header dengan benar.
- **Aman Saat Pengiriman**: `send()` memeriksa `!headers_sent()` sebelum memanggil `http_response_code()` dan `header()`, serta otomatis melakukan `json_encode` jika konten berupa array/objek.
