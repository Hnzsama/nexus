<?php

declare(strict_types=1);

namespace App\Handlers\Auth;

use App\Handlers\Controller;
use App\Models\Order;
use App\Models\User;
use Core\Http\Request;
use Core\Http\Response;

/**
 * Class AuthPageController
 *
 * Menyajikan halaman antarmuka web (HTML View) untuk alur autentikasi
 * dan manajemen profil pengguna dengan DaisyUI 5.
 */
class AuthPageController extends Controller
{
    /**
     * Tampilkan halaman Login.
     */
    public function showLogin(Request $request): Response
    {
        return $this->view('pages/auth/login', [
            'redirect' => (string) $request->query('redirect', '/'),
            'success'  => flash('success'),
            'error'    => flash('error'),
        ]);
    }

    /**
     * Tampilkan halaman Registrasi Customer.
     */
    public function showRegister(Request $request): Response
    {
        return $this->view('pages/auth/register', [
            'redirect' => (string) $request->query('redirect', '/'),
        ]);
    }

    /**
     * Tampilkan halaman Lupa Password.
     */
    public function showForgotPassword(Request $request): Response
    {
        return $this->view('pages/auth/forgot-password');
    }

    /**
     * Tampilkan halaman Reset Password.
     */
    public function showResetPassword(Request $request): Response
    {
        return $this->view('pages/auth/reset-password', [
            'email' => (string) $request->query('email', ''),
            'token' => (string) $request->query('token', ''),
        ]);
    }

    /**
     * Tampilkan halaman Profil Pengguna & Keamanan Akun.
     */
    public function showProfile(Request $request): Response
    {
        $userObj = $request->user();
        if (!$userObj || !isset($userObj->id)) {
            return $this->redirect(route('auth.login.form'));
        }

        $user = User::find($userObj->id);
        if (!$user) {
            return $this->redirect(route('auth.login.form'));
        }

        $totalOrders = Order::where('user_id', (int) $user->id)->count();
        $paidOrders = Order::where('user_id', (int) $user->id)
            ->where('status', '=', 'PAID')
            ->count();

        return $this->view('pages/profile/index', [
            'profile'     => $user->toSafeArray(),
            'totalOrders' => $totalOrders,
            'paidOrders'  => $paidOrders,
        ]);
    }
}
