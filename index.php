<?php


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
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      padding:20px;
    }

    .login-card {
      position:relative;
      z-index:1;
      width:100%;
      max-width:430px;
      background:var(--md-surface-2);
      border:1px solid var(--md-outline);
      border-radius:var(--md-radius-l);
      padding:38px 30px 30px;
      box-shadow:var(--md-shadow);
    }

    .login-logo { text-align:center; margin-bottom:28px; }
    .logo-icon { font-size:48px; line-height:1; display:block; margin-bottom:8px; }
    .logo-title {
      font-size:1.9rem;
      font-weight:800;
      letter-spacing:4px;
      text-transform:uppercase;
    }
    .logo-sub {
      font-size:.74rem;
      letter-spacing:2px;
      color:var(--md-on-surface-2);
      text-transform:uppercase;
      margin-top:4px;
    }

    .divider {
      height:1px;
      background:linear-gradient(90deg, transparent, var(--md-outline-2), transparent);
      margin:0 0 24px;
    }

    .form-group { margin-bottom:16px; }
    label {
      display:block;
      font-size:.76rem;
      letter-spacing:1px;
      text-transform:uppercase;
      color:var(--md-on-surface-2);
      margin-bottom:8px;
    }
    input[type="email"],
    input[type="password"] {
      width:100%;
      background:#181b22;
      border:1px solid var(--md-outline);
      border-radius:12px;
      color:var(--md-on-surface);
      font-size:1rem;
      padding:12px 14px;
      outline:none;
      transition:border-color .2s, background .2s;
    }
    input[type="email"]:focus,
    input[type="password"]:focus {
      border-color:var(--md-outline-2);
      background:#1d2129;
    }
    input::placeholder { color:#798194; }

    .btn-login {
      display:block;
      width:100%;
      background:var(--md-primary);
      color:#220f0f;
      border:none;
      border-radius:999px;
      font-size:.95rem;
      font-weight:700;
      letter-spacing:.8px;
      text-transform:uppercase;
      padding:13px;
      cursor:pointer;
      margin-top:14px;
      transition:filter .2s;
    }
    .btn-login:hover { filter:brightness(1.05); }

    .alert-error {
      background:rgba(239,83,80,.15);
      border:1px solid var(--md-outline-2);
      color:#ffb4ab;
      border-radius:var(--md-radius-s);
      padding:12px 14px;
      font-size:.88rem;
      margin-bottom:16px;
    }

    .public-link {
      text-align:center;
      margin-top:20px;
      padding-top:16px;
      border-top:1px solid var(--md-outline);
    }
    .public-link a {
      color:#ff8a80;
      text-decoration:none;
      font-size:.84rem;
      letter-spacing:.3px;
    }
    .public-link a:hover { text-decoration:underline; }

    .login-footer {
      position:relative;
      z-index:1;
      margin-top:16px;
      color:#6f7687;
      font-size:.7rem;
      letter-spacing:.7px;
      text-align:center;
    }

    @media (max-width: 480px) {
      .login-card { padding:28px 18px 22px; border-radius:18px; }
      .logo-title { font-size:1.45rem; letter-spacing:2px; }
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
