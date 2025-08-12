<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
include 'conexion.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: clientes.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Actualizar dirección (si tienes ese campo en clientes)
    $direccion = $_POST['direccion'] ?? '';

    $stmt = $conn->prepare("UPDATE clientes SET direccion = ? WHERE id = ?");
    $stmt->execute([$direccion, $id]);

    // Eliminar teléfonos actuales para luego insertar los nuevos
    $stmtDel = $conn->prepare("DELETE FROM telefonos_cliente WHERE cliente_id = ?");
    $stmtDel->execute([$id]);

    $telefonos = $_POST['telefonos'] ?? [];
    $stmtIns = $conn->prepare("INSERT INTO telefonos_cliente (cliente_id, telefono) VALUES (?, ?)");
    foreach ($telefonos as $tel) {
        $tel = trim($tel);
        if ($tel !== '') {
            $stmtIns->execute([$id, $tel]);
        }
    }
    header("Location: clientes.php");
    exit;
}

// Obtener cliente
$stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->execute([$id]);
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener teléfonos
$stmt = $conn->prepare("SELECT telefono FROM telefonos_cliente WHERE cliente_id = ?");
$stmt->execute([$id]);
$telefonos = $stmt->fetchAll(PDO::FETCH_COLUMN);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Editar Cliente</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .telefono { display: flex; gap: 10px; margin-bottom: 5px; }
    </style>
</head>
<body>
<h2>Editar Cliente #<?= htmlspecialchars($id) ?></h2>

<form method="POST" action="">
    <label>Dirección:</label><br>
    <input type="text" name="direccion" value="<?= htmlspecialchars($cliente['direccion'] ?? '') ?>"><br><br>

    <label>Teléfonos:</label><br>
    <div id="telefonos">
        <?php foreach ($telefonos as $tel): ?>
            <div class="telefono">
                <input type="text" name="telefonos[]" value="<?= htmlspecialchars($tel) ?>" required>
                <button type="button" onclick="$(this).parent().remove()">-</button>
            </div>
        <?php endforeach; ?>
        <div class="telefono">
            <input type="text" name="telefonos[]" required>
            <button type="button" onclick="$(this).parent().remove()">-</button>
        </div>
    </div>
    <button type="button" onclick="agregarTelefono()">+</button><br><br>

    <button type="submit">Guardar Cambios</button>
</form>

<script>
function agregarTelefono() {
    $('#telefonos').append(`
        <div class="telefono">
            <input type="text" name="telefonos[]" required>
            <button type="button" onclick="$(this).parent().remove()">-</button>
        </div>
    `);
}
</script>
</body>
</html>
