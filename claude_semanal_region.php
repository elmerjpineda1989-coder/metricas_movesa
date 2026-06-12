<?php
/**
 * Datos semanales por región Ene-May 2026 — para presentación Mayo 2026.
 * Escribe resultado a semanal_region_output.json
 */
error_reporting(E_ALL); ini_set('display_errors', 0);

$host='192.168.1.3,1433'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo = new PDO("sqlsrv:Server=$host;Database=$db;TrustServerCertificate=1;LoginTimeout=15", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch (Exception $e) {
    $out = json_encode(['error'=>$e->getMessage()]);
    file_put_contents(__DIR__.'/semanal_region_output.json', $out);
    echo $out; exit;
}

function q($pdo, $sql, $p=[]) {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll();
}

// Semanas Ene-May 2026
$semanas_sql = "
    SELECT
        DATEPART(YEAR, T0.DOCDATE)                          AS ANIO,
        DATEPART(MONTH, T0.DOCDATE)                         AS MES,
        DATEPART(WEEK, T0.DOCDATE)                          AS SEMANA_ISO,
        CONVERT(VARCHAR(10), MIN(T0.DOCDATE), 120)          AS SEMANA_INI,
        LTRIM(RTRIM(T0.REGION))                             AS REGION,
        SUM(CONVERT(INT, T0.QUANTITY))                      AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD)    AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY DATEPART(YEAR,T0.DOCDATE), DATEPART(MONTH,T0.DOCDATE), DATEPART(WEEK,T0.DOCDATE), LTRIM(RTRIM(T0.REGION))
    ORDER BY ANIO, SEMANA_ISO, REGION
";
$semanal = q($pdo, $semanas_sql);

// Totales por región y mes (para resumen ejecutivo)
$region_mes_sql = "
    SELECT
        DATEPART(MONTH, T0.DOCDATE)                          AS MES,
        LTRIM(RTRIM(T0.REGION))                              AS REGION,
        SUM(CONVERT(INT, T0.QUANTITY))                       AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD)     AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY DATEPART(MONTH,T0.DOCDATE), LTRIM(RTRIM(T0.REGION))
    ORDER BY MES, REGION
";
$region_mes = q($pdo, $region_mes_sql);

// Mayo 2025 por región para comparar
$may25_region_sql = "
    SELECT
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2025-05-01' AND '2025-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY LTRIM(RTRIM(T0.REGION))
";
$may25_region = q($pdo, $may25_region_sql);

// Top tiendas NOL decrecimiento Mayo 2026 vs 2025
$nol_tiendas_sql = "
    SELECT
        T0.SUC_CODE,
        ISNULL(T7.WHSNAME,'?') AS TIENDA,
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'') AS ZONA,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND MONTH(T0.DOCDATE)=5 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U_MAY26,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND MONTH(T0.DOCDATE)=5 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U_MAY25,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND MONTH(T0.DOCDATE)=5 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR_MAY26,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND MONTH(T0.DOCDATE)=5 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR_MAY25
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE LTRIM(RTRIM(T0.REGION)) = 'NOL'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND T0.DOCDATE BETWEEN '2025-05-01' AND '2026-05-31'
    GROUP BY T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA
    HAVING SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND MONTH(T0.DOCDATE)=5 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) > 0
    ORDER BY (SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND MONTH(T0.DOCDATE)=5 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END)
             - SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND MONTH(T0.DOCDATE)=5 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END)) ASC
";
$nol_tiendas = q($pdo, $nol_tiendas_sql);

// CSO tiendas mayo 26 vs 25
$cso_tiendas_sql = str_replace("= 'NOL'", "= 'CSO'", $nol_tiendas_sql);
$cso_tiendas = q($pdo, $cso_tiendas_sql);

$result = [
    'db_status'    => 'live',
    'generado'     => date('Y-m-d H:i:s'),
    'semanal'      => $semanal,
    'region_mes'   => $region_mes,
    'may25_region' => $may25_region,
    'nol_tiendas'  => $nol_tiendas,
    'cso_tiendas'  => $cso_tiendas,
];

$json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/semanal_region_output.json', $json);
echo $json;
