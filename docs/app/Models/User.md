# User

- **Path Sumber**: `app/Models/User.php`
- **Namespace**: `App\Models`
- **Tabel Database**: `users`
- **Peran Utama**: Model pengguna aplikasi yang mengelola profil, autentikasi (verifikasi email, reset password, API token), otorisasi role, dan serialisasi data aman.

---

## 1. Gambaran Umum & Konsep Sederhana

`User` merepresentasikan **akun pengguna** di sistem—baik pelanggan (`customer`) maupun administrator (`admin`). Dibanding model lainnya di `app/Models/`, `User` memiliki method helper paling lengkap di dalam kelasnya sendiri.

Selain menyimpan identitas dasar (`name`, `email`, `password`, `phone`, `avatar`) dan peran (`role`, `role_id`), model ini menyediakan helper langsung untuk URL avatar publik, verifikasi email, pembuatan Bearer API token, pengecekan hak akses (`isAdmin()`, `isCustomer()`), serta konversi ke array aman (`toSafeArray()`) agar field sensitif seperti password dan token rahasia tidak ikut terekspos.

---

## 2. Konfigurasi Model ($table, $fillable, $hidden, $casts, dll.)

| Properti / Atribut | Nilai / Konfigurasi di File |
| :--- | :--- |
| **Parent Class** | `Core\Database\Model` (`declare(strict_types=1);`) |
| **`$table`** | `'users'` |
| **`$fillable`** | `'name'`, `'email'`, `'password'`, `'role'`, `'role_id'`, `'phone'`, `'avatar'`, `'email_verified_at'`, `'verification_token'`, `'reset_password_token'`, `'reset_password_expires_at'`, `'api_token'` |
| **`$hidden`** | Tidak didefinisikan di file *(penyaringan data sensitif dilakukan melalui method `toSafeArray()`)* |
| **`$casts`** | Tidak didefinisikan di file |
| **Konstanta** | Tidak ada |

### Daftar Properti (`@property` pada Docblock & Kolom `$fillable`)

Properti yang tercantum di docblock `@property`:

| Properti | Tipe di Docblock | Keterangan |
| :--- | :--- | :--- |
| `$id` | `int\|string` | Primary key pengguna |
| `$role_id` | `int\|string\|null` | Foreign key ke tabel `roles` (nullable) |
| `$role` | `string` | Nama role pengguna |
| `$name` | `string` | Nama lengkap pengguna |
| `$email` | `string` | Alamat email pengguna |
| `$password` | `string` | Hash password pengguna |
| `$created_at` | `string` | Waktu pembuatan akun |
| `$updated_at` | `string` | Waktu pembaruan terakhir akun |

Kolom tambahan pada `$fillable` yang juga digunakan pada method di dalam file: `phone`, `avatar`, `email_verified_at`, `verification_token`, `reset_password_token`, `reset_password_expires_at`, `api_token`.

---

## 3. Relasi & Method Helper

Seluruh method yang didefinisikan di dalam `app/Models/User.php`:

1. **`avatarUrl(): ?string`**
   - Mengembalikan URL publik file avatar dari `\Core\Storage\Storage::disk('public')->url($this->avatar)` jika `$this->avatar` tidak kosong, atau `null` jika kosong.
2. **`isEmailVerified(): bool`**
   - Mengembalikan `true` apabila `$this->email_verified_at` tidak kosong (`!empty($this->email_verified_at)`).
3. **`markEmailAsVerified(): bool`**
   - Mengisi `$this->email_verified_at` dengan timestamp saat ini (`date('Y-m-d H:i:s')`), mengosongkan `$this->verification_token = null`, lalu memanggil `$this->save()`.
4. **`generateApiToken(): string`**
   - Membuat token acak 64 karakter heksadesimal menggunakan `bin2hex(random_bytes(32))`, menyimpannya ke `$this->api_token`, memanggil `$this->save()`, dan mengembalikan token tersebut.
5. **`roleModel(): ?Role`** (Relasi ke `Role`)
   - Mencari instance `Role` menggunakan `Role::find($this->role_id)` jika `role_id` terisi; jika kosong, mencoba fallback via `Role::where('name', $this->role)->first()`. Mengembalikan `null` jika tidak ada kecocokan.
6. **`isAdmin(): bool`**
   - Mengembalikan `true` jika `strtolower((string) ($this->role ?? '')) === 'admin'` ATAU `(int) ($this->role_id ?? 0) === 1`.
7. **`isCustomer(): bool`**
   - Mengembalikan kebalikan dari `isAdmin()` (`!$this->isAdmin()`).
8. **`toSafeArray(): array`**
   - Mengembalikan array aman berisi: `id` (int), `name` (string), `email` (string), `role` (string, default `'customer'`), `role_id` (int|null), `phone` (string), `avatar` (string), `avatar_url` (hasil `avatarUrl()`), `is_verified` (hasil `isEmailVerified()`), `email_verified_at`, dan `created_at` (string) — tanpa menyertakan `password`, `verification_token`, `reset_password_token`, maupun `api_token`.

---

## 4. Posisi di Alur Bisnis & Poin Presentasi (Talking Points)

- **Aktor Utama Sistem**: Semua aktivitas pemesanan (`Order`) dan penguncian kursi sementara (`SeatHold`) merujuk ke `user_id` milik `User`.
- **Keamanan Data Terjaga**: Meski tidak memakai properti `$hidden`, `User` menyediakan `toSafeArray()` untuk memastikan hash password, token verifikasi, token reset password, dan `api_token` tidak bocor ke respons API/view.
- **Fleksibilitas Otorisasi & Autentikasi**: Mendukung pengecekan role berbasis nama (`role`) maupun ID (`role_id === 1`), verifikasi email, serta pembuatan token API aman berbasis `random_bytes(32)`.
- **Poin Presentasi**:
  - *"`User` adalah model paling kaya helper di `app/Models/`—menangani avatar publik via Storage facade, verifikasi email, generasi Bearer token (`random_bytes(32)`), relasi `roleModel()`, cek hak akses `isAdmin()`/`isCustomer()`, dan sanitasi output lewat `toSafeArray()`."*
