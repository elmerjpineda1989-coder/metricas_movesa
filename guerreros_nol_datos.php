<?php
/* ============================================================================
 *  guerreros_nol_datos.php — Endpoint JSON del portal GUERREROS NOL
 *
 *  ?dia=YYYY-MM-DD → devuelve, para ese día:
 *    - asesores: TODOS los activos de las 4 tiendas (aunque vayan en 0) +
 *                cualquier vendedor con venta ese día, con acumulado ganado
 *    - tiendas : las 4 tiendas con unidades/ingresos del día + acumulado del jefe
 *  Acumulado = premios ganados desde 2026-09-03 hasta el DÍA ANTERIOR.
 * ========================================================================== */
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/guerreros_nol_calc.php';

$cfg  = gn_config();
$sucs = array_keys($cfg['tiendas']);

$dia = $_GET['dia'] ?? date('Y-m-d');
if ($dia < $cfg['ini']) $dia = $cfg['ini'];
if ($dia > $cfg['fin']) $dia = $cfg['fin'];

$pdo = \app\Core\Database::getInstance()->getConnection();
if ($pdo === null) {
    echo json_encode(['ok' => false, 'error' => 'Sin conexión a la base de datos', 'dia' => $dia]);
    exit;
}

try {
    // Roster de asesores activos (item 4)
    $roster = gn_asesores_activos($pdo, $sucs);

    // Ventas del día seleccionado
    $dsel   = gn_ventas_por_dia($pdo, $dia, $dia, $sucs);
    $aseRows = $dsel['aseDia'][$dia] ?? [];
    $tieSuc  = $dsel['tieDia'][$dia] ?? [];

    // Acumulado hasta el día anterior
    $endPrev = date('Y-m-d', strtotime($dia . ' -1 day'));
    $ac = ($endPrev >= $cfg['ini'])
        ? gn_acumulado($pdo, $cfg['ini'], $endPrev, $cfg)
        : ['acAse' => [], 'acJefe' => []];

    // Asesores = unión de roster activo + cualquier vendedor con venta el día
    $saleMap = [];
    foreach ($aseRows as $r) $saleMap[$r['cod']] = $r;
    $cods = array_unique(array_merge(array_keys($roster), array_keys($saleMap)));

    $asesores = [];
    foreach ($cods as $cod) {
        $nombre = $roster[$cod]['nombre'] ?? $cod;
        $suc    = $roster[$cod]['suc'] ?? ($saleMap[$cod]['suc'] ?? '');
        $asesores[] = [
            'cod'       => $cod,
            'nombre'    => $nombre,
            'suc'       => $suc,
            'uds'       => (int)($saleMap[$cod]['uds'] ?? 0),
            'ingresos'  => (float)($saleMap[$cod]['ingresos'] ?? 0),
            'acumulado' => (float)($ac['acAse'][$cod] ?? 0),
        ];
    }

    $tiendas = [];
    foreach ($cfg['tiendas'] as $suc => $info) {
        $v = $tieSuc[$suc] ?? ['uds' => 0, 'ingresos' => 0];
        $tiendas[] = [
            'suc'       => $suc,
            'nombre'    => $info['nombre'],
            'meta'      => $info['meta'],
            'uds'       => (int)$v['uds'],
            'ingresos'  => (float)$v['ingresos'],
            'acumulado' => (float)($ac['acJefe'][$suc] ?? 0),
        ];
    }

    echo json_encode([
        'ok'          => true,
        'dia'         => $dia,
        'ini'         => $cfg['ini'],
        'fin'         => $cfg['fin'],
        'actualizado' => date('d/m/Y H:i:s'),
        'asesores'    => $asesores,
        'tiendas'     => $tiendas,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage(), 'dia' => $dia]);
}
