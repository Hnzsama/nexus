# AuthMiddleware

- **Path Sumber**: `app/Middlewares/AuthMiddleware.php`
- **Namespace**: `App\Middlewares`
- **Peran Utama**: Middleware autentikasi umum untuk memastikan request berasal dari pengguna yang sudah login (baik melalui PHP Session maupun Bearer token).

---

## 1. Gambaran Umum & Konsep Sederhana

`AuthMiddleware` ibarat **gerbang masuk bertiket** di sebuah gedung. Siapa pun yang sudah memiliki identitas login yang valid boleh melintas masuk, tanpa membedakan apakah ia pelanggan biasa (`customer`) atau pengelola (`admin`).

Jika pengunjung belum login sama sekali:
- Apabila ia mengakses dari aplikasi/API (atau meminta JSON), gerbang langsung membalas dengan kode `401 Unauthenticated`.
- Apabila ia mengakses lewat halaman web biasa, ia diarahkan ke halaman `/login`.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `AuthMiddleware` mengimplementasikan `Core\Http\MiddlewareInterface` dan **tidak memiliki properti maupun konstanta**.

| Kondisi Pengecekan | Aksi Respons |
| :--- | :--- |
| `$request->user()` bernilai falsy (belum login) & request JSON / URI diawali `/api/` | Mengembalikan JSON status HTTP `401` |
| `$request->user()` bernilai falsy (belum login) & request web non-API | Redirect ke `/login` |
| `$request->user()` valid (truthy) | Request diteruskan ke `$next($request)` |

---

## 3. Daftar Method & Alur Kerja

### `public function handle(Request $request, Closure $next): Response`

- **Fungsi**: Memastikan terdapat user terautentikasi sebelum rute yang dilindungi dieksekusi.
- **Alur Logika**:
  1. Memeriksa apakah PHP session belum aktif (`session_status() === PHP_SESSION_NONE`) dan header belum terkirim (`!headers_sent()`). Jika benar, menjalankan `@session_start()`.
  2. Mengambil identitas pengguna melalui `$request->user()` (yang mendukung session maupun Bearer token sesuai mekanisme `Request`).
  3. Jika `!$user`:
     - Mengecek apakah `$request->wantsJson() || $request->isJson() || str_starts_with($request->uri(), '/api/')`.
     - Jika ya, mengembalikan `Response::json(...)` berisi `status: 'error'`, `error: 'Unauthenticated'`, `message: 'Silakan login terlebih dahulu untuk mengakses sumber daya ini.'` dengan HTTP status **401**.
     - Jika tidak, mengembalikan `Response::redirect('/login')`.
  4. Jika `$user` ada, meneruskan eksekusi ke `return $next($request);`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\MiddlewareInterface`**: Interface kontrak middleware framework.
- **`Core\Http\Request`**: Menyediakan `$request->user()`, `$request->wantsJson()`, `$request->isJson()`, dan `$request->uri()`.
- **`Core\Http\Response`**: Menghasilkan respons JSON `401` atau redirect ke `/login`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Fokus tunggal (Single Responsibility)**: Hanya memeriksa *apakah pengguna sudah terautentikasi*, tanpa memeriksa role tertentu.
- **Mendukung Web dan API sekaligus**: Deteksi otomatis request JSON atau prefix `/api/` membuat satu middleware dapat dipakai untuk rute web maupun REST API.
- **Aman saat headers sudah terkirim**: Pengecekan `!headers_sent()` mencegah error saat `session_start()` dipanggil.
