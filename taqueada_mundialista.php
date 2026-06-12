<?php
/**
 * Taqueada Mundialista — Seguimiento Semana 24
 * Incentivo: 2 tiendas más grandes SPS · Meta 25 unidades · Jun 8-13 2026
 *
 * Tiendas:
 *   RSPS01 → Sucursal Movesa SPS Principal
 *   SUC01  → Sucursal Movesa SPS Las Acacias
 */
error_reporting(0);
ini_set('display_errors', 0);

// ─── Configuración ────────────────────────────────────────────────────────────
const META        = 25;
const SEMANA      = 24;
const FECHA_INI   = '2026-06-08';
const FECHA_FIN   = '2026-06-13';
const SUC_PRINCIPAL = 'RSPS01';
const SUC_ACACIAS   = 'SUC01';

// ─── Días de la semana ────────────────────────────────────────────────────────
$dias = [
    ['label'=>'LUN', 'fecha'=>'2026-06-08', 'num'=>'8 Jun'],
    ['label'=>'MAR', 'fecha'=>'2026-06-09', 'num'=>'9 Jun'],
    ['label'=>'MIÉ', 'fecha'=>'2026-06-10', 'num'=>'10 Jun'],
    ['label'=>'JUE', 'fecha'=>'2026-06-11', 'num'=>'11 Jun'],
    ['label'=>'VIE', 'fecha'=>'2026-06-12', 'num'=>'12 Jun'],
    ['label'=>'SÁB', 'fecha'=>'2026-06-13', 'num'=>'13 Jun'],
];

// Índice del día de hoy (0=Lun … 5=Sáb, -1=fuera del rango)
$hoy = date('Y-m-d');
$todayIdx = -1;
foreach ($dias as $i => $d) {
    if ($d['fecha'] === $hoy) { $todayIdx = $i; break; }
}

// ─── Conexión DB (misma que el resto del proyecto) ────────────────────────────
require_once __DIR__ . '/app/Core/Database.php';
$pdo        = \app\Core\Database::getInstance()->getConnection();
$dbError    = \app\Core\Database::getInstance()->getLastError();
$dbOk       = ($pdo !== null);
$generadoAt = date('d/m/Y H:i:s');

// ─── Datos base vacíos ────────────────────────────────────────────────────────
$ventasDia = [
    SUC_PRINCIPAL => array_fill(0, 6, null),
    SUC_ACACIAS   => array_fill(0, 6, null),
];
$nombreTienda = [
    SUC_PRINCIPAL => 'MOVESA PRINCIPAL',
    SUC_ACACIAS   => 'MOVESA ACACIAS',
];

// ─── Consulta: ventas diarias semana 24 por tienda ────────────────────────────
if ($dbOk) {
    try {
        $sql = "
            SELECT
                T0.SUC_CODE,
                ISNULL(T7.WHSNAME, T0.SUC_CODE)             AS TIENDA,
                CONVERT(VARCHAR(10), T0.DOCDATE, 120)        AS FECHA,
                SUM(CONVERT(INT, T0.QUANTITY))               AS UNIDADES
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
            LEFT JOIN MOVESA..OWHS AS T7
                ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE T0.DOCDATE BETWEEN :ini AND :fin
              AND T0.SUC_CODE IN (:suc1, :suc2)
              AND T0.CANAL IN ('CD','TELEVENTAS')
            GROUP BY T0.SUC_CODE, T7.WHSNAME,
                     CONVERT(VARCHAR(10), T0.DOCDATE, 120)
            ORDER BY T0.SUC_CODE, FECHA
        ";
        $stmt = $pdo->prepare($sql);
        $ini  = FECHA_INI;
        $fin  = FECHA_FIN;
        $s1   = SUC_PRINCIPAL;
        $s2   = SUC_ACACIAS;
        $stmt->bindParam(':ini',  $ini);
        $stmt->bindParam(':fin',  $fin);
        $stmt->bindParam(':suc1', $s1);
        $stmt->bindParam(':suc2', $s2);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $suc   = trim($row['SUC_CODE']);
            $fecha = trim($row['FECHA']);
            $uds   = (int)$row['UNIDADES'];
            // Actualizar nombre real
            if (isset($nombreTienda[$suc])) {
                // Usar nombre real de DB si tiene algo útil
                $nomDb = strtoupper(trim($row['TIENDA']));
                // Solo sobreescribir si contiene PRINCIPAL o ACACIAS
                if (strpos($nomDb, 'PRINCIPAL') !== false) $nombreTienda[$suc] = 'MOVESA PRINCIPAL';
                if (strpos($nomDb, 'ACACIA') !== false)    $nombreTienda[$suc] = 'MOVESA ACACIAS';
            }
            // Mapear fecha a índice de día
            foreach ($dias as $i => $d) {
                if ($d['fecha'] === $fecha) {
                    $ventasDia[$suc][$i] = $uds;
                    break;
                }
            }
        }
    } catch (\Exception $e) {
        $dbError = $e->getMessage();
        $dbOk    = false;
    }
}

// ─── Totales y porcentajes ────────────────────────────────────────────────────
function sumarVentas(array $v): int {
    return array_sum(array_filter($v, function($x) { return $x !== null; }));
}

$totP   = sumarVentas($ventasDia[SUC_PRINCIPAL]);
$totA   = sumarVentas($ventasDia[SUC_ACACIAS]);
$pctP   = min(100, $totP > 0 ? round($totP / META * 100) : 0);
$pctA   = min(100, $totA > 0 ? round($totA / META * 100) : 0);
$liderP = ($totP >= $totA);
$liderA = ($totA >= $totP);

// Días transcurridos (días con al menos un registro entre las dos tiendas)
$diasConDatos = 0;
foreach ($dias as $i => $d) {
    if ($ventasDia[SUC_PRINCIPAL][$i] !== null || $ventasDia[SUC_ACACIAS][$i] !== null) {
        $diasConDatos++;
    }
}

// Max para escala del gráfico de barras
$maxVal = 1;
foreach ([SUC_PRINCIPAL, SUC_ACACIAS] as $s) {
    foreach ($ventasDia[$s] as $v) {
        if ($v !== null && $v > $maxVal) $maxVal = $v;
    }
}

// Días restantes
$endTs   = strtotime(FECHA_FIN . ' 23:59:59');
$nowTs   = time();
$diasRest = max(0, (int)ceil(($endTs - $nowTs) / 86400));

// JSON para JS (auto-render sin AJAX)
function barH(int $val, int $max): int {
    return $max > 0 ? max(4, (int)round($val / $max * 96)) : 4;
}

// ─── Helper: celda de día ─────────────────────────────────────────────────────
function celdaDia(array $ventasDia, string $suc, int $i, int $todayIdx): string {
    $v       = $ventasDia[$suc][$i];
    $isToday = ($i === $todayIdx);
    $hasVal  = ($v !== null);
    $cls     = 'td-day-cell' . ($hasVal ? ' has-value' : '') . ($isToday ? ' today-cell' : '');
    $txt     = $hasVal ? $v : '—';
    return "<td class=\"$cls\" data-day=\"$i\">$txt</td>";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="1800"><!-- Auto-recarga cada 30 min -->
<title>Taqueada Mundialista — MOVESA Semana <?= SEMANA ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;600;700&family=Roboto:wght@400;700&display=swap');

* { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior:smooth; }
body { background:#0a0a0a; font-family:'Roboto',sans-serif; color:white; min-width:320px; }

/* ── Botón actualizar flotante ───────────────────────────────────── */
.refresh-btn {
  position:fixed; top:16px; right:16px; z-index:1000;
  background:linear-gradient(135deg,#cc0000,#880000);
  color:white; border:none; border-radius:30px;
  padding:10px 22px; font-family:'Oswald',sans-serif;
  font-size:13px; letter-spacing:3px; text-transform:uppercase;
  cursor:pointer; box-shadow:0 4px 20px rgba(204,0,0,.5);
  display:flex; align-items:center; gap:8px;
  transition:transform .15s, box-shadow .15s;
}
.refresh-btn:hover { transform:translateY(-2px); box-shadow:0 6px 24px rgba(204,0,0,.7); }
.refresh-btn:active { transform:translateY(0); }
.refresh-btn.spinning .spin-icon { animation:spin .6s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
.spin-icon { display:inline-block; font-style:normal; }
#countdown { font-size:11px; color:rgba(255,255,255,.6); letter-spacing:1px; }

/* ═══════════════════════════════════════════
   PÁGINA 1 — FLYER PROMOCIONAL
═══════════════════════════════════════════ */
.page {
  width:100%; max-width:1080px; margin:0 auto 0;
  position:relative; overflow:hidden; background:#0d0d0d;
  display:flex; flex-direction:column; align-items:center;
}
.field-bg {
  position:absolute; top:0; left:0; right:0; bottom:0;
  background:
    radial-gradient(ellipse at 50% 110%, rgba(0,120,0,.25) 0%, transparent 65%),
    linear-gradient(180deg, #0a0a14 0%, #0d1a0d 40%, #0a1408 70%, #060d06 100%);
  z-index:0;
}
.field-lines { position:absolute; bottom:0; left:0; right:0; height:26%; z-index:1; opacity:.18; }
.stars {
  position:absolute; top:0; left:0; right:0; bottom:0; z-index:1;
  background-image:
    radial-gradient(1px 1px at 10% 15%,white,transparent),
    radial-gradient(1px 1px at 25% 8%,white,transparent),
    radial-gradient(1px 1px at 40% 20%,white,transparent),
    radial-gradient(1px 1px at 60% 5%,white,transparent),
    radial-gradient(1px 1px at 75% 18%,white,transparent),
    radial-gradient(1.5px 1.5px at 15% 30%,rgba(255,255,255,.7),transparent),
    radial-gradient(1px 1px at 85% 35%,rgba(255,255,255,.5),transparent);
}
.corner { position:absolute; width:clamp(40px,6vw,80px); height:clamp(40px,6vw,80px); z-index:10; }
.corner-tl { top:15px; left:15px; border-top:4px solid #cc0000; border-left:4px solid #cc0000; }
.corner-tr { top:15px; right:15px; border-top:4px solid #cc0000; border-right:4px solid #cc0000; }
.corner-bl { bottom:15px; left:15px; border-bottom:4px solid #cc0000; border-left:4px solid #cc0000; }
.corner-br { bottom:15px; right:15px; border-bottom:4px solid #cc0000; border-right:4px solid #cc0000; }

.flyer-content {
  position:relative; z-index:5; width:100%;
  display:flex; flex-direction:column; align-items:center;
  padding:clamp(20px,3vw,40px) clamp(20px,5vw,80px) clamp(30px,4vw,60px);
}

.brand-name-hero { text-align:center; margin-bottom:6px; line-height:1; }
.brand-name-hero .brand-movesa {
  font-family:'Bebas Neue',sans-serif; font-size:clamp(48px,7vw,90px); color:white;
  letter-spacing:clamp(6px,1vw,14px); display:block;
  text-shadow:3px 3px 0 #cc0000, 6px 6px 0 rgba(204,0,0,.3), 0 0 40px rgba(204,0,0,.5);
}
.brand-name-hero .brand-mundial {
  font-family:'Bebas Neue',sans-serif; font-size:clamp(32px,5vw,60px); color:#ffdd00;
  letter-spacing:clamp(8px,1.5vw,18px); display:block;
  text-shadow:2px 2px 0 rgba(180,130,0,.6), 0 0 30px rgba(255,221,0,.4);
  margin-top:-6px;
}

.week-badge {
  background:linear-gradient(135deg,#cc0000,#990000);
  border:2px solid rgba(255,255,255,.3); border-radius:30px;
  padding:7px 20px; font-family:'Oswald',sans-serif; font-size:clamp(11px,1.4vw,16px);
  font-weight:600; letter-spacing:3px; text-transform:uppercase;
  margin-bottom:14px; box-shadow:0 4px 20px rgba(204,0,0,.5);
}
.main-title {
  font-family:'Bebas Neue',sans-serif; font-size:clamp(60px,10vw,120px); line-height:.95;
  text-align:center; color:white;
  text-shadow:0 0 30px rgba(204,0,0,.8), 4px 4px 0 #cc0000, 8px 8px 0 rgba(204,0,0,.3);
  letter-spacing:4px;
}
.title-accent { color:#ff2222; -webkit-text-stroke:1px #cc0000; }
.emoji-row { font-size:clamp(28px,4.5vw,52px); margin:10px 0; letter-spacing:8px; filter:drop-shadow(0 0 10px rgba(255,200,0,.6)); }
.subtitle { font-family:'Oswald',sans-serif; font-size:clamp(14px,2.2vw,26px); color:#ffdd00; text-align:center; letter-spacing:4px; text-transform:uppercase; margin-bottom:20px; }
.divider { width:80%; height:2px; background:linear-gradient(90deg,transparent,#cc0000,#ffdd00,#cc0000,transparent); margin:8px 0 20px; }

.mechanic-box {
  background:rgba(0,0,0,.65); border:1px solid rgba(204,0,0,.4); border-radius:20px;
  padding:clamp(16px,2.5vw,32px) clamp(20px,4vw,56px);
  width:92%; text-align:center; backdrop-filter:blur(4px); margin-bottom:18px;
}
.mechanic-title { font-family:'Oswald',sans-serif; font-size:12px; letter-spacing:5px; color:#cc0000; text-transform:uppercase; margin-bottom:12px; }
.mechanic-text { font-family:'Oswald',sans-serif; font-size:clamp(14px,1.8vw,22px); color:white; line-height:1.7; }
.mechanic-text span { color:#ffdd00; font-weight:700; }
.mechanic-text .red { color:#ff4444; font-weight:700; }

.prize-box {
  background:linear-gradient(135deg,rgba(204,0,0,.3),rgba(180,0,0,.15));
  border:2px solid rgba(204,0,0,.6); border-radius:20px;
  padding:clamp(14px,2vw,26px) clamp(20px,4vw,56px);
  width:92%; text-align:center; margin-bottom:18px; position:relative; overflow:hidden;
}
.prize-box::before { content:''; position:absolute; top:0; left:0; right:0; height:2px; background:linear-gradient(90deg,transparent,#ffdd00,transparent); }
.prize-label { font-family:'Oswald',sans-serif; font-size:12px; letter-spacing:6px; color:#ffdd00; text-transform:uppercase; margin-bottom:8px; }
.prize-title { font-family:'Bebas Neue',sans-serif; font-size:clamp(32px,5vw,64px); color:white; letter-spacing:3px; line-height:1; }
.prize-subtitle { font-family:'Roboto',sans-serif; font-size:14px; color:rgba(255,255,255,.7); margin-top:6px; }

.stores-row { display:flex; gap:clamp(10px,1.5vw,20px); width:92%; margin-bottom:18px; }
.store-card { flex:1; background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.15); border-radius:14px; padding:clamp(12px,1.5vw,20px); text-align:center; position:relative; overflow:hidden; }
.store-card::after { content:''; position:absolute; bottom:0; left:0; right:0; height:3px; background:linear-gradient(90deg,#cc0000,#ff4444); }
.store-flag { font-size:clamp(18px,2.5vw,28px); margin-bottom:6px; }
.store-name { font-family:'Oswald',sans-serif; font-size:clamp(13px,1.6vw,18px); font-weight:700; letter-spacing:1px; }
.store-label { font-size:10px; color:rgba(255,255,255,.5); letter-spacing:2px; text-transform:uppercase; margin-top:2px; }
.vs-badge { display:flex; align-items:center; justify-content:center; width:46px; flex-shrink:0; }
.vs-text { font-family:'Bebas Neue',sans-serif; font-size:32px; color:#cc0000; }

.dates-bar {
  background:rgba(204,0,0,.15); border:1px solid rgba(204,0,0,.3); border-radius:50px;
  padding:10px clamp(18px,3vw,40px); font-family:'Oswald',sans-serif;
  font-size:clamp(13px,1.6vw,18px); letter-spacing:2px; margin-bottom:16px; text-align:center;
}
.dates-bar span { color:#ffdd00; font-weight:700; }

.goal-row { display:flex; gap:clamp(8px,1.2vw,16px); margin-bottom:16px; flex-wrap:wrap; justify-content:center; }
.goal-badge { background:linear-gradient(135deg,#cc0000,#880000); border-radius:12px; padding:clamp(10px,1.2vw,16px) clamp(16px,2.5vw,32px); text-align:center; box-shadow:0 4px 20px rgba(204,0,0,.4); }
.goal-num { font-family:'Bebas Neue',sans-serif; font-size:clamp(36px,4.5vw,54px); line-height:1; }
.goal-label { font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:3px; color:rgba(255,255,255,.8); text-transform:uppercase; }

.wc-stamp { position:absolute; top:100px; right:clamp(10px,2vw,30px); width:clamp(60px,8vw,100px); height:clamp(60px,8vw,100px); background:rgba(0,0,0,.4); border:2px solid rgba(255,221,0,.4); border-radius:50%; display:flex; flex-direction:column; align-items:center; justify-content:center; z-index:6; font-size:clamp(20px,3vw,36px); }
.wc-stamp-text { font-family:'Bebas Neue',sans-serif; font-size:9px; letter-spacing:2px; color:#ffdd00; margin-top:2px; text-align:center; }

/* ═══════════════════════════════════════════
   PÁGINA 2 — TABLA DE SEGUIMIENTO
═══════════════════════════════════════════ */
.page2 {
  width:100%; max-width:1080px; margin:0 auto 40px;
  background:#0d1117; padding-bottom:40px;
}

.p2-header {
  background:linear-gradient(135deg,#cc0000 0%,#880000 50%,#cc0000 100%);
  padding:clamp(18px,2.5vw,30px) clamp(20px,4vw,50px);
  display:flex; align-items:center; justify-content:space-between; position:relative; overflow:hidden; gap:16px;
}
.p2-header::after { content:''; position:absolute; top:0; left:0; right:0; bottom:0; background:repeating-linear-gradient(45deg,transparent,transparent 20px,rgba(255,255,255,.03) 20px,rgba(255,255,255,.03) 40px); }
.p2-header-left { position:relative; z-index:2; }
.p2-header-title { font-family:'Bebas Neue',sans-serif; font-size:clamp(28px,4vw,50px); letter-spacing:3px; color:white; text-shadow:2px 2px 0 rgba(0,0,0,.4); }
.p2-header-sub { font-family:'Oswald',sans-serif; font-size:clamp(10px,1.2vw,14px); letter-spacing:3px; color:rgba(255,255,255,.8); text-transform:uppercase; }

.p2-week-strip {
  background:#111820; padding:12px clamp(16px,3vw,50px);
  display:flex; align-items:center; justify-content:space-between;
  border-bottom:1px solid rgba(255,255,255,.08); flex-wrap:wrap; gap:8px;
}
.p2-week-label { font-family:'Oswald',sans-serif; font-size:11px; letter-spacing:3px; color:rgba(255,255,255,.5); text-transform:uppercase; }
.p2-week-value { font-family:'Oswald',sans-serif; font-size:13px; color:#ffdd00; letter-spacing:2px; }

.p2-meta-row {
  background:rgba(204,0,0,.08); border-bottom:1px solid rgba(204,0,0,.2);
  padding:10px clamp(16px,3vw,50px); display:flex; gap:20px; align-items:center; flex-wrap:wrap;
}
.p2-meta-item { display:flex; align-items:center; gap:8px; }
.p2-meta-dot { width:9px; height:9px; border-radius:50%; background:#cc0000; box-shadow:0 0 6px rgba(204,0,0,.6); flex-shrink:0; }
.p2-meta-text { font-family:'Oswald',sans-serif; font-size:12px; color:rgba(255,255,255,.7); letter-spacing:1px; }
.p2-meta-text strong { color:white; font-size:14px; }

/* DB + countdown status bar */
.status-bar {
  margin:10px clamp(16px,3vw,50px) 0;
  padding:8px 18px; border-radius:8px; font-family:'Oswald',sans-serif;
  font-size:12px; letter-spacing:1px;
  display:flex; align-items:center; gap:10px; flex-wrap:wrap;
}
.status-bar.ok  { background:rgba(0,200,100,.08); border:1px solid rgba(0,200,100,.2); color:rgba(0,200,100,.8); }
.status-bar.err { background:rgba(255,80,80,.1);  border:1px solid rgba(255,80,80,.3);  color:rgba(255,120,120,.9); }
.db-dot { width:8px; height:8px; border-radius:50%; flex-shrink:0; }
.db-dot.ok  { background:#00cc66; box-shadow:0 0 6px #00cc66; }
.db-dot.err { background:#ff4444; box-shadow:0 0 6px #ff4444; }

/* Tabla */
.standings-wrapper { padding:18px clamp(12px,3vw,50px) 10px; }
.table-scroll { overflow-x:auto; -webkit-overflow-scrolling:touch; border-radius:16px; }
.standings-section-title { font-family:'Oswald',sans-serif; font-size:11px; letter-spacing:5px; color:rgba(255,255,255,.4); text-transform:uppercase; margin-bottom:12px; display:flex; align-items:center; gap:12px; }
.standings-section-title::after { content:''; flex:1; height:1px; background:rgba(255,255,255,.1); }

.standings-table { width:100%; min-width:700px; border-collapse:separate; border-spacing:0; border-radius:16px; overflow:hidden; box-shadow:0 8px 40px rgba(0,0,0,.5); margin-bottom:24px; }
.standings-table thead tr { background:linear-gradient(90deg,#1a1a2e,#16213e); }
.standings-table thead th { padding:14px 10px; font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:2px; color:rgba(255,255,255,.5); text-transform:uppercase; text-align:center; border-bottom:1px solid rgba(255,255,255,.08); font-weight:400; white-space:nowrap; }
.standings-table thead th.th-store { text-align:left; padding-left:16px; }
.standings-table thead th.th-day { min-width:72px; }
.standings-table thead th.th-day.today { color:#ffdd00; background:rgba(255,221,0,.05); }
.day-num { display:block; font-size:16px; letter-spacing:0; color:white; line-height:1.1; margin-bottom:2px; }
.day-num.today-num { color:#ffdd00; }
.today-tag { display:inline-block; background:#cc0000; color:white; font-size:7px; padding:1px 5px; border-radius:8px; letter-spacing:1px; }

.standings-table tbody tr:nth-child(odd)  { background:rgba(255,255,255,.03); }
.standings-table tbody tr:nth-child(even) { background:rgba(0,0,0,.2); }
.standings-table tbody tr.leader { background:linear-gradient(90deg,rgba(204,0,0,.12),rgba(204,0,0,.04)); }
.standings-table tbody td { padding:18px 10px; text-align:center; border-bottom:1px solid rgba(255,255,255,.05); }

.td-rank { font-family:'Bebas Neue',sans-serif; font-size:26px; color:rgba(255,255,255,.3); width:44px; padding-left:14px !important; }
.td-rank.rank-1 { color:#ffdd00; text-shadow:0 0 10px rgba(255,221,0,.5); }
.td-store { text-align:left !important; padding-left:12px !important; min-width:180px; }
.store-info { display:flex; align-items:center; gap:10px; }
.store-emblem { width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg,#cc0000,#880000); display:flex; align-items:center; justify-content:center; font-size:17px; box-shadow:0 0 10px rgba(204,0,0,.3); flex-shrink:0; }
.store-name-main { font-family:'Oswald',sans-serif; font-size:clamp(14px,1.6vw,20px); font-weight:700; color:white; }
.store-name-sub { font-size:10px; color:rgba(255,255,255,.4); letter-spacing:2px; text-transform:uppercase; margin-top:1px; }

.td-day-cell { font-family:'Bebas Neue',sans-serif; font-size:28px; color:rgba(255,255,255,.2); min-width:72px; }
.td-day-cell.has-value { color:white; text-shadow:0 0 8px rgba(255,255,255,.15); }
.td-day-cell.today-cell { background:rgba(255,221,0,.05); border-left:1px solid rgba(255,221,0,.15); border-right:1px solid rgba(255,221,0,.15); }
.td-total { font-family:'Bebas Neue',sans-serif; font-size:34px; color:white; min-width:68px; white-space:nowrap; }
.td-total.leading { color:#ffdd00; text-shadow:0 0 14px rgba(255,221,0,.4); }

.progress-cell { min-width:140px; padding:10px 12px !important; }
.progress-bar-wrap { background:rgba(255,255,255,.08); border-radius:20px; height:10px; overflow:hidden; margin-bottom:4px; }
.progress-bar-fill { height:100%; border-radius:20px; background:linear-gradient(90deg,#cc0000,#ff4444); box-shadow:0 0 6px rgba(204,0,0,.4); transition:width .5s ease; }
.progress-bar-fill.blue { background:linear-gradient(90deg,#2255cc,#4488ff); box-shadow:0 0 6px rgba(68,136,255,.4); }
.progress-pct { font-family:'Oswald',sans-serif; font-size:11px; color:rgba(255,255,255,.5); text-align:right; }

.td-status { min-width:110px; }
.status-chip { display:inline-block; padding:4px 12px; border-radius:20px; font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:2px; text-transform:uppercase; white-space:nowrap; }
.status-active  { background:rgba(0,200,100,.15); color:#00c864; border:1px solid rgba(0,200,100,.3); }
.status-leading { background:rgba(255,221,0,.15); color:#ffdd00; border:1px solid rgba(255,221,0,.3); }
.status-done    { background:rgba(0,200,100,.25); color:#00ff88; border:1px solid rgba(0,200,100,.5); }

/* Resumen */
.summary-row { display:flex; gap:clamp(10px,1.5vw,20px); padding:0 clamp(12px,3vw,50px) 18px; flex-wrap:wrap; }
.summary-card { flex:1; min-width:140px; background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08); border-radius:14px; padding:16px 18px; position:relative; overflow:hidden; }
.summary-card::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; background:linear-gradient(90deg,#cc0000,#ff4444); }
.summary-card.gold::before  { background:linear-gradient(90deg,#ffaa00,#ffdd00); }
.summary-card.green::before { background:linear-gradient(90deg,#00aa44,#00cc66); }
.sc-label { font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:3px; color:rgba(255,255,255,.4); text-transform:uppercase; margin-bottom:6px; }
.sc-value { font-family:'Bebas Neue',sans-serif; font-size:clamp(36px,4vw,50px); color:white; line-height:1; }
.sc-sub { font-family:'Roboto',sans-serif; font-size:11px; color:rgba(255,255,255,.4); margin-top:3px; }

/* Gráfico */
.chart-section { padding:0 clamp(12px,3vw,50px) 20px; }
.chart-box { background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.06); border-radius:14px; padding:20px 24px; }
.chart-title { font-family:'Oswald',sans-serif; font-size:11px; letter-spacing:4px; color:rgba(255,255,255,.4); text-transform:uppercase; margin-bottom:16px; }
.chart-bars { display:flex; gap:4px; align-items:flex-end; height:110px; }
.chart-day-group { flex:1; display:flex; flex-direction:column; align-items:center; gap:5px; }
.chart-bars-pair { display:flex; gap:3px; align-items:flex-end; height:96px; }
.chart-bar { width:clamp(14px,2vw,28px); border-radius:4px 4px 0 0; min-height:4px; }
.bar-principal { background:linear-gradient(180deg,#ff4444,#cc0000); box-shadow:0 0 6px rgba(204,0,0,.4); }
.bar-acacias   { background:linear-gradient(180deg,#4488ff,#2255cc); box-shadow:0 0 6px rgba(68,136,255,.4); }
.chart-day-label { font-family:'Oswald',sans-serif; font-size:10px; color:rgba(255,255,255,.4); letter-spacing:1px; text-transform:uppercase; }
.chart-legend { display:flex; gap:20px; margin-top:14px; flex-wrap:wrap; }
.legend-item { display:flex; align-items:center; gap:7px; font-family:'Oswald',sans-serif; font-size:12px; color:rgba(255,255,255,.6); letter-spacing:1px; }
.legend-dot { width:11px; height:11px; border-radius:3px; flex-shrink:0; }

.footer-note { padding:0 clamp(12px,3vw,50px); text-align:center; font-family:'Roboto',sans-serif; font-size:11px; color:rgba(255,255,255,.25); letter-spacing:1px; line-height:1.8; }

.page-break { height:32px; background:#0a0a0a; display:flex; align-items:center; justify-content:center; }
.page-label { font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:4px; color:rgba(255,255,255,.2); }

@media (max-width:600px) {
  .goal-row { gap:8px; }
  .goal-badge { padding:10px 16px; }
  .p2-meta-row { display:none; } /* ocultar en móvil pequeño */
}

@media print {
  body { background:white; }
  .page, .page2 { page-break-after:always; }
  .page-break, .status-bar, .refresh-btn { display:none; }
}
</style>
</head>
<body>

<!-- ── Botón flotante de actualización manual ── -->
<button class="refresh-btn" onclick="doRefresh()" title="Actualizar datos ahora">
  <span class="spin-icon" id="spinIcon">↻</span>
  ACTUALIZAR
  <span id="countdown">· 30:00</span>
</button>

<!-- ══════════════════════════════════════════
     PÁGINA 1 — FLYER PROMOCIONAL
══════════════════════════════════════════ -->
<div class="page" id="page1">
  <div class="field-bg"></div>
  <div class="stars"></div>

  <svg class="field-lines" viewBox="0 0 1080 280" xmlns="http://www.w3.org/2000/svg">
    <defs>
      <linearGradient id="grassGrad" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" stop-color="#1a4a1a" stop-opacity="0"/>
        <stop offset="100%" stop-color="#1a4a1a" stop-opacity=".6"/>
      </linearGradient>
    </defs>
    <rect x="0" y="0" width="1080" height="280" fill="url(#grassGrad)"/>
    <line x1="0" y1="80" x2="1080" y2="80" stroke="white" stroke-width="2" stroke-opacity=".4"/>
    <ellipse cx="540" cy="280" rx="200" ry="140" fill="none" stroke="white" stroke-width="2" stroke-opacity=".4"/>
    <circle cx="540" cy="280" r="6" fill="white" fill-opacity=".4"/>
    <rect x="270" y="0" width="540" height="60" fill="none" stroke="white" stroke-width="1.5" stroke-opacity=".3"/>
  </svg>

  <div class="corner corner-tl"></div><div class="corner corner-tr"></div>
  <div class="corner corner-bl"></div><div class="corner corner-br"></div>
  <div class="wc-stamp"><span>⚽</span><span class="wc-stamp-text">MUNDIAL<br>2026</span></div>

  <div class="flyer-content">
    <div class="brand-name-hero">
      <span class="brand-movesa">MOVESA</span>
      <span class="brand-mundial">⚽ MUNDIAL ⚽</span>
    </div>

    <div class="week-badge">⚽ SEMANA <?= SEMANA ?> — INCENTIVO ESPECIAL ⚽</div>

    <div class="main-title">TAQUEADA<br><span class="title-accent">MUNDIALISTA</span></div>
    <div class="emoji-row">🌮 🏆 ⚽ 🌮</div>
    <div class="subtitle">¡El equipo ganador se lleva la taqueada!</div>
    <div class="divider"></div>

    <div class="mechanic-box">
      <div class="mechanic-title">📋 Mecánica del Incentivo</div>
      <div class="mechanic-text">
        La tienda con <span>mayor cumplimiento</span> sobre una meta de<br>
        <span style="font-size:32px;"><?= META ?> unidades</span> (techo mínimo)<br>
        gana una <span class="red">🌮 TAQUEADA PARA TODO EL EQUIPO 🌮</span><br>
        en la siguiente semana
      </div>
    </div>

    <div class="stores-row">
      <div class="store-card">
        <div class="store-flag">🏪</div>
        <div class="store-name">MOVESA PRINCIPAL</div>
        <div class="store-label">San Pedro Sula</div>
      </div>
      <div class="vs-badge"><div class="vs-text">VS</div></div>
      <div class="store-card">
        <div class="store-flag">🏬</div>
        <div class="store-name">MOVESA ACACIAS</div>
        <div class="store-label">San Pedro Sula</div>
      </div>
    </div>

    <div class="prize-box">
      <div class="prize-label">🏆 Premio para el ganador</div>
      <div class="prize-title">🌮 TAQUEADA PARA TODO EL EQUIPO 🌮</div>
      <div class="prize-subtitle">El equipo de la tienda con mayor % de cumplimiento se lleva la taqueada la semana siguiente</div>
    </div>

    <div class="dates-bar">
      🗓️ <span>LUNES 8</span> al <span>SÁBADO 13 de JUNIO 2026</span> · Hasta cerrar tienda
    </div>

    <div class="goal-row">
      <div class="goal-badge">
        <div class="goal-num"><?= META ?></div>
        <div class="goal-label">Unidades · Meta Mínima</div>
      </div>
      <div class="goal-badge" style="background:linear-gradient(135deg,#1a4a1a,#0d2a0d);">
        <div class="goal-num">6</div>
        <div class="goal-label">Días de Competencia</div>
      </div>
      <div class="goal-badge" style="background:linear-gradient(135deg,#4a3500,#2a1e00);">
        <div class="goal-num" style="color:#ffdd00;font-size:40px;">🌮</div>
        <div class="goal-label">Premio por Tienda</div>
      </div>
    </div>
  </div>
</div><!-- /page1 -->

<div class="page-break"><span class="page-label">— — — TABLA DE SEGUIMIENTO EN VIVO — — —</span></div>

<!-- ══════════════════════════════════════════
     PÁGINA 2 — TABLA DE SEGUIMIENTO
══════════════════════════════════════════ -->
<div class="page2" id="page2">

  <div class="p2-header">
    <div class="p2-header-left">
      <div class="p2-header-title">⚽ TABLA DE POSICIONES ⚽</div>
      <div class="p2-header-sub">Seguimiento diario · Taqueada Mundialista · Semana <?= SEMANA ?></div>
    </div>
    <div style="text-align:right; line-height:1.1; position:relative; z-index:2;">
      <div style="font-family:'Bebas Neue',sans-serif;font-size:38px;color:white;letter-spacing:6px;text-shadow:2px 2px 0 rgba(0,0,0,.4);">MOVESA</div>
      <div style="font-family:'Bebas Neue',sans-serif;font-size:22px;color:#ffdd00;letter-spacing:8px;">⚽ MUNDIAL</div>
    </div>
  </div>

  <!-- DB Status -->
  <?php if ($dbOk): ?>
    <div class="status-bar ok">
      <span class="db-dot ok"></span>
      <span>✓ BD conectada · Datos en vivo · Generado: <?= $generadoAt ?> · Auto-refresh 30 min</span>
    </div>
  <?php else: ?>
    <div class="status-bar err">
      <span class="db-dot err"></span>
      <span>⚠ Sin conexión a BD<?= $dbError ? ' — ' . htmlspecialchars(substr($dbError, 0, 120)) : '' ?></span>
    </div>
  <?php endif; ?>

  <div class="p2-week-strip">
    <div>
      <span class="p2-week-label">Período: </span>
      <span class="p2-week-value">Lunes 8 → Sábado 13 de Junio, 2026</span>
    </div>
    <div>
      <span class="p2-week-label">Meta: </span>
      <span class="p2-week-value"><?= META ?> Unidades</span>
    </div>
    <div>
      <span class="p2-week-label">Premio: </span>
      <span class="p2-week-value">🌮 Taqueada para el equipo ganador</span>
    </div>
  </div>

  <div class="p2-meta-row">
    <div class="p2-meta-item"><div class="p2-meta-dot"></div><div class="p2-meta-text"><strong>🏅 Ganador</strong> · Mayor % sobre <?= META ?> unidades</div></div>
    <div class="p2-meta-item"><div class="p2-meta-dot" style="background:#0088ff;box-shadow:0 0 8px rgba(0,136,255,.6);"></div><div class="p2-meta-text"><strong>Empate</strong> → Gana quien llegó primero a la meta</div></div>
    <div class="p2-meta-item"><div class="p2-meta-dot" style="background:#ffdd00;box-shadow:0 0 8px rgba(255,221,0,.6);"></div><div class="p2-meta-text"><strong>+<?= META ?> unidades</strong> = ¡Meta superada! 🎯</div></div>
  </div>

  <!-- Tabla -->
  <div class="standings-wrapper">
    <div class="standings-section-title">🏆 Clasificación General</div>
    <div class="table-scroll">
    <table class="standings-table">
      <thead>
        <tr>
          <th style="width:50px;">#</th>
          <th class="th-store">Tienda</th>
          <?php foreach ($dias as $i => $d):
            $isToday = ($i === $todayIdx); ?>
          <th class="th-day<?= $isToday ? ' today' : '' ?>" id="th-day-<?= $i ?>">
            <span class="day-num<?= $isToday ? ' today-num' : '' ?>"><?= $d['label'] ?></span>
            <?= $d['num'] ?>
            <?php if ($isToday): ?><br><span class="today-tag">HOY</span><?php endif; ?>
          </th>
          <?php endforeach; ?>
          <th style="min-width:80px;">TOTAL</th>
          <th style="min-width:160px;">AVANCE</th>
          <th style="min-width:120px;">STATUS</th>
        </tr>
      </thead>
      <tbody>
        <?php
        // Determinar líder para orden
        $stores = [
            ['suc' => SUC_PRINCIPAL, 'nombre' => $nombreTienda[SUC_PRINCIPAL], 'emoji' => '🏪', 'tot' => $totP, 'pct' => $pctP, 'lider' => $liderP, 'blue' => false],
            ['suc' => SUC_ACACIAS,   'nombre' => $nombreTienda[SUC_ACACIAS],   'emoji' => '🏬', 'tot' => $totA, 'pct' => $pctA, 'lider' => $liderA, 'blue' => true],
        ];
        // Ordenar por total desc
        usort($stores, function($a, $b) { return $b['tot'] - $a['tot']; });

        foreach ($stores as $rank => $st):
            $isLider = $st['lider'] && ($rank === 0 || $stores[0]['tot'] === $stores[1]['tot'] ? false : true);
            // Líder real = primera posición
            $isFirst = ($rank === 0);
        ?>
        <tr class="<?= ($isFirst && $st['tot'] > 0) || ($liderP && $st['suc']===SUC_PRINCIPAL && $totP > $totA) || ($liderA && $st['suc']===SUC_ACACIAS && $totA > $totP) ? 'leader' : '' ?>">
          <td class="td-rank <?= $isFirst && $st['tot'] > 0 && $st['tot'] >= $stores[1]['tot'] ? 'rank-1' : '' ?>"><?= $rank + 1 ?></td>
          <td class="td-store">
            <div class="store-info">
              <div class="store-emblem" <?= $st['blue'] ? 'style="background:linear-gradient(135deg,#2255cc,#113388);"' : '' ?>><?= $st['emoji'] ?></div>
              <div>
                <div class="store-name-main"><?= htmlspecialchars($st['nombre']) ?></div>
                <div class="store-name-sub">San Pedro Sula · <?= $st['blue'] ? 'Tienda #2' : 'Tienda #1' ?></div>
              </div>
            </div>
          </td>
          <?php for ($i = 0; $i < 6; $i++): echo celdaDia($ventasDia, $st['suc'], $i, $todayIdx); endfor; ?>
          <td class="td-total <?= $isFirst && $st['tot'] > 0 ? 'leading' : '' ?>"><?= $st['tot'] ?></td>
          <td class="progress-cell">
            <div class="progress-bar-wrap">
              <div class="progress-bar-fill <?= $st['blue'] ? 'blue' : '' ?>" style="width:<?= $st['pct'] ?>%;"></div>
            </div>
            <div class="progress-pct"><?= $st['pct'] ?>% / <?= META ?> uds</div>
          </td>
          <td class="td-status">
            <?php if ($st['tot'] >= META): ?>
              <span class="status-chip status-done">🏆 Meta lograda</span>
            <?php elseif ($isFirst && $st['tot'] > 0 && $stores[0]['tot'] > $stores[1]['tot']): ?>
              <span class="status-chip status-leading">↑ Líder</span>
            <?php else: ?>
              <span class="status-chip status-active">Activa</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div><!-- /table-scroll -->
    <div class="standings-section-title">🏆 Meta: <?= META ?> Unidades · <?= FECHA_INI ?> – <?= FECHA_FIN ?></div>
  </div>

  <!-- Resumen -->
  <div class="summary-row">
    <div class="summary-card">
      <div class="sc-label">Meta por Tienda</div>
      <div class="sc-value"><?= META ?></div>
      <div class="sc-sub">Unidades · Techo mínimo</div>
    </div>
    <div class="summary-card gold">
      <div class="sc-label">Días Restantes</div>
      <div class="sc-value"><?= $diasRest ?></div>
      <div class="sc-sub">Lun 8 → Sáb 13 Jun</div>
    </div>
    <div class="summary-card green">
      <div class="sc-label">Premio</div>
      <div class="sc-value" style="font-size:36px;">🌮</div>
      <div class="sc-sub">Taqueada para el equipo ganador</div>
    </div>
    <div class="summary-card">
      <div class="sc-label">Días con datos</div>
      <div class="sc-value"><?= $diasConDatos ?>/6</div>
      <div class="sc-sub">Días registrados esta semana</div>
    </div>
  </div>

  <!-- Gráfico de barras -->
  <div class="chart-section">
    <div class="chart-box">
      <div class="chart-title">📊 Ventas diarias por tienda · Datos en vivo desde DB</div>
      <div class="chart-bars">
        <?php foreach ($dias as $i => $d):
          $vP = $ventasDia[SUC_PRINCIPAL][$i] ?? 0;
          $vA = $ventasDia[SUC_ACACIAS][$i]   ?? 0;
          $hP = $maxVal > 0 ? max(4, (int)round($vP / $maxVal * 96)) : 4;
          $hA = $maxVal > 0 ? max(4, (int)round($vA / $maxVal * 96)) : 4;
        ?>
        <div class="chart-day-group">
          <div class="chart-bars-pair">
            <div class="chart-bar bar-principal" style="height:<?= $hP ?>px;" title="Principal: <?= $vP ?> uds"></div>
            <div class="chart-bar bar-acacias"   style="height:<?= $hA ?>px;" title="Acacias: <?= $vA ?> uds"></div>
          </div>
          <div class="chart-day-label"><?= $d['label'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="chart-legend">
        <div class="legend-item"><div class="legend-dot" style="background:linear-gradient(90deg,#cc0000,#ff4444);"></div>Movesa Principal</div>
        <div class="legend-item"><div class="legend-dot" style="background:linear-gradient(90deg,#2255cc,#4488ff);"></div>Movesa Acacias</div>
        <div class="legend-item" style="margin-left:auto;color:rgba(255,255,255,.3);">Meta: <?= META ?> uds · Premio: 🌮</div>
      </div>
    </div>
  </div>

  <div class="footer-note">
    MOVESA · Incentivo Semana <?= SEMANA ?> · Taqueada Mundialista · 8 al 13 de Junio 2026<br>
    Datos en vivo · DB: <?= $dbOk ? '✓ Conectada' : '✗ Sin conexión' ?> · Generado: <?= $generadoAt ?> · Auto-refresh cada 5 min
  </div>

</div><!-- /page2 -->

<script>
// ── Botón de actualización manual con countdown ──────────────────────────────
const REFRESH_SEC = 1800; // 30 minutos
let remaining = REFRESH_SEC;
let timer;

function pad(n) { return String(n).padStart(2,'0'); }

function tick() {
  remaining--;
  if (remaining <= 0) { doRefresh(); return; }
  const m = Math.floor(remaining / 60);
  const s = remaining % 60;
  const el = document.getElementById('countdown');
  if (el) el.textContent = '· ' + pad(m) + ':' + pad(s);
}

function doRefresh() {
  const btn = document.querySelector('.refresh-btn');
  if (btn) btn.classList.add('spinning');
  // Pequeño delay visual antes de recargar
  setTimeout(() => location.reload(), 300);
}

// Arrancar countdown
timer = setInterval(tick, 1000);
</script>
</body>
</html>
