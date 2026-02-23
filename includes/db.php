<?php
// ============================================================
//  CINE REGIO - Conexión a Base de Datos (PDO)
// ============================================================

define('DB_HOST',    'localhost');
define('DB_NAME',    'cineregio');
define('DB_USER',    'root');
define('DB_PASS',    '');          // XAMPP por defecto: sin contraseña
define('DB_CHARSET', 'utf8');

function getDB(): PDO {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST, DB_NAME, DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // En producción, nunca mostrar detalles de conexión
        die('
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
<title>Error de Conexión - Cine Regio</title>
<style>
  body { background:#1a1a1a; color:#fff; font-family:Arial,sans-serif;
         display:flex; justify-content:center; align-items:center;
         min-height:100vh; margin:0; }
  .box { background:#2a2a2a; border:1px solid #cc0000; padding:40px;
         border-radius:4px; max-width:480px; text-align:center; }
  h2   { color:#cc0000; margin-top:0; }
  code { background:#111; padding:4px 8px; border-radius:3px;
         font-size:.85em; }
</style></head><body>
<div class="box">
  <h2>⚠ Error de Conexión</h2>
  <p>No se pudo conectar a la base de datos.<br>
     Verifica que <strong>MySQL esté activo</strong> en XAMPP y que
     hayas importado el script <code>sql/cineregio.sql</code>.</p>
  <p style="color:#888;font-size:.8em;">' .
  htmlspecialchars($e->getMessage()) . '</p>
</div></body></html>');
    }

    return $pdo;
}
