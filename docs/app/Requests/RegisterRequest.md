# RegisterRequest

- **Path Sumber**: `app/Requests/RegisterRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi input pendaftaran akun pengguna baru.

---

## 1. Gambaran Umum & Konsep Sederhana

`RegisterRequest` adalah **formulir verifikasi pendaftaran anggota baru**. Setiap calon pengguna yang mendaftar harus mengisi nama lengkap, email yang valid, dan password yang cukup kuat (minimal 8 karakter). Nomor telepon bersifat opsional (`nullable`), namun jika diisi harus memiliki panjang yang wajar (8–25 karakter).

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `name` | `required\|min:3\|max:100` | Nama lengkap wajib diisi, minimal 3 dan maksimal 100 karakter. |
| `email` | `required\|email\|max:150` | Email wajib diisi, format valid, maksimal 150 karakter. |
| `password` | `required\|min:8\|max:100` | Password wajib diisi, minimal 8 dan maksimal 100 karakter. |
| `phone` | `nullable\|min:8\|max:25` | Boleh kosong; jika diisi minimal 8 dan maksimal 25 karakter. |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `name.required` | `'Nama lengkap wajib diisi.'` |
| `name.min` | `'Nama lengkap minimal :min karakter.'` |
| `email.required` | `'Alamat email wajib diisi.'` |
| `email.email` | `'Format alamat email tidak valid.'` |
| `password.required` | `'Password wajib diisi.'` |
| `password.min` | `'Password minimal harus :min karakter demi keamanan.'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Mengizinkan pengajuan registrasi.
- **Alur Logika**: Mengembalikan `true`.

### `public function rules(): array`

- **Fungsi**: Mendefinisikan aturan validasi untuk `name`, `email`, `password`, dan `phone`.
- **Alur Logika**: Mengembalikan array aturan validasi keempat field tersebut.

### `public function messages(): array`

- **Fungsi**: Mengembalikan pesan error kustom berbahasa Indonesia untuk aturan validasi utama.
- **Alur Logika**: Mengembalikan array pesan untuk `name.required`, `name.min`, `email.required`, `email.email`, `password.required`, dan `password.min`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas induk yang menjalankan validasi otomatis saat request masuk ke controller.
- **Auth Controller**: Menerima data registrasi tervalidasi untuk pembuatan akun `User` baru dan token verifikasi email.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Keamanan akun sejak registrasi**: Password diwajibkan minimal 8 karakter dan dibatasi maksimal 100 karakter.
- **Fleksibilitas nomor telepon**: `phone` bersifat `nullable`, sehingga user tetap bisa mendaftar cepat tanpa mengisi nomor telepon, tetapi tetap divalidasi panjangnya bila diisi.
- **Batasan panjang kolom sesuai skema DB**: `name` max 100, `email` max 150, `phone` max 25.
