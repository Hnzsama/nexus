# DocsHandler

- **Path Sumber**: `app/Handlers/DocsHandler.php`
- **Namespace**: `App\Handlers`
- **Peran Utama**: Menyajikan portal dokumentasi proyek berbasis web (SPA) dan API interaktif untuk memantau progres checklist jobdesk tim dari berkas Markdown.

---

## 1. Gambaran Umum & Konsep Sederhana

`DocsHandler` berfungsi sebagai **portal dokumentasi internal proyek** sekaligus **papan pemantau progres tugas tim (*jobdesk tracker*)**.

Bayangkan halaman dokumentasi teknis yang membaca langsung file-file `.md` dari folder `docs/`, merapikannya dengan judul, subjudul, dan ikon tertentu, lalu menampilkannya di antarmuka web. Selain membaca dokumen, handler ini juga membaca checklist tugas (`- [ ]` / `- [x]`) dari `docs/08-jobdesk-team.md` untuk empat anggota tim (`Aku`, `Ais`, `Adrian`, `Pileyo`) dan menyimpan perubahan status centang secara persisten ke file JSON di `storage/app/jobdesk_progress.json`.

---

## 2. Daftar Endpoint / Method Handler

| Method | Tujuan / Aksi | Input | Alur Logika | Output (View / JSON) |
| :--- | :--- | :--- | :--- | :--- |
| `index(Request $request, ?string $slug = null)` | Menampilkan halaman utama portal dokumentasi SPA. | Path param opsional `slug`. | Memuat seluruh berkas `.md` di `docs/` via `loadDocuments()`. Jika `$slug` kosong atau tidak ditemukan, fallback ke `'readme'` atau key pertama yang tersedia. | View `pages/docs/index` dengan data `documents`, `activeSlug`, dan `activeDoc`. |
| `apiGetDoc(Request $request, string $slug)` | Mengambil konten satu dokumen spesifik via API JSON (opsional untuk navigasi SPA). | Path param `slug`. | Memuat dokumen via `loadDocuments()`. Jika slug tidak ditemukan, kembalikan error `404`. | JSON `200` berisi `status: 'success'` dan `data` dokumen; atau `404` jika tidak ditemukan. |
| `apiGetJobdeskProgress(Request $request)` | Mengambil statistik dan daftar checklist progres jobdesk per anggota tim. | Tidak ada parameter khusus. | Membersihkan output buffer (`ob_end_clean()`), lalu memanggil `calculateJobdeskProgress()`. | JSON `200` berisi `status: 'success'` dan `data` (statistik total & per anggota + daftar tugas). |
| `apiToggleJobdeskTask(Request $request)` | Mengubah status selesai/belum selesai pada satu item tugas jobdesk. | Body/Input: `taskId` (string, wajib), `completed` (bool). | Membersihkan output buffer, validasi `taskId` tidak kosong (jika kosong return `422`), membaca `storage/app/jobdesk_progress.json`, memperbarui status `tasks[$taskId]` dan `updated_at`, menulis ulang dengan `LOCK_EX`, lalu menghitung ulang progres. | JSON `200` dengan `data` progres terbaru; `422` jika `taskId` kosong; `500` jika gagal menulis file. |
| `apiResetJobdeskProgress(Request $request)` | Mereset seluruh progres checklist tersimpan menjadi kosong. | Tidak ada. | Membersihkan output buffer, menimpa `storage/app/jobdesk_progress.json` dengan `tasks: []` dan `updated_at` terbaru, lalu menghitung ulang progres dari default markdown. | JSON `200` dengan pesan sukses dan `data` progres hasil reset; `500` jika gagal menulis file. |

---

## 3. Ketergantungan (Services, Models, Requests)

- **Parent Class**: `Core\Http\Controller`
- **HTTP Core**: `Core\Http\Request`, `Core\Http\Response`
- **Services / Models / Requests**: Tidak menggunakan Service, Model database, maupun FormRequest.
- **Sumber Data & Penyimpanan File**:
  - Membaca seluruh berkas `*.md` dari direktori `base_path('docs')` (dengan pemetaan metadata manual untuk `README.md` hingga `08-jobdesk-team.md`).
  - Mem-parsing checklist dari `docs/08-jobdesk-team.md` berdasarkan section heading (`AKU`, `AIS`, `ADRIAN`, `PILEYO`, `TIMELINE`).
  - Menyimpan status checklist ke `storage_path('app/jobdesk_progress.json')` menggunakan `file_put_contents(..., LOCK_EX)`.

---

## 4. Poin Penting untuk Dijelaskan (Talking Points)

1. **Zero-Database Documentation & Tracker**: Portal dokumentasi dan progress tracker bekerja murni berbasis file (Markdown + JSON) tanpa membutuhkan tabel database tambahan.
2. **ID Tugas Deterministik**: Setiap task dari Markdown diberi ID unik menggunakan `task_` + 10 karakter awal `sha1($currentMember . '::' . $title)`. Selama judul tugas dan pemiliknya tidak berubah, status centangnya tetap konsisten.
3. **Prioritas Status Tersimpan**: Status di `jobdesk_progress.json` menimpa status default `[ ]` / `[x]` di Markdown; saat di-reset, sistem kembali menggunakan nilai default dari file Markdown.
4. **Atomic Write & Buffer Cleaning**: Pembersihan output buffer (`ob_end_clean()`) sebelum JSON response menjaga respons API bersih dari output tak terduga, sementara flag `LOCK_EX` mencegah race condition saat penulisan file JSON.
