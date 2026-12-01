# ChangePasswordRequest

- **Path Sumber**: `app/Requests/ChangePasswordRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi input saat pengguna mengubah password akun dari halaman profil.

---

## 1. Gambaran Umum & Konsep Sederhana

`ChangePasswordRequest` berfungsi sebagai **pemeriksa kelengkapan formulir ganti password**. Sebelum controller memproses penggantian kata sandi di database, class ini memastikan pengguna benar-benar memasukkan password lama dan password baru yang panjangnya aman (minimal 8 karakter, maksimal 100 karakter).

Jika ada kolom yang kosong atau password baru terlalu pendek, request otomatis ditolak dengan pesan berbahasa Indonesia sebelum masuk ke logika bisnis controller.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `current_password` | `required` | Password saat ini wajib diisi. |
| `new_password` | `required\|min:8\|max:100` | Password baru wajib diisi, minimal 8 karakter dan maksimal 100 karakter. |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `current_password.required` | `'Password saat ini wajib diisi.'` |
| `new_password.required` | `'Password baru wajib diisi.'` |
| `new_password.min` | `'Password baru minimal harus :min karakter.'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Menentukan apakah pemanggil diizinkan mengajukan request ini.
- **Alur Logika**: Selalu mengembalikan `true` (otorisasi login ditangani oleh middleware rute).

### `public function rules(): array`

- **Fungsi**: Mengembalikan daftar aturan validasi untuk field `current_password` dan `new_password`.
- **Alur Logika**: Mengembalikan array asosiatif berisi rule string untuk kedua field tersebut.

### `public function messages(): array`

- **Fungsi**: Mengembalikan pesan error kustom berbahasa Indonesia ketika validasi gagal.
- **Alur Logika**: Mengembalikan array pemetaan `field.rule => pesan` untuk `current_password.required`, `new_password.required`, dan `new_password.min`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas induk yang menjalankan mekanisme eksekusi `authorize()`, `rules()`, dan `messages()`.
- **Profile / Account Controller**: Menggunakan `ChangePasswordRequest` untuk menerima input yang sudah tervalidasi sebelum memverifikasi `current_password` dan menyimpan hash `new_password`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Standar panjang password**: Mewajibkan `new_password` minimal 8 karakter dan membatasinya hingga 100 karakter.
- **Pemisahan tanggung jawab**: Validasi struktur input dilakukan di `ChangePasswordRequest`, sementara pencocokan hash password lama dilakukan di controller.
- **Pesan error ramah pengguna**: Seluruh pesan wajib isi dan batas minimum memakai Bahasa Indonesia yang jelas.
