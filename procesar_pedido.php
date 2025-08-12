<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'msg' => 'No autorizado']);
    exit;
}
include 'conexion.php';

$cliente_id = $_POST['cliente_id'] ?? null;
$cantidades = $_POST['cantidades'] ?? [];

if (!$cliente_id) {
    echo json_encode(['success' => false, 'msg' => 'Cliente no seleccionado']);
    exit;
}

// Insertar pedido
$stmt = $conn->prepare("INSERT INTO pedidos (cliente_id) VALUES (?)");
$stmt->execute([$cliente_id]);
$pedido_id = $conn->lastInsertId();

// Obtener datos cliente
$stmt = $conn->prepare("SELECT direccion FROM clientes WHERE id = ?");
$stmt->execute([$cliente_id]);
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);
$direccion = $cliente['direccion'] ?? '';

$detalle = [];

foreach ($cantidades as $producto_id => $cantidad) {
    if ($cantidad > 0) {
        // Obtener nombre producto
        $stmt = $conn->prepare("SELECT nombre FROM productos WHERE id = ?");
        $stmt->execute([$producto_id]);
        $nombre_producto = $stmt->fetchColumn();

        // Obtener precio del producto para el cliente
        $stmt = $conn->prepare("SELECT precio FROM precios_zona pz 
                               JOIN clientes c ON pz.zona_id = c.zona_id
                               WHERE c.id = ? AND pz.producto_id = ?");
        $stmt->execute([$cliente_id, $producto_id]);
        $precio = $stmt->fetchColumn() ?: 0;

        // Insertar detalle del pedido
        $stmt = $conn->prepare("INSERT INTO pedido_detalle (pedido_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
        $stmt->execute([$pedido_id, $producto_id, $cantidad, $precio]);

        $detalle[] = "{$cantidad} {$nombre_producto}";
    }
}

echo json_encode([
    'success' => true,
    'direccion' => $direccion,
    'detalle' => $detalle
]);
exit;
