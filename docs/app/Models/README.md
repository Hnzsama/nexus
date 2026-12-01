# Dokumentasi Model (`app/Models/`)

Direktori ini berisi dokumentasi lengkap untuk seluruh **15 kelas Model** yang ada pada `app/Models/` (seluruhnya mewarisi `Core\Database\Model` dengan `declare(strict_types=1);` pada namespace `App\Models`).

## Indeks Seluruh Model

| No | Model | Tabel Database | Peran Utama | Dokumentasi |
| :---: | :--- | :--- | :--- | :--- |
| 1 | `Cinema` | `cinemas` | Master cabang/lokasi bioskop fisik (kode, nama, kota, alamat, status aktif) | [Cinema.md](Cinema.md) |
| 2 | `Movie` | `movies` | Katalog film (judul, slug, sinopsis, durasi, rating usia, poster, trailer, status) | [Movie.md](Movie.md) |
| 3 | `Order` | `orders` | Header transaksi pemesanan tiket per user & jadwal tayang lengkap dengan TTL dan jejak waktu | [Order.md](Order.md) |
| 4 | `OrderItem` | `order_items` | Rincian item pesanan per kursi beserta harga historisnya | [OrderItem.md](OrderItem.md) |
| 5 | `Payment` | `payments` | Catatan transaksi pembayaran & integrasi Midtrans Snap (status, fraud, raw JSON) | [Payment.md](Payment.md) |
| 6 | `PaymentLog` | `payment_logs` | *Immutable audit trail* untuk setiap payload notifikasi/webhook pembayaran masuk | [PaymentLog.md](PaymentLog.md) |
| 7 | `PricingTier` | `pricing_tiers` | Aturan tingkatan tarif dinamis berbasis `multiplier` dan `surcharge` | [PricingTier.md](PricingTier.md) |
| 8 | `Product` | `products` | Kerangka/boilerplate model untuk tabel `products` (`$fillable` masih kosong) | [Product.md](Product.md) |
| 9 | `Role` | `roles` | Daftar peran pengguna (`ADMIN`, `CUSTOMER`) dan relasi `users()` | [Role.md](Role.md) |
| 10 | `Seat` | `seats` | Master fisik kursi per studio (status ketersediaan dihitung dinamis, tidak disimpan di sini) | [Seat.md](Seat.md) |
| 11 | `SeatHold` | `seat_holds` | State penguncian kursi sementara (*Pessimistic Lock & TTL*): `HELD`, `RELEASED`, `CONVERTED` | [SeatHold.md](SeatHold.md) |
| 12 | `Showtime` | `showtimes` | Jadwal penayangan film di suatu studio beserta rentang waktu dan `base_price` | [Showtime.md](Showtime.md) |
| 13 | `Studio` | `studios` | Ruangan teater/studio milik suatu `Cinema` beserta tipe dan kapasitas | [Studio.md](Studio.md) |
| 14 | `Ticket` | `tickets` | Tiket resmi pasca pelunasan transaksi (*Settlement*) dengan `ticket_code`, `qr_token`, dan status check-in | [Ticket.md](Ticket.md) |
| 15 | `User` | `users` | Akun pengguna, helper autentikasi/verifikasi, relasi `roleModel()`, otorisasi, dan `toSafeArray()` | [User.md](User.md) |

---

## Ringkasan Pengelompokan Domain

- **Pengguna & Akses**: `User`, `Role`
- **Master Bioskop & Film**: `Cinema`, `Studio`, `Seat`, `Movie`, `Showtime`, `PricingTier`
- **Pemesanan, Penguncian Kursi & Tiket**: `SeatHold`, `Order`, `OrderItem`, `Ticket`
- **Pembayaran & Audit**: `Payment`, `PaymentLog`
- **Lainnya / Stub**: `Product`
