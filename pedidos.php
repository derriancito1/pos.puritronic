<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'config.php';

$stmt = $pdo->query("SELECT p.id, c.nombre AS cliente, p.fecha FROM pedidos p JOIN clientes c ON p.cliente_id = c.id ORDER BY p.fecha DESC");
$pedidos = $stmt->fetchAll();
?>

<h2>Lista de pedidos</h2>
<ul>
<?php foreach ($pedidos as $p): ?>
    <li>
        <strong><?= $p['cliente'] ?></strong> - <?= $p['fecha'] ?> - 
        <a href="ver_pedido.php?id=<?= $p['id'] ?>">Ver</a>
    </li>
<?php endforeach; ?>
</ul>
