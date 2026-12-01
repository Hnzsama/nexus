# OrderController (Admin)

- **Path Sumber**: `app/Handlers/Admin/OrderController.php`
- **Namespace**: `App\Handlers\Admin`
- **Peran Utama**: Menyajikan laporan transaksi pesanan tiket, filter status pembayaran, serta ringkasan total pendapatan bagi Administrator.

---

## 1. Gambaran Umum & Konsep Sederhana

`Admin\OrderController` adalah **endpoint pelaporan transaksi backoffice**.

Admin dapat memantau daftar 100 pesanan tiket terbaru lengkap dengan identitas pemesan, film yang ditonton, studio, cabang bioskop, serta detail status pembayaran dari Midtrans (`payment_type`, `transaction_status`, `settlement_time`). Admin juga bisa menyaring daftar tersebut berdasarkan status order (misalnya `PAID`, `UNPAID`, atau `CANCELLED`) sambil tetap mendapatkan angka total pendapatan kumulatif dari seluruh pesanan yang sudah `PAID`.

---

## 2. Daftar Endpoint / Method Handler

### `index(Request $request): Response`
- **OpenAPI Endpoint**: `GET /api/admin/orders` (Tag: `Admin & Backoffice`, Security: `BearerAuth`)
- **Tujuan**: Mengambil daftar transaksi pesanan tiket beserta total pendapatan.
- **Input**:
  - Query parameter opsional `status` (string, contoh: `PAID`).
- **Alur Logika**:
  1. Membaca query parameter `status`.
  2. Menjalankan query join dari tabel `orders` ke `users`, `showtimes`, `movies`, `studios`, `cinemas`, dan `LEFT JOIN payments`.
  3. Jika `$statusFilter` tidak kosong, tambahkan kondisi `WHERE o.status = ?` dengan nilai `strtoupper($statusFilter)`.
  4. Mengurutkan hasil berdasarkan `o.created_at DESC` dengan batas `LIMIT 100`.
  5. Menghitung total pendapatan keseluruhan dari order berstatus `PAID`: `SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'PAID'`.
- **Output (JSON `200`)**:
  - `status`: `'success'`
  - `total_revenue`: float total pendapatan order `PAID`
  - `count`: jumlah baris data yang dikembalikan
  - `data`: array daftar transaksi

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO), `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`.
- **Services / Models / Requests**: Tidak menggunakan Service, Model ORM, atau FormRequest.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Data Relasional Lengkap dalam Satu Query**: Endpoint menggabungkan 7 tabel (`orders`, `users`, `showtimes`, `movies`, `studios`, `cinemas`, `payments`) untuk memberikan konteks transaksi yang utuh kepada admin.
2. **Pemisahan Hitungan Pendapatan**: Nilai `total_revenue` selalu dihitung khusus dari order berstatus `'PAID'` (menggunakan `COALESCE` agar bernilai `0` saat belum ada transaksi), terlepas dari filter status yang sedang dipilih pada daftar order.
3. **Proteksi Performa**: Hasil daftar pesanan dibatasi 100 data terbaru (`LIMIT 100`) agar respons API tetap cepat.
