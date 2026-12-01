# ForgotPasswordRequest

- **Path Sumber**: `app/Requests/ForgotPasswordRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi input alamat email saat pengguna mengajukan permohonan reset password (lupa password).

---

## 1. Gambaran Umum & Konsep Sederhana

`ForgotPasswordRequest` menjaga pintu pertama fitur **Lupa Password**. Sebelum sistem mencari akun atau mengirim token reset password ke email pengguna, class ini memastikan pengguna sudah mengisi kolom `email` dan formatnya benar-benar menyerupai alamat email yang sah.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `email` | `required\|email` | Alamat email wajib diisi dan berformat email valid. |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `email.required` | `'Alamat email wajib diisi.'` |
| `email.email` | `'Format alamat email tidak valid.'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Menentukan izin akses terhadap request.
- **Alur Logika**: Selalu mengembalikan `true` (siapa pun yang lupa password dapat mengajukan request ini).

### `public function rules(): array`

- **Fungsi**: Mengembalikan aturan validasi untuk kolom `email`.
- **Alur Logika**: Mengembalikan `['email' => 'required|email']`.

### `public function messages(): array`

- **Fungsi**: Mengembalikan pesan error kustom berbahasa Indonesia untuk validasi `email`.
- **Alur Logika**: Mengembalikan pesan untuk `email.required` dan `email.email`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas induk yang mengeksekusi validasi input.
- **Auth Controller**: Menerima email yang sudah valid untuk memproses pembuatan dan pengiriman token reset password.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Validasi ringkas dan tepat sasaran**: Hanya meminta `email` yang wajib dan valid formatnya.
- **Mencegah query sia-sia ke database**: Format email yang salah langsung ditolak sebelum sistem mencari data user.
