<?php

declare(strict_types=1);

namespace App\Handlers\Admin;

use App\Handlers\Controller;
use App\Models\Cinema;
use App\Models\Movie;
use Core\Database\Connection;
use Core\Http\Request;
use Core\Http\Response;
use PDO;

/**
 * Class AdminPageController
 *
 * Menyajikan halaman dashboard Backoffice Administrator (/admin)
 * untuk mengelola bioskop, film, jadwal tayang, dan laporan transaksi.
 */
class AdminPageController extends Controller
{
    /**
     * Tampilkan halaman utama Admin Backoffice.
     */
    public function index(Request $request): Response
    {
        $pdo = Connection::getPdo();

        $cinemas = Cinema::all();
        $movies = Movie::orderBy('id', 'DESC')->get();

        $studios = $pdo->query("
            SELECT s.id, s.name, s.studio_type, s.capacity, c.id as cinema_id, c.name as cinema_name, c.code as cinema_code
            FROM studios s
            JOIN cinemas c ON c.id = s.cinema_id
            ORDER BY c.name ASC, s.name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $showtimes = $pdo->query("
            SELECT st.*, m.title as movie_title, s.name as studio_name, s.studio_type, c.name as cinema_name
            FROM showtimes st
            JOIN movies m ON m.id = st.movie_id
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            ORDER BY st.start_time DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $orders = $pdo->query("
            SELECT o.*, u.name as user_name, u.email as user_email,
                   m.title as movie_title, s.name as studio_name, c.name as cinema_name,
                   p.payment_type, p.transaction_status, p.settlement_time
            FROM orders o
            JOIN users u ON u.id = o.user_id
            JOIN showtimes st ON st.id = o.showtime_id
            JOIN movies m ON m.id = st.movie_id
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            LEFT JOIN payments p ON p.order_id = o.id
            ORDER BY o.created_at DESC
            LIMIT 100
        ")->fetchAll(PDO::FETCH_ASSOC);

        $totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'PAID'")->fetchColumn();

        return $this->view('pages/admin/index', [
            'cinemas'      => $cinemas,
            'studios'      => $studios,
            'movies'       => $movies,
            'showtimes'    => $showtimes,
            'orders'       => $orders,
            'totalRevenue' => $totalRevenue,
        ]);
    }
}
