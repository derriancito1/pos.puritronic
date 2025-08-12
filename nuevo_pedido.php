<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'conexion.php';

// Cargamos productos ordenados por id
$productos = $conn->query("SELECT id, nombre FROM productos ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>Nuevo Pedido</title>
<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    label { font-weight: bold; }
    #cliente_input {
        width: 400px; padding: 6px; font-size: 14px;
        margin-bottom: 10px;
    }
    table { border-collapse: collapse; width: 600px; margin-top: 15px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
    th { background-color: #007BFF; color: white; }
    input[type=number] { width: 70px; padding: 4px; }
    input[readonly][data-precio] { background: #e9ecef; border: 1px solid #ccc; text-align: center; }
    #totalGeneral { font-weight: bold; margin-top: 10px; }
    button {
        background-color: #007BFF; color: white; border: none;
        padding: 10px 20px; border-radius: 4px; cursor: pointer;
        margin-top: 15px;
    }
    button:hover {
        background-color: #0056b3;
    }
    #cliente_suggestions {
        border: 1px solid #ccc;
        max-height: 150px;
        overflow-y: auto;
        width: 400px;
        position: absolute;
        background: white;
        display: none;
        z-index: 1000;
    }
    #cliente_suggestions div {
        padding: 6px;
        cursor: pointer;
    }
    #cliente_suggestions div:hover {
        background-color: #007BFF;
        color: white;
    }
    #mensaje_exito {
        display: none;
        color: green;
        font-weight: bold;
        margin-bottom: 15px;
    }
</style>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(function(){
    let clienteId = null;

    // Autocomplete para clientes por dirección
    $('#cliente_input').on('input', function(){
        let term = $(this).val().trim();
        clienteId = null;
        $('#cliente_id').val('');
        if (term.length < 2) {
            $('#cliente_suggestions').hide();
            limpiarPreciosYCantidades();
            return;
        }
        $.get('buscar_clientes.php', { term: term }, function(data){
            let results = JSON.parse(data);
            if (results.length) {
                let html = '';
                results.forEach(c => {
                    html += `<div data-id="${c.id}" data-direccion="${c.direccion}">${c.direccion}</div>`;
                });
                $('#cliente_suggestions').html(html).show();
            } else {
                $('#cliente_suggestions').hide();
            }
        });
    });

    $('#cliente_suggestions').on('click', 'div', function(){
        clienteId = $(this).data('id');
        let direccion = $(this).data('direccion');
        $('#cliente_input').val(direccion);
        $('#cliente_id').val(clienteId);
        $('#cliente_suggestions').hide();
        cargarPreciosPorZona(clienteId);
    });

    $(document).click(function(e){
        if (!$(e.target).closest('#cliente_input,#cliente_suggestions').length) {
            $('#cliente_suggestions').hide();
        }
    });

    function limpiarPreciosYCantidades(){
        $('input[data-precio]').val('0.00');
        $('input.cantidad').val(0);
        $('.totalProducto').text('0.00');
        $('#totalGeneral').text('Total: $0.00');
    }

    function cargarPreciosPorZona(clienteId){
        if (!clienteId) {
            limpiarPreciosYCantidades();
            return;
        }
        $.get('precios_por_zona.php', { cliente_id: clienteId }, function(precios){
            precios = precios || {};
            $('input[data-precio]').each(function(){
                let pid = $(this).data('producto-id');
                let precio = precios[pid] || 0;
                $(this).val(precio.toFixed(2));
            });
            $('input.cantidad').val(0);
            $('.totalProducto').text('0.00');
            $('#totalGeneral').text('Total: $0.00');
        }, 'json');
    }

    $(document).on('input', '.cantidad', function(){
        actualizarTotales();
    });

    function actualizarTotales(){
        let totalGeneral = 0;
        $('tr.producto-row').each(function(){
            let precio = parseFloat($(this).find('input[data-precio]').val()) || 0;
            let cantidad = parseInt($(this).find('input.cantidad').val()) || 0;
            let total = precio * cantidad;
            $(this).find('.totalProducto').text(total.toFixed(2));
            totalGeneral += total;
        });
        $('#totalGeneral').text('Total: $' + totalGeneral.toFixed(2));
    }

    $('#formPedido').submit(function(e){
        e.preventDefault();

        if (!clienteId) {
            alert('Por favor selecciona un cliente válido.');
            return;
        }

        let cantidades = {};
        $('input.cantidad').each(function(){
            let cant = parseInt($(this).val()) || 0;
            if (cant > 0) {
                cantidades[$(this).data('producto-id')] = cant;
            }
        });

        if (Object.keys(cantidades).length === 0) {
            alert('Por favor ingresa al menos una cantidad mayor a cero.');
            return;
        }

        // Enviar datos al servidor para guardar pedido
        $.post('procesar_pedido.php', {
            cliente_id: clienteId,
            cantidades: cantidades
        }, function(respuesta){
            if (respuesta.success) {
                // Construir mensaje WhatsApp
                let mensaje = respuesta.direccion + "\n" + respuesta.detalle.join("\n");
                let url = "https://wa.me/?text=" + encodeURIComponent(mensaje);
                window.open(url, "_blank");

                // Mostrar mensaje de éxito y limpiar
                $('#mensaje_exito').text('Pedido guardado correctamente.').show().delay(4000).fadeOut();

                // Limpiar campos y estado
                clienteId = null;
                $('#cliente_input').val('');
                $('#cliente_id').val('');
                $('#cliente_suggestions').hide();
                limpiarPreciosYCantidades();
            } else {
                alert('Error: ' + (respuesta.msg || 'Error desconocido'));
            }
        }, 'json').fail(function(){
            alert('Error en la conexión al guardar pedido.');
        });
    });
});
</script>
</head>
<body>

<h2>Registrar Nuevo Pedido</h2>

<label for="cliente_input">Buscar cliente por dirección:</label><br>
<input type="text" id="cliente_input" autocomplete="off" placeholder="Escribe dirección para buscar cliente..." />
<input type="hidden" id="cliente_id" name="cliente_id" />

<div id="cliente_suggestions"></div>

<div id="mensaje_exito"></div>

<form id="formPedido" method="POST" style="margin-top:20px;">
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio unitario</th>
                <th>Cantidad</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $p): ?>
            <tr class="producto-row">
                <td><?= htmlspecialchars($p['nombre']) ?></td>
                <td><input type="text" readonly data-precio data-producto-id="<?= $p['id'] ?>" value="0.00"></td>
                <td><input type="number" min="0" value="0" class="cantidad" data-producto-id="<?= $p['id'] ?>"></td>
                <td class="totalProducto">0.00</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div id="totalGeneral">Total: $0.00</div>

    <button type="submit">Guardar pedido y enviar por WhatsApp</button>
</form>

</body>
</html>
