<?php
// ============================================================
//  CINE REGIO - Funciones de Autenticación
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica que exista una sesión activa.
 * Si no la hay, redirige al login.
 */
function verificarSesion(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . _rootPath() . 'index.php');
        exit;
    }
}

/**
 * Verifica que el usuario logueado sea administrador.
 * Si no lo es, redirige a la página de consulta pública.
 */
function verificarAdmin(): void
{
    verificarSesion();
    if (($_SESSION['rol'] ?? '') !== 'admin') {
        header('Location: ' . _rootPath() . 'consulta.php');
        exit;
    }
}

/**
 * Comprueba si hay un usuario logueado (sin redirigir).
 */
function estaLogueado(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Devuelve la ruta raíz del proyecto relativa al documento actual.
 * Funciona tanto desde la raíz como desde subcarpetas (ej: admin/).
 *
 * @internal Uso interno de este archivo.
 */
function _rootPath(): string
{
    // Detecta si estamos dentro de una subcarpeta
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
    $root = str_replace('\\', '/', dirname(__DIR__) . '/');
    $current = dirname($script) . '/';

    if (strpos($current, $root) === 0) {
        $sub = substr($current, strlen($root));
        $levels = substr_count(rtrim($sub, '/'), '/');
        return $levels > 0 ? str_repeat('../', $levels) : '';
    }

    return '';
}

/**
 * Cierra la sesión del usuario actual.
 */
function cerrarSesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'],
            $p['secure'], $p['httponly']);
    }
    session_destroy();
}
