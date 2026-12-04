<?php
session_start();
require "conexion.php";

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

$mensaje = "";
$error   = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "crear") {
        $nombre      = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");

        if ($nombre === "") {
            $error = "El nombre es obligatorio.";
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM categoria WHERE nombre = ?");
            $stmt->execute([$nombre]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Ya existe una categoria con ese nombre.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO categoria (nombre, descripcion) VALUES (?, ?)");
                $stmt->execute([$nombre, $descripcion]);
                $mensaje = "Categoria creada correctamente.";
            }
        }
    }

    if ($accion === "editar") {
        $id          = (int)($_POST["id_categoria"] ?? 0);
        $nombre      = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");

        if ($nombre === "") {
            $error = "El nombre es obligatorio.";
        } else {
           
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM categoria WHERE nombre = ? AND id_categoria <> ?");
            $stmt->execute([$nombre, $id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Ya existe otra categoría con ese nombre.";
            } else {
                $stmt = $pdo->prepare("UPDATE categoria SET nombre = ?, descripcion = ? WHERE id_categoria = ?");
                $stmt->execute([$nombre, $descripcion, $id]);
                $mensaje = "Categoría actualizada correctamente.";
            }
        }
    }

    if ($accion === "cambiar_estado") {
        $id = (int)($_POST["id_categoria"] ?? 0);
        $stmt = $pdo->prepare("UPDATE categoria SET estado = 1 - estado WHERE id_categoria = ?");
        $stmt->execute([$id]);
        $mensaje = "Estado actualizado.";
    }
}


$editando = null;
if (isset($_GET["editar"])) {
    $stmt = $pdo->prepare("SELECT * FROM categoria WHERE id_categoria = ?");
    $stmt->execute([(int)$_GET["editar"]]);
    $editando = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}


if ($editando && $error !== "" && ($_POST["accion"] ?? "") === "editar") {
    $editando["nombre"]      = $_POST["nombre"] ?? $editando["nombre"];
    $editando["descripcion"] = $_POST["descripcion"] ?? $editando["descripcion"];
}

$categorias = $pdo->query("SELECT * FROM categoria ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - Categorías</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-dark bg-dark px-3">
    <a href="inicio.php" class="navbar-brand">TecnoStock</a>
    <a href="logout.php" class="btn btn-sm btn-outline-light">Cerrar sesión</a>
  </nav>

  <div class="container mt-4">
    <h4>Categorías</h4>

    <?php if ($mensaje): ?>
      <div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="categorias.php<?= $editando ? '?editar=' . (int)$editando['id_categoria'] : '' ?>" class="row g-2 mb-4">
      <input type="hidden" name="accion" value="<?= $editando ? 'editar' : 'crear' ?>">
      <?php if ($editando): ?>
        <input type="hidden" name="id_categoria" value="<?= (int)$editando["id_categoria"] ?>">
      <?php endif; ?>

      <div class="col-md-4">
        <input type="text" name="nombre" class="form-control" placeholder="Nombre" maxlength="80" required
               value="<?= $editando ? htmlspecialchars($editando["nombre"]) : "" ?>">
      </div>
      <div class="col-md-4">
        <input type="text" name="descripcion" class="form-control" placeholder="Descripción (opcional)" maxlength="255"
               value="<?= $editando ? htmlspecialchars($editando["descripcion"] ?? "") : "" ?>">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-grow-1">
          <?= $editando ? "Guardar cambios" : "Agregar categoría" ?>
        </button>
        <?php if ($editando): ?>
          <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
        <?php endif; ?>
      </div>
    </form>

    <table class="table table-striped align-middle">
      <thead>
        <tr><th>Nombre</th><th>Descripción</th><th>Estado</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($categorias as $c): ?>
          <tr>
            <td><?= htmlspecialchars($c["nombre"]) ?></td>
            <td><?= htmlspecialchars($c["descripcion"] ?? "") ?></td>
            <td>
              <?php if ($c["estado"]): ?>
                <span class="badge bg-success">Activa</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactiva</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <a href="categorias.php?editar=<?= (int)$c["id_categoria"] ?>" class="btn btn-sm btn-outline-primary">Editar</a>
              <form method="POST" action="categorias.php" class="d-inline">
                <input type="hidden" name="accion" value="cambiar_estado">
                <input type="hidden" name="id_categoria" value="<?= (int)$c["id_categoria"] ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary">
                  <?= $c["estado"] ? "Desactivar" : "Activar" ?>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>