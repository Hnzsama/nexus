# Request

- **Path Sumber**: `core/Http/Request.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Representasi HTTP Request yang membungkus superglobals PHP (`$_GET`, `$_POST`, `$_SERVER`, `$_COOKIE`, `$_FILES`, `php://input`), mendukung payload JSON, method spoofing, upload file, validasi, dan resolusi user aktif.

---

## 1. Gambaran Umum & Konsep Sederhana

Dalam PHP murni, data permintaan HTTP tersebar di banyak variabel global seperti `$_GET`, `$_POST`, `$_SERVER`, `$_FILES`, dan `php://input`. Mengaksesnya langsung membuat kode sulit diuji dan tidak konsisten.

`Request` menyatukan seluruh informasi tersebut ke dalam satu objek yang rapi. Melalui `Request::capture()`, framework menangkap seluruh state request saat ini. Controller maupun middleware lalu cukup memakai method seperti `$request->input('email')`, `$request->method()`, `$request->file('avatar')`, `$request->header('Authorization')`, hingga `$request->user()` tanpa menyentuh superglobals secara langsung.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$routeParams` | `protected` | `array<string, string>` | `[]` | Parameter rute dinamis hasil ekstraksi `Router` (misal `{id}`). |
| `$jsonPayload` | `protected` | `?array<string, mixed>` | `null` | Hasil `json_decode` dari `$rawBody` jika `isJson()` bernilai `true`. |
| `$query` | `protected` (promoted) | `array` | `[]` | Data query string (`$_GET`). |
| `$post` | `protected` (promoted) | `array` | `[]` | Data form POST (`$_POST`). |
| `$server` | `protected` (promoted) | `array` | `[]` | Informasi server & header (`$_SERVER`). |
| `$cookies` | `protected` (promoted) | `array` | `[]` | Data cookie (`$_COOKIE`). |
| `$files` | `protected` (promoted) | `array` | `[]` | Data file unggahan mentah (`$_FILES`). |
| `$rawBody` | `protected` (promoted) | `?string` | `null` | Isi body mentah (`php://input`). |
| `$validated` | `protected` | `array<string, mixed>` | `[]` | Menyimpan data yang lolos dari pemanggilan `validate()`. |
| `$resolvedUser` | `protected` | `?object` | `null` | Cache user yang sedang terautentikasi dari session atau Bearer token. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### Inisialisasi & Metadata HTTP
- **`__construct(array $query = [], array $post = [], array $server = [], array $cookies = [], array $files = [], ?string $rawBody = null)`**: Menyimpan seluruh komponen request dan langsung memanggil `$this->parseJsonBody()`.
- **`capture(): self`** (`public static`): Membuat instance `Request` dari `$_GET`, `$_POST`, `$_SERVER`, `$_COOKIE`, `$_FILES`, dan `file_get_contents('php://input') ?: null`.
- **`method(): string`**: Mengambil `REQUEST_METHOD` (default `'GET'`) dalam huruf besar. Jika `'POST'`, memeriksa spoofing method melalui `$this->post['_method']`, `$this->jsonPayload['_method']`, atau header `'X-HTTP-Method-Override'`; jika nilainya salah satu dari `PUT`, `PATCH`, `DELETE`, `OPTIONS`, mengembalikan method override tersebut.
- **`uri(): string`**: Mengambil `REQUEST_URI` (default `'/'`), mengekstrak bagian path tanpa query string dengan `parse_url(..., PHP_URL_PATH)`, lalu menormalisasi menjadi `'/' . trim($path, '/')`.
- **`path(): string`**: Alias untuk `$this->uri()`.
- **`ip(): string`**: Mengembalikan alamat IP client dengan urutan prioritas `HTTP_X_FORWARDED_FOR`, `HTTP_CLIENT_IP`, `REMOTE_ADDR`, atau `'127.0.0.1'`.
- **`rawBody(): ?string`**: Mengembalikan isi `$this->rawBody`.

### Akses Input & Parameter Rute
- **`query(?string $key = null, mixed $default = null): mixed`**: Mengambil seluruh `$_GET` (jika `$key === null`) atau satu item tertentu.
- **`post(?string $key = null, mixed $default = null): mixed`**: Mengambil seluruh `$_POST` (jika `$key === null`) atau satu item tertentu.
- **`all(): array`**: Menggabungkan `$this->query`, `$this->post`, `$this->jsonPayload ?? []`, dan `$this->routeParams` dengan `array_merge()` (nilai di urutan belakang menimpa key yang sama).
- **`input(?string $key = null, mixed $default = null): mixed`**: Mengambil semua input via `$this->all()` atau satu key dengan nilai `$default`.
- **`has(string $key): bool`**: Mengecek `array_key_exists($key, $this->all())`.
- **`setRouteParams(array $params): self`**: Mengatur `$this->routeParams` (dipanggil oleh `Router`).
- **`param(string $key, mixed $default = null): mixed`**: Mengambil satu parameter rute.
- **`params(): array`**: Mengembalikan seluruh `$this->routeParams`.

### File Upload (`UploadedFile`)
- **`file(string $key): ?UploadedFile`**: Mengecek `$this->files[$key]`; jika bukan array atau `error === UPLOAD_ERR_NO_FILE`, mengembalikan `null`, selain itu membungkusnya menjadi `new UploadedFile($file)`.
- **`allFiles(): array`**: Mengembalikan semua file valid yang di-upload dalam bentuk `array<string, UploadedFile>`.
- **`hasFile(string $key): bool`**: Mengembalikan `$this->file($key) !== null`.

### Header, Content Negotiation & Autentikasi
- **`headers(): array`**: Mengekstrak header dari `$this->server` yang berawalan `HTTP_` serta `CONTENT_TYPE`, `CONTENT_LENGTH`, `CONTENT_MD5`, lalu menormalisasi nama header menjadi huruf kecil dengan tanda `-` (contoh: `content-type`).
- **`header(string $key, ?string $default = null): ?string`**: Mengambil header secara *case-insensitive*.
- **`bearerToken(): ?string`**: Mengekstrak token dari header `authorization` dengan pola `/Bearer\s+(\S+)/i`.
- **`isJson(): bool`**: Mengecek apakah header `content-type` mengandung `'application/json'`.
- **`wantsJson(): bool`**: Mengecek apakah header `accept` mengandung `'application/json'`.
- **`isAjax(): bool`**: Mengecek apakah header `x-requested-with` bernilai `'xmlhttprequest'`.
- **`user(): ?object`**: Mengembalikan user yang sedang login (dengan caching ke `$this->resolvedUser`). Urutan pengecekannya:
  1. Memulai session PHP jika belum aktif dan header belum terkirim, lalu memeriksa `$_SESSION['user']` (dikonversi ke object jika berupa array).
  2. Memeriksa `$_SESSION['user_id']` dan mencari lewat `\App\Models\User::find($userId)`.
  3. Memeriksa `$this->bearerToken()` dan mencari lewat `\App\Models\User::where('api_token', $token)->first()`.
  4. Jika tidak ditemukan, mengembalikan `null`.

### Validasi & Helper Internal
- **`validate(array $rules, array $messages = [], array $attributes = []): array`**: Membuat `new \Core\Validation\Validator($this->all(), $rules, $messages, $attributes)`. Jika gagal, melempar `\Core\Validation\ValidationException($validator)`. Jika lolos, menyimpan hasilnya ke `$this->validated` dan mengembalikannya.
- **`validated(?string $key = null, mixed $default = null): mixed`**: Mengambil hasil validasi terakhir dari `$this->validated`.
- **`parseJsonBody(): void`** (`protected`): Jika `$this->rawBody` ada dan `$this->isJson()` bernilai `true`, mendecode JSON menjadi array asosiatif dan menyimpannya ke `$this->jsonPayload`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Http\Request;

$request = Request::capture();

$method = $request->method(); // 'GET', 'POST', 'PUT', dll.
$name = $request->input('name', 'Guest');
$avatar = $request->file('avatar'); // ?UploadedFile

if ($request->wantsJson()) {
    $token = $request->bearerToken();
}

$validated = $request->validate([
    'email' => 'required|email',
]);
```

**Interaksi dengan Komponen Lain**:
- Diwarisi oleh `Core\Http\FormRequest`.
- Dipakai di seluruh siklus `Router::dispatch()`, `MiddlewareInterface::handle()`, dan action `Controller`.
- Membungkus data upload menjadi `Core\Http\UploadedFile`.
- Memanfaatkan `Core\Validation\Validator` serta `App\Models\User` (untuk resolusi user).

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Abstraksi Superglobals yang Testable**: Karena semua input masuk lewat constructor, unit test bisa membuat `new Request(...)` tiruan tanpa memodifikasi `$_GET` atau `$_POST` global.
- **Method Spoofing untuk Form HTML**: Form HTML hanya mendukung `GET` dan `POST`; `Request::method()` otomatis mengenali `_method` atau header `X-HTTP-Method-Override` untuk mensimulasikan `PUT`, `PATCH`, dan `DELETE`.
- **Satu Pintu Input (`all()` & `input()`)**: Menggabungkan query string, form POST, JSON body, dan parameter rute dalam satu API yang seragam.
- **Resolusi User Multi-Strategi**: `user()` mendukung autentikasi berbasis session (`$_SESSION['user']` atau `$_SESSION['user_id']`) sekaligus token API (`Bearer`).
