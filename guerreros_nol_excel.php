<?php
/* ============================================================================
 *  guerreros_nol_excel.php — Exporta a Excel (2 pestañas) el histórico
 *  de GUERREROS NOL: Jefes de Tienda y Asesores, con premios ganados por
 *  semana completa y total acumulado por colaborador.
 *
 *  Formato: SpreadsheetML 2003 (.xls) — abre en Excel con 2 hojas, sin
 *  dependencias de librerías.
 * ========================================================================== */
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/guerreros_nol_calc.php';

$cfg  = gn_config();
$sucs = array_keys($cfg['tiendas']);

$pdo = \app\Core\Database::getInstance()->getConnection();

// Rango: desde el inicio hasta hoy (o hasta el fin del incentivo)
$hoy = date('Y-m-d');
$fin = ($hoy < $cfg['ini']) ? $cfg['ini'] : (($hoy > $cfg['fin']) ? $cfg['fin'] : $hoy);

$roster = [];
$ac = ['acAse' => [], 'acJefe' => [], 'semAse' => [], 'semJefe' => [], 'semanas' => []];
if ($pdo !== null) {
    try {
        $roster = gn_asesores_activos($pdo, $sucs);
        $ac = gn_acumulado($pdo, $cfg['ini'], $fin, $cfg);
    } catch (Exception $e) { /* export vacío si falla */ }
}

// Orden de semanas presentes
$semKeys = array_keys($ac['semanas']);
sort($semKeys);
$semLabels = [];
foreach ($semKeys as $wk) {
    $semLabels[$wk] = gn_sem_label($ac['semanas'][$wk]['ini'], $ac['semanas'][$wk]['fin']);
}

function xe($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8'); }
function cellTxt($v, $style=''){ $s = $style ? " ss:StyleID=\"$style\"" : ""; return "<Cell$s><Data ss:Type=\"String\">".xe($v)."</Data></Cell>"; }
function cellNum($v, $style=''){ $s = $style ? " ss:StyleID=\"$style\"" : ""; return "<Cell$s><Data ss:Type=\"Number\">".(0+$v)."</Data></Cell>"; }

/* ── Construir una hoja ───────────────────────────────────────────────────── */
function hoja($nombre, $titulo, $encColaborador, $filas, $semKeys, $semLabels, $premio) {
    $xml  = "<Worksheet ss:Name=\"".xe($nombre)."\"><Table>";
    // Título
    $xml .= "<Row><Cell ss:StyleID=\"tit\"><Data ss:Type=\"String\">".xe($titulo)."</Data></Cell></Row>";
    $xml .= "<Row><Cell ss:StyleID=\"sub\"><Data ss:Type=\"String\">Generado: ".date('Y-m-d H:i')." · Premio diario L. ".number_format($premio,0)."</Data></Cell></Row>";
    $xml .= "<Row></Row>";
    // Encabezados
    $xml .= "<Row>";
    foreach ($encColaborador as $h) $xml .= cellTxt($h, 'hdr');
    foreach ($semKeys as $wk)      $xml .= cellTxt($semLabels[$wk], 'hdr');
    $xml .= cellTxt('Días ganados', 'hdr');
    $xml .= cellTxt('Total ganado (L.)', 'hdr');
    $xml .= "</Row>";
    // Filas
    foreach ($filas as $f) {
        $xml .= "<Row>";
        foreach ($f['cols'] as $c) $xml .= cellTxt($c);
        $total = 0;
        foreach ($semKeys as $wk) { $v = $f['sem'][$wk] ?? 0; $total += $v; $xml .= cellNum($v, 'num'); }
        $dias = $premio > 0 ? (int)round($total / $premio) : 0;
        $xml .= cellNum($dias, 'num');
        $xml .= cellNum($total, 'tot');
        $xml .= "</Row>";
    }
    $xml .= "</Table></Worksheet>";
    return $xml;
}

/* ── Filas JEFES (4 tiendas) ──────────────────────────────────────────────── */
$filasJefes = [];
foreach ($cfg['tiendas'] as $suc => $info) {
    $filasJefes[] = [
        'cols' => [$suc, $info['nombre']],
        'sem'  => $ac['semJefe'][$suc] ?? [],
    ];
}

/* ── Filas ASESORES (todos los activos + ganadores) ───────────────────────── */
$codsAse = array_unique(array_merge(array_keys($roster), array_keys($ac['acAse'])));
sort($codsAse);
$tnames = [];
foreach ($cfg['tiendas'] as $s => $i) $tnames[$s] = $i['nombre'];
$filasAse = [];
foreach ($codsAse as $cod) {
    $nombre = $roster[$cod]['nombre'] ?? $cod;
    $suc    = $roster[$cod]['suc'] ?? '';
    $tienda = $tnames[$suc] ?? $suc;
    $filasAse[] = [
        'cols' => [$cod, $nombre, $tienda],
        'sem'  => $ac['semAse'][$cod] ?? [],
    ];
}

/* ── Salida ───────────────────────────────────────────────────────────────── */
$fname = 'Guerreros_NOL_' . date('Ymd_His') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: max-age=0');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
   . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
   . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
   . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
echo '<Styles>'
   . '<Style ss:ID="tit"><Font ss:Bold="1" ss:Size="14"/></Style>'
   . '<Style ss:ID="sub"><Font ss:Color="#777777" ss:Size="9"/></Style>'
   . '<Style ss:ID="hdr"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#B91C1C" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center"/></Style>'
   . '<Style ss:ID="num"><NumberFormat ss:Format="#,##0"/></Style>'
   . '<Style ss:ID="tot"><Font ss:Bold="1"/><NumberFormat ss:Format="&quot;L.&quot;\ #,##0"/><Interior ss:Color="#FFF7E6" ss:Pattern="Solid"/></Style>'
   . '</Styles>';

echo hoja('Jefes de Tienda', 'GUERREROS NOL — Jefes de Tienda (premios por semana)',
          ['Código', 'Tienda'], $filasJefes, $semKeys, $semLabels, $cfg['premio']);

echo hoja('Asesores', 'GUERREROS NOL — Asesores (premios por semana)',
          ['Código', 'Nombre', 'Tienda'], $filasAse, $semKeys, $semLabels, $cfg['premio']);

echo '</Workbook>';
