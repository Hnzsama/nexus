# RoleMiddleware

- **Path Sumber**: `app/Middlewares/RoleMiddleware.php`
- **Namespace**: `App\Middlewares`
- **Peran Utama**: Middleware dinamis untuk kontrol akses berbasis peran (*Role-Based Access Control / RBAC*) yang dapat dikonfigurasi untuk satu atau beberapa role sekaligus.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika `AdminMiddleware` hanya dibuat khusus untuk satu jabatan (`admin`), maka `RoleMiddleware` adalah **penjaga gerbang yang bisa diprogram daftar izinnya** sesuai kebutuhan setiap rute.

Misalnya pada definisi rute, developer cukup menulis:
- `RoleMiddleware::allow('admin')` — hanya admin yang boleh lewat.
- `RoleMiddleware::allow(['admin', 'customer'])` — admin maupun customer boleh lewat.

Petugas akan memastikan pengguna sudah login terlebih dahulu, membaca role pengguna tersebut (default `'customer'` jika tidak tercantum), lalu mencocokkannya dengan daftar role yang diizinkan.

---

## 2. Properti, Konstanta, atau Aturan Validasi

### Properti

| Properti | Visibilitas | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$allowedRoles` | `protected` | `array` (`string[]`) | `['admin']` | Daftar nama role (huruf kecil) yang diizinkan mengakses rute. Diisi melalui constructor. |

### Aturan Penentuan Role Pengguna

| Tipe `$user` | Cara Pengambilan Role |
| :--- | :--- |
| `$user instanceof App\Models\User` | `strtolower((string) ($user->role ?? 'customer'))` |
| `is_array($user)` | `strtolower((string) ($user['role'] ?? 'customer'))` |
| `is_object($user)` | `strtolower((string) ($user->role ?? 'customer'))` |
| Fallback awal | `'customer'` |

---

## 3. Daftar Method & Alur Kerja

### `public function __construct(protected array $allowedRoles = ['admin'])`

- **Fungsi**: Menginisialisasi instance `RoleMiddleware` dengan daftar role yang diizinkan.

### `public static function allow(string|array $roles): Closure`

- **Fungsi**: Factory helper bergaya *fluent* untuk membuat closure middleware di file routing berdasarkan satu role (`string`) atau banyak role (`array`).
- **Alur Logika**:
  1. Mengonversi `(array) $roles` dan menormalisasi seluruh elemen menjadi huruf kecil via `array_map('strtolower', ...)`.
  2. Mengembalikan `Closure` dengan signature `(Request $request, Closure $next): Response` yang membuat `new self($roleList)` dan memanggil `$middleware->handle($request, $next)`.

### `public function handle(Request $request, Closure $next): Response`

- **Fungsi**: Memvalidasi autentikasi user dan mencocokkan role user dengan `$this->allowedRoles`.
- **Alur Logika**:
  1. Memulai session jika `session_status() === PHP_SESSION_NONE` dan `!headers_sent()`.
  2. Mengambil `$user = $request->user()`.
  3. **Cek Autentikasi (`!$user`)**:
     - Jika request JSON/API (`wantsJson()`, `isJson()`, atau URI diawali `/api/`), mengembalikan `Response::json(...)` status **401** (`error: 'Unauthenticated'`).
     - Selain itu, mengembalikan `Response::redirect('/login')`.
  4. **Ambil Role Pengguna**: Mengekstrak properti/key `role` dari `User`, `array`, atau `object` dalam huruf kecil (default `'customer'`).
  5. **Pencocokan Role (`!in_array($userRole, $this->allowedRoles, true)`)**:
     - Jika tidak cocok dan request JSON/API, mengembalikan `Response::json(...)` status **403** berisi `status`, `error: 'Forbidden'`, `message` detail, `current_role`, dan `required_role`.
     - Jika tidak cocok pada request non-API, mengembalikan `Response::json(...)` status **403** dengan `message: '403 Forbidden: Hak akses tidak mencukupi.'`.
  6. Jika role cocok, meneruskan eksekusi ke `return $next($request);`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\MiddlewareInterface`**: Kontrak middleware yang diimplementasikan.
- **`Core\Http\Request`**: Sumber data `user()`, `wantsJson()`, `isJson()`, dan `uri()`.
- **`Core\Http\Response`**: Membentuk respons JSON `401`/`403` dan redirect `/login`.
- **`App\Models\User`**: Diperiksa tipe instance-nya saat membaca `$user->role`.
- **Routing (`routes/web.php` / definisi rute)**: Memanggil `RoleMiddleware::allow(...)` secara deklaratif pada rute.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Factory `allow()` yang ergonomis**: Rute cukup memanggil `RoleMiddleware::allow('admin')` atau `RoleMiddleware::allow(['admin', 'customer'])` tanpa perlu membuat wrapper manual.
- **Normalisasi case-insensitive**: Role input pada `allow()` maupun role milik user diubah ke huruf kecil (`strtolower`) agar pencocokan ketat (`strict: true`) tetap konsisten.
- **Informasi debug terstruktur di API**: Saat ditolak (`403`), respons API menyertakan `current_role` dan `required_role` sehingga memudahkan integrasi frontend/testing.
