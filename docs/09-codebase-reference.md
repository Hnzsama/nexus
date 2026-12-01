# Referensi Codebase Per File (Core, App & Konfigurasi)

Dokumen ini menjadi peta navigasi utama untuk mempelajari dan menjelaskan **setiap berkas kode** di dalam **Nexus Cinema** — mulai dari konfigurasi sistem, lapisan *Core Framework*, hingga lapisan *Application Logic*.

---

## Struktur Folder Dokumentasi

```text
docs/
├── 10-application-lifecycle.md  # Alur Utama & Lifecycle Aplikasi (Core, Bootstrap, Vite, Frontend, CLI)
├── bootstrap/               # Application Bootloader
│   ├── README.md
│   └── app.md               # bootstrap/app.php
├── config/                  # Konfigurasi, Bootstrap, Environment, Build & Dependencies
│   ├── README.md
│   ├── database.md          # config/database.php
│   ├── filesystems.md       # config/filesystems.php
│   ├── swagger.md           # config/swagger.php
│   ├── env.md               # .env.example
│   ├── bootstrap-app.md     # bootstrap/app.php
│   ├── public-index.md      # public/index.php
│   ├── vite-config.md       # vite.config.js
│   ├── composer.md          # composer.json
│   └── package.md           # package.json
├── core/                    # Custom PHP MVC Framework (24 file kode)
│   ├── README.md
│   ├── App.md / Env.md / helpers.md
│   ├── Database/            # Connection, Model, QueryBuilder, Migration, Migrator, Schema/*
│   ├── Http/                # Router, Route, Request, Response, Controller, FormRequest, UploadedFile, MiddlewareInterface
│   ├── Storage/             # Storage, Disk
│   ├── Validation/          # Validator, ValidationException
│   └── View/                # ViewEngine, ViteAsset
└── app/                     # Domain Bisnis Nexus Cinema (56 file kode)
    ├── README.md
    ├── Handlers/            # 24 Controller/Handler (Admin, Auth, Customer, Swagger, Home, Kiosk, Webhook, Profile, Docs)
    ├── Models/              # 15 Active Record Models (Cinema, Studio, Seat, Movie, Showtime, Order, Ticket, Payment, User, dll.)
    ├── Services/            # 5 Layanan Bisnis Inti (BookingService, MidtransService, OrderStateMachine, TicketQrCryptoService, TicketPdfService)
    ├── Middlewares/         # 6 Penjaga HTTP (Session, Csrf, Auth, Guest, Admin, Role)
    ├── Requests/            # 8 FormRequest Validasi
    └── OpenApi/             # OpenApiSpec & ApiEndpoints
```

---

## Pintu Masuk Cepat (Berdasarkan Topik Penjelasan)

1. **Konfigurasi, Bootstrap & Alur Aplikasi Berjalan**
   - Baca alur utuhnya di satu tempat: [10-application-lifecycle.md](./10-application-lifecycle.md) (`public/index.php` → `bootstrap/app.php` → `Core\App` & `Router` → `ViteAsset` & `app.js` → `nexus` CLI).
   - Mulai dari [docs/bootstrap/README.md](./bootstrap/README.md) → [docs/bootstrap/app.md](./bootstrap/app.md) & [docs/config/README.md](./config/README.md) → [public-index.md](./config/public-index.md).
   - Konfigurasi database, storage, dan env: [database.md](./config/database.md), [filesystems.md](./config/filesystems.md), [env.md](./config/env.md).
2. **Arsitektur Custom Framework (`core/`)**
   - Mulai dari [docs/core/README.md](./core/README.md).
   - Alur HTTP & Routing: [Router.md](./core/Http/Router.md), [Request.md](./core/Http/Request.md), [Response.md](./core/Http/Response.md).
   - Akses Database & ORM: [Connection.md](./core/Database/Connection.md), [QueryBuilder.md](./core/Database/QueryBuilder.md), [Model.md](./core/Database/Model.md).
3. **Logika Bisnis & Keamanan (`app/`)**
   - Mulai dari [docs/app/README.md](./app/README.md).
   - Alur Pemesanan Kursi & Pembayaran: [BookingService.md](./app/Services/BookingService.md), [MidtransService.md](./app/Services/MidtransService.md), [OrderStateMachine.md](./app/Services/OrderStateMachine.md).
   - Keamanan E-Tiket & Kiosk PDF: [TicketQrCryptoService.md](./app/Services/TicketQrCryptoService.md), [TicketPdfService.md](./app/Services/TicketPdfService.md), [KioskController.md](./app/Handlers/KioskController.md).
   - Penjelasan Seluruh Model & Controller: [Models/README.md](./app/Models/README.md) & [Handlers/README.md](./app/Handlers/README.md).
