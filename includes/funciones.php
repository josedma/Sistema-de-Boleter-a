<?php
// ============================================================
//  CINE REGIO - Funciones Utilitarias
// ============================================================

require_once __DIR__ . '/db.php';

/**
 * Genera un código numérico único de 8 dígitos para una boleta.
 * Garantiza que no exista ya en la tabla `boletas`.
 *
 * @return string Código de 8 dígitos (con ceros a la izquierda si aplica)
 */
function generarCodigo(): string {
    $pdo = getDB();

    do {
        // 8 dígitos: 10000000 - 99999999
        $codigo = str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
        $stmt   = $pdo->prepare('SELECT COUNT(*) FROM boletas WHERE codigo = ?');
        $stmt->execute([$codigo]);
    } while ((int) $stmt->fetchColumn() > 0);

    return $codigo;
}

/**
 * Obtiene la única fila de configuración (id = 1).
 *
 * @return array|null Datos de configuración o null si no existe
 */
function getConfig(): ?array {
    $pdo  = getDB();
    $stmt = $pdo->query('SELECT * FROM configuracion WHERE id = 1 LIMIT 1');
    $row  = $stmt->fetch();

    return $row ?: null;
}

/**
 * Busca una boleta por su código único.
 *
 * @param  string $codigo Código de 8 dígitos
 * @return array|null     Datos de la boleta o null si no se encontró
 */
function getBoleta(string $codigo): ?array {
    $codigo = trim($codigo);
    if ($codigo === '') {
        return null;
    }

    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT * FROM boletas WHERE codigo = ? LIMIT 1');
    $stmt->execute([$codigo]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Busca todas las boletas asociadas a una cédula de cliente.
 *
 * @param  string  $cedula Número de cédula / identificación
 * @return array           Lista de boletas (vacía si no hay resultados)
 */
function getBoletasPorCedula(string $cedula): array {
    $cedula = trim($cedula);
    if ($cedula === '') {
        return [];
    }

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT * FROM boletas WHERE cedula_cliente = ? ORDER BY created_at DESC'
    );
    $stmt->execute([$cedula]);

    return $stmt->fetchAll();
}

/**
 * Sanitiza una cadena para salida HTML segura.
 *
 * @param  string|null $str
 * @return string
 */
function e(?string $str): string {
    return htmlspecialchars((string) $str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Devuelve una etiqueta HTML con el badge de estado de la boleta.
 *
 * @param  string $estado 'pendiente' | 'pagado'
 * @return string HTML del badge
 */
function badgeEstado(string $estado): string {
    if ($estado === 'pagado') {
        return '<span style="background:#006600;color:#fff;padding:3px 10px;
                font-size:.8em;border-radius:3px;font-weight:bold;">PAGADO</span>';
    }
    return '<span style="background:#cc0000;color:#fff;padding:3px 10px;
            font-size:.8em;border-radius:3px;font-weight:bold;">PENDIENTE</span>';
}

/**
 * Genera el número de serie siguiente disponible.
 * Formato: A001, A002, … A999, B001, …
 *
 * @return string Número de serie único
 */
function generarNumeroSerie(): string {
    $pdo  = getDB();
    $stmt = $pdo->query(
        "SELECT numero_serie FROM boletas ORDER BY id DESC LIMIT 1"
    );
    $last = $stmt->fetchColumn();

    if (!$last) {
        return 'A001';
    }

    $letra = $last[0];
    $num   = (int) substr($last, 1);

    if ($num >= 999) {
        $letra = chr(ord($letra) + 1);
        $num   = 1;
    } else {
        $num++;
    }

    return $letra . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
}

/**
 * Redirige a una URL y termina el script.
 *
 * @param string $url
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}
