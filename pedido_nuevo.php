<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'config.php';

$clientes = $pdo->query("SELECT * FROM clientes")->fetchAll();
$productos = $pdo->query("SELECT * FROM productos")->fetchAll();

$cliente_id = $_GET['cliente_id'] ?? null;
$precios = [];
$direccion = '';

if ($cliente_id) {
    $stmt = $pdo->prepare("SELECT producto_id, precio FROM precios_cliente WHERE cliente_id = ?");
    $stmt->execute([$cliente_id]);
    foreach ($stmt->fetchAll() as $row) {
        $precios[$row['producto_id']] = $row['precio'];
    }

    $stmt = $pdo->prepare("SELECT direccion FROM clientes WHERE id = ?");
    $stmt->execute([$cliente_id]);
    $direccion = $stmt->fetchColumn();
}
?>

<h2>Nuevo Pedido</h2>
<form method="GET">
    <label>Selecciona cliente:</label>
    <select name="cliente_id" onchange="this.form.submit()">
        <option value="">-- Selecciona --</option>
        <?php foreach ($clientes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $cliente_id == $c['id'] ? 'selected' : '' ?>>
                <?= $c['direccion'] ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($cliente_id): ?>
    <h3>Dirección del cliente: <?= htmlspecialchars($direccion) ?></h3>

    <form method="POST" action="pedido_guardado.php">
        <input type="hidden" name="cliente_id" value="<?= $cliente_id ?>">
        <table border="1" id="tabla-productos">
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Cantidad</th>
                <th>Total</th>
            </tr>
            <?php foreach ($productos as $p): 
                $precio = $precios[$p['id']] ?? 0;
            ?>
                <tr>
                    <td><?= htmlspecialchars($p['nombre']) ?></td>
                    <td>$<?= number_format($precio, 2) ?></td>
                    <td>
                        <input type="number" name="cantidades[<?= $p['id'] ?>]" min="0" value="0"
                               onchange="calcularTotal(this, <?= $precio ?>)">
                    </td>
                    <td class="total-producto">$0.00</td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3" style="text-align: right;"><strong>Total del pedido:</strong></td>
                <td id="total-general"><strong>$0.00</strong></td>
            </tr>
        </table>
        <button type="submit">Registrar pedido</button>
    </form>

    <script>
        function calcularTotal(input, precio) {
            const fila = input.closest('tr');
            const cantidad = parseFloat(input.value) || 0;
            const totalProducto = cantidad * precio;
            fila.querySelector('.total-producto').innerText = `$${totalProducto.toFixed(2)}`;
            actualizarTotalGeneral();
        }

        function actualizarTotalGeneral() {
            let total = 0;
            document.querySelectorAll('.total-producto').forEach(td => {
                const valor = parseFloat(td.innerText.replace('$', '')) || 0;
                total += valor;
            });
            document.getElementById('total-general').innerHTML = `<strong>$${total.toFixed(2)}</strong>`;
        }
    </script>
<?php endif; ?>
