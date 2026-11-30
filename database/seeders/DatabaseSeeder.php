<?php

declare(strict_types=1);

namespace Database\Seeders;

use Core\Database\Connection;
use PDO;

/**
 * Class DatabaseSeeder
 *
 * Seeder utama yang mengorkestrasi seluruh seeder aplikasi
 * dalam satu kali eksekusi (RoleSeeder, CinemaSeeder, dst).
 */
class DatabaseSeeder
{
    public static function run(?PDO $pdo = null): void
    {
        $pdo ??= Connection::getPdo();

        $seeders = [
            RoleSeeder::class   => __DIR__ . '/RoleSeeder.php',
            CinemaSeeder::class => __DIR__ . '/CinemaSeeder.php',
        ];

        foreach ($seeders as $class => $file) {
            require_once $file;
            $class::run($pdo);
        }
    }
}
