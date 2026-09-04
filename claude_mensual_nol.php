<?php
/**
 * Mensual por tienda — Ene-Jul (completo) + Agosto 1-31, 2025 y 2026.
 * Claude mapea SUC->zona SP y arma matriz mes a mes por zona y tienda.
 * Excluye no-tienda. Escribe mensual_nol.json
 * Correr: http://localhost/metricas/claude_mensual_nol.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/mensual_nol.json',$o); echo $o; exit; }
function q($pdo,$sql){ return $pdo->query($sql)->fetchAll(); }

$WHERE="((T0.DOCDATE BETWEEN '2025-01-01' AND '2025-08-31') OR (T0.DOCDATE BETWEEN '2026-01-01' AND '2026-08-31'))
        AND T0.CANAL IN ('CD','TELEVENTAS')
        AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
        AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
$rows=q($pdo,"
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, MONTH(T0.DOCDATE) AS MES, T0.SUC_CODE,
        ISNULL(T7.WHSNAME,T0.SUC_CODE) AS TIENDA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode=T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE {$WHERE}
    GROUP BY DATEPART(YEAR,T0.DOCDATE), MONTH(T0.DOCDATE), T0.SUC_CODE, T7.WHSNAME
    ORDER BY ANIO, MES");
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'nota'=>'MES 8 = Agosto 1-31; meses 1-7 completos','datos'=>$rows,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/mensual_nol.json',$json);
echo "<pre>OK. mensual_nol.json (".strlen($json)." bytes). filas=".count($rows)."\nYa puede volver a Claude.</pre>";
