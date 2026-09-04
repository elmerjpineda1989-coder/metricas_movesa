<?php
/**
 * Clasificación tiendas (maduras/nuevas) todas las zonas + bases para meta segmentada.
 *  Por SUC_CODE: U2025Y (2025 full), U26_JJA (jun-ago 2026), SEP15_25 (1-15 sep 2025).
 *  Zona SP. Escribe prop_seg.json · Correr: http://localhost/metricas/claude_prop_seg.php
 */
error_reporting(E_ALL); ini_set('display_errors',0); set_time_limit(600);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/prop_seg.json',$o); echo $o; exit; }
$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
function per($pdo,$EXCL,$ini,$fin){
  return $pdo->query("SELECT T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '$ini' AND '$fin' AND {$EXCL} GROUP BY T0.SUC_CODE")->fetchAll();
}
$u2025y=per($pdo,$EXCL,'2025-01-01','2025-12-31');
$u26jja=per($pdo,$EXCL,'2026-06-01','2026-08-31');
$sep15_25=per($pdo,$EXCL,'2025-09-01','2025-09-15');
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202609'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
    if(empty($zona_sp)){ $st->bindValue(':p','202608'); $st->execute(); $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll(); foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); } }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'u2025y'=>$u2025y,'u26jja'=>$u26jja,'sep15_25'=>$sep15_25,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/prop_seg.json',$json);
echo "<pre>OK. prop_seg.json (".strlen($json)." bytes). u2025y=".count($u2025y)." u26jja=".count($u26jja)."\nYa puede volver a Claude.</pre>";
