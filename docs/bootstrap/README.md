# Indeks Dokumentasi Bootstrap (`bootstrap/`)

Direktori `bootstrap/` berisi script inisialisasi awal (*bootstrapping*) yang menyalakan seluruh fondasi framework sebelum aplikasi melayani permintaan web (`public/index.php`) maupun perintah terminal (`php nexus`).

---

## Daftar Berkas

| File Dokumentasi | Sumber Kode | Peran Utama |
| --- | --- | --- |
| [app.md](./app.md) | `bootstrap/app.php` | Mengaktifkan Composer autoloader, memuat `.env`, mengatur `ViteAsset`, menginisialisasi `Core\App`, mendaftarkan middleware global, dan memuat seluruh definisi rute |

---

## Mengapa `bootstrap/app.php` Dipisahkan?
1. **Single Point of Initialization:** Baik web request (`public/index.php`) maupun CLI (`nexus`) cukup memanggil `require_once 'bootstrap/app.php'` sehingga konfigurasi environment, container, dan rute selalu identik.
2. **Menjaga `public/` Tetap Tipis:** Folder publik hanya berisi aset statis dan `public/index.php` sebagai *front controller*, sedangkan konfigurasi internal berada di luar web root agar lebih aman.

Lihat alur berjalannya secara lengkap dari awal hingga response terkirim di [Bab 10: Alur Utama & Lifecycle Aplikasi](../10-application-lifecycle.md).
