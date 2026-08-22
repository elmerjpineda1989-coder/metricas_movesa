<?php
/**
 * Semanal Junio 2025 vs Junio 2026 — Total CD + Región NOL + Región CSO.
 * Semanas alineadas por semana del mes: CEILING(DAY/7) => S1..S5
 *   S1=1-7, S2=8-14, S3=15-21, S4=22-28, S5=29-30
 * Escribe junio_semanal_yoy.json
 * Correr: http://localhost/metricas/claude_junio_semanal_yoy.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo = new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=15", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch (Exception $e) {
    $out = json_encode(['error'=>$e->getMessage(),'db_status'=>'failed']);
    file_put_contents(__DIR__.'/junio_semanal_yoy.json', $out); echo $out; exit;
}
function q($pdo,$sql,$p=[]){ $s=$pdo->prepare($sql); $s->execute($p); return $s->fetchAll(); }

// Semanal TOTAL CD por año (semana del mes)
$total_sql = "
    SELECT
        YEAR(T0.DOCDATE) AS ANIO,
        CEILING(DAY(T0.DOCDATE)/7.0) AS SEM,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE ((T0.DOCDATE BETWEEN '2025-06-01' AND '2025-06-30') OR (T0.DOCDATE BETWEEN '2026-06-01' AND '2026-06-30'))
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY YEAR(T0.DOCDATE), CEILING(DAY(T0.DOCDATE)/7.0)
    ORDER BY ANIO, SEM
";
$total = q($pdo, $total_sql);

// Semanal por REGION (NOL/CSO) por año (semana del mes)
$region_sql = "
    SELECT
        YEAR(T0.DOCDATE) AS ANIO,
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        CEILING(DAY(T0.DOCDATE)/7.0) AS SEM,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE ((T0.DOCDATE BETWEEN '2025-06-01' AND '2025-06-30') OR (T0.DOCDATE BETWEEN '2026-06-01' AND '2026-06-30'))
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY YEAR(T0.DOCDATE), LTRIM(RTRIM(T0.REGION)), CEILING(DAY(T0.DOCDATE)/7.0)
    ORDER BY ANIO, REGION, SEM
";
$region = q($pdo, $region_sql);

$result = [
    'db_status'=>'live', 'generado'=>date('Y-m-d H:i:s'),
    'nota_semanas'=>'S1=1-7, S2=8-14, S3=15-21, S4=22-28, S5=29-30 (por dia del mes)',
    'total'=>$total, 'region'=>$region,
];
$json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/junio_semanal_yoy.json', $json);
echo "<pre>OK. junio_semanal_yoy.json generado (".strlen($json)." bytes). db_status=".$result['db_status']."\nYa puede volver a Claude.</pre>";
