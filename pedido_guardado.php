<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'config.php';

$cliente_id = $_POST['cliente_id'];
$cantidades = $_POST['cantidades'];

$pdo->beginTransaction();
$pdo->prepare("INSERT INTO pedidos (cliente_id) VALUES (?)")->execute([$cliente_id]);
$pedido_id = $pdo->lastInsertId();

$stmt_precio = $pdo->prepare("SELECT precio FROM precios_cliente WHERE cliente_id = ? AND producto_id = ?");
$stmt_nombre = $pdo->prepare("SELECT nombre FROM productos WHERE id = ?");
$detalle = [];

foreach ($cantidades as $producto_id => $cantidad) {
    if ($cantidad > 0) {
        $stmt_precio->execute([$cliente_id, $producto_id]);
        $precio = $stmt_precio->fetchColumn();
        $pdo->prepare("INSERT INTO pedido_detalle (pedido_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)")
            ->execute([$pedido_id, $producto_id, $cantidad, $precio]);

        $stmt_nombre->execute([$producto_id]);
        $nombre = $stmt_nombre->fetchColumn();
        $detalle[] = "$cantidad Garrafon(es) $nombre";
    }
}

$pdo->commit();

// Obtener cliente
$stmt = $pdo->prepare("SELECT direccion FROM clientes WHERE id = ?");
$stmt->execute([$cliente_id]);
$direccion = $stmt->fetchColumn();

$mensaje = $direccion . "\n" . implode("\n", $detalle);
$link = "https://wa.me/?text=" . urlencode($mensaje);

echo "<p>Pedido registrado.</p>";
echo "<a href='$link' target='_blank'>Enviar a WhatsApp</a><br>";
echo "<a href='pedido_nuevo.php'>Nuevo pedido</a>";
