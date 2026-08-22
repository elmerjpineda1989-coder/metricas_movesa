<?php
/* ============================================================
 *  Reporte ejecutivo en Excel (.xlsx real, tabla plana)
 *  Una fila por actividad, con Zona/Región/Tienda/Semana como
 *  columnas — con botones de filtro (AutoFilter) en el encabezado
 *  para poder filtrar cada una individualmente ya dentro de Excel.
 *  Los filtros del dashboard (zona, region, tienda, tipo, semana,
 *  anio via query string) siguen acotando el alcance de la consulta.
 * ============================================================ */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/tiendas.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/xlsx_writer.php';

// ---- Filtros (idénticos al index) ----
$fZona   = $_GET['zona']   ?? '';
$fRegion = $_GET['region'] ?? '';
$fTienda = $_GET['tienda'] ?? '';
$fTipo   = $_GET['tipo']   ?? '';
$fSemana = ($_GET['semana'] ?? '') !== '' ? (int)$_GET['semana'] : '';
$fAnio   = ($_GET['anio']   ?? '') !== '' ? (int)$_GET['anio']   : (int)date('o');

$where = ['anio = :anio']; $par = [':anio'=>$fAnio];
if ($fZona!==''){   $where[]='zona = :zona';        $par[':zona']=$fZona; }
if ($fRegion!==''){ $where[]='region = :region';    $par[':region']=$fRegion; }
if ($fTienda!==''){ $where[]='tienda_id = :tienda'; $par[':tienda']=$fTienda; }
if ($fTipo!==''){   $where[]='tipo_actividad = :tipo'; $par[':tipo']=$fTipo; }
if ($fSemana!==''){ $where[]='semana = :semana';    $par[':semana']=$fSemana; }
$sqlW = implode(' AND ', $where);

$st = $pdo->prepare("SELECT * FROM actividades WHERE $sqlW
    ORDER BY semana, FIELD(zona,'NOL','CSO'), region, tienda_nombre");
$st->execute($par);
$rows = $st->fetchAll();

// Filtro legible
$flt = [];
if($fSemana!=='') { $rg=rangoSemana($fAnio,$fSemana); $flt[]="Semana $fSemana ({$rg['inicio']} a {$rg['fin']})"; }
if($fZona!=='')   $flt[]="Zona $fZona";
if($fRegion!=='') $flt[]="Región $fRegion";
if($fTienda!=='') $flt[]="Tienda ".nombreTienda($fTienda);
if($fTipo!=='')   $flt[]="Tipo $fTipo";
$fltTxt = $flt ? implode(' · ', $flt) : 'Todas las actividades';

function filaTexto($obt, $meta) { return $meta > 0 ? number_format($obt/$meta*100, 0) . '%' : '—'; }
function filaEstilo($obt, $meta) {
    if ($meta <= 0) return 'Txt';
    $p = $obt / $meta * 100;
    return $p >= 100 ? 'Ok' : ($p >= 70 ? 'Warn' : 'Bad');
}

xlsAbrir('MOVESA_Extrapiso_' . date('Ymd_His') . '.xlsx', 'Reporte ejecutivo');

xlsFilaInicio(); xlsCeldaTxt('MOVESA · Reporte ejecutivo de actividades extrapiso', 'Title', 14); xlsFilaFin();
xlsFilaInicio(); xlsCeldaTxt("Filtro: $fltTxt  |  Generado: " . date('Y-m-d H:i') . "  |  Año $fAnio", 'Sub', 14); xlsFilaFin();
xlsFilaInicio(); xlsCeldaVacia(null, 14); xlsFilaFin();

$columnas = ['Semana','Zona','Región','Tienda','Jefe','Tipo actividad','Lugar','Inicio','Fin',
             'Cotiz. obt/meta (%)','Ingresos obt/meta (%)','Venta obt (und)','Venta meta (und)','% venta','Estado'];
xlsFilaInicio();
foreach ($columnas as $h) { xlsCeldaTxt($h, 'Header'); }
xlsFilaFin();
$filaEncabezado = xlsFilaActual();

foreach ($rows as $r) {
    xlsFilaInicio();
    xlsCeldaNum((int)$r['semana'], 'Num');
    xlsCeldaTxt($r['zona'], 'Txt');
    xlsCeldaTxt($r['region'], 'Txt');
    xlsCeldaTxt($r['tienda_nombre'], 'Txt');
    xlsCeldaTxt((string)$r['jefe_tienda'], 'Txt');
    xlsCeldaTxt($r['tipo_actividad'], 'Txt');
    xlsCeldaTxt($r['lugar_nombre'], 'Txt');
    xlsCeldaTxt($r['fecha_inicio'] . (horaFmt($r['hora_inicio']) ? ' ' . horaFmt($r['hora_inicio']) : ''), 'Txt');
    xlsCeldaTxt($r['fecha_fin'] . (horaFmt($r['hora_fin']) ? ' ' . horaFmt($r['hora_fin']) : ''), 'Txt');
    xlsCeldaTxt((int)$r['obt_cotizaciones'] . '/' . (int)$r['meta_cotizaciones'] . ' (' . filaTexto($r['obt_cotizaciones'],$r['meta_cotizaciones']) . ')', filaEstilo($r['obt_cotizaciones'],$r['meta_cotizaciones']));
    xlsCeldaTxt((int)$r['obt_ingresos'] . '/' . (int)$r['meta_ingresos'] . ' (' . filaTexto($r['obt_ingresos'],$r['meta_ingresos']) . ')', filaEstilo($r['obt_ingresos'],$r['meta_ingresos']));
    xlsCeldaNum((int)$r['obt_venta'], 'Num');
    xlsCeldaNum((int)$r['meta_venta'], 'Num');
    xlsCeldaTxt(filaTexto($r['obt_venta'],$r['meta_venta']), filaEstilo($r['obt_venta'],$r['meta_venta']));
    xlsCeldaTxt($r['estado'], 'Txt');
    xlsFilaFin();
}
if (!$rows) {
    // Sin celdas combinadas: una Tabla de Excel no admite fusiones dentro de su rango.
    xlsFilaInicio();
    xlsCeldaTxt('Sin datos para el filtro seleccionado.', 'Txt');
    for ($i = 1; $i < count($columnas); $i++) { xlsCeldaTxt('', 'Txt'); }
    xlsFilaFin();
}

xlsTabla('A' . $filaEncabezado . ':O' . xlsFilaActual(), 'ReporteActividades', $columnas);
xlsCerrar();
