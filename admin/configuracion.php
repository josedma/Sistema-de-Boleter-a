<?php
// ============================================================
//  CINE REGIO - Configuración del Evento (Admin)
// ============================================================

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
        $config = getConfig();   // Refrescar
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
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { background:#1a1a1a; color:#fff; font-family:Arial,sans-serif; min-height:100vh; }

    .layout { display:flex; min-height:100vh; }

    /* ── Sidebar (igual que dashboard) ── */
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

    /* ── Main ── */
    .main { flex:1; padding:32px; }
    .page-title {
      font-size:1.5rem; font-weight:700; letter-spacing:2px;
      text-transform:uppercase; margin-bottom:24px;
      border-bottom:1px solid #333; padding-bottom:12px;
    }

    /* ── Panel ── */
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

    /* Preview ticket */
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

    @media(max-width:700px){
      .sidebar { display:none; }
      .main { padding:20px 16px; }
      .form-grid { grid-template-columns:1fr; }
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

    <!-- Vista previa del ticket -->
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
