# TicketPdfService

- **Path Sumber**: `app/Services/TicketPdfService.php`
- **Namespace**: `App\Services`
- **Peran Utama**: Layanan generator file PDF e-ticket bioskop berukuran thermal presisi `80mm x 125mm` (1 tiket per halaman) lengkap dengan QR code tersemat dan tema visual *midnight-indigo*.

---

## 1. Gambaran Umum & Konsep Sederhana

`TicketPdfService` bertugas seperti **mesin cetak tiket digital VIP**. Ketika penonton ingin mengunduh e-ticket dalam bentuk PDF (baik 1 tiket maupun banyak tiket sekaligus dalam satu pesanan), service ini:
1. Mengubah kode QR tiap tiket menjadi gambar PNG berformat base64 menggunakan library `chillerlan/php-qrcode`.
2. Merangkai desain HTML/CSS khusus berukuran kertas thermal **80mm x 125mm** dengan latar gelap (`#0b1120`) bermotif garis diagonal & titik SVG halus, sehingga **1 tiket pas memenuhi 1 halaman** tanpa margin kosong berlebih.
3. Merender HTML tersebut menjadi data biner PDF menggunakan library `Dompdf`.

---

## 2. Properti, Konstanta, atau Aturan Validasi

Class `TicketPdfService` tidak mendefinisikan properti atau konstanta class, namun menggunakan konfigurasi rendering berikut di dalam method-nya:

| Komponen / Pengaturan | Nilai | Keterangan |
| :--- | :--- | :--- |
| QR `outputInterface` | `QRGdImagePNG::class` | Output gambar QR dalam format PNG (via GD). |
| QR `scale` | `5` | Skala ukuran modul QR code. |
| QR `imageBase64` | `true` | Menghasilkan data URI base64 untuk langsung disematkan ke tag `<img>`. |
| Dompdf `isRemoteEnabled` | `false` | Mematikan pemuatan resource eksternal demi keamanan dan kecepatan render. |
| Dompdf `defaultFont` | `'DejaVu Sans'` | Font default yang mendukung UTF-8. |
| Ukuran Kertas (`setPaper`) | `[0, 0, 226.77, 354.33]` | Setara presisi `80mm x 125mm` dalam satuan point (`1mm = 2.83465pt`). |

---

## 3. Daftar Method & Alur Kerja

### `public function generateTicketsPdf(array $tickets): string`

- **Fungsi**: Menghasilkan string biner PDF untuk satu atau beberapa data tiket bioskop.
- **Alur Logika**:
  1. Menginisialisasi `QROptions` dan instance `QRCode`.
  2. Menyiapkan `$patternSvg` (pola SVG garis diagonal + dot matrix ber-encode base64) sebagai `background-image` halaman tiket.
  3. Melakukan iterasi pada setiap `$ticket` di `$tickets`:
     - Merender QR code dari `$ticket['qr_payload'] ?? $ticket['ticket_code'] ?? ''`.
     - Melakukan escaping XSS/HTML dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` untuk seluruh field tampilan (`cinema_name`, `cinema_city`, `studio_type`, `movie_title`, `age_rating`, `show_date`, `show_time`, `seat_code`, `studio_name`, `seat_type`, `ticket_code`, `order_number`, `checkin_status`) serta casting integer pada `duration_minutes` (default `120`).
     - Menyusun blok HTML `.ticket-page` (header brand & nomor halaman `TIKET X/Y`, info film, kartu tanggal/jam/kursi, divider putus-putus, studio/kode tiket/QR frame, dan footer status + label `VIP GATE PASS`), menambahkan `page-break-after: always;` kecuali pada tiket terakhir.
  4. Membungkus seluruh `$pagesHtml` ke dalam dokumen HTML lengkap dengan `@page { margin: 0; }` dan styling CSS internal.
  5. Mengonfigurasi `Dompdf\Options` (`isRemoteEnabled = false`, `defaultFont = 'DejaVu Sans'`), memuat HTML UTF-8, mengatur ukuran kertas `[0, 0, 226.77, 354.33]`, memanggil `$dompdf->render()`, dan mengembalikan `$dompdf->output()`.

---

## 4. Interaksi dengan Komponen Lain

- **`chillerlan\QRCode\QRCode`, `QROptions`, `QRGdImagePNG`**: Digunakan untuk menghasilkan gambar QR PNG base64 secara lokal.
- **`Dompdf\Dompdf` & `Dompdf\Options`**: Digunakan untuk mengonversi HTML/CSS menjadi file PDF biner.
- **Ticket / Order Controller & `TicketQrCryptoService`**: Controller biasanya mengisi field `qr_payload` pada `$tickets` menggunakan token terenkripsi dari `TicketQrCryptoService` sebelum memanggil `generateTicketsPdf()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Ukuran Thermal Presisi (80mm x 125mm)**: Setiap tiket menempati 1 halaman penuh (`226.77pt x 354.33pt`) dengan margin `0`, cocok untuk cetak thermal maupun tampilan mobile.
- **Render 100% Offline & Aman**: `isRemoteEnabled` diset `false`; gambar QR dan motif SVG disematkan sebagai data URI base64, serta seluruh data teks di-escape memakai `htmlspecialchars`.
- **Mendukung multi-tiket dalam 1 PDF**: Satu transaksi yang memesan beberapa kursi otomatis menghasilkan PDF multi-halaman dengan indikator `TIKET 1/N`, `TIKET 2/N`, dst.
