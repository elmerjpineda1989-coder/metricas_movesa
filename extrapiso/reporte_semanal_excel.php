<?php
/* ============================================================
 *  Reporte semanal de indicadores (.xlsx real, tabla plana)
 *  Una fila por Semana + Zona + Región + Tienda + Tipo de actividad
 *  dentro del alcance filtrado (zona, region, tienda, tipo, año —
 *  mismos filtros del dashboard). Esas columnas quedan en una Tabla
 *  de Excel real (con autofiltro) para poder filtrar cada una, y
 *  para que el usuario pueda agregar "Insertar Segmentación de
 *  datos" el mismo desde Excel. Muestra numero de actividades,
 *  metas vs. obtenido, % de efectividad, y las ventas reales en USD
 *  (facturas cargadas en resultados.php).
 * ============================================================ */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/tiendas.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/xlsx_writer.php';

// ---- Filtros (idénticos al index; "semana" no aplica aquí porque el reporte ES por semana) ----
$fZona   = $_GET['zona']   ?? '';
$fRegion = $_GET['region'] ?? '';
$fTienda = $_GET['tienda'] ?? '';
$fTipo   = $_GET['tipo']   ?? '';
$fAnio   = ($_GET['anio']   ?? '') !== '' ? (int)$_GET['anio']   : (int)date('o');

$where = ['anio = :anio']; $par = [':anio'=>$fAnio];
if ($fZona!==''){   $where[]='zona = :zona';        $par[':zona']=$fZona; }
if ($fRegion!==''){ $where[]='region = :region';    $par[':region']=$fRegion; }
if ($fTienda!==''){ $where[]='tienda_id = :tienda'; $par[':tienda']=$fTienda; }
if ($fTipo!==''){   $where[]='tipo_actividad = :tipo'; $par[':tipo']=$fTipo; }
$sqlW = implode(' AND ', $where);

$st = $pdo->prepare("SELECT semana, zona, region, tienda_id, tienda_nombre, tipo_actividad,
        COUNT(*) AS n,
        SUM(meta_cotizaciones) AS mc, SUM(obt_cotizaciones) AS oc,
        SUM(meta_ingresos)     AS mi, SUM(obt_ingresos)     AS oi,
        SUM(meta_venta)        AS mv, SUM(obt_venta)        AS ov
    FROM actividades WHERE $sqlW
    GROUP BY semana, zona, region, tienda_id, tienda_nombre, tipo_actividad
    ORDER BY semana, FIELD(zona,'NOL','CSO'), region, tienda_nombre, tipo_actividad");
$st->execute($par);
$filas = $st->fetchAll(PDO::FETCH_ASSOC);

// Ventas reales en USD (facturas), agregadas por semana+tienda+tipo+tipo de venta, mismo alcance filtrado
$stF = $pdo->prepare("SELECT a.semana, a.tienda_id, a.tipo_actividad, f.tipo_venta, SUM(f.valor_usd) AS total
    FROM actividades a
    JOIN facturas_actividad f ON f.actividad_id = a.id AND f.encontrado = 1 AND f.valor_usd IS NOT NULL
    WHERE $sqlW
    GROUP BY a.semana, a.tienda_id, a.tipo_actividad, f.tipo_venta");
$stF->execute($par);
$usdPorClave = [];
foreach ($stF->fetchAll(PDO::FETCH_ASSOC) as $f) {
    $clave = $f['semana'] . '|' . $f['tienda_id'] . '|' . $f['tipo_actividad'];
    $usdPorClave[$clave][$f['tipo_venta']] = (float)$f['total'];
}

// Filtro legible
$flt = [];
if($fZona!=='')   $flt[]="Zona $fZona";
if($fRegion!=='') $flt[]="Región $fRegion";
if($fTienda!=='') $flt[]="Tienda ".nombreTienda($fTienda);
if($fTipo!=='')   $flt[]="Tipo $fTipo";
$fltTxt = $flt ? implode(' · ', $flt) : 'Todas las zonas/tiendas';

function indPct($obt, $meta) { // % de un indicador, o null si no aplica (meta=0)
    return $meta > 0 ? ($obt / $meta * 100) : null;
}
function pctTexto($p) { // texto "90%" o "—" si no aplica
    return $p === null ? '—' : number_format($p, 0) . '%';
}
function pctEstilo($p) { // StyleID segun el % (o Txt si no aplica)
    if ($p === null) return 'Txt';
    return $p >= 100 ? 'Ok' : ($p >= 70 ? 'Warn' : 'Bad');
}
function efectividad($obtVenta, $obtIngresos) { // % de ingresos (creditos) que se convirtieron en venta
    return $obtIngresos > 0 ? ($obtVenta / $obtIngresos * 100) : null;
}

xlsAbrir('MOVESA_Extrapiso_Semanal_' . date('Ymd_His') . '.xlsx', 'Reporte semanal');

xlsFilaInicio();
xlsCeldaTxt('MOVESA · Reporte semanal de indicadores — Actividades extrapiso', 'Title', 12);
xlsFilaFin();
xlsFilaInicio();
xlsCeldaTxt("Filtro: $fltTxt  |  Generado: " . date('Y-m-d H:i') . "  |  Año $fAnio", 'Sub', 12);
xlsFilaFin();
xlsFilaInicio(); xlsCeldaVacia(null, 12); xlsFilaFin();

$columnas = ['Semana','Zona','Región','Tienda','Tipo actividad','# Actividades','Cotiz. obt/meta (%)','Ingresos obt/meta (%)',
             'Venta (und) obt/meta (%)','Efectividad (venta/ingresos)','Ventas contado USD','Ventas crédito USD','Total ventas USD'];
xlsFilaInicio();
foreach ($columnas as $h) { xlsCeldaTxt($h, 'Header'); }
xlsFilaFin();
$filaEncabezado = xlsFilaActual();

foreach ($filas as $s) {
    $pc = indPct($s['oc'], $s['mc']);
    $pi = indPct($s['oi'], $s['mi']);
    $pv = indPct($s['ov'], $s['mv']);
    $ef = efectividad($s['ov'], $s['oi']);

    $clave = $s['semana'] . '|' . $s['tienda_id'] . '|' . $s['tipo_actividad'];
    $usdC = $usdPorClave[$clave]['CONTADO'] ?? 0.0;
    $usdK = $usdPorClave[$clave]['CREDITO'] ?? 0.0;

    xlsFilaInicio();
    xlsCeldaNum((int)$s['semana'], 'Num');
    xlsCeldaTxt($s['zona'], 'Txt');
    xlsCeldaTxt($s['region'], 'Txt');
    xlsCeldaTxt($s['tienda_nombre'], 'Txt');
    xlsCeldaTxt($s['tipo_actividad'], 'Txt');
    xlsCeldaNum((int)$s['n'], 'Num');
    xlsCeldaTxt((int)$s['oc'] . '/' . (int)$s['mc'] . ' (' . pctTexto($pc) . ')', pctEstilo($pc));
    xlsCeldaTxt((int)$s['oi'] . '/' . (int)$s['mi'] . ' (' . pctTexto($pi) . ')', pctEstilo($pi));
    xlsCeldaTxt((int)$s['ov'] . '/' . (int)$s['mv'] . ' (' . pctTexto($pv) . ')', pctEstilo($pv));
    xlsCeldaTxt(pctTexto($ef), pctEstilo($ef));
    xlsCeldaNum($usdC, 'Money');
    xlsCeldaNum($usdK, 'Money');
    xlsCeldaNum($usdC + $usdK, 'Money');
    xlsFilaFin();
}
if (!$filas) {
    // Sin celdas combinadas: una Tabla de Excel no admite fusiones dentro de su rango.
    xlsFilaInicio();
    xlsCeldaTxt('Sin datos para el filtro seleccionado.', 'Txt');
    for ($i = 1; $i < count($columnas); $i++) { xlsCeldaTxt('', 'Txt'); }
    xlsFilaFin();
}

xlsTabla('A' . $filaEncabezado . ':M' . xlsFilaActual(), 'ReporteSemanal', $columnas);
xlsCerrar();
