<?php
session_start();
include 'conexion.php';

$usuario = $_POST['usuario'];
$password = $_POST['password'];

$stmt = $conn->prepare("SELECT * FROM usuarios WHERE usuario = ? AND activo = 1");
$stmt->execute([$usuario]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['usuario'] = $user['usuario'];
    $_SESSION['tipo'] = $user['tipo'];
    $_SESSION['nombre'] = $user['nombre'];
    header("Location: index.php");
} else {
    echo "Acceso denegado. <a href='login.php'>Volver</a>";
}
