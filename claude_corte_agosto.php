<?php
/**
 * Resumen ejecutivo — corte al 05 de Agosto 2026 (acumulado 1-5).
 * Compara: 1-5 Ago 2026 vs 1-5 Ago 2025 (mismo mes año anterior) vs 1-5 Jul 2026 (mes anterior).
 * Totales, por region (NOL/CSO) y por tienda (zona autoritativa del SP).
 * Escribe corte_agosto_output.json
 * Correr: http://localhost/metricas/claude_corte_agosto.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/corte_agosto_output.json',$o); echo $o; exit; }
function q($pdo,$sql,$p=[]){ $s=$pdo->prepare($sql); $s->execute($p); return $s->fetchAll(); }

$periodos=[
  'ago26'=>['2026-08-01','2026-08-09'],
  'ago25'=>['2025-08-01','2025-08-09'],
  'ago25_17'=>['2025-08-01','2025-08-17'],
];
// Semana ISO 32 (proyección cierre): actual a la fecha vs semana año anterior y semana previa
$semanas=[
  'sem_td'   => ['2026-08-03','2026-08-06'], // lun-jue (transcurrido)
  'sem_yoy'  => ['2025-08-04','2025-08-09'], // ISO32 2025 completa (lun-sab)
  'sem_prev' => ['2026-07-27','2026-08-01'], // ISO31 2026 completa (lun-sab)
];

// Totales
$tot_sql="
    SELECT SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD_TOTAL,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
$region_sql="
    SELECT LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS') AND LTRIM(RTRIM(T0.REGION)) IN ('NOL','CSO')
    GROUP BY LTRIM(RTRIM(T0.REGION))";
$tienda_sql="
    SELECT T0.SUC_CODE, ISNULL(T7.WHSNAME,T0.SUC_CODE) AS TIENDA, ISNULL(T7.U_ZONA,'') AS ZONA_OWHS,
        LTRIM(RTRIM(T0.REGION)) AS REGION,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
    GROUP BY T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA, T0.REGION";

$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'corte'=>'01-05 de cada mes',
      'totales'=>[], 'region'=>[], 'tienda'=>[]];
foreach($periodos as $k=>$r){
    $out['totales'][$k]=q($pdo,$tot_sql,[':ini'=>$r[0],':fin'=>$r[1]])[0];
    $out['region'][$k]=q($pdo,$region_sql,[':ini'=>$r[0],':fin'=>$r[1]]);
    $out['tienda'][$k]=q($pdo,$tienda_sql,[':ini'=>$r[0],':fin'=>$r[1]]);
}

// Semana: total, region y diario (mismo filtro de exclusión)
$dia_sql="
    SELECT CONVERT(VARCHAR(10),T0.DOCDATE,120) AS DIA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
    GROUP BY CONVERT(VARCHAR(10),T0.DOCDATE,120) ORDER BY DIA";
$out['semana']=[]; $out['semana_region']=[]; $out['semana_dia']=[];
foreach($semanas as $k=>$r){
    $out['semana'][$k]=q($pdo,$tot_sql,[':ini'=>$r[0],':fin'=>$r[1]])[0];
    $out['semana_region'][$k]=q($pdo,$region_sql,[':ini'=>$r[0],':fin'=>$r[1]]);
    $out['semana_dia'][$k]=q($pdo,$dia_sql,[':ini'=>$r[0],':fin'=>$r[1]]);
}
$out['semana_info']=['iso'=>32,'rango'=>'2026-08-03 a 2026-08-08 (lun-sab)','dias_habiles_totales'=>6,'dias_transcurridos'=>4,'dias_faltan'=>2];

// Zona autoritativa del SP (planilla agosto 202608) para mapear SUC_CODE -> zona real
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rows=$st->fetchAll(); if(empty($rows)&&$st->nextRowset()) $rows=$st->fetchAll();
    foreach($rows as $rr){ if(!empty($rr['SUC_CODE'])&&!empty($rr['SUC_ZONA'])) $zona_sp[trim($rr['SUC_CODE'])]=trim($rr['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out['zona_sp']=$zona_sp;

$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/corte_agosto_output.json',$json);
$a=$out['totales']['ago26']['UNIDADES']??0;
$std=$out['semana']['sem_td']['UNIDADES']??0;
echo "<pre>OK. corte_agosto_output.json (".strlen($json)." bytes). db_status=".$out['db_status']."\n";
echo "1-6 Ago 2026: {$a} unidades. Semana (lun-jue): {$std} u. Ya puede volver a Claude.</pre>";
