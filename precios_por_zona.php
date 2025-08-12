<?php
require 'conexion.php';

$cliente_id = $_GET['cliente_id'] ?? 0;

$stmt = $conn->prepare("SELECT zona_id FROM clientes WHERE id = ?");
$stmt->execute([$cliente_id]);
$zona_id = $stmt->fetchColumn();

$precios = [];

if ($zona_id) {
    $stmt = $conn->prepare("SELECT producto_id, precio FROM precios_zona WHERE zona_id = ?");
    $stmt->execute([$zona_id]);
    foreach ($stmt as $row) {
        $precios[$row['producto_id']] = (float) $row['precio'];
    }
}

echo json_encode($precios);
