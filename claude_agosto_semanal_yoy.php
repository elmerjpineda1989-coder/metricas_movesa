<?php
/**
 * Semanas de Agosto (semana del mes) por tienda — Ago 2025 (completo) vs Ago 2026 (a la fecha).
 * S1=1-7 S2=8-14 S3=15-21 S4=22-28 S5=29-31. Claude mapea SUC->zona SP.
 * Excluye no-tienda. Escribe agosto_semanal_yoy.json
 * Correr: http://localhost/metricas/claude_agosto_semanal_yoy.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=15",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/agosto_semanal_yoy.json',$o); echo $o; exit; }
function q($pdo,$sql){ return $pdo->query($sql)->fetchAll(); }

$WHERE="((T0.DOCDATE BETWEEN '2025-08-01' AND '2025-08-31') OR (T0.DOCDATE BETWEEN '2026-08-01' AND '2026-08-07'))
        AND T0.CANAL IN ('CD','TELEVENTAS')
        AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
        AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
$sem=q($pdo,"
    SELECT YEAR(T0.DOCDATE) AS ANIO, CEILING(DAY(T0.DOCDATE)/7.0) AS SEM, T0.SUC_CODE,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE {$WHERE}
    GROUP BY YEAR(T0.DOCDATE), CEILING(DAY(T0.DOCDATE)/7.0), T0.SUC_CODE
    ORDER BY ANIO, SEM");
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rows=$st->fetchAll(); if(empty($rows)&&$st->nextRowset()) $rows=$st->fetchAll();
    foreach($rows as $rr){ if(!empty($rr['SUC_CODE'])&&!empty($rr['SUC_ZONA'])) $zona_sp[trim($rr['SUC_CODE'])]=trim($rr['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'nota'=>'S1=1-7 S2=8-14 S3=15-21 S4=22-28 S5=29-31; 2026 solo S1 (al 07)','semanal'=>$sem,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/agosto_semanal_yoy.json',$json);
echo "<pre>OK. agosto_semanal_yoy.json (".strlen($json)." bytes). filas=".count($sem)."\nYa puede volver a Claude.</pre>";
