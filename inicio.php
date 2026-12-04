<?php
session_start();

// Si no hay sesion iniciada, vuelve al login
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - Inicio</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-dark bg-dark px-3">
    <span class="navbar-brand">TecnoStock</span>
    <div class="text-white">
      <?= htmlspecialchars($_SESSION["nombre"]) ?>
      <a href="logout.php" class="btn btn-sm btn-outline-light ms-3">Cerrar sesion</a>
    </div>
  </nav>
  <div class="container mt-4">
    <h4>Bienvenido al sistema de inventario</h4>
    <a href="categorias.php" class="btn btn-outline-primary mt-2">Categorias</a>
    <a href="productos.php" class="btn btn-outline-primary mt-2">Productos</a>
  </div>
</body>
</html>