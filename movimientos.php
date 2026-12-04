<?php
session_start();
require "conexion.php";

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}


$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_producto = (int)($_POST["id_producto"] ?? 0);
    $tipo        = $_POST["tipo"] ?? "";
    $cantidad    = trim($_POST["cantidad"] ?? "");
    $observacion = trim($_POST["observacion"] ?? "");

 
    if (!in_array($tipo, ["entrada", "salida"], true)) {
        $errores[] = "Selecciona el tipo de movimiento.";
    }
    if (filter_var($cantidad, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) === false) {
        $errores[] = "La cantidad debe ser un entero mayor que 0.";
    }
    if (strlen($observacion) > 255) {
        $errores[] = "La observación no puede superar 255 caracteres.";
    }

    if (!$errores) {
        $cantidad = (int)$cantidad;

        try {
           
            $pdo->beginTransaction();

            
            $stmt = $pdo->prepare(
                "SELECT stock_actual, stock_minimo, estado FROM producto WHERE id_producto = ? FOR UPDATE"
            );
            $stmt->execute([$id_producto]);
            $prod = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$prod) {
                $errores[] = "El producto no existe.";
            } elseif (!$prod["estado"]) {
                $errores[] = "No se puede mover stock de un producto inactivo.";
            } elseif ($tipo === "salida" && $cantidad > (int)$prod["stock_actual"]) {
                $errores[] = "Stock insuficiente: solo hay " . (int)$prod["stock_actual"] . " unidad(es).";
            }

            if ($errores) {
                $pdo->rollBack();
            } else {
                $nuevoStock = ($tipo === "entrada")
                    ? (int)$prod["stock_actual"] + $cantidad
                    : (int)$prod["stock_actual"] - $cantidad;

                $stmt = $pdo->prepare("UPDATE producto SET stock_actual = ? WHERE id_producto = ?");
                $stmt->execute([$nuevoStock, $id_producto]);

                $stmt = $pdo->prepare(
                    "INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$tipo, $cantidad, $observacion, $id_producto, $_SESSION["id_usuario"]]);

                $pdo->commit();

                $texto = "Movimiento registrado. Stock actual: $nuevoStock.";
                $clase = "success";
                if ($nuevoStock < (int)$prod["stock_minimo"]) {
                    $texto .= " ⚠️ El stock quedó por debajo del mínimo (" . (int)$prod["stock_minimo"] . ").";
                    $clase = "warning";
                }
                $_SESSION["flash"] = ["clase" => $clase, "texto" => $texto];
                header("Location: movimientos.php");
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = "No se pudo registrar el movimiento. Intenta de nuevo.";
        }
    }
}


$productos = $pdo->query(
    "SELECT id_producto, codigo, nombre, stock_actual
     FROM producto WHERE estado = 1 ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);


$historial = $pdo->query(
    "SELECT m.fecha_hora, m.tipo, m.cantidad, m.observacion,
            p.codigo, p.nombre AS producto, u.nombre AS usuario
     FROM movimiento m
     JOIN producto p ON p.id_producto = m.id_producto
     JOIN usuario  u ON u.id_usuario  = m.id_usuario
     ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
     LIMIT 50"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - Movimientos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-dark bg-dark px-3">
    <a href="inicio.php" class="navbar-brand">TecnoStock</a>
    <a href="logout.php" class="btn btn-sm btn-outline-light">Cerrar sesión</a>
  </nav>

  <div class="container mt-4">
    <h4>Movimientos de inventario</h4>

    <?php if ($flash): ?>
      <div class="alert alert-<?= htmlspecialchars($flash["clase"]) ?>"><?= htmlspecialchars($flash["texto"]) ?></div>
    <?php endif; ?>

    <?php if ($errores): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errores as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" class="row g-3 mb-4">
      <div class="col-md-5">
        <label class="form-label">Producto</label>
        <select name="id_producto" class="form-select" required>
          <option value="">Selecciona...</option>
          <?php foreach ($productos as $p): ?>
            <option value="<?= (int)$p["id_producto"] ?>"
              <?= (int)($_POST["id_producto"] ?? 0) === (int)$p["id_producto"] ? "selected" : "" ?>>
              <?= htmlspecialchars($p["codigo"] . " - " . $p["nombre"] . " (stock: " . $p["stock_actual"] . ")") ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Tipo</label>
        <select name="tipo" class="form-select" required>
          <option value="">Selecciona...</option>
          <option value="entrada" <?= ($_POST["tipo"] ?? "") === "entrada" ? "selected" : "" ?>>Entrada</option>
          <option value="salida"  <?= ($_POST["tipo"] ?? "") === "salida"  ? "selected" : "" ?>>Salida</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Cantidad</label>
        <input type="number" name="cantidad" class="form-control" min="1" step="1" required
               value="<?= htmlspecialchars($_POST["cantidad"] ?? "") ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Observación (opcional)</label>
        <input type="text" name="observacion" class="form-control" maxlength="255"
               value="<?= htmlspecialchars($_POST["observacion"] ?? "") ?>">
      </div>
      <div class="col-12">
        <button type="submit" class="btn btn-primary">Registrar movimiento</button>
      </div>
    </form>

    <h5>Últimos movimientos</h5>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>Fecha y hora</th><th>Producto</th><th>Tipo</th>
            <th class="text-end">Cantidad</th><th>Observación</th><th>Usuario</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$historial): ?>
            <tr><td colspan="6" class="text-center text-muted">Aún no hay movimientos.</td></tr>
          <?php endif; ?>
          <?php foreach ($historial as $m): ?>
            <tr>
              <td><?= htmlspecialchars($m["fecha_hora"]) ?></td>
              <td><?= htmlspecialchars($m["codigo"] . " - " . $m["producto"]) ?></td>
              <td>
                <?php if ($m["tipo"] === "entrada"): ?>
                  <span class="badge bg-success">Entrada</span>
                <?php else: ?>
                  <span class="badge bg-danger">Salida</span>
                <?php endif; ?>
              </td>
              <td class="text-end"><?= (int)$m["cantidad"] ?></td>
              <td><?= htmlspecialchars($m["observacion"] ?? "") ?></td>
              <td><?= htmlspecialchars($m["usuario"]) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>