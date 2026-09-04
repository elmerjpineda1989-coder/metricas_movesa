<?php
/**
 * Metas por tienda (unidades) desde SP KPI X TIENDA, planilla 202608.
 * Devuelve SUC_CODE, SUC_ZONA, SUC_DESCRIPCION, META_UNIDADES para todas las tiendas.
 * Escribe nol_metas.json · Correr: http://localhost/metricas/claude_nol_metas.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/nol_metas.json',$o); echo $o; exit; }
$excl=['ADMON','SUC00','CORPORATIVO','CEDIS'];
$rows=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){
        $s=strtoupper(trim($x['SUC_CODE']??''));
        if(!$s || in_array($s,$excl,true) || strpos($s,'DCR')===0) continue;
        $rows[]=[
            'SUC_CODE'=>trim($x['SUC_CODE']),
            'SUC_ZONA'=>trim($x['SUC_ZONA']??''),
            'SUC_DESCRIPCION'=>trim($x['SUC_DESCRIPCION']??''),
            'META_UNIDADES'=>(int)($x['META_UNIDADES']??0),
        ];
    }
} catch(Exception $e){ $rows=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'planilla'=>'202608','rows'=>$rows];
$json=json_encode($out,JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/nol_metas.json',$json);
echo "<pre>OK. nol_metas.json (".strlen($json)." bytes). tiendas=".count($rows)."\nYa puede volver a Claude.</pre>";
