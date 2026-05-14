<?php
// config/database.php

$host = 'localhost';
$dbname = 'sis_financiero';
$username = 'root';
$password = ''; // Default for WAMP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Establecer el modo de error PDO a excepción
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("ERROR: No se pudo conectar a la base de datos. " . $e->getMessage());
}
?>
