<?php

session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}


include 'conexion.php';

// Obtener clientes activos e inactivos para mostrar en tabla
$stmt = $conn->prepare("SELECT c.id, c.direccion, c.zona_id, z.nombre AS zona_nombre, c.activo
    FROM clientes c
    LEFT JOIN zonas z ON c.zona_id = z.id
    ORDER BY c.id DESC");
$stmt->execute();
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener zonas para select
$stmtZonas = $conn->prepare("SELECT * FROM zonas WHERE activo = 1 ORDER BY nombre");
$stmtZonas->execute();
$zonas = $stmtZonas->fetchAll(PDO::FETCH_ASSOC);

// Obtener teléfonos agrupados por cliente para mostrar en tabla
$stmtTel = $conn->prepare("SELECT cliente_id, GROUP_CONCAT(telefono SEPARATOR ', ') AS telefonos
    FROM telefonos_cliente
    GROUP BY cliente_id");
$stmtTel->execute();
$telefonosData = $stmtTel->fetchAll(PDO::FETCH_ASSOC);
$telefonos = [];
foreach ($telefonosData as $t) {
    $telefonos[$t['cliente_id']] = $t['telefonos'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>CRUD Clientes</title>
    <meta charset="UTF-8">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #eee; }
        input[type="text"], select {
            width: 100%; padding: 6px; margin: 4px 0; box-sizing: border-box;
        }
        button {
            padding: 6px 10px;
            margin: 2px;
            cursor: pointer;
            border: none;
            border-radius: 4px;
            color: white;
        }

        #btnNuevo {
            background-color: #4285f4;
        }

        #btnNuevo:hover {
            background-color: #3367d6;
        }

        button[type="submit"] {
            background-color: #4CAF50;
        }

        button[type="submit"]:hover {
            background-color: #45a049;
        }

        #cancelBtn {
            background-color: #777;
        }

        #cancelBtn:hover {
            background-color: #555;
        }

        .editarBtn {
            background-color: #f9a825;
        }

        .editarBtn:hover {
            background-color: #f57f17;
        }

        .bajaBtn {
            background-color: #e53935;
        }

        .bajaBtn:hover {
            background-color: #c62828;
        }

        .altaBtn {
            background-color: #43a047;
        }

        .altaBtn:hover {
            background-color: #2e7d32;
        }

        #formModal {
            display: none; position: fixed; top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background: white; border: 1px solid #333;
            padding: 20px; z-index: 1000; width: 400px; max-width: 90%;
        }

        #overlay {
            display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5); z-index: 999;
        }

        .telefono-row {
            display: flex; gap: 8px; margin-bottom: 6px;
        }

        .telefono-row input {
            flex: 1;
        }

        .telefono-row button {
            flex: 0 0 auto;
        }

        #addTelefonoBtn {
            background-color: #42a5f5;
        }

        .removeTelefonoBtn {
            background-color: #ef5350;
        }
    </style>
</head>
<body>

<h2>Clientes</h2>

<button id="btnNuevo">Nuevo Cliente</button>
<input type="text" id="busqueda" placeholder="Buscar clientes..." style="float: right; width: 300px;">

<table id="tablaClientes">
    <thead>
        <tr>
            <th>ID</th>
            <th>Dirección</th>
            <th>Zona</th>
            <th>Teléfonos</th>
            <th>Activo</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($clientes as $c): ?>
            <tr data-id="<?= $c['id'] ?>">
                <td><?= $c['id'] ?></td>
                <td><?= htmlspecialchars($c['direccion']) ?></td>
                <td><?= htmlspecialchars($c['zona_nombre'] ?? '') ?></td>
                <td><?= htmlspecialchars($telefonos[$c['id']] ?? '') ?></td>
                <td><?= $c['activo'] ? 'Sí' : 'No' ?></td>
                <td>
                    <button class="editarBtn">Editar</button>
                    <?php if ($c['activo']): ?>
                        <button class="bajaBtn">Dar de baja</button>
                    <?php else: ?>
                        <button class="altaBtn">Dar de alta</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Modal -->
<div id="overlay"></div>
<div id="formModal">
    <h3 id="modalTitle">Nuevo Cliente</h3>
    <form id="formCliente" method="POST" action="guardar_cliente.php">
        <input type="hidden" name="id" id="cliente_id">

        <label>Dirección:</label>
        <input type="text" name="direccion" id="direccion" required>

        <label>Zona:</label>
        <select name="zona_id" id="zona_id" required>
            <option value="">Selecciona una zona</option>
            <?php foreach ($zonas as $z): ?>
                <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['nombre']) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Teléfonos:</label>
        <div id="telefonosContainer">
            <div class="telefono-row">
                <input type="text" name="telefonos[]" required>
                <button type="button" id="addTelefonoBtn">+</button>
            </div>
        </div>

        <br>
        <button type="submit">Guardar</button>
        <button type="button" id="cancelBtn">Cancelar</button>
    </form>
</div>

<script>
$(document).ready(function() {
    function mostrarModal() {
        $('#overlay').show();
        $('#formModal').show();
    }

    function ocultarModal() {
        $('#overlay').hide();
        $('#formModal').hide();
        $('#formCliente')[0].reset();
        $('#cliente_id').val('');
        $('#telefonosContainer').html(`
            <div class="telefono-row">
                <input type="text" name="telefonos[]" required>
                <button type="button" id="addTelefonoBtn">+</button>
            </div>
        `);
    }

    $(document).on('click', '#addTelefonoBtn', function() {
        $(this).remove();
        $('#telefonosContainer').append(`
            <div class="telefono-row">
                <input type="text" name="telefonos[]" required>
                <button type="button" class="removeTelefonoBtn">-</button>
            </div>
        `);
    });

    $(document).on('click', '.removeTelefonoBtn', function() {
        $(this).parent().remove();
    });

    $('#btnNuevo').click(function() {
        $('#modalTitle').text('Nuevo Cliente');
        mostrarModal();
    });

    $('#cancelBtn').click(function() {
        ocultarModal();
    });

    $('.editarBtn').click(function() {
        let fila = $(this).closest('tr');
        let id = fila.data('id');
        let direccion = fila.find('td').eq(1).text();
        let zonaNombre = fila.find('td').eq(2).text();
        let zonaId = $('#zona_id option').filter(function() {
            return $(this).text() === zonaNombre;
        }).val();
        let telefonosTexto = fila.find('td').eq(3).text();
        let telefonos = telefonosTexto.split(',').map(t => t.trim());

        $('#cliente_id').val(id);
        $('#direccion').val(direccion);
        $('#zona_id').val(zonaId);

        $('#telefonosContainer').empty();
        telefonos.forEach((tel, i) => {
            if (i === 0) {
                $('#telefonosContainer').append(`
                    <div class="telefono-row">
                        <input type="text" name="telefonos[]" value="${tel}" required>
                        <button type="button" id="addTelefonoBtn">+</button>
                    </div>
                `);
            } else {
                $('#telefonosContainer').append(`
                    <div class="telefono-row">
                        <input type="text" name="telefonos[]" value="${tel}" required>
                        <button type="button" class="removeTelefonoBtn">-</button>
                    </div>
                `);
            }
        });

        $('#modalTitle').text('Editar Cliente');
        mostrarModal();
    });

    $('.bajaBtn').click(function() {
        if(!confirm('¿Confirmas dar de baja este cliente?')) return;
        let id = $(this).closest('tr').data('id');
        $.post('baja_cliente.php', { id: id, accion: 'baja' }, function() {
            location.reload();
        });
    });

    $('.altaBtn').click(function() {
        if(!confirm('¿Confirmas dar de alta este cliente?')) return;
        let id = $(this).closest('tr').data('id');
        $.post('baja_cliente.php', { id: id, accion: 'alta' }, function() {
            location.reload();
        });
    });

    $('#busqueda').on('input', function() {
        let val = $(this).val().toLowerCase();
        $('#tablaClientes tbody tr').each(function() {
            let texto = $(this).text().toLowerCase();
            $(this).toggle(texto.indexOf(val) > -1);
        });
    });
});
</script>

</body>
</html>


