<?php

declare(strict_types=1);

namespace App\Handlers\Admin;

use App\Handlers\Controller;
use Core\Database\Connection;
use Core\Http\Request;
use Core\Http\Response;
use PDO;

/**
 * Class UserController (Admin)
 *
 * Pengendali CRUD data pengguna (Admin & Customer) untuk Administrator.
 */
class UserController extends Controller
{
    private const VALID_ROLES = ['admin', 'customer'];

    public function index(Request $request): Response
    {
        $pdo = Connection::getPdo();

        $users = $pdo->query("
            SELECT u.id, u.name, u.email, u.role, u.role_id, u.phone,
                   u.email_verified_at, u.created_at, u.updated_at,
                   COUNT(o.id) AS total_orders
            FROM users u
            LEFT JOIN orders o ON o.user_id = u.id
            GROUP BY u.id
            ORDER BY u.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        return Response::json([
            'status' => 'success',
            'data'   => $users,
        ]);
    }

    public function store(Request $request): Response
    {
        $name     = trim((string) $request->input('name', ''));
        $email    = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $role     = strtolower(trim((string) $request->input('role', 'customer')));
        $phone    = trim((string) $request->input('phone', ''));
        $verified = (int) $request->input('is_verified', 1);

        if (empty($name) || empty($email) || empty($password)) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Nama, email, dan password wajib diisi.',
            ], 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Format email tidak valid.',
            ], 422);
        }

        if (strlen($password) < 6) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Password minimal 6 karakter.',
            ], 422);
        }

        if (!in_array($role, self::VALID_ROLES, true)) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Role tidak valid. Pilih admin atau customer.',
            ], 422);
        }

        $pdo = Connection::getPdo();
        $dup = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $dup->execute([$email]);
        if ($dup->fetch()) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Email sudah terdaftar.',
            ], 422);
        }

        $now        = date('Y-m-d H:i:s');
        $roleId     = $role === 'admin' ? 1 : 2;
        $verifiedAt = $verified === 1 ? $now : null;
        $hash       = password_hash($password, PASSWORD_DEFAULT);

        $ins = $pdo->prepare("
            INSERT INTO users (name, email, password, role, role_id, phone, email_verified_at, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([$name, $email, $hash, $role, $roleId, $phone, $verifiedAt, $now, $now]);
        $newId = (int) $pdo->lastInsertId();

        return Response::json([
            'status'  => 'success',
            'message' => 'User berhasil ditambahkan.',
            'data'    => $this->fetchSafeUser($pdo, $newId),
        ], 201);
    }

    public function update(Request $request, string $id): Response
    {
        $pdo    = Connection::getPdo();
        $userId = (int) $id;

        $existing = $pdo->prepare("SELECT id, email_verified_at FROM users WHERE id = ?");
        $existing->execute([$userId]);
        $current = $existing->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            return Response::json(['status' => 'error', 'message' => 'User tidak ditemukan.'], 404);
        }

        $fields = [];
        $params = [];

        if ($request->has('name')) {
            $name = trim((string) $request->input('name'));
            if (empty($name)) {
                return Response::json(['status' => 'error', 'message' => 'Nama tidak boleh kosong.'], 422);
            }
            $fields[] = 'name = ?';
            $params[] = $name;
        }

        if ($request->has('email')) {
            $email = strtolower(trim((string) $request->input('email')));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return Response::json(['status' => 'error', 'message' => 'Format email tidak valid.'], 422);
            }
            $dup = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $dup->execute([$email, $userId]);
            if ($dup->fetch()) {
                return Response::json(['status' => 'error', 'message' => 'Email sudah dipakai user lain.'], 422);
            }
            $fields[] = 'email = ?';
            $params[] = $email;
        }

        if ($request->has('role')) {
            $role = strtolower(trim((string) $request->input('role')));
            if (!in_array($role, self::VALID_ROLES, true)) {
                return Response::json(['status' => 'error', 'message' => 'Role tidak valid.'], 422);
            }
            $fields[] = 'role = ?';
            $params[] = $role;
            $fields[] = 'role_id = ?';
            $params[] = $role === 'admin' ? 1 : 2;
        }

        if ($request->has('phone')) {
            $fields[] = 'phone = ?';
            $params[] = trim((string) $request->input('phone'));
        }

        if ($request->has('is_verified')) {
            $isVerified = (int) $request->input('is_verified');
            $fields[] = 'email_verified_at = ?';
            $params[] = $isVerified === 1 ? ($current['email_verified_at'] ?: date('Y-m-d H:i:s')) : null;
        }

        $newPassword = (string) $request->input('password', '');
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                return Response::json(['status' => 'error', 'message' => 'Password minimal 6 karakter.'], 422);
            }
            $fields[] = 'password = ?';
            $params[] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            return Response::json(['status' => 'error', 'message' => 'Tidak ada data yang diubah.'], 422);
        }

        $fields[] = 'updated_at = ?';
        $params[] = date('Y-m-d H:i:s');
        $params[] = $userId;

        $pdo->prepare("UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

        return Response::json([
            'status'  => 'success',
            'message' => 'Data user berhasil diperbarui.',
            'data'    => $this->fetchSafeUser($pdo, $userId),
        ]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $pdo    = Connection::getPdo();
        $userId = (int) $id;

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        $sessionUser = $_SESSION['user'] ?? null;
        $currentId   = is_array($sessionUser)
            ? (int) ($sessionUser['id'] ?? 0)
            : (is_object($sessionUser) ? (int) ($sessionUser->id ?? 0) : 0);

        if ($currentId > 0 && $currentId === $userId) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.',
            ], 422);
        }

        $check = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $check->execute([$userId]);
        if (!$check->fetch()) {
            return Response::json(['status' => 'error', 'message' => 'User tidak ditemukan.'], 404);
        }

        $ordCheck = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
        $ordCheck->execute([$userId]);
        $orderCount = (int) $ordCheck->fetchColumn();
        if ($orderCount > 0) {
            return Response::json([
                'status'  => 'error',
                'message' => "User tidak dapat dihapus — masih memiliki {$orderCount} riwayat transaksi.",
            ], 422);
        }

        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);

        return Response::json([
            'status'  => 'success',
            'message' => 'User berhasil dihapus.',
        ]);
    }

    /**
     * @return array<string, mixed>|false
     */
    private function fetchSafeUser(PDO $pdo, int $id): array|false
    {
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.email, u.role, u.role_id, u.phone,
                   u.email_verified_at, u.created_at, u.updated_at,
                   COUNT(o.id) AS total_orders
            FROM users u
            LEFT JOIN orders o ON o.user_id = u.id
            WHERE u.id = ?
            GROUP BY u.id
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
