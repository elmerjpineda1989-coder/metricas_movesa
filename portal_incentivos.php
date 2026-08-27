<?php
/**
 * portal_incentivos.php — Portal Incentivos Semanales · MOVESA
 * Última actualización: agosto 2026 — selector dinámico últimas 4 semanas + histórico
 * Coloca en: localhost/metricas/portal_incentivos.php
 * Sirve HTML normal O JSON (?format=json&action=X&semana=N&anio=2026)
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Fuerza al navegador a NO cachear esta página (evita ver S24-S27 después de un update)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/app/Core/Database.php';
$pdo  = \app\Core\Database::getInstance()->getConnection();
$dbOk = ($pdo !== null);

// ─── Helpers ──────────────────────────────────────────────────────────────────
function isoWeekDates(int $sem, int $anio): array {
    $d = new DateTime(); $d->setISODate($anio, $sem, 1);
    $ini = $d->format('Y-m-d');
    $d->setISODate($anio, $sem, 7);
    return [$ini, $d->format('Y-m-d')];
}
function planilla(string $ini): string {
    return sprintf('%02d-%04d', (int)date('m', strtotime($ini)), (int)date('Y', strtotime($ini)));
}
function excluir(string $s): bool {
    $u = strtoupper($s);
    return strpos($u, 'DCR') !== false || strpos($u, 'CORPORATIVO') !== false;
}

// ─── Parámetros ───────────────────────────────────────────────────────────────
$SEM_ACT = (int)date('W');
$ANIO_ACT= (int)date('o');
$semana  = max(1, min(53, (int)($_GET['semana'] ?? $SEM_ACT)));
$anio    = (int)($_GET['anio'] ?? $ANIO_ACT);
[$ini, $fin] = isoWeekDates($semana, $anio);
$planilla    = planilla($ini);

// Últimas 4 semanas visibles como botón (incluye la actual)
$ULTIMAS_4 = [];
for ($i = 3; $i >= 0; $i--) $ULTIMAS_4[] = $SEM_ACT - $i;
// Semanas anteriores para el filtro desplegable (desde S15 abril 2026 hasta antes de las últimas 4)
$SEM_HIST_MIN = 15; // creación del esquema
$SEMANAS_ANTERIORES = [];
for ($s = $SEM_ACT - 4; $s >= $SEM_HIST_MIN; $s--) $SEMANAS_ANTERIORES[] = $s;

// Nombre del mes actual para el subtítulo
$MES_ACT_NOMBRE = mb_convert_case(strftime('%B %Y', strtotime($ini)) ?: date('F Y', strtotime($ini)), MB_CASE_TITLE, 'UTF-8');
$MESES_ES = ['January'=>'Enero','February'=>'Febrero','March'=>'Marzo','April'=>'Abril','May'=>'Mayo','June'=>'Junio','July'=>'Julio','August'=>'Agosto','September'=>'Septiembre','October'=>'Octubre','November'=>'Noviembre','December'=>'Diciembre'];
$MES_ACT_NOMBRE = strtr(date('F Y', strtotime($ini)), $MESES_ES);

// ════════════════════════════════════════════════════════════════════════════
// JSON API — ?format=json&action=supervisor|jefe|asesores
// ════════════════════════════════════════════════════════════════════════════
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    $action = $_GET['action'] ?? 'asesores';
    if (!$dbOk) { echo json_encode(['ok'=>false,'error'=>'DB error - no connection']); exit; }
    try {
        // ── DEBUG — ver qué zonas y fechas hay en la BD ──────────────────────
        if ($action === 'debug') {
            $out = ['ok'=>true,'semana'=>$semana,'ini'=>$ini,'fin'=>$fin,'planilla'=>$planilla,'dbOk'=>$dbOk];

            // Muestra de ventas en el rango
            $st = $pdo->prepare("
                SELECT TOP 5
                    CONVERT(VARCHAR(10),V.DOCDATE,120) AS fecha,
                    V.VENDEDOR, V.SUC_CODE, V.CANAL, V.MARCA,
                    CONVERT(INT,V.QUANTITY) AS qty,
                    V.TOTAL_CREDITO_USD
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
                WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND V.CANAL IN ('CD','TELEVENTAS')
            ");
            $st->execute([':ini'=>$ini,':fin'=>$fin]);
            $out['sample_ventas'] = $st->fetchAll(PDO::FETCH_ASSOC);

            // Zonas que existen en PT_VW_USUARIOS para vendedores activos
            $st2 = $pdo->query("
                SELECT DISTINCT ZONA, COUNT(*) AS cant
                FROM MOVESA..PT_VW_USUARIOS
                WHERE ROL='VENDEDOR' AND ESTADO=1
                GROUP BY ZONA ORDER BY ZONA
            ");
            $out['zonas_en_db'] = $st2->fetchAll(PDO::FETCH_ASSOC);

            // Total ventas en el rango sin join
            $st3 = $pdo->prepare("
                SELECT COUNT(*) AS registros, SUM(CONVERT(INT,QUANTITY)) AS total_uds
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS
                WHERE DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND CANAL IN ('CD','TELEVENTAS')
            ");
            $st3->execute([':ini'=>$ini,':fin'=>$fin]);
            $out['total_ventas_rango'] = $st3->fetch(PDO::FETCH_ASSOC);

            // Resultado del join supervisor
            $st4 = $pdo->prepare("
                SELECT TOP 10 U.ZONA, SUM(CONVERT(INT,V.QUANTITY)) AS und_total
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
                INNER JOIN MOVESA..PT_VW_USUARIOS AS U
                    ON U.[USER] = V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
                WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND V.CANAL IN ('CD','TELEVENTAS')
                  AND U.ROL='VENDEDOR' AND U.ESTADO=1
                GROUP BY U.ZONA
            ");
            $st4->execute([':ini'=>$ini,':fin'=>$fin]);
            $out['supervisor_join_result'] = $st4->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode($out, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT); exit;
        }

        if ($action === 'supervisor') {
            // La zona se toma de la TIENDA (OWHS.U_Zona), no del vendedor,
            // para que el total de zona coincida con la suma de sus tiendas
            // (incluye ventas de vendedores inactivos, jefes, etc.).
            $st = $pdo->prepare("
                SELECT
                    UPPER(REPLACE(ISNULL(W.U_Zona,''),' ',''))                   AS zona,
                    SUM(CONVERT(INT, V.QUANTITY))                                AS und_total,
                    SUM(CASE WHEN V.TOTAL_CREDITO_USD > 0
                             THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)           AS und_credito,
                    SUM(CASE WHEN UPPER(V.MARCA)='HERO'
                             THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)           AS und_hero
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
                LEFT JOIN MOVESA..OWHS AS W
                    ON W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
                WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND V.CANAL IN ('CD','TELEVENTAS')
                GROUP BY W.U_Zona
            ");
            $st->execute([':ini'=>$ini,':fin'=>$fin]);
            $rows = array_filter($st->fetchAll(PDO::FETCH_ASSOC), function($r) { return !excluir($r['zona']??''); });
            echo json_encode(['ok'=>true,'semana'=>$semana,'data'=>array_values($rows)],JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'jefe') {
            $st = $pdo->prepare("
                SELECT
                    V.SUC_CODE                                                   AS suc_code,
                    ISNULL(W.WhsName, V.SUC_CODE)                              AS nombre,
                    ISNULL(W.U_Zona,'')                                        AS zona,
                    SUM(CONVERT(INT, V.QUANTITY))                               AS und_total,
                    SUM(CASE WHEN V.TOTAL_CREDITO_USD > 0
                             THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)          AS und_credito,
                    SUM(CASE WHEN UPPER(V.MARCA)='HERO'
                             THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)          AS und_hero
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
                LEFT JOIN MOVESA..OWHS AS W ON W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
                WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND V.CANAL IN ('CD','TELEVENTAS')
                GROUP BY V.SUC_CODE, W.WhsName, W.U_Zona
            ");
            $st->execute([':ini'=>$ini,':fin'=>$fin]);
            $rows = array_filter($st->fetchAll(PDO::FETCH_ASSOC), function($r) { return !excluir($r['nombre']??''); });
            echo json_encode(['ok'=>true,'semana'=>$semana,'data'=>array_values($rows)],JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'asesores') {
            $stU = $pdo->query("
                SELECT A.[USER] AS cod, ISNULL(A.NOMBRE,A.[USER]) AS nombre,
                       A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS suc_alias
                FROM MOVESA..PT_VW_USUARIOS AS A
                WHERE A.ROL='VENDEDOR' AND A.ESTADO=1
            ");
            $usuarios = $stU->fetchAll(PDO::FETCH_ASSOC);
            $stV = $pdo->prepare("
                SELECT V.VENDEDOR AS cod,
                       SUM(CONVERT(INT,V.QUANTITY))                              AS und_total,
                       SUM(CASE WHEN V.TOTAL_CREDITO_USD>0
                                THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)        AS und_credito,
                       SUM(CASE WHEN UPPER(V.MARCA)='HERO'
                                THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)        AS und_hero
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
                WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND V.CANAL IN ('CD','TELEVENTAS')
                  AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR)) <> ''
                GROUP BY V.VENDEDOR
            ");
            $stV->execute([':ini'=>$ini,':fin'=>$fin]);
            $vMap = [];
            foreach ($stV->fetchAll(PDO::FETCH_ASSOC) as $v) $vMap[trim($v['cod'])] = $v;
            $result = [];
            foreach ($usuarios as $u) {
                $cod = trim($u['cod']??'');
                if (!$cod || excluir($u['suc_alias']??'') || excluir($u['nombre']??'')) continue;
                $v = $vMap[$cod] ?? [];
                $result[] = [
                    'cod'        => $cod,
                    'nombre'     => trim($u['nombre']??$cod),
                    'zona'       => trim($u['ZONA']??''),
                    'suc_code'   => trim($u['SUC_CODE']??''),
                    'suc_alias'  => trim($u['suc_alias']??''),
                    'und_total'  => (int)($v['und_total']  ??0),
                    'und_credito'=> (int)($v['und_credito']??0),
                    'und_hero'   => (int)($v['und_hero']   ??0),
                ];
            }
            echo json_encode(['ok'=>true,'semana'=>$semana,'fecha_inicio'=>$ini,'fecha_fin'=>$fin,'total'=>count($result),'data'=>$result],JSON_UNESCAPED_UNICODE); exit;
        }
    } catch(Exception $e) { echo json_encode(['ok'=>false,'error'=>$e->getMessage()]); exit; }
    echo json_encode(['ok'=>false,'error'=>'action desconocida']); exit;
}

// ════════════════════════════════════════════════════════════════════════════
// CARGA INICIAL PHP — datos de la semana actual para embed en JS
// ════════════════════════════════════════════════════════════════════════════
$initSupervisor = []; $initJefe = []; $initAsesores = [];

if ($dbOk) {
    try {
        // SUPERVISOR por zona — la zona se toma de la TIENDA (OWHS.U_Zona) para
        // que el total de zona coincida con la suma de sus tiendas
        $st = $pdo->prepare("
            SELECT UPPER(REPLACE(ISNULL(W.U_Zona,''),' ','')) AS zona,
                   SUM(CONVERT(INT,V.QUANTITY)) AS und_total,
                   SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito,
                   SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
            LEFT JOIN MOVESA..OWHS AS W
                ON W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND V.CANAL IN ('CD','TELEVENTAS')
            GROUP BY W.U_Zona
        ");
        $st->execute([':ini'=>$ini,':fin'=>$fin]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!excluir($r['zona']??'')) $initSupervisor[] = $r;
        }
    } catch(Exception $e){}

    try {
        // JEFE DE TIENDA por sucursal
        $st = $pdo->prepare("
            SELECT V.SUC_CODE AS suc_code, ISNULL(W.WhsName,V.SUC_CODE) AS nombre, ISNULL(W.U_Zona,'') AS zona,
                   SUM(CONVERT(INT,V.QUANTITY)) AS und_total,
                   SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito,
                   SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
            LEFT JOIN MOVESA..OWHS AS W ON W.WhsCode=V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND V.CANAL IN ('CD','TELEVENTAS')
            GROUP BY V.SUC_CODE, W.WhsName, W.U_Zona
        ");
        $st->execute([':ini'=>$ini,':fin'=>$fin]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!excluir($r['nombre']??'')) $initJefe[] = $r;
        }
    } catch(Exception $e){}

    try {
        // ASESORES
        $stU = $pdo->query("
            SELECT A.[USER] AS cod, ISNULL(A.NOMBRE,A.[USER]) AS nombre,
                   A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS suc_alias
            FROM MOVESA..PT_VW_USUARIOS AS A WHERE A.ROL='VENDEDOR' AND A.ESTADO=1
        ");
        $usuarios = $stU->fetchAll(PDO::FETCH_ASSOC);
        $stV = $pdo->prepare("
            SELECT V.VENDEDOR AS cod,
                   SUM(CONVERT(INT,V.QUANTITY)) AS und_total,
                   SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito,
                   SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
            WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND V.CANAL IN ('CD','TELEVENTAS')
              AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR))<>''
            GROUP BY V.VENDEDOR
        ");
        $stV->execute([':ini'=>$ini,':fin'=>$fin]);
        $vMap = [];
        foreach ($stV->fetchAll(PDO::FETCH_ASSOC) as $v) $vMap[trim($v['cod'])] = $v;
        foreach ($usuarios as $u) {
            $cod = trim($u['cod']??'');
            if (!$cod || excluir($u['suc_alias']??'') || excluir($u['nombre']??'')) continue;
            $v = $vMap[$cod] ?? [];
            $initAsesores[] = [
                'cod'=>$cod,'nombre'=>trim($u['nombre']??$cod),
                'zona'=>trim($u['ZONA']??''),'suc_code'=>trim($u['SUC_CODE']??''),
                'suc_alias'=>trim($u['suc_alias']??''),
                'und_total'=>(int)($v['und_total']??0),
                'und_credito'=>(int)($v['und_credito']??0),
                'und_hero'=>(int)($v['und_hero']??0),
            ];
        }
    } catch(Exception $e){}
}

$dbStatus  = $dbOk ? 'live' : 'sin_conexion';
$genAt     = date('d/m/Y H:i:s');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Portal Incentivos Semanales — Movesa Junio 2026</title>
<style>
:root{--rojo:#C8102E;--rojo-dark:#9B0D23;--gris:#1A1A2E;--gris-medio:#2D2D44;--blanco:#FFFFFF;--verde:#00C851;--amarillo:#FFB300;--azul-claro:#42A5F5;--card-bg:#242438;--border:rgba(255,255,255,0.08);--text-muted:#A0A0C0}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--gris);color:var(--blanco);min-height:100vh}
.header{background:linear-gradient(135deg,var(--rojo-dark),var(--rojo));padding:16px 30px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;box-shadow:0 4px 20px rgba(0,0,0,.4);position:sticky;top:0;z-index:100}
.logo{font-size:26px;font-weight:900;letter-spacing:-1px}.logo span{color:rgba(255,255,255,.55)}
.header-subtitle{font-size:12px;color:rgba(255,255,255,.7);margin-top:2px}
.semana-selector{display:flex;gap:6px;align-items:center}
.semana-btn{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.3);color:#fff;padding:6px 16px;border-radius:20px;cursor:pointer;font-size:13px;font-weight:600;transition:all .2s}
.semana-btn:hover{background:rgba(255,255,255,.25)}
.semana-btn.active{background:#fff;color:var(--rojo);border-color:#fff}
.main{padding:22px 28px;max-width:1440px;margin:0 auto}
.semana-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.13);border-radius:20px;padding:4px 14px;font-size:12px;font-weight:600;margin-bottom:18px}
.dot-live{width:8px;height:8px;border-radius:50%;background:<?= $dbOk?'#00C851':'#ff5555' ?>;animation:pulse 1.5s infinite}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.5;transform:scale(.8)}}
.tabs{display:flex;gap:4px;background:var(--gris-medio);border-radius:12px;padding:5px;margin-bottom:22px;width:fit-content}
.tab-btn{padding:9px 22px;border:none;background:transparent;color:var(--text-muted);border-radius:9px;cursor:pointer;font-size:14px;font-weight:600;transition:all .2s;display:flex;align-items:center;gap:7px}
.tab-btn:hover{color:#fff;background:rgba(255,255,255,.05)}
.tab-btn.active{background:var(--rojo);color:#fff}
.summary-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:26px}
.summary-card{background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:18px;position:relative;overflow:hidden}
.summary-card::before{content:'';position:absolute;top:0;left:0;width:4px;height:100%;background:var(--accent,var(--rojo))}
.summary-card .label{font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px}
.summary-card .value{font-size:26px;font-weight:800}
.summary-card .sub{font-size:11px;color:var(--text-muted);margin-top:4px}
.prog-wrap{margin-top:5px;background:rgba(255,255,255,.07);border-radius:4px;height:5px;overflow:hidden}
.prog-bar{height:100%;border-radius:4px;transition:width .5s ease}
.prog-bar.green{background:var(--verde)}.prog-bar.yellow{background:var(--amarillo)}.prog-bar.red{background:var(--rojo)}
.section-title{font-size:15px;font-weight:700;color:#fff;margin-bottom:14px;display:flex;align-items:center;gap:8px}
/* Zona cards */
.zona-grid{display:grid;gap:14px}
.zona-card{background:var(--card-bg);border:1px solid var(--border);border-radius:14px;overflow:hidden}
.zona-header{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr 1fr 1.2fr;gap:10px;padding:13px 18px;background:rgba(200,16,46,.1);align-items:center;border-bottom:1px solid var(--border);cursor:pointer}
.zona-header:hover{background:rgba(200,16,46,.16)}
.zona-name{font-weight:700;font-size:15px}
.zona-metric{text-align:center}
.zona-metric .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase}
.zona-metric .val{font-size:18px;font-weight:700}
.zona-metric .mt{font-size:10px;color:var(--text-muted)}
.zona-bono{text-align:right}
.bono-amount{font-size:18px;font-weight:800;color:var(--amarillo)}
.bono-lbl{font-size:10px;color:var(--text-muted)}
.zona-body{display:none;padding:14px 18px 16px}
.zona-body.open{display:block}
/* Table */
.filter-row{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
.filter-select,.filter-input{background:var(--card-bg);border:1px solid var(--border);color:#fff;padding:7px 13px;border-radius:8px;font-size:13px;cursor:pointer}
.filter-select option{background:#1A1A2E;color:#fff}
.filter-input{min-width:200px}.filter-input::placeholder{color:var(--text-muted)}
.table-wrap{overflow-x:auto}
table.dt{width:100%;border-collapse:collapse;font-size:13px}
table.dt th{background:rgba(200,16,46,.16);padding:10px 13px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;color:rgba(255,255,255,.85);border-bottom:1px solid var(--border);cursor:pointer;user-select:none;transition:background .15s}
table.dt th:hover{background:rgba(200,16,46,.28)}
table.dt th.sort-asc::after{content:' ▲';color:var(--amarillo);font-size:9px}
table.dt th.sort-desc::after{content:' ▼';color:var(--amarillo);font-size:9px}
table.dt td{padding:9px 13px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle}
table.dt tr:hover td{background:rgba(255,255,255,.03)}
.cat-badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700}
.cat-A4{background:rgba(255,100,0,.2);color:#FF6400}.cat-A3{background:rgba(255,179,0,.2);color:var(--amarillo)}
.cat-B3{background:rgba(66,165,245,.2);color:var(--azul-claro)}.cat-B2{background:rgba(255,255,255,.09);color:#ccc}
.status-chip{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:10px;font-size:11px;font-weight:700}
.s-si{background:rgba(0,200,81,.13);color:var(--verde)}.s-no{background:rgba(200,16,46,.13);color:#ff5555}.s-nd{background:rgba(255,255,255,.06);color:var(--text-muted)}
.bono-cell{font-weight:700;color:var(--amarillo);text-align:right}
.pos-badge{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;font-size:12px;font-weight:800}
.pos-1{background:#FFD700;color:#000}.pos-2{background:#C0C0C0;color:#000}.pos-3{background:#CD7F32;color:#fff}.pos-n{background:rgba(255,255,255,.08);color:#ccc}
.hidden{display:none!important}
.spinner{display:inline-block;width:16px;height:16px;border:2px solid rgba(255,255,255,.2);border-top-color:var(--azul-claro);border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.api-bar{display:flex;align-items:center;gap:10px;background:rgba(25,118,210,.09);border:1px solid rgba(25,118,210,.22);border-radius:10px;padding:7px 13px;margin-bottom:14px;font-size:12px}
.api-bar.ok{background:rgba(0,200,81,.07);border-color:rgba(0,200,81,.22)}
.api-bar.error{background:rgba(200,16,46,.09);border-color:rgba(200,16,46,.22)}
.api-dot{width:8px;height:8px;border-radius:50%;background:var(--azul-claro)}
.api-dot.ok{background:var(--verde)}.api-dot.error{background:var(--rojo)}.api-dot.loading{background:var(--amarillo);animation:pulse 1s infinite}
.footer{text-align:center;padding:22px;font-size:11px;color:var(--text-muted);border-top:1px solid var(--border);margin-top:40px}
.btn-export{background:rgba(0,200,81,.12);border:1px solid rgba(0,200,81,.35);color:#00C851;padding:7px 16px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;transition:all .2s;white-space:nowrap}
.btn-export:hover{background:rgba(0,200,81,.22);border-color:rgba(0,200,81,.6)}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
  <div>
    <div class="logo">MOVE<span>SA</span></div>
    <div class="header-subtitle">Portal de Incentivos Semanales · <?= htmlspecialchars($MES_ACT_NOMBRE) ?></div>
  </div>
  <div class="semana-selector">
    <span style="font-size:11px;color:rgba(255,255,255,.6);margin-right:3px">SEMANA:</span>
    <?php foreach ($ULTIMAS_4 as $s): ?>
      <button class="semana-btn <?= $semana==$s?'active':'' ?>" onclick="setSemana(<?= $s ?>,this)">
        S<?= $s ?><?= $s === $SEM_ACT ? ' •' : '' ?>
      </button>
    <?php endforeach; ?>
    <?php if (!empty($SEMANAS_ANTERIORES)): ?>
      <select class="semana-btn" id="selSemanasAnt" onchange="if(this.value)setSemana(parseInt(this.value),null)"
              style="background:rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.35);padding:6px 12px;cursor:pointer;color:#fff;<?= !in_array($semana,$ULTIMAS_4)?'background:#fff;color:var(--rojo);border-color:#fff;':'' ?>">
        <option value="" style="background:#1A1A2E;color:#fff">📋 Anteriores…</option>
        <?php foreach ($SEMANAS_ANTERIORES as $s):
              [$si,$sf] = isoWeekDates($s, $anio); ?>
          <option value="<?= $s ?>" <?= $semana==$s?'selected':'' ?> style="background:#1A1A2E;color:#fff">
            S<?= $s ?> · <?= date('d/m', strtotime($si)) ?>–<?= date('d/m', strtotime($sf)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
  </div>
</div>

<div class="main">

<div class="semana-badge">
  <div class="dot-live"></div>
  <span id="semana-label"><?= htmlspecialchars("Semana $semana · $ini → $fin") ?></span>
  <span style="margin-left:8px;color:var(--text-muted)">· <?= $dbOk?'BD conectada ✓':'Sin conexión BD' ?> · <?= $genAt ?></span>
</div>

<div class="tabs">
  <button class="tab-btn active" onclick="showTab('supervisor',this)">🗺️ Supervisor de Zona</button>
  <button class="tab-btn" onclick="showTab('jefe',this)">🏪 Jefe de Tienda</button>
  <button class="tab-btn" onclick="showTab('asesor',this)">👤 Asesor</button>
</div>

<!-- ══════════════════ TAB SUPERVISOR ══════════════════ -->
<div id="tab-supervisor">
  <div class="summary-row">
    <div class="summary-card" style="--accent:var(--azul-claro)"><div class="label">Und. Totales</div><div class="value" id="sup-und-tot">—</div><div class="sub">todas las zonas</div><div class="prog-wrap"><div class="prog-bar" id="sup-und-bar" style="width:0%"></div></div></div>
    <div class="summary-card" style="--accent:var(--amarillo)"><div class="label">Und. Crédito</div><div class="value" id="sup-cred-tot">—</div><div class="sub">meta: <span id="sup-cred-meta">227</span></div><div class="prog-wrap"><div class="prog-bar" id="sup-cred-bar" style="width:0%"></div></div></div>
    <div class="summary-card" style="--accent:#ff7070"><div class="label">Und. HERO</div><div class="value" id="sup-hero-tot">—</div><div class="sub">meta: <span id="sup-hero-meta">64</span></div><div class="prog-wrap"><div class="prog-bar" id="sup-hero-bar" style="width:0%"></div></div></div>
    <div class="summary-card" style="--accent:var(--amarillo)"><div class="label">Bono Total</div><div class="value" style="color:var(--amarillo)" id="sup-bono-tot">—</div><div class="sub">Lps potencial</div></div>
    <div class="summary-card" style="--accent:var(--verde)"><div class="label">Zonas OK</div><div class="value" id="sup-zonas-ok">—</div><div class="sub">de 7 zonas</div></div>
  </div>
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
    <div class="section-title" style="margin-bottom:0">📊 Avance por Zona</div>
    <button class="btn-export" onclick="exportSuper()">⬇️ Exportar Excel</button>
  </div>
  <div class="zona-grid" id="zona-grid"></div>
</div>

<!-- ══════════════════ TAB JEFE ══════════════════ -->
<div id="tab-jefe" class="hidden">
  <div class="summary-row">
    <div class="summary-card" style="--accent:var(--azul-claro)"><div class="label">Tiendas Und ✓</div><div class="value" id="jefe-und-ok">—</div><div class="sub" id="jefe-total-sub">de — tiendas</div></div>
    <div class="summary-card" style="--accent:var(--amarillo)"><div class="label">Tiendas Créd ✓</div><div class="value" id="jefe-cred-ok">—</div><div class="sub">requiere Und ✓</div></div>
    <div class="summary-card" style="--accent:#ff7070"><div class="label">Tiendas HERO ✓</div><div class="value" id="jefe-hero-ok">—</div><div class="sub">requiere Und ✓</div></div>
    <div class="summary-card" style="--accent:var(--amarillo)"><div class="label">Bono Total</div><div class="value" style="color:var(--amarillo)" id="jefe-bono-tot">—</div><div class="sub">Lps generados</div></div>
  </div>
  <div class="filter-row">
    <input class="filter-input" id="jefe-search" placeholder="🔍 Buscar tienda..." oninput="filterJefe()">
    <button class="btn-export" onclick="exportJefe()" style="margin-left:auto">⬇️ Exportar Excel</button>
    <select class="filter-select" id="jefe-zona" onchange="filterJefe()">
      <option value="">— Todas las Zonas —</option>
      <option value="NORTE1">Norte 1</option><option value="NORTE2">Norte 2</option>
      <option value="OCCIDENTE">Occidente</option><option value="LITORAL">Litoral</option>
      <option value="CSO1">CSO 1</option><option value="CSO2">CSO 2</option>
      <option value="SUR">Sur</option>
    </select>
    <select class="filter-select" id="jefe-estado" onchange="filterJefe()">
      <option value="">— Estado —</option>
      <option value="cumple">Cumple Unidades</option>
      <option value="no-cumple">No cumple</option>
    </select>
  </div>
  <div class="table-wrap">
    <table class="dt" id="jefe-table">
      <thead><tr>
        <th onclick="portalSort('jefe','nombre',this)">Tienda</th>
        <th onclick="portalSort('jefe','zona',this)">Zona</th>
        <th onclick="portalSort('jefe','cat',this)">Cat.</th>
        <th onclick="portalSort('jefe','und',this)">Und.<br><small>Real/Meta</small></th>
        <th onclick="portalSort('jefe','cred',this)">Créd.<br><small>Real/Meta</small></th>
        <th onclick="portalSort('jefe','hero',this)">HERO<br><small>Real/Meta</small></th>
        <th onclick="portalSort('jefe','pct',this)">% Und</th>
        <th onclick="portalSort('jefe','okU',this)">✓ Und</th>
        <th onclick="portalSort('jefe','okC',this)">✓ Créd</th>
        <th onclick="portalSort('jefe','okH',this)">✓ HERO</th>
        <th onclick="portalSort('jefe','bono',this)" style="text-align:right">Bono</th>
      </tr></thead>
      <tbody id="jefe-tbody"><tr><td colspan="11" style="text-align:center;padding:24px;color:var(--text-muted)"><div class="spinner" style="margin:0 auto 8px"></div>Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- ══════════════════ TAB ASESOR ══════════════════ -->
<div id="tab-asesor" class="hidden">
  <div class="summary-row">
    <div class="summary-card" style="--accent:var(--verde)"><div class="label">Asesores Activos</div><div class="value" id="as-total">—</div><div class="sub" id="as-total-sub">cargando...</div></div>
    <div class="summary-card" style="--accent:var(--azul-claro)"><div class="label">Und. Totales</div><div class="value" id="as-und">—</div><div class="sub">suma semana</div></div>
    <div class="summary-card" style="--accent:var(--verde)"><div class="label">Con Bono</div><div class="value" id="as-con-bono">—</div><div class="sub">cumplieron meta</div></div>
    <div class="summary-card" style="--accent:var(--amarillo)"><div class="label">Bono Total</div><div class="value" style="color:var(--amarillo)" id="as-bono-tot">—</div><div class="sub">Lps generados</div></div>
  </div>
  <div class="api-bar" id="as-api-bar">
    <div class="api-dot ok" id="as-api-dot"></div>
    <span id="as-api-msg">Datos cargados desde BD · <?= $genAt ?></span>
    <button onclick="refreshAll()" style="margin-left:auto;background:transparent;border:1px solid var(--border);color:#fff;padding:4px 12px;border-radius:6px;cursor:pointer;font-size:11px">🔄 Actualizar</button>
  </div>
  <div class="filter-row">
    <input class="filter-input" id="as-search" placeholder="🔍 Buscar asesor..." oninput="filterAsesor()">
    <button class="btn-export" onclick="exportAsesor()" style="margin-left:auto">⬇️ Exportar Excel</button>
    <select class="filter-select" id="as-zona" onchange="filterAsesor()">
      <option value="">— Todas las Zonas —</option>
      <option value="NORTE1">Norte 1</option><option value="NORTE2">Norte 2</option>
      <option value="OCCIDENTE">Occidente</option><option value="LITORAL">Litoral</option>
      <option value="CSO1">CSO 1</option><option value="CSO2">CSO 2</option>
      <option value="SUR">Sur</option>
    </select>
    <select class="filter-select" id="as-estado" onchange="filterAsesor()">
      <option value="">— Todos —</option>
      <option value="con-bono">Con bono</option>
      <option value="sin-bono">Sin bono</option>
    </select>
  </div>
  <div class="table-wrap">
    <table class="dt" id="as-table">
      <thead><tr>
        <th onclick="portalSort('as','pos',this)">#</th>
        <th onclick="portalSort('as','nombre',this)">Asesor</th>
        <th onclick="portalSort('as','zona',this)">Zona</th>
        <th onclick="portalSort('as','tienda',this)">Tienda</th>
        <th onclick="portalSort('as','cat',this)">Cat.</th>
        <th onclick="portalSort('as','und',this)">Und.<br><small>Real/Meta</small></th>
        <th onclick="portalSort('as','pct',this)">% Und</th>
        <th onclick="portalSort('as','hero',this)">HERO/DUAL</th>
        <th onclick="portalSort('as','bono',this)" style="text-align:right">Bono</th>
      </tr></thead>
      <tbody id="as-tbody"><tr><td colspan="9" style="text-align:center;padding:24px;color:var(--text-muted)"><div class="spinner" style="margin:0 auto 8px"></div>Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

</div><!-- /main -->

<div class="footer">Gerencia Comercial · Movesa · Junio 2026 &nbsp;|&nbsp; Auto-refresh cada 10 min &nbsp;|&nbsp; BD: <?= $dbStatus ?></div>

<!-- ═══════════════════════════════════════════
     DATOS + LÓGICA
═══════════════════════════════════════════ -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
/* ── Datos iniciales desde PHP (semana <?= $semana ?>) ─────────── */
let currentSemana = <?= $semana ?>;
let DATA = {
  supervisor: <?= json_encode($initSupervisor, JSON_UNESCAPED_UNICODE) ?>,
  jefe:       <?= json_encode($initJefe,       JSON_UNESCAPED_UNICODE) ?>,
  asesores:   <?= json_encode($initAsesores,   JSON_UNESCAPED_UNICODE) ?>
};

/* ── Mapeo códigos BD → nombres display ────────────────────── */
const ZONA_MAP = {
  'NORTE1':'Norte 1','NORTE2':'Norte 2','OCCIDENTE':'Occidente',
  'LITORAL':'Litoral','CSO1':'CSO 1','CSO2':'CSO 2','SUR':'Sur'
};
const ZONA_MAP_INV = Object.fromEntries(Object.entries(ZONA_MAP).map(([k,v])=>[v,k]));
function zonaDisplay(z){ return ZONA_MAP[(z||'').toUpperCase().trim()] || z; }
function zonaKey(z){ return ZONA_MAP_INV[z] || (z||'').toUpperCase().trim(); }

/* ── Metas del esquema de incentivos (claves = código BD) ───── */
const ZONAS_META = {
  'NORTE1':  {label:'Norte 1',  und:37, cred:22, hero:6,  foco:['Progreso #2','Peña Blanca'],         metaFoco:16},
  'NORTE2':  {label:'Norte 2',  und:77, cred:46, hero:13, foco:['Choloma','Villanueva'],               metaFoco:14},
  'OCCIDENTE':{label:'Occidente',und:41,cred:24, hero:7,  foco:['Santa Rosa de Copán','Santa Bárbara'],metaFoco:14},
  'LITORAL': {label:'Litoral',  und:46, cred:27, hero:8,  foco:['Roatán','La Ceiba'],                  metaFoco:24},
  'CSO1':    {label:'CSO 1',    und:70, cred:42, hero:12, foco:['Comayagua','Comayagua #2'],           metaFoco:36},
  'CSO2':    {label:'CSO 2',    und:72, cred:43, hero:12, foco:['Kennedy','Suyapa'],                   metaFoco:15},
  'SUR':     {label:'Sur',      und:38, cred:23, hero:6,  foco:['San Lorenzo','Choluteca'],            metaFoco:21}
};

const TIENDAS_META = {
  // A4
  'SPS Acacias':850,'SPS Principal':850,'Comayagua':850,'TGU Miramontes':850,
  // A3
  'La Ceiba':750,'Roatán':750,'Danlí':750,'Suyapa':750,'Trojes':750,
  // Especiales
  'KTM':1000,'Towncenter':1000,'Town Center':1000,
  'Danli HERO':900,'Danlí HERO':900,
};

// Labels dinámicos generados en PHP: incluye últimas 4 + anteriores hasta S<?= $SEM_HIST_MIN ?>
const SEMANA_LABELS = <?php
  $lab = [];
  $mesesCorto = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
  for ($s = $SEM_HIST_MIN; $s <= $SEM_ACT + 1; $s++) {
    [$si,$sf] = isoWeekDates($s, $anio);
    $mi = $mesesCorto[(int)date('n', strtotime($si))-1];
    $mf = $mesesCorto[(int)date('n', strtotime($sf))-1];
    $lab[$s] = "Semana $s · " . date('d', strtotime($si)) . " $mi – " . date('d', strtotime($sf)) . " $mf, $anio";
  }
  echo json_encode($lab, JSON_UNESCAPED_UNICODE);
?>;
const SEMANA_ACT_JS = <?= $SEM_ACT ?>;

/* ── Helpers ─────────────────────────────────────────────────── */
const fmt  = n => Number(n).toLocaleString('es-HN');
const pct  = (v,m) => m>0?Math.min(999,Math.round(v/m*100)):0;
const clamp= (v,a,b) => Math.max(a,Math.min(b,v));
const cP   = p => p>=100?'var(--verde)':p>=80?'var(--amarillo)':'var(--rojo)';
const cCls = p => p>=100?'green':p>=80?'yellow':'red';
function setText(id,v){const e=document.getElementById(id);if(e)e.textContent=v}
function setBar(id,p){const e=document.getElementById(id);if(e){e.style.width=clamp(p,0,100)+'%';e.className='prog-bar '+cCls(p)}}
function chip(ok){return ok?'<span class="status-chip s-si">✓ Sí</span>':'<span class="status-chip s-no">✗ No</span>'}

/* Meta asesor por alias de tienda */
function asesorInfo(alias){
  const s=(alias||'').toLowerCase();
  if(s.includes('ktm'))          return {meta:3,base:1000,hero:1000,heroOk:false};
  if(s.includes('town')||s.includes('towncenter')) return {meta:3,base:800,hero:1000,heroOk:true};
  if(s.includes('danli hero')||s.includes('danlí hero')) return {meta:4,base:700,hero:700,heroOk:false};
  return {meta:4,base:500,hero:750,heroOk:true}; // B2/B3
}
function asesorInfoCat(alias,cat){
  const base=asesorInfo(alias);
  if(cat==='A4'&&base.meta===4){base.meta=5;base.base=600;base.hero=850}
  return base;
}

/* Cat tienda desde su nombre */
function catDeTienda(nombre){
  const n=(nombre||'').toLowerCase();
  if(n.includes('acacias')||n.includes('sps principal')||n.includes('comayagua')&&!n.includes('#2')||n.includes('miramontes')) return 'A4';
  if(n.includes('ceiba')||n.includes('roatán')||n.includes('roatan')||n.includes('danlí')&&!n.includes('hero')||n.includes('suyapa')||n.includes('trojes')) return 'A3';
  if(n.includes('juticalpa')||n.includes('choluteca')&&!n.includes('triunfo')&&!n.includes('monjara')&&!n.includes('colón')) return 'B3';
  return 'B2';
}

/* Metas exactas por tienda — Junio 2026 (fuente: Esquema_Incentivo_Junio2026_v2.xlsx) */
const METAS_JEFE_MAP = [
  {k:'la ceiba',mu:12,mc:7,mh:3,pu:750,pc:750,ph:750},
  {k:'roatán',mu:12,mc:7,mh:3,pu:750,pc:750,ph:750},{k:'roatan',mu:12,mc:7,mh:3,pu:750,pc:750,ph:750},
  {k:'sabá',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'saba',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'olanchito',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'tela',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'san juan',mu:6,mc:3,mh:2,pu:600,pc:600,ph:600},
  {k:'tocoa',mu:10,mc:6,mh:3,pu:600,pc:600,ph:600},
  {k:'yoro, yoro',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'yoro yoro',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'peña blanca',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'morazán',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'morazan',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'progreso #2',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},{k:'progreso 2',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'el negrito',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'santa cruz yojoa',mu:6,mc:3,mh:2,pu:600,pc:600,ph:600},
  {k:'sps acacias',mu:22,mc:12,mh:4,pu:850,pc:850,ph:850},{k:'acacias',mu:22,mc:12,mh:4,pu:850,pc:850,ph:850},
  {k:'sps principal',mu:22,mc:12,mh:4,pu:850,pc:850,ph:850},
  {k:'villanueva',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'omoa',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'cuyamel',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'ktm',mu:4,mc:2,mh:0,pu:1000,pc:1000,ph:0},
  {k:'choloma',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'towncenter',mu:6,mc:3,mh:0,pu:1000,pc:1000,ph:0},{k:'town center',mu:6,mc:3,mh:0,pu:1000,pc:1000,ph:0},
  {k:'megamall',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'san marcos ocotepeque',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'ocotepeque',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'cucuyagua',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'gracias',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'santa bárbara',mu:5,mc:3,mh:2,pu:600,pc:600,ph:600},{k:'santa barbara',mu:5,mc:3,mh:2,pu:600,pc:600,ph:600},
  {k:'la entrada',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'santa rosa de copán',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'santa rosa',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'catacamas',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'comayagua #2',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'comayagua 2',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'comayagua',mu:27,mc:15,mh:4,pu:850,pc:850,ph:850},
  {k:'juticalpa',mu:14,mc:8,mh:3,pu:600,pc:600,ph:600},
  {k:'la esperanza',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'siguatepeque',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'talanga',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'danli hero',mu:8,mc:4,mh:0,pu:900,pc:900,ph:0},{k:'danlí hero',mu:8,mc:4,mh:0,pu:900,pc:900,ph:0},
  {k:'danlí',mu:17,mc:9,mh:3,pu:750,pc:750,ph:750},{k:'danli',mu:17,mc:9,mh:3,pu:750,pc:750,ph:750},
  {k:'el paraíso',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},{k:'el paraiso',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'kennedy',mu:5,mc:3,mh:2,pu:600,pc:600,ph:600},
  {k:'metromall',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'suyapa',mu:10,mc:6,mh:3,pu:750,pc:750,ph:750},
  {k:'miramontes',mu:15,mc:8,mh:4,pu:850,pc:850,ph:850},
  {k:'tgu santa fe',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'santa fe',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'trojes',mu:13,mc:7,mh:3,pu:750,pc:750,ph:750},
  {k:'choluteca',mu:14,mc:8,mh:3,pu:600,pc:600,ph:600},
  {k:'el triunfo',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'la paz',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'monjarás',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},{k:'monjaras',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'san lorenzo',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'san marcos de colón',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},{k:'san marcos de colon',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'marcala',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'progreso',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
];

function metasJefe(nombre){
  const n=(nombre||'').toLowerCase().replace(/sucursal\s+movesa\s*/gi,'').replace(/^sucursal\s+/i,'').trim();
  for(const m of METAS_JEFE_MAP){
    if(n.includes(m.k)||(nombre||'').toLowerCase().includes(m.k))
      return{metaUnd:m.mu,metaCred:m.mc,metaHero:m.mh,montoUnd:m.pu,montoCred:m.pc,montoHero:m.ph};
  }
  const cat=catDeTienda(nombre),mo={A4:850,A3:750,B3:600,B2:600}[cat]||600;
  return{metaUnd:{A4:5,A3:4,B3:4,B2:4}[cat]||4,metaCred:2,metaHero:1,montoUnd:mo,montoCred:mo,montoHero:mo};
}

/* ── Sort de columnas ────────────────────────────────────────── */
const portalSortState = { jefe:{col:null,dir:1}, as:{col:null,dir:1} };

function portalSort(table, col, th) {
  const st = portalSortState[table];
  st.dir = (st.col === col) ? st.dir * -1 : 1;
  st.col = col;
  const tEl = document.getElementById(table==='jefe'?'jefe-table':'as-table');
  tEl.querySelectorAll('th').forEach(h=>h.classList.remove('sort-asc','sort-desc'));
  th.classList.add(st.dir===1?'sort-asc':'sort-desc');
  if(table==='jefe') renderJefe(); else renderAsesor();
}

function portalSortVal(row, col, table) {
  const zd = z => ZONA_MAP_INV ? (z||'') : (z||'');
  if(table==='jefe'){
    const nombre=(row.nombre||row.suc_code||'').trim();
    const m=metasJefe(nombre);
    const und=parseInt(row.und_total)||0,cred=parseInt(row.und_credito)||0,hero=parseInt(row.und_hero)||0;
    const cat=catDeTienda(nombre),p=pct(und,m.metaUnd);
    const okU=und>=m.metaUnd,okC=okU&&cred>=m.metaCred,okH=okU&&m.metaHero>0&&hero>=m.metaHero;
    let bono=0;if(okU){bono=m.montoUnd;if(okC)bono+=m.montoCred;if(okH)bono+=m.montoHero;}
    return {nombre:nombre.toLowerCase(),zona:(row.zona||'').toLowerCase(),cat,und,cred,hero,pct:p,okU:okU?1:0,okC:okC?1:0,okH:okH?1:0,bono}[col]??0;
  } else {
    const und=parseInt(row.und_total)||0,hero=parseInt(row.und_hero)||0;
    const alias=row.suc_alias||row.suc_code||'';
    const {metaUnd,bonoBase,bonoHero,heroAplica,cat}=asesorInfoCat(alias,catDeTienda(alias));
    const cumpl=und>=metaUnd,hCumpl=heroAplica&&hero>=1,bono=!cumpl?0:(hCumpl?bonoHero:bonoBase);
    return {pos:pct(und,metaUnd),nombre:(row.nombre||'').toLowerCase(),zona:(row.zona||'').toLowerCase(),tienda:(alias).toLowerCase(),cat,und,pct:pct(und,metaUnd),hero,bono}[col]??0;
  }
}

/* ── Tabs ────────────────────────────────────────────────────── */
function showTab(name,btn){
  ['supervisor','jefe','asesor'].forEach(t=>document.getElementById('tab-'+t).classList.add('hidden'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById('tab-'+name).classList.remove('hidden');
  btn.classList.add('active');
}

/* ── Semana ──────────────────────────────────────────────────── */
async function setSemana(s, btn){
  // Recarga la página con la nueva semana en la URL para que PHP
  // regenere las últimas 4 y el desplegable correctamente.
  const url = new URL(window.location.href);
  url.searchParams.set('semana', s);
  window.location.href = url.toString();
}

async function refreshAll(){
  setApiStatus('loading','Consultando base de datos...');
  try{
    const [rS,rJ,rA]=await Promise.all([
      fetch(`portal_incentivos.php?format=json&action=supervisor&semana=${currentSemana}&anio=2026`).then(r=>r.json()),
      fetch(`portal_incentivos.php?format=json&action=jefe&semana=${currentSemana}&anio=2026`).then(r=>r.json()),
      fetch(`portal_incentivos.php?format=json&action=asesores&semana=${currentSemana}&anio=2026`).then(r=>r.json())
    ]);
    if(rS.ok) DATA.supervisor=rS.data;
    if(rJ.ok) DATA.jefe=rJ.data;
    if(rA.ok) DATA.asesores=rA.data;
    setApiStatus('ok','✓ Datos actualizados · '+new Date().toLocaleTimeString('es-HN'));
  }catch(e){
    setApiStatus('error','⚠️ Error al conectar: '+e.message);
  }
  renderAll();
}

function setApiStatus(s,msg){
  const bar=document.getElementById('as-api-bar');
  const dot=document.getElementById('as-api-dot');
  const txt=document.getElementById('as-api-msg');
  if(bar)bar.className='api-bar'+(s==='ok'?' ok':s==='error'?' error':'');
  if(dot)dot.className='api-dot '+s;
  if(txt)txt.textContent=msg;
}

/* ══ RENDER SUPERVISOR ═══════════════════════════════════════ */
function renderSupervisor(){
  const grid=document.getElementById('zona-grid');
  grid.innerHTML='';
  let tU=0,mU=0,tC=0,mC=0,tH=0,mH=0,tB=0,zOk=0;

  // Construir mapa zona (clave BD en mayúsculas) → datos live
  const zonaMap={};
  (DATA.supervisor||[]).forEach(r=>{
    const z=(r.zona||'').toUpperCase().trim();
    if(!z)return;
    if(!zonaMap[z]) zonaMap[z]={und_total:0,und_credito:0,und_hero:0};
    zonaMap[z].und_total  +=(parseInt(r.und_total)||0);
    zonaMap[z].und_credito+=(parseInt(r.und_credito)||0);
    zonaMap[z].und_hero   +=(parseInt(r.und_hero)||0);
  });

  Object.entries(ZONAS_META).forEach(([zonaKey,meta])=>{
    const live=zonaMap[zonaKey]||{und_total:0,und_credito:0,und_hero:0};
    const und=live.und_total, cred=live.und_credito, hero=live.und_hero;
    const zona=meta.label;
    const pU=pct(und,meta.und),pC=pct(cred,meta.cred),pH=pct(hero,meta.hero);
    const undOk=und>=meta.und;
    // Bono (sin saber si tiendas foco OK, mostrar sin foco por defecto)
    let bono=0;
    if(undOk){bono=700;if(cred>=meta.cred)bono+=700;if(hero>=meta.hero)bono+=1000;}
    tU+=und;mU+=meta.und;tC+=cred;mC+=meta.cred;tH+=hero;mH+=meta.hero;tB+=bono;
    if(undOk)zOk++;

    const card=document.createElement('div');card.className='zona-card';
    card.innerHTML=`
      <div class="zona-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <div><div class="zona-name">${zona}</div><div style="font-size:11px;color:var(--text-muted)">Tiendas foco: ${meta.foco.join(' · ')}</div></div>
        <div class="zona-metric"><div class="lbl">Unidades</div><div class="val" style="color:${cP(pU)}">${und}</div><div class="mt">/ ${meta.und}</div><div class="prog-wrap"><div class="prog-bar ${cCls(pU)}" style="width:${clamp(pU,0,100)}%"></div></div></div>
        <div class="zona-metric"><div class="lbl">Crédito</div><div class="val" style="color:${cP(pC)}">${cred}</div><div class="mt">/ ${meta.cred}</div><div class="prog-wrap"><div class="prog-bar ${cCls(pC)}" style="width:${clamp(pC,0,100)}%"></div></div></div>
        <div class="zona-metric"><div class="lbl">HERO</div><div class="val" style="color:${cP(pH)}">${hero}</div><div class="mt">/ ${meta.hero}</div><div class="prog-wrap"><div class="prog-bar ${cCls(pH)}" style="width:${clamp(pH,0,100)}%"></div></div></div>
        <div class="zona-metric"><div class="lbl">% Und</div><div class="val" style="color:${cP(pU)}">${pU}%</div></div>
        <div class="zona-bono"><div class="bono-amount">L. ${fmt(bono)}</div><div class="bono-lbl">bono mín semana</div></div>
      </div>
      <div class="zona-body">
        <div style="font-size:12px;color:var(--text-muted);margin-top:4px">Meta tiendas foco: <strong>${meta.metaFoco} und</strong> combinadas &nbsp;·&nbsp; Bono máx (2 foco): <span style="color:var(--verde);font-weight:700">L. ${fmt(undOk?(1500+(cred>=meta.cred?1500:0)+(hero>=meta.hero?2000:0)):0)}</span></div>
      </div>`;
    grid.appendChild(card);
  });

  setText('sup-und-tot',`${tU}/${mU}`);setText('sup-cred-tot',`${tC}/${mC}`);setText('sup-hero-tot',`${tH}/${mH}`);
  setText('sup-bono-tot',`L. ${fmt(tB)}`);setText('sup-zonas-ok',zOk);
  setBar('sup-und-bar',pct(tU,mU));setBar('sup-cred-bar',pct(tC,mC));setBar('sup-hero-bar',pct(tH,mH));
}

/* ══ RENDER JEFE ════════════════════════════════════════════ */
function renderJefe(){
  const tbody=document.getElementById('jefe-tbody');
  tbody.innerHTML='';
  let uOk=0,cOk=0,hOk=0,tB=0,total=0;
  const st=portalSortState.jefe;
  const rows=[...(DATA.jefe||[])].sort((a,b)=>{
    if(!st.col)return 0;
    const va=portalSortVal(a,st.col,'jefe'),vb=portalSortVal(b,st.col,'jefe');
    return(typeof va==='string'?va.localeCompare(vb,'es'):(va-vb))*st.dir;
  });

  rows.forEach(r=>{
    const nombre=(r.nombre||r.suc_code||'').trim();
    const nu=nombre.toUpperCase();
    if(nu.includes('DCR')||nu.includes('CORPORATIVO')) return;
    total++;
    const und=parseInt(r.und_total)||0,cred=parseInt(r.und_credito)||0,hero=parseInt(r.und_hero)||0;
    const zona=(r.zona||'').trim();
    const cat=catDeTienda(nombre);
    const m=metasJefe(nombre);
    const p=pct(und,m.metaUnd);
    const okU=und>=m.metaUnd,okC=okU&&cred>=m.metaCred,okH=okU&&m.metaHero>0&&hero>=m.metaHero;
    let bono=0;if(okU){bono=m.montoUnd;if(okC)bono+=m.montoCred;if(okH)bono+=m.montoHero;}
    if(okU)uOk++;if(okC)cOk++;if(okH)hOk++;tB+=bono;

    const tr=document.createElement('tr');
    const zonaDB=(zona||'').toUpperCase().trim();
    tr.dataset.zona=zonaDB;
    tr.dataset.estado=okU?'cumple':'no-cumple';
    tr.dataset.nombre=nombre.toLowerCase();
    tr.innerHTML=`
      <td style="font-size:13px;font-weight:600">${nombre}</td>
      <td style="font-size:11px;color:var(--text-muted)">${zonaDisplay(zona)||'—'}</td>
      <td><span class="cat-badge cat-${cat}">${cat}</span></td>
      <td><span style="font-weight:700;color:${cP(p)}">${und}</span><span style="font-size:10px;color:var(--text-muted)"> /${m.metaUnd}</span><div class="prog-wrap"><div class="prog-bar ${cCls(p)}" style="width:${clamp(p,0,100)}%"></div></div></td>
      <td><span style="color:${okC?'var(--amarillo)':'#ccc'}">${cred}</span><span style="font-size:10px;color:var(--text-muted)"> /${m.metaCred}</span></td>
      <td>${m.metaHero>0?`<span style="color:${okH?'#ff7070':'#ccc'}">${hero}</span><span style="font-size:10px;color:var(--text-muted)"> /${m.metaHero}</span>`:'<span class="status-chip s-nd">N/A</span>'}</td>
      <td><span style="font-weight:700;color:${cP(p)}">${p}%</span></td>
      <td>${chip(okU&&und>0)}</td><td>${chip(okC&&und>0)}</td>
      <td>${m.metaHero>0?chip(okH&&und>0):'<span class="status-chip s-nd">N/A</span>'}</td>
      <td class="bono-cell">L. ${fmt(bono)}</td>`;
    tbody.appendChild(tr);
  });

  setText('jefe-und-ok',uOk);setText('jefe-cred-ok',cOk);setText('jefe-hero-ok',hOk);
  setText('jefe-bono-tot',`L. ${fmt(tB)}`);setText('jefe-total-sub',`de ${total} tiendas`);
  filterJefe();
}

function filterJefe(){
  const s=(document.getElementById('jefe-search')?.value||'').toLowerCase();
  const z=(document.getElementById('jefe-zona')?.value||'').toUpperCase();
  const e=document.getElementById('jefe-estado')?.value||'';
  document.querySelectorAll('#jefe-tbody tr').forEach(tr=>{
    const ok=(!s||tr.dataset.nombre?.includes(s))&&(!z||tr.dataset.zona===z)&&(!e||tr.dataset.estado===e);
    tr.classList.toggle('hidden',!ok);
  });
}

/* ══ RENDER ASESOR ══════════════════════════════════════════ */
function renderAsesor(){
  const tbody=document.getElementById('as-tbody');
  tbody.innerHTML='';
  let tU=0,tB=0,conBono=0;

  const enriched=(DATA.asesores||[]).filter(r=>{
    const c=(r.cod||'').toUpperCase(),n=(r.nombre||'').toUpperCase(),z=(r.zona||'').toUpperCase();
    return !c.includes('DCR')&&!n.includes('DCR')&&!z.includes('CORPORATIVO')&&!n.includes('CORPORATIVO');
  }).map(r=>{
    const und=parseInt(r.und_total)||0,hero=parseInt(r.und_hero)||0;
    const alias=r.suc_alias||r.suc_code||'';
    const cat=catDeTienda(alias);
    const info=asesorInfoCat(alias,cat);
    const metaCumpl=und>=info.meta;
    const heroCumpl=info.heroOk&&hero>=1;
    const bono=!metaCumpl?0:(heroCumpl?info.hero:info.base);
    return{...r,und,hero,metaUnd:info.meta,cat,bono,metaCumpl,heroCumpl,heroOk:info.heroOk};
  });

  const stAs=portalSortState.as;
  enriched.sort((a,b)=>{
    if(stAs.col){
      const va=portalSortVal({...a,und_total:a.und,und_hero:a.hero,suc_alias:a.suc_alias||a.suc_code},stAs.col,'as');
      const vb=portalSortVal({...b,und_total:b.und,und_hero:b.hero,suc_alias:b.suc_alias||b.suc_code},stAs.col,'as');
      return(typeof va==='string'?va.localeCompare(vb,'es'):(va-vb))*stAs.dir;
    }
    if(b.metaCumpl!==a.metaCumpl) return b.metaCumpl-a.metaCumpl;
    return(b.und/b.metaUnd)-(a.und/a.metaUnd);
  });

  enriched.forEach((r,i)=>{
    tU+=r.und;tB+=r.bono;if(r.metaCumpl)conBono++;
    const p=pct(r.und,r.metaUnd),pos=i+1;
    const pb=pos===1?'pos-1':pos===2?'pos-2':pos===3?'pos-3':'pos-n';
    const icon=pos<=3?['🥇','🥈','🥉'][pos-1]:pos;
    const tr=document.createElement('tr');
    tr.dataset.zona=(r.zona||'').toUpperCase().trim();
    tr.dataset.estado=r.metaCumpl?'con-bono':'sin-bono';
    tr.dataset.nombre=(r.nombre||'').toLowerCase();
    tr.innerHTML=`
      <td><span class="pos-badge ${pb}">${icon}</span></td>
      <td><div style="font-weight:600;font-size:13px">${r.nombre||'—'}</div><div style="font-size:11px;color:var(--text-muted)">${r.cod||''}</div></td>
      <td style="font-size:11px;color:var(--text-muted)">${zonaDisplay(r.zona)||'—'}</td>
      <td style="font-size:12px">${r.suc_alias||r.suc_code||'—'}</td>
      <td><span class="cat-badge cat-${r.cat}">${r.cat}</span></td>
      <td><span style="font-weight:700;color:${cP(p)}">${r.und}</span><span style="font-size:10px;color:var(--text-muted)"> /${r.metaUnd}</span><div class="prog-wrap"><div class="prog-bar ${cCls(p)}" style="width:${clamp(p,0,100)}%"></div></div></td>
      <td><span style="font-weight:700;color:${cP(p)}">${p}%</span></td>
      <td>${r.heroOk?chip(r.heroCumpl):'<span class="status-chip s-nd">N/A</span>'}</td>
      <td style="text-align:right;font-weight:700;color:${r.bono>0?'var(--amarillo)':'#888'}">L. ${fmt(r.bono)}</td>`;
    tbody.appendChild(tr);
  });

  setText('as-total',enriched.length);setText('as-total-sub',`${enriched.length} asesores activos`);
  setText('as-und',tU);setText('as-con-bono',conBono);setText('as-bono-tot',`L. ${fmt(tB)}`);
  filterAsesor();
}

function filterAsesor(){
  const s=(document.getElementById('as-search')?.value||'').toLowerCase();
  const z=(document.getElementById('as-zona')?.value||'').toUpperCase();
  const e=document.getElementById('as-estado')?.value||'';
  document.querySelectorAll('#as-tbody tr').forEach(tr=>{
    const ok=(!s||tr.dataset.nombre?.includes(s))&&(!z||tr.dataset.zona===z)&&(!e||tr.dataset.estado===e);
    tr.classList.toggle('hidden',!ok);
  });
}

/* ═══════════════════════════════════════════
   EXPORTAR A EXCEL (SheetJS)
═══════════════════════════════════════════ */
function xlsxDownload(rows, cols, filename){
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet([cols, ...rows]);
  // Ancho de columnas automático
  ws['!cols'] = cols.map((_,i)=>{
    const max = Math.max(cols[i].length, ...rows.map(r=>(r[i]??'').toString().length));
    return {wch: Math.min(max+2, 40)};
  });
  XLSX.utils.book_append_sheet(wb, ws, 'Datos');
  XLSX.writeFile(wb, filename);
}

function exportSuper(){
  const sem = currentSemana;
  const cols = ['Zona','Und. Real','Meta Und','% Und','Créd. Real','Meta Créd','% Créd','HERO Real','Meta HERO','% HERO','Bono (Lps)'];
  const rows = [];
  const zonaMap2={};
  (DATA.supervisor||[]).forEach(r=>{
    const z=(r.zona||'').toUpperCase().trim();
    if(!z)return;
    if(!zonaMap2[z]) zonaMap2[z]={und_total:0,und_credito:0,und_hero:0};
    zonaMap2[z].und_total  +=(parseInt(r.und_total)||0);
    zonaMap2[z].und_credito+=(parseInt(r.und_credito)||0);
    zonaMap2[z].und_hero   +=(parseInt(r.und_hero)||0);
  });
  Object.entries(ZONAS_META).forEach(([k,meta])=>{
    const live=zonaMap2[k]||{und_total:0,und_credito:0,und_hero:0};
    const und=live.und_total,cred=live.und_credito,hero=live.und_hero;
    const undOk=und>=meta.und;
    let bono=0;if(undOk){bono=700;if(cred>=meta.cred)bono+=700;if(hero>=meta.hero)bono+=1000;}
    rows.push([meta.label,und,meta.und,pct(und,meta.und)+'%',cred,meta.cred,pct(cred,meta.cred)+'%',hero,meta.hero,pct(hero,meta.hero)+'%',bono]);
  });
  xlsxDownload(rows, cols, `Incentivos_Supervisor_S${sem}_2026.xlsx`);
}

function exportJefe(){
  const sem = currentSemana;
  const cols = ['Tienda','Zona','Cat.','Und. Real','Meta Und','Créd. Real','Meta Créd','HERO Real','Meta HERO','% Und','✓ Und','✓ Créd','✓ HERO','Bono (Lps)'];
  const rows = [];
  (DATA.jefe||[]).forEach(r=>{
    const nombre=(r.nombre||r.suc_code||'').trim();
    const nu=nombre.toUpperCase();
    if(nu.includes('DCR')||nu.includes('CORPORATIVO')) return;
    const und=parseInt(r.und_total)||0,cred=parseInt(r.und_credito)||0,hero=parseInt(r.und_hero)||0;
    const zona=zonaDisplay(r.zona||'');
    const m=metasJefe(nombre);
    const p=pct(und,m.metaUnd);
    const okU=und>=m.metaUnd,okC=okU&&cred>=m.metaCred,okH=okU&&m.metaHero>0&&hero>=m.metaHero;
    let bono=0;if(okU){bono=m.montoUnd;if(okC)bono+=m.montoCred;if(okH)bono+=m.montoHero;}
    rows.push([nombre,zona,catDeTienda(nombre),und,m.metaUnd,cred,m.metaCred,hero,m.metaHero,p+'%',okU?'Sí':'No',okC?'Sí':'No',(m.metaHero>0?(okH?'Sí':'No'):'N/A'),bono]);
  });
  xlsxDownload(rows, cols, `Incentivos_JefeTienda_S${sem}_2026.xlsx`);
}

function exportAsesor(){
  const sem = currentSemana;
  const cols = ['#','Asesor','Código','Zona','Tienda','Cat.','Und. Real','Meta Und','% Und','HERO/DUAL','Bono (Lps)'];
  const rows = [];
  const enriched=(DATA.asesores||[]).filter(r=>{
    const c=(r.cod||'').toUpperCase(),n=(r.nombre||'').toUpperCase(),z=(r.zona||'').toUpperCase();
    return !c.includes('DCR')&&!n.includes('DCR')&&!z.includes('CORPORATIVO')&&!n.includes('CORPORATIVO');
  }).map(r=>{
    const und=parseInt(r.und_total)||0,hero=parseInt(r.und_hero)||0;
    const alias=r.suc_alias||r.suc_code||'';
    const cat=catDeTienda(alias);
    const info=asesorInfoCat(alias,cat);
    const metaCumpl=und>=info.meta;
    const heroCumpl=info.heroOk&&hero>=1;
    const bono=!metaCumpl?0:(heroCumpl?info.hero:info.base);
    return{...r,und,hero,metaUnd:info.meta,cat,bono,metaCumpl,heroCumpl,heroOk:info.heroOk};
  });
  enriched.sort((a,b)=>{
    if(b.metaCumpl!==a.metaCumpl) return b.metaCumpl-a.metaCumpl;
    return(b.und/b.metaUnd)-(a.und/a.metaUnd);
  });
  enriched.forEach((r,i)=>{
    const p=pct(r.und,r.metaUnd);
    const heroStatus=!r.heroOk?'N/A':(r.heroCumpl?'Sí':'No');
    rows.push([i+1,r.nombre||'',r.cod||'',zonaDisplay(r.zona||''),r.suc_alias||'',r.cat,r.und,r.metaUnd,p+'%',heroStatus,r.bono]);
  });
  xlsxDownload(rows, cols, `Incentivos_Asesores_S${sem}_2026.xlsx`);
}

/* ── Init ────────────────────────────────────────────────── */
function renderAll(){renderSupervisor();renderJefe();renderAsesor();}
renderAll();
// Auto-refresh cada 10 minutos
setInterval(()=>refreshAll(),10*60*1000);
</script>
</body>
</html>
