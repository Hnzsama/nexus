# Dokumentasi Konfigurasi & Bootstrap (`docs/config/`)

Folder ini berisi dokumentasi lengkap untuk seluruh file konfigurasi, template environment, entry point aplikasi, serta manajemen dependensi frontend dan backend di Nexus Framework.

## Daftar Dokumentasi

| File Dokumentasi | File Sumber | Ringkasan Peran |
| :--- | :--- | :--- |
| [database.md](file:///home/Akuma/projects/nexus/docs/config/database.md) | `config/database.php` | Konfigurasi koneksi database default (`sqlite`, `mysql`, `pgsql`) dan opsi PDO. |
| [filesystems.md](file:///home/Akuma/projects/nexus/docs/config/filesystems.md) | `config/filesystems.php` | Pengaturan disk penyimpanan berkas (`local` privat dan `public`). |
| [swagger.md](file:///home/Akuma/projects/nexus/docs/config/swagger.md) | `config/swagger.php` | Metadata OpenAPI 3.0, path pemindaian anotasi, dan target `openapi.json`. |
| [env.md](file:///home/Akuma/projects/nexus/docs/config/env.md) | `.env.example` | Daftar template variabel environment untuk aplikasi, Vite, database, Midtrans, dan aaPanel. |
| [bootstrap-app.md](file:///home/Akuma/projects/nexus/docs/config/bootstrap-app.md) | `bootstrap/app.php` | Proses bootstrap framework: autoloader, `.env`, `ViteAsset`, `App`, middleware global, dan rute. |
| [public-index.md](file:///home/Akuma/projects/nexus/docs/config/public-index.md) | `public/index.php` | Front controller HTTP dengan deteksi otomatis lokasi `bootstrap/app.php` dan siklus request-response. |
| [vite-config.md](file:///home/Akuma/projects/nexus/docs/config/vite-config.md) | `vite.config.js` | Konfigurasi bundler Vite, Tailwind CSS v4, dan plugin custom hot reload (`hot` marker). |
| [composer.md](file:///home/Akuma/projects/nexus/docs/config/composer.md) | `composer.json` | Dependensi PHP, autoloading PSR-4 (`App\`, `Core\`, `Database\Seeders\`), dan autoload `core/helpers.php`. |
| [package.md](file:///home/Akuma/projects/nexus/docs/config/package.md) | `package.json` | Skrip npm (`dev`, `build`, `preview`) serta dependensi frontend (Vite, Tailwind CSS, DaisyUI, Lucide, QR). |
