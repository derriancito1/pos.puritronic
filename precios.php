<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zona_id'], $_POST['precios'])) {
    $zona_id = intval($_POST['zona_id']);
    $precios = $_POST['precios'];

    $stmt = $conn->prepare("INSERT INTO precios_zona (zona_id, producto_id, precio) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE precio = VALUES(precio)");

    foreach ($precios as $producto_id => $precio) {
        $producto_id = intval($producto_id);
        if (is_numeric($precio) && $precio >= 0) {
            $stmt->execute([$zona_id, $producto_id, $precio]);
        }
    }

    echo "<div style='color:green; font-weight:bold; margin-bottom:15px;'>Precios guardados correctamente.</div>";
    exit;
}

if (isset($_GET['zona_id'])) {
    $zona_id = intval($_GET['zona_id']);
    $productos = $conn->query("SELECT id, nombre FROM productos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
    $precios_stmt = $conn->prepare("SELECT producto_id, precio FROM precios_zona WHERE zona_id = ?");
    $precios_stmt->execute([$zona_id]);
    $precios_guardados = $precios_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    echo '<table style="width:100%; border-collapse: collapse; margin-top:15px;">';
    echo '<thead><tr style="background:#007BFF; color:white;">';
    echo '<th style="padding:8px; border:1px solid #ccc; text-align:left;">Producto</th>';
    echo '<th style="padding:8px; border:1px solid #ccc; text-align:left; width:120px;">Precio</th>';
    echo '</tr></thead><tbody>';

    foreach ($productos as $p) {
        $id = $p['id'];
        $precio = isset($precios_guardados[$id]) ? $precios_guardados[$id] : '';
        echo '<tr>';
        echo '<td style="padding:8px; border:1px solid #ccc;">' . htmlspecialchars($p['nombre']) . '</td>';
        echo '<td style="padding:8px; border:1px solid #ccc;">';
        echo '<input type="number" step="0.01" min="0" name="precios[' . $id . ']" value="' . htmlspecialchars($precio) . '" placeholder="Precio" required style="width:100%;">';
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';

    echo '<button type="submit" style="
        margin-top: 15px;
        background-color: #007BFF;
        color: white;
        padding: 10px 25px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 600;
    ">Guardar precios</button>';

    exit;
}
?>

<!-- Aquí solo el formulario, no el menú ni nada más -->
<h2>Asignar precios por zona</h2>
<form id="formPrecios" method="POST">
    <label for="zona_id">Zona:</label>
    <select id="zona_id" name="zona_id" required>
        <option value="">-- Selecciona una zona --</option>
        <?php
        $zonas = $conn->query("SELECT id, nombre FROM zonas WHERE activo = 1 ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach($zonas as $z) {
            echo '<option value="'. $z['id'] .'">'. htmlspecialchars($z['nombre']) .'</option>';
        }
        ?>
    </select>

    <div id="contenedor_productos" style="margin-top: 20px;"></div>
</form>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    $('#zona_id').on('change', function(){
        let zona_id = $(this).val();
        $('#contenedor_productos').html('');
        if(zona_id) {
            $.get('precios.php', { zona_id: zona_id }, function(data){
                $('#contenedor_productos').html(data);
            });
        }
    });

    $('#formPrecios').on('submit', function(e){
        e.preventDefault();
        if (!$('#zona_id').val()) {
            alert('Por favor selecciona una zona antes de guardar.');
            return;
        }
        $.post('precios.php', $(this).serialize(), function(response){
            let zona = $('#zona_id').val();
            $.get('precios.php', { zona_id: zona }, function(data){
                $('#contenedor_productos').html(data);
            });
            alert('Precios guardados correctamente.');
        });
    });
});
</script>
