<?php
/**
 * Venta por CATEGORIA (SEGMENTO) y MODELO, por mes 2026 (Ene-Ago) + Ago 2025 (YoY).
 * Canal CD/TELEVENTAS. Excluye no-tienda. Escribe modelos.json
 * Correr: http://localhost/metricas/claude_modelos.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/modelos.json',$o); echo $o; exit; }
$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
$rows=$pdo->query("
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, MONTH(T0.DOCDATE) AS MES,
        ISNULL(NULLIF(LTRIM(RTRIM(T0.SEGMENTO)),''),'(sin cat)') AS CATEGORIA,
        ISNULL(NULLIF(LTRIM(RTRIM(T0.MODELO)),''),'(sin modelo)') AS MODELO,
        ISNULL(T0.MARCA,'') AS MARCA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE ((T0.DOCDATE BETWEEN '2026-01-01' AND '2026-08-31') OR (T0.DOCDATE BETWEEN '2025-08-01' AND '2025-08-31'))
      AND {$EXCL}
    GROUP BY DATEPART(YEAR,T0.DOCDATE), MONTH(T0.DOCDATE), T0.SEGMENTO, T0.MODELO, T0.MARCA
    ORDER BY CATEGORIA, MODELO")->fetchAll();
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'rows'=>$rows];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/modelos.json',$json);
echo "<pre>OK. modelos.json (".strlen($json)." bytes). filas=".count($rows)."\nYa puede volver a Claude.</pre>";
