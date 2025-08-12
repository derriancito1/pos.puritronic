<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
require 'config.php';

// Insertar producto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombre']) && !isset($_POST['id'])) {
    $stmt = $pdo->prepare("INSERT INTO productos (nombre) VALUES (?)");
    $stmt->execute([$_POST['nombre']]);
    exit('ok');
}

// Eliminar producto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar'])) {
    $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->execute([$_POST['eliminar']]);
    exit('ok');
}

// Actualizar producto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['nuevo_nombre'])) {
    $stmt = $pdo->prepare("UPDATE productos SET nombre = ? WHERE id = ?");
    $stmt->execute([$_POST['nuevo_nombre'], $_POST['id']]);
    exit('ok');
}

// Obtener productos para AJAX
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['filtro'])) {
    $filtro = trim($_GET['filtro']);
    $sql = "SELECT id, nombre FROM productos";
    $params = [];

    if ($filtro !== '') {
        $sql .= " WHERE nombre LIKE ?";
        $params[] = "%$filtro%";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}
?>

<style>
  #productos-container { font-family: Arial; }
  .form-inline { display: flex; gap: 10px; margin-bottom: 10px; }
  .form-inline input, .form-inline button {
    padding: 6px 10px; font-size: 14px;
  }
  table {
    width: 100%; border-collapse: collapse;
  }
  th, td {
    border: 1px solid #ccc; padding: 8px; text-align: left;
  }
  th { background-color: #007BFF; color: white; }
  tr:nth-child(even) { background-color: #f2f2f2; }
  .btn-delete {
    background-color: #dc3545; color: white; border: none;
    padding: 5px 10px; border-radius: 4px; cursor: pointer;
  }
  .btn-edit {
    background-color: #ffc107; color: black; border: none;
    padding: 5px 10px; border-radius: 4px; cursor: pointer;
    margin-left: 5px;
  }
  .btn-save {
    background-color: #28a745; color: white; border: none;
    padding: 5px 10px; border-radius: 4px; cursor: pointer;
    margin-left: 5px;
  }
</style>

<div id="productos-container">
  <h2>Productos</h2>

  <div class="form-inline">
    <input type="text" id="busqueda" placeholder="Buscar producto...">
    <form id="formAgregar" method="POST">
      <input name="nombre" placeholder="Nuevo producto" required>
      <button type="submit">Agregar</button>
    </form>
  </div>

  <table>
    <thead>
      <tr><th>Nombre</th><th>Acciones</th></tr>
    </thead>
    <tbody id="lista-productos">
      <!-- Productos cargados por JS -->
    </tbody>
  </table>
</div>

<script>
function cargarProductos(filtro = "") {
  fetch('productos.php?filtro=' + encodeURIComponent(filtro))
    .then(res => res.json())
    .then(productos => {
      const tbody = document.getElementById('lista-productos');
      tbody.innerHTML = '';
      productos.forEach(p => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
          <td>
            <span class="nombre">${p.nombre}</span>
            <input class="input-editar" type="text" value="${p.nombre}" style="display:none;">
          </td>
          <td>
            <button class="btn-edit" onclick="editarProducto(this)">Editar</button>
            <button class="btn-save" style="display:none;" onclick="guardarEdicion(this, ${p.id})">Guardar</button>
            <form onsubmit="return eliminarProducto(${p.id})" style="display:inline;">
              <input type="hidden" name="eliminar" value="${p.id}">
              <button class="btn-delete" type="submit">Eliminar</button>
            </form>
          </td>`;
        tbody.appendChild(fila);
      });
    });
}

function eliminarProducto(id) {
  if (!confirm('¿Eliminar este producto?')) return false;
  const formData = new FormData();
  formData.append('eliminar', id);
  fetch('productos.php', {
    method: 'POST',
    body: formData
  }).then(() => cargarProductos());
  return false;
}

function editarProducto(boton) {
  const fila = boton.closest('tr');
  fila.querySelector('.nombre').style.display = 'none';
  fila.querySelector('.input-editar').style.display = 'inline';
  boton.style.display = 'none';
  fila.querySelector('.btn-save').style.display = 'inline';
}

function guardarEdicion(boton, id) {
  const fila = boton.closest('tr');
  const nuevoNombre = fila.querySelector('.input-editar').value.trim();
  if (nuevoNombre === "") return alert("El nombre no puede estar vacío");

  const formData = new FormData();
  formData.append('id', id);
  formData.append('nuevo_nombre', nuevoNombre);

  fetch('productos.php', {
    method: 'POST',
    body: formData
  }).then(() => cargarProductos());
}

document.getElementById('formAgregar').addEventListener('submit', function(e){
  e.preventDefault();
  const formData = new FormData(this);
  fetch('productos.php', {
    method: 'POST',
    body: formData
  }).then(() => {
    this.reset();
    cargarProductos();
  });
});

document.getElementById('busqueda').addEventListener('input', function(){
  cargarProductos(this.value);
});

cargarProductos();
</script>
