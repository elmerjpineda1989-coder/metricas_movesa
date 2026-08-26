<?php
/**
 * portal_weekly_payment.php — Portal Weekly Payment (BSC v2)
 * Ruta: localhost/metricas/portal_weekly_payment.php
 *
 * - Semana actual como MAIN por default (ISO date('W')/date('o'))
 * - Selector de semanas históricas desde S15/2026 en adelante
 * - Pestañas: Jefes de Tienda · Asesores · Histórico
 * - Endpoints JSON:
 *     ?format=json&action=calc&semana=N&anio=YYYY[&persist=1]
 *     ?format=json&action=historial&anio=YYYY
 *     ?format=json&action=log&semana=N&anio=YYYY
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Models/WeeklyPaymentRepository.php';

use app\Models\WeeklyPaymentRepository;

$repo = new WeeklyPaymentRepository();
$dbOk = $repo->isConnected();

/* ---------- Parámetros ---------- */
$semana = (int)($_GET['semana'] ?? WeeklyPaymentRepository::currentIsoWeek());
$anio   = (int)($_GET['anio']   ?? WeeklyPaymentRepository::currentIsoYear());
$semana = max(1, min(53, $semana));

[$ini, $fin] = WeeklyPaymentRepository::isoWeekDates($semana, $anio);

/* Rango de semanas navegables: desde S15 (abril 2026) hasta semana actual + 1 */
$SEMANA_INICIO = 15;
$ANIO_INICIO   = 2026;
$SEMANA_ACT    = WeeklyPaymentRepository::currentIsoWeek();
$ANIO_ACT      = WeeklyPaymentRepository::currentIsoYear();

/* ---------- API JSON ---------- */
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');

    if (!$dbOk) {
        echo json_encode(['ok' => false, 'error' => 'DB error - no connection']);
        exit;
    }

    $action = $_GET['action'] ?? 'calc';
    try {
        if ($action === 'calc') {
            $persist = isset($_GET['persist']) && $_GET['persist'] == '1';
            $res = $repo->calcularSemana($semana, $anio, $persist);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($action === 'historial') {
            $data = $repo->semanasHistoricas($anio);
            echo json_encode(['ok' => true, 'anio' => $anio, 'data' => $data], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($action === 'log') {
            $data = $repo->leerLog($semana, $anio);
            echo json_encode(['ok' => true, 'semana' => $semana, 'anio' => $anio, 'data' => $data], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['ok' => false, 'error' => 'action desconocida']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

/* ---------- Carga inicial (semana actual) para embed en JS ---------- */
$initData = ['jefes' => [], 'asesores' => []];
if ($dbOk) {
    try {
        $res = $repo->calcularSemana($semana, $anio, false);
        $initData = ['jefes' => $res['jefes'], 'asesores' => $res['asesores']];
    } catch (Exception $e) {}
}

$historial = $dbOk ? $repo->semanasHistoricas($anio) : [];

$isCurrent = ($semana === $SEMANA_ACT && $anio === $ANIO_ACT);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Weekly Payment BSC v2 · Movesa</title>
<style>
:root{
  --rojo:#C8102E;--rojo-dark:#9B0D23;--gris:#1A1A2E;--gris-medio:#2D2D44;
  --blanco:#FFFFFF;--verde:#00C851;--amarillo:#FFB300;--azul:#42A5F5;
  --card:#242438;--border:rgba(255,255,255,.08);--muted:#A0A0C0;
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--gris);color:var(--blanco);min-height:100vh}
.header{background:linear-gradient(135deg,var(--rojo-dark),var(--rojo));padding:14px 26px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;box-shadow:0 4px 20px rgba(0,0,0,.4);position:sticky;top:0;z-index:100}
.logo{font-size:22px;font-weight:900;letter-spacing:-.5px}
.logo span{color:rgba(255,255,255,.55);font-weight:600}
.header-sub{font-size:11px;color:rgba(255,255,255,.7);margin-top:2px}
.header-right{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.week-nav{display:flex;gap:4px;align-items:center;background:rgba(0,0,0,.15);padding:4px;border-radius:22px}
.week-nav button{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff;padding:6px 12px;border-radius:16px;cursor:pointer;font-size:12px;font-weight:600;transition:all .15s}
.week-nav button:hover{background:rgba(255,255,255,.28)}
.week-current{background:#fff!important;color:var(--rojo)!important;font-weight:800;padding:6px 18px!important}
.week-select{background:var(--card);border:1px solid var(--border);color:#fff;padding:7px 12px;border-radius:8px;font-size:13px;cursor:pointer;min-width:150px}
.week-select option{background:var(--gris);color:#fff}
.main{padding:22px 24px;max-width:1500px;margin:0 auto}
.banner{display:flex;justify-content:space-between;align-items:center;background:var(--card);border:1px solid var(--border);border-radius:14px;padding:14px 18px;margin-bottom:18px;flex-wrap:wrap;gap:12px}
.banner .info{display:flex;flex-direction:column;gap:2px}
.banner .info .lbl{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px}
.banner .info .val{font-size:16px;font-weight:700}
.banner .status-live{display:inline-flex;align-items:center;gap:6px;background:rgba(0,200,81,.12);color:#00E068;border:1px solid rgba(0,200,81,.3);border-radius:20px;padding:4px 12px;font-size:11px;font-weight:600}
.banner .status-off{background:rgba(255,85,85,.14);color:#ff8888;border-color:rgba(255,85,85,.3)}
.dot{width:8px;height:8px;border-radius:50%;background:var(--verde);animation:pulse 1.5s infinite}
.dot.off{background:#ff5555}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.5}}
.badges{display:flex;gap:8px;flex-wrap:wrap}
.badge{background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:20px;padding:4px 12px;font-size:11px;font-weight:600;color:var(--muted)}
.badge b{color:#fff}
.badge.main{background:linear-gradient(135deg,var(--rojo-dark),var(--rojo));border-color:transparent;color:#fff}
.tabs{display:flex;gap:4px;background:var(--gris-medio);border-radius:12px;padding:5px;margin-bottom:20px;width:fit-content}
.tab-btn{padding:10px 22px;border:none;background:transparent;color:var(--muted);border-radius:9px;cursor:pointer;font-size:13px;font-weight:700;transition:all .2s;display:flex;align-items:center;gap:7px}
.tab-btn:hover{color:#fff;background:rgba(255,255,255,.05)}
.tab-btn.active{background:var(--rojo);color:#fff}
.summary-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:22px}
.summary-card{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:15px 16px;position:relative;overflow:hidden}
.summary-card::before{content:'';position:absolute;top:0;left:0;width:4px;height:100%;background:var(--accent,var(--rojo))}
.summary-card .lbl{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px}
.summary-card .val{font-size:22px;font-weight:800}
.summary-card .sub{font-size:11px;color:var(--muted);margin-top:3px}
.section{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:16px 18px;margin-bottom:16px}
.section h3{font-size:14px;font-weight:700;margin-bottom:12px;display:flex;align-items:center;gap:8px}
.filter-row{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;align-items:center}
.filter-input,.filter-select{background:var(--gris);border:1px solid var(--border);color:#fff;padding:7px 12px;border-radius:8px;font-size:13px}
.filter-select option{background:var(--gris);color:#fff}
.filter-input{min-width:220px}
.filter-input::placeholder{color:var(--muted)}
.table-wrap{overflow-x:auto;border-radius:10px;border:1px solid var(--border)}
table.dt{width:100%;border-collapse:collapse;font-size:12.5px;min-width:1200px}
table.dt th{background:var(--gris-medio);color:#fff;font-weight:700;text-align:left;padding:10px 12px;border-bottom:2px solid var(--border);white-space:nowrap;font-size:11px;text-transform:uppercase;letter-spacing:.3px;position:sticky;top:0}
table.dt td{padding:9px 12px;border-bottom:1px solid var(--border);white-space:nowrap}
table.dt tr:hover td{background:rgba(255,255,255,.03)}
.txt-right{text-align:right}.txt-center{text-align:center}
.mono{font-variant-numeric:tabular-nums}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:12px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.3px}
.pill.estrella{background:rgba(255,193,7,.15);color:#FFD54F;border:1px solid rgba(255,193,7,.4)}
.pill.negro{background:rgba(89,89,89,.25);color:#ddd;border:1px solid rgba(200,200,200,.3)}
.pill.naranja{background:rgba(237,125,49,.15);color:#FFB77A;border:1px solid rgba(237,125,49,.4)}
.pill.rojo{background:rgba(192,0,0,.18);color:#ff8080;border:1px solid rgba(192,0,0,.4)}
.pill.cat{background:rgba(66,165,245,.14);color:#7EC6FF;border:1px solid rgba(66,165,245,.35);font-weight:800}
.bono{font-weight:800;color:var(--amarillo)}
.total{font-weight:800;color:#7CE29B}
.persist-btn{background:linear-gradient(135deg,#22c55e,#16a34a);border:none;color:#fff;padding:9px 18px;border-radius:8px;cursor:pointer;font-size:13px;font-weight:700;transition:all .15s;display:inline-flex;align-items:center;gap:6px}
.persist-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(34,197,94,.4)}
.persist-btn:disabled{background:#555;cursor:not-allowed;transform:none;box-shadow:none}
.hist-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin-top:12px}
.hist-card{background:var(--gris);border:1px solid var(--border);border-radius:10px;padding:12px;cursor:pointer;transition:all .2s;text-align:center}
.hist-card:hover{border-color:var(--rojo);transform:translateY(-2px)}
.hist-card.current{border-color:var(--verde);background:rgba(0,200,81,.06)}
.hist-card .sem{font-size:22px;font-weight:900}
.hist-card .rng{font-size:10.5px;color:var(--muted);margin:3px 0}
.hist-card .pay{font-size:13px;font-weight:700;color:var(--amarillo);margin-top:4px}
.hidden{display:none!important}
.footer{text-align:center;padding:20px;color:var(--muted);font-size:11px}
</style>
</head>
<body>

<header class="header">
  <div>
    <div class="logo">Weekly<span>Payment</span> <span style="font-size:12px;margin-left:8px;padding:2px 8px;background:rgba(255,255,255,.2);border-radius:10px;font-weight:800">BSC v2</span></div>
    <div class="header-sub">Esquema Variable Proporcional · Movesa Honduras</div>
  </div>
  <div class="header-right">
    <div class="week-nav">
      <button onclick="navSemana(-1)" title="Semana anterior">◀</button>
      <button class="week-current" onclick="irSemanaActual()" title="Ir a semana actual">
        Semana <span id="semLabel"><?= $semana ?></span> · <?= $anio ?>
      </button>
      <button onclick="navSemana(1)" title="Semana siguiente">▶</button>
    </div>
    <select class="week-select" id="selSemana" onchange="cambiarSemana(this.value)">
      <?php for ($s = $SEMANA_INICIO; $s <= $SEMANA_ACT + 1; $s++):
        [$si, $sf] = WeeklyPaymentRepository::isoWeekDates($s, $ANIO_ACT); ?>
        <option value="<?= $s ?>" <?= $s === $semana ? 'selected' : '' ?>>
          S<?= $s ?> · <?= date('d/m', strtotime($si)) ?>–<?= date('d/m', strtotime($sf)) ?><?= $s === $SEMANA_ACT ? ' (actual)' : '' ?>
        </option>
      <?php endfor; ?>
    </select>
  </div>
</header>

<div class="main">

  <div class="banner">
    <div class="info">
      <span class="lbl">Rango de semana</span>
      <span class="val" id="rango"><?= date('d M Y', strtotime($ini)) ?> — <?= date('d M Y', strtotime($fin)) ?></span>
    </div>
    <div class="badges">
      <span class="badge <?= $isCurrent ? 'main' : '' ?>"><?= $isCurrent ? '● SEMANA ACTUAL' : 'Semana histórica' ?></span>
      <span class="badge">BSC: Créd 35% · Cont 30% · Und 25% · HERO 10%</span>
      <span class="badge">Umbral <b>80%</b> · Techo Jefe <b>120%</b> · Asesor sin techo</span>
      <span class="badge">CF moto: <b>L.1,500</b> asesor · <b>L.1,000</b> jefe</span>
    </div>
    <div>
      <span class="<?= $dbOk ? 'status-live' : 'status-off' ?>" style="display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 12px;font-size:11px;font-weight:600">
        <span class="dot <?= $dbOk ? '' : 'off' ?>"></span> <?= $dbOk ? 'DATOS EN VIVO' : 'SIN CONEXIÓN' ?>
      </span>
      <button class="persist-btn" onclick="persistirSemana()" title="Guardar en histórico" style="margin-left:8px">
        💾 Guardar en histórico
      </button>
    </div>
  </div>

  <div class="tabs">
    <button class="tab-btn active" data-tab="tab-jefes" onclick="switchTab('tab-jefes')">👔 Jefes de Tienda</button>
    <button class="tab-btn" data-tab="tab-asesores" onclick="switchTab('tab-asesores')">🧑‍💼 Asesores</button>
    <button class="tab-btn" data-tab="tab-historico" onclick="switchTab('tab-historico')">📊 Histórico</button>
  </div>

  <!-- ============ TAB JEFES ============ -->
  <div id="tab-jefes">
    <div class="summary-row">
      <div class="summary-card" style="--accent:var(--azul)">
        <div class="lbl">Tiendas evaluadas</div>
        <div class="val" id="j_total">0</div>
      </div>
      <div class="summary-card" style="--accent:var(--verde)">
        <div class="lbl">Con bono (BSC ≥ 80%)</div>
        <div class="val" id="j_conbono">0</div>
        <div class="sub" id="j_pct">0%</div>
      </div>
      <div class="summary-card" style="--accent:var(--amarillo)">
        <div class="lbl">Bono BSC total</div>
        <div class="val bono" id="j_bono_bsc">L. 0</div>
      </div>
      <div class="summary-card" style="--accent:var(--rojo)">
        <div class="lbl">Bono CF moto total</div>
        <div class="val bono" id="j_bono_cf">L. 0</div>
      </div>
      <div class="summary-card" style="--accent:#7CE29B">
        <div class="lbl">Pago total semanal</div>
        <div class="val total" id="j_total_pago">L. 0</div>
      </div>
    </div>

    <div class="section">
      <div class="filter-row">
        <input class="filter-input" id="filterJefe" placeholder="🔍 Buscar tienda o zona..." oninput="filtrarJefes()">
        <select class="filter-select" id="filterCat" onchange="filtrarJefes()">
          <option value="">Todas las categorías</option>
          <option value="A4">A4</option>
          <option value="A3">A3</option>
          <option value="B3">B3</option>
          <option value="B2">B2</option>
        </select>
        <select class="filter-select" id="filterClas" onchange="filtrarJefes()">
          <option value="">Toda clasificación</option>
          <option value="Estrella">⭐ Estrella</option>
          <option value="Punto Negro">● Punto Negro</option>
          <option value="Punto Naranja">● Punto Naranja</option>
          <option value="Punto Rojo">● Punto Rojo</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="dt" id="tblJefes">
          <thead>
            <tr>
              <th>Tienda</th><th>Cat</th><th>Zona</th>
              <th class="txt-right">Crédito M</th><th class="txt-right">Crédito R</th>
              <th class="txt-right">Cont M</th><th class="txt-right">Cont R</th>
              <th class="txt-center">Und M</th><th class="txt-center">Und R</th>
              <th class="txt-center">HERO M</th><th class="txt-center">HERO R</th>
              <th class="txt-center">BSC</th><th class="txt-center">Clasif</th>
              <th class="txt-right">Var 100%</th>
              <th class="txt-right">Bono BSC</th>
              <th class="txt-center">CF moto</th>
              <th class="txt-right">Bono CF</th>
              <th class="txt-right">TOTAL</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ============ TAB ASESORES ============ -->
  <div id="tab-asesores" class="hidden">
    <div class="summary-row">
      <div class="summary-card" style="--accent:var(--azul)">
        <div class="lbl">Asesores evaluados</div>
        <div class="val" id="a_total">0</div>
      </div>
      <div class="summary-card" style="--accent:var(--verde)">
        <div class="lbl">Con bono (BSC ≥ 80%)</div>
        <div class="val" id="a_conbono">0</div>
        <div class="sub" id="a_pct">0%</div>
      </div>
      <div class="summary-card" style="--accent:var(--amarillo)">
        <div class="lbl">Bono BSC total</div>
        <div class="val bono" id="a_bono_bsc">L. 0</div>
      </div>
      <div class="summary-card" style="--accent:var(--rojo)">
        <div class="lbl">Bono CF moto total</div>
        <div class="val bono" id="a_bono_cf">L. 0</div>
      </div>
      <div class="summary-card" style="--accent:#7CE29B">
        <div class="lbl">Pago total semanal</div>
        <div class="val total" id="a_total_pago">L. 0</div>
      </div>
    </div>

    <div class="section">
      <div class="filter-row">
        <input class="filter-input" id="filterAsesor" placeholder="🔍 Buscar asesor, tienda o zona..." oninput="filtrarAsesores()">
        <select class="filter-select" id="filterZona" onchange="filtrarAsesores()">
          <option value="">Todas las zonas</option>
        </select>
        <select class="filter-select" id="filterClasA" onchange="filtrarAsesores()">
          <option value="">Toda clasificación</option>
          <option value="Estrella">⭐ Estrella</option>
          <option value="Punto Negro">● Punto Negro</option>
          <option value="Punto Naranja">● Punto Naranja</option>
          <option value="Punto Rojo">● Punto Rojo</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="dt" id="tblAsesores">
          <thead>
            <tr>
              <th>Asesor</th><th>Cód</th><th>Tienda</th><th>Zona</th>
              <th class="txt-right">Créd M</th><th class="txt-right">Créd R</th>
              <th class="txt-right">Cont M</th><th class="txt-right">Cont R</th>
              <th class="txt-center">Und M</th><th class="txt-center">Und R</th>
              <th class="txt-center">HERO M</th><th class="txt-center">HERO R</th>
              <th class="txt-center">BSC</th><th class="txt-center">Clasif</th>
              <th class="txt-right">Var 100%</th>
              <th class="txt-right">Bono BSC</th>
              <th class="txt-center">CF moto</th>
              <th class="txt-right">Bono CF</th>
              <th class="txt-right">TOTAL</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ============ TAB HISTORICO ============ -->
  <div id="tab-historico" class="hidden">
    <div class="section">
      <h3>📅 Semanas ISO <?= $ANIO_INICIO ?> - <?= $ANIO_ACT ?></h3>
      <p style="color:var(--muted);font-size:12px;margin-bottom:8px">
        Cada tarjeta representa una semana con registros guardados en el histórico. Haga clic para navegar.
      </p>
      <div class="hist-grid" id="histGrid"></div>
    </div>
  </div>
</div>

<div class="footer">
  Portal Weekly Payment · Movesa · Metricas · Generado <?= date('d/m/Y H:i:s') ?>
  · <a href="index.php" style="color:var(--azul)">← Dashboard principal</a>
</div>

<script>
const SEMANA_ACT = <?= $SEMANA_ACT ?>;
const ANIO_ACT   = <?= $ANIO_ACT ?>;
const SEMANA_INICIO = <?= $SEMANA_INICIO ?>;
const SEMANA_ACTIVA = <?= $semana ?>;
const ANIO_ACTIVO   = <?= $anio ?>;

let DATA = <?= json_encode($initData, JSON_UNESCAPED_UNICODE) ?>;
let HISTORIAL = <?= json_encode($historial, JSON_UNESCAPED_UNICODE) ?>;

const fmtL = n => 'L. ' + Number(n||0).toLocaleString('es-HN',{minimumFractionDigits:0,maximumFractionDigits:0});
const fmtInt = n => Number(n||0).toLocaleString('es-HN');
const fmtPct = n => (Number(n||0)*100).toFixed(1) + '%';

function claseClas(c){
  if (c === 'Estrella') return 'pill estrella';
  if (c === 'Punto Negro') return 'pill negro';
  if (c === 'Punto Naranja') return 'pill naranja';
  return 'pill rojo';
}
function iconClas(c){
  if (c === 'Estrella') return '⭐';
  return '●';
}

function renderJefes(){
  const q = (document.getElementById('filterJefe').value || '').toLowerCase();
  const cat = document.getElementById('filterCat').value;
  const clas = document.getElementById('filterClas').value;
  const rows = (DATA.jefes || []).filter(r =>
    (!q || (r.suc_nombre||'').toLowerCase().includes(q) || (r.zona||'').toLowerCase().includes(q)) &&
    (!cat || r.categoria === cat) &&
    (!clas || r.clasificacion === clas)
  );
  const tb = document.querySelector('#tblJefes tbody');
  tb.innerHTML = rows.map(r => `
    <tr>
      <td><b>${r.suc_nombre}</b></td>
      <td class="txt-center"><span class="pill cat">${r.categoria||'-'}</span></td>
      <td>${r.zona||''}</td>
      <td class="txt-right mono">${fmtL(r.meta_credito_usd)}</td>
      <td class="txt-right mono">${fmtL(r.real_credito_usd)}</td>
      <td class="txt-right mono">${fmtL(r.meta_contado_usd)}</td>
      <td class="txt-right mono">${fmtL(r.real_contado_usd)}</td>
      <td class="txt-center mono">${r.meta_unidades}</td>
      <td class="txt-center mono">${r.real_unidades}</td>
      <td class="txt-center mono">${r.meta_hero}</td>
      <td class="txt-center mono">${r.real_hero}</td>
      <td class="txt-center mono"><b>${fmtPct(r.bsc_pct)}</b></td>
      <td class="txt-center"><span class="${claseClas(r.clasificacion)}">${iconClas(r.clasificacion)} ${r.clasificacion}</span></td>
      <td class="txt-right mono">${fmtL(r.variable_100)}</td>
      <td class="txt-right mono bono">${fmtL(r.bono_bsc)}</td>
      <td class="txt-center mono">${r.unidades_cf_moto}</td>
      <td class="txt-right mono bono">${fmtL(r.bono_cf_moto)}</td>
      <td class="txt-right mono total">${fmtL(r.total_semanal)}</td>
    </tr>
  `).join('');

  const total = DATA.jefes.length;
  const conBono = DATA.jefes.filter(r => r.bono_bsc > 0).length;
  const sumBSC = DATA.jefes.reduce((a,b) => a + Number(b.bono_bsc||0), 0);
  const sumCF  = DATA.jefes.reduce((a,b) => a + Number(b.bono_cf_moto||0), 0);
  document.getElementById('j_total').textContent = total;
  document.getElementById('j_conbono').textContent = conBono;
  document.getElementById('j_pct').textContent = total ? Math.round(conBono*100/total)+'% del total' : '';
  document.getElementById('j_bono_bsc').textContent = fmtL(sumBSC);
  document.getElementById('j_bono_cf').textContent  = fmtL(sumCF);
  document.getElementById('j_total_pago').textContent = fmtL(sumBSC + sumCF);
}

function renderAsesores(){
  const q = (document.getElementById('filterAsesor').value || '').toLowerCase();
  const zona = document.getElementById('filterZona').value;
  const clas = document.getElementById('filterClasA').value;
  const rows = (DATA.asesores || []).filter(r =>
    (!q || (r.nombre_colaborador||'').toLowerCase().includes(q) || (r.suc_nombre||'').toLowerCase().includes(q) || (r.zona||'').toLowerCase().includes(q)) &&
    (!zona || r.zona === zona) &&
    (!clas || r.clasificacion === clas)
  );
  const tb = document.querySelector('#tblAsesores tbody');
  tb.innerHTML = rows.map(r => `
    <tr>
      <td><b>${r.nombre_colaborador||r.cod_colaborador||''}</b></td>
      <td class="mono" style="color:var(--muted)">${r.cod_colaborador||''}</td>
      <td>${r.suc_nombre||''}</td>
      <td>${r.zona||''}</td>
      <td class="txt-right mono">${fmtL(r.meta_credito_usd)}</td>
      <td class="txt-right mono">${fmtL(r.real_credito_usd)}</td>
      <td class="txt-right mono">${fmtL(r.meta_contado_usd)}</td>
      <td class="txt-right mono">${fmtL(r.real_contado_usd)}</td>
      <td class="txt-center mono">${r.meta_unidades}</td>
      <td class="txt-center mono">${r.real_unidades}</td>
      <td class="txt-center mono">${r.meta_hero}</td>
      <td class="txt-center mono">${r.real_hero}</td>
      <td class="txt-center mono"><b>${fmtPct(r.bsc_pct)}</b></td>
      <td class="txt-center"><span class="${claseClas(r.clasificacion)}">${iconClas(r.clasificacion)} ${r.clasificacion}</span></td>
      <td class="txt-right mono">${fmtL(r.variable_100)}</td>
      <td class="txt-right mono bono">${fmtL(r.bono_bsc)}</td>
      <td class="txt-center mono">${r.unidades_cf_moto}</td>
      <td class="txt-right mono bono">${fmtL(r.bono_cf_moto)}</td>
      <td class="txt-right mono total">${fmtL(r.total_semanal)}</td>
    </tr>
  `).join('');

  const total = DATA.asesores.length;
  const conBono = DATA.asesores.filter(r => r.bono_bsc > 0).length;
  const sumBSC = DATA.asesores.reduce((a,b) => a + Number(b.bono_bsc||0), 0);
  const sumCF  = DATA.asesores.reduce((a,b) => a + Number(b.bono_cf_moto||0), 0);
  document.getElementById('a_total').textContent = total;
  document.getElementById('a_conbono').textContent = conBono;
  document.getElementById('a_pct').textContent = total ? Math.round(conBono*100/total)+'% del total' : '';
  document.getElementById('a_bono_bsc').textContent = fmtL(sumBSC);
  document.getElementById('a_bono_cf').textContent  = fmtL(sumCF);
  document.getElementById('a_total_pago').textContent = fmtL(sumBSC + sumCF);
}

function poblarZonas(){
  const zonas = [...new Set((DATA.asesores||[]).map(r => r.zona).filter(Boolean))].sort();
  const sel = document.getElementById('filterZona');
  sel.innerHTML = '<option value="">Todas las zonas</option>' + zonas.map(z => `<option value="${z}">${z}</option>`).join('');
}

function renderHistorial(){
  const cont = document.getElementById('histGrid');
  if (!HISTORIAL || !HISTORIAL.length) {
    cont.innerHTML = '<p style="color:var(--muted);grid-column:1/-1;text-align:center;padding:20px">No hay semanas guardadas. Presione "Guardar en histórico" en cualquier semana para registrarla.</p>';
    return;
  }
  cont.innerHTML = HISTORIAL.map(h => {
    const [si,sf] = fechasIso(h.semana, ANIO_ACT);
    const isCur = (Number(h.semana) === SEMANA_ACT && ANIO_ACT === ANIO_ACT);
    return `
      <div class="hist-card ${isCur ? 'current' : ''}" onclick="cambiarSemana(${h.semana})">
        <div class="sem">S${h.semana}</div>
        <div class="rng">${si} — ${sf}</div>
        <div class="rng">${h.registros} registros</div>
        <div class="pay">${fmtL(h.total_pagado)}</div>
      </div>
    `;
  }).join('');
}

function fechasIso(sem, anio){
  const jan4 = new Date(anio, 0, 4);
  const jan4Day = jan4.getDay() || 7;
  const ini = new Date(anio, 0, 4 + (sem-1)*7 - (jan4Day-1));
  const fin = new Date(ini); fin.setDate(fin.getDate()+6);
  const f = d => String(d.getDate()).padStart(2,'0')+'/'+String(d.getMonth()+1).padStart(2,'0');
  return [f(ini), f(fin)];
}

function filtrarJefes(){ renderJefes(); }
function filtrarAsesores(){ renderAsesores(); }

function switchTab(id){
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === id));
  ['tab-jefes','tab-asesores','tab-historico'].forEach(t => document.getElementById(t).classList.toggle('hidden', t !== id));
  if (id === 'tab-historico') renderHistorial();
}

function cambiarSemana(sem){
  const url = new URL(window.location.href);
  url.searchParams.set('semana', sem);
  url.searchParams.set('anio', ANIO_ACT);
  window.location.href = url.toString();
}

function navSemana(delta){
  const nueva = SEMANA_ACTIVA + delta;
  if (nueva < SEMANA_INICIO || nueva > SEMANA_ACT + 1) return;
  cambiarSemana(nueva);
}

function irSemanaActual(){
  cambiarSemana(SEMANA_ACT);
}

async function persistirSemana(){
  if (!confirm('¿Guardar los cálculos de la semana ' + SEMANA_ACTIVA + ' en el histórico?\n\nSi ya existían registros para esta semana serán reemplazados.')) return;
  const btn = event.target.closest('button');
  btn.disabled = true; btn.innerHTML = '⏳ Guardando...';
  try {
    const r = await fetch(`?format=json&action=calc&semana=${SEMANA_ACTIVA}&anio=${ANIO_ACTIVO}&persist=1`);
    const j = await r.json();
    if (j.ok) {
      alert('✅ Semana ' + SEMANA_ACTIVA + ' guardada exitosamente.\n\n' +
            'Jefes: ' + j.total_jefes + '\nAsesores: ' + j.total_asesores);
      location.reload();
    } else {
      alert('❌ Error: ' + (j.error || 'desconocido'));
    }
  } catch (e) {
    alert('❌ Error: ' + e.message);
  } finally {
    btn.disabled = false; btn.innerHTML = '💾 Guardar en histórico';
  }
}

// ---------- init ----------
poblarZonas();
renderJefes();
renderAsesores();
</script>

</body>
</html>
