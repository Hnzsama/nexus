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
 * Menghasilkan file PDF tiket bioskop ukuran presisi thermal 80mm x 125mm
 * (1 tiket = 1 halaman penuh, bercorak midnight-indigo, tanpa header/timestamp/URL browser).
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

        // Corak geometris halus (diagonal lines + dot matrix) untuk background tiket
        $patternSvg = base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">'
            . '<path d="M0 24L24 0M-6 6L6 -6M18 30L30 18" stroke="#6366f1" stroke-width="0.6" stroke-opacity="0.16"/>'
            . '<circle cx="12" cy="12" r="0.9" fill="#38bdf8" fill-opacity="0.18"/>'
            . '</svg>'
        );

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
                <div class="accent-bar"></div>
                <div class="ticket-inner">
                    <table class="header-table" width="100%" cellspacing="0" cellpadding="0">
                        <tr>
                            <td valign="top">
                                <div class="brand">NEXUS <span class="brand-accent">CINEMA</span></div>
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

                    <div class="info-card">
                        <table width="100%" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="info-cell" width="36%" valign="top">
                                    <div class="box-label">TANGGAL</div>
                                    <div class="box-val">{$showDate}</div>
                                </td>
                                <td class="info-cell" width="34%" valign="top">
                                    <div class="box-label">JAM</div>
                                    <div class="box-val-accent">{$showTime}</div>
                                </td>
                                <td class="info-cell" width="30%" align="right" valign="top">
                                    <div class="box-label">KURSI</div>
                                    <div class="seat-big">{$seatCode}</div>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="dashed-divider"></div>

                    <table class="qr-table" width="100%" cellspacing="0" cellpadding="0">
                        <tr>
                            <td valign="middle" style="padding-right: 8pt;">
                                <div class="studio-name">{$studioName}</div>
                                <div class="seat-type">{$seatType}</div>
                                <div class="ticket-code">{$ticketCode}</div>
                                <div class="order-no">{$orderNo}</div>
                            </td>
                            <td width="82pt" align="right" valign="middle">
                                <div class="qr-frame">
                                    <img src="{$qrDataUri}" width="72pt" height="72pt" alt="QR" />
                                </div>
                            </td>
                        </tr>
                    </table>

                    <div class="footer-bar">
                        <table width="100%" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="footer-left">STATUS: <span class="status-ok">{$status}</span></td>
                                <td class="footer-right" align="right">VIP GATE PASS</td>
                            </tr>
                        </table>
                    </div>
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
        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #f8fafc;
            background-color: #0b1120;
            background-image: url("data:image/svg+xml;base64,{$patternSvg}");
        }
        .ticket-page {
            width: 100%;
            margin: 0;
            padding: 0;
        }
        .accent-bar {
            height: 4pt;
            width: 100%;
            background-color: #6366f1;
        }
        .ticket-inner {
            padding: 12pt 13pt 11pt 13pt;
        }
        .header-table {
            border-bottom: 1pt solid #334155;
            padding-bottom: 8pt;
            margin-bottom: 10pt;
        }
        .brand {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5pt;
            color: #ffffff;
        }
        .brand-accent {
            color: #818cf8;
        }
        .cinema {
            font-size: 7.5pt;
            color: #94a3b8;
            margin-top: 2pt;
        }
        .badge-studio {
            display: inline-block;
            background-color: #4f46e5;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 2.5pt 7pt;
            border-radius: 3pt;
        }
        .page-counter {
            font-size: 7pt;
            color: #94a3b8;
            margin-top: 3pt;
        }
        .movie-section {
            margin-bottom: 10pt;
        }
        .label {
            font-size: 6.5pt;
            color: #818cf8;
            letter-spacing: 0.7pt;
            font-weight: bold;
            margin-bottom: 2pt;
        }
        .movie-title {
            font-size: 12pt;
            font-weight: bold;
            line-height: 1.25;
            color: #ffffff;
        }
        .movie-meta {
            font-size: 7.5pt;
            color: #cbd5e1;
            margin-top: 3pt;
        }
        .info-card {
            background-color: #162033;
            border: 1pt solid #334155;
            border-radius: 7pt;
            margin-bottom: 11pt;
        }
        .info-cell {
            padding: 8pt 9pt;
        }
        .box-label {
            font-size: 6.5pt;
            color: #94a3b8;
            letter-spacing: 0.5pt;
        }
        .box-val {
            font-size: 8.5pt;
            font-weight: bold;
            color: #f8fafc;
            margin-top: 3pt;
        }
        .box-val-accent {
            font-size: 8.5pt;
            font-weight: bold;
            color: #38bdf8;
            margin-top: 3pt;
        }
        .seat-big {
            font-size: 16pt;
            font-weight: bold;
            color: #34d399;
            line-height: 1;
            margin-top: 2pt;
        }
        .dashed-divider {
            border-top: 1pt dashed #475569;
            margin-bottom: 10pt;
        }
        .qr-table {
            margin-bottom: 11pt;
        }
        .studio-name {
            font-size: 9pt;
            font-weight: bold;
            color: #ffffff;
        }
        .seat-type {
            font-size: 7.5pt;
            color: #94a3b8;
            margin-top: 2pt;
        }
        .ticket-code {
            font-size: 8pt;
            font-weight: bold;
            color: #38bdf8;
            margin-top: 7pt;
        }
        .order-no {
            font-size: 6.5pt;
            color: #64748b;
            margin-top: 2pt;
        }
        .qr-frame {
            display: inline-block;
            padding: 4pt;
            border: 1pt solid #334155;
            border-radius: 5pt;
            background-color: #ffffff;
        }
        .footer-bar {
            border-top: 1pt dashed #475569;
            padding-top: 7pt;
            font-size: 7pt;
            color: #94a3b8;
        }
        .status-ok {
            color: #34d399;
            font-weight: bold;
        }
        .footer-right {
            color: #818cf8;
            font-weight: bold;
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
