<?php


require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/funciones.php';

$config   = getConfig();
$boleta   = null;
$busqueda = '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $busqueda = trim($_POST['busqueda'] ?? '');

    if ($busqueda === '') {
        $error = 'Ingresa un codigo para buscar.';
    } else {
        $boleta = getBoleta($busqueda);
        if (!$boleta) $error = 'No se encontro ninguna boleta con ese codigo.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Consulta de Boleta — <?= e($config['nombre_cine'] ?? 'Cine Regio') ?></title>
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
      padding:0 0 40px;
    }

    .site-header {
      background:var(--md-surface-2);
      border-bottom:1px solid var(--md-outline);
      box-shadow:var(--md-shadow);
      padding:16px 24px;
      display:flex;
      align-items:center;
      justify-content:space-between;
      flex-wrap:wrap;
      gap:12px;
    }
    .site-header .brand { font-size:1.45rem; font-weight:800; letter-spacing:3px; }
    .nav-links { display:flex; align-items:center; gap:10px; }
    .nav-links a {
      color:var(--md-on-surface-2);
      text-decoration:none;
      font-size:.8rem;
      letter-spacing:1px;
      text-transform:uppercase;
      padding:8px 12px;
      border-radius:999px;
      border:1px solid transparent;
      transition:all .2s;
    }
    .nav-links a:hover { color:var(--md-on-surface); background:var(--md-surface-3); }
    .nav-links .btn-nav {
      background:var(--md-primary);
      color:#220f0f;
      font-weight:700;
      border:none;
    }
    .nav-links .btn-nav:hover { filter:brightness(1.05); }

    .hero { text-align:center; padding:42px 20px 26px; }
    .hero h1 { font-size:1.9rem; letter-spacing:2px; text-transform:uppercase; }
    .hero p  { color:var(--md-on-surface-2); margin-top:8px; font-size:.95rem; }

    .search-card {
      max-width:620px;
      margin:0 auto 28px;
      background:var(--md-surface-2);
      border:1px solid var(--md-outline);
      border-radius:var(--md-radius-m);
      box-shadow:var(--md-shadow);
      padding:26px;
    }

    .tipo-tabs { display:flex; margin-bottom:16px; gap:8px; }
    .tipo-tabs label {
      flex:1;
      text-align:center;
      padding:10px 12px;
      background:#1d2027;
      border:1px solid var(--md-outline);
      border-radius:999px;
      cursor:pointer;
      font-size:.82rem;
      letter-spacing:1px;
      text-transform:uppercase;
      color:var(--md-on-surface-2);
      transition:all .2s;
    }
    .tipo-tabs input[type="radio"] { display:none; }
    .tipo-tabs input:checked + label {
      background:var(--md-primary);
      color:#220f0f;
      border-color:transparent;
      font-weight:700;
    }

    .search-row { display:flex; gap:10px; }
    .search-row input {
      flex:1;
      background:#181b22;
      border:1px solid var(--md-outline);
      border-radius:12px;
      color:var(--md-on-surface);
      font-size:1rem;
      padding:12px 14px;
      outline:none;
    }
    .search-row input:focus { border-color:var(--md-outline-2); }
    .search-row input::placeholder { color:#798194; }
    .search-row button {
      background:var(--md-primary);
      color:#220f0f;
      border:none;
      border-radius:999px;
      padding:12px 22px;
      font-size:1rem;
      font-weight:700;
      cursor:pointer;
      letter-spacing:.5px;
      transition:filter .2s;
    }
    .search-row button:hover { filter:brightness(1.05); }

    .alert {
      max-width:620px;
      margin:0 auto 18px;
      padding:13px 16px;
      font-size:.9rem;
      border-radius:var(--md-radius-s);
      border:1px solid var(--md-outline-2);
    }
    .alert-error { background:rgba(239,83,80,.15); color:#ffb4ab; }
    .alert-info  { background:rgba(109,127,255,.14); color:#b7c4ff; }

    .boleta-result { max-width:620px; margin:0 auto; }
    .ticket {
      background:#fff;
      color:#111;
      border:1px solid #d6d6d6;
      border-radius:var(--md-radius-m);
      box-shadow:0 10px 26px rgba(0,0,0,.32);
      font-family:'Manrope', 'Segoe UI', sans-serif;
      overflow:hidden;
    }
    .ticket-header {
      background:linear-gradient(90deg, #ef5350, #ff8a65);
      color:#fff;
      text-align:center;
      padding:18px;
    }
    .ticket-header .t-cine { font-size:1.5rem; font-weight:800; letter-spacing:3px; }
    .ticket-header .t-titulo { font-size:.78rem; letter-spacing:1.5px; opacity:.9; margin-top:2px; }
    .ticket-body { padding:22px 24px; }
    .ticket-pelicula {
      text-align:center;
      font-size:1.1rem;
      font-weight:700;
      letter-spacing:.5px;
      border-bottom:1px dashed #c8c8c8;
      padding-bottom:14px;
      margin-bottom:14px;
      text-transform:uppercase;
    }
    .ticket-grid {
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:12px 20px;
      font-size:.86rem;
    }
    .ticket-field label { display:block; color:#6f6f6f; font-size:.71rem; text-transform:uppercase; letter-spacing:1px; }
    .ticket-field span  { font-weight:700; font-size:.94rem; }
    .ticket-code {
      text-align:center;
      margin-top:18px;
      padding-top:14px;
      border-top:1px dashed #c8c8c8;
    }
    .ticket-code .code-label { font-size:.72rem; color:#707070; text-transform:uppercase; letter-spacing:1px; }
    .ticket-code .code-num {
      font-size:1.9rem;
      font-weight:900;
      letter-spacing:5px;
      color:#d94a4a;
      display:block;
      margin-top:4px;
    }
    .ticket-estado {
      text-align:center;
      padding:11px;
      font-weight:700;
      font-size:.82rem;
      letter-spacing:1.6px;
      text-transform:uppercase;
    }
    .estado-pagado { background:#1f7a3d; color:#fff; }
    .estado-pendiente { background:#cf433f; color:#fff; }

    .table-wrap {
      max-width:860px;
      margin:0 auto;
      overflow-x:auto;
      background:var(--md-surface-2);
      border:1px solid var(--md-outline);
      border-radius:var(--md-radius-m);
      box-shadow:var(--md-shadow);
    }
    table { width:100%; border-collapse:collapse; font-size:.88rem; }
    th {
      background:#2a2f39;
      color:var(--md-on-surface);
      padding:12px 14px;
      text-align:left;
      font-size:.76rem;
      letter-spacing:1px;
      text-transform:uppercase;
      white-space:nowrap;
    }
    td {
      padding:12px 14px;
      border-bottom:1px solid #2e3440;
      color:#d6dbea;
      white-space:nowrap;
    }
    tr:hover td { background:#21252f; }

    @media (max-width: 680px) {
      .site-header { padding:14px 14px; }
      .site-header .brand { font-size:1.1rem; letter-spacing:2px; }
      .hero { padding:28px 14px 20px; }
      .hero h1 { font-size:1.35rem; letter-spacing:1px; }
      .search-card { padding:16px; margin:0 10px 20px; }
      .search-row { flex-direction:column; }
      .search-row button { width:100%; }
      .ticket-body { padding:16px 14px; }
      .ticket-grid { grid-template-columns:1fr; }
      .alert { margin:0 10px 14px; }
      .table-wrap { margin:0 10px; }
    }
  </style>
</head>
<body>

<!-- Header -->
<header class="site-header">
  <div class="brand">
    🎬 <?= e($config['nombre_cine'] ?? 'CINE REGIO') ?>
  </div>
  <nav class="nav-links">
    <?php if (estaLogueado()): ?>
      <?php if ($_SESSION['rol'] === 'admin'): ?>
        <a href="admin/dashboard.php">Dashboard</a>
      <?php endif; ?>
      <a href="logout.php" class="btn-nav">Salir</a>
    <?php else: ?>
      <a href="index.php" class="btn-nav">Iniciar Sesión</a>
    <?php endif; ?>
  </nav>
</header>

<!-- Hero -->
<div class="hero">
  <h1>🎟 Consulta de Boleta</h1>
  <p>Busca tu boleta por codigo unico</p>
</div>

<!-- Formulario de búsqueda -->
<div class="search-card">
  <form method="POST" action="consulta.php">
    <div class="search-row">
      <input
        type="text"
        name="busqueda"
        placeholder="Ej: 12345678"
        value="<?= e($busqueda) ?>"
        required
        autofocus
      >
      <button type="submit">Buscar</button>
    </div>
  </form>
</div>

<!-- Mensajes -->
<?php if ($error !== ''): ?>
  <div class="alert alert-error">⚠ <?= e($error) ?></div>
<?php endif; ?>

<!-- Resultado: boleta única por código -->
<?php if ($boleta): ?>
  <div class="boleta-result">
    <div class="ticket">
      <div class="ticket-header">
        <div class="t-cine"><?= e($config['nombre_cine'] ?? 'CINE REGIO') ?></div>
        <div class="t-titulo"><?= e($config['titulo_evento'] ?? 'TICKET DE PELÍCULA') ?></div>
      </div>

      <div class="ticket-body">
        <div class="ticket-pelicula">
          🎬 <?= e($config['pelicula'] ?? 'NOMBRE DE LA PELÍCULA') ?>
        </div>

        <div class="ticket-grid">
          <div class="ticket-field">
            <label>Fecha</label>
            <span><?= e($config['fecha_funcion'] ?? '—') ?></span>
          </div>
          <div class="ticket-field">
            <label>Hora</label>
            <span><?= e($config['hora_funcion'] ?? '—') ?></span>
          </div>
          <?php if ($boleta['nombre_cliente']): ?>
          <div class="ticket-field">
            <label>Cliente</label>
            <span><?= e($boleta['nombre_cliente']) ?></span>
          </div>
          <?php endif; ?>
          <div class="ticket-field">
            <label>Costo</label>
            <span><?= e($config['costo'] ?? '—') ?></span>
          </div>
        </div>

        <div class="ticket-code">
          <span class="code-label">Código de Boleta</span>
          <span class="code-num"><?= e($boleta['codigo']) ?></span>
        </div>
      </div>

      <div class="ticket-estado <?= $boleta['estado'] === 'pagado' ? 'estado-pagado' : 'estado-pendiente' ?>">
        <?= $boleta['estado'] === 'pagado' ? '✔ PAGADO' : '⏳ PENDIENTE DE PAGO' ?>
      </div>
    </div>
  </div>

<?php endif; ?>

</body>
</html>
