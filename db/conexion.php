<?php
// ============================================================
//  TRIMLY · Conexión unificada a SQL Server
//  Usado por TODOS los módulos: SuperAdmin, BarberoPanel, User
// ============================================================

$serverName = "localhost\\SQLEXPRESS";
$database   = "BarberiaReservas";
$username   = "DavidDaniel";
$password   = "Karatekid08";

error_reporting(0);
ini_set('display_errors', 0);

try {
    $conn = new PDO(
        "sqlsrv:Server=$serverName;Database=$database",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::SQLSRV_ATTR_ENCODING    => PDO::SQLSRV_ENCODING_UTF8,
        ]
    );
    $conn->exec("SET LANGUAGE 'Spanish'");
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] DB Error: " . $e->getMessage() . "\n", 3, __DIR__ . "/error.log");
    die(json_encode(['error' => 'Error de conexión. Intente más tarde.']));
}
