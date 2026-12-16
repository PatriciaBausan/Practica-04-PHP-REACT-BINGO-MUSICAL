<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    // Si ya existe una conexión, la reutilizamos.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'mariadb';
    $base = getenv('DB_NAME') ?: 'bingo';
    $usuario = getenv('DB_USER') ?: '';
    $password = getenv('DB_PASSWORD') ?: '';

    try {
        $pdo = new PDO(
            "mysql:host=$host;dbname=$base;charset=utf8mb4",
            $usuario,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException $e) {
        error_log('[bingo] MariaDB: ' . $e->getMessage());

        throw new ErrorApi(
            'La base de datos no está disponible',
            503,
            'db_unavailable'
        );
    }

    return $pdo;
}
