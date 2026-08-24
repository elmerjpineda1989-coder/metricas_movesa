<?php
/**
 * Impacto promo descuento L.1000 en unidades SKG crédito.
 * Unidades crédito (CARDCODE LIKE 'SK%') y total por día y por tienda, Ago 1-22 2026.
 * Zona autoritativa SP. Excluye no-tienda. Escribe promo_skg.json
 * Correr: http://localhost/metricas/claude_promo_skg.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/promo_skg.json',$o); echo $o; exit; }
$rows=$pdo->query("
    SELECT CONVERT(VARCHAR(10),T0.DOCDATE,120) AS DIA, T0.SUC_CODE,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CRED,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-08-01' AND '2026-08-22' AND T0.CANAL IN ('CD','TELEVENTAS')
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
      AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
    GROUP BY CONVERT(VARCHAR(10),T0.DOCDATE,120), T0.SUC_CODE ORDER BY DIA")->fetchAll();
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'datos'=>$rows,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/promo_skg.json',$json);
$dias=array_values(array_unique(array_map(fn($r)=>$r['DIA'],$rows)));
echo "<pre>OK. promo_skg.json (".strlen($json)." bytes). dias: ".implode(', ',$dias)."\nYa puede volver a Claude.</pre>";
