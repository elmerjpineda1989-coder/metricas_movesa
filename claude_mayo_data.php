<?php
/**
 * Script temporal — extracción datos Mayo 2026.
 * Escribe resultado a mayo_data_output.json (legible por Claude).
 * Eliminar después de usar.
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);

$host     = '192.168.1.3';
$db_name  = 'MOVESA';
$username = 'rjovel';
$password = 'Jovelo32';

try {
    $dsn = "sqlsrv:Server={$host};Database={$db_name};TrustServerCertificate=1";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch (Exception $e) {
    $out = json_encode(['error' => $e->getMessage(), 'db_status' => 'failed'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents(__DIR__ . '/mayo_data_output.json', $out);
    echo $out;
    exit;
}

function q($pdo, $sql, $params = []) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$mayo26_ini = '2026-05-01';
$mayo26_fin = '2026-05-31';
$mayo25_ini = '2025-05-01';
$mayo25_fin = '2025-05-31';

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
$tot26 = q($pdo, $totales_sql, [':ini'=>$mayo26_ini, ':fin'=>$mayo26_fin])[0];
$tot25 = q($pdo, $totales_sql, [':ini'=>$mayo25_ini, ':fin'=>$mayo25_fin])[0];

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
$tiendas26 = q($pdo, $tienda_sql, [':ini'=>$mayo26_ini, ':fin'=>$mayo26_fin]);
$tiendas25 = q($pdo, $tienda_sql, [':ini'=>$mayo25_ini, ':fin'=>$mayo25_fin]);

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
$zonas26 = q($pdo, $zona_sql, [':ini'=>$mayo26_ini, ':fin'=>$mayo26_fin]);
$zonas25 = q($pdo, $zona_sql, [':ini'=>$mayo25_ini, ':fin'=>$mayo25_fin]);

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
$marcas26 = q($pdo, $marca_sql, [':ini'=>$mayo26_ini, ':fin'=>$mayo26_fin]);
$marcas25 = q($pdo, $marca_sql, [':ini'=>$mayo25_ini, ':fin'=>$mayo25_fin]);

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
$modelos26 = q($pdo, $modelo_sql, [':ini'=>$mayo26_ini, ':fin'=>$mayo26_fin]);
$modelos25 = q($pdo, $modelo_sql, [':ini'=>$mayo25_ini, ':fin'=>$mayo25_fin]);

// 6. Metas SP
$metas26 = [];
try {
    $stmt = $pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $stmt->bindValue(':p', '202605');
    $stmt->execute();
    $metas26 = $stmt->fetchAll();
} catch (Exception $e) {
    $metas26 = ['sp_error' => $e->getMessage()];
}

// 7. Tendencia mensual 2026 (Ene-May)
$tend26 = q($pdo, "
    SELECT MONTH(T0.DOCDATE) AS MES,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY MONTH(T0.DOCDATE) ORDER BY MES
");

// 8. Tendencia mensual 2025 (Ene-May)
$tend25 = q($pdo, "
    SELECT MONTH(T0.DOCDATE) AS MES,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2025-01-01' AND '2025-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY MONTH(T0.DOCDATE) ORDER BY MES
");

// 9. Top vendedores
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
    WHERE T0.DOCDATE BETWEEN '2026-05-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY T0.VENDEDOR, T4.NOMBRE, T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA
    ORDER BY UNIDADES DESC
");

// 10. Mismas tiendas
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

$result = [
    'db_status'  => 'live',
    'generado'   => date('Y-m-d H:i:s'),
    'resumen'    => ['mayo26' => $tot26, 'mayo25' => $tot25],
    'mismas_tiendas' => [
        'tiendas'    => $mismas,
        'nuevas'     => $nuevas,
        'unidades_26'=> $mis_unid26, 'unidades_25'=> $mis_unid25,
        'credito_26' => $mis_cred26, 'credito_25' => $mis_cred25,
        'contado_26' => $mis_cont26, 'contado_25' => $mis_cont25,
    ],
    'tiendas_26' => $tiendas26,
    'tiendas_25' => $tiendas25,
    'zonas_26'   => $zonas26,
    'zonas_25'   => $zonas25,
    'marcas_26'  => $marcas26,
    'marcas_25'  => $marcas25,
    'modelos_26' => $modelos26,
    'modelos_25' => $modelos25,
    'tendencia_26'  => $tend26,
    'tendencia_25'  => $tend25,
    'vendedores_26' => $vendedores26,
    'metas_26'   => $metas26,
];

$json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__ . '/mayo_data_output.json', $json);
echo $json;
