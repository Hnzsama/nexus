# CheckoutRequest

- **Path Sumber**: `app/Requests/CheckoutRequest.php`
- **Namespace**: `App\Requests`
- **Peran Utama**: FormRequest untuk memvalidasi data formulir checkout transaksi tiket bioskop sebelum proses penguncian kursi dan pembuatan tagihan pembayaran.

---

## 1. Gambaran Umum & Konsep Sederhana

`CheckoutRequest` ibarat **petugas loket pengecekan data pemesan** sebelum transaksi pembayaran dibuat. Saat pengguna ingin membayar kursi yang dipilih, sistem harus yakin bahwa:
- Jadwal tayang (`showtime_id`) dikirim dalam bentuk angka.
- Metode pembayaran (jika dipilih) hanya berasal dari kanal yang didukung (`qris`, `bca`, atau `bri`).
- Data kontak pemesan (nama, email untuk pengiriman e-ticket, dan nomor telepon/WhatsApp) lengkap dan sesuai format.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class ini mewarisi `Core\Http\FormRequest` dan tidak mendefinisikan properti atau konstanta tambahan.

### Aturan Validasi (`rules()`)

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `showtime_id` | `required\|numeric` | ID jadwal tayang wajib ada dan berupa angka. |
| `payment_method` | `nullable\|in:qris,bca,bri` | Boleh kosong; jika diisi harus salah satu dari `qris`, `bca`, atau `bri`. |
| `customer_name` | `required\|min:3\|max:100` | Nama pemesan wajib diisi, 3–100 karakter. |
| `customer_email` | `required\|email` | Email pemesan wajib diisi dengan format email valid. |
| `customer_phone` | `required\|min:9\|max:20` | Nomor telepon pemesan wajib diisi, 9–20 karakter. |

### Pesan Error Kustom (`messages()`)

| Kunci Pesan | Isi Pesan |
| :--- | :--- |
| `showtime_id.required` | `'ID Jadwal tayang (showtime_id) wajib disertakan.'` |
| `payment_method.in` | `'Metode pembayaran harus salah satu dari: qris, bca, atau bri.'` |
| `customer_name.required` | `'Nama lengkap pemesan wajib diisi.'` |
| `customer_name.min` | `'Nama pemesan minimal terdiri dari :min karakter.'` |
| `customer_email.required` | `'Alamat email wajib diisi untuk pengiriman e-ticket.'` |
| `customer_email.email` | `'Format alamat email tidak valid.'` |
| `customer_phone.required` | `'Nomor WhatsApp / telepon wajib diisi.'` |
| `customer_phone.min` | `'Nomor telepon minimal :min digit.'` |

### Label Atribut (`attributes()`)

| Field | Label Atribut |
| :--- | :--- |
| `showtime_id` | `'Jadwal Tayang'` |
| `customer_name` | `'Nama Pemesan'` |
| `customer_email` | `'Email'` |
| `customer_phone` | `'Nomor Telepon'` |

---

## 3. Daftar Method & Alur Kerja

### `public function authorize(): bool`

- **Fungsi**: Mengizinkan request masuk ke tahap validasi.
- **Alur Logika**: Mengembalikan `true`.

### `public function rules(): array`

- **Fungsi**: Mendefinisikan aturan validasi untuk jadwal tayang, metode pembayaran, dan identitas pemesan.
- **Alur Logika**: Mengembalikan array aturan untuk `showtime_id`, `payment_method`, `customer_name`, `customer_email`, dan `customer_phone`.

### `public function messages(): array`

- **Fungsi**: Menyediakan pesan error kustom berbahasa Indonesia ketika salah satu aturan gagal.
- **Alur Logika**: Mengembalikan array asosiatif berisi pesan spesifik untuk tiap kombinasi field dan rule.

### `public function attributes(): array`

- **Fungsi**: Memberikan nama label yang lebih terbaca manusia untuk atribut field pada pesan validasi default.
- **Alur Logika**: Mengembalikan pemetaan nama field ke label Bahasa Indonesia (`Jadwal Tayang`, `Nama Pemesan`, `Email`, `Nomor Telepon`).

---

## 4. Interaksi dengan Komponen Lain

- **`Core\Http\FormRequest`**: Kelas induk yang memproses validasi otomatis sebelum controller checkout dijalankan.
- **Checkout / Booking Controller & `App\Services\BookingService`**: Data `showtime_id`, `payment_method`, serta detail customer hasil validasi diteruskan untuk memanggil `BookingService::lockSeatsAndCreateOrder(...)`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Whitelist metode pembayaran**: Aturan `in:qris,bca,bri` mencegah input kanal pembayaran ilegal sejak level request, sambil tetap mengizinkan `nullable` (default QRIS di service).
- **Kesiapan pengiriman e-ticket**: Email dan nomor telepon divalidasi ketat karena dipakai langsung untuk payload `customer_details` Midtrans dan komunikasi e-ticket.
- **Dilengkapi `attributes()`**: Selain `messages()`, class ini juga mendefinisikan label atribut Bahasa Indonesia agar pesan fallback tetap rapi.
