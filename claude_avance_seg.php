<?php
/**
 * Avance Sept 1-4 2026 por DIA x SUC_CODE x SEGMENTO (Todoterreno/Sport/Trabajo). Canal CD/TELEVENTAS.
 * Zona SP (202609). Escribe avance_seg.json · Correr: http://localhost/metricas/claude_avance_seg.php
 */
error_reporting(E_ALL); ini_set('display_errors',0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/avance_seg.json',$o); echo $o; exit; }
$EXCL="T0.CANAL IN ('CD','TELEVENTAS')
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
       AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')";
// Rango dinamico: del 1 del mes actual hasta AYER (corte). Editable con ?ini=&fin= si se desea.
$INI = isset($_GET['ini']) ? $_GET['ini'] : date('Y-m-01');
$FIN = isset($_GET['fin']) ? $_GET['fin'] : date('Y-m-d', strtotime('yesterday'));
$rows=$pdo->query("
  SELECT DAY(T0.DOCDATE) AS DIA, T0.SUC_CODE,
     LTRIM(RTRIM(T0.VENDEDOR)) AS VENDEDOR,
     UPPER(LTRIM(RTRIM(T0.MODELO))) AS MODELO,
     SUM(CONVERT(INT,T0.QUANTITY)) AS UND
  FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
  WHERE T0.DOCDATE BETWEEN '{$INI}' AND '{$FIN}' AND {$EXCL}
  GROUP BY DAY(T0.DOCDATE), T0.SUC_CODE, LTRIM(RTRIM(T0.VENDEDOR)), UPPER(LTRIM(RTRIM(T0.MODELO)))")->fetchAll();
// venta TOTAL (todos los segmentos) 1-4 sep por DIA x SUC_CODE (para total diario + participacion)
$tot=$pdo->query("
  SELECT DAY(T0.DOCDATE) AS DIA, T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS UND
  FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
  WHERE T0.DOCDATE BETWEEN '{$INI}' AND '{$FIN}' AND {$EXCL}
  GROUP BY DAY(T0.DOCDATE), T0.SUC_CODE")->fetchAll();
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202609'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
    if(empty($zona_sp)){ $st->bindValue(':p','202608'); $st->execute(); $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll(); foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); } }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'rows'=>$rows,'tot'=>$tot,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/avance_seg.json',$json);
echo "<pre>OK. avance_seg.json (".strlen($json)." bytes). filas=".count($rows)."\nYa puede volver a Claude.</pre>";
