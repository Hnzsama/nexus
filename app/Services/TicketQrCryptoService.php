<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Class TicketQrCryptoService
 *
 * Mengenkripsi dan mendekripsi payload QR e-tiket menggunakan AES-256-GCM
 * sehingga QR code tiket tidak berisi plain-text mentah dan hanya dapat
 * diverifikasi oleh backend Nexus Cinema / Kiosk Scanner.
 */
class TicketQrCryptoService
{
    private const PREFIX = 'NXQR1.';
    private const ORDER_PREFIX = 'NXORD1.';
    private const CIPHER = 'aes-256-gcm';

    private static function getEncryptionKey(): string
    {
        $secret = (string) env('APP_KEY', '');
        if ($secret === '') {
            $secret = (string) env('MIDTRANS_SERVER_KEY', 'nexus-cinema-ticket-secret-2026');
        }

        return hash('sha256', 'nexus-ticket-qr|' . $secret, true);
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    /**
     * Enkripsi data tiket menjadi token QR terenkripsi (format NXQR1.<base64url>).
     */
    public static function encryptTicketPayload(string $ticketCode, string $qrToken, int $ticketId = 0): string
    {
        $payload = json_encode([
            'v'  => 1,
            'id' => $ticketId,
            'tc' => $ticketCode,
            'qt' => $qrToken,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return $qrToken;
        }

        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $payload,
            self::CIPHER,
            self::getEncryptionKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            return $qrToken;
        }

        return self::PREFIX . self::base64UrlEncode($iv . $tag . $ciphertext);
    }

    /**
     * Dekripsi token QR terenkripsi dari hasil scan kamera Kiosk.
     *
     * @return array{v: int, id: int, tc: string, qt: string}|null
     */
    public static function decryptTicketPayload(string $qrString): ?array
    {
        $trimmed = trim($qrString);
        if (!str_starts_with($trimmed, self::PREFIX)) {
            return null;
        }

        $encoded = substr($trimmed, strlen(self::PREFIX));
        $binary = self::base64UrlDecode($encoded);
        if ($binary === false || strlen($binary) <= 28) {
            return null;
        }

        $iv = substr($binary, 0, 12);
        $tag = substr($binary, 12, 16);
        $ciphertext = substr($binary, 28);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            self::getEncryptionKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            return null;
        }

        $decoded = json_decode($plaintext, true);
        if (!is_array($decoded) || empty($decoded['tc']) || empty($decoded['qt'])) {
            return null;
        }

        return [
            'v'  => (int) ($decoded['v'] ?? 1),
            'id' => (int) ($decoded['id'] ?? 0),
            'tc' => (string) $decoded['tc'],
            'qt' => (string) $decoded['qt'],
        ];
    }

    /**
     * Enkripsi payload QR gabungan untuk 1 Order (berisi 1 atau banyak kursi/tiket).
     * Signature HMAC + AES-256-GCM sehingga aman dan tidak bisa dipalsukan.
     */
    public static function encryptOrderPayload(string $orderNumber, string $firstQrToken): string
    {
        $sig = hash_hmac('sha256', $orderNumber . '|' . $firstQrToken, self::getEncryptionKey());
        $payload = json_encode([
            'v'   => 1,
            'on'  => $orderNumber,
            'sig' => substr($sig, 0, 24),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return $orderNumber;
        }

        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $payload,
            self::CIPHER,
            self::getEncryptionKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            return $orderNumber;
        }

        return self::ORDER_PREFIX . self::base64UrlEncode($iv . $tag . $ciphertext);
    }

    /**
     * Dekripsi payload QR Order (NXORD1.*) maupun QR Tiket tunggal (NXQR1.*).
     *
     * @return array{type: 'order'|'ticket', order_number?: string, sig?: string, tc?: string, qt?: string}|null
     */
    public static function decryptAnyPayload(string $qrString): ?array
    {
        $trimmed = trim($qrString);

        if (str_starts_with($trimmed, self::ORDER_PREFIX)) {
            $encoded = substr($trimmed, strlen(self::ORDER_PREFIX));
            $binary = self::base64UrlDecode($encoded);
            if ($binary === false || strlen($binary) <= 28) {
                return null;
            }

            $iv = substr($binary, 0, 12);
            $tag = substr($binary, 12, 16);
            $ciphertext = substr($binary, 28);

            $plaintext = openssl_decrypt(
                $ciphertext,
                self::CIPHER,
                self::getEncryptionKey(),
                OPENSSL_RAW_DATA,
                $iv,
                $tag
            );

            if ($plaintext === false) {
                return null;
            }

            $decoded = json_decode($plaintext, true);
            if (!is_array($decoded) || empty($decoded['on']) || empty($decoded['sig'])) {
                return null;
            }

            return [
                'type'         => 'order',
                'order_number' => (string) $decoded['on'],
                'sig'          => (string) $decoded['sig'],
            ];
        }

        $single = self::decryptTicketPayload($trimmed);
        if ($single !== null) {
            return [
                'type' => 'ticket',
                'tc'   => $single['tc'],
                'qt'   => $single['qt'],
            ];
        }

        return null;
    }

    /**
     * Verifikasi signature order QR terhadap qr_token tiket pertama pada order tersebut.
     */
    public static function verifyOrderSignature(string $orderNumber, string $firstQrToken, string $sig): bool
    {
        $expected = substr(hash_hmac('sha256', $orderNumber . '|' . $firstQrToken, self::getEncryptionKey()), 0, 24);
        return hash_equals($expected, $sig);
    }
}
