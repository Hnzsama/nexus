<?php

declare(strict_types=1);

namespace App\Services;

use Exception;

/**
 * Class MidtransService
 *
 * Service server-side untuk integrasi resmi Midtrans Core API (QRIS, BCA VA, BRI VA),
 * Snap API, pengecekan status transaksi, & verifikasi signature kriptografis SHA-512.
 */
class MidtransService
{
    public const METHOD_QRIS = 'qris';
    public const METHOD_BCA  = 'bca';
    public const METHOD_BRI  = 'bri';

    private string $serverKey;
    private string $clientKey;
    private bool $isProduction;
    private string $snapBaseUrl;
    private string $coreApiBaseUrl;

    public function __construct()
    {
        $this->serverKey = (string) env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-TESTKEY123456');
        $this->clientKey = (string) env('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-TESTKEY123456');
        $this->isProduction = (bool) env('MIDTRANS_IS_PRODUCTION', false);

        $this->snapBaseUrl = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $this->coreApiBaseUrl = $this->isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    /**
     * Dapatkan Client Key publik untuk Frontend.
     */
    public function getClientKey(): string
    {
        return $this->clientKey;
    }

    /**
     * Cek apakah sedang berjalan dalam mode mock/simulasi tanpa Server Key Midtrans asli.
     */
    public function isMockMode(): bool
    {
        return $this->serverKey === '' || str_starts_with($this->serverKey, 'SB-Mid-server-TESTKEY');
    }

    /**
     * Hitung biaya admin pembayaran yang dibebankan ke pengguna sebelum checkout.
     * - Bank BCA / BRI: IDR 4.000 flat per transaksi
     * - QRIS: 0.7% dari subtotal per transaksi
     *
     * @return array{payment_method: string, subtotal: float, admin_fee: float, total_amount: float}
     */
    public static function calculateAdminFee(float $subtotal, string $paymentMethod): array
    {
        $method = strtolower(trim($paymentMethod));
        if (!in_array($method, [self::METHOD_QRIS, self::METHOD_BCA, self::METHOD_BRI], true)) {
            $method = self::METHOD_QRIS;
        }

        $adminFee = match ($method) {
            self::METHOD_BCA, self::METHOD_BRI => 4000.0,
            default => (float) ceil($subtotal * 0.007),
        };

        return [
            'payment_method' => $method,
            'subtotal'       => $subtotal,
            'admin_fee'      => $adminFee,
            'total_amount'   => $subtotal + $adminFee,
        ];
    }

    /**
     * Eksekusi Midtrans Core API (/v2/charge) untuk QRIS, BCA Virtual Account, atau BRI Virtual Account.
     * Menghasilkan qr_string / qr_url atau va_number dinamis untuk Custom Payment UI tanpa Snap UI.
     *
     * @param string $paymentMethod 'qris' | 'bca' | 'bri'
     * @param string $orderNumber
     * @param float $totalAmount Total akhir (subtotal + admin_fee)
     * @param array<int, array{id: string|int, price: float, quantity: int, name: string}> $items
     * @param array{name: string, email: string, phone: string} $customer
     * @return array<string, mixed>
     * @throws Exception
     */
    public function chargeCoreTransaction(
        string $paymentMethod,
        string $orderNumber,
        float $totalAmount,
        array $items,
        array $customer
    ): array {
        $channel = strtolower(trim($paymentMethod));
        if (!in_array($channel, [self::METHOD_QRIS, self::METHOD_BCA, self::METHOD_BRI], true)) {
            throw new Exception("Metode pembayaran '{$paymentMethod}' tidak didukung. Pilih qris, bca, atau bri.", 422);
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $orderNumber,
                'gross_amount' => (int) round($totalAmount),
            ],
            'item_details' => array_map(static function (array $item): array {
                return [
                    'id'       => (string) $item['id'],
                    'price'    => (int) round((float) $item['price']),
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'name'     => mb_substr((string) $item['name'], 0, 50),
                ];
            }, $items),
            'customer_details' => [
                'first_name' => $customer['name'],
                'email'      => $customer['email'],
                'phone'      => $customer['phone'],
            ],
            'custom_expiry' => [
                'order_time'      => date('Y-m-d H:i:s O'),
                'expiry_duration' => 9, // Tepat 540 Detik (Asymmetric Buffer)
                'unit'            => 'minute',
            ],
        ];

        if ($channel === self::METHOD_QRIS) {
            $payload['payment_type'] = 'qris';
        } else {
            $payload['payment_type'] = 'bank_transfer';
            $payload['bank_transfer'] = [
                'bank' => $channel,
            ];
        }

        // Fallback mock lokal jika tidak ada key Midtrans asli
        if ($this->isMockMode()) {
            $mockTxId = 'MOCK-CORE-' . strtoupper(bin2hex(random_bytes(8)));
            $expiryIso = date('Y-m-d H:i:s', time() + 540);

            if ($channel === self::METHOD_QRIS) {
                $qrStr = '00020101021226590014ID.CO.NEXUS.WWW0215' . $orderNumber . '5204783253033605405' . (int) round($totalAmount) . '5802ID5912NEXUS CINEMA6007JAKARTA6304MOCK';
                return [
                    'payment_type'            => 'qris',
                    'payment_channel'         => 'qris',
                    'midtrans_transaction_id' => $mockTxId,
                    'transaction_status'      => 'pending',
                    'qr_string'               => $qrStr,
                    'qr_url'                  => null,
                    'va_number'               => null,
                    'bank'                    => null,
                    'expiry_time'             => $expiryIso,
                    'raw_response'            => ['mock' => true, 'order_id' => $orderNumber, 'qr_string' => $qrStr],
                ];
            }

            $prefix = $channel === self::METHOD_BCA ? '31764' : '88810';
            $vaNum = $prefix . substr(preg_replace('/\D/', '', hash('sha256', $orderNumber)), 0, 13);

            return [
                'payment_type'            => 'bank_transfer',
                'payment_channel'         => $channel,
                'midtrans_transaction_id' => $mockTxId,
                'transaction_status'      => 'pending',
                'qr_string'               => null,
                'qr_url'                  => null,
                'va_number'               => $vaNum,
                'bank'                    => $channel,
                'expiry_time'             => $expiryIso,
                'raw_response'            => ['mock' => true, 'order_id' => $orderNumber, 'va_numbers' => [['bank' => $channel, 'va_number' => $vaNum]]],
            ];
        }

        $data = $this->requestCoreApi('POST', '/charge', $payload);

        $statusCode = (string) ($data['status_code'] ?? '');
        if (!in_array($statusCode, ['200', '201'], true)) {
            $errMsg = (string) ($data['status_message'] ?? 'Gagal membuat transaksi Midtrans Core API.');
            throw new Exception("Midtrans Core API error ({$statusCode}): {$errMsg}", 502);
        }

        $qrUrl = null;
        if (!empty($data['actions']) && is_array($data['actions'])) {
            foreach ($data['actions'] as $action) {
                if (($action['name'] ?? '') === 'generate-qr-code' && !empty($action['url'])) {
                    $qrUrl = (string) $action['url'];
                    break;
                }
            }
            if ($qrUrl === null && !empty($data['actions'][0]['url'])) {
                $qrUrl = (string) $data['actions'][0]['url'];
            }
        }

        $vaNumber = null;
        $vaBank = null;
        if (!empty($data['va_numbers'][0])) {
            $vaNumber = (string) ($data['va_numbers'][0]['va_number'] ?? '');
            $vaBank = (string) ($data['va_numbers'][0]['bank'] ?? $channel);
        }

        return [
            'payment_type'            => (string) ($data['payment_type'] ?? ($channel === self::METHOD_QRIS ? 'qris' : 'bank_transfer')),
            'payment_channel'         => $channel,
            'midtrans_transaction_id' => (string) ($data['transaction_id'] ?? ''),
            'transaction_status'      => (string) ($data['transaction_status'] ?? 'pending'),
            'qr_string'               => isset($data['qr_string']) ? (string) $data['qr_string'] : null,
            'qr_url'                  => $qrUrl,
            'va_number'               => $vaNumber,
            'bank'                    => $vaBank,
            'expiry_time'             => isset($data['expiry_time']) ? (string) $data['expiry_time'] : null,
            'raw_response'            => $data,
        ];
    }

    /**
     * Cek status transaksi langsung dari Midtrans Core API (/v2/{order_id}/status).
     *
     * @return array<string, mixed>|null
     */
    public function getTransactionStatus(string $orderNumber): ?array
    {
        if ($this->isMockMode()) {
            return null;
        }

        try {
            $data = $this->requestCoreApi('GET', '/' . rawurlencode($orderNumber) . '/status');
            return is_array($data) ? $data : null;
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Helper HTTP cURL untuk komunikasi dengan Midtrans Core API.
     *
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     * @throws Exception
     */
    protected function requestCoreApi(string $method, string $path, ?array $payload = null): array
    {
        $ch = curl_init($this->coreApiBaseUrl . $path);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? [], JSON_UNESCAPED_SLASHES));
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($this->serverKey . ':'),
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError !== '') {
            throw new Exception("Koneksi ke Midtrans Core API gagal: {$curlError}", 502);
        }

        $data = json_decode((string) $response, true);
        if (!is_array($data)) {
            throw new Exception("Response Midtrans Core API tidak valid (HTTP {$httpCode}): {$response}", 502);
        }

        return $data;
    }

    /**
     * Request Snap Token dari Midtrans dengan Asymmetric Custom Expiry 540 Detik (9 Menit).
     *
     * @param string $orderNumber Nomor order unik (NX-*)
     * @param float $totalAmount Total nilai transaksi
     * @param array<int, array{id: string|int, price: float, quantity: int, name: string}> $items Daftar kursi/tiket
     * @param array{name: string, email: string, phone: string} $customer Info pembeli
     * @return array{token: string, redirect_url: string}
     * @throws Exception Jika HTTP request ke Midtrans gagal
     */
    public function createSnapTransaction(
        string $orderNumber,
        float $totalAmount,
        array $items,
        array $customer
    ): array {
        $payload = [
            'transaction_details' => [
                'order_id'     => $orderNumber,
                'gross_amount' => (int) round($totalAmount),
            ],
            'item_details' => array_map(static function (array $item): array {
                return [
                    'id'       => (string) $item['id'],
                    'price'    => (int) round((float) $item['price']),
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'name'     => mb_substr((string) $item['name'], 0, 50),
                ];
            }, $items),
            'customer_details' => [
                'first_name' => $customer['name'],
                'email'      => $customer['email'],
                'phone'      => $customer['phone'],
            ],
            'expiry' => [
                'start_time' => date('Y-m-d H:i:s O'),
                'unit'       => 'minute',
                'duration'   => 9,
            ],
        ];

        if ($this->isMockMode()) {
            $mockToken = 'MOCK-SNAP-' . strtoupper(bin2hex(random_bytes(12)));
            return [
                'token'        => $mockToken,
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/' . $mockToken,
            ];
        }

        $ch = curl_init($this->snapBaseUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($this->serverKey . ':'),
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError !== '') {
            throw new Exception("Koneksi ke Midtrans Snap API gagal: {$curlError}");
        }

        if ($httpCode !== 201 && $httpCode !== 200) {
            throw new Exception("Midtrans Snap API mengembalikan kode HTTP {$httpCode}: {$response}");
        }

        $data = json_decode((string) $response, true);
        if (!isset($data['token'])) {
            throw new Exception("Response Midtrans tidak memuat snap token: {$response}");
        }

        return [
            'token'        => (string) $data['token'],
            'redirect_url' => (string) ($data['redirect_url'] ?? ''),
        ];
    }

    /**
     * Verifikasi Signature Key Kriptografis SHA-512 dari Webhook Notifikasi Midtrans.
     * Menggunakan hash_equals() guna mencegah Timing-Attack Vulnerability.
     */
    public function verifyWebhookSignature(
        string $orderNumber,
        string $statusCode,
        string|float $grossAmount,
        string $receivedSignature
    ): bool {
        $formattedAmount = is_numeric($grossAmount) && str_contains((string) $grossAmount, '.')
            ? (string) $grossAmount
            : number_format((float) $grossAmount, 2, '.', '');

        $variations = [
            $orderNumber . $statusCode . $grossAmount . $this->serverKey,
            $orderNumber . $statusCode . $formattedAmount . $this->serverKey,
            $orderNumber . $statusCode . (string) ((int) round((float) $grossAmount)) . '.00' . $this->serverKey,
            $orderNumber . $statusCode . (string) ((int) round((float) $grossAmount)) . $this->serverKey,
        ];

        foreach ($variations as $var) {
            $expectedSignature = hash('sha512', $var);
            if (hash_equals($expectedSignature, $receivedSignature)) {
                return true;
            }
        }

        return false;
    }
}
