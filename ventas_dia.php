<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'conexion.php';

// Fecha seleccionada por GET o por defecto hoy
$fecha_consulta = $_GET['fecha'] ?? date('Y-m-d');

// Consulta principal: pedidos del día, con cliente y zona
$sql = "
    SELECT 
        p.id AS pedido_id,
        p.fecha,
        c.direccion,
        c.zona_id,
        z.nombre AS zona_nombre
    FROM pedidos p
    INNER JOIN clientes c ON p.cliente_id = c.id
    LEFT JOIN zonas z ON c.zona_id = z.id
    WHERE DATE(p.fecha) = ?
    ORDER BY p.fecha ASC
";
$stmt = $conn->prepare($sql);
$stmt->execute([$fecha_consulta]);
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>Ventas del Día <?= htmlspecialchars($fecha_consulta) ?></title>
<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    h2 { margin-bottom: 0; }
    label { font-weight: bold; }
    table { border-collapse: collapse; width: 100%; margin-top: 10px; }
    th, td { border: 1px solid #ccc; padding: 6px; text-align: center; }
    th { background-color: #007BFF; color: white; }
    .pedido-container { margin-bottom: 30px; border: 1px solid #aaa; padding: 10px; border-radius: 6px; }
    .pedido-header { margin-bottom: 10px; }
    .total-pedido { font-weight: bold; text-align: right; margin-top: 6px; }
</style>
</head>
<body>

<h2>Ventas del Día: <?= htmlspecialchars($fecha_consulta) ?></h2>

<form method="get" style="margin-bottom:20px;">
    <label for="fecha">Seleccionar fecha:</label>
    <input type="date" id="fecha" name="fecha" value="<?= htmlspecialchars($fecha_consulta) ?>" />
    <button type="submit">Consultar</button>
</form>

<?php if (count($pedidos) === 0): ?>
    <p>No se encontraron ventas para esta fecha.</p>
<?php else: ?>

    <?php foreach ($pedidos as $pedido): ?>
        <div class="pedido-container">
            <div class="pedido-header">
                
                <strong>Fecha:</strong> <?= $pedido['fecha'] ?> |
                <strong>Cliente:</strong> <?= htmlspecialchars($pedido['direccion']) ?> 
                
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unitario</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Traer detalle de productos para este pedido con precio aplicado
                $sql_detalle = "
                    SELECT 
                        pr.nombre,
                        pd.cantidad,
                        pd.precio_unitario,
                        (pd.cantidad * pd.precio_unitario) AS subtotal
                    FROM pedido_detalle pd
                    INNER JOIN productos pr ON pd.producto_id = pr.id
                    WHERE pd.pedido_id = ?
                ";
                $stmt_detalle = $conn->prepare($sql_detalle);
                $stmt_detalle->execute([$pedido['pedido_id']]);
                $detalles = $stmt_detalle->fetchAll(PDO::FETCH_ASSOC);

                $total_pedido = 0;
                foreach ($detalles as $d):
                    $total_pedido += $d['subtotal'];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($d['nombre']) ?></td>
                        <td><?= $d['cantidad'] ?></td>
                        <td>$<?= number_format($d['precio_unitario'], 2) ?></td>
                        <td>$<?= number_format($d['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="total-pedido">Total Pedido: $<?= number_format($total_pedido, 2) ?></div>
        </div>
    <?php endforeach; ?>

<?php endif; ?>

</body>
</html>
