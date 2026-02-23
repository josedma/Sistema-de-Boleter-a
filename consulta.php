<?php
// ============================================================
//  CINE REGIO - Consulta Pública de Boletas
// ============================================================

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/funciones.php';

$config   = getConfig();
$boleta   = null;
$boletas  = [];
$busqueda = '';
$tipoBusq = 'codigo';
$error    = '';
$buscado  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $buscado  = true;
    $tipoBusq = $_POST['tipo'] ?? 'codigo';
    $busqueda = trim($_POST['busqueda'] ?? '');

    if ($busqueda === '') {
        $error = 'Ingresa un código o cédula para buscar.';
    } elseif ($tipoBusq === 'codigo') {
        $boleta = getBoleta($busqueda);
        if (!$boleta) $error = 'No se encontró ninguna boleta con ese código.';
    } else {
        $boletas = getBoletasPorCedula($busqueda);
        if (empty($boletas)) $error = 'No se encontraron boletas para esa cédula.';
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
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      background: #1a1a1a;
      color: #fff;
      font-family: Arial, 'Helvetica Neue', sans-serif;
      min-height: 100vh;
      padding: 0 0 40px;
    }

    /* ── Header ── */
    .site-header {
      background: #111;
      border-bottom: 3px solid #cc0000;
      padding: 16px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }
    .site-header .brand { font-size: 1.5rem; font-weight: 900; letter-spacing: 4px; }
    .site-header .brand span { color: #cc0000; }
    .nav-links a {
      color: #aaa; text-decoration: none; margin-left: 20px;
      font-size: .85rem; letter-spacing: 1px; text-transform: uppercase;
      transition: color .2s;
    }
    .nav-links a:hover { color: #fff; }
    .nav-links .btn-nav {
      background: #cc0000; color: #fff; padding: 7px 16px;
      font-size: .8rem; font-weight: 700; letter-spacing: 1px;
      text-transform: uppercase; border: none; cursor: pointer;
      text-decoration: none; transition: background .2s;
    }
    .nav-links .btn-nav:hover { background: #e60000; }

    /* ── Hero ── */
    .hero {
      text-align: center;
      padding: 48px 20px 40px;
    }
    .hero h1 { font-size: 1.8rem; letter-spacing: 3px; text-transform: uppercase; }
    .hero p  { color: #888; margin-top: 8px; font-size: .9rem; }

    /* ── Card de búsqueda ── */
    .search-card {
      max-width: 560px;
      margin: 0 auto 40px;
      background: #222;
      border: 1px solid #333;
      border-top: 3px solid #cc0000;
      padding: 32px;
    }

    .tipo-tabs { display: flex; margin-bottom: 20px; gap: 0; }
    .tipo-tabs label {
      flex: 1; text-align: center; padding: 10px;
      background: #2a2a2a; border: 1px solid #444;
      cursor: pointer; font-size: .85rem; letter-spacing: 1px;
      text-transform: uppercase; color: #888; transition: all .2s;
    }
    .tipo-tabs input[type="radio"] { display: none; }
    .tipo-tabs input:checked + label {
      background: #cc0000; color: #fff; border-color: #cc0000;
    }

    .search-row { display: flex; gap: 0; }
    .search-row input {
      flex: 1;
      background: #2a2a2a;
      border: 1px solid #444;
      border-right: none;
      color: #fff;
      font-size: 1rem;
      padding: 12px 14px;
      outline: none;
      transition: border-color .2s;
    }
    .search-row input:focus { border-color: #cc0000; }
    .search-row input::placeholder { color: #555; }
    .search-row button {
      background: #cc0000;
      color: #fff;
      border: none;
      padding: 12px 22px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      letter-spacing: 1px;
      transition: background .2s;
    }
    .search-row button:hover { background: #e60000; }

    /* ── Alertas ── */
    .alert {
      max-width: 560px;
      margin: 0 auto 20px;
      padding: 14px 18px;
      font-size: .9rem;
    }
    .alert-error { background: rgba(204,0,0,.15); border-left: 4px solid #cc0000; color: #ff8080; }
    .alert-info  { background: rgba(0,100,200,.15); border-left: 4px solid #0066cc; color: #80b3ff; }

    /* ── Resultado: Boleta única ── */
    .boleta-result {
      max-width: 560px;
      margin: 0 auto;
    }

    .ticket {
      background: #fff;
      color: #111;
      padding: 0;
      border: 2px solid #cc0000;
      box-shadow: 0 8px 32px rgba(0,0,0,.5);
      font-family: Arial, sans-serif;
      overflow: hidden;
    }

    .ticket-header {
      background: #cc0000;
      color: #fff;
      text-align: center;
      padding: 20px;
    }
    .ticket-header .t-cine { font-size: 1.6rem; font-weight: 900; letter-spacing: 4px; }
    .ticket-header .t-titulo { font-size: .8rem; letter-spacing: 2px; opacity: .85; margin-top: 2px; }

    .ticket-body { padding: 24px 28px; }

    .ticket-pelicula {
      text-align: center;
      font-size: 1.2rem;
      font-weight: 700;
      letter-spacing: 1px;
      border-bottom: 1px dashed #ccc;
      padding-bottom: 16px;
      margin-bottom: 16px;
      text-transform: uppercase;
    }

    .ticket-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px 20px;
      font-size: .87rem;
    }
    .ticket-field label { display: block; color: #888; font-size: .72rem; text-transform: uppercase; letter-spacing: 1px; }
    .ticket-field span  { font-weight: 700; font-size: .95rem; }

    .ticket-code {
      text-align: center;
      margin-top: 20px;
      padding-top: 16px;
      border-top: 1px dashed #ccc;
    }
    .ticket-code .code-label { font-size: .72rem; color: #888; text-transform: uppercase; letter-spacing: 1px; }
    .ticket-code .code-num {
      font-size: 2rem;
      font-weight: 900;
      letter-spacing: 6px;
      color: #cc0000;
      display: block;
      margin-top: 4px;
    }

    .ticket-estado {
      text-align: center;
      padding: 12px;
      font-weight: 700;
      font-size: .85rem;
      letter-spacing: 2px;
      text-transform: uppercase;
    }
    .estado-pagado   { background: #006600; color: #fff; }
    .estado-pendiente{ background: #cc0000; color: #fff; }

    /* ── Tabla de múltiples boletas ── */
    .table-wrap {
      max-width: 760px;
      margin: 0 auto;
      overflow-x: auto;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      background: #222;
      font-size: .9rem;
    }
    th {
      background: #cc0000;
      color: #fff;
      padding: 12px 16px;
      text-align: left;
      font-size: .78rem;
      letter-spacing: 1.5px;
      text-transform: uppercase;
    }
    td {
      padding: 12px 16px;
      border-bottom: 1px solid #333;
      color: #ddd;
    }
    tr:hover td { background: #2a2a2a; }

    /* ── Responsive ── */
    @media (max-width: 480px) {
      .site-header { padding: 14px 16px; }
      .search-card { padding: 24px 16px; }
      .ticket-body { padding: 18px 16px; }
      .ticket-grid { grid-template-columns: 1fr; }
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
  <p>Busca tu boleta por código único o por cédula de identificación</p>
</div>

<!-- Formulario de búsqueda -->
<div class="search-card">
  <form method="POST" action="consulta.php">
    <div class="tipo-tabs">
      <input type="radio" name="tipo" id="t-codigo" value="codigo"
             <?= ($tipoBusq === 'codigo') ? 'checked' : '' ?>>
      <label for="t-codigo">Por Código</label>

      <input type="radio" name="tipo" id="t-cedula" value="cedula"
             <?= ($tipoBusq === 'cedula') ? 'checked' : '' ?>>
      <label for="t-cedula">Por Cédula</label>
    </div>

    <div class="search-row">
      <input
        type="text"
        name="busqueda"
        placeholder="<?= $tipoBusq === 'cedula' ? 'Ej: 1234567890' : 'Ej: 12345678' ?>"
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
          <div class="ticket-field">
            <label>Sala</label>
            <span><?= e($boleta['sala'] ?: '—') ?></span>
          </div>
          <div class="ticket-field">
            <label>Fila / Asiento</label>
            <span><?= e($boleta['fila'] ?: '—') ?> / <?= e($boleta['asiento'] ?: '—') ?></span>
          </div>
          <?php if ($boleta['nombre_cliente']): ?>
          <div class="ticket-field">
            <label>Cliente</label>
            <span><?= e($boleta['nombre_cliente']) ?></span>
          </div>
          <?php endif; ?>
          <div class="ticket-field">
            <label>Serie</label>
            <span><?= e($boleta['numero_serie']) ?></span>
          </div>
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

<!-- Resultado: múltiples boletas por cédula -->
<?php elseif (!empty($boletas)): ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Código</th>
          <th>Serie</th>
          <th>Sala</th>
          <th>Fila</th>
          <th>Asiento</th>
          <th>Estado</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($boletas as $b): ?>
        <tr>
          <td><strong><?= e($b['codigo']) ?></strong></td>
          <td><?= e($b['numero_serie']) ?></td>
          <td><?= e($b['sala'] ?: '—') ?></td>
          <td><?= e($b['fila'] ?: '—') ?></td>
          <td><?= e($b['asiento'] ?: '—') ?></td>
          <td><?= badgeEstado($b['estado']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

</body>
</html>
