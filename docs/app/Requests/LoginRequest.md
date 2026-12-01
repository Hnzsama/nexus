# LoginRequest

- **Path Sumber**: `app/Requests/LoginRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi input kredensial (`email` dan `password`) saat pengguna melakukan login.

---

## 1. Gambaran Umum & Konsep Sederhana

`LoginRequest` bekerja sebagai **pemeriksa awal formulir masuk**. Sebelum sistem memeriksa kecocokan password ke database, class ini memastikan dua hal dasar terpenuhi: kolom `email` diisi dengan format email yang benar, dan kolom `password` tidak dibiarkan kosong.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `email` | `required\|email` | Email wajib diisi dan harus sesuai format email. |
| `password` | `required` | Password wajib diisi (tidak diberi aturan `min` agar akun lama dengan panjang password apa pun tetap bisa diuji autentikasinya). |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `email.required` | `'Alamat email wajib diisi.'` |
| `email.email` | `'Format alamat email tidak valid.'` |
| `password.required` | `'Password wajib diisi.'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Menentukan apakah request login diizinkan untuk divalidasi.
- **Alur Logika**: Mengembalikan `true`.

### `public function rules(): array`

- **Fungsi**: Mengembalikan aturan validasi untuk `email` dan `password`.
- **Alur Logika**: Mengembalikan array aturan `['email' => 'required|email', 'password' => 'required']`.

### `public function messages(): array`

- **Fungsi**: Menyediakan pesan error kustom berbahasa Indonesia ketika `email` atau `password` tidak memenuhi syarat.
- **Alur Logika**: Mengembalikan pesan untuk `email.required`, `email.email`, dan `password.required`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas dasar validasi request di framework Nexus.
- **Auth Controller**: Memanfaatkan `LoginRequest` sebelum melakukan verifikasi kredensial pengguna, pembuatan session, atau penerbitan API token.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Tidak membatasi panjang `password` saat login**: Berbeda dengan registrasi (`min:8`), login hanya mensyaratkan `required` agar tidak membocorkan kebijakan password atau menghambat pengecekan kredensial.
- **Konsistensi pesan error**: Menggunakan Bahasa Indonesia yang seragam dengan seluruh FormRequest autentikasi lainnya.
