<?php
/**
 * Base semanal Peña Blanca (SUC22) para acta de compromiso.
 *  - 2025 semana 24-29 ago: unidades + credito (base del +20%).
 *  - 2026 agosto 1-19: unidades + credito (situacion actual).
 *  Escribe pena_semana.json
 *  Correr: http://localhost/metricas/claude_pena_semana.php
 */
error_reporting(E_ALL); ini_set('display_errors', 0); set_time_limit(300);
$host='192.168.1.3'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo=new PDO("sqlsrv:Server={$host},1433;Database={$db};TrustServerCertificate=1;LoginTimeout=30",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch(Exception $e){ $o=json_encode(['db_status'=>'failed','error'=>$e->getMessage()]); file_put_contents(__DIR__.'/pena_semana.json',$o); echo $o; exit; }
function per($pdo,$ini,$fin){
    $sql="SELECT SUM(CONVERT(INT,T0.QUANTITY)) AS UND,
                 SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CRED,
                 SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONT
          FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
          WHERE T0.DOCDATE BETWEEN CONVERT(DATE,'{$ini}',120) AND CONVERT(DATE,'{$fin}',120)
            AND T0.CANAL IN ('CD','TELEVENTAS')
            AND UPPER(LTRIM(RTRIM(T0.SUC_CODE)))='SUC22'";
    return $pdo->query($sql)->fetch();
}
$out=['db_status'=>'live','generado'=>date('Y-m-d H:i:s'),
  'ago25_120'=>per($pdo,'2025-08-01','2025-08-20'),   // base gap (LY al 20)
  'ago26_120'=>per($pdo,'2026-08-01','2026-08-20'),   // actual al 20
  'ago25_129'=>per($pdo,'2025-08-01','2025-08-29'),   // base meta al 29 (LY)
  'sem25_2429'=>per($pdo,'2025-08-24','2025-08-29'),
  'ago25_full'=>per($pdo,'2025-08-01','2025-08-31')];
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/pena_semana.json',$json);
echo "<pre>OK. pena_semana.json\n".$json."\nYa puede volver a Claude.</pre>";
