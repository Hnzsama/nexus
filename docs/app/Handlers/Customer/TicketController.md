# TicketController (Customer)

- **Path Sumber**: `app/Handlers/Customer/TicketController.php`
- **Namespace**: `App\Handlers\Customer`
- **Peran Utama**: Menyediakan endpoint API untuk mengambil daftar e-tiket resmi yang sudah dibayar (`PAID`) milik pengguna yang sedang login.

---

## 1. Gambaran Umum & Konsep Sederhana

`Customer\TicketController` adalah **endpoint API dompet tiket digital pelanggan**.

Pelanggan yang sudah terautentikasi dapat memanggil endpoint ini untuk mendapatkan riwayat seluruh e-tiket bioskop miliknya yang pembayarannya sudah lunas (`PAID`), lengkap dengan `ticket_code`, `qr_token`, status check-in (`checkin_status`, `checked_in_at`), info film, lokasi bioskop & studio, jadwal tayang, serta kode kursi.

---

## 2. Daftar Endpoint / Method Handler

### `myTickets(Request $request): Response`
- **OpenAPI Endpoint**: `GET /api/tickets` (Tag: `Transactions & Checkout`, Security: `BearerAuth`)
- **Tujuan**: Mengambil daftar seluruh e-tiket milik pengguna yang sedang login.
- **Input**: User terautentikasi melalui `$request->user()`.
- **Alur Logika**:
  1. Cek autentikasi user; jika null, kembalikan `401`.
  2. Ambil `$userId = (int) ($user->id ?? 0)`.
  3. Jalankan query PDO dengan `JOIN` ke `tickets`, `order_items`, `orders`, `showtimes`, `movies`, `studios`, `cinemas`, dan `seats`.
  4. Filter `WHERE o.user_id = ? AND o.status = 'PAID'` dan urutkan dari jadwal terbaru (`ORDER BY st.start_time DESC`).
- **Output (JSON)**:
  - `200`: `status: 'success'`, `data` (array objek tiket).
  - `401`: Pengguna belum login.

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `App\Handlers\Controller`
- **Database & HTTP Core**: `Core\Database\Connection` (PDO), `Core\Http\Request`, `Core\Http\Response`, `OpenApi\Attributes as OA`.
- **Services / Models / Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Filter Ketat Kepemilikan & Status Bayar**: Query selalu mengunci `o.user_id = ?` (berdasarkan user terautentikasi) dan `o.status = 'PAID'`, sehingga pengguna hanya melihat tiket miliknya sendiri yang sudah resmi lunas.
2. **Informasi Tiket Lengkap dalam Satu Respons**: Menggabungkan data 8 tabel dalam satu prepared statement sehingga klien langsung memperoleh kode tiket, token QR, status check-in, info film, studio, cabang bioskop, dan kursi.
3. **Perbedaan dengan `CinemaPageController::myTickets`**: `TicketController::myTickets` mengembalikan JSON API untuk klien/Swagger, sedangkan `CinemaPageController::myTickets` merender tampilan HTML web dan turut menyertakan `pendingOrders`.
