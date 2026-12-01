# Router

- **Path Sumber**: `core/Http/Router.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Pusat registrasi rute, grup rute bersarang, pipeline middleware bergaya *onion*, *dependency injection* argumen controller (termasuk `FormRequest`), serta generator URL bernama (*named routes*).

---

## 1. Gambaran Umum & Konsep Sederhana

`Router` adalah "pengatur lalu lintas" utama dari seluruh permintaan HTTP di framework Nexus. Ketika sebuah `Request` masuk, `Router` mencocokkannya dengan daftar rute yang sudah didaftarkan (seperti di `routes/web.php`).

Selain menentukan Controller atau Closure mana yang harus dijalankan, `Router` juga:
1. Membedakan error **404 Not Found** dan **405 Method Not Allowed** (dengan output JSON otomatis jika client meminta JSON, atau HTML dark-mode jika browser).
2. Mengalirkan request melewati tumpukan middleware global dan middleware khusus rute dalam pola *onion pipeline*.
3. Memeriksa parameter method Controller menggunakan PHP **Reflection**: jika menemukan parameter turunan `FormRequest`, otomatis melakukan validasi sebelum method Controller dieksekusi; jika menemukan `Request`, otomatis menyuntikkan request aktif; dan mengisi parameter rute seperti `$id`.
4. Menyediakan generator URL untuk *named routes* (`url()` / `Router::routeUrl()`).

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$instance` | `protected static` | `?self` | `null` | Singleton instance router aktif. |
| `$routes` | `protected` | `array<int, Route>` | `[]` | Koleksi seluruh objek `Route` yang terdaftar. |
| `$namedRoutes` | `protected` | `array<string, Route>` | `[]` | Peta rute berdasarkan nama uniknya (`name => Route`). |
| `$globalMiddlewares` | `protected` | `array<int, string\|Closure>` | `[]` | Daftar middleware yang selalu dijalankan pada setiap request yang cocok dengan rute. |
| `$groupStack` | `protected` | `array<int, array{prefix: string, middlewares: array}>` | `[]` | Tumpukan konteks grup rute (`prefix` & `middlewares`) saat `addGroup()` bersarang dieksekusi. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### Singleton & Registrasi Middleware Global
- **`__construct()`**: Mengisi `self::$instance = $this`.
- **`getInstance(): self`** (`public static`): Mengembalikan `self::$instance`, atau membuat `new self()` jika masih `null`.
- **`use(string|array|Closure $middleware): self`**: Menambahkan satu atau beberapa middleware ke `$this->globalMiddlewares`.

### Registrasi Rute & Grup (Instance & Static Shortcuts)
- **Method Instance**: `addGet($uri, $action)` (mendaftarkan `['GET', 'HEAD']`), `addPost($uri, $action)`, `addPut($uri, $action)`, `addPatch($uri, $action)`, `addDelete($uri, $action)`, `addAny($uri, $action)` (method `'ANY'`). Semuanya memanggil `addRoute()`.
- **Method Static Shortcuts**: `Router::get()`, `Router::post()`, `Router::put()`, `Router::patch()`, `Router::delete()`, `Router::any()`, dan `Router::group()` — masing-masing memanggil method instance pada `self::getInstance()`.
- **`addGroup(array $attributes, Closure $callback): void`**: Mendorong `prefix` (dinormalisasi `'/' . trim(...)`) dan `middleware` ke `$this->groupStack`, memanggil `$callback($this)`, lalu melakukan `array_pop($this->groupStack)` agar mendukung grup bersarang.
- **`addRoute(string|array $methods, string $uri, mixed $action): Route`**: Menggabungkan seluruh `prefix` dan `middlewares` dari `$this->groupStack`, membuat `new Route($methods, $fullUri, $action)`, menempelkan middleware grup jika ada, menyimpannya ke `$this->routes`, dan mengembalikannya.
- **`getRoutes(): array`**: Mengembalikan seluruh `$this->routes`.

### Dispatching & Middleware Pipeline
- **`dispatch(Request $request): Response`**:
  1. Mengambil `$method = $request->method()` dan `$uri = $request->uri()`.
  2. Melakukan iterasi `$this->routes`: jika `$route->matches($method, $uri, $params)` cocok, hentikan loop. Jika tidak cocok method tetapi `$route->matchesUri($uri)` cocok, tandai `$uriMatchedWithoutMethod = true`.
  3. Jika tidak ada yang cocok: kembalikan `methodNotAllowedResponse($request)` (405) bila `$uriMatchedWithoutMethod` bernilai `true`, atau `notFoundResponse($request)` (404) bila tidak ada rute yang cocok sama sekali.
  4. Menyuntikkan parameter rute ke request: `$request->setRouteParams($params)`.
  5. Menggabungkan `$this->globalMiddlewares` dan `$matchedRoute->getMiddlewares()`.
  6. Menyusun *onion pipeline* memakai `array_reduce(array_reverse($pipelineMiddlewares), ...)` dengan tujuan akhir `$this->invokeAction($matchedRoute->getAction(), $req)`, lalu menjalankannya dengan `$pipeline($request)`.

### Eksekusi Action & Resolusi Dependensi (Internal)
- **`invokeAction(mixed $action, Request $request): Response`** (`protected`):
  - Mendukung 3 format `$action`:
    1. `Closure`: Direfleksikan dengan `ReflectionFunction`.
    2. `array` `[class/object, method]` (2 elemen): Menginstansiasi class jika berupa string dan merefleksikan dengan `ReflectionMethod`.
    3. `string` `'Class@method'`: Jika diawali `'App\\'`, langsung dipakai; jika tidak, mencoba `"App\\Handlers\\{$class}"`, lalu fallback ke `"App\\Controllers\\{$class}"`. Melempar `RuntimeException` jika class tidak ditemukan.
    4. Format lain: melempar `RuntimeException("Format rute action tidak valid.")`.
  - Argumen fungsi/method diselesaikan melalui `resolveActionArguments()`.
  - Nilai kembalian `$result` dinormalisasi: jika sudah `Response` langsung dikembalikan; jika `array` atau `object` dibungkus `Response::json($result)`; selain itu dibungkus `Response::html((string) $result)`.
- **`resolveActionArguments(ReflectionFunctionAbstract $reflector, Request $request): array`** (`protected`):
  - Untuk setiap parameter:
    1. Jika bertipe class turunan `FormRequest`: memanggil `$className::createFrom($request)` dan `$formRequest->validateResolved()`, lalu meng-inject objek tersebut.
    2. Jika bertipe `Request` (atau turunannya via `is_a()`): meng-inject `$request`.
    3. Jika tidak, mencocokkan nama parameter dengan `$routeParams[$name]` (dan menghapusnya dari sisa `$routeParams`), atau mengambil elemen berikutnya via `array_shift($routeParams)`, atau `getDefaultValue()`, atau `null`.
- **`resolveMiddleware(mixed $middleware): MiddlewareInterface`** (`protected`):
  - Jika sudah `MiddlewareInterface`, kembalikan langsung.
  - Jika string nama class yang ada dan mengimplementasikan `MiddlewareInterface`, instansiasi baru.
  - Jika `Closure`, bungkus dalam anonymous class yang mengimplementasikan `MiddlewareInterface`.
  - Selain itu, melempar `RuntimeException`.

### Error Responses & Named Routes
- **`notFoundResponse(Request $request): Response`** (`protected`): Mengembalikan JSON `404` jika `$request->wantsJson()`, atau HTML halaman 404 dark-mode dengan URI yang di-escape (`htmlspecialchars`).
- **`methodNotAllowedResponse(Request $request): Response`** (`protected`): Mengembalikan JSON `405` jika `$request->wantsJson()`, atau HTML halaman 405 dark-mode.
- **`registerNamedRoute(string $name, Route $route): self`**: Menyimpan `$this->namedRoutes[$name] = $route`.
- **`getNamedRoute(string $name): ?Route`**: Mengambil rute dari `$this->namedRoutes[$name]`; jika belum ada, melakukan *fallback scan* pada `$this->routes` untuk mencocokkan `$route->getName()`.
- **`url(string $name, mixed $parameters = []): string`**:
  - Mencari rute via `getNamedRoute($name)` (melempar `RuntimeException` jika tidak ditemukan).
  - Menormalisasi `$parameters` skalar menjadi array `[$parameters]`.
  - Mengganti setiap placeholder `{param}` dari `$parameters[$paramName]` atau berdasarkan indeks `$parameters[$index]` dengan `urlencode()` (melempar `RuntimeException` jika nilai `null`).
  - Parameter tersisa dengan key bertipe string ditambahkan sebagai query string (`?key=value` via `http_build_query()`).
- **`routeUrl(string $name, mixed $parameters = []): string`** (`public static`): Shortcut statis memanggil `self::getInstance()->url($name, $parameters)`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Http\Request;
use Core\Http\Router;

Router::group(['prefix' => '/api', 'middleware' => ApiAuthMiddleware::class], function (Router $router) {
    $router->addGet('/users/{id}', [UserController::class, 'show'])->name('api.users.show');
});

// Menghasilkan URL: /api/users/42?tab=profile
$url = Router::routeUrl('api.users.show', ['id' => 42, 'tab' => 'profile']);

// Memproses request masuk
$response = Router::getInstance()->dispatch(Request::capture());
$response->send();
```

**Interaksi dengan Komponen Lain**:
- Mengelola kumpulan `Core\Http\Route`.
- Memanggil `Request::method()`, `Request::uri()`, `Request::setRouteParams()`, `Request::params()`, dan `Request::wantsJson()`.
- Memicu `FormRequest::createFrom()` dan `FormRequest::validateResolved()` secara otomatis.
- Mengeksekusi `MiddlewareInterface::handle()` dan mengembalikan `Core\Http\Response`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Arsitektur Fleksibel**: Bisa dipakai lewat method static (`Router::get(...)`) maupun instance (`$router->addGet(...)`).
- **Grup Rute Bersarang**: `groupStack` memungkinkan prefix URI dan middleware diwariskan secara bertingkat pada grup di dalam grup.
- **Reflection-Based Auto-Injection**: Otomatis memvalidasi dan menyuntikkan `FormRequest`, menyuntikkan `Request`, serta memetakan parameter URL `{id}` ke argumen method Controller.
- **Content-Aware Error & Return Normalization**: Respon 404/405 menyesuaikan kebutuhan client (`wantsJson()` vs HTML), dan return array/objek dari Controller otomatis diubah menjadi `Response::json()`.
