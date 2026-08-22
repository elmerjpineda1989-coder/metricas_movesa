<?php
/**
 * Insumo Meta Semanal 17-22 Ago 2026 por zona NOL.
 *  A) sem25: unidades 2025 del 17 al 22 de agosto por tienda (base para +30%).
 *  B) acc:   acumulado agosto 1-16 por tienda, 2026 y 2025 (para el GAP negativo a recuperar).
 *  Zona autoritativa SP. Excluye no-tienda. Escribe meta_semana_1722.json
 *  Correr: http://localhost/metricas/claude_meta_semana_1722.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/meta_semana_1722.json',$o); echo $o; exit; }
function q($pdo,$sql){ return $pdo->query($sql)->fetchAll(); }
$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";

// A) 2025 semana 17-22 agosto por tienda
$sem25=q($pdo,"
    SELECT T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2025-08-17' AND '2025-08-22' AND {$EXCL}
    GROUP BY T0.SUC_CODE");

// B) acumulado 1-16 agosto por tienda, ambos anios
$acc=q($pdo,"
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE ((T0.DOCDATE BETWEEN '2025-08-01' AND '2025-08-16') OR (T0.DOCDATE BETWEEN '2026-08-01' AND '2026-08-16'))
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
file_put_contents(__DIR__.'/meta_semana_1722.json',$json);
echo "<pre>OK. meta_semana_1722.json (".strlen($json)." bytes). sem25=".count($sem25)." acc=".count($acc)."\nYa puede volver a Claude.</pre>";
