# KioskController

- **Path Sumber**: `app/Handlers/KioskController.php`
- **Namespace**: `App\Handlers`
- **Peran Utama**: Menangani simulasi mesin Kiosk *Self-Service* bioskop untuk memindai QR Code e-tiket terenkripsi, melakukan check-in tiket, dan mencetak PDF tiket fisik.

---

## 1. Gambaran Umum & Konsep Sederhana

`KioskController` mensimulasikan **mesin cetak tiket mandiri di lobi bioskop** (bukan halaman admin dan bukan akun customer yang sedang login).

Alurnya mirip seperti di bioskop modern: pengunjung membawa e-tiket digital di HP (baik QR tingkat Order maupun QR per Tiket), lalu mengarahkannya ke kamera Kiosk. Sistem mendekripsi payload QR tersebut, memastikan signature-nya asli dan status ordernya sudah `PAID`, menandai tiket sebagai `CHECKED_IN` di database, lalu langsung menyediakan file PDF tiket fisik berukuran termal (80x125mm, 1 tiket per halaman) untuk diunduh/dicetak.

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Aksi | Input | Alur Logika | Output (View / JSON / File) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request)` | Menampilkan halaman antarmuka kamera scanner Kiosk. | Tidak ada. | Menyiapkan URL endpoint scan (`route('api.kiosk.scan')`) dan URL download PDF (`route('kiosk.pdf')`). | View `pages/kiosk/scanner`. |
| `scanAndClaim(Request $request)` | Memvalidasi payload QR hasil pindai dan menandai tiket menjadi `CHECKED_IN`. | Input `qr_payload` (string). | Memanggil `resolveTicketsFromQr($qrPayload, true)`. Jika ada error, kembalikan status error sesuai kode (`422`/`404`). Jika valid, hitung jumlah tiket dan cek flag `already_printed`. | JSON `200` berisi `status`, `already_printed`, `message`, `pdf_url` (dengan query `?qr=...`), dan array `tickets`. |
| `downloadPdf(Request $request)` | Menghasilkan dan mengunduh PDF tiket fisik. | Query param `qr` (string payload QR). | Memanggil `resolveTicketsFromQr($qrPayload, false)` (tanpa mengubah status check-in lagi). Jika gagal, kembalikan halaman HTML error. Jika sukses, generate PDF via `TicketPdfService`. | Binary PDF (`Content-Type: application/pdf`) dengan nama file `Tiket-{orderNo}.pdf` dan header `Cache-Control: no-store`. |

### Alur Internal `resolveTicketsFromQr(string $qrPayload, bool $markCheckedIn)`
1. Validasi `$qrPayload` tidak boleh kosong (`422`).
2. Dekripsi payload menggunakan `TicketQrCryptoService::decryptAnyPayload($qrPayload)`. Jika gagal/`null`, kembalikan error `422`.
3. Query detail tiket lengkap (join `tickets`, `order_items`, `orders`, `seats`, `showtimes`, `movies`, `studios`, `cinemas`):
   - Jika tipe QR adalah `'order'`, ambil seluruh tiket berdasarkan `o.order_number` dan verifikasi signature HMAC/Order via `TicketQrCryptoService::verifyOrderSignature(...)` (`422` jika signature tidak cocok).
   - Jika tipe QR adalah tiket satuan, cari berdasarkan `t.ticket_code` dan `t.qr_token`.
   - Jika hasil query kosong, kembalikan `404`.
4. Pastikan `order_status` bernilai `'PAID'` (jika belum, kembalikan `422`).
5. Cek tiket mana saja yang belum berstatus `'CHECKED_IN'`. Jika semuanya sudah `CHECKED_IN`, maka `$alreadyPrinted = true`.
6. Jika `$markCheckedIn === true` dan masih ada tiket yang belum `CHECKED_IN`, lakukan `UPDATE tickets SET checkin_status = 'CHECKED_IN', checked_in_at = ...`.
7. Format ulang data setiap tiket (termasuk membuat ulang `qr_payload` terenkripsi per tiket via `TicketQrCryptoService::encryptTicketPayload(...)`).

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `Core\Http\Controller`
- **Services**:
  - `App\Services\TicketQrCryptoService` (dekripsi payload QR, verifikasi signature order, enkripsi payload tiket individual)
  - `App\Services\TicketPdfService` (membangun binary PDF tiket fisik 80x125mm)
- **Database & HTTP Core**: `Core\Database\Connection` (PDO, mendukung kompatibilitas ekspresi waktu `sqlite` vs `NOW()`), `Core\Http\Request`, `Core\Http\Response`.
- **Models / Requests**: Tidak menggunakan Model ORM atau FormRequest.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Mendukung 2 Tipe QR**: Kiosk dapat membaca baik QR tingkat **Order** (langsung mencetak semua kursi dalam satu transaksi sekaligus) maupun QR **Tiket Individual**.
2. **Keamanan Kriptografi QR**: Payload QR tidak berupa ID mentah, melainkan payload terenkripsi yang diverifikasi keasliannya via `TicketQrCryptoService` serta pengecekan status pembayaran harus `PAID`.
3. **Idempotensi & Cetak Ulang**: Jika tiket sudah pernah di-scan (`already_printed = true`), sistem tidak error melainkan memberi informasi bahwa tiket sudah pernah dicetak dan tetap mengizinkan cetak ulang PDF.
4. **Kompatibilitas Cross-Database**: Handler mendeteksi driver PDO (`sqlite` vs MySQL) untuk menentukan ekspresi waktu `datetime('now')` atau `NOW()`.
