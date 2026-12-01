# ResetPasswordRequest

- **Path Sumber**: `app/Requests/ResetPasswordRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi proses eksekusi pengaturan ulang password menggunakan token verifikasi.

---

## 1. Gambaran Umum & Konsep Sederhana

`ResetPasswordRequest` adalah **tahap lanjutan setelah fitur Lupa Password**. Ketika pengguna menerima token reset (misalnya lewat email) dan hendak mengganti kata sandinya dengan yang baru, class ini memastikan tiga data penting tersedia: alamat email akun, token reset minimal 4 karakter, dan password baru minimal 8 karakter.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `email` | `required\|email` | Email akun wajib diisi dan valid. |
| `token` | `required\|min:4` | Token reset password wajib ada, minimal 4 karakter. |
| `password` | `required\|min:8\|max:100` | Password baru wajib diisi, 8–100 karakter. |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `email.required` | `'Alamat email wajib diisi.'` |
| `token.required` | `'Token reset password wajib disertakan.'` |
| `password.required` | `'Password baru wajib diisi.'` |
| `password.min` | `'Password baru minimal harus :min karakter.'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Mengizinkan pemrosesan request reset password.
- **Alur Logika**: Mengembalikan `true`.

### `public function rules(): array`

- **Fungsi**: Menetapkan aturan validasi untuk `email`, `token`, dan `password`.
- **Alur Logika**: Mengembalikan array aturan untuk ketiga field tersebut.

### `public function messages(): array`

- **Fungsi**: Menyediakan pesan error kustom berbahasa Indonesia ketika field wajib atau panjang minimal tidak terpenuhi.
- **Alur Logika**: Mengembalikan array pesan untuk `email.required`, `token.required`, `password.required`, dan `password.min`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas induk pengelola validasi form request.
- **Auth Controller**: Mengonsumsi data tervalidasi (`email`, `token`, `password`) untuk memverifikasi kecocokan token dan memperbarui password user.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Validasi tiga komponen kunci**: Email, token reset, dan password baru divalidasi sekaligus sebelum logika verifikasi token di controller dijalankan.
- **Konsistensi standar keamanan password**: Sama seperti registrasi dan ganti password, password baru tetap diwajibkan `min:8|max:100`.
