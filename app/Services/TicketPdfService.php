<?php

declare(strict_types=1);

namespace App\Services;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Class TicketPdfService
 *
 * Menghasilkan file PDF tiket bioskop ukuran presisi thermal 80mm x 145mm
 * (1 tiket = 1 halaman penuh, tanpa header/timestamp/URL browser).
 */
class TicketPdfService
{
    /**
     * Generate binary PDF untuk daftar tiket bioskop.
     *
     * @param array<int, array<string, mixed>> $tickets
     */
    public function generateTicketsPdf(array $tickets): string
    {
        $qrOptions = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale'           => 5,
            'imageBase64'     => true,
        ]);
        $qrGenerator = new QRCode($qrOptions);

        $total = count($tickets);
        $pagesHtml = '';

        foreach ($tickets as $idx => $ticket) {
            $isLast = ($idx === $total - 1);
            $qrDataUri = $qrGenerator->render((string) ($ticket['qr_payload'] ?? $ticket['ticket_code'] ?? ''));

            $cinemaName = htmlspecialchars((string) ($ticket['cinema_name'] ?? 'Nexus Cinema'), ENT_QUOTES, 'UTF-8');
            $cinemaCity = htmlspecialchars((string) ($ticket['cinema_city'] ?? ''), ENT_QUOTES, 'UTF-8');
            $studioType = htmlspecialchars((string) ($ticket['studio_type'] ?? 'STANDARD'), ENT_QUOTES, 'UTF-8');
            $movieTitle = htmlspecialchars((string) ($ticket['movie_title'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $ageRating  = htmlspecialchars((string) ($ticket['age_rating'] ?? '13+'), ENT_QUOTES, 'UTF-8');
            $duration   = (int) ($ticket['duration_minutes'] ?? 120);
            $showDate   = htmlspecialchars((string) ($ticket['show_date'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $showTime   = htmlspecialchars((string) ($ticket['show_time'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $seatCode   = htmlspecialchars((string) ($ticket['seat_code'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $studioName = htmlspecialchars((string) ($ticket['studio_name'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $seatType   = htmlspecialchars((string) ($ticket['seat_type'] ?? 'REGULAR'), ENT_QUOTES, 'UTF-8');
            $ticketCode = htmlspecialchars((string) ($ticket['ticket_code'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $orderNo    = htmlspecialchars((string) ($ticket['order_number'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $status     = htmlspecialchars((string) ($ticket['checkin_status'] ?? 'CHECKED_IN'), ENT_QUOTES, 'UTF-8');
            $pageNum    = $idx + 1;

            $breakStyle = $isLast ? '' : 'page-break-after: always;';

            $pagesHtml .= <<<HTML
            <div class="ticket-page" style="{$breakStyle}">
                <table class="header-table" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td valign="top">
                            <div class="brand">NEXUS CINEMA</div>
                            <div class="cinema">{$cinemaName} ({$cinemaCity})</div>
                        </td>
                        <td align="right" valign="top">
                            <span class="badge-studio">{$studioType}</span>
                            <div class="page-counter">TIKET {$pageNum}/{$total}</div>
                        </td>
                    </tr>
                </table>

                <div class="movie-section">
                    <div class="label">JUDUL FILM</div>
                    <div class="movie-title">{$movieTitle}</div>
                    <div class="movie-meta">{$ageRating} &bull; {$duration} MENIT</div>
                </div>

                <table class="info-box" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td width="35%" valign="top">
                            <div class="box-label">TANGGAL</div>
                            <div class="box-val">{$showDate}</div>
                        </td>
                        <td width="35%" valign="top">
                            <div class="box-label">JAM</div>
                            <div class="box-val">{$showTime}</div>
                        </td>
                        <td width="30%" align="right" valign="top">
                            <div class="box-label">KURSI</div>
                            <div class="seat-big">{$seatCode}</div>
                        </td>
                    </tr>
                </table>

                <div class="dashed-divider"></div>

                <table class="qr-table" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td valign="middle" style="padding-right: 6pt;">
                            <div class="studio-name">{$studioName}</div>
                            <div class="seat-type">{$seatType}</div>
                            <div class="ticket-code">{$ticketCode}</div>
                            <div class="order-no">{$orderNo}</div>
                        </td>
                        <td width="82pt" align="right" valign="middle">
                            <div class="qr-frame">
                                <img src="{$qrDataUri}" width="74pt" height="74pt" alt="QR" />
                            </div>
                        </td>
                    </tr>
                </table>

                <div class="footer-bar">
                    <table width="100%" cellspacing="0" cellpadding="0">
                        <tr>
                            <td class="footer-left">STATUS: <strong>{$status}</strong></td>
                            <td class="footer-right" align="right">GATE PASS</td>
                        </tr>
                    </table>
                </div>
            </div>
HTML;
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #0f172a;
            background: #ffffff;
        }
        .ticket-page {
            width: 100%;
            padding: 14pt 13pt 12pt 13pt;
        }
        .header-table {
            border-bottom: 1.8pt solid #0f172a;
            padding-bottom: 8pt;
            margin-bottom: 11pt;
        }
        .brand {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.4pt;
            color: #0f172a;
        }
        .cinema {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 2pt;
        }
        .badge-studio {
            display: inline-block;
            background: #0f172a;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 2pt 6pt;
            border-radius: 3pt;
        }
        .page-counter {
            font-size: 7pt;
            color: #64748b;
            margin-top: 3pt;
        }
        .movie-section {
            margin-bottom: 11pt;
        }
        .label {
            font-size: 6.5pt;
            color: #64748b;
            letter-spacing: 0.6pt;
            margin-bottom: 2pt;
        }
        .movie-title {
            font-size: 12pt;
            font-weight: bold;
            line-height: 1.25;
            color: #0f172a;
        }
        .movie-meta {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 3pt;
        }
        .info-box {
            background: #f1f5f9;
            border: 0.8pt solid #cbd5e1;
            border-radius: 6pt;
            padding: 8pt 9pt;
            margin-bottom: 12pt;
        }
        .box-label {
            font-size: 6.5pt;
            color: #64748b;
            letter-spacing: 0.4pt;
        }
        .box-val {
            font-size: 8.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2pt;
        }
        .seat-big {
            font-size: 16pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1;
            margin-top: 2pt;
        }
        .dashed-divider {
            border-top: 1pt dashed #94a3b8;
            margin-bottom: 11pt;
        }
        .qr-table {
            margin-bottom: 12pt;
        }
        .studio-name {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
        }
        .seat-type {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 2pt;
        }
        .ticket-code {
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 7pt;
        }
        .order-no {
            font-size: 6.5pt;
            color: #64748b;
            margin-top: 2pt;
        }
        .qr-frame {
            display: inline-block;
            padding: 3pt;
            border: 0.8pt solid #cbd5e1;
            border-radius: 4pt;
            background: #ffffff;
        }
        .footer-bar {
            border-top: 1pt dashed #94a3b8;
            padding-top: 7pt;
            font-size: 7pt;
            color: #475569;
        }
    </style>
</head>
<body>
    {$pagesHtml}
</body>
</html>
HTML;

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        // 80mm x 125mm in points (1mm = 2.83465pt) -> pas 1 tiket per halaman tanpa sisa kosong
        $dompdf->setPaper([0, 0, 226.77, 354.33]);
        $dompdf->render();

        return $dompdf->output();
    }
}
