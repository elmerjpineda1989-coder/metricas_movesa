<?php
/**
 * PORTAL DE INDICADORES COMERCIALES — CANAL DIRECTO
 * Seguimiento de metas por segmento vs venta real: Región · Zona · Tienda.
 * Historia desde el día 1 de cada mes, por día / semana / mes. Proyección + semáforo.
 *
 * Meta oficial (Escenario B) desde: data/indicadores_meta.json  (hoja MetaFlat)
 * Ventas: MOVESA..PT_VW_GENERAL_VENTAS_MOTOS  (CANAL IN ('CD','TELEVENTAS'))
 *
 * Endpoints:
 *   portal_indicadores.php                      -> UI
 *   portal_indicadores.php?format=json&mes=YYYY-MM   -> datos (AJAX)
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(60);
date_default_timezone_set('America/Tegucigalpa');

// ---------- Config ----------
$HOST='192.168.1.3'; $DB='MOVESA'; $USER='rjovel'; $PASS='Jovelo32';
// Feriados nacionales 2026 (editable). Sábados SÍ son hábiles; domingos NO.
$FERIADOS = ['2026-01-01','2026-04-02','2026-04-03','2026-04-04','2026-05-01',
             '2026-09-15','2026-10-03','2026-10-04','2026-10-05','2026-12-25'];

// ---------- Meta oficial ----------
$METAFILE = __DIR__.'/data/indicadores_meta.json';
$M = json_decode(@file_get_contents($METAFILE), true);
if (!$M) { http_response_code(500); echo 'No se pudo leer data/indicadores_meta.json'; exit; }
$TRACK  = $M['track'];                 // 7 claves de segmento
$LABELS = $M['labels'];                // clave -> etiqueta
$METAMES= $M['meta_mes'];              // '2026-09' (mes con meta por segmento)
$METAS  = $M['meta'];                  // SUC -> {seg:meta}
$TIENDAS= $M['tiendas'];               // SUC -> {nombre,zona,region}
$TAX    = $M['tax'];                   // MODELO(upper) -> segmento
$ZONAS_ORD = ['NORTE1','NORTE2','LITORAL','OCCIDENTE','CSO1','CSO2','SUR'];
$ZDISP = ['NORTE1'=>'Norte 1','NORTE2'=>'Norte 2','LITORAL'=>'Litoral','OCCIDENTE'=>'Occidente','CSO1'=>'CSO 1','CSO2'=>'CSO 2','SUR'=>'Sur'];
$ZREG  = ['NORTE1'=>'NOL','NORTE2'=>'NOL','LITORAL'=>'NOL','OCCIDENTE'=>'NOL','CSO1'=>'CSO','CSO2'=>'CSO','SUR'=>'CSO'];

// ---------- Helpers ----------
function monthBounds($ym){ // 'YYYY-MM' -> [ini,fin]
    $ini = $ym.'-01';
    $fin = date('Y-m-t', strtotime($ini));
    return [$ini, $fin];
}
function workingDays($ym, $feriados, $upto=null){ // cuenta días hábiles (no domingo, no feriado)
    list($ini,$fin) = monthBounds($ym);
    $end = $upto ? min($upto,$fin) : $fin;
    $days = [];
    for($d=$ini; $d<=$end; $d=date('Y-m-d', strtotime($d.' +1 day'))){
        $dow = (int)date('w', strtotime($d));      // 0=domingo
        if($dow===0) continue;
        if(in_array($d,$feriados)) continue;
        $days[] = $d;
    }
    return $days;
}
function segOf($modelo, $TAX){ $k=strtoupper(trim($modelo)); return isset($TAX[$k])?$TAX[$k]:'OTROS'; }

// ---------- Conexión ----------
function db($HOST,$DB,$USER,$PASS){
  $pdo = new PDO("sqlsrv:Server={$HOST},1433;Database={$DB};TrustServerCertificate=1;LoginTimeout=8",$USER,$PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
    return $pdo;
}
function queryVentas($pdo, $ini, $fin){
    $EXCL = "T0.CANAL IN ('CD','TELEVENTAS')
             AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
             AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
    $sql = "SELECT CONVERT(VARCHAR(10),T0.DOCDATE,120) AS FECHA,
                   LTRIM(RTRIM(T0.SUC_CODE)) AS SUC,
                   UPPER(LTRIM(RTRIM(T0.MODELO))) AS MODELO,
                   SUM(CONVERT(INT,T0.QUANTITY)) AS UND
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
            WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120) AND {$EXCL}
            GROUP BY CONVERT(VARCHAR(10),T0.DOCDATE,120), LTRIM(RTRIM(T0.SUC_CODE)), UPPER(LTRIM(RTRIM(T0.MODELO)))";
    $st=$pdo->prepare($sql); $st->bindValue(':ini',$ini); $st->bindValue(':fin',$fin); $st->execute();
    return $st->fetchAll();
}

// =========================================================
//  ENDPOINT JSON
// =========================================================
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
    $mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : $METAMES;
    list($ini,$fin) = monthBounds($mes);
  $requestedCut = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['corte'] ?? '') ? $_GET['corte'] : null;
  $today = date('Y-m-d');
  $corte = $requestedCut && $requestedCut >= $ini && $requestedCut <= $fin ? $requestedCut : ($mes === date('Y-m') ? $today : $fin);
  $corteAnterior = date('Y-m-d', strtotime($corte.' -1 year'));
  $queryEnd = $corte > $today ? $today : $corte;
    try { $pdo = db($HOST,$DB,$USER,$PASS); }
    catch(Throwable $e){ http_response_code(200); echo json_encode(['ok'=>false,'error'=>'No se pudo conectar a SQL Server (192.168.1.3): '.$e->getMessage()], JSON_UNESCAPED_UNICODE); exit; }
    try {
        $rows = queryVentas($pdo,$ini,$queryEnd);
        // año anterior (mismo mes) para crecimiento
        $iniP = date('Y-m-d', strtotime($ini.' -1 year'));
        $finP = date('Y-m-d', strtotime($corte.' -1 year'));
        $rowsP = queryVentas($pdo,$iniP,$finP);
    } catch(Throwable $e){ http_response_code(200); echo json_encode(['ok'=>false,'error'=>'Error al consultar ventas: '.$e->getMessage()], JSON_UNESCAPED_UNICODE); exit; }

    $wdAll = workingDays($mes,$FERIADOS);
    $upto  = $corte;
    $wdElapsed = workingDays($mes,$FERIADOS,$upto);
    $totWD = count($wdAll); $elWD = max(count($wdElapsed),0);
    $factor = $totWD>0 ? $elWD/$totWD : 0;
    $metaDisp = ($mes === $METAMES);

    // --- acumuladores ---
    $blank = function() use($TRACK){ $a=[]; foreach($TRACK as $s)$a[$s]=0; $a['OTROS']=0; return $a; };
    $realStore = []; $serie = []; $serieScope = ['region'=>[],'zona'=>[],'tienda'=>[]];
    foreach($rows as $r){
        $suc=$r['SUC']; if(!isset($TIENDAS[$suc])) continue; // solo tiendas del maestro
        $seg=segOf($r['MODELO'],$TAX); $u=(int)$r['UND'];
        if(!isset($realStore[$suc])) $realStore[$suc]=$blank();
        $realStore[$suc][$seg]+=$u;
        if(!isset($serie[$r['FECHA']])) $serie[$r['FECHA']] = [];
        $serie[$r['FECHA']][$seg] = ($serie[$r['FECHA']][$seg] ?? 0) + $u;
      $scopeKeys = ['region'=>$TIENDAS[$suc]['region'],'zona'=>$TIENDAS[$suc]['zona'],'tienda'=>$suc];
      foreach($scopeKeys as $scope=>$key){
        if(!isset($serieScope[$scope][$key][$r['FECHA']])) $serieScope[$scope][$key][$r['FECHA']] = [];
        $serieScope[$scope][$key][$r['FECHA']][$seg] = ($serieScope[$scope][$key][$r['FECHA']][$seg] ?? 0) + $u;
      }
    }
    // año anterior por zona/tienda y total (para crecimiento)
    $realPZona=[]; $realPStore=[]; $realPReg=[]; $realPSeg=[]; $realPtot=0;
    foreach($rowsP as $r){
        $suc=$r['SUC']; if(!isset($TIENDAS[$suc])) continue;
        $z=$TIENDAS[$suc]['zona']; $u=(int)$r['UND'];
      $seg=segOf($r['MODELO'],$TAX); $rg=$TIENDAS[$suc]['region'];
        $realPZona[$z]=($realPZona[$z]??0)+$u;
        $realPStore[$suc]=($realPStore[$suc]??0)+$u;
      $realPReg[$rg]=($realPReg[$rg]??0)+$u;
      if(!isset($realPSeg['comp']))$realPSeg['comp']=$blank();
      if(!isset($realPSeg['region'][$rg]))$realPSeg['region'][$rg]=$blank();
      if(!isset($realPSeg['zona'][$z]))$realPSeg['zona'][$z]=$blank();
      if(!isset($realPSeg['tienda'][$suc]))$realPSeg['tienda'][$suc]=$blank();
      $realPSeg['comp'][$seg]+=$u; $realPSeg['region'][$rg][$seg]+=$u;
      $realPSeg['zona'][$z][$seg]+=$u; $realPSeg['tienda'][$suc][$seg]+=$u;
        $realPtot+=$u;
    }
    $priorReg=['NOL'=>0,'CSO'=>0]; foreach($realPZona as $z=>$pt){ $priorReg[$ZREG[$z]]=($priorReg[$ZREG[$z]]??0)+$pt; }

    // --- construir niveles ---
    $mkNode = function($nombre) use($TRACK,$blank){
        return ['nombre'=>$nombre,'meta'=>$blank(),'real'=>$blank(),'metaTot'=>0,'realTot'=>0];
    };
    $tiendaN=[]; $zonaN=[]; $regionN=[]; $compReal=$blank(); $compMeta=$blank();
    foreach($TIENDAS as $suc=>$t){
        $z=$t['zona']; $rg=$t['region'];
        if(!isset($zonaN[$z])) $zonaN[$z]=$mkNode($GLOBALS['ZDISP'][$z] ?? $z);
        if(!isset($regionN[$rg])) $regionN[$rg]=$mkNode('Región '.$rg);
        $mr=$realStore[$suc] ?? $blank();
        $node=$mkNode($t['nombre']); $node['suc']=$suc; $node['zona']=$z; $node['region']=$rg;
        foreach($TRACK as $s){
            $mt=$metaDisp ? (int)($METAS[$suc][$s] ?? 0) : 0;
            $rl=(int)($mr[$s] ?? 0);
            $node['meta'][$s]=$mt; $node['real'][$s]=$rl;
            $zonaN[$z]['meta'][$s]+=$mt; $zonaN[$z]['real'][$s]+=$rl;
            $regionN[$rg]['meta'][$s]+=$mt; $regionN[$rg]['real'][$s]+=$rl;
            $compMeta[$s]+=$mt; $compReal[$s]+=$rl;
        }
        $node['real']['OTROS']=(int)($mr['OTROS']??0);
        $zonaN[$z]['real']['OTROS']+=$node['real']['OTROS'];
        $regionN[$rg]['real']['OTROS']+=$node['real']['OTROS'];
        $compReal['OTROS'] += $node['real']['OTROS'];
        $tiendaN[$suc]=$node;
    }
    // totales + metricas por nodo
    $finish = function(&$node) use($TRACK,$factor,$metaDisp){
        $mt=0;$rl=0; foreach($TRACK as $s){ $mt+=$node['meta'][$s]; $rl+=$node['real'][$s]; }
        $rl += $node['real']['OTROS'];
        $node['metaTot']=$mt; $node['realTot']=$rl;
        $node['metaCorte']= round($mt*$factor,1);
        $node['diferencia']= round($node['metaCorte']-$rl,1);
        $node['cumplCorte']= $node['metaCorte']>0 ? $rl/$node['metaCorte'] : 0;
        $node['cumplMes']= $mt>0 ? $rl/$mt : 0;
        $node['proy']= $factor>0 ? round($rl/$factor,0) : 0;
        $node['proyCumpl']= $mt>0 ? $node['proy']/$mt : 0;
    };
    foreach($tiendaN as $k=>&$n){ $finish($n);} unset($n);
    foreach($zonaN as $k=>&$n){ $finish($n);} unset($n);
    foreach($regionN as $k=>&$n){ $finish($n);} unset($n);
    $comp=$mkNode('GENERAL (Compañía)');
    foreach($TRACK as $s){ $comp['meta'][$s]=$compMeta[$s]; $comp['real'][$s]=$compReal[$s]; }
    $comp['real']['OTROS']=$compReal['OTROS']; $finish($comp);
    $comp['crec'] = ($metaDisp && $realPtot>0) ? ($comp['metaTot']/$realPtot-1) : null;
    $comp['priorSeg']=$realPSeg['comp']??$blank();

    // salida ordenada (con crecimiento meta vs venta año anterior)
    $regionsOut=[]; foreach(['NOL','CSO'] as $rg){ if(isset($regionN[$rg])){ $regionN[$rg]['key']=$rg;
        $p=$priorReg[$rg]??0; $regionN[$rg]['crec']=($metaDisp && $p>0)?($regionN[$rg]['metaTot']/$p-1):null;
        $regionN[$rg]['priorSeg']=$realPSeg['region'][$rg]??$blank(); $regionsOut[]=$regionN[$rg]; } }
    $zonasOut=[]; foreach($ZONAS_ORD as $z){ if(isset($zonaN[$z])){ $zonaN[$z]['key']=$z; $zonaN[$z]['region']=$ZREG[$z];
        $p=$realPZona[$z]??0; $zonaN[$z]['crec']= ($metaDisp && $p>0)?($zonaN[$z]['metaTot']/$p-1):null;
        $zonaN[$z]['priorSeg']=$realPSeg['zona'][$z]??$blank(); $zonasOut[]=$zonaN[$z]; } }
    $tiendasOut=[]; foreach($ZONAS_ORD as $z){
        $arr=array_values(array_filter($tiendaN, function($n)use($z){return $n['zona']===$z;}));
        usort($arr, function($a,$b){ return $b['metaTot']<=>$a['metaTot']; });
        foreach($arr as $n){ $p=$realPStore[$n['suc']]??0; $n['crec']=($metaDisp && $p>0)?($n['metaTot']/$p-1):null;
          $n['priorSeg']=$realPSeg['tienda'][$n['suc']]??$blank(); $tiendasOut[]=$n; }
    }
    // series diarias por ámbito; el navegador aplica el segmento seleccionado
    $makeSeries = function($raw) use($wdAll,$upto,$totWD){
      $out=[]; $ac=0; $wdSeen=0;
      foreach($wdAll as $d){
        $segments=$raw[$d]??[];
        if(!is_array($segments)) $segments=['OTROS'=>(int)$segments];
        $u=array_sum($segments);
        if($upto && $d>$upto){ $out[]=['f'=>$d,'u'=>null,'seg'=>null,'acum'=>null]; continue; }
        $ac+=$u; $wdSeen++;
        $out[]=['f'=>$d,'u'=>$u,'seg'=>$segments,'acum'=>$ac];
      }
      return $out;
    };
    $seriesScopes=['comp'=>$makeSeries($serie),'region'=>[],'zona'=>[],'tienda'=>[]];
    foreach($serieScope as $scope=>$scopeRows){
      foreach($scopeRows as $key=>$raw) $seriesScopes[$scope][$key]=$makeSeries($raw);
    }

    echo json_encode([
        'ok'=>true,'mes'=>$mes,'corte'=>$corte,'corteAnterior'=>$corteAnterior,'metaDisp'=>$metaDisp,
        'dias'=>['habiles'=>$totWD,'transcurridos'=>$elWD,'factor'=>$factor],
        'track'=>$TRACK,'labels'=>$LABELS,
        'comp'=>$comp,'regiones'=>$regionsOut,'zonas'=>$zonasOut,'tiendas'=>$tiendasOut,
        'serie'=>$seriesScopes['comp'],'seriesScopes'=>$seriesScopes,'ayTotal'=>$realPtot
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// meses disponibles (ene..mes actual del año de la meta)
$anio = substr($METAMES,0,4);
$MESNOM=[1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
$mesesSel=[];
for($m=1;$m<=(int)substr($METAMES,5,2);$m++){ $ym=sprintf('%s-%02d',$anio,$m); $mesesSel[$ym]=$MESNOM[$m].' '.$anio; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal de Indicadores CD — Metas por Segmento</title>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
:root{--navy:#1f3864;--blue:#2e75b6;--hd:#1f4e78;--red:#ffc7ce;--redt:#9c0006;--amb:#ffeb9c;--ambt:#9c6500;--grn:#c6efce;--grnt:#006100;--line:#d7dde5;}
*{box-sizing:border-box}body{margin:0;font-family:Segoe UI,Calibri,Arial,sans-serif;color:#222;background:#eef1f5}
header{background:var(--hd);color:#fff;padding:14px 20px}
header h1{margin:0;font-size:18px}header .sub{opacity:.85;font-size:12px;margin-top:2px}
.filters{display:flex;gap:10px;flex-wrap:wrap;align-items:end;background:#fff;padding:9px 16px;border-bottom:1px solid var(--line)}
.filters label{display:block;font-size:11px;color:#555;margin-bottom:3px;font-weight:600}
.filters select,.filters input{padding:5px 7px;border:1px solid #bcc6d4;border-radius:5px;font-size:12px;min-width:120px;height:29px}
.wrap{padding:10px 14px;max-width:1400px;margin:0 auto}
.top-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:10px;align-items:stretch;margin-bottom:10px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;align-content:start}
.kpi{background:#fff;border:1px solid var(--line);border-radius:7px;padding:8px 10px}
.kpi .t{font-size:11px;color:#667;text-transform:uppercase;letter-spacing:.03em}
.kpi .v{font-size:20px;font-weight:700;color:var(--navy);margin-top:2px}
.kpi .s{font-size:11px;color:#889;margin-top:2px}
.card{background:#fff;border:1px solid var(--line);border-radius:7px;padding:10px 12px;margin-bottom:10px}
.card h2{margin:0 0 7px;font-size:13px;color:var(--navy)}
table{border-collapse:collapse;width:100%;font-size:11px}
th,td{border:1px solid #e2e7ee;padding:4px 6px;text-align:center}
th{background:#eaf0f7;color:#33415c;font-weight:600}
td.l,th.l{text-align:left}
tr.reg td{background:#eef3fa;font-weight:700}
.red{background:var(--red);color:var(--redt)}.amb{background:var(--amb);color:var(--ambt)}.grn{background:var(--grn);color:var(--grnt)}
.charts{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.charts canvas{height:155px!important;max-height:155px!important}
.share-card{margin:0;min-height:220px;display:flex;flex-direction:column}
.share-card h2{margin-bottom:2px}
.share-card canvas{height:175px!important;max-height:175px!important}
@media(max-width:900px){.top-layout,.charts{grid-template-columns:1fr}.share-card{min-height:240px}}
.badge{display:inline-block;padding:1px 7px;border-radius:10px;font-size:11px;font-weight:700}
.muted{color:#889;font-size:12px}
.err{background:#ffe2e2;color:#a10000;padding:10px 14px;border-radius:8px;margin:10px 0}
.leg{font-size:11px;color:#667;margin-top:6px}
.leg b{padding:1px 6px;border-radius:4px}
</style>
</head>
<body>
<header>
  <h1>Portal de Indicadores Comerciales — Canal Directo</h1>
  <div class="sub">Metas por segmento (Escenario B) vs venta real · Región · Zona · Tienda · proyección y semáforo</div>
</header>
<div class="filters">
  <div><label>Mes</label>
    <select id="fMes"><?php foreach(array_reverse($mesesSel,true) as $ym=>$nm){ $sel=$ym===$METAMES?'selected':''; echo "<option value=\"$ym\" $sel>".ucfirst($nm)."</option>"; } ?></select>
  </div>
  <div><label>Fecha de corte</label><input id="fCorte" type="date"></div>
  <div><label>Granularidad</label>
    <select id="fGran"><option value="dia">Diario (acumulado)</option><option value="semana">Semanal</option><option value="mes">Mensual</option></select>
  </div>
  <div><label>Nivel</label>
    <select id="fNivel"><option value="region">Región</option><option value="zona">Zona</option><option value="tienda">Tienda</option></select>
  </div>
  <div><label id="scopeLabel">Ámbito (filtro)</label>
    <select id="fZona"><option value="">Todas</option></select>
  </div>
  <div><label>Segmento</label>
    <select id="fSeg"><option value="">Todos</option></select>
  </div>
  <div style="margin-left:auto"><button id="btnRefrescar" style="padding:8px 14px;border:0;background:var(--blue);color:#fff;border-radius:6px;cursor:pointer">Actualizar</button></div>
</div>
<div class="wrap">
  <div id="msg"></div>
  <div class="top-layout">
    <div class="kpis" id="kpis"></div>
    <div class="card share-card"><h2>Participación real por segmento</h2><canvas id="chShare" height="210"></canvas></div>
  </div>
  <div class="card"><h2 id="tblTitle">Cumplimiento por ámbito</h2><div id="tblAmbito"></div>
     <div class="leg">Semáforo: <b class="grn">≥100%</b> <b class="amb">90–99%</b> <b class="red">&lt;90% / bajo lo ideal</b> · Cumpl. al corte = real vs meta prorrateada a días hábiles transcurridos.</div>
  </div>
  <div class="charts">
    <div class="card"><h2>Tendencia — real acumulado vs meta lineal</h2><canvas id="chTrend" height="150"></canvas></div>
    <div class="card"><h2>Cumplimiento al corte por ámbito</h2><canvas id="chSeg" height="150"></canvas></div>
    <div class="card"><h2>Meta al corte vs Real al corte</h2><canvas id="chCut" height="150"></canvas></div>
  </div>
  <div class="card"><h2>Detalle por segmento (ámbito seleccionado)</h2><div id="tblSeg"></div></div>
</div>
<script>
const $=s=>document.querySelector(s);
let DATA=null, chTrend=null, chSeg=null, chCut=null, chShare=null;
const pct=x=>x==null?'—':(x*100).toFixed(0)+'%';
const cls=c=>c==null?'':(c>=1?'grn':(c>=0.9?'amb':'red'));
async function load(){
  const mes=$('#fMes').value;
  const corte=$('#fCorte').value;
  $('#msg').innerHTML='<div class="muted">Cargando…</div>';
  let r,j;
  try{
    const controller=new AbortController();
    const timeout=setTimeout(()=>controller.abort(),15000);
    const params=new URLSearchParams({format:'json',mes});
    if(corte)params.set('corte',corte);
    r=await fetch('portal_indicadores.php?'+params.toString(),{signal:controller.signal,cache:'no-store'});
    clearTimeout(timeout);
    const body=await r.text();
    try{ j=JSON.parse(body); }catch(e){ throw new Error('El servidor devolvió HTTP '+r.status+' sin JSON'); }
  }catch(e){ $('#msg').innerHTML='<div class="err">No se pudieron cargar los datos: '+e.message+'</div>'; return; }
  if(!j.ok){ $('#msg').innerHTML='<div class="err">No se pudo cargar: '+(j.error||'')+'</div>'; return; }
  DATA=j; $('#msg').innerHTML='';
  $('#fCorte').value=j.corte;
  $('#fCorte').min=mes+'-01';
  $('#fCorte').max=mes+'-'+new Date(new Date(mes+'-01').getFullYear(),new Date(mes+'-01').getMonth()+1,0).getDate().toString().padStart(2,'0');
  // segmento selector
  const fseg=$('#fSeg'); if(fseg.options.length<=1){ j.track.forEach(s=>{const o=document.createElement('option');o.value=s;o.textContent=j.labels[s];fseg.appendChild(o);}); }
  populateScopeFilter();
  render();
}
function populateScopeFilter(){
  const nivel=$('#fNivel').value, fz=$('#fZona'), previous=fz.value;
  const source=nivel==='region'?DATA.regiones:nivel==='zona'?DATA.zonas:DATA.tiendas;
  fz.innerHTML='<option value="">Todas</option>';
  source.forEach(n=>{const o=document.createElement('option');o.value=nivel==='tienda'?n.suc:n.key;o.textContent=n.nombre;fz.appendChild(o);});
  if([...fz.options].some(o=>o.value===previous))fz.value=previous;
  $('#scopeLabel').textContent=(nivel==='region'?'Región':nivel==='zona'?'Zona':'Tienda')+' (filtro)';
}
function kpi(t,v,s){return `<div class="kpi"><div class="t">${t}</div><div class="v">${v}</div><div class="s">${s||''}</div></div>`;}
function scopedNode(node){
  const seg=$('#fSeg').value;
  if(!seg)return node;
  const meta=node.meta[seg]||0, real=node.real[seg]||0, factor=DATA.dias.factor;
  return {
    ...node,
    metaTot:meta,
    realTot:real,
    metaCorte:Math.round(meta*factor*10)/10,
    diferencia:Math.round((meta*factor-real)*10)/10,
    cumplCorte:meta*factor>0?real/(meta*factor):0,
    cumplMes:meta>0?real/meta:0,
    proy:factor>0?Math.round(real/factor):0,
    proyCumpl:meta>0?Math.round(real/factor)/meta:0
  };
}
function render(){
  if(!DATA)return; const j=DATA, c=j.comp;
  const md=j.metaDisp;
  const selectedSeg=$('#fSeg').value;
  const scopedComp=scopedNode(c);
  $('#kpis').innerHTML =
    kpi('Meta del mes', md?scopedComp.metaTot:'—', md?(selectedSeg?j.labels[selectedSeg]:'unidades (segmento)'):'sin meta segmento este mes')+
    kpi('Real acumulado', scopedComp.realTot, j.dias.transcurridos+' de '+j.dias.habiles+' días hábiles')+
    kpi('Cumpl. al corte', md?pct(scopedComp.cumplCorte):'—', md?('meta al corte '+scopedComp.metaCorte):'')+
    kpi('Proyección cierre', md?scopedComp.proy:'—', md?('% cumpl proy '+pct(scopedComp.proyCumpl)):'')+
    kpi('% del mes', md?pct(scopedComp.cumplMes):'—', 'real / meta mes');
  // tabla ambito
  const nivel=$('#fNivel').value, zf=$('#fZona').value;
  let rowsData = nivel==='region'?j.regiones : nivel==='zona'?j.zonas : j.tiendas;
  if(zf) rowsData=rowsData.filter(n=>nivel==='tienda'?n.suc===zf:n.key===zf);
  $('#tblTitle').textContent='Cumplimiento por '+(nivel==='region'?'región':nivel);
    let h='<table><thead><tr><th class="l">'+(nivel[0].toUpperCase()+nivel.slice(1))+'</th>'+
      '<th>Meta mes</th><th>Meta corte</th><th>Real</th><th>Diferencia</th><th>Cumpl corte</th><th>% mes</th><th>Proyección</th><th>% proy</th>'+(md?'<th>Crec vs 2025</th>':'')+'</tr></thead><tbody>';
  rowsData.forEach(n=>{
      const view=scopedNode(n);
    const reg = nivel!=='region' && (n.region!==undefined);
    h+='<tr class="'+(nivel==='region'?'reg':'')+'">'+
       '<td class="l">'+n.nombre+'</td>'+
     '<td>'+(md?view.metaTot:'—')+'</td>'+ 
     '<td>'+(md?view.metaCorte:'—')+'</td>'+ 
    '<td><b>'+view.realTot+'</b></td>'+ 
    '<td class="'+(view.diferencia>0?'red':(view.diferencia<0?'grn':''))+'"><b>'+view.diferencia+'</b></td>'+ 
     '<td class="'+(md?cls(view.cumplCorte):'')+'">'+(md?pct(view.cumplCorte):'—')+'</td>'+ 
     '<td class="'+(md?cls(view.cumplMes):'')+'">'+(md?pct(view.cumplMes):'—')+'</td>'+ 
     '<td>'+(md?view.proy:'—')+'</td>'+ 
     '<td class="'+(md?cls(view.proyCumpl):'')+'">'+(md?pct(view.proyCumpl):'—')+'</td>'+ 
       (md?('<td class="'+(n.crec!=null&&n.crec<0?'red':'')+'">'+(n.crec==null?'—':pct(n.crec))+'</td>'):'')+
       '</tr>';
  });
  h+='</tbody></table>'; $('#tblAmbito').innerHTML=h;
  renderSeg(rowsData); renderCharts(rowsData);
}
function aggSeg(nodes,track){ const m={},r={}; track.forEach(s=>{m[s]=0;r[s]=0;}); nodes.forEach(n=>track.forEach(s=>{m[s]+=n.meta[s]||0;r[s]+=n.real[s]||0;})); return {m,r}; }
function renderSeg(rowsData){
  const j=DATA, md=j.metaDisp; const {m,r}=aggSeg(rowsData,j.track);
  const prior=rowsData.reduce((acc,node)=>{j.track.forEach(s=>acc[s]=(acc[s]||0)+(node.priorSeg?.[s]||0));return acc;},{});
  let h='<table><thead><tr><th class="l">Segmento</th><th>Meta mes</th><th>Meta corte</th><th>Real</th><th>Diferencia</th><th>Cumpl corte</th><th>Participación</th><th>Crec. vs año ant.</th></tr></thead><tbody>';
  const selectedSeg=$('#fSeg').value;
  const factor=j.dias.factor; let tR=0; j.track.filter(s=>!selectedSeg||s===selectedSeg).forEach(s=>tR+=r[s]);
  j.track.filter(s=>!selectedSeg||s===selectedSeg).forEach(s=>{
    const mc=md?Math.round(m[s]*factor*10)/10:0; const cu=mc>0?r[s]/mc:0; const part=tR>0?r[s]/tR:0;
     const growth=prior[s]>0?r[s]/prior[s]-1:null;
     const difference=md?Math.round((m[s]*factor-r[s])*10)/10:0;
    h+='<tr><td class="l">'+j.labels[s]+'</td><td>'+(md?m[s]:'—')+'</td><td>'+(md?mc:'—')+'</td><td><b>'+r[s]+'</b></td>'+
       '<td class="'+(difference>0?'red':(difference<0?'grn':''))+'"><b>'+(md?difference:'—')+'</b></td>'+ 
       '<td class="'+(md?cls(cu):'')+'">'+(md?pct(cu):'—')+'</td><td>'+pct(part)+'</td>'+ 
       '<td class="'+(growth!=null?(growth>=0?'grn':'red'):'')+'">'+(growth==null?'—':pct(growth))+'</td></tr>';
  });
  const totalM=j.track.reduce((sum,s)=>sum+(m[s]||0),0);
  const totalR=j.track.reduce((sum,s)=>sum+(r[s]||0),0);
  const totalPrior=j.track.reduce((sum,s)=>sum+(prior[s]||0),0);
  const totalDiff=md?Math.round((totalM*factor-totalR)*10)/10:0;
  const totalGrowth=totalPrior>0?totalR/totalPrior-1:null;
  h+='<tr class="reg"><td class="l">Total del ámbito</td><td>'+(md?totalM:'—')+'</td><td>'+(md?Math.round(totalM*factor*10)/10:'—')+'</td><td><b>'+totalR+'</b></td>'+ 
     '<td class="'+(totalDiff>0?'red':(totalDiff<0?'grn':'') )+'"><b>'+(md?totalDiff:'—')+'</b></td><td class="'+(md?cls(totalM*factor>0?totalR/(totalM*factor):0):'')+'">'+(md?pct(totalM*factor>0?totalR/(totalM*factor):0):'—')+'</td><td>100%</td>'+ 
     '<td class="'+(totalGrowth!=null?(totalGrowth>=0?'grn':'red'):'')+'">'+(totalGrowth==null?'—':pct(totalGrowth))+'</td></tr>';
  h+='</tbody></table>'; $('#tblSeg').innerHTML=h;
}
function renderCharts(rowsData){
  const j=DATA;
  // tendencia
  const gran=$('#fGran').value;
  const nivel=$('#fNivel').value, scopeKey=$('#fZona').value;
  const selectedSeg=$('#fSeg').value;
  const trendSeries=scopeKey?(j.seriesScopes[nivel][scopeKey]||j.serie):j.serie;
  const aggregate=rowsData.reduce((acc,node)=>{
    j.track.forEach(s=>{
      acc.meta[s]=(acc.meta[s]||0)+(node.meta[s]||0);
      acc.real[s]=(acc.real[s]||0)+(node.real[s]||0);
      acc.prior[s]=(acc.prior[s]||0)+(node.priorSeg?.[s]||0);
    });
    return acc;
  },{meta:{},real:{},prior:{}});
  const trendMeta=selectedSeg?(aggregate.meta[selectedSeg]||0):j.track.reduce((sum,s)=>sum+(aggregate.meta[s]||0),0);
  let labels=[],real=[],meta=[];
  if(gran==='mes'){ labels=['Mes']; real=[selectedSeg?(aggregate.real[selectedSeg]||0):j.track.reduce((sum,s)=>sum+(aggregate.real[s]||0),0)]; meta=[DATA.metaDisp?trendMeta:null]; }
  else if(gran==='semana'){
    const wk={}; trendSeries.forEach(p=>{ if(p.u==null)return; const d=new Date(p.f); const onejan=new Date(d.getFullYear(),0,1); const w=Math.ceil((((d-onejan)/86400000)+onejan.getDay()+1)/7); const units=selectedSeg?(p.seg?.[selectedSeg]||0):p.u; wk[w]=(wk[w]||0)+units;});
    labels=Object.keys(wk).map(w=>'Sem '+w); real=Object.values(wk); meta=null;
  } else {
    let ac=0;
    trendSeries.forEach(p=>{ labels.push(p.f.slice(8)); const lineal=DATA.metaDisp?Math.round(trendMeta*(labels.length/j.dias.habiles)):null; if(p.u==null){real.push(null);meta.push(lineal);return;} const units=selectedSeg?(p.seg?.[selectedSeg]||0):p.u; ac+=units; real.push(ac); meta.push(lineal); });
  }
  if(chTrend)chTrend.destroy();
  chTrend=new Chart($('#chTrend'),{type:'line',data:{labels,datasets:[
    {label:'Real'+(gran==='dia'?' acum':''),data:real,borderColor:'#2e75b6',backgroundColor:'rgba(46,117,182,.12)',fill:true,tension:.2},
    ...(meta&&DATA.metaDisp?[{label:'Meta lineal',data:meta,borderColor:'#c0392b',borderDash:[5,4],fill:false,tension:0}]:[])
  ]},options:{plugins:{legend:{labels:{boxWidth:12}}},scales:{y:{beginAtZero:true}}}});
  // cumplimiento al corte por ámbito seleccionado
  const {m,r}=aggSeg(rowsData,j.track);
  const chartSegments=selectedSeg?[selectedSeg]:j.track;
  if(chSeg)chSeg.destroy();
  const scopeLabels=rowsData.map(n=>n.nombre);
  const scopeValues=rowsData.map(n=>Math.round(scopedNode(n).cumplCorte*1000)/10);
  const scopeColors=scopeValues.map(value=>value>=100?'#70ad47':(value>=90?'#ffc000':'#ed7d31'));
  chSeg=new Chart($('#chSeg'),{type:'bar',data:{labels:scopeLabels,datasets:[
    {label:'Cumplimiento al corte',data:scopeValues,backgroundColor:scopeColors,borderRadius:4},
    {label:'Ideal',data:scopeLabels.map(()=>100),backgroundColor:'rgba(31,78,121,.15)',borderColor:'#1f4e79',borderWidth:1}
  ]},options:{indexAxis:'y',plugins:{legend:{labels:{boxWidth:12}},tooltip:{callbacks:{label:ctx=>ctx.datasetIndex===0?' '+ctx.raw.toFixed(1)+'%':' Ideal: 100%'}}},scales:{x:{beginAtZero:true,max:Math.max(110,...scopeValues),ticks:{callback:value=>value+'%'}},y:{grid:{display:false}}}}});
  if(chCut)chCut.destroy();
  chCut=new Chart($('#chCut'),{type:'bar',data:{labels:chartSegments.map(s=>j.labels[s]),datasets:[
    ...(DATA.metaDisp?[{label:'Meta al corte',data:chartSegments.map(s=>Math.round((m[s]||0)*j.dias.factor*10)/10),backgroundColor:'#d9e2f3'}]:[]),
    {label:'Real al corte',data:chartSegments.map(s=>r[s]||0),backgroundColor:'#2e75b6'}
  ]},options:{plugins:{legend:{labels:{boxWidth:12}}},scales:{y:{beginAtZero:true}}}});
  if(chShare)chShare.destroy();
  const shareValues=chartSegments.map(s=>r[s]||0);
  const shareTotal=shareValues.reduce((sum,value)=>sum+value,0);
  const shareMeta=chartSegments.map(s=>Math.round((m[s]||0)*j.dias.factor*10)/10);
  const sharePrior=chartSegments.map(s=>aggregate.prior[s]||0);
  chShare=new Chart($('#chShare'),{type:'doughnut',data:{labels:chartSegments.map(s=>j.labels[s]),datasets:[{
    data:shareValues,
    backgroundColor:['#2e75b6','#70ad47','#ed7d31','#a5a5a5','#ffc000','#4472c4','#5b9bd5'],
    borderColor:'#fff',borderWidth:2
  }]},options:{cutout:'64%',maintainAspectRatio:false,plugins:{legend:{position:'right',labels:{boxWidth:10,font:{size:10},generateLabels:chart=>chart.data.labels.map((label,index)=>({text:label,fillStyle:chart.data.datasets[0].backgroundColor[index],strokeStyle:'#fff',lineWidth:2,hidden:false,index}))}},tooltip:{callbacks:{label:ctx=>{
    const index=ctx.dataIndex, value=shareValues[index]||0, share=shareTotal?value/shareTotal*100:0;
    const prior=sharePrior[index], growth=prior>0?(value/prior-1)*100:null;
    const metaCut=shareMeta[index], compliance=metaCut>0?value/metaCut*100:null;
    const growthText=growth===null?'s/d':(growth>=0?'+':'')+growth.toFixed(1)+'%';
    const complianceText=compliance===null?'s/m':compliance.toFixed(1)+'%';
    return [' '+ctx.label+': '+value+' und.',' Participación: '+share.toFixed(1)+'%',' Crec. vs año anterior: '+growthText,' Cumpl. meta al corte: '+complianceText];
  }}}}}});
}
$('#fNivel').addEventListener('change',()=>{populateScopeFilter();render();});
['fZona','fSeg','fGran'].forEach(id=>$('#'+id).addEventListener('change',render));
$('#fMes').addEventListener('change',load);
$('#fCorte').addEventListener('change',load);
$('#btnRefrescar').addEventListener('click',load);
load();
</script>
</body>
</html>
