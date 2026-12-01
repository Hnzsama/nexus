# Controller

- **Path Sumber**: `core/Http/Controller.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Base Controller abstrak yang menyediakan method bantu ringkas untuk merender view, mengembalikan response JSON, melakukan redirect, dan memvalidasi input request.

---

## 1. Gambaran Umum & Konsep Sederhana

`Controller` adalah kelas induk (*base class*) bagi seluruh controller aplikasi di folder `app/Controllers/`. Fungsinya mirip seperti "kotak perkakas" siap pakai agar kode di setiap method controller tetap bersih dan konsisten.

Tanpa `Controller`, developer harus berulang kali memanggil `Response::json(...)`, `Response::redirect(...)`, atau `$request->validate(...)` secara terpisah. Dengan mewarisi `Controller`, cukup panggil `$this->view(...)`, `$this->json(...)`, `$this->redirect(...)`, atau `$this->validate(...)` dari dalam method controller.

---

## 2. Properti & Konstanta Utama

Class abstrak `Controller` tidak mendefinisikan properti maupun konstanta sendiri.

---

## 3. Daftar Method & Penjelasan

### `view(string $template, array $data = [], int $status = 200): Response`
- **Visibilitas**: `protected`
- **Fungsi**: Merender template view menjadi objek `Response`.
- **Alur Logika**: Memanggil dan mengembalikan hasil fungsi helper global `view($template, $data, $status)`.

### `json(mixed $data, int $status = 200, array $headers = []): Response`
- **Visibilitas**: `protected`
- **Fungsi**: Membuat HTTP response berformat JSON.
- **Alur Logika**: Mendelegasikan langsung ke `Response::json($data, $status, $headers)`.

### `redirect(string $url, int $status = 302): Response`
- **Visibilitas**: `protected`
- **Fungsi**: Membuat HTTP response redirect ke URL tujuan.
- **Alur Logika**: Mendelegasikan langsung ke `Response::redirect($url, $status)`.

### `validate(Request $request, array $rules, array $messages = [], array $attributes = []): array`
- **Visibilitas**: `protected`
- **Fungsi**: Memvalidasi input dari `$request` sesuai aturan yang diberikan dan mengembalikan array data yang lolos validasi.
- **Alur Logika**: Memanggil `$request->validate($rules, $messages, $attributes)`. Jika validasi gagal, akan melempar `\Core\Validation\ValidationException`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Http\Controller;
use Core\Http\Request;
use Core\Http\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return $this->view('users/index', ['title' => 'Daftar Pengguna']);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'name' => 'required|string',
            'email' => 'required|email',
        ]);

        return $this->json(['saved' => $data], 201);
    }

    public function backHome(): Response
    {
        return $this->redirect('/');
    }
}
```

**Interaksi dengan Komponen Lain**:
- Menggunakan `Core\Http\Response` (untuk `json()` dan `redirect()`) serta helper global `view()`.
- Menggunakan `Core\Http\Request::validate()` di dalam `validate()`.
- Dieksekusi oleh `Core\Http\Router::invokeAction()` saat rute dipetakan ke `[Controller::class, 'method']` atau `'Controller@method'`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Standarisasi Return `Response`**: Semua helper tampilan dan output (`view`, `json`, `redirect`) konsisten mengembalikan objek `Core\Http\Response`.
- **Tipis dan Delegatif**: `Controller` tidak menduplikasi logika validasi atau rendering, melainkan menjadi *shortcut* terpusat ke `Request`, `Response`, dan `view()`.
- **Abstrak**: Dideklarasikan sebagai `abstract class` agar hanya digunakan sebagai induk oleh controller nyata di layer aplikasi.
