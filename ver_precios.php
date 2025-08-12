<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'config.php';

// Obtener zonas activas
$zonas = $pdo->query("SELECT * FROM zonas WHERE activo = 1")->fetchAll();

// Obtener productos
$productos = $pdo->query("SELECT * FROM productos")->fetchAll();

// Obtener precios por zona y producto
$stmt = $pdo->prepare("SELECT * FROM precios_zona");
$stmt->execute();
$precios = $stmt->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_UNIQUE);

// Organizar precios por zona
$preciosPorZona = [];
foreach ($precios as $row) {
    $zonaId = $row['zona_id'];
    if (!isset($preciosPorZona[$zonaId])) {
        $preciosPorZona[$zonaId] = [];
    }
    $preciosPorZona[$zonaId][$row['producto_id']] = $row['precio'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Precios por Zona y Producto</title>
<style>
    body { font-family: Arial, sans-serif; }
    table { border-collapse: collapse; width: 90%; margin-bottom: 20px; }
    th, td { border: 1px solid #ccc; padding: 8px; }
    th { background: #eee; }
    h2 { margin-top: 40px; }
</style>
</head>
<body>

<h1>Precios por Zona y Producto</h1>

<?php foreach ($zonas as $zona): ?>
    <h2>Zona: <?= htmlspecialchars($zona['nombre']) ?></h2>
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): 
                $precio = $preciosPorZona[$zona['id']][$producto['id']] ?? 'No asignado';
            ?>
            <tr>
                <td><?= htmlspecialchars($producto['nombre']) ?></td>
                <td><?= is_numeric($precio) ? '$'.number_format($precio, 2) : $precio ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>

</body>
</html>

