<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database\Connection;
use Exception;
use PDO;
use RuntimeException;

/**
 * Class BookingService
 * 
 * Concurrency Control, Pessimistic Row Locking & Anti-Deadlock Booking Engine.
 * Memenuhi spesifikasi Bab 2, 4, dan 5.
 */
class BookingService
{
    public const HOLD_DURATION_SECONDS = 600; // 10 Menit TTL
    public const MIDTRANS_EXPIRY_BUFFER_SECONDS = 60; // 60 Detik Asymmetric Buffer

    /**
     * Dapatkan peta denah seluruh kursi pada studio jadwal tayang tertentu
     * dengan kalkulasi status ketersediaan dinamis & Lazy Expiry Checking.
     *
     * @param int $showtimeId
     * @param int|null $currentUserId
     * @return array<string, mixed>
     */
    public function getShowtimeSeatLayout(int $showtimeId, ?int $currentUserId = null): array
    {
        $pdo = Connection::getPdo();

        // 1. Ambil detail showtime, movie, dan studio
        $stStmt = $pdo->prepare("
            SELECT st.*, m.title as movie_title, m.poster_url, m.age_rating,
                   s.name as studio_name, s.studio_type, s.capacity,
                   c.name as cinema_name, c.city
            FROM showtimes st
            JOIN movies m ON m.id = st.movie_id
            JOIN studios s ON s.id = st.studio_id
            JOIN cinemas c ON c.id = s.cinema_id
            WHERE st.id = ?
        ");
        $stStmt->execute([$showtimeId]);
        $showtime = $stStmt->fetch(PDO::FETCH_ASSOC);

        if (!$showtime) {
            throw new RuntimeException("Jadwal tayang dengan ID {$showtimeId} tidak ditemukan.");
        }

        $studioId = (int) $showtime['studio_id'];

        // 2. Ambil master seluruh kursi fisik di studio (DILARANG baca kolom status di sini)
        $seatStmt = $pdo->prepare("
            SELECT id, studio_id, row_label, seat_number, seat_type, is_active
            FROM seats
            WHERE studio_id = ? AND is_active = 1
            ORDER BY row_label ASC, seat_number ASC
        ");
        $seatStmt->execute([$studioId]);
        $seats = $seatStmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Ambil daftar kursi yang sudah TERJUAL / BOOKED (orders.status = 'PAID')
        $bookedStmt = $pdo->prepare("
            SELECT oi.seat_id
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE o.showtime_id = ? AND o.status = 'PAID'
        ");
        $bookedStmt->execute([$showtimeId]);
        $bookedSeatIds = array_fill_keys($bookedStmt->fetchAll(PDO::FETCH_COLUMN), true);

        // 4. Ambil daftar kursi yang sedang di-HOLD aktif (Lazy Expiry: status = 'HELD' AND expires_at > datetime('now'))
        // Dukung fungsi CURRENT_TIMESTAMP / NOW() kompatibel di SQLite & MySQL
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $nowExpr = $driver === 'sqlite' ? "datetime('now')" : "NOW()";
        $remainingExpr = $driver === 'sqlite'
            ? "CAST((strftime('%s', expires_at) - strftime('%s', 'now')) AS INT)"
            : "TIMESTAMPDIFF(SECOND, NOW(), expires_at)";

        $holdStmt = $pdo->prepare("
            SELECT seat_id, user_id, expires_at,
                   {$remainingExpr} as remaining_seconds
            FROM seat_holds
            WHERE showtime_id = ? AND status = 'HELD' AND expires_at > {$nowExpr}
        ");
        $holdStmt->execute([$showtimeId]);
        $activeHolds = [];
        while ($row = $holdStmt->fetch(PDO::FETCH_ASSOC)) {
            $activeHolds[(int) $row['seat_id']] = $row;
        }

        // 5. Petakan status visual untuk setiap kursi
        $formattedSeats = [];
        $totalBooked = 0;
        $totalHeld = 0;
        $totalAvailable = 0;

        foreach ($seats as $s) {
            $sId = (int) $s['id'];
            $status = 'AVAILABLE';
            $isMine = false;
            $remainingSeconds = 0;

            if (isset($bookedSeatIds[$sId])) {
                $status = 'BOOKED'; // Terjual (Merah / Disabled)
                $totalBooked++;
            } elseif (isset($activeHolds[$sId])) {
                $hold = $activeHolds[$sId];
                $status = 'HELD'; // Sedang dikunci sementara (Kuning)
                $totalHeld++;
                if ($currentUserId !== null && (int) $hold['user_id'] === $currentUserId) {
                    $isMine = true;
                }
                $remainingSeconds = max(0, (int) ($hold['remaining_seconds'] ?? 0));
            } else {
                $totalAvailable++;
            }

            $formattedSeats[] = [
                'id' => $sId,
                'row' => $s['row_label'],
                'number' => (int) $s['seat_number'],
                'code' => $s['row_label'] . $s['seat_number'],
                'type' => $s['seat_type'],
                'status' => $status,
                'is_mine' => $isMine,
                'remaining_seconds' => $remainingSeconds,
            ];
        }

        return [
            'showtime' => [
                'id' => (int) $showtime['id'],
                'movie_title' => $showtime['movie_title'],
                'poster_url' => $showtime['poster_url'],
                'age_rating' => $showtime['age_rating'],
                'cinema_name' => $showtime['cinema_name'],
                'city' => $showtime['city'],
                'studio_name' => $showtime['studio_name'],
                'studio_type' => $showtime['studio_type'],
                'start_time' => $showtime['start_time'],
                'base_price' => (float) $showtime['base_price'],
            ],
            'summary' => [
                'total_seats' => count($seats),
                'available' => $totalAvailable,
                'held' => $totalHeld,
                'booked' => $totalBooked,
            ],
            'seats' => $formattedSeats,
            'server_time' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Kunci Kursi secara Atomik dengan Pessimistic Locking & Canonical Sorting.
     * Mengeliminasi kemungkinan Deadlock (InnoDB Error 1213) dan Double-Booking.
     *
     * @param int $showtimeId
     * @param array<int> $seatIds
     * @param int $userId
     * @param array{name: string, email: string, phone: string} $customer
     * @return array{order_number: string, snap_token: string, redirect_url: string, expires_at: string, total_amount: float}
     * @throws Exception Jika validasi gagal atau terjadi konflik kursi
     */
    public function lockSeatsAndCreateOrder(
        int $showtimeId,
        array $seatIds,
        int $userId,
        array $customer,
        string $paymentMethod = 'qris'
    ): array {
        if ($showtimeId <= 0 || empty($seatIds)) {
            throw new Exception("Jadwal tayang atau daftar kursi tidak boleh kosong.", 422);
        }

        if (count($seatIds) > 6) {
            throw new Exception("Maksimal pemesanan adalah 6 kursi per transaksi.", 422);
        }

        // =========================================================================
        // ATURAN 1: CANONICAL SORTING ORDER (seat_ids ASC)
        // Mencegah siklus Deadlock (InnoDB 1213) jika ada transaksi paralel
        // =========================================================================
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));
        sort($seatIds, SORT_NUMERIC);
        $seatCount = count($seatIds);

        $pdo = Connection::getPdo();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        // Jika MySQL: potong antrean transaksi yang tertahan (Bab 4)
        if ($driver === 'mysql') {
            try {
                $pdo->exec("SET innodb_lock_wait_timeout = 3;");
            } catch (\Throwable) {}
        }

        // Buka Transaksi Database Eksklusif
        $pdo->beginTransaction();

        try {
            // =========================================================================
            // ATURAN 2: QUERY PENGUNCIAN BARIS EKSPLISIT (SELECT ... FOR UPDATE)
            // =========================================================================
            $inPlaceholders = implode(',', array_fill(0, $seatCount, '?'));
            $lockSql = "
                SELECT id, row_label, seat_number, seat_type, studio_id 
                FROM seats 
                WHERE id IN ({$inPlaceholders}) AND is_active = 1 
                ORDER BY id ASC
            ";
            if ($driver !== 'sqlite') {
                $lockSql .= " FOR UPDATE";
            }

            $seatStmt = $pdo->prepare($lockSql);
            $seatStmt->execute($seatIds);
            $lockedSeats = $seatStmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($lockedSeats) !== $seatCount) {
                $pdo->rollBack();
                throw new Exception("Sebagian kursi yang dipilih tidak ditemukan atau non-aktif.", 404);
            }

            // =========================================================================
            // ATURAN 3: DOUBLE-CHECK CONFLICT - Validasi Kursi Belum Terjual (PAID)
            // =========================================================================
            $bookedSql = "
                SELECT oi.seat_id 
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                WHERE o.showtime_id = ? 
                  AND oi.seat_id IN ({$inPlaceholders})
                  AND o.status = 'PAID'
            ";
            if ($driver !== 'sqlite') {
                $bookedSql .= " FOR UPDATE";
            }

            $bookedStmt = $pdo->prepare($bookedSql);
            $bookedStmt->execute(array_merge([$showtimeId], $seatIds));
            if ($bookedStmt->rowCount() > 0) {
                $pdo->rollBack();
                throw new Exception("Maaf, kursi yang Anda pilih baru saja terjual kepada pengguna lain.", 409);
            }

            // =========================================================================
            // ATURAN 4: DOUBLE-CHECK CONFLICT - Validasi Kursi Tidak Di-HOLD Aktif
            // =========================================================================
            $nowExpr = $driver === 'sqlite' ? "datetime('now')" : "NOW()";
            $holdSql = "
                SELECT seat_id, user_id 
                FROM seat_holds 
                WHERE showtime_id = ? 
                  AND seat_id IN ({$inPlaceholders})
                  AND status = 'HELD' 
                  AND expires_at > {$nowExpr}
            ";
            if ($driver !== 'sqlite') {
                $holdSql .= " FOR UPDATE";
            }

            $holdStmt = $pdo->prepare($holdSql);
            $holdStmt->execute(array_merge([$showtimeId], $seatIds));
            $existingHold = $holdStmt->fetch(PDO::FETCH_ASSOC);

            if ($existingHold) {
                $pdo->rollBack();
                throw new Exception("Maaf, kursi sedang dipilih oleh pelanggan lain. Silakan pilih kursi lain.", 409);
            }

            // Ambil base price jadwal tayang
            $stQuery = "SELECT base_price FROM showtimes WHERE id = ?";
            if ($driver !== 'sqlite') {
                $stQuery .= " FOR UPDATE";
            }
            $stStmt = $pdo->prepare($stQuery);
            $stStmt->execute([$showtimeId]);
            $basePrice = (float) $stStmt->fetchColumn();
            if ($basePrice <= 0) {
                $basePrice = 50000.00;
            }

            $subtotal = $basePrice * $seatCount;
            $feeCalc = MidtransService::calculateAdminFee($subtotal, $paymentMethod);
            $paymentChannel = $feeCalc['payment_method'];
            $adminFee = $feeCalc['admin_fee'];
            $totalAmount = $feeCalc['total_amount'];

            // =========================================================================
            // ATURAN 5: HOLD DURATION TEPAT 10 MENIT (600 DETIK) DI DATABASE
            // =========================================================================
            $orderNumber = 'NX-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $expiresAt = date('Y-m-d H:i:s', time() + self::HOLD_DURATION_SECONDS);

            // Buat entri Order
            $nowStr = date('Y-m-d H:i:s');
            $orderInsert = $pdo->prepare("
                INSERT INTO orders (order_number, user_id, showtime_id, total_seats, total_amount, status, expires_at, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 'UNPAID', ?, ?, ?)
            ");
            $orderInsert->execute([$orderNumber, $userId, $showtimeId, $seatCount, $totalAmount, $expiresAt, $nowStr, $nowStr]);
            $orderId = (int) $pdo->lastInsertId();

            // Buat entri OrderItems & SeatHolds
            $itemInsert = $pdo->prepare("INSERT INTO order_items (order_id, seat_id, price, created_at) VALUES (?, ?, ?, ?)");
            $holdInsert = $pdo->prepare("INSERT INTO seat_holds (showtime_id, seat_id, order_id, user_id, status, held_at, expires_at) VALUES (?, ?, ?, ?, 'HELD', ?, ?)");


            $itemDetails = [];
            foreach ($lockedSeats as $seat) {
                $sId = (int) $seat['id'];
                $itemInsert->execute([$orderId, $sId, $basePrice, $nowStr]);
                $holdInsert->execute([$showtimeId, $sId, $orderId, $userId, $nowStr, $expiresAt]);

                $itemDetails[] = [
                    'id' => (string) $sId,
                    'price' => $basePrice,
                    'quantity' => 1,
                    'name' => 'Kursi ' . $seat['row_label'] . $seat['seat_number'],
                ];
            }

            // Tambahkan item Biaya Admin agar total item_details == gross_amount Midtrans
            if ($adminFee > 0) {
                $feeLabel = $paymentChannel === MidtransService::METHOD_QRIS
                    ? 'Biaya Admin QRIS (0.7%)'
                    : 'Biaya Admin ' . strtoupper($paymentChannel) . ' VA';
                $itemDetails[] = [
                    'id' => 'ADMIN-FEE',
                    'price' => $adminFee,
                    'quantity' => 1,
                    'name' => $feeLabel,
                ];
            }

            // =========================================================================
            // ATURAN 6: MIDTRANS CORE API (/v2/charge) DENGAN CUSTOM EXPIRY 540s
            // =========================================================================
            $midtrans = new MidtransService();
            $chargeResult = $midtrans->chargeCoreTransaction($paymentChannel, $orderNumber, $totalAmount, $itemDetails, $customer);

            $storedPaymentMeta = [
                'channel'      => $paymentChannel,
                'subtotal'     => $subtotal,
                'admin_fee'    => $adminFee,
                'total_amount' => $totalAmount,
                'qr_string'    => $chargeResult['qr_string'],
                'qr_url'       => $chargeResult['qr_url'],
                'va_number'    => $chargeResult['va_number'],
                'bank'         => $chargeResult['bank'],
                'expiry_time'  => $chargeResult['expiry_time'],
                'midtrans_raw' => $chargeResult['raw_response'],
            ];

            // Simpan catatan pembayaran
            $payInsert = $pdo->prepare("
                INSERT INTO payments (order_id, snap_token, payment_type, transaction_status, midtrans_transaction_id, gross_amount, raw_response_json, created_at, updated_at)
                VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)
            ");
            $payInsert->execute([
                $orderId,
                $chargeResult['payment_type'],
                $chargeResult['transaction_status'],
                $chargeResult['midtrans_transaction_id'],
                $totalAmount,
                json_encode($storedPaymentMeta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $nowStr,
                $nowStr,
            ]);

            // Commit seluruh transaksi jika semua tahapan berhasil
            $pdo->commit();

            return [
                'order_number'        => $orderNumber,
                'payment_method'      => $paymentChannel,
                'subtotal'            => $subtotal,
                'admin_fee'           => $adminFee,
                'total_amount'        => $totalAmount,
                'expires_at'          => $expiresAt,
                'expires_in_seconds'  => self::HOLD_DURATION_SECONDS,
                'payment_instruction' => [
                    'channel'     => $paymentChannel,
                    'qr_string'   => $chargeResult['qr_string'],
                    'qr_url'      => $chargeResult['qr_url'],
                    'va_number'   => $chargeResult['va_number'],
                    'bank'        => $chargeResult['bank'],
                    'expiry_time' => $chargeResult['expiry_time'],
                ],
            ];

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Sapu Bersih Hold Kedaluwarsa (Layer 2 Scheduled Background Worker).
     * Sesuai Bab 4: php nexus seats:cleanup
     *
     * @return array{released_holds: int, expired_orders: int}
     */
    public function cleanupExpiredHolds(): array
    {
        $pdo = Connection::getPdo();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $nowExpr = $driver === 'sqlite' ? "datetime('now')" : "NOW()";

        // 1. Lepas hold yang telah melewati expires_at
        $releaseStmt = $pdo->prepare("
            UPDATE seat_holds 
            SET status = 'RELEASED' 
            WHERE status = 'HELD' AND expires_at <= {$nowExpr}
        ");
        $releaseStmt->execute();
        $releasedCount = $releaseStmt->rowCount();

        // 2. Ubah order tertunggak yang belum dibayar menjadi EXPIRED
        $expireStmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'EXPIRED' 
            WHERE status = 'UNPAID' AND expires_at <= {$nowExpr}
        ");
        $expireStmt->execute();
        $expiredCount = $expireStmt->rowCount();

        return [
            'released_holds' => $releasedCount,
            'expired_orders' => $expiredCount,
        ];
    }

    /**
     * Ganti metode pembayaran (QRIS / BCA VA / BRI VA) untuk order UNPAID yang belum kedaluwarsa.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function changeOrderPaymentMethod(string $orderNumber, int $userId, string $newMethod): array
    {
        $channel = strtolower(trim($newMethod));
        if (!in_array($channel, [MidtransService::METHOD_QRIS, MidtransService::METHOD_BCA, MidtransService::METHOD_BRI], true)) {
            throw new Exception("Metode pembayaran tidak valid. Pilih qris, bca, atau bri.", 422);
        }

        $pdo = Connection::getPdo();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $pdo->beginTransaction();

        try {
            $orderSql = "SELECT * FROM orders WHERE order_number = ?";
            if ($driver !== 'sqlite') {
                $orderSql .= " FOR UPDATE";
            }
            $orderStmt = $pdo->prepare($orderSql);
            $orderStmt->execute([$orderNumber]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $pdo->rollBack();
                throw new Exception("Order tidak ditemukan.", 404);
            }
            if ((int) $order['user_id'] !== $userId) {
                $pdo->rollBack();
                throw new Exception("Anda tidak memiliki akses ke order ini.", 403);
            }
            if (strtoupper((string) $order['status']) !== 'UNPAID') {
                $pdo->rollBack();
                throw new Exception("Metode pembayaran hanya dapat diubah untuk order berstatus UNPAID.", 422);
            }
            if (strtotime((string) $order['expires_at']) <= time()) {
                $pdo->rollBack();
                throw new Exception("Waktu pembayaran untuk order ini telah habis.", 410);
            }

            $orderId = (int) $order['id'];

            // Ambil item kursi & harga dasar
            $itemsStmt = $pdo->prepare("
                SELECT oi.seat_id, oi.price, s.row_label, s.seat_number
                FROM order_items oi
                JOIN seats s ON s.id = oi.seat_id
                WHERE oi.order_id = ?
                ORDER BY oi.id ASC
            ");
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items)) {
                $pdo->rollBack();
                throw new Exception("Rincian kursi order tidak ditemukan.", 404);
            }

            $subtotal = 0.0;
            $itemDetails = [];
            foreach ($items as $it) {
                $price = (float) $it['price'];
                $subtotal += $price;
                $itemDetails[] = [
                    'id'       => (string) $it['seat_id'],
                    'price'    => $price,
                    'quantity' => 1,
                    'name'     => 'Kursi ' . $it['row_label'] . $it['seat_number'],
                ];
            }

            $feeCalc = MidtransService::calculateAdminFee($subtotal, $channel);
            $paymentChannel = $feeCalc['payment_method'];
            $adminFee = $feeCalc['admin_fee'];
            $totalAmount = $feeCalc['total_amount'];

            if ($adminFee > 0) {
                $feeLabel = $paymentChannel === MidtransService::METHOD_QRIS
                    ? 'Biaya Admin QRIS (0.7%)'
                    : 'Biaya Admin ' . strtoupper($paymentChannel) . ' VA';
                $itemDetails[] = [
                    'id'       => 'ADMIN-FEE',
                    'price'    => $adminFee,
                    'quantity' => 1,
                    'name'     => $feeLabel,
                ];
            }

            // Ambil info user untuk customer_details Midtrans
            $userStmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE id = ? LIMIT 1");
            $userStmt->execute([$userId]);
            $userRow = $userStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $customer = [
                'name'  => (string) ($userRow['name'] ?? 'Customer Nexus'),
                'email' => (string) ($userRow['email'] ?? 'customer@nexus.local'),
                'phone' => (string) ($userRow['phone'] ?: '081234567890'),
            ];

            // Gunakan order_id unik untuk charge ulang di Midtrans Core API
            $midtransOrderId = $orderNumber . '-R' . strtoupper(bin2hex(random_bytes(2)));
            $midtrans = new MidtransService();
            $chargeResult = $midtrans->chargeCoreTransaction($paymentChannel, $midtransOrderId, $totalAmount, $itemDetails, $customer);

            $nowStr = date('Y-m-d H:i:s');
            $updateOrder = $pdo->prepare("UPDATE orders SET total_amount = ?, updated_at = ? WHERE id = ?");
            $updateOrder->execute([$totalAmount, $nowStr, $orderId]);

            $storedPaymentMeta = [
                'channel'           => $paymentChannel,
                'midtrans_order_id' => $midtransOrderId,
                'subtotal'          => $subtotal,
                'admin_fee'         => $adminFee,
                'total_amount'      => $totalAmount,
                'qr_string'         => $chargeResult['qr_string'],
                'qr_url'            => $chargeResult['qr_url'],
                'va_number'         => $chargeResult['va_number'],
                'bank'              => $chargeResult['bank'],
                'expiry_time'       => $chargeResult['expiry_time'],
                'midtrans_raw'      => $chargeResult['raw_response'],
            ];

            $existingPayStmt = $pdo->prepare("SELECT id FROM payments WHERE order_id = ? LIMIT 1");
            $existingPayStmt->execute([$orderId]);
            $existingPayId = $existingPayStmt->fetchColumn();

            $metaJson = json_encode($storedPaymentMeta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($existingPayId) {
                $payUpdate = $pdo->prepare("
                    UPDATE payments
                    SET payment_type = ?, transaction_status = ?, midtrans_transaction_id = ?, gross_amount = ?, raw_response_json = ?, updated_at = ?
                    WHERE id = ?
                ");
                $payUpdate->execute([
                    $chargeResult['payment_type'],
                    $chargeResult['transaction_status'],
                    $chargeResult['midtrans_transaction_id'],
                    $totalAmount,
                    $metaJson,
                    $nowStr,
                    (int) $existingPayId,
                ]);
            } else {
                $payInsert = $pdo->prepare("
                    INSERT INTO payments (order_id, snap_token, payment_type, transaction_status, midtrans_transaction_id, gross_amount, raw_response_json, created_at, updated_at)
                    VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)
                ");
                $payInsert->execute([
                    $orderId,
                    $chargeResult['payment_type'],
                    $chargeResult['transaction_status'],
                    $chargeResult['midtrans_transaction_id'],
                    $totalAmount,
                    $metaJson,
                    $nowStr,
                    $nowStr,
                ]);
            }

            $pdo->commit();

            $remainingSeconds = max(0, strtotime((string) $order['expires_at']) - time());

            return [
                'order_number'        => $orderNumber,
                'payment_method'      => $paymentChannel,
                'subtotal'            => $subtotal,
                'admin_fee'           => $adminFee,
                'total_amount'        => $totalAmount,
                'expires_at'          => (string) $order['expires_at'],
                'expires_in_seconds'  => $remainingSeconds,
                'payment_instruction' => [
                    'channel'     => $paymentChannel,
                    'qr_string'   => $chargeResult['qr_string'],
                    'qr_url'      => $chargeResult['qr_url'],
                    'va_number'   => $chargeResult['va_number'],
                    'bank'        => $chargeResult['bank'],
                    'expiry_time' => $chargeResult['expiry_time'],
                ],
            ];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
