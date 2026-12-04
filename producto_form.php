<?php
session_start();
require "conexion.php";

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

$id = (int)($_GET["id"] ?? $_POST["id_producto"] ?? 0);

$producto = [
    "codigo" => "", "nombre" => "", "descripcion" => "",
    "precio" => "", "stock_actual" => "0", "stock_minimo" => "0",
    "id_categoria" => ""
];
$errores = [];

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM producto WHERE id_producto = ?");
    $stmt->execute([$id]);
    $existente = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$existente) {
        header("Location: productos.php");
        exit;
    }
    $producto = $existente;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {    
    $codigo       = ($id > 0) ? $existente["codigo"] : trim($_POST["codigo"] ?? "");
    $nombre       = trim($_POST["nombre"] ?? "");
    $descripcion  = trim($_POST["descripcion"] ?? "");
    $precio       = trim($_POST["precio"] ?? "");
    $stock_actual = ($id > 0) ? (string)$existente["stock_actual"] : trim($_POST["stock_actual"] ?? "");
    $stock_minimo = trim($_POST["stock_minimo"] ?? "");
    $id_categoria = (int)($_POST["id_categoria"] ?? 0);

    if ($codigo === "" || strlen($codigo) > 30) {
        $errores[] = "El código es obligatorio (máximo 30 caracteres).";
    }
    if ($nombre === "") {
        $errores[] = "El nombre es obligatorio.";
    }
    if (!is_numeric($precio) || $precio < 0) {
        $errores[] = "El precio debe ser un número igual o mayor que 0.";
    }
    if (filter_var($stock_actual, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]) === false) {
        $errores[] = "El stock actual debe ser un entero igual o mayor que 0.";
    }
    if (filter_var($stock_minimo, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]) === false) {
        $errores[] = "El stock mínimo debe ser un entero igual o mayor que 0.";
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM categoria
         WHERE id_categoria = ? AND (estado = 1 OR id_categoria = ?)"
    );
    $stmt->execute([$id_categoria, $id > 0 ? (int)$existente["id_categoria"] : 0]);
    if ($stmt->fetchColumn() == 0) {
        $errores[] = "Selecciona una categoría válida.";
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM producto WHERE codigo = ? AND id_producto <> ?");
    $stmt->execute([$codigo, $id]);
    if ($stmt->fetchColumn() > 0) {
        $errores[] = "Ya existe un producto con ese código.";
    }

    if (!$errores) {
        if ($id > 0) {
            $stmt = $pdo->prepare(
                "UPDATE producto
                 SET nombre = ?, descripcion = ?, precio = ?,
                     stock_minimo = ?, id_categoria = ?
                 WHERE id_producto = ?"
            );
            $stmt->execute([$nombre, $descripcion, $precio, $stock_minimo, $id_categoria, $id]);
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO producto
                 (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, id_categoria)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$codigo, $nombre, $descripcion, $precio, $stock_actual, $stock_minimo, $id_categoria]);
        }
                if (isset($_POST["otro"]) && $id === 0) {
            header("Location: producto_form.php?creado=1");   
        } else {
            header("Location: productos.php?ok=1");           
        }
        exit;
    }

   
    $producto = [
        "codigo" => $codigo, "nombre" => $nombre, "descripcion" => $descripcion,
        "precio" => $precio, "stock_actual" => $stock_actual,
        "stock_minimo" => $stock_minimo, "id_categoria" => $id_categoria
    ];
}


$stmt = $pdo->prepare("SELECT * FROM categoria WHERE estado = 1 OR id_categoria = ? ORDER BY nombre");
$stmt->execute([(int)$producto["id_categoria"]]);
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - <?= $id > 0 ? "Editar" : "Nuevo" ?> producto</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-dark bg-dark px-3">
    <a href="inicio.php" class="navbar-brand">TecnoStock</a>
    <a href="logout.php" class="btn btn-sm btn-outline-light">Cerrar sesión</a>
  </nav>

  <div class="container mt-4" style="max-width: 700px;">
    <h4><?= $id > 0 ? "Editar producto" : "Nuevo producto" ?></h4>
        <?php if (isset($_GET["creado"])): ?>
      <div class="alert alert-success">Producto creado. Puedes agregar otro.</div>
    <?php endif; ?>
            <button type="submit" class="btn btn-primary">Guardar</button>
        <?php if ($id === 0): ?>
          <button type="submit" name="otro" value="1" class="btn btn-success">Guardar y crear otro</button>
        <?php endif; ?>
        <a href="productos.php" class="btn btn-outline-secondary">Ver listado</a>

    <?php if ($errores): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errores as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST">
      <?php if ($id > 0): ?>
        <input type="hidden" name="id_producto" value="<?= $id ?>">
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Código</label>
          <input type="text" name="codigo" class="form-control" maxlength="30" required
                 value="<?= htmlspecialchars($producto["codigo"]) ?>"
                 <?= $id > 0 ? "readonly" : "" ?>>
        </div>
        <div class="col-md-8">
          <label class="form-label">Nombre</label>
          <input type="text" name="nombre" class="form-control" maxlength="100" required
                 value="<?= htmlspecialchars($producto["nombre"]) ?>">
        </div>

        <div class="col-12">
          <label class="form-label">Descripción</label>
          <input type="text" name="descripcion" class="form-control" maxlength="255"
                 value="<?= htmlspecialchars($producto["descripcion"] ?? "") ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Categoría</label>
          <select name="id_categoria" class="form-select" required>
            <option value="">Selecciona...</option>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= (int)$c["id_categoria"] ?>"
                <?= (int)$producto["id_categoria"] === (int)$c["id_categoria"] ? "selected" : "" ?>>
                <?= htmlspecialchars($c["nombre"]) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Precio</label>
          <input type="number" name="precio" class="form-control" min="0" step="0.01" required
                 value="<?= htmlspecialchars((string)$producto["precio"]) ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Stock actual</label>
          <input type="number" name="stock_actual" class="form-control" min="0" step="1" required
                 value="<?= htmlspecialchars((string)$producto["stock_actual"]) ?>">
        </div>
                <div class="col-md-6">
          <label class="form-label"><?= $id > 0 ? "Stock actual (cambia con movimientos)" : "Stock inicial" ?></label>
          <input type="number" name="stock_actual" class="form-control" min="0" step="1" required
                 value="<?= htmlspecialchars((string)$producto["stock_actual"]) ?>"
                 <?= $id > 0 ? "readonly" : "" ?>>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="productos.php" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</body>
</html>