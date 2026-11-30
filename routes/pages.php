<?php

declare(strict_types=1);

use App\Handlers\Admin\AdminPageController;
use App\Handlers\Auth\AuthPageController;
use App\Handlers\Customer\CinemaPageController;
use App\Middlewares\AdminMiddleware;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;
use Core\Http\Router;

/*
|--------------------------------------------------------------------------
| Web UI Pages Routes (Auth, Profile, Cinema Catalog, Seat Map, E-Tickets)
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. AUTHENTICATION & USER PROFILE PAGES
// =========================================================================
Router::get('/login', [AuthPageController::class, 'showLogin'])
    ->middleware(GuestMiddleware::class)
    ->name('auth.login.form');

Router::get('/register', [AuthPageController::class, 'showRegister'])
    ->middleware(GuestMiddleware::class)
    ->name('auth.register.form');

Router::get('/forgot-password', [AuthPageController::class, 'showForgotPassword'])
    ->middleware(GuestMiddleware::class)
    ->name('auth.forgot-password.form');

Router::get('/reset-password', [AuthPageController::class, 'showResetPassword'])
    ->middleware(GuestMiddleware::class)
    ->name('auth.reset-password.form');

Router::get('/profile', [AuthPageController::class, 'showProfile'])
    ->middleware(AuthMiddleware::class)
    ->name('profile.index');

// =========================================================================
// 2. CUSTOMER CINEMA CATALOG, INTERACTIVE SEAT MAP & E-TICKETS
// =========================================================================
Router::get('/movies', [CinemaPageController::class, 'movies'])
    ->name('cinema.movies');

Router::get('/movies/{slug}', [CinemaPageController::class, 'movieDetail'])
    ->name('cinema.movie.detail');

Router::get('/showtimes/{id}/seats', [CinemaPageController::class, 'seats'])
    ->name('cinema.seats')
    ->middleware(AuthMiddleware::class);

Router::get('/orders/{orderNumber}', [CinemaPageController::class, 'orderDetail'])
    ->name('cinema.order.detail');

Router::post('/orders/{orderNumber}/simulate-payment', [CinemaPageController::class, 'simulateMockPayment'])
    ->middleware(AuthMiddleware::class)
    ->name('cinema.order.simulate');

Router::get('/tickets', [CinemaPageController::class, 'myTickets'])
    ->middleware(AuthMiddleware::class)
    ->name('cinema.tickets');

// =========================================================================
// 3. ADMIN BACKOFFICE DASHBOARD (Dilindungi AuthMiddleware & AdminMiddleware)
// =========================================================================
Router::get('/admin', [AdminPageController::class, 'index'])
    ->middleware(AuthMiddleware::class)
    ->middleware(AdminMiddleware::class)
    ->name('admin.dashboard');

Router::get('/admin/orders', [AdminPageController::class, 'orders'])
    ->middleware(AuthMiddleware::class)
    ->middleware(AdminMiddleware::class)
    ->name('admin.orders');

Router::get('/admin/movies', [AdminPageController::class, 'movies'])
    ->middleware(AuthMiddleware::class)
    ->middleware(AdminMiddleware::class)
    ->name('admin.movies');

Router::get('/admin/showtimes', [AdminPageController::class, 'showtimes'])
    ->middleware(AuthMiddleware::class)
    ->middleware(AdminMiddleware::class)
    ->name('admin.showtimes');

Router::get('/admin/cinemas', [AdminPageController::class, 'cinemas'])
    ->middleware(AuthMiddleware::class)
    ->middleware(AdminMiddleware::class)
    ->name('admin.cinemas');

Router::get('/admin/studios', [AdminPageController::class, 'studios'])
    ->middleware(AuthMiddleware::class)
    ->middleware(AdminMiddleware::class)
    ->name('admin.studios');

Router::get('/admin/users', [AdminPageController::class, 'users'])
    ->middleware(AuthMiddleware::class)
    ->middleware(AdminMiddleware::class)
    ->name('admin.users');
