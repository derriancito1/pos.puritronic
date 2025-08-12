<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $accion = $_POST['accion'] ?? null;

    if (!$id || !in_array($accion, ['baja', 'alta'])) {
        http_response_code(400);
        echo "Datos inválidos";
        exit;
    }

    $activo = $accion === 'alta' ? 1 : 0;
    $stmt = $conn->prepare("UPDATE clientes SET activo = :activo WHERE id = :id");
    $stmt->execute([':activo' => $activo, ':id' => $id]);

    echo "ok";
} else {
    http_response_code(405);
    echo "Método no permitido";
}
