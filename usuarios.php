<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['tipo'] !== 'admin') {
    die("Acceso denegado. Solo administradores.");
}

include 'conexion.php';

// Manejo de acciones POST (guardar o eliminar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id = $_POST['id'] ?? null;
        $usuario = trim($_POST['usuario']);
        $nombre = trim($_POST['nombre']);
        $tipo = $_POST['tipo'] === 'admin' ? 'admin' : 'vendedor';
        $activo = isset($_POST['activo']) ? 1 : 0;
        $password = $_POST['password'] ?? '';

        // Validar usuario único
        $sqlCheck = "SELECT id FROM usuarios WHERE usuario = ?".($id ? " AND id <> ?" : "");
        $stmtCheck = $conn->prepare($sqlCheck);
        $params = $id ? [$usuario, $id] : [$usuario];
        $stmtCheck->execute($params);
        if ($stmtCheck->rowCount() > 0) {
            $error = "El nombre de usuario ya existe.";
        } else {
            if ($id) {
                // Si el password viene vacío, no cambiarlo
                if ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios SET usuario = ?, nombre = ?, tipo = ?, activo = ?, password = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([$usuario, $nombre, $tipo, $activo, $passwordHash, $id]);
                } else {
                    $sql = "UPDATE usuarios SET usuario = ?, nombre = ?, tipo = ?, activo = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([$usuario, $nombre, $tipo, $activo, $id]);
                }
            } else {
                // Nuevo usuario, password obligatorio
                if ($password === '') {
                    $error = "La contraseña es obligatoria para un nuevo usuario.";
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO usuarios (usuario, password, nombre, tipo, activo) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([$usuario, $passwordHash, $nombre, $tipo, $activo]);
                }
            }
        }
    } elseif ($accion === 'eliminar') {
        $id = $_POST['id'] ?? 0;
        if ($id == $_SESSION['id']) {
            $error = "No puedes eliminar tu propio usuario.";
        } else {
            $sql = "DELETE FROM usuarios WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id]);
        }
    }
}

// Obtener lista de usuarios
$stmt = $conn->query("SELECT id, usuario, nombre, tipo, activo FROM usuarios ORDER BY id DESC");
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>CRUD Usuarios</title>
    <meta charset="UTF-8">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px;}
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px;}
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left;}
        th { background-color: #eee;}
        input[type="text"], input[type="password"], select {
            width: 100%; padding: 6px; margin: 4px 0; box-sizing: border-box;
        }
        button {
            padding: 6px 10px; margin: 2px; cursor: pointer;
        }
        button.guardar {
            background-color: #4CAF50; color: white; border: none;
        }
        button.editar {
            background-color: #2196F3; color: white; border: none;
        }
        button.eliminar {
            background-color: #f44336; color: white; border: none;
        }
        #formModal {
            display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
            background: white; border: 1px solid #333; padding: 20px; z-index: 1000;
            width: 400px; max-width: 90%;
        }
        #overlay {
            display: none; position: fixed; top: 0; left: 0; right:0; bottom: 0;
            background: rgba(0,0,0,0.5); z-index: 999;
        }
    </style>
</head>
<body>

<h2>Usuarios del sistema</h2>

<?php if (!empty($error)): ?>
    <div style="color:red; margin-bottom:10px;"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<button id="btnNuevo">Nuevo Usuario</button>
<input type="text" id="busqueda" placeholder="Buscar usuario..." style="float: right; width: 300px;">

<table id="tablaUsuarios">
    <thead>
        <tr>
            <th>ID</th>
            <th>Usuario</th>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>Activo</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($usuarios as $u): ?>
        <tr data-id="<?= $u['id'] ?>">
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['usuario']) ?></td>
            <td><?= htmlspecialchars($u['nombre']) ?></td>
            <td><?= htmlspecialchars($u['tipo']) ?></td>
            <td><?= $u['activo'] ? 'Sí' : 'No' ?></td>
            <td>
                <button class="editarBtn editar">Editar</button>
                <form method="POST" style="display:inline-block;" onsubmit="return confirm('¿Eliminar usuario?');">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button type="submit" class="eliminar">Eliminar</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Modal -->
<div id="overlay"></div>
<div id="formModal">
    <h3 id="modalTitle">Nuevo Usuario</h3>
    <form id="formUsuario" method="POST" action="">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" id="usuario_id">

        <label>Usuario:</label>
        <input type="text" name="usuario" id="usuario" required>

        <label>Nombre:</label>
        <input type="text" name="nombre" id="nombre">

        <label>Tipo:</label>
        <select name="tipo" id="tipo">
            <option value="vendedor">Vendedor</option>
            <option value="admin">Administrador</option>
        </select>

        <label>Contraseña:</label>
        <input type="password" name="password" id="password" placeholder="(Dejar vacío para no cambiar)">

        <label><input type="checkbox" name="activo" id="activo" checked> Activo</label>
        <br><br>

        <button type="submit" class="guardar">Guardar</button>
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
        $('#formUsuario')[0].reset();
        $('#usuario_id').val('');
        $('#activo').prop('checked', true);
        $('#password').attr('placeholder', '(Dejar vacío para no cambiar)');
    }

    $('#btnNuevo').click(function() {
        $('#modalTitle').text('Nuevo Usuario');
        mostrarModal();
    });

    $('#cancelBtn').click(function() {
        ocultarModal();
    });

    $('.editarBtn').click(function() {
        let fila = $(this).closest('tr');
        let id = fila.data('id');
        let usuario = fila.find('td').eq(1).text();
        let nombre = fila.find('td').eq(2).text();
        let tipo = fila.find('td').eq(3).text();
        let activo = fila.find('td').eq(4).text() === 'Sí';

        $('#usuario_id').val(id);
        $('#usuario').val(usuario);
        $('#nombre').val(nombre);
        $('#tipo').val(tipo);
        $('#activo').prop('checked', activo);
        $('#password').val('');
        $('#password').attr('placeholder', '(Dejar vacío para no cambiar)');

        $('#modalTitle').text('Editar Usuario');
        mostrarModal();
    });

    // Filtro búsqueda
    $('#busqueda').on('input', function() {
        let val = $(this).val().toLowerCase();
        $('#tablaUsuarios tbody tr').each(function() {
            let texto = $(this).text().toLowerCase();
            $(this).toggle(texto.indexOf(val) > -1);
        });
    });
});
</script>

</body>
</html>
