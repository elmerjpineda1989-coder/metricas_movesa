<?php
/**
 * Insumos Propuesta Comercial Septiembre 2026 (GG).
 *  A) meta15: por SUC_CODE, unidades 1-15 sep 2025 y 1-15 sep 2026 (base meta +10%).
 *  B) sep2025full: por SUC_CODE, unidades 1-30 sep 2025 (contexto).
 *  C) modelos: MG150/SX1/CR5 por MES/ANIO/SUC_CODE: und, credito, usd (2025-01 a 2026-09-15).
 *  D) seg: por SEGMENTO y ANIO, unidades (sizing categorias) + segmento de los 3 modelos.
 *  Canal CD/TELEVENTAS. Excluye no-tienda. Zona SP. Escribe prop_sept.json
 *  Correr: http://localhost/metricas/claude_prop_sept.php
 */
error_reporting(E_ALL); ini_set('display_errors',0); set_time_limit(600);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/prop_sept.json',$o); echo $o; exit; }
$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";

function per($pdo,$EXCL,$ini,$fin){
  return $pdo->query("SELECT T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '$ini' AND '$fin' AND {$EXCL}
    GROUP BY T0.SUC_CODE")->fetchAll();
}
$meta15_2025=per($pdo,$EXCL,'2025-09-01','2025-09-15');
$meta15_2026=per($pdo,$EXCL,'2026-09-01','2026-09-15');
$sep2025full=per($pdo,$EXCL,'2025-09-01','2025-09-30');

$MG="CASE WHEN UPPER(T0.MODELO) LIKE 'MG150%' THEN 'MG150'
         WHEN UPPER(T0.MODELO) LIKE 'SX1%'   THEN 'SX1'
         WHEN UPPER(T0.MODELO) LIKE 'CR5%'   THEN 'CR5' END";
$modelos=$pdo->query("
  SELECT {$MG} AS MG, DATEPART(YEAR,T0.DOCDATE) AS ANIO, MONTH(T0.DOCDATE) AS MES, T0.SUC_CODE,
     ISNULL(T0.SEGMENTO,'') AS SEGMENTO, ISNULL(T0.MARCA,'') AS MARCA,
     SUM(CONVERT(INT,T0.QUANTITY)) AS UND,
     SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CRED,
     SUM(T0.TOTAL_CONTADO_USD+T0.TOTAL_CREDITO_USD) AS USD
  FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
  WHERE T0.DOCDATE BETWEEN '2025-01-01' AND '2026-09-15' AND {$EXCL}
    AND (UPPER(T0.MODELO) LIKE 'MG150%' OR UPPER(T0.MODELO) LIKE 'SX1%' OR UPPER(T0.MODELO) LIKE 'CR5%')
  GROUP BY {$MG}, DATEPART(YEAR,T0.DOCDATE), MONTH(T0.DOCDATE), T0.SUC_CODE, T0.SEGMENTO, T0.MARCA")->fetchAll();

$seg=$pdo->query("
  SELECT ISNULL(NULLIF(LTRIM(RTRIM(T0.SEGMENTO)),''),'(s/cat)') AS SEGMENTO, DATEPART(YEAR,T0.DOCDATE) AS ANIO,
     SUM(CONVERT(INT,T0.QUANTITY)) AS UND
  FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
  WHERE ((T0.DOCDATE BETWEEN '2025-01-01' AND '2025-12-31') OR (T0.DOCDATE BETWEEN '2026-01-01' AND '2026-08-31'))
    AND {$EXCL}
  GROUP BY T0.SEGMENTO, DATEPART(YEAR,T0.DOCDATE)")->fetchAll();

$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202609'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
    if(empty($zona_sp)){ // fallback planilla agosto
        $st->bindValue(':p','202608'); $st->execute(); $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
        foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
    }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }

$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),
  'meta15_2025'=>$meta15_2025,'meta15_2026'=>$meta15_2026,'sep2025full'=>$sep2025full,
  'modelos'=>$modelos,'seg'=>$seg,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/prop_sept.json',$json);
echo "<pre>OK. prop_sept.json (".strlen($json)." bytes). meta15_25=".count($meta15_2025)." modelos=".count($modelos)." seg=".count($seg)."\nYa puede volver a Claude.</pre>";
