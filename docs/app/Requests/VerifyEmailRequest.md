# VerifyEmailRequest

- **Path Sumber**: `app/Requests/VerifyEmailRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi keberadaan dan panjang minimum token verifikasi email pengguna.

---

## 1. Gambaran Umum & Konsep Sederhana

`VerifyEmailRequest` adalah **penjaga pintu verifikasi email**. Saat pengguna mengklik tautan atau memasukkan kode token verifikasi email, class ini memastikan parameter `token` benar-benar dikirim dan panjangnya minimal 4 karakter sebelum server mencocokkannya ke database.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `token` | `required\|min:4` | Token verifikasi email wajib diisi dan minimal 4 karakter. |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `token.required` | `'Token verifikasi email wajib disertakan.'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Mengizinkan request verifikasi email diproses.
- **Alur Logika**: Mengembalikan `true`.

### `public function rules(): array`

- **Fungsi**: Menentukan aturan validasi untuk field `token`.
- **Alur Logika**: Mengembalikan `['token' => 'required|min:4']`.

### `public function messages(): array`

- **Fungsi**: Menyediakan pesan error kustom berbahasa Indonesia saat `token` tidak disertakan.
- **Alur Logika**: Mengembalikan `['token.required' => 'Token verifikasi email wajib disertakan.']`.

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas induk pengelola validasi input.
- **Auth / Verification Controller**: Menggunakan token tervalidasi untuk menandai email pengguna sebagai terverifikasi di database.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Sederhana namun esensial**: Mencegah pemrosesan verifikasi dengan token kosong atau terlalu pendek (`< 4` karakter).
- **Seragam dengan seluruh `App\Requests`**: Mengikuti pola standar `authorize()`, `rules()`, dan `messages()` milik `FormRequest`.
