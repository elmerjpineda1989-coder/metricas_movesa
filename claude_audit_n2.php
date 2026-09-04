<?php
/**
 * Auditoría NORTE2 — reconciliar 2025 vs 2026 por tienda y por mapeo de zona.
 * Compara zona OWHS.U_ZONA (la del dashboard) vs zona SP (autoritativa).
 * Ago completo (1-31) 2025 y 2026. Sin excluir para ver el efecto de códigos no-tienda.
 * Escribe audit_n2.json · Correr: http://localhost/metricas/claude_audit_n2.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/audit_n2.json',$o); echo $o; exit; }
// unidades por tienda + zona OWHS, ambos anios (Ago completo), canal CD/TELEVENTAS (SIN exclusiones)
$rows=$pdo->query("
    SELECT DATEPART(YEAR,T0.DOCDATE) AS ANIO, T0.SUC_CODE,
        ISNULL(T7.WHSNAME,T0.SUC_CODE) AS TIENDA, ISNULL(T7.U_ZONA,'(null)') AS OWHS_ZONA,
        SUM(CONVERT(INT,T0.QUANTITY)) AS UND
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode=T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE ((T0.DOCDATE BETWEEN '2025-08-01' AND '2025-08-31') OR (T0.DOCDATE BETWEEN '2026-08-01' AND '2026-08-31'))
      AND T0.CANAL IN ('CD','TELEVENTAS')
    GROUP BY DATEPART(YEAR,T0.DOCDATE), T0.SUC_CODE, T7.WHSNAME, T7.U_ZONA
    ORDER BY T0.SUC_CODE, ANIO")->fetchAll();
// zona SP autoritativa
$zona_sp=[];
try {
    $st=$pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $st->bindValue(':p','202608'); $st->execute();
    $rr=$st->fetchAll(); if(empty($rr)&&$st->nextRowset()) $rr=$st->fetchAll();
    foreach($rr as $x){ if(!empty($x['SUC_CODE'])&&!empty($x['SUC_ZONA'])) $zona_sp[trim($x['SUC_CODE'])]=trim($x['SUC_ZONA']); }
} catch(Exception $e){ $zona_sp=['sp_error'=>$e->getMessage()]; }
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),'rows'=>$rows,'zona_sp'=>$zona_sp];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/audit_n2.json',$json);
echo "<pre>OK. audit_n2.json (".strlen($json)." bytes). filas=".count($rows)."\nYa puede volver a Claude.</pre>";
