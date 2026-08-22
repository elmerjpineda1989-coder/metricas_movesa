<?php
/**
 * Semanas ISO de Agosto por tienda — 2025 (completo) vs 2026 (al 07).
 * Cubre semanas ISO que caen en agosto. Claude mapea SUC->zona SP.
 * Excluye no-tienda. Escribe agosto_iso_yoy.json
 * Correr: http://localhost/metricas/claude_agosto_iso_yoy.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=15",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/agosto_iso_yoy.json',$o); echo $o; exit; }
function q($pdo,$sql){ return $pdo->query($sql)->fetchAll(); }

// Rango que cubre semanas ISO 31-36 de cada año (agosto). 2025 completo; 2026 al 07-ago.
$WHERE="((T0.DOCDATE BETWEEN '2025-07-28' AND '2025-08-31') OR (T0.DOCDATE BETWEEN '2026-07-27' AND '2026-08-07'))
        AND T0.CANAL IN ('CD','TELEVENTAS')
        AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
        AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
$sem=q($pdo,"
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, DATEPART(ISO_WEEK,T0.DOCDATE) AS ISOW,
        CONVERT(VARCHAR(10),MIN(T0.DOCDATE),120) AS INI, CONVERT(VARCHAR(10),MAX(T0.DOCDATE),120) AS FIN,
        T0.SUC_CODE,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE {$WHERE}
    GROUP BY DATEPART(YEAR,T0.DOCDATE), DATEPART(ISO_WEEK,T0.DOCDATE), T0.SUC_CODE
    ORDER BY ANIO, ISOW");
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rows=$st->fetchAll(); if(empty($rows)&&$st->nextRowset()) $rows=$st->fetchAll();
    foreach($rows as $rr){ if(!empty($rr['SUC_CODE'])&&!empty($rr['SUC_ZONA'])) $zona_sp[trim($rr['SUC_CODE'])]=trim($rr['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'semanal'=>$sem,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/agosto_iso_yoy.json',$json);
echo "<pre>OK. agosto_iso_yoy.json (".strlen($json)." bytes). filas=".count($sem)."\nYa puede volver a Claude.</pre>";
