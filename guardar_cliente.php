<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    $direccion = trim($_POST['direccion']);
    $zona_id = $_POST['zona_id'];
    $telefonos = $_POST['telefonos'] ?? [];

    if (empty($direccion) || empty($zona_id) || count($telefonos) == 0) {
        http_response_code(400);
        echo "Faltan datos obligatorios.";
        exit;
    }

    try {
        $conn->beginTransaction();

        if ($id) {
            // Actualizar cliente
            $stmt = $conn->prepare("UPDATE clientes SET direccion = :direccion, zona_id = :zona_id WHERE id = :id");
            $stmt->execute([
                ':direccion' => $direccion,
                ':zona_id' => $zona_id,
                ':id' => $id
            ]);

            // Borrar teléfonos antiguos
            $stmt = $conn->prepare("DELETE FROM telefonos_cliente WHERE cliente_id = :id");
            $stmt->execute([':id' => $id]);

            $cliente_id = $id;
        } else {
            // Insertar nuevo cliente
            $stmt = $conn->prepare("INSERT INTO clientes (direccion, zona_id, activo) VALUES (:direccion, :zona_id, 1)");
            $stmt->execute([
                ':direccion' => $direccion,
                ':zona_id' => $zona_id
            ]);
            $cliente_id = $conn->lastInsertId();
        }

        // Insertar teléfonos nuevos
        $stmtTel = $conn->prepare("INSERT INTO telefonos_cliente (cliente_id, telefono) VALUES (:cliente_id, :telefono)");
        foreach ($telefonos as $tel) {
            $tel = trim($tel);
            if ($tel !== '') {
                $stmtTel->execute([
                    ':cliente_id' => $cliente_id,
                    ':telefono' => $tel
                ]);
            }
        }

        $conn->commit();
        header("Location: clientes.php");
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        echo "Error al guardar: " . $e->getMessage();
    }
} else {
    http_response_code(405);
    echo "Método no permitido";
}
