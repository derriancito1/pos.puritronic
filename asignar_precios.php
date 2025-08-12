<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
include 'conexion.php';

// Obtener zonas activas
$zonas = $conn->query("SELECT id, nombre FROM zonas WHERE activo = 1")->fetchAll(PDO::FETCH_ASSOC);

// Obtener productos
$productos = $conn->query("SELECT * FROM productos")->fetchAll(PDO::FETCH_ASSOC);

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $zona_id = $_POST['zona_id'];
    $precio = $_POST['precio'];
    $productos_seleccionados = isset($_POST['productos']) ? explode(',', $_POST['productos']) : [];

    if (!$zona_id || !$precio || count($productos_seleccionados) == 0) {
        $message = "Por favor selecciona zona, productos y precio.";
    } else {
        // Limpiar precios antiguos para esos productos y zona
        $placeholders = implode(',', array_fill(0, count($productos_seleccionados), '?'));
        $stmtDelete = $conn->prepare("DELETE FROM precios_zona WHERE zona_id = ? AND producto_id IN ($placeholders)");
        $stmtDelete->execute(array_merge([$zona_id], $productos_seleccionados));

        // Insertar nuevos precios
        $stmtInsert = $conn->prepare("INSERT INTO precios_zona (zona_id, producto_id, precio) VALUES (?, ?, ?)");
        foreach ($productos_seleccionados as $prod_id) {
            $stmtInsert->execute([$zona_id, $prod_id, $precio]);
        }
        $message = "Precios asignados correctamente.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Asignar precios por zona</title>
    <style>
        input[type="text"], input[type="number"] {
            width: 300px;
            margin-bottom: 10px;
            padding: 5px;
            font-size: 1em;
        }
        #listaProductos {
            border: 1px solid #ccc;
            max-height: 100px;
            overflow-y: auto;
            width: 310px;
            position: absolute;
            background: white;
            z-index: 1000;
        }
        #listaProductos div:hover {
            background-color: #eee;
            cursor: pointer;
        }
        #productosSeleccionados div {
            display: inline-block;
            margin: 2px;
            padding: 5px;
            background: #eee;
            border-radius: 5px;
        }
        #productosSeleccionados button {
            margin-left: 5px;
            cursor: pointer;
        }
        #zonaInput {
            position: relative;
        }
        #listaZonas {
            border: 1px solid #ccc;
            max-height: 100px;
            overflow-y: auto;
            width: 300px;
            position: absolute;
            background: white;
            z-index: 1000;
        }
        #listaZonas div:hover {
            background-color: #eee;
            cursor: pointer;
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<h2>Asignar un precio a varios productos para una zona</h2>

<?php if($message): ?>
    <p><strong><?= htmlspecialchars($message) ?></strong></p>
<?php endif; ?>

<form method="POST" action="">
    <label for="zona_id">Zona:</label><br>
    <input type="text" id="zonaInput" placeholder="Busca zona..." autocomplete="off" required>
    <input type="hidden" name="zona_id" id="zona_id" required>
    <div id="listaZonas" style="display:none;"></div>
    <br><br>

    <label for="productos">Productos:</label><br>
    <input type="text" id="productoInput" placeholder="Busca productos..." autocomplete="off">
    <div id="listaProductos" style="display:none;"></div>
    <div id="productosSeleccionados"></div>
    <input type="hidden" name="productos" id="productosIds"><br><br>

    <label for="precio">Precio:</label><br>
    <input type="number" step="0.01" name="precio" required><br><br>

    <button type="submit">Asignar precio</button>
</form>

<script>
$(document).ready(function() {
    let productos = <?php echo json_encode($productos); ?>;
    let zonas = <?php echo json_encode($zonas); ?>;
    let productosSeleccionados = [];

    // Actualizar campo oculto y mostrar productos seleccionados
    function actualizarCamposProductos() {
        $('#productosIds').val(productosSeleccionados.join(','));
        $('#productosSeleccionados').html('');
        productosSeleccionados.forEach(id => {
            let prod = productos.find(p => p.id == id);
            if(prod){
                $('#productosSeleccionados').append(
                    `<div>${prod.nombre} <button type="button" onclick="quitarProducto(${id})">x</button></div>`
                );
            }
        });
    }

    window.quitarProducto = function(id) {
        productosSeleccionados = productosSeleccionados.filter(p => p != id);
        actualizarCamposProductos();
    }

    // Búsqueda productos con lista desplegable
    $('#productoInput').on('input', function() {
        let val = $(this).val().toLowerCase();
        $('#listaProductos').empty().hide();
        if(val.length < 1) return;

        let filtrados = productos.filter(p => p.nombre.toLowerCase().includes(val) && !productosSeleccionados.includes(p.id));
        if(filtrados.length > 0) {
            filtrados.slice(0, 10).forEach(prod => {
                $('#listaProductos').append(
                    `<div data-id="${prod.id}">${prod.nombre}</div>`
                );
            });
            $('#listaProductos').show();
        }
    });

    // Click en producto de la lista para agregarlo
    $('#listaProductos').on('click', 'div', function() {
        let id = $(this).data('id');
        if(!productosSeleccionados.includes(id)) {
            productosSeleccionados.push(id);
            actualizarCamposProductos();
            $('#productoInput').val('');
            $('#listaProductos').empty().hide();
        }
    });

    // Búsqueda zonas con lista desplegable
    $('#zonaInput').on('input', function() {
        let val = $(this).val().toLowerCase().trim();
        $('#listaZonas').empty().hide();
        $('#zona_id').val('');

        if(val.length < 1) return;

        let filtradas = zonas.filter(z => z.nombre.toLowerCase().includes(val));
        if(filtradas.length > 0) {
            filtradas.slice(0, 10).forEach(z => {
                $('#listaZonas').append(`<div data-id="${z.id}">${z.nombre}</div>`);
            });
            $('#listaZonas').show();
        }
    });

    // Seleccionar zona de la lista
    $('#listaZonas').on('click', 'div', function() {
        let id = $(this).data('id');
        let nombre = $(this).text();
        $('#zonaInput').val(nombre);
        $('#zona_id').val(id);
        $('#listaZonas').empty().hide();
    });

    actualizarCamposProductos();
});
</script>

</body>
</html>
