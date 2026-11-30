<?php

declare(strict_types=1);

use App\Handlers\DocsHandler;
use App\Handlers\HomeHandler;
use App\Handlers\KioskController;
use App\Handlers\PaymentWebhookController;
use App\Handlers\Swagger\SwaggerController;
use Core\Http\Request;
use Core\Http\Response;
use Core\Http\Router;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Halaman Utama Bioskop
Router::get('/', [HomeHandler::class, 'index'])->name('home');

// Healthcheck JSON API (direferensikan oleh Swagger UI)
Router::get('/api/ping', function (Request $request) {
    return Response::json([
        'status'      => 'success',
        'service'     => 'Nexus Cinema Engine',
        'environment' => env('APP_ENV', 'local'),
        'timestamp'   => date('c'),
    ]);
})->name('api.ping');

// Rute Dokumentasi Teknis Sistem (SPA Viewer dengan Dukungan Mermaid & Markdown)
Router::get('/docs', [DocsHandler::class, 'index'])->name('docs.index');
Router::get('/docs/{slug}', [DocsHandler::class, 'index'])->name('docs.show');
Router::get('/api/docs/{slug}', [DocsHandler::class, 'apiGetDoc'])->name('api.docs.get');

// API Pelacakan & Checklist Interaktif Jobdesk Tim
Router::get('/api/docs-jobdesk/progress', [DocsHandler::class, 'apiGetJobdeskProgress'])->name('api.docs.jobdesk.progress');
Router::post('/api/docs-jobdesk/toggle', [DocsHandler::class, 'apiToggleJobdeskTask'])->name('api.docs.jobdesk.toggle');
Router::post('/api/docs-jobdesk/reset', [DocsHandler::class, 'apiResetJobdeskProgress'])->name('api.docs.jobdesk.reset');

// Rute Dokumentasi RESTful API Swagger UI & OpenAPI 3.0
Router::get('/swagger', [SwaggerController::class, 'index'])->name('swagger.index');
Router::get('/swagger/scalar', [SwaggerController::class, 'scalar'])->name('swagger.scalar');
Router::get('/swagger/openapi.json', [SwaggerController::class, 'spec'])->name('swagger.json');

// Webhook Notifikasi Midtrans Idempoten & Verifikasi SHA-512
Router::post('/api/payment/webhook', [PaymentWebhookController::class, 'handle'])->name('api.payment.webhook');
Router::post('/payment/webhook', [PaymentWebhookController::class, 'handle'])->name('payment.webhook');

// Kiosk Simulasi Scan & Cetak Tiket Bioskop (Publik: bukan admin, bukan user)
Router::get('/kiosk', [KioskController::class, 'index'])->name('kiosk.index');
Router::get('/kiosk/pdf', [KioskController::class, 'downloadPdf'])->name('kiosk.pdf');
Router::post('/api/kiosk/scan', [KioskController::class, 'scanAndClaim'])->name('api.kiosk.scan');

// =========================================================================
// MODULAR ROUTE SUB-MODULES (Auth, Customer, Admin, & Web UI Pages)
// =========================================================================
require __DIR__ . '/auth.php';
require __DIR__ . '/customer.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/pages.php';
