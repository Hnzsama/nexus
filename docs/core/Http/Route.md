# Route

- **Path Sumber**: `core/Http/Route.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Representasi satu definisi rute HTTP beserta method yang diizinkan, pola URI, action handler, daftar middleware, nama rute, dan logika pencocokan URL.

---

## 1. Gambaran Umum & Konsep Sederhana

Setiap baris yang Anda tulis di `routes/web.php`—misalnya `Router::get('/users/{id}', [UserController::class, 'show'])->name('users.show')`—sebenarnya menghasilkan satu objek `Route`.

Objek `Route` menyimpan detail rute tersebut: HTTP method apa saja yang diterima (`GET`, `POST`, `ANY`, dll.), pola alamat URL-nya, siapa penangan (*action*)-nya, middleware apa yang menempel padanya, dan nama uniknya. Ketika ada request masuk, `Router` bertanya kepada setiap objek `Route` melalui method `matches()` apakah rute ini cocok dengan method dan URL permintaan, sekaligus mengekstrak parameter dinamis seperti `{id}`.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$middlewares` | `protected` | `array<int, string\|Closure>` | `[]` | Daftar middleware yang terikat khusus pada rute ini. |
| `$name` | `protected` | `?string` | `null` | Nama unik rute (misalnya `'users.show'`). |
| `$methods` | `protected` (promoted) | `array<int, string>` | *(Wajib, dinormalisasi uppercase)* | Daftar HTTP method yang diterima oleh rute. |
| `$uri` | `protected` (promoted) | `string` | *(Wajib, dinormalisasi `'/' . trim(...)`)* | Pola URI rute (contoh: `'/users/{id}'`). |
| `$action` | `protected` (promoted) | `mixed` | *(Wajib)* | Handler rute: `Closure`, `[Controller, method]`, atau `'Controller@method'`. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### `__construct(string|array $methods, string $uri, mixed $action)`
- **Visibilitas**: `public`
- **Fungsi**: Menginisialisasi rute baru.
- **Alur Logika**: Mengonversi `$methods` menjadi array huruf besar (`array_map('strtoupper', (array) $methods)`), dan menormalisasi `$uri` menjadi `'/' . trim($uri, '/')`.

### `middleware(string|array|Closure $middleware): self`
- **Visibilitas**: `public`
- **Fungsi**: Menambahkan satu atau beberapa middleware ke `$this->middlewares` secara *fluent* (`return $this`).

### `name(string $name): self`
- **Visibilitas**: `public`
- **Fungsi**: Memberikan nama unik pada rute (`$this->name = $name`), mendaftarkannya langsung ke `Router::getInstance()->registerNamedRoute($name, $this)`, lalu mengembalikan `$this`.

### `matches(string $method, string $path, array &$params = []): bool`
- **Visibilitas**: `public`
- **Fungsi**: Memeriksa apakah rute cocok dengan HTTP method dan URI `$path`, sekaligus mengekstrak parameter dinamis ke `$params`.
- **Alur Logika**:
  1. Mengosongkan `$params = []`.
  2. Mengecek apakah `'ANY'` atau `$method` ada di dalam `$this->methods` (pencarian ketat). Jika tidak, mengembalikan `false`.
  3. Menormalisasi `$path = '/' . trim($path, '/')`.
  4. Jika `$this->uri === $path` (kecocokan eksak), langsung mengembalikan `true`.
  5. Mengubah placeholder `{param}` pada `$this->uri` menjadi regex *named capturing group* `(?P<param>[^/]+)` lalu mencocokkannya dengan `preg_match('#^' . $pattern . '$#', $path, $matches)`.
  6. Jika cocok, setiap key bertipe string di `$matches` disimpan ke `$params[$key] = urldecode($value)` dan mengembalikan `true`. Jika tidak cocok, mengembalikan `false`.

### `matchesUri(string $path): bool`
- **Visibilitas**: `public`
- **Fungsi**: Memeriksa apakah `$path` cocok dengan pola URI rute **tanpa** memeriksa HTTP method (dipakai `Router` untuk mendeteksi status `405 Method Not Allowed`).

### Getter Methods
- **`getMethods(): array`**: Mengembalikan `$this->methods`.
- **`getUri(): string`**: Mengembalikan `$this->uri`.
- **`getAction(): mixed`**: Mengembalikan `$this->action`.
- **`getMiddlewares(): array`**: Mengembalikan `$this->middlewares`.
- **`getName(): ?string`**: Mengembalikan `$this->name`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Http\Route;

$route = new Route(['GET', 'HEAD'], '/posts/{slug}', [PostController::class, 'show']);
$route->middleware('App\Middleware\LogMiddleware')->name('posts.show');

$params = [];
if ($route->matches('GET', '/posts/hello-world', $params)) {
    // $params => ['slug' => 'hello-world']
}
```

**Interaksi dengan Komponen Lain**:
- Dibuat dan dikumpulkan oleh `Core\Http\Router::addRoute()`.
- Saat `name()` dipanggil, otomatis mendaftarkan dirinya ke `Router::getInstance()->registerNamedRoute()`.
- Dipakai oleh `Router::dispatch()` untuk pencocokan URL/method (`matches()` & `matchesUri()`) serta oleh `Router::url()` untuk membaca pola URI via `getUri()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Normalisasi URI Konsisten**: Baik definisi rute di constructor maupun path masuk di `matches()` dinormalisasi menjadi `'/' . trim(..., '/')` sehingga perbedaan slash di akhir URL tidak menyebabkan mismatch.
- **Ekstraksi Parameter Dinamis via Named Regex**: Placeholder `{nama_param}` diubah menjadi `(?P<nama_param>[^/]+)` dan nilainya otomatis di-`urldecode()`.
- **Pemisahan `matches()` vs `matchesUri()`**: Memungkinkan `Router` membedakan antara URL yang benar-benar tidak ada (`404`) dengan URL yang ada tetapi salah HTTP method (`405`).
