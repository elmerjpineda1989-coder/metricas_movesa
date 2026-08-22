<?php
/**
 * Script de extraccion — datos Junio 2026 (para presentacion Junio 2026).
 * Combina: totales, tiendas, zonas, marcas, modelos, tendencia, vendedores,
 * metas, y datos semanales por region (Ene-Jun) para comparativo Mayo vs Junio.
 * Escribe resultado a junio_data_output.json (legible por Claude).
 * Correr en el navegador: http://localhost/metricas/claude_junio_data.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
set_time_limit(300);

$host     = '192.168.1.3';
$db_name  = 'MOVESA';
$username = 'rjovel';
$password = 'Jovelo32';

try {
    $dsn = "sqlsrv:Server={$host},1433;Database={$db_name};TrustServerCertificate=1;LoginTimeout=15";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch (Exception $e) {
    $out = json_encode(['error' => $e->getMessage(), 'db_status' => 'failed'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents(__DIR__ . '/junio_data_output.json', $out);
    echo $out;
    exit;
}

function q($pdo, $sql, $params = []) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$jun26_ini = '2026-06-01';
$jun26_fin = '2026-06-30';
$jun25_ini = '2025-06-01';
$jun25_fin = '2025-06-30';

// 1. Totales
$totales_sql = "
    SELECT
        SUM(CONVERT(INT, T0.QUANTITY)) AS UNIDADES,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD_TOTAL,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS UNID_CONTADO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS UNID_CREDITO,
        SUM(T0.TOTAL_CONTADO_USD) AS USD_CONTADO,
        SUM(T0.TOTAL_CREDITO_USD) AS USD_CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
";
$tot26 = q($pdo, $totales_sql, [':ini'=>$jun26_ini, ':fin'=>$jun26_fin])[0];
$tot25 = q($pdo, $totales_sql, [':ini'=>$jun25_ini, ':fin'=>$jun25_fin])[0];

// 1b. Totales Mayo 2026 (para comparativo Mayo vs Junio en el mismo archivo)
$totMay26 = q($pdo, $totales_sql, [':ini'=>'2026-05-01', ':fin'=>'2026-05-31'])[0];

// 2. Por tienda
$tienda_sql = "
    SELECT
        T0.SUC_CODE,
        ISNULL(T7.WHSNAME,'CEDIS') AS TIENDA,
        ISNULL(T7.U_ZONA,'') AS ZONA,
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA, T0.REGION
    ORDER BY UNIDADES DESC
";
$tiendas26 = q($pdo, $tienda_sql, [':ini'=>$jun26_ini, ':fin'=>$jun26_fin]);
$tiendas25 = q($pdo, $tienda_sql, [':ini'=>$jun25_ini, ':fin'=>$jun25_fin]);
// Tiendas Mayo 2026 (para comparativo tienda Mayo vs Junio)
$tiendasMay26 = q($pdo, $tienda_sql, [':ini'=>'2026-05-01', ':fin'=>'2026-05-31']);

// 3. Por zona
$zona_sql = "
    SELECT
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'SIN ZONA') AS ZONA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY LTRIM(RTRIM(T7.U_ZONA))
    ORDER BY UNIDADES DESC
";
$zonas26 = q($pdo, $zona_sql, [':ini'=>$jun26_ini, ':fin'=>$jun26_fin]);
$zonas25 = q($pdo, $zona_sql, [':ini'=>$jun25_ini, ':fin'=>$jun25_fin]);
$zonasMay26 = q($pdo, $zona_sql, [':ini'=>'2026-05-01', ':fin'=>'2026-05-31']);

// 4. Por marca y segmento
$marca_sql = "
    SELECT
        T0.MARCA,
        T0.SEGMENTO,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY T0.MARCA, T0.SEGMENTO
    ORDER BY UNIDADES DESC
";
$marcas26 = q($pdo, $marca_sql, [':ini'=>$jun26_ini, ':fin'=>$jun26_fin]);
$marcas25 = q($pdo, $marca_sql, [':ini'=>$jun25_ini, ':fin'=>$jun25_fin]);

// 5. Top modelos
$modelo_sql = "
    SELECT TOP 20
        T0.MODELO, T0.MARCA, T0.SEGMENTO,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY T0.MODELO, T0.MARCA, T0.SEGMENTO
    ORDER BY UNIDADES DESC
";
$modelos26 = q($pdo, $modelo_sql, [':ini'=>$jun26_ini, ':fin'=>$jun26_fin]);
$modelos25 = q($pdo, $modelo_sql, [':ini'=>$jun25_ini, ':fin'=>$jun25_fin]);

// 6. Metas SP (planilla Junio 202606)
$metas26 = [];
try {
    $stmt = $pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $stmt->bindValue(':p', '202606');
    $stmt->execute();
    $metas26 = $stmt->fetchAll();
} catch (Exception $e) {
    $metas26 = ['sp_error' => $e->getMessage()];
}

// 7. Tendencia mensual 2026 (Ene-Jun)
$tend26 = q($pdo, "
    SELECT MONTH(T0.DOCDATE) AS MES,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY MONTH(T0.DOCDATE) ORDER BY MES
");

// 8. Tendencia mensual 2025 (Ene-Jun)
$tend25 = q($pdo, "
    SELECT MONTH(T0.DOCDATE) AS MES,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2025-01-01' AND '2025-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY MONTH(T0.DOCDATE) ORDER BY MES
");

// 9. Top vendedores Junio 2026
$vendedores26 = q($pdo, "
    SELECT TOP 15
        ISNULL(T4.NOMBRE, T0.VENDEDOR) AS NOMBRE,
        T0.SUC_CODE,
        ISNULL(T7.WHSNAME,'?') AS TIENDA,
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'') AS ZONA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..PT_VW_USUARIOS AS T4 ON T4.[USER]=T0.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode=T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.DOCDATE BETWEEN '2026-06-01' AND '2026-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY T0.VENDEDOR, T4.NOMBRE, T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA
    ORDER BY UNIDADES DESC
");

// 10. Mismas tiendas (Jun26 vs Jun25)
$suc_activas25 = array_column($tiendas25, 'SUC_CODE');
$mismas = array_values(array_filter($tiendas26, function($t) use ($suc_activas25) { return in_array($t['SUC_CODE'], $suc_activas25); }));
$nuevas  = array_values(array_filter($tiendas26, function($t) use ($suc_activas25) { return !in_array($t['SUC_CODE'], $suc_activas25); }));
$suc_mismas = array_column($mismas, 'SUC_CODE');

$mis_unid26  = array_sum(array_column($mismas, 'UNIDADES'));
$mis_cred26  = array_sum(array_column($mismas, 'CREDITO'));
$mis_cont26  = array_sum(array_column($mismas, 'CONTADO'));
$mis_unid25 = $mis_cred25 = $mis_cont25 = 0;
foreach ($tiendas25 as $t) {
    if (in_array($t['SUC_CODE'], $suc_mismas)) {
        $mis_unid25 += $t['UNIDADES'];
        $mis_cred25 += $t['CREDITO'];
        $mis_cont25 += $t['CONTADO'];
    }
}

// 11. SEMANAL por region (Ene-Jun 2026) — para comparativo Mayo vs Junio por tipo de venta
$semanal = q($pdo, "
    SELECT
        DATEPART(YEAR, T0.DOCDATE)                          AS ANIO,
        DATEPART(MONTH, T0.DOCDATE)                         AS MES,
        DATEPART(WEEK, T0.DOCDATE)                          AS SEMANA_ISO,
        CONVERT(VARCHAR(10), MIN(T0.DOCDATE), 120)          AS SEMANA_INI,
        CONVERT(VARCHAR(10), MAX(T0.DOCDATE), 120)          AS SEMANA_FIN,
        LTRIM(RTRIM(T0.REGION))                             AS REGION,
        SUM(CONVERT(INT, T0.QUANTITY))                      AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD)    AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY DATEPART(YEAR,T0.DOCDATE), DATEPART(MONTH,T0.DOCDATE), DATEPART(WEEK,T0.DOCDATE), LTRIM(RTRIM(T0.REGION))
    ORDER BY ANIO, SEMANA_ISO, REGION
");

// 11b. SEMANAL total CD (Ene-Jun 2026) — picos globales por tipo de venta
$semanal_total = q($pdo, "
    SELECT
        DATEPART(MONTH, T0.DOCDATE)                         AS MES,
        DATEPART(WEEK, T0.DOCDATE)                          AS SEMANA_ISO,
        CONVERT(VARCHAR(10), MIN(T0.DOCDATE), 120)          AS SEMANA_INI,
        CONVERT(VARCHAR(10), MAX(T0.DOCDATE), 120)          AS SEMANA_FIN,
        SUM(CONVERT(INT, T0.QUANTITY))                      AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY DATEPART(MONTH,T0.DOCDATE), DATEPART(WEEK,T0.DOCDATE)
    ORDER BY SEMANA_ISO
");

// 12. Totales por region y mes (Ene-Jun 2026)
$region_mes = q($pdo, "
    SELECT
        DATEPART(MONTH, T0.DOCDATE)                          AS MES,
        LTRIM(RTRIM(T0.REGION))                              AS REGION,
        SUM(CONVERT(INT, T0.QUANTITY))                       AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD)     AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY DATEPART(MONTH,T0.DOCDATE), LTRIM(RTRIM(T0.REGION))
    ORDER BY MES, REGION
");

// 13. Junio 2025 por region (para comparar YoY)
$jun25_region = q($pdo, "
    SELECT
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2025-06-01' AND '2025-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY LTRIM(RTRIM(T0.REGION))
");

// 14. Tiendas NOL/CSO Junio 2026 vs Junio 2025 (para plan y tiendas criticas)
$nol_tiendas_sql = "
    SELECT
        T0.SUC_CODE,
        ISNULL(T7.WHSNAME,'?') AS TIENDA,
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'') AS ZONA,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND MONTH(T0.DOCDATE)=6 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U_JUN26,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND MONTH(T0.DOCDATE)=6 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U_JUN25,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND MONTH(T0.DOCDATE)=6 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR_JUN26,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND MONTH(T0.DOCDATE)=6 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR_JUN25,
        SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND MONTH(T0.DOCDATE)=6 AND T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CT_JUN26
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE LTRIM(RTRIM(T0.REGION)) = 'NOL'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND T0.DOCDATE BETWEEN '2025-06-01' AND '2026-06-30'
    GROUP BY T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA
    ORDER BY (SUM(CASE WHEN YEAR(T0.DOCDATE)=2026 AND MONTH(T0.DOCDATE)=6 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END)
             - SUM(CASE WHEN YEAR(T0.DOCDATE)=2025 AND MONTH(T0.DOCDATE)=6 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END)) ASC
";
$nol_tiendas = q($pdo, $nol_tiendas_sql);
$cso_tiendas_sql = str_replace("= 'NOL'", "= 'CSO'", $nol_tiendas_sql);
$cso_tiendas = q($pdo, $cso_tiendas_sql);

// 15. Tiendas Mayo 2026 vs Junio 2026 por tipo de venta (comparativo mes a mes por tienda)
$tiendas_may_jun = q($pdo, "
    SELECT
        T0.SUC_CODE,
        ISNULL(T7.WHSNAME,'?') AS TIENDA,
        ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'') AS ZONA,
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CASE WHEN MONTH(T0.DOCDATE)=5 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U_MAY,
        SUM(CASE WHEN MONTH(T0.DOCDATE)=6 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS U_JUN,
        SUM(CASE WHEN MONTH(T0.DOCDATE)=5 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR_MAY,
        SUM(CASE WHEN MONTH(T0.DOCDATE)=6 AND T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CR_JUN,
        SUM(CASE WHEN MONTH(T0.DOCDATE)=5 AND T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CT_MAY,
        SUM(CASE WHEN MONTH(T0.DOCDATE)=6 AND T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CT_JUN
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.DOCDATE BETWEEN '2026-05-01' AND '2026-06-30'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA, T0.REGION
    ORDER BY (SUM(CASE WHEN MONTH(T0.DOCDATE)=6 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END)
             - SUM(CASE WHEN MONTH(T0.DOCDATE)=5 THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END)) DESC
");

$result = [
    'db_status'  => 'live',
    'generado'   => date('Y-m-d H:i:s'),
    'periodo'    => 'Junio 2026',
    'resumen'    => ['junio26' => $tot26, 'junio25' => $tot25, 'mayo26' => $totMay26],
    'mismas_tiendas' => [
        'tiendas'    => $mismas,
        'nuevas'     => $nuevas,
        'unidades_26'=> $mis_unid26, 'unidades_25'=> $mis_unid25,
        'credito_26' => $mis_cred26, 'credito_25' => $mis_cred25,
        'contado_26' => $mis_cont26, 'contado_25' => $mis_cont25,
    ],
    'tiendas_26'   => $tiendas26,
    'tiendas_25'   => $tiendas25,
    'tiendas_may26'=> $tiendasMay26,
    'zonas_26'     => $zonas26,
    'zonas_25'     => $zonas25,
    'zonas_may26'  => $zonasMay26,
    'marcas_26'    => $marcas26,
    'marcas_25'    => $marcas25,
    'modelos_26'   => $modelos26,
    'modelos_25'   => $modelos25,
    'tendencia_26' => $tend26,
    'tendencia_25' => $tend25,
    'vendedores_26'=> $vendedores26,
    'metas_26'     => $metas26,
    'semanal'      => $semanal,
    'semanal_total'=> $semanal_total,
    'region_mes'   => $region_mes,
    'jun25_region' => $jun25_region,
    'nol_tiendas'  => $nol_tiendas,
    'cso_tiendas'  => $cso_tiendas,
    'tiendas_may_jun' => $tiendas_may_jun,
];

$json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__ . '/junio_data_output.json', $json);
echo "<pre>OK. junio_data_output.json generado (" . strlen($json) . " bytes). db_status=" . $result['db_status'] . "\n";
echo "Junio 2026: " . ($tot26['UNIDADES'] ?? '?') . " unidades. Ya puede volver a Claude.</pre>";
