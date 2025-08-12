<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

include 'conexion.php';

header('Content-Type: application/json');
$response = ['message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $id = intval($_POST['id'] ?? 0);

    if ($nombre === '') {
        $response['message'] = "El nombre no puede estar vacío.";
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE zonas SET nombre = :nombre WHERE id = :id");
            $stmt->execute([':nombre' => $nombre, ':id' => $id]);
            $response['message'] = "Zona actualizada correctamente.";
        } else {
            $stmt = $conn->prepare("INSERT INTO zonas (nombre, activo) VALUES (:nombre, 1)");
            $stmt->execute([':nombre' => $nombre]);
            $response['message'] = "Zona creada correctamente.";
        }
    }
    echo json_encode($response);
    exit;
}

if (isset($_GET['accion']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $accion = $_GET['accion'];

    if ($accion === 'baja') {
        $stmt = $conn->prepare("UPDATE zonas SET activo = 0 WHERE id = ?");
        $stmt->execute([$id]);
        $response['message'] = "Zona dada de baja.";
    } elseif ($accion === 'alta') {
        $stmt = $conn->prepare("UPDATE zonas SET activo = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $response['message'] = "Zona activada.";
    } elseif ($accion === 'eliminar') {
        $stmt = $conn->prepare("DELETE FROM zonas WHERE id = ?");
        $stmt->execute([$id]);
        $response['message'] = "Zona eliminada.";
    }
    echo json_encode($response);
    exit;
}

// Obtener zonas
$stmt = $conn->query("SELECT * FROM zonas ORDER BY nombre");
$zonas = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['zonas' => $zonas]);
