<?php
// ================================================================
//  CINE REGIO - Dashboard Administrador (con generación de PDF)
// ================================================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

verificarAdmin();

$pdo    = getDB();
$config = getConfig();
$msg    = '';
$msgTipo= 'ok';

// ── Función: generar PDF en PHP puro y enviarlo al navegador ──────
function enviarPDF(array $boletasData, array $config, string $filename): void {
    require_once __DIR__ . '/../includes/pdf_boleta.php';
    generarBoletasPDF($boletasData, $config, 'D', $filename);
    exit;
}

// ── POST: acciones ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {

    // ── GENERAR boletas nuevas + PDF ─────────────────────────────
    if ($_POST['accion'] === 'generar') {
        $cantidad  = max(1, min(50, (int) ($_POST['cantidad'] ?? 1)));
        $generadas = [];

        for ($i = 0; $i < $cantidad; $i++) {
            $codigo = generarCodigo();
            $serie  = generarNumeroSerie();
            $stmt   = $pdo->prepare(
                'INSERT INTO boletas (codigo, numero_serie) VALUES (?, ?)'
            );
            $stmt->execute([$codigo, $serie]);
            $generadas[] = [
                'codigo'        => $codigo,
                'numero_serie'  => $serie,
                'sala'          => '',
                'fila'          => '',
                'asiento'       => '',
                'nombre_cliente'=> '',
                'cedula_cliente'=> '',
            ];
        }

        $filename = 'boletas_' . date('Ymd_His') . '_' . $cantidad . 'pcs.pdf';
        enviarPDF($generadas, $config, $filename);

        // Si falla la descarga, mostrar mensaje
        $msg    = '⚠ Se generaron ' . count($generadas) . ' boleta(s) pero hubo un error al crear el PDF. '
                . 'Revisa que el archivo ticket_bg.png esté en la carpeta del proyecto y que PHP tenga permisos de escritura.';
        $msgTipo= 'err';
    }

    // ── IMPRIMIR boletas seleccionadas ───────────────────────────
    if ($_POST['accion'] === 'imprimir') {
        $ids = array_filter(array_map('intval', (array) ($_POST['boleta_ids'] ?? [])));

        if (empty($ids)) {
            $msg    = '⚠ Selecciona al menos una boleta.';
            $msgTipo= 'err';
        } else {
            $ph   = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM boletas WHERE id IN ($ph)");
            $stmt->execute(array_values($ids));
            $rows = $stmt->fetchAll();

            if ($rows) {
                $filename = 'boletas_sel_' . date('Ymd_His') . '.pdf';
                enviarPDF($rows, $config, $filename);
            }

            $msg    = '⚠ Error al generar el PDF de las boletas seleccionadas.';
            $msgTipo= 'err';
        }
    }

    // ── ASIGNAR cliente a boleta ─────────────────────────────────
    if ($_POST['accion'] === 'asignar') {
        $id     = (int) ($_POST['boleta_id']    ?? 0);
        $nombre = trim($_POST['nombre_cliente'] ?? '');
        $cedula = trim($_POST['cedula_cliente'] ?? '');
        $sala   = trim($_POST['sala']           ?? '');
        $fila   = trim($_POST['fila']           ?? '');
        $asiento= trim($_POST['asiento']        ?? '');

        if ($id && $nombre && $cedula) {
            $stmt = $pdo->prepare(
                'UPDATE boletas
                    SET nombre_cliente=?, cedula_cliente=?, sala=?, fila=?,
                        asiento=?, fecha_asignacion=NOW(), estado="pagado"
                  WHERE id = ?'
            );
            $stmt->execute([$nombre, $cedula, $sala, $fila, $asiento, $id]);
            $msg = '✔ Boleta asignada y marcada como pagada.';
        } else {
            $msg    = '⚠ Completa al menos nombre y cédula del cliente.';
            $msgTipo= 'err';
        }
    }

    // ── ELIMINAR boleta ──────────────────────────────────────────
    if ($_POST['accion'] === 'eliminar') {
        $id   = (int) ($_POST['boleta_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM boletas WHERE id = ?');
        $stmt->execute([$id]);
        $msg = '✔ Boleta eliminada correctamente.';
    }
}

// ── Estadísticas ─────────────────────────────────────────────────
$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(estado='pendiente') AS pendientes,
            SUM(estado='pagado')    AS pagadas
       FROM boletas"
)->fetch();

// ── Filtro + paginación ───────────────────────────────────────────
$filtro  = $_GET['filtro'] ?? 'todas';
$busqCod = trim($_GET['buscar'] ?? '');
$where   = '';

if ($filtro === 'pendientes') $where = "WHERE estado='pendiente'";
if ($filtro === 'pagadas')    $where = "WHERE estado='pagado'";

if ($busqCod !== '') {
    $and   = $where === '' ? 'WHERE' : $where . ' AND';
    $where = "$and (codigo LIKE :q1 OR cedula_cliente LIKE :q2 OR nombre_cliente LIKE :q3)";
}

$page   = max(1, (int) ($_GET['p'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

if ($busqCod !== '') {
    $cntS = $pdo->prepare("SELECT COUNT(*) FROM boletas $where");
    $params = [
        ':q1' => "%$busqCod%",
        ':q2' => "%$busqCod%",
        ':q3' => "%$busqCod%",
    ];
    $cntS->execute($params);
    $total = (int) $cntS->fetchColumn();
    $lstS  = $pdo->prepare("SELECT * FROM boletas $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $lstS->execute($params);
} else {
    $total = (int) $pdo->query("SELECT COUNT(*) FROM boletas $where")->fetchColumn();
    $lstS  = $pdo->query("SELECT * FROM boletas $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
}
$boletas = $lstS->fetchAll();
$paginas = (int) ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — <?= e($config['nombre_cine'] ?? 'Cine Regio') ?></title>
  <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { background:#1a1a1a; color:#fff; font-family:Arial,sans-serif; min-height:100vh; }
    .layout { display:flex; min-height:100vh; }

    /* Sidebar */
    .sidebar {
      width:220px; background:#111; border-right:2px solid #cc0000;
      display:flex; flex-direction:column; flex-shrink:0;
      position:sticky; top:0; height:100vh; overflow-y:auto;
    }
    .sidebar .brand { padding:22px 18px; font-size:1.1rem; font-weight:900;
      letter-spacing:3px; border-bottom:1px solid #222; }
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
    .sidebar .sidebar-footer { padding:14px 18px; border-top:1px solid #222;
      font-size:.75rem; color:#555; }
    .sidebar .sidebar-footer a { color:#cc0000; text-decoration:none; }

    /* Main */
    .main { flex:1; padding:28px 32px; overflow-x:hidden; }
    .page-title {
      font-size:1.4rem; font-weight:700; letter-spacing:2px; text-transform:uppercase;
      margin-bottom:22px; border-bottom:1px solid #333; padding-bottom:10px;
    }

    /* Stats */
    .stats { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:22px; }
    .stat-card {
      background:#222; border:1px solid #333; border-top:3px solid #cc0000;
      padding:18px 22px; flex:1; min-width:130px;
    }
    .stat-card .num { font-size:2.2rem; font-weight:900; color:#cc0000; line-height:1; }
    .stat-card .lbl { font-size:.72rem; letter-spacing:1.5px; text-transform:uppercase; color:#888; margin-top:5px; }

    /* Panel */
    .panel {
      background:#222; border:1px solid #333; border-top:3px solid #cc0000;
      padding:22px; margin-bottom:22px;
    }
    .panel h2 { font-size:.92rem; letter-spacing:2px; text-transform:uppercase;
      color:#cc0000; margin-bottom:16px; }

    /* Formulario */
    .gen-form { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
    .form-group { display:flex; flex-direction:column; gap:6px; }
    .form-group label { font-size:.72rem; letter-spacing:1px; text-transform:uppercase; color:#aaa; }
    .form-group input {
      background:#2a2a2a; border:1px solid #444; border-bottom:2px solid #cc0000;
      color:#fff; padding:9px 12px; font-size:.9rem; outline:none;
    }

    /* Botones */
    .btn { background:#cc0000; color:#fff; border:none; padding:10px 18px;
      font-size:.85rem; font-weight:700; letter-spacing:1px; text-transform:uppercase;
      cursor:pointer; transition:background .2s; white-space:nowrap; }
    .btn:hover { background:#e60000; }
    .btn-sm { padding:6px 11px; font-size:.74rem; }
    .btn-grey { background:#444; } .btn-grey:hover { background:#555; }
    .btn-blue { background:#004c99; } .btn-blue:hover { background:#0066cc; }

    /* Alerts */
    .alert { padding:12px 16px; font-size:.88rem; margin-bottom:18px; border-left:4px solid; }
    .alert-ok  { background:rgba(0,100,0,.2);  border-color:#006600; color:#80ff80; }
    .alert-err { background:rgba(204,0,0,.15); border-color:#cc0000; color:#ff8080; }

    /* PDF info badge */
    .info-badge {
      display:inline-flex; align-items:center; gap:6px;
      background:rgba(0,80,180,.15); border:1px solid #004c99;
      color:#80aaff; padding:8px 14px; font-size:.79rem; margin-top:10px;
    }

    /* Filter bar */
    .filter-bar { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:12px; }
    .filter-bar a {
      padding:7px 14px; font-size:.78rem; letter-spacing:1px; text-transform:uppercase;
      text-decoration:none; color:#aaa; border:1px solid #444; transition:all .2s;
    }
    .filter-bar a.active, .filter-bar a:hover { background:#cc0000; color:#fff; border-color:#cc0000; }
    .filter-bar .sfm { display:flex; gap:0; margin-left:auto; }
    .filter-bar .sfm input {
      background:#2a2a2a; border:1px solid #444; border-right:none;
      color:#fff; padding:7px 11px; font-size:.82rem; outline:none; width:180px;
    }
    .filter-bar .sfm button {
      background:#444; color:#fff; border:none; padding:7px 13px; cursor:pointer; font-size:.85rem;
    }
    .filter-bar .sfm button:hover { background:#cc0000; }

    /* Bulk bar */
    .bulk-bar {
      display:flex; gap:10px; align-items:center; flex-wrap:wrap;
      background:#1e1e1e; border:1px solid #2a2a2a; padding:9px 14px; margin-bottom:10px;
    }
    .bulk-bar span { font-size:.78rem; color:#666; }

    /* Tabla */
    .table-wrap { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; font-size:.85rem; }
    thead th {
      background:#cc0000; color:#fff; padding:10px 9px;
      text-align:left; font-size:.72rem; letter-spacing:1.5px; text-transform:uppercase;
      white-space:nowrap;
    }
    tbody td { padding:9px 9px; border-bottom:1px solid #2a2a2a; color:#ccc; }
    tbody tr:hover td { background:#252525; }
    .code-cell { font-weight:700; font-size:.95rem; letter-spacing:1.5px; color:#fff; }
    input[type="checkbox"] { accent-color:#cc0000; width:14px; height:14px; cursor:pointer; }

    /* Paginación */
    .pager { display:flex; gap:5px; margin-top:14px; justify-content:center; flex-wrap:wrap; }
    .pager a, .pager span {
      padding:6px 12px; font-size:.8rem; text-decoration:none;
      border:1px solid #444; color:#aaa; transition:all .2s;
    }
    .pager a:hover { background:#cc0000; color:#fff; border-color:#cc0000; }
    .pager .current { background:#cc0000; color:#fff; border-color:#cc0000; }

    /* Modal */
    .modal-overlay {
      display:none; position:fixed; inset:0; background:rgba(0,0,0,.85); z-index:999;
      align-items:center; justify-content:center; padding:20px;
    }
    .modal-overlay.open { display:flex; }
    .modal {
      background:#222; border:1px solid #cc0000; border-top:4px solid #cc0000;
      padding:28px; width:100%; max-width:480px; position:relative; max-height:90vh; overflow-y:auto;
    }
    .modal h3 { font-size:.93rem; letter-spacing:2px; text-transform:uppercase; color:#cc0000; margin-bottom:16px; }
    .modal .close-btn { position:absolute; top:10px; right:14px;
      background:none; border:none; color:#888; font-size:1.4rem; cursor:pointer; }
    .modal .close-btn:hover { color:#fff; }
    .modal .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .modal .form-grid .full { grid-column:1/-1; }
    .modal .form-group input { width:100%; }

    @media(max-width:700px){
      .sidebar { display:none; }
      .main { padding:16px 12px; }
      .stats { flex-direction:column; }
      .gen-form { flex-direction:column; }
      .modal .form-grid { grid-template-columns:1fr; }
    }
  </style>
</head>
<body>
<div class="layout">

<!-- Sidebar -->
<aside class="sidebar">
  <div class="brand">🎬 <span>ICC</span> ED</div>
  <nav>
    <a href="dashboard.php" class="active">📊 Dashboard</a>
        <a href="control_ingreso.php">Control de ingreso</a>
    <a href="configuracion.php">⚙ Configuración</a>
    <a href="../consulta.php">🎟 Consulta Pública</a>
  </nav>
  <div class="sidebar-footer">
    👤 <?= e($_SESSION['nombre']) ?><br>
    <a href="../logout.php">Cerrar sesión →</a>
  </div>
</aside>

<!-- Main -->
<main class="main">
  <div class="page-title">📊 Dashboard de Boletas</div>

  <?php if ($msg !== ''): ?>
    <div class="alert alert-<?= $msgTipo === 'err' ? 'err' : 'ok' ?>"><?= $msg ?></div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card">
      <div class="num"><?= $stats['total'] ?></div>
      <div class="lbl">Total Boletas</div>
    </div>
    <div class="stat-card">
      <div class="num" style="color:#ff8800;"><?= $stats['pendientes'] ?></div>
      <div class="lbl">Pendientes</div>
    </div>
    <div class="stat-card">
      <div class="num" style="color:#00cc00;"><?= $stats['pagadas'] ?></div>
      <div class="lbl">Pagadas</div>
    </div>
  </div>

  <!-- Panel: Generar -->
  <div class="panel">
    <h2>🖨 Generar Boletas + PDF</h2>
    <form method="POST" id="form-generar" target="pdf-download-frame">
      <input type="hidden" name="accion" value="generar">
      <div class="gen-form">
        <div class="form-group">
          <label for="cantidad">Cantidad (1–50)</label>
          <input type="number" id="cantidad" name="cantidad"
                 value="1" min="1" max="50" style="width:90px;">
        </div>
        <button type="submit" class="btn" id="btn-generar">
          🖨 Generar y Descargar PDF
        </button>
      </div>
    </form>
    <div class="info-badge">
      📄 Los códigos se guardan en la BD y el PDF con el diseño de tu imagen se descarga automáticamente
    </div>
  </div>

  <!-- Panel: Listado -->
  <div class="panel">
    <h2>🎟 Listado de Boletas</h2>

    <div class="filter-bar">
      <a href="?filtro=todas"      class="<?= $filtro==='todas'      ? 'active':'' ?>">Todas</a>
      <a href="?filtro=pendientes" class="<?= $filtro==='pendientes' ? 'active':'' ?>">Pendientes</a>
      <a href="?filtro=pagadas"    class="<?= $filtro==='pagadas'    ? 'active':'' ?>">Pagadas</a>
      <form class="sfm" method="GET">
        <input type="hidden" name="filtro" value="<?= e($filtro) ?>">
        <input type="text" name="buscar" placeholder="Código, cédula, nombre…"
               value="<?= e($busqCod) ?>">
        <button type="submit">🔍</button>
      </form>
    </div>

    <!-- Formulario con checkboxes + PDF masivo -->
    <form method="POST" id="form-masivo">
      <input type="hidden" name="accion" value="imprimir">

      <div class="bulk-bar">
        <input type="checkbox" id="check-all" title="Seleccionar todas">
        <label for="check-all" style="font-size:.8rem;color:#aaa;cursor:pointer;">
          Seleccionar todo
        </label>
        <span id="sel-count">0 seleccionadas</span>
        <button type="submit" class="btn btn-sm btn-blue" id="btn-pdf-sel">
          🖨 PDF de Seleccionadas
        </button>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:34px;"></th>
              <th>Código</th>
              <th>Serie</th>
              <th>Cliente</th>
              <th>Cédula</th>
              <th>Sala/Asiento</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($boletas)): ?>
              <tr><td colspan="8" style="text-align:center;color:#555;padding:24px;">
                No hay boletas que mostrar.
              </td></tr>
            <?php else: ?>
              <?php foreach ($boletas as $b): ?>
              <tr>
                <td><input type="checkbox" class="row-check" name="boleta_ids[]" value="<?= $b['id'] ?>"></td>
                <td class="code-cell"><?= e($b['codigo']) ?></td>
                <td><?= e($b['numero_serie']) ?></td>
                <td><?= e($b['nombre_cliente'] ?: '—') ?></td>
                <td><?= e($b['cedula_cliente'] ?: '—') ?></td>
                <td><?= e($b['sala'] ? $b['sala'].' / '.$b['fila'].'-'.$b['asiento'] : '—') ?></td>
                <td><?= badgeEstado($b['estado']) ?></td>
                <td style="white-space:nowrap;display:flex;gap:4px;">
                  <button type="button" class="btn btn-sm"
                    onclick="abrirAsignar(<?= $b['id'] ?>,'<?= e($b['codigo']) ?>',
                      '<?= e($b['nombre_cliente'] ?? '') ?>','<?= e($b['cedula_cliente'] ?? '') ?>',
                      '<?= e($b['sala'] ?? '') ?>','<?= e($b['fila'] ?? '') ?>',
                      '<?= e($b['asiento'] ?? '') ?>')">Asignar</button>
                  <button type="button" class="btn btn-sm btn-blue"
                    onclick="pdfUna(<?= $b['id'] ?>,this)">PDF</button>
                  <button type="button" class="btn btn-sm btn-grey"
                    onclick="eliminar(<?= $b['id'] ?>,'<?= e($b['codigo']) ?>')">✕</button>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </form>

    <!-- Paginación -->
    <?php if ($paginas > 1): ?>
    <div class="pager">
      <?php for ($i = 1; $i <= $paginas; $i++): ?>
        <?php $qs = http_build_query(['filtro'=>$filtro,'buscar'=>$busqCod,'p'=>$i]); ?>
        <?php if ($i === $page): ?>
          <span class="current"><?= $i ?></span>
        <?php else: ?>
          <a href="?<?= $qs ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

  </div>
</main>
</div>

<!-- Modal: Asignar -->
<div class="modal-overlay" id="modal-asignar">
  <div class="modal">
    <button class="close-btn" onclick="cerrarModal()">✕</button>
    <h3>📝 Asignar Boleta</h3>
    <p style="color:#888;font-size:.82rem;margin-bottom:16px;">
      Código: <strong id="modal-codigo" style="color:#fff;letter-spacing:2px;"></strong>
    </p>
    <form method="POST">
      <input type="hidden" name="accion"    value="asignar">
      <input type="hidden" name="boleta_id" id="modal-id">
      <div class="form-grid">
        <div class="form-group full">
          <label>Nombre del cliente *</label>
          <input type="text" name="nombre_cliente" id="m-nombre" placeholder="Nombre completo" required>
        </div>
        <div class="form-group full">
          <label>Cédula / Identificación *</label>
          <input type="text" name="cedula_cliente" id="m-cedula" placeholder="Ej: 1234567890" required>
        </div>
        <div class="form-group">
          <label>Sala</label>
          <input type="text" name="sala" id="m-sala" placeholder="Ej: 3">
        </div>
        <div class="form-group">
          <label>Fila</label>
          <input type="text" name="fila" id="m-fila" placeholder="Ej: C">
        </div>
        <div class="form-group">
          <label>Asiento</label>
          <input type="text" name="asiento" id="m-asiento" placeholder="Ej: 14">
        </div>
      </div>
      <div style="margin-top:18px;display:flex;gap:10px;">
        <button type="submit" class="btn">Guardar y Marcar Pagado</button>
        <button type="button" class="btn btn-grey" onclick="cerrarModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- Forms ocultos para eliminar y PDF individual -->
<form method="POST" id="form-del">
  <input type="hidden" name="accion"    value="eliminar">
  <input type="hidden" name="boleta_id" id="del-id">
</form>

<form method="POST" id="form-pdf-1">
  <input type="hidden" name="accion" value="imprimir">
  <input type="hidden" name="boleta_ids[]" id="pdf1-id">
</form>

<iframe name="pdf-download-frame" style="display:none;" aria-hidden="true"></iframe>

<script>
/* Generar: bloquear botón mientras procesa */
document.getElementById('form-generar').addEventListener('submit', function() {
  var btn = document.getElementById('btn-generar');
  btn.innerHTML = '⏳ Generando PDF…';
  btn.disabled  = true;
  setTimeout(function() {
    window.location.reload();
  }, 1200);
});

/* Contador de seleccionadas */
function actualizarContador() {
  var n = document.querySelectorAll('.row-check:checked').length;
  document.getElementById('sel-count').textContent = n + ' seleccionada' + (n !== 1 ? 's' : '');
}

/* Check all */
document.getElementById('check-all').addEventListener('change', function() {
  document.querySelectorAll('.row-check').forEach(function(cb) {
    cb.checked = this.checked;
  }, this);
  actualizarContador();
});

document.querySelectorAll('.row-check').forEach(function(cb) {
  cb.addEventListener('change', actualizarContador);
});

/* PDF masivo: validar selección */
document.getElementById('form-masivo').addEventListener('submit', function(e) {
  var n = document.querySelectorAll('.row-check:checked').length;
  if (n === 0) {
    e.preventDefault();
    alert('Selecciona al menos una boleta para generar el PDF.');
    return;
  }
  var btn = document.getElementById('btn-pdf-sel');
  btn.innerHTML = '⏳ Generando…';
  btn.disabled  = true;
});

/* PDF individual */
function pdfUna(id, btn) {
  document.getElementById('pdf1-id').value = id;
  btn.innerHTML = '⏳';
  btn.disabled  = true;
  document.getElementById('form-pdf-1').submit();
  setTimeout(function() { btn.innerHTML = 'PDF'; btn.disabled = false; }, 5000);
}

/* Eliminar */
function eliminar(id, codigo) {
  if (!confirm('¿Eliminar boleta ' + codigo + '? No se puede deshacer.')) return;
  document.getElementById('del-id').value = id;
  document.getElementById('form-del').submit();
}

/* Modal */
function abrirAsignar(id, codigo, nombre, cedula, sala, fila, asiento) {
  document.getElementById('modal-id').value = id;
  document.getElementById('modal-codigo').textContent = codigo;
  document.getElementById('m-nombre').value  = nombre;
  document.getElementById('m-cedula').value  = cedula;
  document.getElementById('m-sala').value    = sala;
  document.getElementById('m-fila').value    = fila;
  document.getElementById('m-asiento').value = asiento;
  document.getElementById('modal-asignar').classList.add('open');
}
function cerrarModal() {
  document.getElementById('modal-asignar').classList.remove('open');
}
document.getElementById('modal-asignar').addEventListener('click', function(e) {
  if (e.target === this) cerrarModal();
});
</script>
</body>
</html>
