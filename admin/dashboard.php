<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

verificarAdmin();

$pdo    = getDB();
$config = getConfig();
$msg    = '';
$msgTipo= 'ok';

// ── generar el pdf y descargarlo ──────
function enviarPDF(array $boletasData, array $config, string $filename, string $destino = 'D'): void {
    require_once __DIR__ . '/../includes/pdf_boleta.php';
    generarBoletasPDF($boletasData, $config, $destino, $filename);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {

    if ($_POST['accion'] === 'generar') {
        $cantidad  = max(1, min(50, (int) ($_POST['cantidad'] ?? 1)));
        $nombreGen = trim($_POST['nombre_cliente_gen'] ?? '');
        $generadas = [];

        if ($nombreGen !== '') {
            $stmt = $pdo->prepare(
                'INSERT INTO boletas (codigo, numero_serie, nombre_cliente, fecha_asignacion, estado)
                 VALUES (?, ?, ?, NOW(), "pendiente")'
            );
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO boletas (codigo, numero_serie, estado)
                 VALUES (?, ?, "pendiente")'
            );
        }

        for ($i = 0; $i < $cantidad; $i++) {
            $codigo = generarCodigo();
            $serie  = generarNumeroSerie();
            if ($nombreGen !== '') {
                $stmt->execute([$codigo, $serie, $nombreGen]);
            } else {
                $stmt->execute([$codigo, $serie]);
            }
            $generadas[] = [
                'codigo'        => $codigo,
                'numero_serie'  => $serie,
                'sala'          => '',
                'fila'          => '',
                'asiento'       => '',
                'nombre_cliente'=> $nombreGen,
                'cedula_cliente'=> '',
            ];
        }

        $filename = 'boletas_' . date('Ymd_His') . '_' . $cantidad . 'pcs.pdf';
        enviarPDF($generadas, $config, $filename);

        // Si falla la descarga, se mostrara este mensaje
        $msg    = '⚠ Se generaron ' . count($generadas) . ' boleta(s) pero hubo un error al crear el PDF. '
                . 'Revisa que el archivo ticket_bg.png esté en la carpeta del proyecto y que PHP tenga permisos de escritura.';
        $msgTipo= 'err';
    }

    // ── imprimir varias ───────────────────────────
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

    // ── previsualizar boletas ─────────────────
    if ($_POST['accion'] === 'ver') {
        $ids = array_filter(array_map('intval', (array) ($_POST['boleta_ids'] ?? [])));

        if (empty($ids)) {
            $msg    = '⚠ Selecciona una boleta para previsualizar.';
            $msgTipo= 'err';
        } else {
            $ph   = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM boletas WHERE id IN ($ph)");
            $stmt->execute(array_values($ids));
            $rows = $stmt->fetchAll();

            if ($rows) {
                $primera = $rows[0] ?? [];
                $codigoRaw = (string) ($primera['codigo'] ?? 'boleta');
                $nombreRaw = trim((string) ($primera['nombre_cliente'] ?? 'sin_nombre'));

                $codigoSafe = preg_replace('/[^A-Za-z0-9_-]+/', '', $codigoRaw);
                $nombreSafe = preg_replace('/[^A-Za-z0-9_-]+/', '_', $nombreRaw);
                $nombreSafe = trim((string) $nombreSafe, '_');

                if ($codigoSafe === '') $codigoSafe = 'boleta';
                if ($nombreSafe === '') $nombreSafe = 'sin_nombre';

                $filename = 'boleta_' . $codigoSafe . '_' . $nombreSafe . '.pdf';
                enviarPDF($rows, $config, $filename, 'I');
            }

            $msg    = '⚠ Error al generar la previsualizacion de la boleta.';
            $msgTipo= 'err';
        }
    }

    // ── asignar persona a una boleta ─────────────────────────────────
    if ($_POST['accion'] === 'asignar') {
        $id     = (int) ($_POST['boleta_id']    ?? 0);
        $nombre = trim($_POST['nombre_cliente'] ?? '');
        $cedula = trim($_POST['cedula_cliente'] ?? '');
        $sala   = trim($_POST['sala']           ?? '');
        $fila   = trim($_POST['fila']           ?? '');
        $asiento= trim($_POST['asiento']        ?? '');
        $estado = isset($_POST['marcar_pagado']) ? 'pagado' : 'pendiente';

        if ($id && $nombre) {
            $stmt = $pdo->prepare(
                'UPDATE boletas
                    SET nombre_cliente=?, cedula_cliente=?, sala=?, fila=?,
                        asiento=?, fecha_asignacion=NOW(), estado=?
                  WHERE id = ?'
            );
            $stmt->execute([$nombre, $cedula, $sala, $fila, $asiento, $estado, $id]);
            $msg = $estado === 'pagado'
                ? '✔ Boleta asignada y marcada como pagada.'
                : '✔ Boleta asignada y guardada como pendiente.';
        } else {
            $msg    = '⚠ Completa al menos el nombre del cliente.';
            $msgTipo= 'err';
        }
    }

    // ── eliminar ──────────────────────────────────────────
    if ($_POST['accion'] === 'eliminar') {
        $id   = (int) ($_POST['boleta_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM boletas WHERE id = ?');
        $stmt->execute([$id]);
        $msg = '✔ Boleta eliminada correctamente.';
    }
}

// ── datos ─────────────────────────────────────────────────
$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(estado='pendiente') AS pendientes,
            SUM(estado='pagado')    AS pagadas
       FROM boletas"
)->fetch();

// ── filto y paginas ───────────────────────────────────────────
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
    @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap');
    :root{
      --md-primary:#ef5350;
      --md-on-primary:#1a0d0d;
      --md-surface:#121316;
      --md-surface-2:#1a1c20;
      --md-surface-3:#23262d;
      --md-outline:#3a3f4a;
      --md-outline-2:#4a5160;
      --md-on-surface:#f3f4f8;
      --md-on-surface-2:#b9c0cf;
      --md-shadow:0 12px 28px rgba(0,0,0,.35);
      --md-radius-l:24px;
      --md-radius-m:18px;
      --md-radius-s:12px;
    }
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body {
      background:
        radial-gradient(1200px 700px at 10% -10%, rgba(239,83,80,.15), transparent 60%),
        radial-gradient(1000px 600px at 100% 0, rgba(255,138,101,.08), transparent 60%),
        var(--md-surface);
      color:var(--md-on-surface);
      font-family:'Manrope', 'Segoe UI', sans-serif;
      min-height:100vh;
    }
    .layout { display:flex; min-height:100vh; }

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

 
    .main { flex:1; padding:28px 32px; overflow-x:hidden; }
    .page-title {
      font-size:1.4rem; font-weight:700; letter-spacing:2px; text-transform:uppercase;
      margin-bottom:22px; border-bottom:1px solid #333; padding-bottom:10px;
    }


    .stats { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:22px; }
    .stat-card {
      background:#222; border:1px solid #333; border-top:3px solid #cc0000;
      padding:18px 22px; flex:1; min-width:130px;
    }
    .stat-card .num { font-size:2.2rem; font-weight:900; color:#cc0000; line-height:1; }
    .stat-card .lbl { font-size:.72rem; letter-spacing:1.5px; text-transform:uppercase; color:#888; margin-top:5px; }


    .panel {
      background:#222; border:1px solid #333; border-top:3px solid #cc0000;
      padding:22px; margin-bottom:22px;
    }
    .panel h2 { font-size:.92rem; letter-spacing:2px; text-transform:uppercase;
      color:#cc0000; margin-bottom:16px; }

 
    .gen-form { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
    .form-group { display:flex; flex-direction:column; gap:6px; }
    .form-group label { font-size:.72rem; letter-spacing:1px; text-transform:uppercase; color:#aaa; }
    .form-group input {
      background:#2a2a2a; border:1px solid #444; border-bottom:2px solid #cc0000;
      color:#fff; padding:9px 12px; font-size:.9rem; outline:none;
    }

    .btn { background:#cc0000; color:#fff; border:none; padding:10px 18px;
      font-size:.85rem; font-weight:700; letter-spacing:1px; text-transform:uppercase;
      cursor:pointer; transition:background .2s; white-space:nowrap; }
    .btn:hover { background:#e60000; }
    .btn-sm { padding:6px 11px; font-size:.74rem; }
    .btn-grey { background:#444; } .btn-grey:hover { background:#555; }
    .btn-blue { background:#004c99; } .btn-blue:hover { background:#0066cc; }

  
    .alert { padding:12px 16px; font-size:.88rem; margin-bottom:18px; border-left:4px solid; }
    .alert-ok  { background:rgba(0,100,0,.2);  border-color:#006600; color:#80ff80; }
    .alert-err { background:rgba(204,0,0,.15); border-color:#cc0000; color:#ff8080; }


    .info-badge {
      display:inline-flex; align-items:center; gap:6px;
      background:rgba(0,80,180,.15); border:1px solid #004c99;
      color:#80aaff; padding:8px 14px; font-size:.79rem; margin-top:10px;
    }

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

    .bulk-bar {
      display:flex; gap:10px; align-items:center; flex-wrap:wrap;
      background:#1e1e1e; border:1px solid #2a2a2a; padding:9px 14px; margin-bottom:10px;
    }
    .bulk-bar span { font-size:.78rem; color:#666; }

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

    .pager { display:flex; gap:5px; margin-top:14px; justify-content:center; flex-wrap:wrap; }
    .pager a, .pager span {
      padding:6px 12px; font-size:.8rem; text-decoration:none;
      border:1px solid #444; color:#aaa; transition:all .2s;
    }
    .pager a:hover { background:#cc0000; color:#fff; border-color:#cc0000; }
    .pager .current { background:#cc0000; color:#fff; border-color:#cc0000; }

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

    .mobile-menu-toggle { display:none; }
    .mobile-fab {
      display:none; position:fixed; right:14px; bottom:14px; z-index:950;
      background:#cc0000; color:#fff; border:none; border-radius:999px;
      padding:10px 14px; font-size:.78rem; font-weight:700; letter-spacing:1px;
      text-transform:uppercase; cursor:pointer; box-shadow:0 4px 14px rgba(0,0,0,.45);
    }
    .mobile-menu-panel {
      display:none; position:fixed; right:14px; bottom:60px; z-index:950;
      width:240px; border:1px solid #333; background:#181818;
      box-shadow:0 8px 24px rgba(0,0,0,.5);
    }
    .mobile-menu-title {
      padding:11px 12px; font-size:.78rem; letter-spacing:1px; text-transform:uppercase;
      color:#fff; border-left:3px solid #cc0000; background:#202020; font-weight:700;
      border-bottom:1px solid #333;
    }
    .mobile-menu-links a {
      display:block; padding:10px 12px; color:#aaa; text-decoration:none;
      font-size:.79rem; letter-spacing:1px; text-transform:uppercase;
      border-left:3px solid transparent;
    }
    .mobile-menu-links a:hover,
    .mobile-menu-links a.active { color:#fff; background:#1f1f1f; border-left-color:#cc0000; }
    .mobile-menu-footer {
      border-top:1px solid #2a2a2a; padding:10px 12px; font-size:.73rem; color:#666;
    }
    .mobile-menu-footer a { color:#cc0000; text-decoration:none; }
    .mobile-menu-close {
      display:block; width:100%; border:none; border-top:1px solid #2a2a2a;
      background:#141414; color:#bbb; padding:9px 12px; cursor:pointer;
      font-size:.74rem; letter-spacing:1px; text-transform:uppercase; text-align:left;
    }

    .sidebar{
      background:var(--md-surface-2);
      border-right:1px solid var(--md-outline);
      box-shadow:var(--md-shadow);
    }
    .sidebar .brand{ color:var(--md-on-surface); }
    .sidebar nav a{
      margin:2px 10px;
      border-radius:999px;
      border-left:none;
      color:var(--md-on-surface-2);
    }
    .sidebar nav a:hover, .sidebar nav a.active{
      color:var(--md-on-surface);
      background:var(--md-surface-3);
      border-left:none;
    }
    .main{ padding:30px; }
    .page-title{
      border-bottom:1px solid var(--md-outline);
      color:var(--md-on-surface);
      letter-spacing:1px;
    }
    .panel, .stat-card{
      background:var(--md-surface-2);
      border:1px solid var(--md-outline);
      border-top:none;
      border-radius:var(--md-radius-m);
      box-shadow:var(--md-shadow);
    }
    .stat-card .num{ color:#ff8a80; }
    .panel h2{ color:#ff8a80; letter-spacing:1px; }
    .btn{
      background:var(--md-primary);
      color:#200c0c;
      border-radius:999px;
      padding:10px 16px;
      letter-spacing:.6px;
    }
    .btn:hover{ filter:brightness(1.05); }
    .btn-grey{ background:#2f3440; color:#e9ecf3; }
    .btn-blue{ background:#6d7fff; color:#0f1330; }
    .alert{
      border-radius:var(--md-radius-s);
      border-left:none;
      border:1px solid var(--md-outline-2);
    }
    .filter-bar a{ border-radius:999px; }
    .filter-bar a.active, .filter-bar a:hover{ background:var(--md-primary); color:#220f0f; border-color:transparent; }
    .filter-bar .sfm input, .filter-bar .sfm button,
    .form-group input, .modal .form-group input{
      border-radius:12px;
      border:1px solid var(--md-outline);
      border-bottom:1px solid var(--md-outline);
      background:#181b22;
      color:var(--md-on-surface);
    }
    thead th{ background:#2a2f39; }
    tbody td{ border-bottom:1px solid #2e3440; color:#d6dbea; }
    .modal{
      background:var(--md-surface-2);
      border:1px solid var(--md-outline);
      border-top:none;
      border-radius:20px;
      box-shadow:var(--md-shadow);
    }
    .modal-preview { max-width:980px; width:100%; padding:14px; }
    .preview-frame {
      width:100%;
      height:76vh;
      border:1px solid var(--md-outline);
      border-radius:12px;
      background:#fff;
    }
    .mobile-fab{ background:var(--md-primary); color:#220f0f; }
    .mobile-menu-panel{
      border-radius:18px;
      overflow:hidden;
      border:1px solid var(--md-outline);
      background:var(--md-surface-2);
    }
    .mobile-menu-title{ border-left:none; background:var(--md-surface-3); }
    .mobile-menu-links a{ border-left:none; }
    .mobile-menu-links a:hover, .mobile-menu-links a.active{
      border-left:none;
      background:#2a2f39;
    }

    @media(max-width:700px){
      .sidebar { display:none; }
      .main { padding:16px 12px 78px; }
      .stats { flex-direction:column; }
      .gen-form { flex-direction:column; }
      .modal .form-grid { grid-template-columns:1fr; }
      .mobile-fab { display:inline-block; }
      .mobile-menu-toggle:checked ~ .mobile-menu-panel { display:block; }
    }
  </style>
</head>
<body>
<div class="layout">

<!-- panel -->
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

<main class="main">
  <input type="checkbox" id="mobile-menu-toggle" class="mobile-menu-toggle">
  <label for="mobile-menu-toggle" class="mobile-fab">Menu</label>
  <div class="mobile-menu-panel">
    <div class="mobile-menu-title">Modulos del sistema</div>
    <div class="mobile-menu-links">
      <a href="dashboard.php" class="active">Dashboard</a>
      <a href="control_ingreso.php">Control de ingreso</a>
      <a href="configuracion.php">Configuracion</a>
      <a href="../consulta.php">Consulta publica</a>
    </div>
    <div class="mobile-menu-footer">
      <?= e($_SESSION['nombre']) ?><br>
      <a href="../logout.php">Cerrar sesion</a>
    </div>
    <label for="mobile-menu-toggle" class="mobile-menu-close">Cerrar menu</label>
  </div>

  <div class="page-title">📊 Dashboard de Boletas</div>

  <?php if ($msg !== ''): ?>
    <div class="alert alert-<?= $msgTipo === 'err' ? 'err' : 'ok' ?>"><?= $msg ?></div>
  <?php endif; ?>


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
        <div class="form-group">
          <label for="nombre_cliente_gen">Asignar a (opcional)</label>
          <input type="text" id="nombre_cliente_gen" name="nombre_cliente_gen"
                 placeholder="Nombre de cliente" style="min-width:220px;">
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
                      '<?= e($b['asiento'] ?? '') ?>','<?= e($b['estado'] ?? 'pendiente') ?>')">Asignar</button>
                  <button type="button" class="btn btn-sm btn-grey"
                    onclick="verUna(<?= $b['id'] ?>)">Ver</button>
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
          <label>Cédula / Identificación</label>
          <input type="text" name="cedula_cliente" id="m-cedula" placeholder="Ej: 1234567890">
        </div>
        <div class="form-group full" style="display:flex;align-items:center;gap:8px;">
          <input type="checkbox" name="marcar_pagado" id="m-marcar-pagado" value="1" checked>
          <label for="m-marcar-pagado" style="margin:0;cursor:pointer;">Marcar como pagada ahora</label>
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
        <button type="submit" class="btn">Guardar</button>
        <button type="button" class="btn btn-grey" onclick="cerrarModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>


<div class="modal-overlay" id="modal-preview">
  <div class="modal modal-preview">
    <button class="close-btn" onclick="cerrarPreview()">✕</button>
    <h3>Previsualizar Boleta</h3>
    <iframe name="pdf-preview-frame" id="pdf-preview-frame" class="preview-frame" title="Previsualizador PDF"></iframe>
  </div>
</div>

<form method="POST" id="form-del">
  <input type="hidden" name="accion"    value="eliminar">
  <input type="hidden" name="boleta_id" id="del-id">
</form>

<form method="POST" id="form-pdf-1">
  <input type="hidden" name="accion" value="imprimir">
  <input type="hidden" name="boleta_ids[]" id="pdf1-id">
</form>

<form method="POST" id="form-pdf-view" target="pdf-preview-frame">
  <input type="hidden" name="accion" value="ver">
  <input type="hidden" name="boleta_ids[]" id="view-id">
</form>

<iframe name="pdf-download-frame" style="display:none;" aria-hidden="true"></iframe>

<script>

document.getElementById('form-generar').addEventListener('submit', function() {
  var btn = document.getElementById('btn-generar');
  btn.innerHTML = '⏳ Generando PDF…';
  btn.disabled  = true;
  setTimeout(function() {
    window.location.reload();
  }, 1200);
});


function actualizarContador() {
  var n = document.querySelectorAll('.row-check:checked').length;
  document.getElementById('sel-count').textContent = n + ' seleccionada' + (n !== 1 ? 's' : '');
}


document.getElementById('check-all').addEventListener('change', function() {
  document.querySelectorAll('.row-check').forEach(function(cb) {
    cb.checked = this.checked;
  }, this);
  actualizarContador();
});

document.querySelectorAll('.row-check').forEach(function(cb) {
  cb.addEventListener('change', actualizarContador);
});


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


function pdfUna(id, btn) {
  document.getElementById('pdf1-id').value = id;
  btn.innerHTML = '⏳';
  btn.disabled  = true;
  document.getElementById('form-pdf-1').submit();
  setTimeout(function() { btn.innerHTML = 'PDF'; btn.disabled = false; }, 5000);
}


function verUna(id) {
  document.getElementById('view-id').value = id;
  document.getElementById('modal-preview').classList.add('open');
  document.getElementById('form-pdf-view').submit();
}
function cerrarPreview() {
  document.getElementById('modal-preview').classList.remove('open');
  document.getElementById('pdf-preview-frame').src = 'about:blank';
}
document.getElementById('modal-preview').addEventListener('click', function(e) {
  if (e.target === this) cerrarPreview();
});


function eliminar(id, codigo) {
  if (!confirm('¿Eliminar boleta ' + codigo + '? No se puede deshacer.')) return;
  document.getElementById('del-id').value = id;
  document.getElementById('form-del').submit();
}


function abrirAsignar(id, codigo, nombre, cedula, sala, fila, asiento, estado) {
  document.getElementById('modal-id').value = id;
  document.getElementById('modal-codigo').textContent = codigo;
  document.getElementById('m-nombre').value  = nombre;
  document.getElementById('m-cedula').value  = cedula;
  document.getElementById('m-marcar-pagado').checked = (estado === 'pagado');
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
