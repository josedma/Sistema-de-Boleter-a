<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

verificarAdmin();

$pdo    = getDB();
$config = getConfig();
$msg    = '';
$msgTipo= 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campos = [
        'nombre_cine'   => trim($_POST['nombre_cine']   ?? ''),
        'titulo_evento' => trim($_POST['titulo_evento'] ?? ''),
        'pelicula'      => trim($_POST['pelicula']      ?? ''),
        'fecha_funcion' => trim($_POST['fecha_funcion'] ?? ''),
        'hora_funcion'  => trim($_POST['hora_funcion']  ?? ''),
        'costo'         => trim($_POST['costo']         ?? ''),
        'direccion'     => trim($_POST['direccion']     ?? ''),
    ];

    if (in_array('', $campos, true)) {
        $msg    = '⚠ Todos los campos son obligatorios.';
        $msgTipo= 'err';
    } else {
        $stmt = $pdo->prepare(
            'UPDATE configuracion
                SET nombre_cine=:nombre_cine,
                    titulo_evento=:titulo_evento,
                    pelicula=:pelicula,
                    fecha_funcion=:fecha_funcion,
                    hora_funcion=:hora_funcion,
                    costo=:costo,
                    direccion=:direccion
              WHERE id = 1'
        );
        $stmt->execute($campos);
        $config = getConfig(); // Refrescar
        $msg    = '✔ Configuración guardada correctamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Configuración — ICC ED</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap');
    :root{
      --md-primary:#ef5350;
      --md-surface:#121316;
      --md-surface-2:#1a1c20;
      --md-surface-3:#23262d;
      --md-outline:#3a3f4a;
      --md-outline-2:#4a5160;
      --md-on-surface:#f3f4f8;
      --md-on-surface-2:#b9c0cf;
      --md-shadow:0 12px 28px rgba(0,0,0,.35);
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
      position:sticky; top:0; height:100vh;
    }
    .sidebar .brand { padding:24px 20px; font-size:1.2rem; font-weight:900;
      letter-spacing:3px; border-bottom:1px solid #222; }
    .sidebar .brand span { color:#cc0000; }
    .sidebar nav { padding:16px 0; flex:1; }
    .sidebar nav a {
      display:block; padding:11px 20px; color:#aaa; text-decoration:none;
      font-size:.85rem; letter-spacing:1px; text-transform:uppercase;
      transition:all .2s; border-left:3px solid transparent;
    }
    .sidebar nav a:hover, .sidebar nav a.active {
      color:#fff; background:#1e1e1e; border-left-color:#cc0000;
    }
    .sidebar .sidebar-footer { padding:16px 20px; border-top:1px solid #222;
      font-size:.78rem; color:#555; }
    .sidebar .sidebar-footer a { color:#cc0000; text-decoration:none; }

    /* menú flotante */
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

  
    .main { flex:1; padding:32px; }
    .page-title {
      font-size:1.5rem; font-weight:700; letter-spacing:2px;
      text-transform:uppercase; margin-bottom:24px;
      border-bottom:1px solid #333; padding-bottom:12px;
    }


    .panel {
      background:#222; border:1px solid #333; border-top:3px solid #cc0000;
      padding:28px; max-width:680px;
    }
    .panel h2 { font-size:.95rem; letter-spacing:2px; text-transform:uppercase;
      color:#cc0000; margin-bottom:22px; }

    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
    .form-grid .full { grid-column:1/-1; }
    .form-group { display:flex; flex-direction:column; gap:7px; }
    .form-group label { font-size:.75rem; letter-spacing:1px;
      text-transform:uppercase; color:#aaa; }
    .form-group input, .form-group textarea {
      background:#2a2a2a; border:1px solid #444; border-bottom:2px solid #cc0000;
      color:#fff; padding:10px 13px; font-size:.95rem; outline:none;
      font-family:Arial,sans-serif; transition:border-color .2s;
    }
    .form-group input:focus, .form-group textarea:focus { border-color:#cc0000; }
    .form-group textarea { resize:vertical; min-height:70px; }

    .btn { background:#cc0000; color:#fff; border:none; padding:12px 28px;
      font-size:.9rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase;
      cursor:pointer; margin-top:8px; transition:background .2s; }
    .btn:hover { background:#e60000; }

    .alert { padding:12px 16px; font-size:.9rem; margin-bottom:20px; border-left:4px solid; }
    .alert-ok  { background:rgba(0,100,0,.2); border-color:#006600; color:#80ff80; }
    .alert-err { background:rgba(204,0,0,.15); border-color:#cc0000; color:#ff8080; }

    /* previsualizar boleta */
    .preview-section { margin-top:32px; }
    .preview-section h3 { font-size:.88rem; letter-spacing:2px; text-transform:uppercase;
      color:#888; margin-bottom:14px; }
    .ticket-preview {
      max-width:380px;
      background:#fff; color:#111; border:2px solid #cc0000; overflow:hidden;
      font-family:Arial,sans-serif;
    }
    .tp-header { background:#cc0000; color:#fff; text-align:center; padding:16px; }
    .tp-header .tp-cine { font-size:1.3rem; font-weight:900; letter-spacing:4px; }
    .tp-body { padding:18px 22px; }
    .tp-movie { text-align:center; font-size:1rem; font-weight:700;
      border-bottom:1px dashed #ccc; padding-bottom:12px; margin-bottom:12px;
      text-transform:uppercase; }
    .tp-row { display:flex; justify-content:space-between; font-size:.82rem;
      margin-bottom:6px; }
    .tp-row span:first-child { color:#888; }
    .tp-code { text-align:center; padding:10px 0 4px;
      border-top:1px dashed #ccc; margin-top:10px; }
    .tp-code .c-lbl { font-size:.68rem; color:#888; text-transform:uppercase; }
    .tp-code .c-num { font-size:1.8rem; font-weight:900;
      letter-spacing:5px; color:#cc0000; display:block; }
    .tp-addr { text-align:center; font-size:.72rem; color:#666;
      padding:8px 12px; border-top:1px solid #eee; }

    .sidebar{
      background:var(--md-surface-2);
      border-right:1px solid var(--md-outline);
      box-shadow:var(--md-shadow);
    }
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
    .page-title{
      border-bottom:1px solid var(--md-outline);
      letter-spacing:1px;
    }
    .panel{
      background:var(--md-surface-2);
      border:1px solid var(--md-outline);
      border-top:none;
      border-radius:var(--md-radius-m);
      box-shadow:var(--md-shadow);
    }
    .panel h2{ color:#ff8a80; letter-spacing:1px; }
    .form-group input, .form-group textarea{
      border-radius:12px;
      border:1px solid var(--md-outline);
      border-bottom:1px solid var(--md-outline);
      background:#181b22;
      color:var(--md-on-surface);
      font-family:'Manrope', 'Segoe UI', sans-serif;
    }
    .btn{
      background:var(--md-primary);
      color:#220f0f;
      border-radius:999px;
      letter-spacing:.6px;
    }
    .btn:hover{ filter:brightness(1.05); }
    .alert{
      border-radius:var(--md-radius-s);
      border-left:none;
      border:1px solid var(--md-outline-2);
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
      .main { padding:20px 16px 78px; }
      .form-grid { grid-template-columns:1fr; }
      .mobile-fab { display:inline-block; }
      .mobile-menu-toggle:checked ~ .mobile-menu-panel { display:block; }
    }
  </style>
</head>
<body>

<div class="layout">
  <aside class="sidebar">
    <div class="brand">🎬 <span>ICC</span> ED</div>
    <nav>
      <a href="dashboard.php">📊 Dashboard</a>
            <a href="control_ingreso.php">Control de ingreso</a>
      <a href="configuracion.php" class="active">⚙ Configuración</a>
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
        <a href="dashboard.php">Dashboard</a>
        <a href="control_ingreso.php">Control de ingreso</a>
        <a href="configuracion.php" class="active">Configuracion</a>
        <a href="../consulta.php">Consulta publica</a>
      </div>
      <div class="mobile-menu-footer">
        <?= e($_SESSION['nombre']) ?><br>
        <a href="../logout.php">Cerrar sesion</a>
      </div>
      <label for="mobile-menu-toggle" class="mobile-menu-close">Cerrar menu</label>
    </div>

    <div class="page-title">⚙ Configuración del Evento</div>

    <?php if ($msg !== ''): ?>
      <div class="alert alert-<?= $msgTipo === 'err' ? 'err' : 'ok' ?>">
        <?= e($msg) ?>
      </div>
    <?php endif; ?>

    <div class="panel">
      <h2>🎬 Datos del Ticket</h2>

      <form method="POST">
        <div class="form-grid">

          <div class="form-group">
            <label for="nombre_cine">Nombre del Cine</label>
            <input type="text" id="nombre_cine" name="nombre_cine"
                   value="<?= e($config['nombre_cine'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="titulo_evento">Título del Evento</label>
            <input type="text" id="titulo_evento" name="titulo_evento"
                   value="<?= e($config['titulo_evento'] ?? '') ?>" required>
          </div>

          <div class="form-group full">
            <label for="pelicula">Película</label>
            <input type="text" id="pelicula" name="pelicula"
                   value="<?= e($config['pelicula'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="fecha_funcion">Fecha de Función</label>
            <input type="text" id="fecha_funcion" name="fecha_funcion"
                   value="<?= e($config['fecha_funcion'] ?? '') ?>"
                   placeholder="Ej: 12 DE AGOSTO" required>
          </div>

          <div class="form-group">
            <label for="hora_funcion">Hora de Función</label>
            <input type="text" id="hora_funcion" name="hora_funcion"
                   value="<?= e($config['hora_funcion'] ?? '') ?>"
                   placeholder="Ej: 8:00 P.M." required>
          </div>

          <div class="form-group">
            <label for="costo">Costo del Ticket</label>
            <input type="text" id="costo" name="costo"
                   value="<?= e($config['costo'] ?? '') ?>"
                   placeholder="Ej: $50 MXN" required>
          </div>

          <div class="form-group full">
            <label for="direccion">Dirección / Ubicación</label>
            <textarea id="direccion" name="direccion" required><?= e($config['direccion'] ?? '') ?></textarea>
          </div>

        </div>

        <button type="submit" class="btn">💾 Guardar Configuración</button>
      </form>
    </div>

    <!-- vista previa boleta-->
    <div class="preview-section">
      <h3>Vista previa del ticket (con valores actuales)</h3>
      <div class="ticket-preview">
        <div class="tp-header">
          <div class="tp-cine"><?= e($config['nombre_cine'] ?? 'CINE REGIO') ?></div>
          <div style="font-size:.73rem;letter-spacing:2px;opacity:.85;">
            <?= e($config['titulo_evento'] ?? 'TICKET DE PELÍCULA') ?>
          </div>
        </div>
        <div class="tp-body">
          <div class="tp-movie">🎬 <?= e($config['pelicula'] ?? '—') ?></div>
          <div class="tp-row">
            <span>Fecha:</span>
            <span><?= e($config['fecha_funcion'] ?? '—') ?></span>
          </div>
          <div class="tp-row">
            <span>Hora:</span>
            <span><?= e($config['hora_funcion'] ?? '—') ?></span>
          </div>
          <div class="tp-row">
            <span>Sala:</span>
            <span>—</span>
          </div>
          <div class="tp-row">
            <span>Asiento:</span>
            <span>—</span>
          </div>
          <div class="tp-row">
            <span>Costo:</span>
            <span><?= e($config['costo'] ?? '—') ?></span>
          </div>
          <div class="tp-code">
            <span class="c-lbl">Código</span>
            <span class="c-num">12345678</span>
          </div>
        </div>
        <div class="tp-addr"><?= e($config['direccion'] ?? '') ?></div>
      </div>
    </div>

  </main>
</div>

</body>
</html>
