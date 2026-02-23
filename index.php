<?php
// ============================================================
//  CINE REGIO - Login
// ============================================================

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Si ya está logueado, redirigir según rol
if (estaLogueado()) {
    if ($_SESSION['rol'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: consulta.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Por favor completa todos los campos.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare(
            'SELECT id, nombre, email, rol FROM users
              WHERE email = ? AND password = MD5(?) LIMIT 1'
        );
        $stmt->execute([$email, $password]);
        $user = $stmt->fetch();

        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nombre']  = $user['nombre'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['rol']     = $user['rol'];

            if ($user['rol'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: consulta.php');
            }
            exit;
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar Sesión — Cine Regio</title>
  <style>
    /* ── Reset & Base ── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      background: #1a1a1a;
      color: #fff;
      font-family: Arial, 'Helvetica Neue', sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    /* ── Fondo decorativo ── */
    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background:
        radial-gradient(ellipse 60% 40% at 50% -10%, rgba(204,0,0,.35) 0%, transparent 70%),
        radial-gradient(ellipse 40% 30% at 50% 110%, rgba(204,0,0,.2) 0%, transparent 70%);
      pointer-events: none;
      z-index: 0;
    }

    /* ── Card principal ── */
    .login-card {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 420px;
      background: #222;
      border: 1px solid #cc0000;
      border-top: 4px solid #cc0000;
      padding: 48px 40px 40px;
      box-shadow: 0 8px 40px rgba(0,0,0,.7), 0 0 0 1px rgba(204,0,0,.15);
    }

    /* ── Logo / Encabezado ── */
    .login-logo {
      text-align: center;
      margin-bottom: 36px;
    }

    .logo-icon {
      font-size: 52px;
      line-height: 1;
      display: block;
      margin-bottom: 8px;
      filter: drop-shadow(0 0 12px rgba(204,0,0,.6));
    }

    .logo-title {
      font-size: 2rem;
      font-weight: 900;
      letter-spacing: 6px;
      color: #fff;
      text-transform: uppercase;
      text-shadow: 0 0 20px rgba(204,0,0,.5);
    }

    .logo-sub {
      font-size: .75rem;
      letter-spacing: 3px;
      color: #cc0000;
      text-transform: uppercase;
      margin-top: 4px;
    }

    /* ── Divisor ── */
    .divider {
      height: 1px;
      background: linear-gradient(90deg, transparent, #cc0000, transparent);
      margin: 0 0 32px;
    }

    /* ── Formulario ── */
    .form-group {
      margin-bottom: 20px;
    }

    label {
      display: block;
      font-size: .78rem;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      color: #aaa;
      margin-bottom: 8px;
    }

    input[type="email"],
    input[type="password"] {
      width: 100%;
      background: #2a2a2a;
      border: 1px solid #444;
      border-bottom: 2px solid #cc0000;
      color: #fff;
      font-size: 1rem;
      padding: 12px 14px;
      outline: none;
      transition: border-color .2s, background .2s;
    }

    input[type="email"]:focus,
    input[type="password"]:focus {
      background: #2f2f2f;
      border-color: #cc0000;
      border-bottom-color: #ff3333;
      box-shadow: 0 2px 0 rgba(204,0,0,.3);
    }

    input::placeholder { color: #555; }

    /* ── Botón principal ── */
    .btn-login {
      display: block;
      width: 100%;
      background: #cc0000;
      color: #fff;
      border: none;
      font-size: 1rem;
      font-weight: 700;
      letter-spacing: 2px;
      text-transform: uppercase;
      padding: 14px;
      cursor: pointer;
      margin-top: 28px;
      transition: background .2s, box-shadow .2s;
    }

    .btn-login:hover {
      background: #e60000;
      box-shadow: 0 4px 18px rgba(204,0,0,.5);
    }

    .btn-login:active {
      background: #aa0000;
    }

    /* ── Mensaje de error ── */
    .alert-error {
      background: rgba(204,0,0,.15);
      border: 1px solid #cc0000;
      border-left: 4px solid #cc0000;
      color: #ff8080;
      padding: 12px 16px;
      font-size: .9rem;
      margin-bottom: 20px;
    }

    /* ── Link consulta pública ── */
    .public-link {
      text-align: center;
      margin-top: 28px;
      padding-top: 20px;
      border-top: 1px solid #333;
    }

    .public-link a {
      color: #cc0000;
      text-decoration: none;
      font-size: .85rem;
      letter-spacing: .5px;
      transition: color .2s;
    }

    .public-link a:hover {
      color: #ff3333;
      text-decoration: underline;
    }

    /* ── Footer mínimo ── */
    .login-footer {
      position: relative;
      z-index: 1;
      margin-top: 24px;
      color: #444;
      font-size: .72rem;
      letter-spacing: 1px;
      text-align: center;
    }

    /* ── Responsive ── */
    @media (max-width: 480px) {
      .login-card { padding: 36px 24px 32px; }
      .logo-title  { font-size: 1.6rem; letter-spacing: 4px; }
    }
  </style>
</head>
<body>

  <div class="login-card">

    <!-- Logo / Marca -->
    <div class="login-logo">
      <span class="logo-icon">🎬</span>
      <div class="logo-title">ICC ED</div>
      <div class="logo-sub">Sistema de Boletas</div>
    </div>

    <div class="divider"></div>

    <!-- Mensaje de error -->
    <?php if ($error !== ''): ?>
      <div class="alert-error">
        ⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <!-- Formulario de login -->
    <form method="POST" action="index.php" autocomplete="off" novalidate>

      <div class="form-group">
        <label for="email">Correo electrónico</label>
        <input
          type="email"
          id="email"
          name="email"
          placeholder="admin@cineregio.com"
          value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label for="password">Contraseña</label>
        <input
          type="password"
          id="password"
          name="password"
          placeholder="••••••••"
          required
        >
      </div>

      <button type="submit" class="btn-login">Iniciar Sesión →</button>

    </form>

    <!-- Link público -->
    <div class="public-link">
      <a href="consulta.php">Consulta pública (sin login) →</a>
    </div>

  </div>

  <div class="login-footer">
    &copy; <?= date('Y') ?> José D Murillo Arias &mdash; Todos los derechos reservados
  </div>

</body>
</html>
