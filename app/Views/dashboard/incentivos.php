<?php
// Datos iniciales — conexión ya disponible desde el controller
require_once dirname(__DIR__, 3) . '/app/Core/Database.php';
$pdo  = \app\Core\Database::getInstance()->getConnection();
$dbOk = ($pdo !== null);

function incIsoWeek(int $sem, int $anio): array {
    $d = new DateTime(); $d->setISODate($anio, $sem, 1); $ini = $d->format('Y-m-d');
    $d->setISODate($anio, $sem, 7); return [$ini, $d->format('Y-m-d')];
}
function incExcluir(string $s): bool {
    $u = strtoupper($s); return strpos($u, 'DCR') !== false || strpos($u, 'CORPORATIVO') !== false;
}

$semana = max(1, min(53, (int)($_GET['semana'] ?? date('W'))));
$anio   = 2026;
[$ini, $fin] = incIsoWeek($semana, $anio);
$genAt = date('H:i:s');

$initSup=[]; $initJefe=[]; $initAs=[];
if ($dbOk) {
    try {
        $st = $pdo->prepare("SELECT U.ZONA AS zona, SUM(CONVERT(INT,V.QUANTITY)) AS und_total, SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito, SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V INNER JOIN MOVESA..PT_VW_USUARIOS AS U ON U.[USER]=V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS AND U.ROL='VENDEDOR' AND U.ESTADO=1 WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120) AND V.CANAL IN ('CD','TELEVENTAS') GROUP BY U.ZONA");
        $st->execute([':ini'=>$ini,':fin'=>$fin]);
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r) if(!incExcluir($r['zona']??'')) $initSup[]=$r;
    } catch(Exception $e){}

    try {
        $st = $pdo->prepare("SELECT V.SUC_CODE AS suc_code, ISNULL(W.WhsName,V.SUC_CODE) AS nombre, ISNULL(W.U_Zona,'') AS zona, SUM(CONVERT(INT,V.QUANTITY)) AS und_total, SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito, SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V LEFT JOIN MOVESA..OWHS AS W ON W.WhsCode=V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120) AND V.CANAL IN ('CD','TELEVENTAS') AND UPPER(LTRIM(RTRIM(V.SUC_CODE))) NOT LIKE 'DCR%' AND UPPER(LTRIM(RTRIM(V.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS') GROUP BY V.SUC_CODE, W.WhsName, W.U_Zona");
        $st->execute([':ini'=>$ini,':fin'=>$fin]);
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r) if(!incExcluir($r['nombre']??'')) $initJefe[]=$r;
    } catch(Exception $e){}

    try {
        $stU = $pdo->query("SELECT A.[USER] AS cod, ISNULL(A.NOMBRE,A.[USER]) AS nombre, A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS suc_alias FROM MOVESA..PT_VW_USUARIOS AS A WHERE A.ROL='VENDEDOR' AND A.ESTADO=1");
        $usuarios = $stU->fetchAll(PDO::FETCH_ASSOC);
        $stV = $pdo->prepare("SELECT V.VENDEDOR AS cod, SUM(CONVERT(INT,V.QUANTITY)) AS und_total, SUM(CASE WHEN V.TOTAL_CREDITO_USD>0 THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_credito, SUM(CASE WHEN UPPER(V.MARCA)='HERO' THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS und_hero FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120) AND V.CANAL IN ('CD','TELEVENTAS') AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR))<>'' GROUP BY V.VENDEDOR");
        $stV->execute([':ini'=>$ini,':fin'=>$fin]);
        $vMap=[]; foreach($stV->fetchAll(PDO::FETCH_ASSOC) as $v) $vMap[trim($v['cod'])]=$v;
        foreach($usuarios as $u){
            $cod=trim($u['cod']??''); if(!$cod||incExcluir($u['suc_alias']??'')||incExcluir($u['nombre']??'')) continue;
            $v=$vMap[$cod]??[];
            $initAs[]=['cod'=>$cod,'nombre'=>trim($u['nombre']??$cod),'zona'=>trim($u['ZONA']??''),'suc_code'=>trim($u['SUC_CODE']??''),'suc_alias'=>trim($u['suc_alias']??''),'und_total'=>(int)($v['und_total']??0),'und_credito'=>(int)($v['und_credito']??0),'und_hero'=>(int)($v['und_hero']??0)];
        }
    } catch(Exception $e){}
}
?>

<style>
/* ── Incentivos embebido — vars heredadas del dashboard ── */
.inc-wrap{padding:4px 0}
.inc-top{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:18px}
.inc-title{font-size:18px;font-weight:700;display:flex;align-items:center;gap:8px}
.inc-badge{font-size:11px;background:rgba(255,179,0,.15);border:1px solid rgba(255,179,0,.35);color:#FFB300;padding:3px 10px;border-radius:10px;font-weight:700}
.inc-meta{font-size:11px;color:rgba(255,255,255,.45)}
.sem-sel{display:flex;gap:5px}
.sem-btn{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);color:rgba(255,255,255,.7);padding:5px 14px;border-radius:16px;cursor:pointer;font-size:12px;font-weight:700;transition:all .15s}
.sem-btn:hover{background:rgba(255,255,255,.14)}
.sem-btn.on{background:#C8102E;color:#fff;border-color:#C8102E}
/* Tabs */
.inc-tabs{display:flex;gap:3px;background:rgba(255,255,255,.05);border-radius:10px;padding:4px;margin-bottom:18px;width:fit-content}
.inc-tab{padding:7px 20px;border:none;background:transparent;color:rgba(255,255,255,.5);border-radius:7px;cursor:pointer;font-size:13px;font-weight:600;transition:all .15s}
.inc-tab:hover{color:#fff}
.inc-tab.on{background:#C8102E;color:#fff}
.inc-hidden{display:none!important}
/* Summary */
.inc-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:18px}
.inc-sc{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:14px;position:relative;overflow:hidden}
.inc-sc::before{content:'';position:absolute;top:0;left:0;width:3px;height:100%;background:var(--ia,#C8102E)}
.inc-sc .il{font-size:10px;color:rgba(255,255,255,.45);text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px}
.inc-sc .iv{font-size:22px;font-weight:800}
.inc-sc .is{font-size:10px;color:rgba(255,255,255,.4);margin-top:3px}
/* Progreso */
.ipw{margin-top:5px;background:rgba(255,255,255,.07);border-radius:3px;height:4px;overflow:hidden}
.ipb{height:100%;border-radius:3px;transition:width .5s}
.ipb.g{background:#00C851}.ipb.y{background:#FFB300}.ipb.r{background:#C8102E}
/* Zona */
.zona-grid{display:grid;gap:10px}
.zc{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);border-radius:12px;overflow:hidden}
.zh{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr 1fr 1fr;gap:8px;padding:12px 16px;align-items:center;cursor:pointer;transition:background .15s}
.zh:hover{background:rgba(255,255,255,.03)}
.zn{font-weight:700;font-size:14px}.zf{font-size:10px;color:rgba(255,255,255,.4);margin-top:1px}
.zm{text-align:center}.zm .zl{font-size:10px;color:rgba(255,255,255,.4);text-transform:uppercase}
.zm .zv{font-size:16px;font-weight:700}.zm .zs{font-size:10px;color:rgba(255,255,255,.4)}
.zpct{text-align:right}.zpct .zp{font-size:20px;font-weight:800}
.zb{background:rgba(255,255,255,.02);padding:10px 16px 12px;border-top:1px solid rgba(255,255,255,.05);font-size:11px;color:rgba(255,255,255,.4)}
/* Filtros */
.inc-frow{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;align-items:center}
.inc-fi{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);color:#fff;padding:6px 12px;border-radius:7px;font-size:12px;cursor:pointer}
.inc-fi::placeholder{color:rgba(255,255,255,.35)}
.inc-fi[type=text]{min-width:180px}
.inc-fi option{background:#1E2130;color:#fff}
/* Tabla */
.inc-tw{overflow-x:auto}
table.idt{width:100%;border-collapse:collapse;font-size:12px}
table.idt th{background:rgba(200,16,46,.15);padding:9px 12px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;white-space:nowrap;color:rgba(255,255,255,.75);border-bottom:1px solid rgba(255,255,255,.07);cursor:pointer;user-select:none;transition:background .15s}
table.idt th:hover{background:rgba(200,16,46,.28)}
table.idt th.sort-asc::after{content:' ▲';color:#FFB300;font-size:9px}
table.idt th.sort-desc::after{content:' ▼';color:#FFB300;font-size:9px}
table.idt td{padding:8px 12px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle}
table.idt tr:hover td{background:rgba(255,255,255,.025)}
.catb{display:inline-block;padding:1px 7px;border-radius:8px;font-size:10px;font-weight:700}
.cA4{background:rgba(255,100,0,.2);color:#FF6400}.cA3{background:rgba(255,179,0,.2);color:#FFB300}
.cB3{background:rgba(66,165,245,.2);color:#42A5F5}.cB2{background:rgba(255,255,255,.09);color:#bbb}
.ichip{display:inline-flex;padding:2px 8px;border-radius:8px;font-size:10px;font-weight:700}
.isi{background:rgba(0,200,81,.13);color:#00C851}.ino{background:rgba(200,16,46,.13);color:#ff5555}.ind{background:rgba(255,255,255,.07);color:#888}
.posb{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;font-size:11px;font-weight:800}
.pos1{background:#FFD700;color:#000}.pos2{background:#C0C0C0;color:#000}.pos3{background:#CD7F32;color:#fff}.posn{background:rgba(255,255,255,.08);color:#aaa}
.btn-xl{background:rgba(0,200,81,.1);border:1px solid rgba(0,200,81,.3);color:#00C851;padding:6px 14px;border-radius:7px;cursor:pointer;font-size:11px;font-weight:700;transition:all .2s}
.btn-xl:hover{background:rgba(0,200,81,.2)}
</style>

<div class="inc-wrap">
  <!-- TOP BAR -->
  <div class="inc-top">
    <div>
      <div class="inc-title">🏆 Incentivos Semanales <span class="inc-badge">JUNIO 2026</span></div>
      <div class="inc-meta" id="inc-slabel">Semana <?= $semana ?> · <?= $ini ?> → <?= $fin ?> · <?= $dbOk?'BD conectada':'sin conexión' ?> · actualizado <?= $genAt ?></div>
    </div>
    <div class="sem-sel">
      <button class="sem-btn <?= $semana==24?'on':'' ?>" onclick="incSetSemana(24,this)">S24</button>
      <button class="sem-btn <?= $semana==25?'on':'' ?>" onclick="incSetSemana(25,this)">S25</button>
      <button class="sem-btn <?= $semana==26?'on':'' ?>" onclick="incSetSemana(26,this)">S26</button>
      <button class="sem-btn <?= $semana==27?'on':'' ?>" onclick="incSetSemana(27,this)">S27</button>
    </div>
  </div>

  <!-- TABS -->
  <div class="inc-tabs">
    <button class="inc-tab on" onclick="incTab('sup',this)">🗺️ Supervisor</button>
    <button class="inc-tab" onclick="incTab('jefe',this)">🏪 Jefe de Tienda</button>
    <button class="inc-tab" onclick="incTab('as',this)">👤 Asesores</button>
  </div>

  <!-- ── SUPERVISOR ── -->
  <div id="inc-sup">
    <div class="inc-sum">
      <div class="inc-sc" style="--ia:#42A5F5"><div class="il">Und. Totales</div><div class="iv" id="is-und">—</div><div class="is">meta: 381</div><div class="ipw"><div class="ipb" id="is-und-b" style="width:0%"></div></div></div>
      <div class="inc-sc" style="--ia:#FFB300"><div class="il">Und. Crédito</div><div class="iv" id="is-cred">—</div><div class="is">meta: 227</div><div class="ipw"><div class="ipb" id="is-cred-b" style="width:0%"></div></div></div>
      <div class="inc-sc" style="--ia:#ff7070"><div class="il">Und. HERO</div><div class="iv" id="is-hero">—</div><div class="is">meta: 64</div><div class="ipw"><div class="ipb" id="is-hero-b" style="width:0%"></div></div></div>
      <div class="inc-sc" style="--ia:#FFB300"><div class="il">Bono Total</div><div class="iv" style="color:#FFB300" id="is-bono">—</div><div class="is">Lps potencial</div></div>
      <div class="inc-sc" style="--ia:#00C851"><div class="il">Zonas OK</div><div class="iv" id="is-zok">—</div><div class="is">de 7 zonas</div></div>
    </div>
    <div class="zona-grid" id="inc-zona-grid"></div>
  </div>

  <!-- ── JEFE ── -->
  <div id="inc-jefe" class="inc-hidden">
    <div class="inc-sum">
      <div class="inc-sc" style="--ia:#42A5F5"><div class="il">Tiendas Und ✓</div><div class="iv" id="ij-und">—</div><div class="is" id="ij-total">de — tiendas</div></div>
      <div class="inc-sc" style="--ia:#FFB300"><div class="il">Tiendas Créd ✓</div><div class="iv" id="ij-cred">—</div><div class="is">requiere Und ✓</div></div>
      <div class="inc-sc" style="--ia:#ff7070"><div class="il">Tiendas HERO ✓</div><div class="iv" id="ij-hero">—</div><div class="is">requiere Und ✓</div></div>
      <div class="inc-sc" style="--ia:#FFB300"><div class="il">Bono Total</div><div class="iv" style="color:#FFB300" id="ij-bono">—</div><div class="is">Lps generados</div></div>
    </div>
    <div class="inc-frow">
      <input class="inc-fi" type="text" id="ij-srch" placeholder="🔍 Buscar tienda..." oninput="incFilterJefe()">
      <select class="inc-fi" id="ij-zona" onchange="incFilterJefe()">
        <option value="">— Todas las Zonas —</option>
        <option value="NORTE1">Norte 1</option><option value="NORTE2">Norte 2</option>
        <option value="OCCIDENTE">Occidente</option><option value="LITORAL">Litoral</option>
        <option value="CSO1">CSO 1</option><option value="CSO2">CSO 2</option><option value="SUR">Sur</option>
      </select>
      <select class="inc-fi" id="ij-estado" onchange="incFilterJefe()">
        <option value="">— Estado —</option>
        <option value="si">Cumple Und</option><option value="no">No cumple</option>
      </select>
      <button class="btn-xl" onclick="incXlsJefe()" style="margin-left:auto">⬇️ Excel</button>
    </div>
    <div class="inc-tw"><table class="idt" id="ij-table"><thead><tr>
      <th data-col="nombre" onclick="incSort('jefe','nombre',this)">Tienda</th>
      <th data-col="zona"   onclick="incSort('jefe','zona',this)">Zona</th>
      <th data-col="cat"    onclick="incSort('jefe','cat',this)">Cat.</th>
      <th data-col="und"    onclick="incSort('jefe','und',this)">Und<br><small>Real/Meta</small></th>
      <th data-col="cred"   onclick="incSort('jefe','cred',this)">Créd<br><small>Real/Meta</small></th>
      <th data-col="hero"   onclick="incSort('jefe','hero',this)">HERO<br><small>Real/Meta</small></th>
      <th data-col="pct"    onclick="incSort('jefe','pct',this)">% Und</th>
      <th data-col="okU"    onclick="incSort('jefe','okU',this)">✓Und</th>
      <th data-col="okC"    onclick="incSort('jefe','okC',this)">✓Créd</th>
      <th data-col="okH"    onclick="incSort('jefe','okH',this)">✓HERO</th>
      <th data-col="bono"   onclick="incSort('jefe','bono',this)" style="text-align:right">Bono</th>
    </tr></thead><tbody id="ij-tbody"><tr><td colspan="11" style="text-align:center;padding:20px;color:rgba(255,255,255,.35)">Cargando...</td></tr></tbody></table></div>
  </div>

  <!-- ── ASESORES ── -->
  <div id="inc-as" class="inc-hidden">
    <div class="inc-sum">
      <div class="inc-sc" style="--ia:#00C851"><div class="il">Asesores activos</div><div class="iv" id="ia-total">—</div><div class="is">en BD</div></div>
      <div class="inc-sc" style="--ia:#42A5F5"><div class="il">Und. Totales</div><div class="iv" id="ia-und">—</div><div class="is">suma semana</div></div>
      <div class="inc-sc" style="--ia:#00C851"><div class="il">Con bono</div><div class="iv" id="ia-ok">—</div><div class="is">cumplieron meta</div></div>
      <div class="inc-sc" style="--ia:#FFB300"><div class="il">Bono Total</div><div class="iv" style="color:#FFB300" id="ia-bono">—</div><div class="is">Lps generados</div></div>
    </div>
    <div class="inc-frow">
      <input class="inc-fi" type="text" id="ia-srch" placeholder="🔍 Buscar asesor..." oninput="incFilterAs()">
      <select class="inc-fi" id="ia-zona" onchange="incFilterAs()">
        <option value="">— Todas las Zonas —</option>
        <option value="NORTE1">Norte 1</option><option value="NORTE2">Norte 2</option>
        <option value="OCCIDENTE">Occidente</option><option value="LITORAL">Litoral</option>
        <option value="CSO1">CSO 1</option><option value="CSO2">CSO 2</option><option value="SUR">Sur</option>
      </select>
      <select class="inc-fi" id="ia-estado" onchange="incFilterAs()">
        <option value="">— Todos —</option>
        <option value="si">Con bono</option><option value="no">Sin bono</option>
      </select>
      <button class="btn-xl" onclick="incXlsAs()" style="margin-left:auto">⬇️ Excel</button>
    </div>
    <div class="inc-tw"><table class="idt" id="ia-table"><thead><tr>
      <th data-col="pos"    onclick="incSort('as','pos',this)">#</th>
      <th data-col="nombre" onclick="incSort('as','nombre',this)">Asesor</th>
      <th data-col="zona"   onclick="incSort('as','zona',this)">Zona</th>
      <th data-col="tienda" onclick="incSort('as','tienda',this)">Tienda</th>
      <th data-col="cat"    onclick="incSort('as','cat',this)">Cat.</th>
      <th data-col="und"    onclick="incSort('as','und',this)">Und<br><small>Real/Meta</small></th>
      <th data-col="pct"    onclick="incSort('as','pct',this)">% Und</th>
      <th data-col="hero"   onclick="incSort('as','hero',this)">HERO/DUAL</th>
      <th data-col="bono"   onclick="incSort('as','bono',this)" style="text-align:right">Bono</th>
    </tr></thead><tbody id="ia-tbody"><tr><td colspan="9" style="text-align:center;padding:20px;color:rgba(255,255,255,.35)">Cargando...</td></tr></tbody></table></div>
  </div>
</div>

<script>
/* ── Datos PHP → JS ─────────────────────────────────────── */
let incSem = <?= $semana ?>;
let incData = {
  sup:  <?= json_encode($initSup,  JSON_UNESCAPED_UNICODE) ?>,
  jefe: <?= json_encode($initJefe, JSON_UNESCAPED_UNICODE) ?>,
  as:   <?= json_encode($initAs,   JSON_UNESCAPED_UNICODE) ?>
};

/* ── Constantes ─────────────────────────────────────────── */
const INC_ZONA_MAP = {'NORTE1':'Norte 1','NORTE2':'Norte 2','OCCIDENTE':'Occidente','LITORAL':'Litoral','CSO1':'CSO 1','CSO2':'CSO 2','SUR':'Sur'};
const INC_SEM_LABELS = {24:'Semana 24 · Jun 9–13, 2026',25:'Semana 25 · Jun 16–20, 2026',26:'Semana 26 · Jun 23–27, 2026',27:'Semana 27 · Jun 30 – Jul 4, 2026'};
const INC_ZONAS = {
  'NORTE1':{label:'Norte 1',und:37,cred:22,hero:6,foco:['Progreso #2','Peña Blanca'],mf:16},
  'NORTE2':{label:'Norte 2',und:77,cred:46,hero:13,foco:['Choloma','Villanueva'],mf:14},
  'OCCIDENTE':{label:'Occidente',und:41,cred:24,hero:7,foco:['Santa Rosa de Copán','Santa Bárbara'],mf:14},
  'LITORAL':{label:'Litoral',und:46,cred:27,hero:8,foco:['Roatán','La Ceiba'],mf:24},
  'CSO1':{label:'CSO 1',und:70,cred:42,hero:12,foco:['Comayagua','Comayagua #2'],mf:36},
  'CSO2':{label:'CSO 2',und:72,cred:43,hero:12,foco:['Kennedy','Suyapa'],mf:15},
  'SUR':{label:'Sur',und:38,cred:23,hero:6,foco:['San Lorenzo','Choluteca'],mf:21}
};

/* ── Helpers ─────────────────────────────────────────────── */
const ifmt  = n => Number(n).toLocaleString('es-HN');
const ipct  = (v,m) => m>0?Math.min(999,Math.round(v/m*100)):0;
const iclamp= (v,a,b)=>Math.max(a,Math.min(b,v));
const icP   = p=>p>=100?'#00C851':p>=80?'#FFB300':'#C8102E';
const icC   = p=>p>=100?'g':p>=80?'y':'r';
const izd   = z=>INC_ZONA_MAP[(z||'').toUpperCase().trim()]||z;
function ist(id,v){const e=document.getElementById(id);if(e)e.textContent=v}
function isb(id,p){const e=document.getElementById(id);if(e){e.style.width=iclamp(p,0,100)+'%';e.className='ipb '+icC(p)}}
function ichip(ok,na=false){if(na)return'<span class="ichip ind">N/A</span>';return ok?'<span class="ichip isi">✓</span>':'<span class="ichip ino">✗</span>';}

function incCatTienda(n){
  const x=(n||'').toLowerCase();
  if(x.includes('acacias')||x.includes('sps principal')||x.includes('miramontes')||(x.includes('comayagua')&&!x.includes('#2')))return'A4';
  if(x.includes('ceiba')||x.includes('roatán')||x.includes('roatan')||(x.includes('danlí')&&!x.includes('hero'))||x.includes('suyapa')||x.includes('trojes'))return'A3';
  if(x.includes('juticalpa')||(x.includes('choluteca')&&!x.includes('triunfo')&&!x.includes('monjara')&&!x.includes('colón')))return'B3';
  return'B2';
}
// Metas exactas por tienda según esquema Junio 2026
// {mu=Meta Und, mc=Meta Cred, mh=Meta HERO, pu=Monto Und, pc=Monto Cred, ph=Monto HERO}
const INC_METAS_JEFE = [
  // Litoral
  {k:'la ceiba',       mu:12,mc:7, mh:3,pu:750,pc:750,ph:750},
  {k:'roatán',         mu:12,mc:7, mh:3,pu:750,pc:750,ph:750},
  {k:'roatan',         mu:12,mc:7, mh:3,pu:750,pc:750,ph:750},
  {k:'sabá',           mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'saba',           mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'olanchito',      mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'tela',           mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'san juan',       mu:6, mc:3, mh:2,pu:600,pc:600,ph:600},
  {k:'tocoa',          mu:10,mc:6, mh:3,pu:600,pc:600,ph:600},
  // Norte 1
  {k:'yoro, yoro',     mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'yoro yoro',      mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'peña blanca',    mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'morazán',        mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'morazan',        mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'progreso #2',    mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'progreso 2',     mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'el negrito',     mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'santa cruz yojoa',mu:6,mc:3, mh:2,pu:600,pc:600,ph:600},
  {k:'progreso',       mu:9, mc:5, mh:2,pu:600,pc:600,ph:600}, // después del #2
  // Norte 2
  {k:'sps acacias',    mu:22,mc:12,mh:4,pu:850,pc:850,ph:850},
  {k:'acacias',        mu:22,mc:12,mh:4,pu:850,pc:850,ph:850},
  {k:'sps principal',  mu:22,mc:12,mh:4,pu:850,pc:850,ph:850},
  {k:'villanueva',     mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'omoa',           mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'cuyamel',        mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'ktm',            mu:4, mc:2, mh:0,pu:1000,pc:1000,ph:0},
  {k:'choloma',        mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'towncenter',     mu:6, mc:3, mh:0,pu:1000,pc:1000,ph:0},
  {k:'town center',    mu:6, mc:3, mh:0,pu:1000,pc:1000,ph:0},
  {k:'megamall',       mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  // Occidente
  {k:'san marcos ocotepeque',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'ocotepeque',     mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'cucuyagua',      mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'gracias',        mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'santa bárbara',  mu:5, mc:3, mh:2,pu:600,pc:600,ph:600},
  {k:'santa barbara',  mu:5, mc:3, mh:2,pu:600,pc:600,ph:600},
  {k:'la entrada',     mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'santa rosa de copán',mu:9,mc:5,mh:2,pu:600,pc:600,ph:600},
  {k:'santa rosa',     mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  // CSO 1
  {k:'catacamas',      mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'comayagua #2',   mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'comayagua 2',    mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'comayagua',      mu:27,mc:15,mh:4,pu:850,pc:850,ph:850}, // después de #2
  {k:'juticalpa',      mu:14,mc:8, mh:3,pu:600,pc:600,ph:600},
  {k:'la esperanza',   mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'siguatepeque',   mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'talanga',        mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  // CSO 2
  {k:'danli hero',     mu:8, mc:4, mh:0,pu:900,pc:900,ph:0},
  {k:'danlí hero',     mu:8, mc:4, mh:0,pu:900,pc:900,ph:0},
  {k:'danlí',          mu:17,mc:9, mh:3,pu:750,pc:750,ph:750},
  {k:'danli',          mu:17,mc:9, mh:3,pu:750,pc:750,ph:750},
  {k:'el paraíso',     mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'el paraiso',     mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'kennedy',        mu:5, mc:3, mh:2,pu:600,pc:600,ph:600},
  {k:'metromall',      mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'suyapa',         mu:10,mc:6, mh:3,pu:750,pc:750,ph:750},
  {k:'miramontes',     mu:15,mc:8, mh:4,pu:850,pc:850,ph:850},
  {k:'tgu santa fe',   mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'santa fe',       mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'trojes',         mu:13,mc:7, mh:3,pu:750,pc:750,ph:750},
  // Sur
  {k:'choluteca',      mu:14,mc:8, mh:3,pu:600,pc:600,ph:600},
  {k:'el triunfo',     mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'la paz',         mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'monjarás',       mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'monjaras',       mu:9, mc:5, mh:2,pu:600,pc:600,ph:600},
  {k:'san lorenzo',    mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
  {k:'san marcos de colón',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'san marcos de colon',mu:7,mc:4,mh:2,pu:600,pc:600,ph:600},
  {k:'marcala',        mu:7, mc:4, mh:2,pu:600,pc:600,ph:600},
];

function incMetasJefe(nombre){
  const n = (nombre||'').toLowerCase()
    .replace(/sucursal\s+movesa\s*/i,'')
    .replace(/sucursal\s+movesa\s*/i,'')
    .replace(/^sucursal\s+/i,'')
    .trim();
  // Buscar por keyword — orden importa (específico antes que genérico)
  for(const m of INC_METAS_JEFE){
    if(n.includes(m.k) || (nombre||'').toLowerCase().includes(m.k)) return m;
  }
  // Fallback por categoría
  const cat=incCatTienda(nombre);
  const mo={A4:850,A3:750,B3:600,B2:600}[cat]||600;
  return{mu:{A4:5,A3:4,B3:4,B2:4}[cat]||4,mc:{A4:3,A3:2,B3:2,B2:2}[cat]||2,mh:1,pu:mo,pc:mo,ph:mo};
}
function incAsesorInfo(alias){
  const s=(alias||'').toLowerCase();
  if(s.includes('ktm'))return{meta:3,base:1000,hero:1000,hOk:false};
  if(s.includes('town')||s.includes('towncenter'))return{meta:3,base:800,hero:1000,hOk:true};
  if(s.includes('danli hero')||s.includes('danlí hero'))return{meta:4,base:700,hero:700,hOk:false};
  const cat=incCatTienda(alias);
  if(cat==='A4')return{meta:5,base:600,hero:850,hOk:true};
  return{meta:4,base:500,hero:750,hOk:true};
}

/* ── Tabs ─────────────────────────────────────────────── */
function incTab(n,btn){
  ['sup','jefe','as'].forEach(t=>document.getElementById('inc-'+t).classList.add('inc-hidden'));
  document.querySelectorAll('.inc-tab').forEach(b=>b.classList.remove('on'));
  document.getElementById('inc-'+n).classList.remove('inc-hidden');
  btn.classList.add('on');
}

/* ── Semana ───────────────────────────────────────────── */
async function incSetSemana(s,btn){
  incSem=s;
  document.querySelectorAll('.sem-btn').forEach(b=>b.classList.remove('on'));
  btn.classList.add('on');
  ist('inc-slabel',(INC_SEM_LABELS[s]||'Semana '+s)+' · actualizando...');
  try{
    const [rs,rj,ra]=await Promise.all([
      fetch(`/metricas/portal_incentivos.php?format=json&action=supervisor&semana=${s}&anio=2026`).then(r=>r.json()),
      fetch(`/metricas/portal_incentivos.php?format=json&action=jefe&semana=${s}&anio=2026`).then(r=>r.json()),
      fetch(`/metricas/portal_incentivos.php?format=json&action=asesores&semana=${s}&anio=2026`).then(r=>r.json())
    ]);
    if(rs.ok)incData.sup=rs.data;
    if(rj.ok)incData.jefe=rj.data;
    if(ra.ok)incData.as=ra.data;
    ist('inc-slabel',(INC_SEM_LABELS[s]||'Semana '+s)+' · actualizado ✓');
  }catch(e){ist('inc-slabel','Error al actualizar: '+e.message);}
  incRenderAll();
}

/* ── RENDER SUPERVISOR ─────────────────────────────────── */
function incRenderSup(){
  const grid=document.getElementById('inc-zona-grid'); grid.innerHTML='';
  const zm={};
  (incData.sup||[]).forEach(r=>{const z=(r.zona||'').toUpperCase().trim();if(!z)return;if(!zm[z])zm[z]={u:0,c:0,h:0};zm[z].u+=(parseInt(r.und_total)||0);zm[z].c+=(parseInt(r.und_credito)||0);zm[z].h+=(parseInt(r.und_hero)||0);});
  let tU=0,mU=0,tC=0,mC=0,tH=0,mH=0,tB=0,zOk=0;
  Object.entries(INC_ZONAS).forEach(([k,meta])=>{
    const live=zm[k]||{u:0,c:0,h:0};
    const und=live.u,cred=live.c,hero=live.h;
    const pU=ipct(und,meta.und),pC=ipct(cred,meta.cred),pH=ipct(hero,meta.hero);
    const okU=und>=meta.und;
    let bono=0;if(okU){bono=700;if(cred>=meta.cred)bono+=700;if(hero>=meta.hero)bono+=1000;}
    tU+=und;mU+=meta.und;tC+=cred;mC+=meta.cred;tH+=hero;mH+=meta.hero;tB+=bono;if(okU)zOk++;
    const div=document.createElement('div');div.className='zc';
    div.innerHTML=`<div class="zh" onclick="this.nextElementSibling.classList.toggle('inc-hidden')">
      <div><div class="zn">${meta.label}</div><div class="zf">Foco: ${meta.foco.join(' · ')}</div></div>
      <div class="zm"><div class="zl">Unidades</div><div class="zv" style="color:${icP(pU)}">${und}</div><div class="zs">/ ${meta.und}</div><div class="ipw"><div class="ipb ${icC(pU)}" style="width:${iclamp(pU,0,100)}%"></div></div></div>
      <div class="zm"><div class="zl">Crédito</div><div class="zv" style="color:${icP(pC)}">${cred}</div><div class="zs">/ ${meta.cred}</div></div>
      <div class="zm"><div class="zl">HERO</div><div class="zv" style="color:${icP(pH)}">${hero}</div><div class="zs">/ ${meta.hero}</div></div>
      <div class="zm"><div class="zl">% Und</div><div class="zv" style="color:${icP(pU)}">${pU}%</div></div>
      <div class="zpct"><div class="zp" style="color:#FFB300">L. ${ifmt(bono)}</div><div class="zs">bono semana</div></div>
    </div>
    <div class="zb inc-hidden">Meta foco combinada: <strong>${meta.mf} und</strong> &nbsp;·&nbsp; Bono máx (2 tiendas foco): <strong style="color:#00C851">L. ${ifmt(okU?(1500+(cred>=meta.cred?1500:0)+(hero>=meta.hero?2000:0)):0)}</strong></div>`;
    grid.appendChild(div);
  });
  ist('is-und',`${tU}/${mU}`);ist('is-cred',`${tC}/${mC}`);ist('is-hero',`${tH}/${mH}`);
  ist('is-bono',`L. ${ifmt(tB)}`);ist('is-zok',zOk);
  isb('is-und-b',ipct(tU,mU));isb('is-cred-b',ipct(tC,mC));isb('is-hero-b',ipct(tH,mH));
}

/* ── RENDER JEFE ───────────────────────────────────────── */
function incRenderJefe(){
  const tbody=document.getElementById('ij-tbody'); tbody.innerHTML='';
  let uOk=0,cOk=0,hOk=0,tB=0,tot=0;
  const st=incSortState.jefe;
  const sorted=[...(incData.jefe||[])].sort((a,b)=>{
    if(!st.col) return 0;
    const va=incSortVal(a,st.col,'jefe'), vb=incSortVal(b,st.col,'jefe');
    if(typeof va==='string') return va.localeCompare(vb,'es')*st.dir;
    return (va-vb)*st.dir;
  });
  sorted.forEach(r=>{
    const nb=(r.nombre||r.suc_code||'').trim();
    if(nb.toUpperCase().includes('DCR')||nb.toUpperCase().includes('CORPORATIVO'))return;
    tot++;
    const und=parseInt(r.und_total)||0,cred=parseInt(r.und_credito)||0,hero=parseInt(r.und_hero)||0;
    const zona=(r.zona||'').toUpperCase().trim();
    const m=incMetasJefe(nb),cat=incCatTienda(nb);
    const p=ipct(und,m.mu),okU=und>=m.mu,okC=okU&&cred>=m.mc,okH=okU&&m.mh>0&&hero>=m.mh;
    let bono=0;if(okU){bono=m.pu;if(okC)bono+=m.pc;if(okH)bono+=m.ph;}
    if(okU)uOk++;if(okC)cOk++;if(okH)hOk++;tB+=bono;
    const tr=document.createElement('tr');
    tr.dataset.zona=zona;tr.dataset.estado=okU?'si':'no';tr.dataset.nombre=nb.toLowerCase();
    tr.innerHTML=`<td style="font-weight:600;font-size:12px">${nb}</td>
      <td style="font-size:10px;color:rgba(255,255,255,.45)">${izd(r.zona)||'—'}</td>
      <td><span class="catb c${cat}">${cat}</span></td>
      <td><span style="font-weight:700;color:${icP(p)}">${und}</span><span style="font-size:10px;color:rgba(255,255,255,.35)"> /${m.mu}</span><div class="ipw"><div class="ipb ${icC(p)}" style="width:${iclamp(p,0,100)}%"></div></div></td>
      <td><span style="color:${okC?'#FFB300':'#888'}">${cred}</span><span style="font-size:10px;color:rgba(255,255,255,.35)"> /${m.mc}</span></td>
      <td>${m.mh>0?`<span style="color:${okH?'#ff7070':'#888'}">${hero}</span><span style="font-size:10px;color:rgba(255,255,255,.35)"> /${m.mh}</span>`:ichip(false,true)}</td>
      <td><span style="font-weight:700;color:${icP(p)}">${p}%</span></td>
      <td>${ichip(okU&&und>0)}</td><td>${ichip(okC&&und>0)}</td>
      <td>${m.mh>0?ichip(okH&&und>0):ichip(false,true)}</td>
      <td style="text-align:right;font-weight:700;color:${bono>0?'#FFB300':'#888'}">L. ${ifmt(bono)}</td>`;
    tbody.appendChild(tr);
  });
  ist('ij-und',uOk);ist('ij-cred',cOk);ist('ij-hero',hOk);ist('ij-bono',`L. ${ifmt(tB)}`);ist('ij-total',`de ${tot} tiendas`);
  incFilterJefe();
}
function incFilterJefe(){
  const s=(document.getElementById('ij-srch')?.value||'').toLowerCase();
  const z=(document.getElementById('ij-zona')?.value||'').toUpperCase();
  const e=document.getElementById('ij-estado')?.value||'';
  document.querySelectorAll('#ij-tbody tr').forEach(tr=>{
    const ok=(!s||tr.dataset.nombre?.includes(s))&&(!z||tr.dataset.zona===z)&&(!e||tr.dataset.estado===e);
    tr.classList.toggle('inc-hidden',!ok);
  });
}

/* ── RENDER ASESORES ──────────────────────────────────── */
function incRenderAs(){
  const tbody=document.getElementById('ia-tbody'); tbody.innerHTML='';
  let tU=0,tB=0,ok=0;
  const st=incSortState.as;
  const enriched=(incData.as||[]).filter(r=>{
    const c=(r.cod||'').toUpperCase(),n=(r.nombre||'').toUpperCase();
    return!c.includes('DCR')&&!n.includes('DCR')&&!n.includes('CORPORATIVO');
  }).map(r=>{
    const und=parseInt(r.und_total)||0,hero=parseInt(r.und_hero)||0;
    const alias=r.suc_alias||r.suc_code||'';
    const cat=incCatTienda(alias),info=incAsesorInfo(alias);
    const cumpl=und>=info.meta,hCumpl=info.hOk&&hero>=1;
    const bono=!cumpl?0:(hCumpl?info.hero:info.base);
    return{...r,und,hero,meta:info.meta,cat,bono,cumpl,hCumpl,hOk:info.hOk};
  });
  if(st.col){
    enriched.sort((a,b)=>{
      const va=incSortVal({...a,und_total:a.und,und_hero:a.hero,suc_alias:a.suc_alias||a.suc_code},st.col,'as');
      const vb=incSortVal({...b,und_total:b.und,und_hero:b.hero,suc_alias:b.suc_alias||b.suc_code},st.col,'as');
      if(typeof va==='string') return va.localeCompare(vb,'es')*st.dir;
      return (va-vb)*st.dir;
    });
  } else {
    enriched.sort((a,b)=>{if(b.cumpl!==a.cumpl)return b.cumpl-a.cumpl;return(b.und/b.meta)-(a.und/a.meta);});
  }
  enriched.forEach((r,i)=>{
    tU+=r.und;tB+=r.bono;if(r.cumpl)ok++;
    const p=ipct(r.und,r.meta),pos=i+1;
    const pb=pos===1?'pos1':pos===2?'pos2':pos===3?'pos3':'posn';
    const icon=pos<=3?['🥇','🥈','🥉'][pos-1]:pos;
    const tr=document.createElement('tr');
    tr.dataset.zona=(r.zona||'').toUpperCase();tr.dataset.estado=r.cumpl?'si':'no';tr.dataset.nombre=(r.nombre||'').toLowerCase();
    tr.innerHTML=`<td><span class="posb ${pb}">${icon}</span></td>
      <td><strong style="font-size:12px">${r.nombre||'—'}</strong><div style="font-size:10px;color:rgba(255,255,255,.35)">${r.cod||''}</div></td>
      <td style="font-size:10px;color:rgba(255,255,255,.45)">${izd(r.zona)||'—'}</td>
      <td style="font-size:11px">${r.suc_alias||r.suc_code||'—'}</td>
      <td><span class="catb c${r.cat}">${r.cat}</span></td>
      <td><span style="font-weight:700;color:${icP(p)}">${r.und}</span><span style="font-size:10px;color:rgba(255,255,255,.35)"> /${r.meta}</span><div class="ipw"><div class="ipb ${icC(p)}" style="width:${iclamp(p,0,100)}%"></div></div></td>
      <td><span style="font-weight:700;color:${icP(p)}">${p}%</span></td>
      <td>${r.hOk?ichip(r.hCumpl):ichip(false,true)}</td>
      <td style="text-align:right;font-weight:700;color:${r.bono>0?'#FFB300':'#888'}">L. ${ifmt(r.bono)}</td>`;
    tbody.appendChild(tr);
  });
  ist('ia-total',enriched.length);ist('ia-und',tU);ist('ia-ok',ok);ist('ia-bono',`L. ${ifmt(tB)}`);
  incFilterAs();
}
function incFilterAs(){
  const s=(document.getElementById('ia-srch')?.value||'').toLowerCase();
  const z=(document.getElementById('ia-zona')?.value||'').toUpperCase();
  const e=document.getElementById('ia-estado')?.value||'';
  document.querySelectorAll('#ia-tbody tr').forEach(tr=>{
    const ok=(!s||tr.dataset.nombre?.includes(s))&&(!z||tr.dataset.zona===z)&&(!e||tr.dataset.estado===e);
    tr.classList.toggle('inc-hidden',!ok);
  });
}

/* ── EXCEL ─────────────────────────────────────────────── */
function incXls(rows,cols,file){
  const wb=XLSX.utils.book_new();
  const ws=XLSX.utils.aoa_to_sheet([cols,...rows]);
  ws['!cols']=cols.map((_,i)=>({wch:Math.min(Math.max(cols[i].length,...rows.map(r=>(r[i]??'').toString().length))+2,40)}));
  XLSX.utils.book_append_sheet(wb,ws,'Datos');XLSX.writeFile(wb,file);
}
function incXlsJefe(){
  const rows=[];
  (incData.jefe||[]).forEach(r=>{
    const nb=(r.nombre||r.suc_code||'').trim();
    if(nb.toUpperCase().includes('DCR')||nb.toUpperCase().includes('CORPORATIVO'))return;
    const und=parseInt(r.und_total)||0,cred=parseInt(r.und_credito)||0,hero=parseInt(r.und_hero)||0;
    const m=incMetasJefe(nb),cat=incCatTienda(nb),p=ipct(und,m.mu);
    const okU=und>=m.mu,okC=okU&&cred>=m.mc,okH=okU&&m.mh>0&&hero>=m.mh;
    let bono=0;if(okU){bono=m.pu;if(okC)bono+=m.pc;if(okH)bono+=m.ph;}
    rows.push([nb,izd(r.zona||''),cat,und,m.mu,cred,m.mc,hero,m.mh,p+'%',okU?'Sí':'No',okC?'Sí':'No',(m.mh>0?(okH?'Sí':'No'):'N/A'),bono]);
  });
  incXls(rows,['Tienda','Zona','Cat.','Und','Meta Und','Créd','Meta Créd','HERO','Meta HERO','% Und','✓Und','✓Créd','✓HERO','Bono'],`Incentivos_Jefe_S${incSem}_2026.xlsx`);
}
function incXlsAs(){
  const rows=[];let i=0;
  (incData.as||[]).filter(r=>{const c=(r.cod||'').toUpperCase(),n=(r.nombre||'').toUpperCase();return!c.includes('DCR')&&!n.includes('DCR')&&!n.includes('CORPORATIVO');})
  .map(r=>{const und=parseInt(r.und_total)||0,hero=parseInt(r.und_hero)||0,alias=r.suc_alias||r.suc_code||'',cat=incCatTienda(alias),info=incAsesorInfo(alias),cumpl=und>=info.meta,hCumpl=info.hOk&&hero>=1,bono=!cumpl?0:(hCumpl?info.hero:info.base);return{...r,und,hero,meta:info.meta,cat,bono,cumpl,hCumpl,hOk:info.hOk};})
  .sort((a,b)=>{if(b.cumpl!==a.cumpl)return b.cumpl-a.cumpl;return(b.und/b.meta)-(a.und/a.meta);})
  .forEach(r=>{i++;rows.push([i,r.nombre||'',r.cod||'',izd(r.zona||''),r.suc_alias||'',r.cat,r.und,r.meta,ipct(r.und,r.meta)+'%',r.hOk?(r.hCumpl?'Sí':'No'):'N/A',r.bono]);});
  incXls(rows,['#','Asesor','Código','Zona','Tienda','Cat.','Und','Meta','% Und','HERO/DUAL','Bono'],`Incentivos_Asesores_S${incSem}_2026.xlsx`);
}

/* ═══════════════════════════════════════════
   SORT — ordenamiento de columnas
═══════════════════════════════════════════ */
const incSortState = { jefe: {col:null, dir:1}, as: {col:null, dir:1} };

function incSort(table, col, th) {
  const st = incSortState[table];
  // Mismo col → invertir dirección; nuevo col → ascendente
  if (st.col === col) { st.dir *= -1; } else { st.col = col; st.dir = 1; }
  // Limpiar clases de todos los th de esa tabla
  const tableEl = document.getElementById(table==='jefe'?'ij-table':'ia-table');
  tableEl.querySelectorAll('th').forEach(h => h.classList.remove('sort-asc','sort-desc'));
  th.classList.add(st.dir === 1 ? 'sort-asc' : 'sort-desc');
  // Re-renderizar con sort activo
  if (table === 'jefe') incRenderJefe(); else incRenderAs();
}

// Extrae valor numérico/string de una fila según columna
function incSortVal(row, col, table) {
  if (table === 'jefe') {
    const nb=(row.nombre||row.suc_code||'').trim();
    const m=incMetasJefe(nb);
    const und=parseInt(row.und_total)||0, cred=parseInt(row.und_credito)||0, hero=parseInt(row.und_hero)||0;
    const cat=incCatTienda(nb);
    const okU=und>=m.mu, okC=okU&&cred>=m.mc, okH=okU&&m.mh>0&&hero>=m.mh;
    let bono=0; if(okU){bono=m.pu;if(okC)bono+=m.pc;if(okH)bono+=m.ph;}
    const vals = { nombre:nb.toLowerCase(), zona:(izd(row.zona||'')||'').toLowerCase(),
      cat:cat, und:und, cred:cred, hero:hero, pct:ipct(und,m.mu),
      okU:okU?1:0, okC:okC?1:0, okH:okH?1:0, bono:bono };
    return vals[col] ?? 0;
  } else {
    const und=parseInt(row.und_total)||0, hero=parseInt(row.und_hero)||0;
    const alias=row.suc_alias||row.suc_code||'';
    const cat=incCatTienda(alias), info=incAsesorInfo(alias);
    const cumpl=und>=info.meta, hCumpl=info.hOk&&hero>=1;
    const bono=!cumpl?0:(hCumpl?info.hero:info.base);
    const vals = { pos: ipct(und,info.meta), nombre:(row.nombre||'').toLowerCase(),
      zona:(izd(row.zona||'')||'').toLowerCase(), tienda:(row.suc_alias||'').toLowerCase(),
      cat:cat, und:und, pct:ipct(und,info.meta), hero:hero, bono:bono };
    return vals[col] ?? 0;
  }
}

/* ── Init ─────────────────────────────────────────────── */
function incRenderAll(){incRenderSup();incRenderJefe();incRenderAs();}
incRenderAll();
setInterval(()=>incSetSemana(incSem,document.querySelector('.sem-btn.on')),10*60*1000);
</script>
