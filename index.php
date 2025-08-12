<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

// Usar la variable de sesión que tienes en el login para definir el rol
$role = $_SESSION['tipo'] ?? 'vendedor'; // si no existe, por defecto 'vendedor'
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>Sistema de Pedidos - Purificadora</title>
<style>
  body { font-family: Arial, sans-serif; margin: 0; padding-top: 60px; background-color: #f5f5f5;}
  header {
    background-color: #007BFF; position: fixed; top: 0; left: 0; right: 0;
    height: 60px; display: flex; align-items: center; padding: 0 20px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1); z-index: 1000;
  }
  header h1 { color: white; margin: 0; font-size: 20px; flex-grow: 1; }
  nav ul { list-style: none; margin: 0; padding: 0; display: flex; align-items: center; }
  nav ul li { margin-left: 20px; }
  nav ul li a {
    color: white; text-decoration: none; font-weight: 600;
    padding: 8px 12px; border-radius: 4px; transition: background-color 0.3s ease;
    cursor: pointer;
  }
  nav ul li a:hover { background-color: #0056b3; }
  nav ul li.logout {
    margin-left: auto;
  }
  main {
    max-width: 900px; margin: 20px auto; background: white;
    padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    min-height: 400px;
  }
</style>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
  // Cargar página por defecto
  loadPage('clientes.php');

  // Manejar clic en enlaces del menú
  $('nav ul li a.page-link').click(function(e){
    e.preventDefault();
    const url = $(this).attr('href');
    loadPage(url);
  });

  function loadPage(url){
    $('main').html('<p>Cargando...</p>');
    $.ajax({
      url: url,
      method: 'GET',
      success: function(data){
        $('main').html(data);
      },
      error: function(){
        $('main').html('<p>Error al cargar la página.</p>');
      }
    });
  }
});
</script>
</head>
<body>

<header>
  <h1>Sistema de Pedidos - Purificadora</h1>
  <nav>
    <ul>
      <?php if ($role === 'admin'): ?>
        <li><a href="clientes.php" class="page-link">Clientes</a></li>
        <li><a href="productos.php" class="page-link">Productos</a></li>
        <li><a href="zonas.php" class="page-link">Zonas</a></li>
        <li><a href="precios.php" class="page-link">Precios por zona</a></li>
        <li><a href="ver_precios.php" class="page-link">Ver Precios</a></li>
        <li><a href="usuarios.php" class="page-link">Usuarios</a></li>
      <?php endif; ?>

      <?php if ($role === 'admin' || $role === 'vendedor'): ?>
        <li><a href="nuevo_pedido.php" class="page-link">Nuevo pedido</a></li>
        <li><a href="ventas_dia.php" class="page-link">Ventas día</a></li>
      <?php endif; ?>

      <li class="logout"><a href="logout.php">Cerrar sesión <?=htmlspecialchars($_SESSION['usuario'])?></a></li>
    </ul>
  </nav>
</header>

<main>
  <p>Bienvenido al sistema de pedidos. Selecciona una opción en el menú.</p>
</main>

</body>
</html>
