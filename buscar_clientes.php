<?php
require 'conexion.php';
$term = $_GET['term'] ?? '';
$clientes = [];

if ($term) {
    $stmt = $conn->prepare("SELECT id, direccion FROM clientes WHERE direccion LIKE ? AND activo = 1 order by id desc");
    $stmt->execute(["%$term%"]);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode($clientes);
