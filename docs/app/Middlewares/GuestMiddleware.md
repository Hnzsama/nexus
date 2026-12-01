# GuestMiddleware

- **Path Sumber**: `app/Middlewares/GuestMiddleware.php`
- **Namespace**: `App\Middlewares`
- **Peran Utama**: Middleware kebalikan dari `AuthMiddleware`, yaitu memastikan halaman/endpoint tertentu hanya boleh diakses oleh pengguna yang **belum login** (tamu/guest).

---

## 1. Gambaran Umum & Konsep Sederhana

`GuestMiddleware` dipasang pada halaman atau endpoint yang hanya masuk akal untuk orang yang belum login, seperti halaman **Login**, **Register**, atau **Lupa Password**.

Analogi sederhananya: jika seseorang sudah masuk ke dalam bioskop dan memegang tiket aktif, ia tidak perlu mengantre lagi di loket pendaftaran masuk. Jika pengguna yang sudah login mencoba mengakses halaman tamu:
- Pada request API/JSON, ia mendapat pesan error `400` bahwa ia sudah login dan diminta logout terlebih dahulu.
- Pada request web biasa, ia langsung diarahkan kembali ke halaman utama (`/`).

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `GuestMiddleware` mengimplementasikan `Core\Http\MiddlewareInterface` dan **tidak mendefinisikan properti maupun konstanta**.

| Kondisi User | Aksi Respons |
| :--- | :--- |
| `$request->user()` bernilai truthy (sudah login) & request JSON / URI diawali `/api/` | Mengembalikan JSON status HTTP `400` dengan pesan nama user |
| `$request->user()` bernilai truthy (sudah login) & request web non-API | Redirect ke `/` |
| `$request->user()` bernilai falsy (belum login) | Meneruskan ke `$next($request)` |

---

## 3. Daftar Method & Alur Kerja

### `public function handle(Request $request, Closure $next): Response`

- **Fungsi**: Menolak atau mengalihkan pengguna yang sudah terautentikasi agar tidak mengakses rute khusus tamu.
- **Alur Logika**:
  1. Memulai session jika `session_status() === PHP_SESSION_NONE` dan `!headers_sent()` dengan `@session_start()`.
  2. Memanggil `$user = $request->user()`.
  3. Jika `$user` ada (sudah login):
     - Mengambil `$userName`: jika array mengambil `$user['name'] ?? 'User'`, jika objek mengambil `$user->name ?? 'User'`.
     - Jika `$request->wantsJson() || $request->isJson() || str_starts_with($request->uri(), '/api/')`, mengembalikan `Response::json(...)` status **400** dengan `status: 'error'` dan pesan `"Anda sudah login sebagai {$userName}. Silakan logout terlebih dahulu."`.
     - Jika bukan request API/JSON, mengembalikan `Response::redirect('/')`.
  4. Jika belum login (`!$user`), meneruskan ke `return $next($request);`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\MiddlewareInterface`**: Kontrak middleware framework.
- **`Core\Http\Request`**: Digunakan untuk memeriksa user aktif (`user()`), format respons (`wantsJson()`, `isJson()`), dan URI (`uri()`).
- **`Core\Http\Response`**: Digunakan untuk menghasilkan respons JSON `400` atau redirect ke `/`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Menjaga alur UX tetap rapi**: Mencegah user yang sudah login masuk kembali ke form login/register.
- **Pesan informatif di API**: Jika diakses melalui API saat sudah login, API memberi tahu nama akun yang sedang aktif dan mengembalikan status `400`.
- **Kompatibel dengan array maupun objek user**: Pengambilan `$userName` menangani baik struktur array maupun objek dengan nilai fallback `'User'`.
