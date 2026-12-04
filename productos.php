<?php
session_start();
require "conexion.php";

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_estado") {
    $id = (int)($_POST["id_producto"] ?? 0);
    $stmt = $pdo->prepare("UPDATE producto SET estado = 1 - estado WHERE id_producto = ?");
    $stmt->execute([$id]);
    $mensaje = "Estado del producto actualizado.";
}
if (isset($_GET["ok"])) {
    $mensaje = "Producto guardado correctamente.";
}


$q = trim($_GET["q"] ?? "");
$sql = "SELECT p.*, c.nombre AS categoria
        FROM producto p
        JOIN categoria c ON c.id_categoria = p.id_categoria";
$params = [];
if ($q !== "") {
    $sql .= " WHERE p.nombre LIKE ? OR p.codigo LIKE ? OR c.nombre LIKE ?";
    $like = "%" . $q . "%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY p.nombre";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$bajoStock = 0;
foreach ($productos as $p) {
    if ($p["estado"] && $p["stock_actual"] < $p["stock_minimo"]) {
        $bajoStock++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - Productos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-dark bg-dark px-3">
    <a href="inicio.php" class="navbar-brand">TecnoStock</a>
    <a href="logout.php" class="btn btn-sm btn-outline-light">Cerrar sesión</a>
  </nav>

  <div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0">Productos</h4>
      <a href="producto_form.php" class="btn btn-primary">Nuevo producto</a>
    </div>

    <?php if ($mensaje): ?>
      <div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <?php if ($bajoStock > 0): ?>
      <div class="alert alert-warning">
        ⚠️ Hay <strong><?= $bajoStock ?></strong> producto(s) con stock por debajo del mínimo.
      </div>
    <?php endif; ?>

    <form method="GET" class="row g-2 mb-3">
      <div class="col-md-8">
        <input type="text" name="q" class="form-control"
               placeholder="Buscar por nombre, código o categoría"
               value="<?= htmlspecialchars($q) ?>">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-outline-primary flex-grow-1">Buscar</button>
        <a href="productos.php" class="btn btn-outline-secondary">Limpiar</a>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>Código</th><th>Nombre</th><th>Categoría</th>
            <th class="text-end">Precio</th>
            <th class="text-end">Stock</th>
            <th class="text-end">Mínimo</th>
            <th>Estado</th><th></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$productos): ?>
            <tr><td colspan="8" class="text-center text-muted">No se encontraron productos.</td></tr>
          <?php endif; ?>

          <?php foreach ($productos as $p):
              $esBajo = $p["estado"] && $p["stock_actual"] < $p["stock_minimo"];
          ?>
            <tr class="<?= $esBajo ? 'table-warning' : '' ?>">
              <td><?= htmlspecialchars($p["codigo"]) ?></td>
              <td><?= htmlspecialchars($p["nombre"]) ?></td>
              <td><?= htmlspecialchars($p["categoria"]) ?></td>
              <td class="text-end">$<?= number_format($p["precio"], 2, ",", ".") ?></td>
              <td class="text-end">
                <?= (int)$p["stock_actual"] ?>
                <?php if ($esBajo): ?>
                  <span class="badge bg-danger">Stock bajo</span>
                <?php endif; ?>
              </td>
              <td class="text-end"><?= (int)$p["stock_minimo"] ?></td>
              <td>
                <?php if ($p["estado"]): ?>
                  <span class="badge bg-success">Activo</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Inactivo</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="producto_form.php?id=<?= (int)$p["id_producto"] ?>"
                   class="btn btn-sm btn-outline-primary">Editar</a>
                <form method="POST" action="productos.php" class="d-inline">
                  <input type="hidden" name="accion" value="cambiar_estado">
                  <input type="hidden" name="id_producto" value="<?= (int)$p["id_producto"] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-secondary">
                    <?= $p["estado"] ? "Desactivar" : "Activar" ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>