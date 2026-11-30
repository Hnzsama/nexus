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
 * memvalidasi keaslian tiket/order, mencatat status CHECKED_IN, dan mencetak tiket fisik.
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

        $decrypted = TicketQrCryptoService::decryptAnyPayload($qrPayload);
        if ($decrypted === null) {
            return Response::json([
                'status'  => 'error',
                'message' => 'QR Code tidak valid, rusak, atau bukan e-tiket resmi Nexus Cinema.',
            ], 422);
        }

        $pdo = Connection::getPdo();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $nowExpr = $driver === 'sqlite' ? "datetime('now')" : "NOW()";

        $baseSelect = "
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
        ";

        if ($decrypted['type'] === 'order') {
            $stmt = $pdo->prepare($baseSelect . " WHERE o.order_number = ? ORDER BY s.row_label ASC, s.seat_number ASC");
            $stmt->execute([$decrypted['order_number']]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                return Response::json([
                    'status'  => 'error',
                    'message' => 'Order atau tiket tidak ditemukan di database sistem.',
                ], 404);
            }

            if (!TicketQrCryptoService::verifyOrderSignature(
                (string) $decrypted['order_number'],
                (string) $rows[0]['qr_token'],
                (string) $decrypted['sig']
            )) {
                return Response::json([
                    'status'  => 'error',
                    'message' => 'Signature QR Order tidak cocok atau telah dimodifikasi.',
                ], 422);
            }
        } else {
            $stmt = $pdo->prepare($baseSelect . " WHERE t.ticket_code = ? AND t.qr_token = ? LIMIT 1");
            $stmt->execute([$decrypted['tc'], $decrypted['qt']]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                return Response::json([
                    'status'  => 'error',
                    'message' => 'Tiket tidak ditemukan di database sistem.',
                ], 404);
            }
        }

        if (strtoupper((string) $rows[0]['order_status']) !== 'PAID') {
            return Response::json([
                'status'  => 'error',
                'message' => 'Order untuk tiket ini belum berstatus PAID.',
            ], 422);
        }

        $unclaimedIds = [];
        foreach ($rows as $row) {
            if (strtoupper((string) ($row['checkin_status'] ?? 'UNCLAIMED')) !== 'CHECKED_IN') {
                $unclaimedIds[] = (int) $row['ticket_id'];
            }
        }

        $alreadyPrinted = empty($unclaimedIds);
        $nowStr = date('Y-m-d H:i:s');

        if (!empty($unclaimedIds)) {
            $placeholders = implode(',', array_fill(0, count($unclaimedIds), '?'));
            $update = $pdo->prepare("
                UPDATE tickets
                SET checkin_status = 'CHECKED_IN', checked_in_at = {$nowExpr}
                WHERE id IN ({$placeholders})
            ");
            $update->execute($unclaimedIds);
        }

        $formattedTickets = [];
        foreach ($rows as $row) {
            $startTs = strtotime((string) $row['start_time']);
            $formattedTickets[] = [
                'ticket_code'      => (string) $row['ticket_code'],
                'order_number'     => (string) $row['order_number'],
                'movie_title'      => (string) $row['movie_title'],
                'age_rating'       => (string) ($row['age_rating'] ?? '13+'),
                'duration_minutes' => (int) ($row['duration_minutes'] ?? 120),
                'cinema_name'      => (string) $row['cinema_name'],
                'cinema_city'      => (string) $row['cinema_city'],
                'studio_name'      => (string) $row['studio_name'],
                'studio_type'      => (string) $row['studio_type'],
                'seat_code'        => (string) $row['row_label'] . (string) $row['seat_number'],
                'seat_type'        => (string) $row['seat_type'],
                'show_date'        => date('d M Y', $startTs),
                'show_time'        => date('H:i', $startTs) . ' WIB',
                'checkin_status'   => 'CHECKED_IN',
                'checked_in_at'    => !empty($row['checked_in_at']) ? (string) $row['checked_in_at'] : $nowStr,
                'qr_payload'       => TicketQrCryptoService::encryptTicketPayload(
                    (string) $row['ticket_code'],
                    (string) $row['qr_token'],
                    (int) $row['ticket_id']
                ),
            ];
        }

        $count = count($formattedTickets);

        return Response::json([
            'status'          => 'success',
            'already_printed' => $alreadyPrinted,
            'message'         => $alreadyPrinted
                ? "{$count} tiket pada order ini sudah pernah di-scan/cetak sebelumnya. Menampilkan pratinjau cetak ulang."
                : "{$count} tiket terverifikasi! Status CHECKED_IN dan siap dicetak ({$count} halaman tiket).",
            'tickets'         => $formattedTickets,
        ]);
    }
}
