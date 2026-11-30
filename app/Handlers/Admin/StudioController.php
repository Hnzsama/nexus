<?php

declare(strict_types=1);

namespace App\Handlers\Admin;

use App\Handlers\Controller;
use Core\Database\Connection;
use Core\Http\Request;
use Core\Http\Response;
use PDO;

/**
 * Class StudioController (Admin)
 *
 * Pengendali CRUD data master studio untuk Administrator.
 * Studio merupakan ruang tayang dalam satu cabang bioskop.
 */
class StudioController extends Controller
{
    private const VALID_TYPES = ['REGULAR', 'PREMIERE', 'IMAX', 'DELUXE', 'SWEETBOX', '4DX'];

    public function index(Request $request): Response
    {
        $pdo = Connection::getPdo();

        $studios = $pdo->query("
            SELECT s.id, s.name, s.studio_type, s.capacity,
                   s.cinema_id, c.name AS cinema_name, c.code AS cinema_code,
                   s.created_at, s.updated_at
            FROM studios s
            JOIN cinemas c ON c.id = s.cinema_id
            ORDER BY c.name ASC, s.name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        return Response::json([
            'status' => 'success',
            'data'   => $studios,
        ]);
    }

    public function store(Request $request): Response
    {
        $cinemaId   = (int) $request->input('cinema_id', 0);
        $name       = trim((string) $request->input('name', ''));
        $studioType = strtoupper(trim((string) $request->input('studio_type', 'REGULAR')));
        $capacity   = (int) $request->input('capacity', 0);

        if ($cinemaId <= 0 || empty($name) || $capacity <= 0) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Bioskop, nama studio, dan kapasitas wajib diisi.',
            ], 422);
        }

        if (!in_array($studioType, self::VALID_TYPES, true)) {
            return Response::json([
                'status'  => 'error',
                'message' => 'Tipe studio tidak valid. Pilih: ' . implode(', ', self::VALID_TYPES),
            ], 422);
        }

        $pdo = Connection::getPdo();

        // Pastikan cinema_id valid
        $cinema = $pdo->prepare("SELECT id FROM cinemas WHERE id = ?");
        $cinema->execute([$cinemaId]);
        if (!$cinema->fetch()) {
            return Response::json(['status' => 'error', 'message' => 'Bioskop tidak ditemukan.'], 404);
        }

        // Cek duplikat nama di bioskop yang sama
        $dup = $pdo->prepare("SELECT id FROM studios WHERE cinema_id = ? AND name = ?");
        $dup->execute([$cinemaId, $name]);
        if ($dup->fetch()) {
            return Response::json([
                'status'  => 'error',
                'message' => "Studio '{$name}' sudah ada di bioskop ini.",
            ], 422);
        }

        $now = date('Y-m-d H:i:s');
        $ins = $pdo->prepare("
            INSERT INTO studios (cinema_id, name, studio_type, capacity, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([$cinemaId, $name, $studioType, $capacity, $now, $now]);
        $newId = (int) $pdo->lastInsertId();

        $row = $pdo->prepare("
            SELECT s.id, s.name, s.studio_type, s.capacity,
                   s.cinema_id, c.name AS cinema_name, c.code AS cinema_code,
                   s.created_at, s.updated_at
            FROM studios s JOIN cinemas c ON c.id = s.cinema_id
            WHERE s.id = ?
        ");
        $row->execute([$newId]);

        return Response::json([
            'status'  => 'success',
            'message' => 'Studio berhasil ditambahkan.',
            'data'    => $row->fetch(PDO::FETCH_ASSOC),
        ], 201);
    }

    public function update(Request $request, string $id): Response
    {
        $pdo = Connection::getPdo();
        $stId = (int) $id;

        $check = $pdo->prepare("SELECT id FROM studios WHERE id = ?");
        $check->execute([$stId]);
        if (!$check->fetch()) {
            return Response::json(['status' => 'error', 'message' => 'Studio tidak ditemukan.'], 404);
        }

        $fields = [];
        $params = [];

        if ($request->has('cinema_id')) {
            $cinemaId = (int) $request->input('cinema_id');
            $c = $pdo->prepare("SELECT id FROM cinemas WHERE id = ?");
            $c->execute([$cinemaId]);
            if (!$c->fetch()) {
                return Response::json(['status' => 'error', 'message' => 'Bioskop tidak ditemukan.'], 404);
            }
            $fields[] = 'cinema_id = ?';
            $params[] = $cinemaId;
        }

        if ($request->has('name')) {
            $fields[] = 'name = ?';
            $params[] = trim((string) $request->input('name'));
        }

        if ($request->has('studio_type')) {
            $studioType = strtoupper(trim((string) $request->input('studio_type')));
            if (!in_array($studioType, self::VALID_TYPES, true)) {
                return Response::json([
                    'status'  => 'error',
                    'message' => 'Tipe studio tidak valid.',
                ], 422);
            }
            $fields[] = 'studio_type = ?';
            $params[] = $studioType;
        }

        if ($request->has('capacity')) {
            $cap = (int) $request->input('capacity');
            if ($cap <= 0) {
                return Response::json(['status' => 'error', 'message' => 'Kapasitas harus lebih dari 0.'], 422);
            }
            $fields[] = 'capacity = ?';
            $params[] = $cap;
        }

        if (empty($fields)) {
            return Response::json(['status' => 'error', 'message' => 'Tidak ada data yang diubah.'], 422);
        }

        $fields[] = 'updated_at = ?';
        $params[] = date('Y-m-d H:i:s');
        $params[] = $stId;

        $pdo->prepare("UPDATE studios SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

        $row = $pdo->prepare("
            SELECT s.id, s.name, s.studio_type, s.capacity,
                   s.cinema_id, c.name AS cinema_name, c.code AS cinema_code,
                   s.created_at, s.updated_at
            FROM studios s JOIN cinemas c ON c.id = s.cinema_id
            WHERE s.id = ?
        ");
        $row->execute([$stId]);

        return Response::json([
            'status'  => 'success',
            'message' => 'Studio berhasil diperbarui.',
            'data'    => $row->fetch(PDO::FETCH_ASSOC),
        ]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $pdo  = Connection::getPdo();
        $stId = (int) $id;

        $check = $pdo->prepare("SELECT id FROM studios WHERE id = ?");
        $check->execute([$stId]);
        if (!$check->fetch()) {
            return Response::json(['status' => 'error', 'message' => 'Studio tidak ditemukan.'], 404);
        }

        // Cek apakah ada showtime aktif yang memakai studio ini
        $usedBy = $pdo->prepare("SELECT COUNT(*) FROM showtimes WHERE studio_id = ? AND status = 'ACTIVE'");
        $usedBy->execute([$stId]);
        $activeShowtimes = (int) $usedBy->fetchColumn();

        if ($activeShowtimes > 0) {
            return Response::json([
                'status'  => 'error',
                'message' => "Studio tidak dapat dihapus — masih ada {$activeShowtimes} jadwal aktif yang menggunakan studio ini.",
            ], 422);
        }

        $pdo->prepare("DELETE FROM studios WHERE id = ?")->execute([$stId]);

        return Response::json([
            'status'  => 'success',
            'message' => 'Studio berhasil dihapus.',
        ]);
    }
}
