<?php
/**
 * Insumo Meta Semanal 24-29 Ago 2026 por zona NOL.
 *  A) sem25:  unidades 2025 del 24 al 29 de agosto por tienda (base de crecimiento).
 *  B) acc:    acumulado agosto 1-22 por tienda, 2026 y 2025 (para el GAP por zona).
 *  Zona autoritativa SP. Excluye no-tienda. Escribe meta_semana_2429.json
 *  Correr: http://localhost/metricas/claude_meta_semana_2429.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/meta_semana_2429.json',$o); echo $o; exit; }
function q($pdo,$sql){ return $pdo->query($sql)->fetchAll(); }
$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";

$sem25=q($pdo,"
    SELECT T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2025-08-24' AND '2025-08-29' AND {$EXCL}
    GROUP BY T0.SUC_CODE");

$acc=q($pdo,"
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE ((T0.DOCDATE BETWEEN '2025-08-01' AND '2025-08-23') OR (T0.DOCDATE BETWEEN '2026-08-01' AND '2026-08-23'))
      AND {$EXCL}
    GROUP BY DATEPART(YEAR,T0.DOCDATE), T0.SUC_CODE");

$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }

$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'sem25'=>$sem25,'acc'=>$acc,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/meta_semana_2429.json',$json);
echo "<pre>OK. meta_semana_2429.json (".strlen($json)." bytes). sem25=".count($sem25)." acc=".count($acc)."\nYa puede volver a Claude.</pre>";
