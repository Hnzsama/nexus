<?php

declare(strict_types=1);

namespace App\Handlers\Customer;

use App\Handlers\Controller;
use App\Models\Cinema;
use App\Models\Movie;
use App\Services\BookingService;
use App\Services\MidtransService;
use App\Services\OrderStateMachine;
use Core\Database\Connection;
use Core\Http\Request;
use Core\Http\Response;
use PDO;
use Throwable;

/**
 * Class CinemaPageController
 *
 * Menyajikan halaman antarmuka pelanggan (Katalog Film, Detail Jadwal,
 * Denah Kursi Interaktif, Detail Order & Luxury Digital E-Ticket).
 */
class CinemaPageController extends Controller
{
    private BookingService $bookingService;
    private MidtransService $midtransService;

    public function __construct()
    {
        $this->bookingService = new BookingService();
        $this->midtransService = new MidtransService();
    }

    /**
     * Tampilkan halaman Katalog Film Sedang Tayang beserta pilihan bioskop dan jam tayang.
     */
    public function movies(Request $request): Response
    {
        $pdo = Connection::getPdo();
        $selectedCinemaId = (int) $request->query('cinema_id', 0);
        $searchQuery = trim((string) $request->query('q', ''));

        $cinemas = Cinema::where('is_active', 1)->get();
        $movies = Movie::where('status', '=', 'NOW_PLAYING')
            ->orderBy('id', 'DESC')
            ->get();

        // Filter film berdasarkan pencarian judul jika ada
        $movieList = [];
        foreach ($movies as $movie) {
            if ($searchQuery !== '' && !str_contains(strtolower((string) $movie->title), strtolower($searchQuery))) {
                continue;
            }
            $movieList[] = $movie;
        }

        // Ambil seluruh showtime aktif beserta info studio & bioskop
        $stSql = "
            SELECT st.id, st.movie_id, st.start_time, st.end_time, st.base_price, st.status,
                   s.name as studio_name, s.studio_type, s.capacity,
                   c.id as cinema_id, c.name as cinema_name, c.city, c.code as cinema_code
            FROM showtimes st
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            WHERE st.status = 'ACTIVE'
        ";
        $params = [];
        if ($selectedCinemaId > 0) {
            $stSql .= " AND c.id = ?";
            $params[] = $selectedCinemaId;
        }
        $stSql .= " ORDER BY st.start_time ASC";

        $stmt = $pdo->prepare($stSql);
        $stmt->execute($params);
        $allShowtimes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $availabilityMap = $this->getSeatAvailabilityByShowtime($pdo, array_column($allShowtimes, 'id'));

        $showtimesByMovie = [];
        foreach ($allShowtimes as $st) {
            $stId = (int) $st['id'];
            $cap = (int) ($st['capacity'] ?? 98);
            $st['available_seats'] = max(0, $cap - ($availabilityMap[$stId] ?? 0));
            $showtimesByMovie[(int) $st['movie_id']][] = $st;
        }

        return $this->view('pages/cinema/movies', [
            'cinemas'          => $cinemas,
            'movies'           => $movieList,
            'showtimesByMovie' => $showtimesByMovie,
            'selectedCinemaId' => $selectedCinemaId,
            'searchQuery'      => $searchQuery,
        ]);
    }

    /**
     * Tampilkan halaman Detail Film & Daftar Jadwal Tayang per Bioskop.
     */
    public function movieDetail(Request $request, string $slug): Response
    {
        $movie = Movie::where('slug', '=', $slug)->first();
        if (!$movie) {
            set_flash('error', "Film '{$slug}' tidak ditemukan.");
            return $this->redirect(route('cinema.movies'));
        }

        $pdo = Connection::getPdo();
        $stmt = $pdo->prepare("
            SELECT st.id, st.start_time, st.end_time, st.base_price, st.status,
                   s.name as studio_name, s.studio_type, s.capacity,
                   c.id as cinema_id, c.name as cinema_name, c.city, c.code as cinema_code, c.address as cinema_address
            FROM showtimes st
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            WHERE st.movie_id = ? AND st.status = 'ACTIVE'
            ORDER BY c.name ASC, st.start_time ASC
        ");
        $stmt->execute([$movie->id]);
        $showtimes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $availabilityMap = $this->getSeatAvailabilityByShowtime($pdo, array_column($showtimes, 'id'));

        // Kelompokkan jadwal berdasarkan nama bioskop
        $groupedShowtimes = [];
        foreach ($showtimes as $st) {
            $stId = (int) $st['id'];
            $cap = (int) ($st['capacity'] ?? 98);
            $st['available_seats'] = max(0, $cap - ($availabilityMap[$stId] ?? 0));

            $cinemaKey = (string) $st['cinema_id'];
            if (!isset($groupedShowtimes[$cinemaKey])) {
                $groupedShowtimes[$cinemaKey] = [
                    'cinema_name'    => $st['cinema_name'],
                    'cinema_code'    => $st['cinema_code'],
                    'city'           => $st['city'],
                    'cinema_address' => $st['cinema_address'],
                    'slots'          => [],
                ];
            }
            $groupedShowtimes[$cinemaKey]['slots'][] = $st;
        }

        return $this->view('pages/cinema/movie-detail', [
            'movie'            => $movie,
            'groupedShowtimes' => $groupedShowtimes,
            'totalSlots'       => count($showtimes),
        ]);
    }

    /**
     * Hitung jumlah kursi terpakai (PAID + HELD aktif) per showtime_id.
     *
     * @param array<int, int|string> $showtimeIds
     * @return array<int, int>
     */
    private function getSeatAvailabilityByShowtime(PDO $pdo, array $showtimeIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $showtimeIds)));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $nowExpr = $driver === 'sqlite' ? "datetime('now')" : "NOW()";

        $counts = [];

        $paidStmt = $pdo->prepare("
            SELECT o.showtime_id, COUNT(oi.id) as cnt
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE o.showtime_id IN ({$placeholders}) AND o.status = 'PAID'
            GROUP BY o.showtime_id
        ");
        $paidStmt->execute($ids);
        foreach ($paidStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(int) $row['showtime_id']] = ($counts[(int) $row['showtime_id']] ?? 0) + (int) $row['cnt'];
        }

        $holdStmt = $pdo->prepare("
            SELECT showtime_id, COUNT(id) as cnt
            FROM seat_holds
            WHERE showtime_id IN ({$placeholders}) AND status = 'HELD' AND expires_at > {$nowExpr}
            GROUP BY showtime_id
        ");
        $holdStmt->execute($ids);
        foreach ($holdStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(int) $row['showtime_id']] = ($counts[(int) $row['showtime_id']] ?? 0) + (int) $row['cnt'];
        }

        return $counts;
    }

    /**
     * Tampilkan halaman Denah Kursi Interaktif (Interactive Seating Grid) & Custom Midtrans Payment UI.
     */
    public function seats(Request $request, string $id): Response
    {
        $showtimeId = (int) $id;
        $user = $request->user();
        $userId = $user && isset($user->id) ? (int) $user->id : null;

        try {
            $layout = $this->bookingService->getShowtimeSeatLayout($showtimeId, $userId);
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            return $this->redirect(route('cinema.movies'));
        }

        // Ambil order UNPAID aktif milik user pada showtime ini (jika user refresh halaman)
        $activeUnpaidBooking = null;
        if ($userId !== null) {
            $pdo = Connection::getPdo();
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $nowExpr = $driver === 'sqlite' ? "datetime('now')" : "NOW()";
            $activeStmt = $pdo->prepare("
                SELECT o.order_number, o.total_amount, o.expires_at, p.raw_response_json
                FROM orders o
                LEFT JOIN payments p ON p.order_id = o.id
                WHERE o.user_id = ? AND o.showtime_id = ? AND o.status = 'UNPAID' AND o.expires_at > {$nowExpr}
                ORDER BY o.id DESC
                LIMIT 1
            ");
            $activeStmt->execute([$userId, $showtimeId]);
            $activeRow = $activeStmt->fetch(PDO::FETCH_ASSOC);
            if ($activeRow) {
                $meta = json_decode((string) ($activeRow['raw_response_json'] ?? ''), true) ?: [];
                $activeUnpaidBooking = [
                    'order_number'        => (string) $activeRow['order_number'],
                    'payment_method'      => (string) ($meta['channel'] ?? 'qris'),
                    'subtotal'            => (float) ($meta['subtotal'] ?? $activeRow['total_amount']),
                    'admin_fee'           => (float) ($meta['admin_fee'] ?? 0),
                    'total_amount'        => (float) $activeRow['total_amount'],
                    'expires_at'          => (string) $activeRow['expires_at'],
                    'payment_instruction' => [
                        'channel'     => $meta['channel'] ?? 'qris',
                        'qr_string'   => $meta['qr_string'] ?? null,
                        'qr_url'      => $meta['qr_url'] ?? null,
                        'va_number'   => $meta['va_number'] ?? null,
                        'bank'        => $meta['bank'] ?? null,
                        'expiry_time' => $meta['expiry_time'] ?? null,
                    ],
                ];
            }
        }

        return $this->view('pages/cinema/seats', [
            'layout'              => $layout,
            'isMockMidtrans'      => $this->midtransService->isMockMode(),
            'activeUnpaidBooking' => $activeUnpaidBooking,
            'currentUser'         => $user,
        ]);
    }

    /**
     * Tampilkan halaman Detail Order & Luxury Digital E-Ticket View.
     */
    public function orderDetail(Request $request, string $orderNumber): Response
    {
        // Sinkronkan order kedaluwarsa sebelum menampilkan detail
        $this->bookingService->cleanupExpiredHolds();

        $pdo = Connection::getPdo();

        $orderStmt = $pdo->prepare("
            SELECT o.*, st.start_time, st.end_time, st.base_price,
                   m.title as movie_title, m.slug as movie_slug, m.poster_url, m.age_rating, m.duration_minutes,
                   s.name as studio_name, s.studio_type,
                   c.name as cinema_name, c.city, c.code as cinema_code, c.address as cinema_address
            FROM orders o
            JOIN showtimes st ON st.id = o.showtime_id
            JOIN movies m ON m.id = st.movie_id
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            WHERE o.order_number = ?
        ");
        $orderStmt->execute([$orderNumber]);
        $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            set_flash('error', "Order dengan nomor '{$orderNumber}' tidak ditemukan.");
            return $this->redirect(route('cinema.movies'));
        }

        $payStmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ?");
        $payStmt->execute([$order['id']]);
        $payment = $payStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $ticketsStmt = $pdo->prepare("
            SELECT t.*, s.row_label, s.seat_number, s.seat_type, oi.price as seat_price
            FROM tickets t
            JOIN order_items oi ON oi.id = t.order_item_id
            JOIN seats s ON s.id = oi.seat_id
            WHERE oi.order_id = ?
            ORDER BY s.row_label ASC, s.seat_number ASC
        ");
        $ticketsStmt->execute([$order['id']]);
        $tickets = $ticketsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Ambil kursi terpilih jika order masih UNPAID / EXPIRED / CANCELLED
        $itemsStmt = $pdo->prepare("
            SELECT oi.price, s.row_label, s.seat_number, s.seat_type
            FROM order_items oi
            JOIN seats s ON s.id = oi.seat_id
            WHERE oi.order_id = ?
            ORDER BY s.row_label ASC, s.seat_number ASC
        ");
        $itemsStmt->execute([$order['id']]);
        $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $paymentMeta = json_decode((string) ($payment['raw_response_json'] ?? ''), true);
        if (!is_array($paymentMeta)) {
            $paymentMeta = [];
        }

        return $this->view('pages/cinema/order-detail', [
            'order'          => $order,
            'payment'        => $payment,
            'paymentMeta'    => $paymentMeta,
            'tickets'        => $tickets,
            'orderItems'     => $orderItems,
            'isMockMidtrans' => $this->midtransService->isMockMode(),
            'justPaid'       => $request->query('paid') === '1',
        ]);
    }

    /**
     * Simulasi Callback Pembayaran Sandbox Lokal (khusus mode MOCK-SNAP-* tanpa Midtrans Server Key asli).
     */
    public function simulateMockPayment(Request $request, string $orderNumber): Response
    {
        $serverKey = (string) env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-TESTKEY123456');
        $isMockServer = $serverKey === '' || str_starts_with($serverKey, 'SB-Mid-server-TESTKEY');

        if (!$isMockServer) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Simulasi sandbox hanya tersedia pada mode development/mock Midtrans.',
            ], 403);
        }

        $user = $request->user();
        if (!$user || !isset($user->id)) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        $pdo = Connection::getPdo();
        $stmt = $pdo->prepare("
            SELECT o.id, o.user_id, o.total_amount, p.snap_token
            FROM orders o
            LEFT JOIN payments p ON p.order_id = o.id
            WHERE o.order_number = ?
        ");
        $stmt->execute([$orderNumber]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return Response::json(['status' => 'error', 'message' => 'Order tidak ditemukan.'], 404);
        }

        if ((int) $order['user_id'] !== (int) $user->id) {
            return Response::json(['status' => 'error', 'message' => 'Akses ditolak untuk order ini.'], 403);
        }

        $txStatus = (string) $request->input('transaction_status', 'settlement');
        if (!in_array($txStatus, ['settlement', 'pending', 'expire', 'cancel'], true)) {
            $txStatus = 'settlement';
        }

        $payload = [
            'order_id'           => $orderNumber,
            'status_code'        => $txStatus === 'settlement' ? '200' : ($txStatus === 'pending' ? '201' : '202'),
            'gross_amount'       => number_format((float) $order['total_amount'], 2, '.', ''),
            'transaction_status' => $txStatus,
            'fraud_status'       => 'accept',
            'payment_type'       => (string) $request->input('payment_type', 'qris'),
            'transaction_id'     => 'MOCK-TX-' . strtoupper(bin2hex(random_bytes(6))),
            'settlement_time'    => date('Y-m-d H:i:s'),
        ];

        $stateMachine = new OrderStateMachine();
        $result = $stateMachine->processMidtransNotification(
            $orderNumber,
            $txStatus,
            'accept',
            $payload,
            $request->ip()
        );

        return Response::json($result, 200);
    }

    /**
     * Tampilkan halaman Daftar E-Tiket Digital Saya (Authenticated Customer).
     */
    public function myTickets(Request $request): Response
    {
        $user = $request->user();
        if (!$user || !isset($user->id)) {
            return $this->redirect(route('auth.login.form'));
        }

        $userId = (int) $user->id;
        // Sinkronkan order kedaluwarsa agar tidak tetap tampil sebagai Menunggu Pembayaran
        $this->bookingService->cleanupExpiredHolds();

        $pdo = Connection::getPdo();

        $stmt = $pdo->prepare("
            SELECT t.id as ticket_id, t.ticket_code, t.qr_token, t.checkin_status, t.checked_in_at,
                   o.order_number, o.total_amount, o.created_at as order_date, o.paid_at,
                   m.title as movie_title, m.slug as movie_slug, m.poster_url, m.age_rating, m.duration_minutes,
                   s.name as studio_name, s.studio_type,
                   c.name as cinema_name, c.city as cinema_city, c.code as cinema_code,
                   st.start_time, st.end_time,
                   st_seat.row_label, st_seat.seat_number, st_seat.seat_type
            FROM tickets t
            JOIN order_items oi ON oi.id = t.order_item_id
            JOIN orders o ON o.id = oi.order_id
            JOIN showtimes st ON st.id = o.showtime_id
            JOIN movies m ON m.id = st.movie_id
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            JOIN seats st_seat ON st_seat.id = oi.seat_id
            WHERE o.user_id = ? AND o.status = 'PAID'
            ORDER BY st.start_time DESC, st_seat.row_label ASC, st_seat.seat_number ASC
        ");
        $stmt->execute([$userId]);
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ambil juga order yang masih UNPAID / belum kedaluwarsa milik user
        $pendingStmt = $pdo->prepare("
            SELECT o.order_number, o.total_seats, o.total_amount, o.status, o.expires_at,
                   m.title as movie_title, s.name as studio_name, c.name as cinema_name, st.start_time
            FROM orders o
            JOIN showtimes st ON st.id = o.showtime_id
            JOIN movies m ON m.id = st.movie_id
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            WHERE o.user_id = ? AND o.status = 'UNPAID'
            ORDER BY o.created_at DESC
            LIMIT 5
        ");
        $pendingStmt->execute([$userId]);
        $pendingOrders = $pendingStmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('pages/cinema/tickets', [
            'tickets'       => $tickets,
            'pendingOrders' => $pendingOrders,
        ]);
    }
}
