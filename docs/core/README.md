# Indeks Dokumentasi Core Framework (`core/`)

Direktori `core/` adalah mesin mini-MVC buatan sendiri (*custom framework*) yang menjadi fondasi seluruh aplikasi **Nexus Cinema**. Semua fitur bisnis di `app/` berjalan di atas komponen-komponen di bawah ini.

---

## 1. Inti Aplikasi & Utilitas (`core/`)
| File Dokumentasi | Sumber Kode | Peran Utama |
| --- | --- | --- |
| [App.md](./App.md) | `core/App.php` | Container aplikasi & koordinator lifecycle request-response |
| [Env.md](./Env.md) | `core/Env.php` | Parser & loader variabel environment dari `.env` |
| [helpers.md](./helpers.md) | `core/helpers.php` | Kumpulan fungsi helper global (`env`, `route`, `view`, `csrf_token`, `vite`, dll.) |

## 2. Database, ORM & Schema Builder (`core/Database/`)
| File Dokumentasi | Sumber Kode | Peran Utama |
| --- | --- | --- |
| [Connection.md](./Database/Connection.md) | `core/Database/Connection.php` | Singleton koneksi PDO (MySQL / SQLite) |
| [QueryBuilder.md](./Database/QueryBuilder.md) | `core/Database/QueryBuilder.php` | Fluent query builder dengan prepared statement aman |
| [Model.md](./Database/Model.md) | `core/Database/Model.php` | Base Active Record Model untuk seluruh entitas di `app/Models/` |
| [Migration.md](./Database/Migration.md) | `core/Database/Migration.php` | Base class untuk seluruh migrasi tabel database |
| [Migrator.md](./Database/Migrator.md) | `core/Database/Migrator.php` | Runner & pelacak riwayat migrasi (`migrations` table) |
| [Schema.md](./Database/Schema/Schema.md) | `core/Database/Schema/Schema.php` | Facade DDL (`create`, `table`, `dropIfExists`, dll.) |
| [Blueprint.md](./Database/Schema/Blueprint.md) | `core/Database/Schema/Blueprint.php` | Definisi kolom, indeks, dan foreign key pada tabel |
| [Column.md](./Database/Schema/Column.md) | `core/Database/Schema/Column.php` | Builder atribut per kolom (`nullable`, `unique`, `default`, dll.) |

## 3. HTTP Layer & Routing (`core/Http/`)
| File Dokumentasi | Sumber Kode | Peran Utama |
| --- | --- | --- |
| [Request.md](./Http/Request.md) | `core/Http/Request.php` | Abstraksi HTTP request (query, body, JSON, header, file, user, IP) |
| [Response.md](./Http/Response.md) | `core/Http/Response.php` | Pembentuk respons HTTP (JSON, HTML, Redirect, Download/Raw) |
| [Route.md](./Http/Route.md) | `core/Http/Route.php` | Representasi satu definisi rute beserta middleware & nama rute |
| [Router.md](./Http/Router.md) | `core/Http/Router.php` | Registrasi rute, pencocokan parameter URL, pipeline middleware, & `route()` |
| [Controller.md](./Http/Controller.md) | `core/Http/Controller.php` | Base controller dengan helper `view()`, `json()`, `redirect()` |
| [FormRequest.md](./Http/FormRequest.md) | `core/Http/FormRequest.php` | Base class validasi input terstruktur sebelum masuk controller |
| [MiddlewareInterface.md](./Http/MiddlewareInterface.md) | `core/Http/MiddlewareInterface.php` | Kontrak interface `handle(Request $request, callable $next)` |
| [UploadedFile.md](./Http/UploadedFile.md) | `core/Http/UploadedFile.php` | Pembungkus `$_FILES` untuk validasi & penyimpanan file upload |

## 4. Storage, Validasi & View (`core/Storage/`, `core/Validation/`, `core/View/`)
| File Dokumentasi | Sumber Kode | Peran Utama |
| --- | --- | --- |
| [Storage.md](./Storage/Storage.md) | `core/Storage/Storage.php` | Facade manajemen disk (`public`, `local`, `logs`) |
| [Disk.md](./Storage/Disk.md) | `core/Storage/Disk.php` | Operasi file tingkat disk (`put`, `get`, `delete`, `url`, `putFile`) |
| [Validator.md](./Validation/Validator.md) | `core/Validation/Validator.php` | Mesin validasi rule input (`required`, `email`, `min`, `unique`, dll.) |
| [ValidationException.md](./Validation/ValidationException.md) | `core/Validation/ValidationException.php` | Exception khusus kegagalan validasi (HTTP 422) |
| [ViewEngine.md](./View/ViewEngine.md) | `core/View/ViewEngine.php` | Template engine PHP dengan layout, section/block, & escaping |
| [ViteAsset.md](./View/ViteAsset.md) | `core/View/ViteAsset.php` | Resolver aset Vite (mode dev HMR vs manifest build produksi) |
