<?php
/**
 * Semanal por ZONA y por TIENDA — Junio 2025 vs Junio 2026.
 * Semana del mes: CEILING(DAY/7) => S1..S5 (S1=1-7 ... S5=29-30).
 * Zona autoritativa = OWHS.U_ZONA (igual que las diapositivas por zona).
 * Escribe zona_tienda_semanal.json
 * Correr: http://localhost/metricas/claude_zona_tienda_semanal.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=15",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/zona_tienda_semanal.json',$o); echo $o; exit; }
function q($pdo,$sql){ return $pdo->query($sql)->fetchAll(); }

$WHERE = "((T0.DOCDATE BETWEEN '2025-06-01' AND '2025-06-30') OR (T0.DOCDATE BETWEEN '2026-06-01' AND '2026-06-30'))
          AND T0.CANAL IN ('CD','TELEVENTAS')";

// ── Semanal por ZONA (U_ZONA) ──
$zona = q($pdo, "
    SELECT
        YEAR(T0.DOCDATE) AS ANIO,
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'SIN ZONA') AS ZONA,
        CEILING(DAY(T0.DOCDATE)/7.0) AS SEM,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE {$WHERE}
    GROUP BY YEAR(T0.DOCDATE), LTRIM(RTRIM(T7.U_ZONA)), CEILING(DAY(T0.DOCDATE)/7.0)
    ORDER BY ANIO, ZONA, SEM
");

// ── Semanal por TIENDA ──
$tienda = q($pdo, "
    SELECT
        YEAR(T0.DOCDATE) AS ANIO,
        T0.SUC_CODE,
        ISNULL(T7.WHSNAME, T0.SUC_CODE) AS TIENDA,
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'SIN ZONA') AS ZONA,
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        CEILING(DAY(T0.DOCDATE)/7.0) AS SEM,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE {$WHERE}
    GROUP BY YEAR(T0.DOCDATE), T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA, T0.REGION, CEILING(DAY(T0.DOCDATE)/7.0)
    ORDER BY ANIO, ZONA, SUC_CODE, SEM
");

// ── Totales mensuales por TIENDA (unidades + credito) ambos años ──
$tienda_mes = q($pdo, "
    SELECT
        T0.SUC_CODE,
        ISNULL(T7.WHSNAME, T0.SUC_CODE) AS TIENDA,
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'SIN ZONA') AS ZONA,
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U26,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U25,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR26,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR25
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE {$WHERE}
    GROUP BY T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA, T0.REGION
    ORDER BY U26 DESC
");

$result=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),
    'nota'=>'Semanas por dia del mes: S1=1-7 S2=8-14 S3=15-21 S4=22-28 S5=29-30; ZONA=OWHS.U_ZONA',
    'zona_semanal'=>$zona, 'tienda_semanal'=>$tienda, 'tienda_mes'=>$tienda_mes];
$json=json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/zona_tienda_semanal.json',$json);
echo "<pre>OK. zona_tienda_semanal.json (".strlen($json)." bytes). db_status=".$result['db_status']."\n";
echo "Filas: zona=".count($zona)." tienda_sem=".count($tienda)." tienda_mes=".count($tienda_mes)."\nYa puede volver a Claude.</pre>";
