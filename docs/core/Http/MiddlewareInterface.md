# MiddlewareInterface

- **Path Sumber**: `core/Http/MiddlewareInterface.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Kontrak standar (*interface*) untuk seluruh middleware HTTP dalam *pipeline* pemrosesan request dan response.

---

## 1. Gambaran Umum & Konsep Sederhana

Middleware bekerja seperti "pos pemeriksaan" atau lapisan bawang (*onion pattern*) yang membungkus eksekusi Controller. Sebelum request masuk ke Controller, middleware bisa memeriksa sesi login, token API, atau memodifikasi request. Setelah Controller selesai dan menghasilkan `Response`, middleware juga masih bisa memodifikasi `Response` tersebut sebelum dikirim ke browser.

Agar `Router` dapat memanggil semua middleware secara seragam, setiap class middleware wajib mengimplementasikan `MiddlewareInterface` yang hanya memiliki satu method: `handle(Request $request, Closure $next): Response`.

---

## 2. Properti & Konstanta Utama

Interface `MiddlewareInterface` tidak memiliki properti maupun konstanta.

---

## 3. Daftar Method & Penjelasan

### `handle(Request $request, Closure $next): Response`
- **Visibilitas**: `public`
- **Parameter**:
  - `Request $request`: Objek HTTP request yang sedang diproses.
  - `Closure $next`: Fungsi penerus (`Closure(Request): Response`) untuk melanjutkan eksekusi ke middleware berikutnya atau ke action Controller tujuan.
- **Return**: `Response` — objek HTTP response yang dihasilkan oleh handler berikutnya atau langsung dikembalikan (*short-circuit*) oleh middleware itu sendiri (misalnya redirect atau error 401/403).

---

## 4. Contoh Penggunaan & Interaksi

```php
use Closure;
use Core\Http\MiddlewareInterface;
use Core\Http\Request;
use Core\Http\Response;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return Response::redirect('/login');
        }

        // Teruskan ke middleware berikutnya / controller
        $response = $next($request);

        // Bisa memodifikasi response setelah handler selesai
        return $response->header('X-Authenticated', 'true');
    }
}
```

**Interaksi dengan Komponen Lain**:
- Divalidasi oleh `Router::resolveMiddleware()`. Apabila sebuah class middleware tidak mengimplementasikan `MiddlewareInterface`, `Router` akan melempar `RuntimeException`.
- Middleware berbentuk `Closure` juga otomatis dibungkus ke dalam anonymous class yang mengimplementasikan `MiddlewareInterface` oleh `Router`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Kontrak Tunggal & Sederhana**: Hanya mewajibkan satu method (`handle`), sangat mudah dipelajari dan diimplementasikan.
- **Mendukung *Before* dan *After* Action**: Kode sebelum `$next($request)` berjalan sebelum Controller; kode setelah `$next($request)` berjalan sesudah Controller.
- **Kemampuan *Short-Circuit***: Middleware dapat langsung mengembalikan `Response` (seperti redirect atau `403`) tanpa memanggil `$next($request)` jika syarat tidak terpenuhi.
