<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Services\TicketQrCryptoService;
use Core\Database\Connection;
use Core\Http\Controller;
use Core\Http\Request;
use Core\Http\Response;
use PDO;

/**
 * Class KioskController
 *
 * Halaman simulasi Kiosk Self-Service Bioskop (bukan admin / bukan customer login).
 * Menggunakan kamera perangkat untuk memindai QR terenkripsi pada e-tiket digital,
 * memvalidasi keaslian tiket, mencatat status CHECKED_IN, dan mencetak tiket fisik.
 */
class KioskController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('pages/kiosk/scanner', [
            'scanApiUrl' => route('api.kiosk.scan'),
        ]);
    }

    public function scanAndClaim(Request $request): Response
    {
        $qrPayload = trim((string) $request->input('qr_payload', ''));
        if ($qrPayload === '') {
            return Response::json([
                'status'  => 'error',
                'message' => 'Payload QR kosong. Arahkan QR e-tiket ke kamera.',
            ], 422);
        }

        $decrypted = TicketQrCryptoService::decryptTicketPayload($qrPayload);
        if ($decrypted === null) {
            return Response::json([
                'status'  => 'error',
                'message' => 'QR Code tidak valid, rusak, atau bukan e-tiket resmi Nexus Cinema.',
            ], 422);
        }

        $pdo = Connection::getPdo();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $nowExpr = $driver === 'sqlite' ? "datetime('now')" : "NOW()";

        $stmt = $pdo->prepare("
            SELECT
                t.id AS ticket_id,
                t.ticket_code,
                t.qr_token,
                t.checkin_status,
                t.checked_in_at,
                o.order_number,
                o.status AS order_status,
                s.row_label,
                s.seat_number,
                s.seat_type,
                st.start_time,
                m.title AS movie_title,
                m.age_rating,
                m.duration_minutes,
                stud.name AS studio_name,
                stud.studio_type,
                c.name AS cinema_name,
                c.city AS cinema_city
            FROM tickets t
            JOIN order_items oi ON oi.id = t.order_item_id
            JOIN orders o ON o.id = oi.order_id
            JOIN seats s ON s.id = oi.seat_id
            JOIN showtimes st ON st.id = o.showtime_id
            JOIN movies m ON m.id = st.movie_id
            JOIN studios stud ON stud.id = st.studio_id
            JOIN cinemas c ON c.id = stud.cinema_id
            WHERE t.ticket_code = ? AND t.qr_token = ?
            LIMIT 1
        ");
        $stmt->execute([$decrypted['tc'], $decrypted['qt']]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Tiket tidak ditemukan di database sistem.',
            ], 404);
        }

        if (strtoupper((string) $ticket['order_status']) !== 'PAID') {
            return Response::json([
                'status'  => 'error',
                'message' => 'Order untuk tiket ini belum berstatus PAID.',
            ], 422);
        }

        $prevStatus = strtoupper((string) ($ticket['checkin_status'] ?? 'UNCLAIMED'));
        $alreadyPrinted = ($prevStatus === 'CHECKED_IN');
        $checkedInAt = (string) ($ticket['checked_in_at'] ?? '');

        if (!$alreadyPrinted) {
            $update = $pdo->prepare("
                UPDATE tickets
                SET checkin_status = 'CHECKED_IN', checked_in_at = {$nowExpr}
                WHERE id = ?
            ");
            $update->execute([(int) $ticket['ticket_id']]);
            $checkedInAt = date('Y-m-d H:i:s');
        }

        $startTs = strtotime((string) $ticket['start_time']);

        return Response::json([
            'status'          => 'success',
            'already_printed' => $alreadyPrinted,
            'message'         => $alreadyPrinted
                ? 'Tiket sudah pernah di-scan/cetak sebelumnya. Menampilkan ulang pratinjau cetak.'
                : 'Tiket terverifikasi! Status berubah menjadi CHECKED_IN dan siap dicetak.',
            'ticket'          => [
                'ticket_code'      => (string) $ticket['ticket_code'],
                'order_number'     => (string) $ticket['order_number'],
                'movie_title'      => (string) $ticket['movie_title'],
                'age_rating'       => (string) ($ticket['age_rating'] ?? '13+'),
                'duration_minutes' => (int) ($ticket['duration_minutes'] ?? 120),
                'cinema_name'      => (string) $ticket['cinema_name'],
                'cinema_city'      => (string) $ticket['cinema_city'],
                'studio_name'      => (string) $ticket['studio_name'],
                'studio_type'      => (string) $ticket['studio_type'],
                'seat_code'        => (string) $ticket['row_label'] . (string) $ticket['seat_number'],
                'seat_type'        => (string) $ticket['seat_type'],
                'show_date'        => date('d M Y', $startTs),
                'show_time'        => date('H:i', $startTs) . ' WIB',
                'checkin_status'   => 'CHECKED_IN',
                'checked_in_at'    => $checkedInAt,
                'qr_payload'       => $qrPayload,
            ],
        ]);
    }
}
