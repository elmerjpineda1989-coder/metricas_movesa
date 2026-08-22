<?php
/**
 * Ganadores Taqueada Mundialista — Junio 2026 (mes cerrado).
 * Replica la lógica mensual de taqueada_mundial.php:
 *   TIENDAS: SP KPI X TIENDA (202606) + Town Center (meta 24) + desempate HERO.
 *   ASESORES: META_CREDITO (METAMOTOXVALOR 06-2026 · VALOR*0.55, con overrides) vs crédito real.
 * Escribe taqueada_ganadores_output.json
 * Correr: http://localhost/metricas/claude_taqueada_ganadores.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
const PLANILLA='202606'; const FECHA_INI='2026-06-01'; const FECHA_FIN='2026-06-30';
const TOP_N=10; const META_TOWNCENTER=24;

$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=15",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/taqueada_ganadores_output.json',$o); echo $o; exit; }

function pct($v,$m){ return $m>0 ? min(999.9, round($v/$m*100,1)) : 0.0; }
function clean($s){ $s=trim((string)$s); $s=preg_replace('/^Sucursal\s+Movesa\s+/i','',$s); $s=preg_replace('/^SUCURSAL\s+MOVESA\s+/i','',$s); return $s; }

// ── 1. TIENDAS (SP KPI X TIENDA) ──
$tiendas=[]; $tiendaGoalMap=[];
$stmt=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
$plan=PLANILLA; $stmt->bindParam(':p',$plan); $stmt->execute();
$rows=$stmt->fetchAll(); if(empty($rows)&&$stmt->nextRowset()) $rows=$stmt->fetchAll();
foreach($rows as $r){
    $suc=trim($r['SUC_CODE']??''); $meta=(float)($r['META_UNIDADES']??0);
    if(!$suc||$meta<=0) continue;
    $tiendas[]=[
        'suc'=>$suc,'nombre'=>clean($r['SUC_DESCRIPCION']??$suc),'zona'=>trim($r['SUC_ZONA']??''),
        'supervisor'=>trim($r['SUPERVISOR']??''),'categoria'=>trim($r['CATEGORIA']??''),
        'meta'=>(int)$meta,'vendidas'=>(int)($r['VENTA_UNIDADES']??0),
        'pct'=>round((float)($r['CUMPLIMIENTO_UNIDADES']??0),1),'hero_units'=>0,
    ];
    $tiendaGoalMap[$suc]=(int)$meta;
}
// ── 1b. Town Center ──
try {
    $tc=$pdo->query("SELECT WhsCode, ISNULL(WhsName,WhsCode) AS WhsName, ISNULL(U_Zona,'') AS U_Zona FROM MOVESA..OWHS WHERE WhsCode='SUC56'")->fetchAll();
    foreach($tc as $t){
        $suc=trim($t['WhsCode']);
        $sv=$pdo->prepare("SELECT SUM(CONVERT(INT,T0.QUANTITY)) FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0 WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:i,120) AND CONVERT(DATE,:f,120) AND T0.SUC_CODE=:s AND T0.CANAL IN ('CD','TELEVENTAS')");
        $i=FECHA_INI;$f=FECHA_FIN; $sv->bindParam(':i',$i);$sv->bindParam(':f',$f);$sv->bindParam(':s',$suc); $sv->execute();
        $vend=(int)($sv->fetchColumn()?:0);
        $existe=false; foreach($tiendas as $x){ if($x['suc']===$suc){$existe=true;break;} }
        if($existe) continue;
        $tiendas[]=['suc'=>$suc,'nombre'=>clean($t['WhsName']),'zona'=>trim($t['U_Zona']),'supervisor'=>'','categoria'=>'TC','meta'=>META_TOWNCENTER,'vendidas'=>$vend,'pct'=>round(pct($vend,META_TOWNCENTER),1),'hero_units'=>0,'is_tc'=>true];
        $tiendaGoalMap[$suc]=META_TOWNCENTER;
    }
} catch(Exception $e){}
// ── 1c. HERO desempate ──
try {
    $i=FECHA_INI;$f=FECHA_FIN;
    $st=$pdo->prepare("SELECT T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS HERO_UDS FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0 WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:i,120) AND CONVERT(DATE,:f,120) AND T0.CANAL IN ('CD','TELEVENTAS') AND T0.MARCA='HERO' GROUP BY T0.SUC_CODE");
    $st->bindParam(':i',$i);$st->bindParam(':f',$f);$st->execute();
    $hm=[]; foreach($st->fetchAll() as $h){ $hm[trim($h['SUC_CODE'])]=(int)$h['HERO_UDS']; }
    foreach($tiendas as &$t){ $t['hero_units']=$hm[$t['suc']]??0; } unset($t);
} catch(Exception $e){}
usort($tiendas, function($a,$b){ if($b['pct']!==$a['pct']) return $b['pct']<=>$a['pct']; return $b['hero_units']<=>$a['hero_units']; });

// ── 2. ASESORES (META_CREDITO vs crédito real) ──
$asesores=[];
$rawMetas=$pdo->query("SELECT A.[USER] AS COD, A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS SUC_ALIAS, ISNULL(A.NOMBRE,A.[USER]) AS NOMBRE, ISNULL(B.VALOR*0.55,0) AS META_CREDITO_USD FROM MOVESA..PT_VW_USUARIOS AS A LEFT JOIN MOVESAWEB..METAMOTOXVALOR AS B ON B.Slpname=A.[USER] AND B.Planilla='06-2026' WHERE A.ROL='VENDEDOR' AND A.ESTADO=1")->fetchAll();
$metaMap=[];
foreach($rawMetas as $m){ $cod=trim($m['COD']??''); if(!$cod) continue; $metaMap[$cod]=['meta_credito'=>(float)$m['META_CREDITO_USD'],'zona'=>trim($m['ZONA']??''),'suc_code'=>trim($m['SUC_CODE']??''),'suc_alias'=>trim($m['SUC_ALIAS']??''),'nombre'=>trim($m['NOMBRE']??$cod)]; }
$metasManual=[
    'CD1304'=>['meta_credito'=>16500.00,'tienda'=>'CHOLOMA'],'CD5602'=>['meta_credito'=>20000.00,'tienda'=>'TOWN'],
    'CD0604'=>['meta_credito'=>18150.00,'tienda'=>'CEIBA'],'CD0007'=>['meta_credito'=>18150.00,'tienda'=>'PRINCIPAL'],
    'CD0106'=>['meta_credito'=>18150.00,'tienda'=>'ACACIAS'],'CD2402'=>['meta_credito'=>16500.00,'tienda'=>'SABA'],
    'CD0105'=>['meta_credito'=>18150.00,'tienda'=>'ACACIAS'],
];
foreach($metasManual as $codM=>$mm){
    if(isset($metaMap[$codM])) $metaMap[$codM]['meta_credito']=$mm['meta_credito'];
    else $metaMap[$codM]=['meta_credito'=>$mm['meta_credito'],'zona'=>'','suc_code'=>'','suc_alias'=>$mm['tienda'],'nombre'=>$codM];
}
$i=FECHA_INI;$f=FECHA_FIN;
$sv=$pdo->prepare("SELECT T0.VENDEDOR AS COD, T0.SUC_CODE, ISNULL(T7.WHSNAME,T0.SUC_CODE) AS TIENDA, SUM(CONVERT(INT,T0.QUANTITY)) AS VENDIDAS, ISNULL(SUM(T0.TOTAL_CREDITO_USD),0) AS CREDITO_USD FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0 LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode=T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:i,120) AND CONVERT(DATE,:f,120) AND T0.CANAL IN ('CD','TELEVENTAS') AND T0.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(T0.VENDEDOR))<>'' GROUP BY T0.VENDEDOR,T0.SUC_CODE,T7.WHSNAME");
$sv->bindParam(':i',$i);$sv->bindParam(':f',$f);$sv->execute();
$ventasMap=[];
foreach($sv->fetchAll() as $v){ $cod=trim($v['COD']??''); if(!$cod) continue; if(!isset($ventasMap[$cod])) $ventasMap[$cod]=['vendidas'=>0,'credito_usd'=>0.0,'tienda'=>clean($v['TIENDA']),'suc_code'=>trim($v['SUC_CODE']??'')]; $ventasMap[$cod]['vendidas']+=(int)$v['VENDIDAS']; $ventasMap[$cod]['credito_usd']+=(float)$v['CREDITO_USD']; }
foreach($metaMap as $cod=>$m){
    $metaC=$m['meta_credito']; if($metaC<=0) continue;
    $v=$ventasMap[$cod]??[]; $cr=(float)($v['credito_usd']??0); $vend=(int)($v['vendidas']??0);
    $tienda=isset($v['tienda'])?$v['tienda']:clean($m['suc_alias']?:$m['suc_code']);
    $asesores[]=['cod'=>$cod,'nombre'=>$m['nombre'],'zona'=>$m['zona'],'tienda'=>$tienda,'vendidas'=>$vend,'credito_real'=>round($cr,2),'meta_credito'=>round($metaC,2),'pct'=>round(pct($cr,$metaC),2)];
}
usort($asesores, function($a,$b){ if($b['pct']!==$a['pct']) return $b['pct']<=>$a['pct']; return $b['credito_real']<=>$a['credito_real']; });

// ── Stats ──
$totalTiendas=count($tiendas);
$tiendas100=count(array_filter($tiendas,fn($t)=>$t['pct']>=100));
$totalUds=array_sum(array_column($tiendas,'vendidas'));
$totalMeta=array_sum(array_column($tiendas,'meta'));

$result=[
    'db_status'=>'live','generado'=>date('Y-m-d H:i:s'),
    'periodo'=>'Junio 2026 (mes cerrado)','premios_tiendas'=>10,'premio_valor'=>'L. 3,000','top_n'=>TOP_N,
    'stats'=>['total_tiendas'=>$totalTiendas,'tiendas_100'=>$tiendas100,'total_unidades'=>$totalUds,'total_meta'=>$totalMeta,'pct_nacional'=>pct($totalUds,$totalMeta)],
    'tiendas'=>$tiendas,       // ordenadas; top 10 = ganadoras
    'asesores'=>array_slice($asesores,0,20),
];
$json=json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/taqueada_ganadores_output.json',$json);
echo "<pre>OK. taqueada_ganadores_output.json (".strlen($json)." bytes). db_status=".$result['db_status']."\n";
echo "Tiendas: {$totalTiendas} · Top1: ".($tiendas[0]['nombre']??'?')." ".($tiendas[0]['pct']??'')."%\n";
echo "Asesor Top1: ".($asesores[0]['nombre']??'?')." ".($asesores[0]['pct']??'')."% credito\nYa puede volver a Claude.</pre>";
