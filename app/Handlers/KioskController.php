<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Services\TicketPdfService;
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
 * memvalidasi keaslian tiket/order, mencatat status CHECKED_IN, dan mencetak PDF tiket fisik.
 */
class KioskController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('pages/kiosk/scanner', [
            'scanApiUrl' => route('api.kiosk.scan'),
            'pdfBaseUrl' => route('kiosk.pdf'),
        ]);
    }

    public function scanAndClaim(Request $request): Response
    {
        $qrPayload = trim((string) $request->input('qr_payload', ''));
        $resolved = $this->resolveTicketsFromQr($qrPayload, true);
        if (isset($resolved['error'])) {
            return Response::json([
                'status'  => 'error',
                'message' => $resolved['error'],
            ], (int) $resolved['code']);
        }

        $tickets = $resolved['tickets'];
        $count = count($tickets);
        $alreadyPrinted = (bool) $resolved['already_printed'];

        return Response::json([
            'status'          => 'success',
            'already_printed' => $alreadyPrinted,
            'message'         => $alreadyPrinted
                ? "{$count} tiket pada order ini sudah pernah di-scan/cetak sebelumnya. Siap cetak ulang PDF."
                : "{$count} tiket terverifikasi! Status CHECKED_IN dan siap cetak PDF ({$count} halaman).",
            'pdf_url'         => route('kiosk.pdf') . '?qr=' . rawurlencode($qrPayload),
            'tickets'         => $tickets,
        ]);
    }

    /**
     * Generate & stream PDF tiket fisik langsung dari backend (80x125mm, 1 tiket = 1 halaman).
     */
    public function downloadPdf(Request $request): Response
    {
        $qrPayload = trim((string) $request->query('qr', ''));
        $resolved = $this->resolveTicketsFromQr($qrPayload, false);
        if (isset($resolved['error'])) {
            return Response::html(
                '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:24px;"><h3>Gagal Mencetak Tiket PDF</h3><p>'
                . htmlspecialchars($resolved['error'], ENT_QUOTES, 'UTF-8')
                . '</p></body></html>',
                (int) $resolved['code']
            );
        }

        $pdfBinary = (new TicketPdfService())->generateTicketsPdf($resolved['tickets']);
        $orderNo = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($resolved['tickets'][0]['order_number'] ?? 'tiket'));

        return Response::make($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Tiket-' . $orderNo . '.pdf"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Dekripsi QR, ambil seluruh tiket terkait, dan opsional update status menjadi CHECKED_IN.
     *
     * @return array{tickets?: array<int, array<string, mixed>>, already_printed?: bool, error?: string, code?: int}
     */
    private function resolveTicketsFromQr(string $qrPayload, bool $markCheckedIn): array
    {
        if ($qrPayload === '') {
            return ['error' => 'Payload QR kosong. Arahkan QR e-tiket ke kamera.', 'code' => 422];
        }

        $decrypted = TicketQrCryptoService::decryptAnyPayload($qrPayload);
        if ($decrypted === null) {
            return ['error' => 'QR Code tidak valid, rusak, atau bukan e-tiket resmi Nexus Cinema.', 'code' => 422];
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
                return ['error' => 'Order atau tiket tidak ditemukan di database sistem.', 'code' => 404];
            }

            if (!TicketQrCryptoService::verifyOrderSignature(
                (string) $decrypted['order_number'],
                (string) $rows[0]['qr_token'],
                (string) $decrypted['sig']
            )) {
                return ['error' => 'Signature QR Order tidak cocok atau telah dimodifikasi.', 'code' => 422];
            }
        } else {
            $stmt = $pdo->prepare($baseSelect . " WHERE t.ticket_code = ? AND t.qr_token = ? LIMIT 1");
            $stmt->execute([$decrypted['tc'], $decrypted['qt']]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                return ['error' => 'Tiket tidak ditemukan di database sistem.', 'code' => 404];
            }
        }

        if (strtoupper((string) $rows[0]['order_status']) !== 'PAID') {
            return ['error' => 'Order untuk tiket ini belum berstatus PAID.', 'code' => 422];
        }

        $unclaimedIds = [];
        foreach ($rows as $row) {
            if (strtoupper((string) ($row['checkin_status'] ?? 'UNCLAIMED')) !== 'CHECKED_IN') {
                $unclaimedIds[] = (int) $row['ticket_id'];
            }
        }

        $alreadyPrinted = empty($unclaimedIds);
        $nowStr = date('Y-m-d H:i:s');

        if ($markCheckedIn && !empty($unclaimedIds)) {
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

        return [
            'tickets'         => $formattedTickets,
            'already_printed' => $alreadyPrinted,
        ];
    }
}
