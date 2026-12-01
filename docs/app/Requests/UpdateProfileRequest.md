# UpdateProfileRequest

- **Path Sumber**: `app/Requests/UpdateProfileRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi pembaruan data profil pengguna (`name` dan `phone`).

---

## 1. Gambaran Umum & Konsep Sederhana

`UpdateProfileRequest` digunakan ketika pengguna mengedit informasi profil pribadinya. Class ini memastikan nama lengkap tetap terisi dengan panjang yang masuk akal (3–100 karakter), sementara nomor telepon boleh dikosongkan (`nullable`), tetapi jika diisi harus berpanjang 8–25 karakter.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `name` | `required\|min:3\|max:100` | Nama lengkap wajib diisi, minimal 3 dan maksimal 100 karakter. |
| `phone` | `nullable\|min:8\|max:25` | Opsional; jika diisi minimal 8 dan maksimal 25 karakter. |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `name.required` | `'Nama lengkap wajib diisi.'` |
| `name.min` | `'Nama lengkap minimal :min karakter.'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Mengizinkan pemrosesan request pembaruan profil.
- **Alur Logika**: Mengembalikan `true`.

### `public function rules(): array`

- **Fungsi**: Mengembalikan aturan validasi untuk `name` dan `phone`.
- **Alur Logika**: Mengembalikan array aturan `['name' => 'required|min:3|max:100', 'phone' => 'nullable|min:8|max:25']`.

### `public function messages(): array`

- **Fungsi**: Mengembalikan pesan error kustom berbahasa Indonesia untuk validasi nama lengkap.
- **Alur Logika**: Mengembalikan pesan untuk `name.required` dan `name.min`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas induk yang memvalidasi payload request.
- **Profile Controller**: Memperbarui kolom profil pengguna berdasarkan data yang telah lolos validasi.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Tidak mengizinkan perubahan field sensitif lewat validasi ini**: Hanya memvalidasi `name` dan `phone` (tidak mencakup role atau email).
- **Aturan selaras dengan `RegisterRequest`**: Batasan panjang `name` dan `phone` konsisten dengan saat pendaftaran akun.
