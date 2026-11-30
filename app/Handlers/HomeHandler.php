<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Models\Cinema;
use App\Models\Movie;
use Core\Database\Connection;
use Core\Http\Request;
use Core\Http\Response;
use PDO;

/**
 * Class HomeHandler
 *
 * Handler halaman beranda utama Nexus Cinema.
 */
class HomeHandler extends Controller
{
    /**
     * Tampilkan halaman beranda utama bioskop dengan spotlight film,
     * filter cabang bioskop, jadwal tayang cepat, dan info pengalaman studio.
     */
    public function index(Request $request): Response
    {
        $pdo = Connection::getPdo();
        $selectedCinemaId = (int) $request->query('cinema_id', 0);

        $cinemas = Cinema::where('is_active', 1)->get();
        $movies = Movie::where('status', '=', 'NOW_PLAYING')
            ->orderBy('id', 'DESC')
            ->get();

        $stSql = "
            SELECT st.id, st.movie_id, st.start_time, st.base_price,
                   s.name as studio_name, s.studio_type,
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

        $showtimesByMovie = [];
        foreach ($allShowtimes as $st) {
            $showtimesByMovie[(int) $st['movie_id']][] = $st;
        }

        $studioRows = $pdo->query("SELECT cinema_id, COUNT(*) as cnt FROM studios GROUP BY cinema_id")->fetchAll(PDO::FETCH_ASSOC);
        $studioCountsByCinema = [];
        $totalStudios = 0;
        foreach ($studioRows as $row) {
            $cnt = (int) $row['cnt'];
            $studioCountsByCinema[(int) $row['cinema_id']] = $cnt;
            $totalStudios += $cnt;
        }

        return $this->view('pages/welcome', [
            'cinemas'              => $cinemas,
            'movies'               => $movies,
            'showtimesByMovie'     => $showtimesByMovie,
            'selectedCinemaId'     => $selectedCinemaId,
            'studioCountsByCinema' => $studioCountsByCinema,
            'studioCount'          => $totalStudios,
            'totalShowtimes'       => count($allShowtimes),
        ]);
    }
}
