<?php
/**
 * portal_incentivos_publico.php — Vista pública del avance de incentivos
 * Solo muestra rankings de posiciones sin montos de bono.
 */
error_reporting(0); ini_set('display_errors', 0);
require_once __DIR__ . '/app/Core/Database.php';
$pdo  = \app\Core\Database::getInstance()->getConnection();
$dbOk = ($pdo !== null);

function isoWeekDates(int $sem, int $anio): array {
    $d = new DateTime(); $d->setISODate($anio, $sem, 1); $ini = $d->format('Y-m-d');
    $d->setISODate($anio, $sem, 7); return [$ini, $d->format('Y-m-d')];
}
function excluir(string $s): bool {
    $u = strtoupper($s); return strpos($u, 'DCR') !== false || strpos($u, 'CORPORATIVO') !== false;
}

$semana = max(1, min(53, (int)($_GET['semana'] ?? date('W'))));
$anio   = (int)($_GET['anio'] ?? 2026);
[$ini, $fin] = isoWeekDates($semana, $anio);
$genAt = date('d/m/Y H:i:s');

// ── JSON API ────────────────────────────────────────────────────────────────
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    $action = $_GET['action'] ?? 'asesores';
    if (!$dbOk) { echo json_encode(['ok'=>false,'error'=>'DB error']); exit; }
    try {
        if ($action === 'supervisor') {
            $st = $pdo->prepare("
                SELECT U.ZONA AS zona,
                       SUM(CONVERT(INT,V.QUANTITY)) AS und_total,
                       SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito,
                       SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
                INNER JOIN MOVESA..PT_VW_USUARIOS AS U
                    ON U.[USER]=V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
                    AND U.ROL='VENDEDOR' AND U.ESTADO=1
                WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND V.CANAL IN ('CD','TELEVENTAS')
                GROUP BY U.ZONA
            ");
            $st->execute([':ini'=>$ini,':fin'=>$fin]);
            $rows = array_filter($st->fetchAll(PDO::FETCH_ASSOC), function($r) { return !excluir($r['zona']??''); });
            echo json_encode(['ok'=>true,'semana'=>$semana,'data'=>array_values($rows)],JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'asesores') {
            $stU = $pdo->query("SELECT A.[USER] AS cod, ISNULL(A.NOMBRE,A.[USER]) AS nombre, A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS suc_alias FROM MOVESA..PT_VW_USUARIOS AS A WHERE A.ROL='VENDEDOR' AND A.ESTADO=1");
            $usuarios = $stU->fetchAll(PDO::FETCH_ASSOC);
            $stV = $pdo->prepare("SELECT V.VENDEDOR AS cod, SUM(CONVERT(INT,V.QUANTITY)) AS und_total, SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120) AND V.CANAL IN ('CD','TELEVENTAS') AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR))<>'' GROUP BY V.VENDEDOR");
            $stV->execute([':ini'=>$ini,':fin'=>$fin]);
            $vMap=[]; foreach($stV->fetchAll(PDO::FETCH_ASSOC) as $v) $vMap[trim($v['cod'])]=$v;
            $result=[];
            foreach($usuarios as $u){
                $cod=trim($u['cod']??'');
                if(!$cod||excluir($u['suc_alias']??'')||excluir($u['nombre']??'')) continue;
                $v=$vMap[$cod]??[];
                $result[]=['cod'=>$cod,'nombre'=>trim($u['nombre']??$cod),'zona'=>trim($u['ZONA']??''),'suc_code'=>trim($u['SUC_CODE']??''),'suc_alias'=>trim($u['suc_alias']??''),'und_total'=>(int)($v['und_total']??0),'und_hero'=>(int)($v['und_hero']??0)];
            }
            echo json_encode(['ok'=>true,'semana'=>$semana,'fecha_inicio'=>$ini,'fecha_fin'=>$fin,'total'=>count($result),'data'=>$result],JSON_UNESCAPED_UNICODE); exit;
        }
    } catch(Exception $e){ echo json_encode(['ok'=>false,'error'=>$e->getMessage()]); exit; }
    exit;
}

// ── Carga inicial PHP ────────────────────────────────────────────────────────
$initSup=[]; $initAs=[];
if($dbOk){
    try{
        $st=$pdo->prepare("SELECT U.ZONA AS zona, SUM(CONVERT(INT,V.QUANTITY)) AS und_total, SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito, SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V INNER JOIN MOVESA..PT_VW_USUARIOS AS U ON U.[USER]=V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS AND U.ROL='VENDEDOR' AND U.ESTADO=1 WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120) AND V.CANAL IN ('CD','TELEVENTAS') GROUP BY U.ZONA");
        $st->execute([':ini'=>$ini,':fin'=>$fin]);
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r) if(!excluir($r['zona']??'')) $initSup[]=$r;
    }catch(Exception $e){}
    try{
        $stU=$pdo->query("SELECT A.[USER] AS cod, ISNULL(A.NOMBRE,A.[USER]) AS nombre, A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS suc_alias FROM MOVESA..PT_VW_USUARIOS AS A WHERE A.ROL='VENDEDOR' AND A.ESTADO=1");
        $usuarios=$stU->fetchAll(PDO::FETCH_ASSOC);
        $stV=$pdo->prepare("SELECT V.VENDEDOR AS cod, SUM(CONVERT(INT,V.QUANTITY)) AS und_total, SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120) AND V.CANAL IN ('CD','TELEVENTAS') AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR))<>'' GROUP BY V.VENDEDOR");
        $stV->execute([':ini'=>$ini,':fin'=>$fin]);
        $vMap=[]; foreach($stV->fetchAll(PDO::FETCH_ASSOC) as $v) $vMap[trim($v['cod'])]=$v;
        foreach($usuarios as $u){
            $cod=trim($u['cod']??''); if(!$cod||excluir($u['suc_alias']??'')||excluir($u['nombre']??'')) continue;
            $v=$vMap[$cod]??[];
            $initAs[]=['cod'=>$cod,'nombre'=>trim($u['nombre']??$cod),'zona'=>trim($u['ZONA']??''),'suc_code'=>trim($u['SUC_CODE']??''),'suc_alias'=>trim($u['suc_alias']??''),'und_total'=>(int)($v['und_total']??0),'und_hero'=>(int)($v['und_hero']??0)];
        }
    }catch(Exception $e){}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Incentivos Semana <?= $semana ?> — Movesa</title>
<style>
:root{--rojo:#C8102E;--rojo-dark:#9B0D23;--gris:#0F1117;--gris2:#181B26;--gris3:#1E2130;--blanco:#FFFFFF;--verde:#00C851;--amarillo:#FFB300;--azul:#42A5F5;--muted:#7B8094;--border:rgba(255,255,255,0.07)}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--gris);color:var(--blanco);min-height:100vh}
/* HEADER */
.header{background:linear-gradient(135deg,#7B0000,var(--rojo));padding:0 32px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;box-shadow:0 4px 24px rgba(0,0,0,.5);position:sticky;top:0;z-index:100;min-height:64px}
.logo{font-size:24px;font-weight:900;letter-spacing:-1px}.logo span{color:rgba(255,255,255,.45)}
.header-sub{font-size:11px;color:rgba(255,255,255,.65);margin-top:1px}
.semana-sel{display:flex;gap:5px;align-items:center}
.sbtn{background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.25);color:#fff;padding:5px 14px;border-radius:18px;cursor:pointer;font-size:12px;font-weight:700;transition:all .18s}
.sbtn:hover{background:rgba(255,255,255,.22)}
.sbtn.on{background:#fff;color:var(--rojo);border-color:#fff}
/* MAIN */
.main{padding:24px 32px;max-width:1320px;margin:0 auto}
.badge-live{display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.11);border-radius:18px;padding:4px 14px;font-size:12px;font-weight:600;margin-bottom:20px}
.dot{width:8px;height:8px;border-radius:50%;background:var(--verde);animation:pulse 1.5s infinite}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.4;transform:scale(.75)}}
/* TABS */
.tabs{display:flex;gap:3px;background:var(--gris3);border-radius:12px;padding:4px;margin-bottom:22px;width:fit-content}
.tbtn{padding:8px 22px;border:none;background:transparent;color:var(--muted);border-radius:9px;cursor:pointer;font-size:13px;font-weight:600;transition:all .18s;display:flex;align-items:center;gap:7px}
.tbtn:hover{color:#fff;background:rgba(255,255,255,.05)}
.tbtn.on{background:var(--rojo);color:#fff}
.hidden{display:none!important}
/* ZONA CARDS */
.zona-grid{display:grid;gap:12px}
.zcard{background:var(--gris3);border:1px solid var(--border);border-radius:14px;overflow:hidden}
.zhead{display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr 1fr;gap:8px;padding:14px 20px;align-items:center;cursor:pointer;transition:background .15s}
.zhead:hover{background:rgba(255,255,255,.03)}
.zname{font-weight:700;font-size:15px}
.zfoco{font-size:10px;color:var(--muted);margin-top:2px}
.zm{text-align:center}
.zm .lbl{font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:.4px}
.zm .val{font-size:18px;font-weight:700}
.zm .sub{font-size:10px;color:var(--muted)}
.zpct{text-align:right}
.zpct .pval{font-size:22px;font-weight:800}
.pw{margin-top:5px;background:rgba(255,255,255,.07);border-radius:4px;height:6px;overflow:hidden}
.pb{height:100%;border-radius:4px;transition:width .5s}
.pb.g{background:var(--verde)}.pb.y{background:var(--amarillo)}.pb.r{background:var(--rojo)}
/* TABLA ASESORES */
.frow{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
.fsel,.finp{background:var(--gris3);border:1px solid var(--border);color:#fff;padding:7px 13px;border-radius:8px;font-size:12px;cursor:pointer}
.finp{min-width:190px}.finp::placeholder{color:var(--muted)}
.twrap{overflow-x:auto}
table.dt{width:100%;border-collapse:collapse;font-size:13px}
table.dt th{background:rgba(200,16,46,.15);padding:10px 13px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;white-space:nowrap;color:rgba(255,255,255,.8);border-bottom:1px solid var(--border)}
table.dt td{padding:9px 13px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle}
table.dt tr:hover td{background:rgba(255,255,255,.025)}
.pos{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;font-size:12px;font-weight:800}
.p1{background:#FFD700;color:#000}.p2{background:#C0C0C0;color:#000}.p3{background:#CD7F32;color:#fff}.pn{background:rgba(255,255,255,.09);color:#ccc}
.chip{display:inline-flex;align-items:center;padding:3px 9px;border-radius:9px;font-size:11px;font-weight:700}
.si{background:rgba(0,200,81,.13);color:var(--verde)}.no{background:rgba(200,16,46,.13);color:#ff5555}
/* Sumario público */
.sum-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:22px}
.sc{background:var(--gris3);border:1px solid var(--border);border-radius:14px;padding:16px;position:relative;overflow:hidden}
.sc::before{content:'';position:absolute;top:0;left:0;width:4px;height:100%;background:var(--accent,var(--rojo))}
.sc .lbl{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px}
.sc .val{font-size:26px;font-weight:800}
.sc .sub{font-size:11px;color:var(--muted);margin-top:3px}
/* Footer */
.footer{text-align:center;padding:20px;font-size:11px;color:var(--muted);border-top:1px solid var(--border);margin-top:40px}
</style>
</head>
<body>

<div class="header">
  <div>
    <div class="logo">MOVE<span>SA</span></div>
    <div class="header-sub">Incentivos Semanales Junio 2026 · Ranking Público</div>
  </div>
  <div class="semana-sel">
    <span style="font-size:11px;color:rgba(255,255,255,.55);margin-right:3px">SEMANA:</span>
    <button class="sbtn <?= $semana==24?'on':'' ?>" onclick="setSemana(24,this)">S24</button>
    <button class="sbtn <?= $semana==25?'on':'' ?>" onclick="setSemana(25,this)">S25</button>
    <button class="sbtn <?= $semana==26?'on':'' ?>" onclick="setSemana(26,this)">S26</button>
    <button class="sbtn <?= $semana==27?'on':'' ?>" onclick="setSemana(27,this)">S27</button>
  </div>
</div>

<div class="main">
  <div class="badge-live">
    <div class="dot"></div>
    <span id="slabel">Semana <?= $semana ?> · <?= $ini ?> → <?= $fin ?></span>
    <span style="color:var(--muted);margin-left:6px">· <?= $dbOk?'en vivo':'sin conexión' ?> · <?= $genAt ?></span>
  </div>

  <div class="tabs">
    <button class="tbtn on" onclick="showTab('sup',this)">🗺️ Por Zona</button>
    <button class="tbtn" onclick="showTab('as',this)">🏆 Ranking Asesores</button>
  </div>

  <!-- ── TAB SUPERVISOR ── -->
  <div id="tab-sup">
    <div class="sum-row">
      <div class="sc" style="--accent:var(--azul)"><div class="lbl">Und. Totales Semana</div><div class="val" id="s-und">—</div><div class="sub">meta: 381 und</div><div class="pw"><div class="pb" id="s-und-b" style="width:0%"></div></div></div>
      <div class="sc" style="--accent:#ff7070"><div class="lbl">Und. HERO Semana</div><div class="val" id="s-hero">—</div><div class="sub">meta: 64 und</div><div class="pw"><div class="pb" id="s-hero-b" style="width:0%"></div></div></div>
      <div class="sc" style="--accent:var(--verde)"><div class="lbl">Zonas en meta</div><div class="val" id="s-zok">—</div><div class="sub">de 7 zonas</div></div>
    </div>
    <div class="zona-grid" id="zona-grid"></div>
  </div>

  <!-- ── TAB ASESORES ── -->
  <div id="tab-as" class="hidden">
    <div class="sum-row">
      <div class="sc" style="--accent:var(--verde)"><div class="lbl">Asesores activos</div><div class="val" id="a-total">—</div><div class="sub">en BD</div></div>
      <div class="sc" style="--accent:var(--azul)"><div class="lbl">Und. Totales</div><div class="val" id="a-und">—</div><div class="sub">suma semana</div></div>
      <div class="sc" style="--accent:var(--verde)"><div class="lbl">Cumplieron meta</div><div class="val" id="a-ok">—</div><div class="sub">asesores</div></div>
    </div>
    <div class="frow">
      <input class="finp" id="as-srch" placeholder="🔍 Buscar asesor..." oninput="filterAs()">
      <select class="fsel" id="as-zona" onchange="filterAs()">
        <option value="">— Todas las Zonas —</option>
        <option value="NORTE1">Norte 1</option><option value="NORTE2">Norte 2</option>
        <option value="OCCIDENTE">Occidente</option><option value="LITORAL">Litoral</option>
        <option value="CSO1">CSO 1</option><option value="CSO2">CSO 2</option><option value="SUR">Sur</option>
      </select>
      <select class="fsel" id="as-estado" onchange="filterAs()">
        <option value="">— Todos —</option>
        <option value="si">Cumplió meta</option>
        <option value="no">No cumplió</option>
      </select>
    </div>
    <div class="twrap">
      <table class="dt">
        <thead><tr><th>#</th><th>Asesor</th><th>Zona</th><th>Tienda</th><th>Und. Semana</th><th>Meta</th><th>% Avance</th><th>HERO/DUAL</th></tr></thead>
        <tbody id="as-tbody"><tr><td colspan="8" style="text-align:center;padding:24px;color:var(--muted)">Cargando...</td></tr></tbody>
      </table>
    </div>
  </div>
</div>

<div class="footer">Movesa · Gerencia Comercial · Junio 2026 &nbsp;|&nbsp; Auto-actualiza cada 10 min</div>

<script>
const SEMANA_LABELS={24:'Semana 24 · Jun 9–13, 2026',25:'Semana 25 · Jun 16–20, 2026',26:'Semana 26 · Jun 23–27, 2026',27:'Semana 27 · Jun 30 – Jul 4, 2026'};
const ZONA_MAP={'NORTE1':'Norte 1','NORTE2':'Norte 2','OCCIDENTE':'Occidente','LITORAL':'Litoral','CSO1':'CSO 1','CSO2':'CSO 2','SUR':'Sur'};
const ZONAS_META={
  'NORTE1':{label:'Norte 1',und:37,cred:22,hero:6,foco:['Progreso #2','Peña Blanca']},
  'NORTE2':{label:'Norte 2',und:77,cred:46,hero:13,foco:['Choloma','Villanueva']},
  'OCCIDENTE':{label:'Occidente',und:41,cred:24,hero:7,foco:['Santa Rosa de Copán','Santa Bárbara']},
  'LITORAL':{label:'Litoral',und:46,cred:27,hero:8,foco:['Roatán','La Ceiba']},
  'CSO1':{label:'CSO 1',und:70,cred:42,hero:12,foco:['Comayagua','Comayagua #2']},
  'CSO2':{label:'CSO 2',und:72,cred:43,hero:12,foco:['Kennedy','Suyapa']},
  'SUR':{label:'Sur',und:38,cred:23,hero:6,foco:['San Lorenzo','Choluteca']}
};

let curSem=<?= $semana ?>;
let DATA={sup:<?= json_encode($initSup,JSON_UNESCAPED_UNICODE) ?>,as:<?= json_encode($initAs,JSON_UNESCAPED_UNICODE) ?>};

const fmt=n=>Number(n).toLocaleString('es-HN');
const pct=(v,m)=>m>0?Math.min(999,Math.round(v/m*100)):0;
const clamp=(v,a,b)=>Math.max(a,Math.min(b,v));
const cP=p=>p>=100?'var(--verde)':p>=80?'var(--amarillo)':'var(--rojo)';
const cC=p=>p>=100?'g':p>=80?'y':'r';
function st(id,v){const e=document.getElementById(id);if(e)e.textContent=v}
function sb(id,p){const e=document.getElementById(id);if(e){e.style.width=clamp(p,0,100)+'%';e.className='pb '+cC(p)}}
function zd(z){return ZONA_MAP[(z||'').toUpperCase().trim()]||z}

function getAsesorMeta(alias){
  const s=(alias||'').toLowerCase();
  if(s.includes('ktm'))return 3;
  if(s.includes('town')||s.includes('towncenter'))return 3;
  if(s.includes('danli hero')||s.includes('danlí hero'))return 4;
  return 4;
}
function catTienda(n){
  const x=(n||'').toLowerCase();
  if(x.includes('acacias')||x.includes('sps principal')||x.includes('miramontes'))return'A4';
  if((x.includes('comayagua')&&!x.includes('#2')&&!x.includes('2')))return'A4';
  if(x.includes('ceiba')||x.includes('roatán')||x.includes('danlí')&&!x.includes('hero')||x.includes('suyapa')||x.includes('trojes'))return'A3';
  if(x.includes('juticalpa')||x.includes('choluteca')&&!x.includes('triunfo')&&!x.includes('monjara'))return'B3';
  return'B2';
}
function getMetaBycat(alias){
  const cat=catTienda(alias);
  const base=getAsesorMeta(alias);
  if(cat==='A4'&&base===4)return 5;
  return base;
}

function showTab(n,btn){
  ['sup','as'].forEach(t=>document.getElementById('tab-'+t).classList.add('hidden'));
  document.querySelectorAll('.tbtn').forEach(b=>b.classList.remove('on'));
  document.getElementById('tab-'+n).classList.remove('hidden');
  btn.classList.add('on');
}

async function setSemana(s,btn){
  curSem=s;
  document.querySelectorAll('.sbtn').forEach(b=>b.classList.remove('on'));
  btn.classList.add('on');
  document.getElementById('slabel').textContent=(SEMANA_LABELS[s]||'Semana '+s);
  try{
    const [rs,ra]=await Promise.all([
      fetch(`portal_incentivos_publico.php?format=json&action=supervisor&semana=${s}&anio=2026`).then(r=>r.json()),
      fetch(`portal_incentivos_publico.php?format=json&action=asesores&semana=${s}&anio=2026`).then(r=>r.json())
    ]);
    if(rs.ok)DATA.sup=rs.data;
    if(ra.ok)DATA.as=ra.data;
  }catch(e){}
  renderAll();
}

/* ── SUPERVISOR ── */
function renderSup(){
  const grid=document.getElementById('zona-grid'); grid.innerHTML='';
  const zm={};
  (DATA.sup||[]).forEach(r=>{const z=(r.zona||'').toUpperCase().trim();if(!z)return;if(!zm[z])zm[z]={und_total:0,und_credito:0,und_hero:0};zm[z].und_total+=(parseInt(r.und_total)||0);zm[z].und_credito+=(parseInt(r.und_credito)||0);zm[z].und_hero+=(parseInt(r.und_hero)||0);});
  let tU=0,mU=0,tH=0,mH=0,zOk=0;
  Object.entries(ZONAS_META).forEach(([k,meta])=>{
    const live=zm[k]||{und_total:0,und_credito:0,und_hero:0};
    const und=live.und_total,hero=live.und_hero;
    const pU=pct(und,meta.und),pH=pct(hero,meta.hero);
    tU+=und;mU+=meta.und;tH+=hero;mH+=meta.hero;if(und>=meta.und)zOk++;
    const c=document.createElement('div');c.className='zcard';
    c.innerHTML=`<div class="zhead" onclick="this.nextElementSibling.classList.toggle('hidden')" style="grid-template-columns:1.6fr 1fr 1fr 1fr 1fr">
      <div><div class="zname">${meta.label}</div><div class="zfoco">Foco: ${meta.foco.join(' · ')}</div></div>
      <div class="zm"><div class="lbl">Unidades</div><div class="val" style="color:${cP(pU)}">${und}</div><div class="sub">/ ${meta.und}</div><div class="pw"><div class="pb ${cC(pU)}" style="width:${clamp(pU,0,100)}%"></div></div></div>
      <div class="zm"><div class="lbl">Crédito</div><div class="val" style="color:${cP(pct(live.und_credito,meta.cred))}">${live.und_credito}</div><div class="sub">/ ${meta.cred}</div></div>
      <div class="zm"><div class="lbl">HERO</div><div class="val" style="color:${cP(pH)}">${hero}</div><div class="sub">/ ${meta.hero}</div></div>
      <div class="zpct"><div class="pval" style="color:${cP(pU)}">${pU}%</div><div class="pw" style="margin-top:6px"><div class="pb ${cC(pU)}" style="width:${clamp(pU,0,100)}%"></div></div></div>
    </div><div class="hidden" style="padding:10px 20px 14px;font-size:12px;color:var(--muted)">Meta foco: ${ZONAS_META[k]?.metaFoco??'—'} und combinadas &nbsp;·&nbsp; ${und>=meta.und?'<span style="color:var(--verde);font-weight:700">✓ Meta cumplida</span>':'<span style="color:#ff5555">✗ En progreso</span>'}</div>`;
    grid.appendChild(c);
  });
  st('s-und',`${tU}/${mU}`);st('s-hero',`${tH}/${mH}`);st('s-zok',zOk);
  sb('s-und-b',pct(tU,mU));sb('s-hero-b',pct(tH,mH));
}

/* ── ASESORES ── */
function renderAs(){
  const tbody=document.getElementById('as-tbody'); tbody.innerHTML='';
  let tU=0,ok=0;
  const enriched=(DATA.as||[]).filter(r=>{
    const c=(r.cod||'').toUpperCase(),n=(r.nombre||'').toUpperCase(),z=(r.zona||'').toUpperCase();
    return!c.includes('DCR')&&!n.includes('DCR')&&!z.includes('CORPORATIVO')&&!n.includes('CORPORATIVO');
  }).map(r=>{
    const und=parseInt(r.und_total)||0,hero=parseInt(r.und_hero)||0;
    const alias=r.suc_alias||r.suc_code||'';
    const meta=getMetaBycat(alias);
    const cumpl=und>=meta,heroCumpl=hero>=1;
    return{...r,und,hero,meta,cumpl,heroCumpl};
  });
  enriched.sort((a,b)=>{if(b.cumpl!==a.cumpl)return b.cumpl-a.cumpl;return(b.und/b.meta)-(a.und/a.meta);});
  enriched.forEach((r,i)=>{
    tU+=r.und;if(r.cumpl)ok++;
    const p=pct(r.und,r.meta),pos=i+1;
    const pb=pos===1?'p1':pos===2?'p2':pos===3?'p3':'pn';
    const icon=pos<=3?['🥇','🥈','🥉'][pos-1]:pos;
    const tr=document.createElement('tr');
    tr.dataset.zona=(r.zona||'').toUpperCase();
    tr.dataset.estado=r.cumpl?'si':'no';
    tr.dataset.nombre=(r.nombre||'').toLowerCase();
    tr.innerHTML=`<td><span class="pos ${pb}">${icon}</span></td>
      <td><strong style="font-size:13px">${r.nombre||'—'}</strong></td>
      <td style="font-size:11px;color:var(--muted)">${zd(r.zona)||'—'}</td>
      <td style="font-size:12px">${r.suc_alias||r.suc_code||'—'}</td>
      <td style="font-weight:700;color:${cP(p)};font-size:16px">${r.und}</td>
      <td style="color:var(--muted)">${r.meta}</td>
      <td><span style="font-weight:800;font-size:15px;color:${cP(p)}">${p}%</span><div class="pw" style="margin-top:4px;width:80px"><div class="pb ${cC(p)}" style="width:${clamp(p,0,100)}%"></div></div></td>
      <td>${r.heroCumpl?'<span class="chip si">✓ Sí</span>':'<span class="chip no">✗ No</span>'}</td>`;
    tbody.appendChild(tr);
  });
  st('a-total',enriched.length);st('a-und',tU);st('a-ok',ok);
  filterAs();
}

function filterAs(){
  const s=(document.getElementById('as-srch')?.value||'').toLowerCase();
  const z=(document.getElementById('as-zona')?.value||'').toUpperCase();
  const e=document.getElementById('as-estado')?.value||'';
  document.querySelectorAll('#as-tbody tr').forEach(tr=>{
    const ok=(!s||tr.dataset.nombre?.includes(s))&&(!z||tr.dataset.zona===z)&&(!e||tr.dataset.estado===e);
    tr.classList.toggle('hidden',!ok);
  });
}

function renderAll(){renderSup();renderAs();}
renderAll();
setInterval(()=>setSemana(curSem,document.querySelector(`.sbtn.on`)),10*60*1000);
</script>
</body>
</html>
