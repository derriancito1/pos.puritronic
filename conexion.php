<?php

$host = 'localhost';
$db   = 'torsc214_JRR_purificadora';
$user = 'torsc214_JRR_purificadora';
$pass = 'sU4adVDA8XR=';
$charset = 'utf8mb4';

try {
    $conn = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Error en la conexión: " . $e->getMessage();
    exit;
}
?>