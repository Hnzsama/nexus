# ProfileController

- **Path Sumber**: `app/Handlers/ProfileController.php`
- **Namespace**: `App\Handlers`
- **Peran Utama**: Mengelola pengambilan profil pengguna yang sedang login, pembaruan data diri & foto avatar ke `Storage` public, serta penggantian kata sandi akun.

---

## 1. Gambaran Umum & Konsep Sederhana

`ProfileController` menangani **kebutuhan pengaturan akun pengguna** melalui API.

Pengguna yang sudah login dapat melihat informasi profilnya beserta total pesanan tiket yang pernah dibuat, mengubah nama, nomor HP, serta mengunggah foto avatar baru (yang otomatis menghapus avatar lama agar tidak menumpuk sampah file), serta mengganti password dengan syarat wajib memverifikasi password lamanya terlebih dahulu.

---

## 2. Daftar Endpoint / Method Handler

| Method | OpenAPI Endpoint | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `getProfile(Request $request)` | `GET /api/user/profile` | User terautentikasi (`$request->user()`). | Cek sesi/token user (`401` jika belum login), ambil model `User::find($userObj->id)` (`404` jika tidak ada), hitung total order via `Order::where('user_id', ...)->count()`. | `200`: `status`, `user` (`toSafeArray()`), `total_orders`. |
| `updateProfile(UpdateProfileRequest $request)` | `POST /api/user/profile` (`multipart/form-data`) | `name`, `phone`, file opsional `avatar`. | Validasi via `UpdateProfileRequest`, cek auth (`401`) & eksistensi user (`404`). Update `name` dan `phone`. Jika ada file `avatar` valid: hapus avatar lama via `Storage::disk('public')->delete(...)`, lalu simpan file baru ke folder `'avatars'` di disk `'public'`. Simpan model dan sinkronkan `$_SESSION['user']`. | `200`: `status`, `message`, `user` (`toSafeArray()`). |
| `changePassword(ChangePasswordRequest $request)` | `POST /api/user/change-password` | `current_password`, `new_password`. | Validasi via `ChangePasswordRequest`, cek auth (`401`) & eksistensi user (`404`). Verifikasi kecocokan `current_password` dengan `password_verify()` (`400` jika salah). Hash password baru dengan `PASSWORD_BCRYPT` dan simpan. | `200`: pesan sukses; `400` jika password saat ini salah. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Models**:
  - `App\Models\User`
  - `App\Models\Order`
- **Requests**:
  - `App\Requests\UpdateProfileRequest`
  - `App\Requests\ChangePasswordRequest`
- **Storage & Core**:
  - `Core\Storage\Storage` (menyimpan & menghapus file avatar di `storage/app/public/avatars`)
  - `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`
- **Services**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Manajemen File via Facade `Storage`**: Mengikuti standar arsitektur proyek, file avatar tidak disimpan dengan path manual, melainkan memakai `$avatarFile->store('avatars', 'public')` dan file lama otomatis dibersihkan dengan `Storage::disk('public')->delete(...)`.
2. **Keamanan Data Sensitif**: Setiap respons profil selalu memanggil `$user->toSafeArray()` sehingga kolom sensitif seperti `password` atau token rahasia tidak pernah bocor ke klien.
3. **Sinkronisasi Session**: Setelah profil diperbarui, `$_SESSION['user']` langsung diperbarui agar tampilan navbar/UI berbasis session ikut menampilkan nama/avatar terbaru.
4. **Verifikasi Password Lama**: Fitur ganti password memverifikasi `current_password` dengan `password_verify()` sebelum mengenkripsi password baru menggunakan `PASSWORD_BCRYPT`.
