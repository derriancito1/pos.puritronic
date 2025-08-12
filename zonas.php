<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'config.php';

// Agregar zona
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombre'])) {
    $stmt = $pdo->prepare("INSERT INTO zonas (nombre) VALUES (?)");
    $stmt->execute([trim($_POST['nombre'])]);
    exit;
}

// Eliminar zona
if (isset($_GET['eliminar'])) {
    $stmt = $pdo->prepare("DELETE FROM zonas WHERE id = ?");
    $stmt->execute([$_GET['eliminar']]);
    exit;
}

// Editar zona
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_id'])) {
    $stmt = $pdo->prepare("UPDATE zonas SET nombre = ? WHERE id = ?");
    $stmt->execute([trim($_POST['editar_nombre']), $_POST['editar_id']]);
    exit;
}

$zonas = $pdo->query("SELECT * FROM zonas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
input[type="text"] {
    padding: 6px;
    margin-right: 6px;
    border: 1px solid #ccc;
    border-radius: 4px;
}
button, .btn {
    padding: 6px 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}
.btn-editar {
    background-color: #17a2b8;
    color: white;
}
.btn-editar:hover {
    background-color: #138496;
}
.btn-eliminar {
    background-color: #dc3545;
    color: white;
}
.btn-eliminar:hover {
    background-color: #c82333;
}
.btn-agregar {
    background-color: #28a745;
    color: white;
}
.btn-agregar:hover {
    background-color: #218838;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
th, td {
    border: 1px solid #ddd;
    padding: 8px;
}
th {
    background-color: #007BFF;
    color: white;
    text-align: left;
}
tr:nth-child(even) {
    background-color: #f9f9f9;
}
.actions {
    display: flex;
    gap: 8px;
}
</style>

<h2>Zonas</h2>

<!-- Formulario agregar zona -->
<form id="formAgregarZona">
    <input type="text" name="nombre" placeholder="Nueva zona" required>
    <button type="submit" class="btn btn-agregar">Agregar</button>
</form>

<!-- Buscador -->
<input type="text" id="buscadorZonas" placeholder="Buscar zona..." style="margin-top:15px; width: 100%; max-width: 400px;">

<!-- Tabla de zonas -->
<table>
    <thead>
        <tr>
            <th>Zona</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody id="tablaZonas">
        <?php foreach ($zonas as $z): ?>
            <tr data-id="<?= $z['id'] ?>">
                <td class="nombre"><?= htmlspecialchars($z['nombre']) ?></td>
                <td class="actions">
                    <button class="btn btn-editar editar-btn">Editar</button>
                    <button class="btn btn-eliminar eliminar-btn" data-id="<?= $z['id'] ?>">Eliminar</button>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script>
$(document).ready(function() {
    $('#formAgregarZona').on('submit', function(e) {
        e.preventDefault();
        $.post('zonas.php', $(this).serialize(), function() {
            location.reload();
        });
    });

    $('.eliminar-btn').on('click', function() {
        if (confirm('¿Eliminar esta zona?')) {
            $.get('zonas.php?eliminar=' + $(this).data('id'), function() {
                location.reload();
            });
        }
    });

    $('.editar-btn').on('click', function() {
        const fila = $(this).closest('tr');
        const id = fila.data('id');
        const nombre = fila.find('.nombre').text();
        const nuevoNombre = prompt('Nuevo nombre de la zona:', nombre);
        if (nuevoNombre !== null && nuevoNombre.trim() !== '') {
            $.post('zonas.php', { editar_id: id, editar_nombre: nuevoNombre.trim() }, function() {
                location.reload();
            });
        }
    });

    $('#buscadorZonas').on('keyup', function() {
        const filtro = $(this).val().toLowerCase();
        $('#tablaZonas tr').filter(function() {
            $(this).toggle($(this).find('.nombre').text().toLowerCase().indexOf(filtro) > -1)
        });
    });
});
</script>
