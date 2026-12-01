# UserController (Admin)

- **Path Sumber**: `app/Handlers/Admin/UserController.php`
- **Namespace**: `App\Handlers\Admin`
- **Peran Utama**: Mengelola operasi CRUD akun pengguna (`admin` dan `customer`) melalui API oleh Administrator dengan perlindungan terhadap duplikasi email, penghapusan diri sendiri, dan pengguna yang memiliki riwayat transaksi.

---

## 1. Gambaran Umum & Konsep Sederhana

`Admin\UserController` adalah **API manajemen pengguna di backoffice**.

Admin dapat melihat semua akun terdaftar beserta jumlah total pesanan masing-masing, menambahkan akun baru (baik sebagai `admin` atau `customer`, termasuk mengatur status verifikasi emailnya), mengubah data/role/password pengguna, serta menghapus akun. Untuk menjaga keamanan dan keutuhan riwayat keuangan, controller melarang admin menghapus akunnya sendiri yang sedang aktif atau menghapus akun yang sudah memiliki riwayat transaksi (`orders`).

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Aksi | Input | Alur Logika | Output (JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | Menampilkan daftar seluruh pengguna beserta total order masing-masing. | Tidak ada. | Query `users` `LEFT JOIN orders` dengan `GROUP BY u.id`, tanpa menyertakan kolom sensitif (`password`, token). | `200`: `status`, `data`. |
| `store(Request $request)` | Membuat akun pengguna baru oleh admin. | `name`, `email`, `password`, `role` (default `'customer'`), `phone` (opsional), `is_verified` (default `1`). | Validasi wajib (`name`, `email`, `password`), format email (`FILTER_VALIDATE_EMAIL`), panjang password min 6 karakter, dan `role` masuk `VALID_ROLES` (`admin`, `customer`) -> `422` jika gagal. Cek duplikasi email (`422`). Petakan `role_id` (`admin` = `1`, `customer` = `2`), hash password (`PASSWORD_DEFAULT`), set `email_verified_at` jika `is_verified === 1`, lalu insert ke `users`. | `201`: `status`, `message`, `data` (via `fetchSafeUser()`). |
| `update(Request $request, string $id)` | Memperbarui data pengguna secara parsial. | Path `id`; field opsional: `name`, `email`, `role`, `phone`, `is_verified`, `password`. | Cek eksistensi user (`404`). Validasi tiap field yang dikirim (nama tidak kosong, email valid & unik selain user ini, role valid, password min 6 karakter jika diisi). Jika `is_verified = 1`, pertahankan tanggal verifikasi lama atau isi waktu sekarang; jika bukan `1`, set `null`. Jika tidak ada field diubah, return `422`. Eksekusi `UPDATE`. | `200`: `status`, `message`, `data` (via `fetchSafeUser()`). |
| `destroy(Request $request, string $id)` | Menghapus akun pengguna. | Path `id`. | Cek session `$_SESSION['user']`; jika ID sama dengan user yang sedang login, tolak (`422`). Cek eksistensi user (`404`). Cek jumlah order di `orders` (`SELECT COUNT(*) FROM orders WHERE user_id = ?`); jika `> 0`, tolak (`422`). Hapus user dari `users`. | `200`: `status`, `message`. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO langsung), `Core\Http\Request`, `Core\Http\Response`.
- **Services / Models / Requests**: Tidak menggunakan Service, Model ORM, FormRequest, maupun anotasi OpenAPI.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Proyeksi Kolom Aman (`fetchSafeUser`)**: Baik `index`, `store`, maupun `update` hanya memilih kolom non-sensitif (`id`, `name`, `email`, `role`, `role_id`, `phone`, `email_verified_at`, `created_at`, `updated_at`, `total_orders`) sehingga hash password dan token tidak pernah dikirim dalam respons API.
2. **Dua Lapis Pengaman Penghapusan**:
   - **Self-Delete Guard**: Admin tidak bisa menghapus akunnya sendiri yang sedang aktif di session.
   - **Transaction History Guard**: Pengguna yang sudah punya transaksi (`orders > 0`) tidak bisa dihapus demi menjaga integritas data laporan keuangan dan tiket.
3. **Sinkronisasi Role & Role ID**: Setiap perubahan `role` (`admin` / `customer`) otomatis menyelaraskan `role_id` (`1` untuk `admin`, `2` untuk `customer`).
