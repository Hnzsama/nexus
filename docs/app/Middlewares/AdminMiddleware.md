# AdminMiddleware

- **Path Sumber**: `app/Middlewares/AdminMiddleware.php`
- **Namespace**: `App\Middlewares`
- **Peran Utama**: Middleware otorisasi khusus Administrator yang memastikan pengguna sudah login dan memiliki peran `admin` sebelum meneruskan request ke controller.

---

## 1. Gambaran Umum & Konsep Sederhana

Bayangkan `AdminMiddleware` seperti **petugas keamanan ruang kendali VIP**. Sebelum seseorang boleh masuk ke area admin (misalnya dashboard pengelolaan film, studio, atau transaksi), petugas akan memeriksa dua hal secara berurutan:
1. **Apakah pengunjung punya kartu identitas (sudah login)?** Jika belum, tamu API ditolak dengan status `401 Unauthenticated`, sedangkan tamu halaman web diarahkan ke `/login`.
2. **Apakah jabatannya benar-benar Admin?** Jika ternyata hanya pelanggan biasa, akses ditolak dengan status `403 Forbidden`.

Dengan cara ini, rute-rute sensitif admin tidak perlu menulis ulang pengecekan login dan peran di setiap method controller.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `AdminMiddleware` mengimplementasikan `Core\Http\MiddlewareInterface` dan **tidak mendefinisikan properti maupun konstanta khusus** di dalam tubuh class.

Kriteria penentuan status Admin yang tertulis di dalam logika pemeriksaan:

| Kondisi Sumber Data User | Aturan Penilaian Admin |
| :--- | :--- |
| `$user instanceof App\Models\User` | Memanggil method `$user->isAdmin()` |
| `$user` berupa `array` | `strtolower((string) ($user['role'] ?? null)) === 'admin'` **atau** `(int) ($user['role_id'] ?? null) === 1` |
| `$user` berupa objek lain | `strtolower((string) ($user->role ?? null)) === 'admin'` **atau** `(int) ($user->role_id ?? null) === 1` |

---

## 3. Daftar Method & Alur Kerja

### `public function handle(Request $request, Closure $next): Response`

- **Fungsi**: Memvalidasi status autentikasi dan hak akses admin pada request yang masuk sebelum meneruskannya ke handler berikutnya (`$next`).
- **Alur Logika**:
  1. **Memastikan Session Aktif**: Jika `session_status() === PHP_SESSION_NONE` dan `!headers_sent()`, memulai session via `@session_start()`.
  2. **Mengambil Data User**: Memanggil `$request->user()` untuk mendapatkan user aktif.
  3. **Cek Autentikasi (`!$user`)**:
     - Jika request menginginkan JSON (`$request->wantsJson()`), bertipe JSON (`$request->isJson()`), atau URI diawali `/api/` (`str_starts_with($request->uri(), '/api/')`), mengembalikan `Response::json(...)` dengan status HTTP **401** (`status: 'error'`, `error: 'Unauthenticated'`, pesan login terlebih dahulu).
     - Selain itu (request web biasa), mengembalikan `Response::redirect('/login')`.
  4. **Cek Otorisasi Admin (`$isAdmin`)**:
     - Jika `$user` adalah instance `App\Models\User`, memanggil `$user->isAdmin()`.
     - Jika bukan instance `User`, memeriksa properti/key `role` (case-insensitive sama dengan `'admin'`) atau `role_id` (sama dengan `1`).
  5. **Penolakan Jika Bukan Admin (`!$isAdmin`)**:
     - Untuk request JSON/API (`wantsJson()`, `isJson()`, atau URI `/api/`), mengembalikan `Response::json(...)` status **403** dengan `error: 'Forbidden'`.
     - Untuk request non-API lainnya, juga mengembalikan `Response::json(...)` status **403** dengan `status: 'error'` dan pesan `'403 Forbidden: Anda tidak memiliki izin untuk mengakses halaman ini.'`.
  6. **Lolos Pemeriksaan**: Memanggil dan mengembalikan `$next($request)`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\MiddlewareInterface`**: Kontrak antarmuka middleware yang wajib diimplementasikan.
- **`Core\Http\Request`**: Digunakan untuk membaca user aktif (`$request->user()`), mendeteksi tipe respons yang diinginkan (`wantsJson()`, `isJson()`), dan memeriksa URI (`uri()`).
- **`Core\Http\Response`**: Digunakan untuk membentuk respons JSON `401`/`403` maupun redirect ke `/login`.
- **`App\Models\User`**: Jika `$user` bertipe model `User`, pengecekan admin didelegasikan ke method `$user->isAdmin()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Dua lapis penjagaan**: Autentikasi (`401` / redirect `/login`) dicek terlebih dahulu, baru otorisasi peran admin (`403`).
- **Respons adaptif Web vs API**: Klien API/JSON mendapat payload JSON terstruktur (`401` atau `403`), sedangkan browser biasa pada kasus belum login diarahkan ke halaman `/login`.
- **Fleksibel terhadap representasi user**: Mendukung objek model `User` (via `isAdmin()`), array, maupun objek generik (via `role` atau `role_id === 1`).
