<?php
/**
 * Insumo presentación Resultados Agosto 2026.
 *  A) modelo_dia: MODELO, MARCA, DIA, UND, CRED (crédito SK) — Agosto 2026 (para promos HERO/POWERBUDS y mix).
 *  B) periodos: por SUC_CODE, UND/CRED/CONT/USD para Ago2026, Ago2025, Jul2026 (KPIs, región, mix).
 *  Canal CD/TELEVENTAS. Excluye no-tienda. Zona SP. Escribe agosto_pres.json
 *  Correr: http://localhost/metricas/claude_agosto_pres.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(600);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/agosto_pres.json',$o); echo $o; exit; }
$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
$modelo_dia=$pdo->query("
    SELECT ISNULL(NULLIF(LTRIM(RTRIM(T0.MODELO)),''),'(s/m)') AS MODELO, ISNULL(T0.MARCA,'') AS MARCA,
        CONVERT(VARCHAR(10),T0.DOCDATE,120) AS DIA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UND,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CRED
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-08-01' AND '2026-08-31' AND {$EXCL}
    GROUP BY T0.MODELO, T0.MARCA, CONVERT(VARCHAR(10),T0.DOCDATE,120)")->fetchAll();
function per($pdo,$EXCL,$ini,$fin,$lbl){
    return $pdo->query("
      SELECT '$lbl' AS PERIODO, T0.SUC_CODE,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UND,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CRED,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONT,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD) AS USD
      FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
      WHERE T0.DOCDATE BETWEEN '$ini' AND '$fin' AND {$EXCL}
      GROUP BY T0.SUC_CODE")->fetchAll();
}
$periodos=array_merge(
  per($pdo,$EXCL,'2026-08-01','2026-08-31','AGO26'),
  per($pdo,$EXCL,'2025-08-01','2025-08-31','AGO25'),
  per($pdo,$EXCL,'2026-07-01','2026-07-31','JUL26'));
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'modelo_dia'=>$modelo_dia,'periodos'=>$periodos,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/agosto_pres.json',$json);
echo "<pre>OK. agosto_pres.json (".strlen($json)." bytes). modelo_dia=".count($modelo_dia)." periodos=".count($periodos)."\nYa puede volver a Claude.</pre>";
