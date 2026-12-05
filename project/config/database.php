<?php

/**
 * Membuat koneksi PDO. Nilai koneksi dapat diatur melalui environment
 * agar kredensial lokal tidak perlu ditulis ke source code.
 */
function createDatabaseConnection(): PDO
{
    // Variabel lingkungan memudahkan konfigurasi tiap komputer tanpa mengubah source.
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $database = getenv('DB_NAME') ?: 'upi_event_manager';
    $username = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASS') ?: '';

    $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

    // Exception membuat kegagalan query dapat ditangani router; native prepare
    // menghindari interpolasi nilai input ke dalam SQL.
    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
