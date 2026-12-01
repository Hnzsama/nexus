# LoginController

- **Path Sumber**: `app/Handlers/Auth/LoginController.php`
- **Namespace**: `App\Handlers\Auth`
- **Peran Utama**: Menangani proses autentikasi login pengguna (menerbitkan API Bearer Token & sesi web PHP) serta pengakhiran sesi (logout).

---

## 1. Gambaran Umum & Konsep Sederhana

`LoginController` adalah **gerbang masuk dan keluar akun pengguna**.

Saat pengguna login dengan email dan password, controller memeriksa kecocokan hash passwordnya. Jika cocok, sistem mendukung dua mekanisme autentikasi sekaligus: **Bearer Token** untuk akses API/Swagger dan **PHP Session** untuk navigasi halaman web. Saat logout, API token di database dihapus (`null`) dan sesi web dihancurkan.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI Endpoint | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `login(LoginRequest $request)` | `POST /api/auth/login` | `email`, `password` (divalidasi oleh `LoginRequest`). | Normalisasi `email` (`strtolower(trim(...))`), cari user via `User::where('email', $email)->first()`. Verifikasi password dengan `password_verify()`. Jika tidak cocok, return `401`. Generate API token baru (`$user->generateApiToken()`), mulai session PHP jika belum aktif, simpan `$_SESSION['user_id']` dan `$_SESSION['user'] = $user->toSafeArray()`. | `200`: `status`, `message`, `token`, `user` (`toSafeArray()`); `401` jika kredensial salah. |
| `logout(Request $request)` | `POST /api/auth/logout` | User terautentikasi (`$request->user()`). | Jika user ditemukan, cari model `User::find($user->id)`, kosongkan `$dbUser->api_token = null`, lalu `save()`. Hapus variabel sesi `$_SESSION['user_id']`, `$_SESSION['user']`, dan panggil `session_destroy()`. | `200`: `status: 'success'`, `message`. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**: `App\Models\User`
- **Requests**: `App\Requests\LoginRequest`
- **HTTP & Metadata**: `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`
- **Services**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Dual-Auth (Session + API Token)**: Sekali login langsung menyiapkan sesi browser (`$_SESSION`) sekaligus menerbitkan `api_token` baru untuk panggilan API atau pengujian di Swagger/Scalar.
2. **Rotasi Token saat Login**: Memanggil `$user->generateApiToken()` setiap kali login memastikan token lama tergantikan dengan token baru.
3. **Pesan Error Umum untuk Keamanan**: Saat email tidak ditemukan atau password salah, respons selalu mengembalikan pesan yang sama (`'Email atau password yang Anda masukkan salah.'` dengan kode `401`) agar penyerang tidak bisa menebak email mana yang terdaftar (*user enumeration prevention*).
4. **Clean Logout**: Logout membersihkan kredensial di dua sisi sekaligus—menghapus `api_token` di database dan menghancurkan session PHP di server.
