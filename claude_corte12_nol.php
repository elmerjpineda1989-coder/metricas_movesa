<?php
/**
 * Corte NOL al 12 de Agosto 2026 — insumo para actualizar el Resumen Ejecutivo.
 *  A) store: Ago 1-12 (2026 y 2025) por tienda — unidades + credito
 *  B) sem:   semanal ISO (DATEPART WEEK) todo el anio hasta 12-Ago, ambos anios, por tienda
 *  Zona autoritativa del SP. Excluye no-tienda. Escribe corte12_nol.json
 *  Correr: http://localhost/metricas/claude_corte12_nol.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/corte12_nol.json',$o); echo $o; exit; }
function q($pdo,$sql){ return $pdo->query($sql)->fetchAll(); }

$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";

// A) Ago 1-12 por tienda (ambos anios)
$store=q($pdo,"
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, T0.SUC_CODE,
        ISNULL(T7.WHSNAME,T0.SUC_CODE) AS TIENDA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UND,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CRED
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode=T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE ((T0.DOCDATE BETWEEN '2025-08-01' AND '2025-08-12') OR (T0.DOCDATE BETWEEN '2026-08-01' AND '2026-08-12'))
      AND {$EXCL}
    GROUP BY DATEPART(YEAR,T0.DOCDATE), T0.SUC_CODE, T7.WHSNAME");

// B) Semanal por tienda (ambos anios) hasta 12-Ago
$sem=q($pdo,"
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, DATEPART(WEEK,T0.DOCDATE) AS SEM, T0.SUC_CODE,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE ((T0.DOCDATE BETWEEN '2025-01-01' AND '2025-08-12') OR (T0.DOCDATE BETWEEN '2026-01-01' AND '2026-08-12'))
      AND {$EXCL}
    GROUP BY DATEPART(YEAR,T0.DOCDATE), DATEPART(WEEK,T0.DOCDATE), T0.SUC_CODE
    ORDER BY ANIO, SEM");

$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }

$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'corte'=>'Ago 1-12','store'=>$store,'sem'=>$sem,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/corte12_nol.json',$json);
echo "<pre>OK. corte12_nol.json (".strlen($json)." bytes). store=".count($store)." sem=".count($sem)." SP=".count($zona_sp)."\nYa puede volver a Claude.</pre>";
