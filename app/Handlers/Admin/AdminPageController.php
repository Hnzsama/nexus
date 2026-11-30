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
 * Menyajikan halaman dashboard Backoffice Administrator (/admin/*)
 * dengan layout sidebar terpisah untuk Overview, Transaksi, Film, Jadwal, dan Bioskop.
 */
class AdminPageController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->renderSection('overview');
    }

    public function orders(Request $request): Response
    {
        return $this->renderSection('orders');
    }

    public function movies(Request $request): Response
    {
        return $this->renderSection('movies');
    }

    public function showtimes(Request $request): Response
    {
        return $this->renderSection('showtimes');
    }

    public function cinemas(Request $request): Response
    {
        return $this->renderSection('cinemas');
    }

    public function studios(Request $request): Response
    {
        return $this->renderSection('studios');
    }

    public function users(Request $request): Response
    {
        return $this->renderSection('users');
    }

    private function renderSection(string $activeSection): Response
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

        $users = $pdo->query("
            SELECT u.id, u.name, u.email, u.role, u.role_id, u.phone,
                   u.email_verified_at, u.created_at, u.updated_at,
                   COUNT(o.id) AS total_orders
            FROM users u
            LEFT JOIN orders o ON o.user_id = u.id
            GROUP BY u.id
            ORDER BY u.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $totalRevenue   = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'PAID'")->fetchColumn();
        $paidCount      = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'PAID'")->fetchColumn();
        $unpaidCount    = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'UNPAID'")->fetchColumn();
        $expiredCount   = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('EXPIRED', 'CANCELLED')")->fetchColumn();
        $ticketsCount   = (int) $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
        $checkedInCount = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE checkin_status = 'CHECKED_IN'")->fetchColumn();

        $topMovies = $pdo->query("
            SELECT m.title, COUNT(o.id) AS paid_orders, COALESCE(SUM(o.total_seats), 0) AS seats_sold, COALESCE(SUM(o.total_amount), 0) AS revenue
            FROM orders o
            JOIN showtimes st ON st.id = o.showtime_id
            JOIN movies m ON m.id = st.movie_id
            WHERE o.status = 'PAID'
            GROUP BY m.id, m.title
            ORDER BY revenue DESC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        $cinemaStats = $pdo->query("
            SELECT c.name, c.city, c.code,
                   COUNT(DISTINCT s.id) AS studio_count,
                   COALESCE(SUM(CASE WHEN o.status = 'PAID' THEN o.total_seats ELSE 0 END), 0) AS seats_sold,
                   COALESCE(SUM(CASE WHEN o.status = 'PAID' THEN o.total_amount ELSE 0 END), 0) AS revenue
            FROM cinemas c
            LEFT JOIN studios s ON s.cinema_id = c.id
            LEFT JOIN showtimes st ON st.studio_id = s.id
            LEFT JOIN orders o ON o.showtime_id = st.id
            GROUP BY c.id, c.name, c.city, c.code
            ORDER BY revenue DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('pages/admin/index', [
            'activeSection'  => $activeSection,
            'cinemas'        => $cinemas,
            'studios'        => $studios,
            'movies'         => $movies,
            'showtimes'      => $showtimes,
            'orders'         => $orders,
            'users'          => $users,
            'totalRevenue'   => $totalRevenue,
            'paidCount'      => $paidCount,
            'unpaidCount'    => $unpaidCount,
            'expiredCount'   => $expiredCount,
            'ticketsCount'   => $ticketsCount,
            'checkedInCount' => $checkedInCount,
            'topMovies'      => $topMovies,
            'cinemaStats'    => $cinemaStats,
        ]);
    }
}
