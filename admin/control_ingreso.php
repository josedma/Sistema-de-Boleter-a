<?php
// ================================================================
//  CINE REGIO - Control de Ingreso (Administrador)
// ================================================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

verificarAdmin();

$pdo    = getDB();
$config = getConfig();
$msg    = '';
$msgTipo= 'ok';

function existeColumna(PDO $pdo, string $tabla, string $columna): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
           FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = ?
            AND COLUMN_NAME = ?'
    );
    $stmt->execute([$tabla, $columna]);
    return (int) $stmt->fetchColumn() > 0;
}

function asegurarColumnasIngreso(PDO $pdo): bool {
    $tieneIngreso = existeColumna($pdo, 'boletas', 'ingreso_estado');
    $tieneFecha   = existeColumna($pdo, 'boletas', 'fecha_ingreso');

    if ($tieneIngreso && $tieneFecha) {
        return true;
    }

    $alterParts = [];
    if (!$tieneIngreso) {
        $alterParts[] = 'ADD COLUMN ingreso_estado TINYINT(1) NOT NULL DEFAULT 0 AFTER estado';
    }
    if (!$tieneFecha) {
        $alterParts[] = 'ADD COLUMN fecha_ingreso DATETIME NULL AFTER fecha_asignacion';
    }

    if (empty($alterParts)) {
        return true;
    }

    try {
        $sql = 'ALTER TABLE boletas ' . implode(', ', $alterParts);
        $pdo->exec($sql);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

$ingresoDisponible = asegurarColumnasIngreso($pdo);
if (!$ingresoDisponible) {
    $msg = 'No se pudieron crear las columnas de control de ingreso en la tabla boletas.';
    $msgTipo = 'err';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'marcar_ingreso') {
    $id = (int) ($_POST['boleta_id'] ?? 0);

    if (!$ingresoDisponible) {
        $msg = 'El control de ingreso no esta disponible hasta que se actualice la base de datos.';
        $msgTipo = 'err';
    } elseif ($id <= 0) {
        $msg = 'Boleta invalida.';
        $msgTipo = 'err';
    } else {
        $stmt = $pdo->prepare(
            'UPDATE boletas
                SET ingreso_estado = 1,
                    fecha_ingreso = NOW()
              WHERE id = ?
                AND estado = "pagado"
                AND ingreso_estado = 0'
        );
        $stmt->execute([$id]);

        if ($stmt->rowCount() > 0) {
            $msg = 'Ingreso registrado correctamente. Esta boleta ya no podra usarse otra vez.';
            $msgTipo = 'ok';
        } else {
            $s = $pdo->prepare('SELECT codigo, estado, ingreso_estado, fecha_ingreso FROM boletas WHERE id = ? LIMIT 1');
            $s->execute([$id]);
            $b = $s->fetch();

            if (!$b) {
                $msg = 'La boleta ya no existe.';
                $msgTipo = 'err';
            } elseif ((int) ($b['ingreso_estado'] ?? 0) === 1) {
                $f = $b['fecha_ingreso'] ? date('d/m/Y H:i', strtotime((string) $b['fecha_ingreso'])) : 'fecha no disponible';
                $msg = 'La boleta ' . e($b['codigo']) . ' ya habia ingresado (' . $f . ').';
                $msgTipo = 'err';
            } elseif (($b['estado'] ?? '') !== 'pagado') {
                $msg = 'La boleta no esta pagada. No se puede registrar ingreso.';
                $msgTipo = 'err';
            } else {
                $msg = 'No se pudo registrar el ingreso. Intenta nuevamente.';
                $msgTipo = 'err';
            }
        }
    }
}

$tipoBusq = $_GET['tipo'] ?? 'codigo';
$tipoBusq = $tipoBusq === 'cedula' ? 'cedula' : 'codigo';
$q = trim($_GET['q'] ?? '');
$resultados = [];
$buscado = false;

if ($q !== '') {
    $buscado = true;

    if (!$ingresoDisponible) {
        $msg = 'Actualiza la base de datos para habilitar la consulta de ingreso.';
        $msgTipo = 'err';
    } elseif ($tipoBusq === 'codigo') {
        $stmt = $pdo->prepare(
            'SELECT *
               FROM boletas
              WHERE codigo = ?
              LIMIT 1'
        );
        $stmt->execute([$q]);
        $fila = $stmt->fetch();
        if ($fila) {
            $resultados[] = $fila;
        }
    } else {
        $stmt = $pdo->prepare(
            'SELECT *
               FROM boletas
              WHERE cedula_cliente LIKE ?
              ORDER BY created_at DESC
              LIMIT 30'
        );
        $stmt->execute(["%$q%"]);
        $resultados = $stmt->fetchAll();
    }
}

function badgeIngreso(array $b): string {
    $ingreso = (int) ($b['ingreso_estado'] ?? 0) === 1;

    if ($ingreso) {
        $fecha = $b['fecha_ingreso']
            ? date('d/m/Y H:i', strtotime((string) $b['fecha_ingreso']))
            : 'sin fecha';
        return '<span style="background:#004c99;color:#fff;padding:4px 10px;border-radius:3px;font-size:.75rem;font-weight:700;">INGRESO REGISTRADO (' . e($fecha) . ')</span>';
    }

    return '<span style="background:#995c00;color:#fff;padding:4px 10px;border-radius:3px;font-size:.75rem;font-weight:700;">SIN INGRESO</span>';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Control de Ingreso - <?= e($config['nombre_cine'] ?? 'Cine Regio') ?></title>
  <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { background:#1a1a1a; color:#fff; font-family:Arial,sans-serif; min-height:100vh; }
    .layout { display:flex; min-height:100vh; }

    .sidebar {
      width:220px; background:#111; border-right:2px solid #cc0000;
      display:flex; flex-direction:column; flex-shrink:0;
      position:sticky; top:0; height:100vh; overflow-y:auto;
    }
    .sidebar .brand { padding:22px 18px; font-size:1.1rem; font-weight:900; letter-spacing:3px; border-bottom:1px solid #222; }
    .sidebar .brand span { color:#cc0000; }
    .sidebar nav { padding:14px 0; flex:1; }
    .sidebar nav a {
      display:block; padding:11px 18px; color:#aaa; text-decoration:none;
      font-size:.83rem; letter-spacing:1px; text-transform:uppercase;
      transition:all .2s; border-left:3px solid transparent;
    }
    .sidebar nav a:hover, .sidebar nav a.active {
      color:#fff; background:#1e1e1e; border-left-color:#cc0000;
    }
    .sidebar .sidebar-footer { padding:14px 18px; border-top:1px solid #222; font-size:.75rem; color:#555; }
    .sidebar .sidebar-footer a { color:#cc0000; text-decoration:none; }

    .main { flex:1; padding:28px 32px; overflow-x:hidden; }
    .page-title {
      font-size:1.3rem; font-weight:700; letter-spacing:2px; text-transform:uppercase;
      margin-bottom:20px; border-bottom:1px solid #333; padding-bottom:10px;
    }

    .panel {
      background:#222; border:1px solid #333; border-top:3px solid #cc0000;
      padding:22px; margin-bottom:22px;
    }
    .panel h2 { font-size:.92rem; letter-spacing:2px; text-transform:uppercase; color:#cc0000; margin-bottom:16px; }

    .alert { padding:12px 16px; font-size:.88rem; margin-bottom:18px; border-left:4px solid; }
    .alert-ok  { background:rgba(0,100,0,.2);  border-color:#006600; color:#80ff80; }
    .alert-err { background:rgba(204,0,0,.15); border-color:#cc0000; color:#ff8080; }

    .search-form { display:flex; gap:10px; flex-wrap:wrap; align-items:end; }
    .form-group { display:flex; flex-direction:column; gap:6px; }
    .form-group label { font-size:.72rem; letter-spacing:1px; text-transform:uppercase; color:#aaa; }
    .form-group input, .form-group select {
      background:#2a2a2a; border:1px solid #444; border-bottom:2px solid #cc0000;
      color:#fff; padding:9px 12px; font-size:.9rem; outline:none;
    }

    .btn { background:#cc0000; color:#fff; border:none; padding:10px 18px;
      font-size:.85rem; font-weight:700; letter-spacing:1px; text-transform:uppercase;
      cursor:pointer; transition:background .2s; white-space:nowrap; }
    .btn:hover { background:#e60000; }
    .btn:disabled { opacity:.5; cursor:not-allowed; }

    .table-wrap { overflow-x:auto; margin-top:10px; }
    table { width:100%; border-collapse:collapse; font-size:.85rem; }
    thead th {
      background:#cc0000; color:#fff; padding:10px 9px;
      text-align:left; font-size:.72rem; letter-spacing:1.5px; text-transform:uppercase;
      white-space:nowrap;
    }
    tbody td { padding:10px 9px; border-bottom:1px solid #2a2a2a; color:#ccc; vertical-align:middle; }
    tbody tr:hover td { background:#252525; }
    .code-cell { font-weight:700; font-size:.95rem; letter-spacing:1.5px; color:#fff; }

    @media(max-width:700px){
      .sidebar { display:none; }
      .main { padding:16px 12px; }
      .search-form { flex-direction:column; align-items:stretch; }
      .search-form .btn { width:100%; }
    }
  </style>
</head>
<body>
<div class="layout">

<aside class="sidebar">
  <div class="brand">ICC <span>ED</span></div>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="control_ingreso.php" class="active">Control de ingreso</a>
    <a href="configuracion.php">Configuracion</a>
    <a href="../consulta.php">Consulta publica</a>
  </nav>
  <div class="sidebar-footer">
    <?= e($_SESSION['nombre']) ?><br>
    <a href="../logout.php">Cerrar sesion -></a>
  </div>
</aside>

<main class="main">
  <div class="page-title">Control de ingreso</div>

  <?php if ($msg !== ''): ?>
    <div class="alert alert-<?= $msgTipo === 'err' ? 'err' : 'ok' ?>"><?= $msg ?></div>
  <?php endif; ?>

  <div class="panel">
    <h2>Buscar boleta</h2>
    <form method="GET" class="search-form">
      <div class="form-group">
        <label for="tipo">Buscar por</label>
        <select name="tipo" id="tipo">
          <option value="codigo" <?= $tipoBusq === 'codigo' ? 'selected' : '' ?>>Codigo</option>
          <option value="cedula" <?= $tipoBusq === 'cedula' ? 'selected' : '' ?>>Cedula</option>
        </select>
      </div>
      <div class="form-group" style="min-width:260px;">
        <label for="q">Valor</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Ej: 12345678">
      </div>
      <button class="btn" type="submit">Consultar</button>
    </form>
  </div>

  <div class="panel">
    <h2>Resultado de consulta</h2>
    <?php if (!$buscado): ?>
      <p style="color:#777;font-size:.9rem;">Busca por codigo o cedula para validar si la boleta existe y si ya ingreso.</p>
    <?php elseif (empty($resultados)): ?>
      <p style="color:#ff8080;font-size:.9rem;">No se encontro ninguna boleta para esa consulta.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Codigo</th>
              <th>Cliente</th>
              <th>Cedula</th>
              <th>Sala / Asiento</th>
              <th>Pago</th>
              <th>Ingreso</th>
              <th>Accion</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($resultados as $b): ?>
            <?php
              $esPagado = ($b['estado'] ?? '') === 'pagado';
              $yaIngreso = (int) ($b['ingreso_estado'] ?? 0) === 1;
            ?>
            <tr>
              <td class="code-cell"><?= e($b['codigo']) ?></td>
              <td><?= e($b['nombre_cliente'] ?: '-') ?></td>
              <td><?= e($b['cedula_cliente'] ?: '-') ?></td>
              <td><?= e($b['sala'] ? ($b['sala'] . ' / ' . $b['fila'] . '-' . $b['asiento']) : '-') ?></td>
              <td>
                <?= ($b['estado'] ?? '') === 'pagado'
                  ? '<span style="background:#006600;color:#fff;padding:4px 10px;border-radius:3px;font-size:.75rem;font-weight:700;">PAGADO</span>'
                  : '<span style="background:#cc0000;color:#fff;padding:4px 10px;border-radius:3px;font-size:.75rem;font-weight:700;">PENDIENTE</span>' ?>
              </td>
              <td><?= badgeIngreso($b) ?></td>
              <td>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="accion" value="marcar_ingreso">
                  <input type="hidden" name="boleta_id" value="<?= (int) $b['id'] ?>">
                  <button type="submit" class="btn" <?= (!$esPagado || $yaIngreso) ? 'disabled' : '' ?>>
                    <?= $yaIngreso ? 'Ya ingreso' : (!$esPagado ? 'Pago pendiente' : 'Marcar ingreso') ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</main>
</div>
</body>
</html>