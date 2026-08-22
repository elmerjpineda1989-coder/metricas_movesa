<?php
/**
 * Impacto Promo SKG 10% prima — HERO ECO DELUXE (16–31 Julio 2026).
 * Antes (1-15) vs Durante (16-31), por tipo de venta; diario; semanal; mensual; YoY.
 * Escribe promo_ecodeluxe_output.json
 * Correr: http://localhost/metricas/claude_promo_ecodeluxe.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=15",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/promo_ecodeluxe_output.json',$o); echo $o; exit; }
function q($pdo,$sql,$p=[]){ $s=$pdo->prepare($sql); $s->execute($p); return $s->fetchAll(); }

// filtro del modelo
$MOD = "UPPER(T0.MODELO) LIKE '%ECO DELUXE%'";

// 1. Split antes (1-15) vs durante promo (16-31) Julio 2026
$split=q($pdo,"
    SELECT
        CASE WHEN DAY(T0.DOCDATE) <= 15 THEN 'PRE (1-15)' ELSE 'PROMO (16-31)' END AS PERIODO,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-07-01' AND '2026-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND {$MOD}
    GROUP BY CASE WHEN DAY(T0.DOCDATE) <= 15 THEN 'PRE (1-15)' ELSE 'PROMO (16-31)' END");

// 2. Diario Julio 2026 (para ver el arranque tras el 16)
$diario=q($pdo,"
    SELECT CONVERT(VARCHAR(10),T0.DOCDATE,120) AS DIA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-07-01' AND '2026-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND {$MOD}
    GROUP BY CONVERT(VARCHAR(10),T0.DOCDATE,120) ORDER BY DIA");

// 3. Semanal (semana del mes) Julio 2026
$semanal=q($pdo,"
    SELECT CEILING(DAY(T0.DOCDATE)/7.0) AS SEM,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-07-01' AND '2026-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND {$MOD}
    GROUP BY CEILING(DAY(T0.DOCDATE)/7.0) ORDER BY SEM");

// 4. Mensual Ene-Jul 2026 (baseline del modelo)
$mensual=q($pdo,"
    SELECT MONTH(T0.DOCDATE) AS MES,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND {$MOD}
    GROUP BY MONTH(T0.DOCDATE) ORDER BY MES");

// 5. Julio 2025 mismo periodo (YoY) y split
$jul25=q($pdo,"
    SELECT CASE WHEN DAY(T0.DOCDATE) <= 15 THEN 'PRE' ELSE 'POST' END AS PERIODO,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2025-07-01' AND '2025-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND {$MOD}
    GROUP BY CASE WHEN DAY(T0.DOCDATE) <= 15 THEN 'PRE' ELSE 'POST' END");

// 6. Por zona/region durante la promo (16-31)
$zona_promo=q($pdo,"
    SELECT ISNULL(LTRIM(RTRIM(T7.U_ZONA)),'SIN ZONA') AS ZONA, LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode=T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.DOCDATE BETWEEN '2026-07-16' AND '2026-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND {$MOD}
    GROUP BY LTRIM(RTRIM(T7.U_ZONA)), LTRIM(RTRIM(T0.REGION)) ORDER BY UNIDADES DESC");

// 7. Top tiendas durante la promo (16-31)
$tiendas_promo=q($pdo,"
    SELECT ISNULL(T7.WHSNAME,T0.SUC_CODE) AS TIENDA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode=T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.DOCDATE BETWEEN '2026-07-16' AND '2026-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND {$MOD}
    GROUP BY T7.WHSNAME, T0.SUC_CODE ORDER BY UNIDADES DESC");

// 8. Total mercado ECO DELUXE 2026 acumulado y participacion en HERO
$hero_jul=q($pdo,"
    SELECT SUM(CONVERT(INT,T0.QUANTITY)) AS HERO_JUL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-07-01' AND '2026-07-31' AND T0.CANAL IN ('CD','TELEVENTAS') AND UPPER(T0.MARCA)='HERO'")[0];

$result=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'modelo'=>'HERO ECO DELUXE',
    'promo'=>'SKG 10% prima · 16-31 Julio 2026',
    'split26'=>$split,'diario'=>$diario,'semanal'=>$semanal,'mensual'=>$mensual,
    'jul25'=>$jul25,'zona_promo'=>$zona_promo,'tiendas_promo'=>$tiendas_promo,'hero_jul'=>$hero_jul];
$json=json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/promo_ecodeluxe_output.json',$json);
$tot=array_sum(array_map(fn($r)=>(int)$r['UNIDADES'],$split));
echo "<pre>OK. promo_ecodeluxe_output.json (".strlen($json)." bytes). db_status=".$result['db_status']."\n";
echo "ECO DELUXE Julio 2026 total: {$tot} u. Ya puede volver a Claude.</pre>";
