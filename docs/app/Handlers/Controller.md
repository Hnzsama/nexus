# Controller

- **Path Sumber**: `app/Handlers/Controller.php`
- **Namespace**: `App\Handlers`
- **Peran Utama**: Kelas dasar abstrak (*Base Controller*) untuk seluruh handler aplikasi di namespace `App\Handlers`.

---

## 1. Gambaran Umum & Konsep Sederhana

`Controller` adalah fondasi utama yang diwarisi (*inherited*) oleh hampir semua controller/handler aplikasi (seperti `HomeHandler`, `ProfileController`, handler di `Admin`, `Auth`, `Customer`, dan `Swagger`).

Secara sederhana, kelas ini berperan sebagai **jembatan antara Base Controller milik framework (`Core\Http\Controller`) dengan controller aplikasi**. Saat ini kelas ini belum mendefinisikan method tambahan, tetapi disiapkan sebagai tempat sentral apabila suatu saat aplikasi membutuhkan helper bersama, guard middleware, atau shared view data untuk semua handler.

---

## 2. Daftar Endpoint / Method Handler

Kelas ini bersifat `abstract` dan tidak memiliki endpoint maupun method publik yang didefinisikan langsung di dalam file.

| Method | Visibilitas | Tujuan / Keterangan |
| :--- | :--- | :--- |
| *(Tidak ada method lokal)* | - | Mewarisi seluruh kemampuan dasar dari `Core\Http\Controller` (seperti rendering `$this->view(...)` dan `$this->redirect(...)`). |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `Core\Http\Controller` (di-alias sebagai `BaseController`).
- **Services**: Tidak ada.
- **Models**: Tidak ada.
- **Requests**: Tidak ada.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Pola Pewarisan (*Inheritance*)**: Memisahkan layer framework (`Core\Http\Controller`) dari layer aplikasi (`App\Handlers\Controller`) agar jika butuh logika bersama (misalnya helper autentikasi atau shared layout data), pengembang cukup menambahkannya di satu tempat tanpa mengubah inti framework.
2. **Abstrak (`abstract class`)**: Kelas ini tidak bisa diinstansiasi langsung sebagai route handler, melainkan hanya untuk diturunkan oleh controller konkret.
3. **Catatan Konsistensi**: Sebagian besar handler mewarisi `App\Handlers\Controller`, sementara `DocsHandler` dan `KioskController` tercatat langsung mewarisi `Core\Http\Controller`.
