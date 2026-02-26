<?php


require_once __DIR__ . '/../libs/fpdf.php';

class BoletaPDF extends FPDF
{
    // Sin header/footer automáticos
    function Header()
    {
    }
    function Footer()
    {
    }
}

/**
 * Genera un PDF con una boleta por página usando la imagen de fondo.
 *
 * @param array  $boletas   Lista de boletas [ ['codigo'=>..., 'pelicula'=>..., ...] ]
 * @param array  $config    Configuración global del evento
 * @param string $destino   'D' descarga, 'S' string, 'F' archivo
 * @param string $archivo   Nombre del archivo (para 'D' o 'F')
 * @return string           PDF como string si $destino='S', vacío si no
 */
function generarBoletasPDF(array $boletas, array $config, string $destino = 'D', string $archivo = 'boletas.pdf'): string
{
    // Ruta de la imagen de fondo (en la raíz del proyecto)
    $bgImage = __DIR__ . '/../ticket_bg.png';

    // ── Dimensiones de la boleta (200 x 57.3 mm - Aprox 1301x373px) ──
    $W = 200.0;
    $H = 57.3;

    // Zona de texto (área oscura central)
    // Ajustado para que empiece más a la derecha y no toque la cinta de película
    $TX = $W * 0.36; // ~72mm (Más a la derecha)
    $TX2 = $W * 0.77; // ~154mm (Antes del stub)
    $CW = ($TX2 - $TX) / 3; // Ancho columnas

    // ── Crear PDF ──────────────────────────────────────────────
    $pdf = new BoletaPDF('L', 'mm', [$H, $W]);
    $pdf->SetMargins(0, 0, 0);
    $pdf->SetAutoPageBreak(false);
    $pdf->SetCompression(true);

    $primera = $boletas[0] ?? [];
    $tituloPdf = pathinfo($archivo, PATHINFO_FILENAME);
    if (count($boletas) === 1) {
        $codigoMeta = trim((string) ($primera['codigo'] ?? ''));
        $nombreMeta = trim((string) ($primera['nombre_cliente'] ?? ''));
        if ($nombreMeta !== '') {
            $tituloPdf = 'Boleta ' . ($codigoMeta !== '' ? $codigoMeta . ' - ' : '') . $nombreMeta;
        }
    }
    $pdf->SetTitle($tituloPdf, true);

    foreach ($boletas as $b) {
        // Mezclar config global en la boleta
        $datos = array_merge($config, array_filter($b, fn($v) => $v !== null && $v !== ''));

        $pdf->AddPage();

        // ── 1. IMAGEN DE FONDO ─────────────────────────────────
        if (file_exists($bgImage)) {
            $info = @getimagesize($bgImage);
            $type = '';
            if ($info && isset($info[2])) {
                switch ($info[2]) {
                    case 3:
                        $type = 'PNG';
                        break; // IMAGETYPE_PNG
                    case 2:
                        $type = 'JPG';
                        break; // IMAGETYPE_JPEG
                    case 1:
                        $type = 'GIF';
                        break; // IMAGETYPE_GIF
                }
            }

            if ($type) {
                $pdf->Image($bgImage, 0, 0, $W, $H, $type);
            }
            else {
                // Fondo oscuro si no es una imagen válida
                $pdf->SetFillColor(20, 20, 20);
                $pdf->Rect(0, 0, $W, $H, 'F');
            }
        }
        else {
            $pdf->SetFillColor(20, 20, 20);
            $pdf->Rect(0, 0, $W, $H, 'F');
        }

        // ── 2. ENCABEZADO ROJO (CINE / ORGANIZACION) ───────────
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetTextColor(200, 20, 20); // Rojo brillante
        $nombreCine = strtoupper($datos['nombre_cine'] ?? 'JUVENTUD CUADRANGULAR');
        $pdf->SetXY($TX, 5);
        $pdf->Cell($TX2 - $TX, 5, $nombreCine, 0, 0, 'C');

        // Línea roja decorativa fina debajo del título principal
        $pdf->SetDrawColor(160, 20, 20);
        $pdf->SetLineWidth(0.3);
        $pdf->Line($TX, 10.5, $TX2, 10.5);

        // ── 3. SUBTITULO (EVENTO / PRO FONDO) ──────────────────
        $pdf->SetFont('Helvetica', '', 6);
        $pdf->SetTextColor(160, 160, 160); // Gris claro
        $tituloEvento = strtoupper($datos['titulo_evento'] ?? 'PRO FONDO JUVENIL');
        $pdf->SetXY($TX, 11.5);
        $pdf->Cell($TX2 - $TX, 3, $tituloEvento, 0, 0, 'C');

        // ── 4. TITULO PRINCIPAL (PELICULA) ─────────────────────
        $pelicula = strtoupper($datos['pelicula'] ?? 'UN AMOR INQUEBRANTABLE');
        // Ajustar tamaño según longitud
        $pelSize = strlen($pelicula) > 30 ? 10 : 13;
        $pdf->SetFont('Helvetica', 'B', $pelSize);
        $pdf->SetTextColor(255, 255, 255); // Blanco
        $pdf->SetXY($TX, 15);
        $pdf->Cell($TX2 - $TX, 7, $pelicula, 0, 0, 'C');

        // Línea divisora gris
        $pdf->SetDrawColor(80, 80, 80);
        $pdf->SetLineWidth(0.2);
        $pdf->Line($TX, 23, $TX2, 23);

        // ── 5. DATOS PRINCIPALES (SOLO FECHA, HORA, COSTO) ─────
        // Centrados verticalmente en el espacio disponible
        $Y_DATOS = 28;

        // Columna 1: FECHA
        _campo($pdf, 'FECHA', $datos['fecha_funcion'] ?? '7 Marzo', $TX, $Y_DATOS, $CW, 10);

        // Columna 2: HORA
        _campo($pdf, 'HORA', $datos['hora_funcion'] ?? '5:30 PM', $TX + $CW, $Y_DATOS, $CW, 10);

        // Columna 3: COSTO
        _campo($pdf, 'COSTO', $datos['costo'] ?? '$10.000', $TX + $CW * 2, $Y_DATOS, $CW, 10);

        // Línea divisora inferior
        $pdf->SetDrawColor(80, 80, 80);
        $pdf->Line($TX, 42, $TX2, 42);

        // ── 7. CODIGO GRANDE ROJO ─────────────────────────────
        $codigo = $datos['codigo'] ?? '00000000';
        $codigoFmt = implode(' ', str_split((string)$codigo, 2));

        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->SetTextColor(220, 20, 20); // Rojo
        $pdf->SetXY($TX, 43.5);
        $pdf->Cell($TX2 - $TX, 8, $codigoFmt, 0, 0, 'C');

        // ── 8. FOOTER (SERIE / INFO) ──────────────────────────
        $pdf->SetFont('Helvetica', '', 5);
        $pdf->SetTextColor(100, 100, 100); // Gris más oscuro
        $serie = $datos['numero_serie'] ?? 'A000';
        $pdf->SetXY($TX, 51);
        $pdf->Cell($TX2 - $TX, 3,
            'CODIGO DE BOLETA | SERIE: ' . $serie . ' | ' . ($datos['nombre_cine'] ?? 'JUVENTUD CUADRANGULAR'),
            0, 0, 'C');
    }

    if (ob_get_length())
        ob_end_clean();
    return $pdf->Output($destino, $archivo, true) ?? '';
}

/**
 * Dibuja un campo con etiqueta pequeña arriba y valor en blanco abajo.
 *
 * @param FPDF   $pdf
 * @param string $label    Texto de la etiqueta
 * @param string $valor    Valor a mostrar
 * @param float  $x        Posición X (mm)
 * @param float  $y        Posición Y (mm)
 * @param float  $w        Ancho de la celda
 * @param int    $valSize  Tamaño de fuente del valor
 */
function _campo(FPDF $pdf, string $label, string $valor, float $x, float $y, float $w, int $valSize = 8): void
{
    // Etiqueta
    $pdf->SetFont('Helvetica', '', 5);
    $pdf->SetTextColor(140, 140, 140);
    $pdf->SetXY($x, $y);
    $pdf->Cell($w, 3.5, $label, 0, 0, 'L');

    // Valor
    $pdf->SetFont('Helvetica', 'B', $valSize);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetXY($x, $y + 3.5);
    // Mostrar valor completo sin truncar
    $pdf->Cell($w, 4.5, $valor, 0, 0, 'L');
}
