<?php
/**
 * portal_acelerador.php — Portal ACELERADOR S35 (24-30 agosto 2026) · MOVESA
 * URL: localhost/metricas/portal_acelerador.php
 *
 * INCENTIVO EXCLUSIVO POR SOBRECUMPLIMIENTO — ADICIONAL AL BONO SEMANAL
 *
 * ── ASESORES ──
 *  Requiere haber cumplido el 100% de su meta de unidades (por categoría).
 *  Por cada unidad vendida POR ENCIMA de la meta:
 *    · Sin tienda al 100%:  L. 200 por unidad extra
 *    · Con tienda al 100%:  L. 400 por unidad extra
 *  "Tienda al 100%" = TODOS los asesores activos de la tienda cumplen su meta.
 *
 * ── JEFES DE TIENDA ──
 *  Unidades es la LLAVE. Si no la cumple: bono acelerador = L. 0.
 *  Al cumplir Unidades:  +30% del bono base de Unidades
 *  Al cumplir Crédito:   +30% del bono base de Crédito  (solo si Unidades OK)
 *  Al cumplir HERO:      +30% del bono base de HERO    (solo si Unidades OK)
 *  El "bono base por indicador" viene del esquema semanal por categoría.
 *
 * Meta global CD MOVESA: 300 unidades (indicativa)
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/app/Core/Database.php';
$pdo  = \app\Core\Database::getInstance()->getConnection();
$dbOk = ($pdo !== null);

// ─── Rango fijo de la promoción (S35 · 24-30 agosto 2026) ─────────────────────
$SEM        = 35;
$ANIO       = 2026;
$INI        = '2026-08-24';
$FIN        = '2026-08-30';
$META_GLOBAL_UND = 300;
$RATE_SIN_TIENDA = 200;
$RATE_CON_TIENDA = 400;
$ACEL_PCT        = 0.30;

// ─── Meta unidades y bono por indicador · JEFE DE TIENDA (categoría) ──────────
// (Meta unidades / crédito / HERO por tienda; bono por indicador = L. base A4/A3/B3/B2)
// La categoría define el "bono por indicador" del jefe:
//   A4=L.850 · A3=L.750 · B3=L.600 · B2=L.600 (esquema Junio 2026 vigente)
$BONO_INDICADOR_CAT = ['A4'=>850, 'A3'=>750, 'B3'=>600, 'B2'=>600];

// Tabla de metas semanales por tienda (nombre normalizado → cat, meta_und, meta_cred, meta_hero)
$METAS_TIENDA = [
  // A4
  'SPS ACACIAS'                 => ['cat'=>'A4','und'=>22,'cred'=>12,'hero'=>4],
  'SPS PRINCIPAL'               => ['cat'=>'A4','und'=>22,'cred'=>12,'hero'=>4],
  'COMAYAGUA'                   => ['cat'=>'A4','und'=>27,'cred'=>15,'hero'=>4],
  'TGU MIRAMONTES'              => ['cat'=>'A4','und'=>15,'cred'=>8, 'hero'=>4],
  // A3
  'LA CEIBA'                    => ['cat'=>'A3','und'=>12,'cred'=>7, 'hero'=>3],
  'ROATAN'                      => ['cat'=>'A3','und'=>12,'cred'=>7, 'hero'=>3],
  'DANLI'                       => ['cat'=>'A3','und'=>17,'cred'=>9, 'hero'=>3],
  'SUYAPA'                      => ['cat'=>'A3','und'=>10,'cred'=>6, 'hero'=>3],
  'TROJES'                      => ['cat'=>'A3','und'=>13,'cred'=>7, 'hero'=>3],
  // B3
  'TOCOA'                       => ['cat'=>'B3','und'=>10,'cred'=>6, 'hero'=>3],
  'JUTICALPA'                   => ['cat'=>'B3','und'=>14,'cred'=>8, 'hero'=>3],
  'CHOLUTECA'                   => ['cat'=>'B3','und'=>14,'cred'=>8, 'hero'=>3],
  // B2 (resto, meta típica 9/5/2, algunas 7/4/2 o 6/3/2)
  'SABA'                        => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'OLANCHITO'                   => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'TELA ATLANTIDA'              => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'SAN JUAN'                    => ['cat'=>'B2','und'=>6, 'cred'=>3, 'hero'=>2],
  'YORO YORO'                   => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'PENA BLANCA'                 => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'MORAZAN YORO'                => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'PROGRESO 2'                  => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'EL NEGRITO'                  => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'PROGRESO'                    => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'SANTA CRUZ YOJOA'            => ['cat'=>'B2','und'=>6, 'cred'=>3, 'hero'=>2],
  'VILLANUEVA'                  => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'OMOA'                        => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'CUYAMEL'                     => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'KTM'                         => ['cat'=>'B2','und'=>4, 'cred'=>2, 'hero'=>0],
  'CHOLOMA'                     => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'TOWNCENTER SPS'              => ['cat'=>'B2','und'=>6, 'cred'=>3, 'hero'=>0],
  'MEGAMALL SPS'                => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'SAN MARCOS OCOTEPEQUE'       => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'CUCUYAGUA'                   => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'GRACIAS'                     => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'SANTA BARBARA'               => ['cat'=>'B2','und'=>5, 'cred'=>3, 'hero'=>2],
  'LA ENTRADA'                  => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'SANTA ROSA DE COPAN'         => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'CATACAMAS'                   => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'LA ESPERANZA'                => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'SIGUATEPEQUE'                => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'TALANGA'                     => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'COMAYAGUA 2'                 => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'DANLI HERO'                  => ['cat'=>'B2','und'=>8, 'cred'=>4, 'hero'=>0],
  'EL PARAISO'                  => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'KENNEDY'                     => ['cat'=>'B2','und'=>5, 'cred'=>3, 'hero'=>2],
  'METROMALL'                   => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'TGU SANTA FE'                => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'EL TRIUNFO CHOLUTECA'        => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'LA PAZ'                      => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'MONJARAS CHOLUTECA'          => ['cat'=>'B2','und'=>9, 'cred'=>5, 'hero'=>2],
  'SAN LORENZO'                 => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'SAN MARCOS DE COLON'         => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
  'MARCALA'                     => ['cat'=>'B2','und'=>7, 'cred'=>4, 'hero'=>2],
];

// Meta unidades por categoría · ASESOR (mismo para todos por cat, salvo especiales)
$META_ASESOR_CAT = ['A4'=>5, 'A3'=>4, 'B3'=>4, 'B2'=>4];
// Especiales por tienda
$META_ASESOR_ESPECIAL = ['KTM'=>3, 'TOWNCENTER SPS'=>3, 'DANLI HERO'=>4];

/* ── Helpers ─────────────────────────────────────────────────── */
function normNombre(?string $s): string {
    if (!$s) return '';
    $s = strtoupper(trim($s));
    // Quitar acentos
    $s = strtr($s, ['Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N']);
    // Quitar prefijos comunes "SUCURSAL MOVESA", "SUCURSAL", "MOVESA"
    $s = preg_replace('/^(SUCURSAL\s+)?(MOVESA\s+)?/', '', $s);
    // Quitar caracteres no alfanuméricos excepto espacios/números
    $s = preg_replace('/[^\w\s]/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

function metaTiendaLookup(array $METAS, string $nombreRaw): ?array {
    $n = normNombre($nombreRaw);
    // Match exacto
    if (isset($METAS[$n])) return $METAS[$n];
    // Match parcial (contiene)
    foreach ($METAS as $key=>$val) {
        if (strpos($n, $key) !== false || strpos($key, $n) !== false) return $val;
    }
    return null;
}

function excluir(?string $s): bool {
    $u = strtoupper((string)$s);
    return strpos($u, 'DCR') !== false || strpos($u, 'CORPORATIVO') !== false;
}

/* ── Consulta ventas · TIENDA (para bono jefe + tienda al 100%) ─ */
$tiendas = []; // suc_code => [nombre, zona, und, cred, hero]
if ($dbOk) {
    try {
        $st = $pdo->prepare("
            SELECT V.SUC_CODE                                       AS suc_code,
                   ISNULL(W.WhsName, V.SUC_CODE)                   AS nombre,
                   ISNULL(W.U_Zona,'')                             AS zona,
                   SUM(CONVERT(INT, V.QUANTITY))                   AS und,
                   SUM(CASE WHEN V.TOTAL_CREDITO_USD > 0
                            THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS cred,
                   SUM(CASE WHEN UPPER(V.MARCA)='HERO'
                            THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS hero
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
            LEFT JOIN MOVESA..OWHS AS W
                ON W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND V.CANAL IN ('CD','TELEVENTAS')
            GROUP BY V.SUC_CODE, W.WhsName, W.U_Zona
        ");
        $st->execute([':ini'=>$INI, ':fin'=>$FIN]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (excluir($r['nombre'])) continue;
            $tiendas[trim($r['suc_code'])] = $r;
        }
    } catch (Exception $e) {}
}

/* ── Consulta ventas · ASESOR (unidades + cred + hero) ────────── */
$vMap = []; // cod → row
if ($dbOk) {
    try {
        $stV = $pdo->prepare("
            SELECT V.VENDEDOR                              AS cod,
                   SUM(CONVERT(INT,V.QUANTITY))            AS und,
                   SUM(CASE WHEN V.TOTAL_CREDITO_USD>0
                            THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS cred,
                   SUM(CASE WHEN UPPER(V.MARCA)='HERO'
                            THEN CONVERT(INT,V.QUANTITY) ELSE 0 END) AS hero
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
            WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND V.CANAL IN ('CD','TELEVENTAS')
              AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR))<>''
            GROUP BY V.VENDEDOR
        ");
        $stV->execute([':ini'=>$INI, ':fin'=>$FIN]);
        foreach ($stV->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $vMap[trim($r['cod'])] = $r;
        }
    } catch (Exception $e) {}
}

/* ── Catálogo de asesores activos ─────────────────────────────── */
$asesoresCat = [];
if ($dbOk) {
    try {
        $stU = $pdo->query("
            SELECT A.[USER] AS cod, ISNULL(A.NOMBRE,A.[USER]) AS nombre,
                   A.ZONA AS zona, A.SUC_CODE AS suc_code,
                   ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS suc_alias
            FROM MOVESA..PT_VW_USUARIOS AS A
            WHERE A.ROL='VENDEDOR' AND A.ESTADO=1
        ");
        $asesoresCat = $stU->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

/* ── Cálculo · ASESORES ──────────────────────────────────────── */
$asesoresRows = []; // datos para render
$asesoresPorTienda = [];
foreach ($asesoresCat as $u) {
    $cod = trim($u['cod'] ?? '');
    if (!$cod) continue;
    if (excluir($u['suc_alias'] ?? '') || excluir($u['nombre'] ?? '')) continue;
    $suc = trim($u['suc_code'] ?? '');
    $sucNom = trim($u['suc_alias'] ?? $suc);
    $meta = metaTiendaLookup($METAS_TIENDA, $sucNom);
    $cat  = $meta['cat'] ?? 'B2';
    $nombNorm = normNombre($sucNom);
    // Meta unidades del ASESOR según categoría (con excepciones)
    $metaU = $META_ASESOR_ESPECIAL[$nombNorm] ?? ($META_ASESOR_CAT[$cat] ?? 4);
    $v = $vMap[$cod] ?? ['und'=>0,'cred'=>0,'hero'=>0];
    $real = (int)$v['und'];
    $cumple = $real >= $metaU;
    $extras = max(0, $real - $metaU);
    $row = [
        'cod'=>$cod,
        'nombre'=>trim($u['nombre'] ?? $cod),
        'zona'=>trim($u['zona'] ?? ''),
        'suc_code'=>$suc,
        'suc_nombre'=>$sucNom,
        'cat'=>$cat,
        'meta_und'=>$metaU,
        'real_und'=>$real,
        'cumple'=>$cumple,
        'extras'=>$extras,
    ];
    $asesoresRows[] = $row;
    if (!isset($asesoresPorTienda[$suc])) $asesoresPorTienda[$suc] = ['total'=>0,'cumple'=>0];
    $asesoresPorTienda[$suc]['total']++;
    if ($cumple) $asesoresPorTienda[$suc]['cumple']++;
}

// Tienda al 100% = todos los asesores activos cumplieron
foreach ($asesoresRows as &$r) {
    $stats = $asesoresPorTienda[$r['suc_code']] ?? ['total'=>0,'cumple'=>0];
    $t100  = ($stats['total'] > 0 && $stats['cumple'] === $stats['total']);
    $rate  = $t100 ? $RATE_CON_TIENDA : $RATE_SIN_TIENDA;
    $bono  = $r['cumple'] ? ($r['extras'] * $rate) : 0;
    $r['tienda_100'] = $t100;
    $r['rate']       = $rate;
    $r['bono_acel']  = $bono;
}
unset($r);

/* ── Cálculo · JEFES DE TIENDA ────────────────────────────────── */
$jefesRows = [];
foreach ($tiendas as $suc_code => $t) {
    $meta = metaTiendaLookup($METAS_TIENDA, $t['nombre']);
    if (!$meta) continue; // sin categoría no aplica
    $cat  = $meta['cat'];
    $bonoInd = $BONO_INDICADOR_CAT[$cat] ?? 600;
    $cumpU = ((int)$t['und'])  >= $meta['und'];
    $cumpC = ((int)$t['cred']) >= $meta['cred'];
    $cumpH = ((int)$t['hero']) >= $meta['hero'];
    // Regla llave: si NO cumple Unidades, nada se abre
    $bU = $cumpU ? round($bonoInd * $ACEL_PCT, 2) : 0;
    $bC = ($cumpU && $cumpC) ? round($bonoInd * $ACEL_PCT, 2) : 0;
    $bH = ($cumpU && $cumpH && $meta['hero'] > 0) ? round($bonoInd * $ACEL_PCT, 2) : 0;
    $jefesRows[] = [
        'suc_code'=>$suc_code,
        'nombre'=>$t['nombre'],
        'zona'=>$t['zona'],
        'cat'=>$cat,
        'bono_ind'=>$bonoInd,
        'meta_und'=>$meta['und'],
        'meta_cred'=>$meta['cred'],
        'meta_hero'=>$meta['hero'],
        'real_und'=>(int)$t['und'],
        'real_cred'=>(int)$t['cred'],
        'real_hero'=>(int)$t['hero'],
        'cumple_und'=>$cumpU,
        'cumple_cred'=>$cumpC,
        'cumple_hero'=>$cumpH,
        'bono_u'=>$bU,
        'bono_c'=>$bC,
        'bono_h'=>$bH,
        'bono_total'=>$bU + $bC + $bH,
    ];
}

/* ── Totales generales ────────────────────────────────────────── */
$totalGlobalUnd = array_sum(array_map(fn($t)=>(int)$t['und'], $tiendas));
$totalBonoAsesor = array_sum(array_map(fn($r)=>(float)$r['bono_acel'], $asesoresRows));
$totalBonoJefe   = array_sum(array_map(fn($r)=>(float)$r['bono_total'], $jefesRows));
$asesoresConBono = count(array_filter($asesoresRows, fn($r)=>$r['bono_acel']>0));
$jefesConBono    = count(array_filter($jefesRows, fn($r)=>$r['bono_total']>0));
$tiendas100      = count(array_filter($asesoresPorTienda, fn($s)=>$s['total']>0 && $s['cumple']===$s['total']));

$genAt = date('d/m/Y H:i:s');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Portal ACELERADOR S35 · Movesa</title>
<style>
:root{
  --rojo:#C8102E;--rojo-dark:#9B0D23;--gris:#1A1A2E;--gris-medio:#2D2D44;
  --blanco:#FFFFFF;--verde:#00C851;--amarillo:#FFB300;--azul:#42A5F5;
  --naranja:#FF6B35;--card:#242438;--border:rgba(255,255,255,.08);--muted:#A0A0C0;
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--gris);color:var(--blanco);min-height:100vh}
.header{background:linear-gradient(135deg,#FF6B35 0%,#C8102E 100%);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;box-shadow:0 4px 20px rgba(0,0,0,.4);position:sticky;top:0;z-index:100}
.logo{font-size:24px;font-weight:900;letter-spacing:-.5px}
.logo span{color:rgba(255,255,255,.55);font-weight:600}
.badge-acel{display:inline-block;background:rgba(255,255,255,.22);border:1px solid rgba(255,255,255,.4);padding:4px 12px;border-radius:20px;font-size:11px;font-weight:800;margin-left:12px;letter-spacing:.5px;text-transform:uppercase}
.header-sub{font-size:11px;color:rgba(255,255,255,.85);margin-top:3px;font-weight:600}
.week-tag{background:rgba(0,0,0,.25);border:1px solid rgba(255,255,255,.3);padding:8px 16px;border-radius:12px;font-size:13px;font-weight:700}
.week-tag span{color:#FFD700}
.main{padding:22px 26px;max-width:1500px;margin:0 auto}
.tabs{display:flex;gap:4px;background:var(--gris-medio);border-radius:12px;padding:5px;margin-bottom:22px;width:fit-content}
.tab-btn{padding:10px 22px;border:none;background:transparent;color:var(--muted);border-radius:9px;cursor:pointer;font-size:13px;font-weight:700;transition:all .2s;display:flex;align-items:center;gap:7px}
.tab-btn:hover{color:#fff;background:rgba(255,255,255,.05)}
.tab-btn.active{background:linear-gradient(135deg,#FF6B35,#C8102E);color:#fff}
.summary-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:22px}
.summary-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:16px 18px;position:relative;overflow:hidden}
.summary-card::before{content:'';position:absolute;top:0;left:0;width:4px;height:100%;background:var(--accent,var(--rojo))}
.summary-card .lbl{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px}
.summary-card .val{font-size:26px;font-weight:800;line-height:1.1}
.summary-card .sub{font-size:11px;color:var(--muted);margin-top:4px}
.progress{height:6px;background:rgba(255,255,255,.06);border-radius:3px;overflow:hidden;margin-top:8px}
.progress .bar{height:100%;background:linear-gradient(90deg,#FF6B35,#FFD700);border-radius:3px;transition:width .5s}
.mecanica{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:16px 18px;margin-bottom:16px}
.mecanica h3{font-size:14px;font-weight:800;margin-bottom:10px;color:#FFD700}
.mecanica-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px}
.mecanica-card{background:var(--gris);border:1px solid var(--border);border-radius:10px;padding:13px 15px}
.mecanica-card .n{font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase;margin-bottom:4px}
.mecanica-card .t{font-size:14px;font-weight:800;color:#fff;margin-bottom:6px}
.mecanica-card .v{font-size:20px;font-weight:900;color:#FFD700}
.mecanica-card .d{font-size:12px;color:var(--muted);margin-top:4px;line-height:1.4}
.section{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:16px 18px;margin-bottom:16px}
.filter-row{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;align-items:center}
.filter-input,.filter-select{background:var(--gris);border:1px solid var(--border);color:#fff;padding:8px 12px;border-radius:8px;font-size:13px}
.filter-select option{background:var(--gris);color:#fff}
.filter-input{min-width:240px}
.filter-input::placeholder{color:var(--muted)}
.table-wrap{overflow-x:auto;border-radius:10px;border:1px solid var(--border)}
table.dt{width:100%;border-collapse:collapse;font-size:12.5px;min-width:1000px}
table.dt th{background:var(--gris-medio);color:#fff;font-weight:700;text-align:left;padding:10px 12px;border-bottom:2px solid var(--border);white-space:nowrap;font-size:11px;text-transform:uppercase;letter-spacing:.3px;position:sticky;top:0}
table.dt td{padding:9px 12px;border-bottom:1px solid var(--border);white-space:nowrap}
table.dt tr:hover td{background:rgba(255,255,255,.03)}
.txt-right{text-align:right}.txt-center{text-align:center}
.mono{font-variant-numeric:tabular-nums}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:12px;font-size:10.5px;font-weight:700;letter-spacing:.3px}
.pill.ok{background:rgba(0,200,81,.18);color:#7CE29B;border:1px solid rgba(0,200,81,.4)}
.pill.no{background:rgba(192,0,0,.15);color:#ff8080;border:1px solid rgba(192,0,0,.35)}
.pill.cat{background:rgba(66,165,245,.14);color:#7EC6FF;border:1px solid rgba(66,165,245,.35);font-weight:800}
.pill.t100{background:linear-gradient(135deg,#FFD700,#FF8C00);color:#000;border:1px solid #FFD700;font-weight:800}
.pill.rate{background:rgba(255,107,53,.15);color:#FFB380;border:1px solid rgba(255,107,53,.4);font-weight:700}
.bono{font-weight:800;color:#FFD700}
.total-row{background:linear-gradient(135deg,rgba(255,107,53,.14),rgba(200,16,46,.10));font-weight:800}
.hidden{display:none!important}
.footer{text-align:center;padding:20px;color:var(--muted);font-size:11px}
.footer a{color:var(--azul)}
.dot-live{width:8px;height:8px;border-radius:50%;background:<?= $dbOk?'#00C851':'#ff5555' ?>;animation:pulse 1.5s infinite;display:inline-block;vertical-align:middle;margin-right:6px}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.5}}
</style>
</head>
<body>

<header class="header">
  <div>
    <div class="logo">MOVE<span>SA</span> ACELERADOR<span class="badge-acel">🚀 Semana especial</span></div>
    <div class="header-sub">Bono extra por sobrecumplimiento · <?= date('d M Y', strtotime($INI)) ?> — <?= date('d M Y', strtotime($FIN)) ?></div>
  </div>
  <div class="week-tag">Semana ISO <span>S<?= $SEM ?></span> · <?= $ANIO ?></div>
</header>

<div class="main">

  <div class="summary-row">
    <div class="summary-card" style="--accent:#FFD700">
      <div class="lbl">Meta global CD MOVESA</div>
      <div class="val"><?= $totalGlobalUnd ?> <span style="font-size:14px;color:var(--muted);font-weight:400">/ <?= $META_GLOBAL_UND ?> und</span></div>
      <div class="progress"><div class="bar" style="width:<?= min(100, round($totalGlobalUnd*100/$META_GLOBAL_UND)) ?>%"></div></div>
      <div class="sub"><?= round($totalGlobalUnd*100/$META_GLOBAL_UND) ?>% de la meta semanal</div>
    </div>
    <div class="summary-card" style="--accent:var(--verde)">
      <div class="lbl">Tiendas al 100%</div>
      <div class="val"><?= $tiendas100 ?></div>
      <div class="sub">activan la unidad extra a L. 400</div>
    </div>
    <div class="summary-card" style="--accent:var(--azul)">
      <div class="lbl">Asesores con bono acelerador</div>
      <div class="val"><?= $asesoresConBono ?></div>
      <div class="sub">de <?= count($asesoresRows) ?> asesores activos</div>
    </div>
    <div class="summary-card" style="--accent:var(--naranja)">
      <div class="lbl">Jefes con bono acelerador</div>
      <div class="val"><?= $jefesConBono ?></div>
      <div class="sub">de <?= count($jefesRows) ?> tiendas evaluadas</div>
    </div>
    <div class="summary-card" style="--accent:#FFD700">
      <div class="lbl">Bono acelerador total (L.)</div>
      <div class="val bono">L. <?= number_format($totalBonoAsesor + $totalBonoJefe, 0, '.', ',') ?></div>
      <div class="sub">extra sobre el bono semanal habitual</div>
    </div>
  </div>

  <div class="mecanica">
    <h3>🚀 Mecánica del acelerador — se paga ADICIONAL al bono semanal habitual</h3>
    <div class="mecanica-grid">
      <div class="mecanica-card">
        <div class="n">Palanca 1 · Asesor sobrecumple</div>
        <div class="t">Sin tienda al 100%</div>
        <div class="v">+L. <?= $RATE_SIN_TIENDA ?></div>
        <div class="d">por cada unidad vendida por encima de la meta de su categoría</div>
      </div>
      <div class="mecanica-card">
        <div class="n">Palanca 2 · Tienda al 100%</div>
        <div class="t">Todos los asesores cumplieron</div>
        <div class="v">+L. <?= $RATE_CON_TIENDA ?></div>
        <div class="d">cada unidad extra sube de L. 200 a L. 400 (premia el trabajo en equipo)</div>
      </div>
      <div class="mecanica-card">
        <div class="n">Palanca 3 · Jefe de Tienda</div>
        <div class="t">Unidades = LLAVE</div>
        <div class="v">+<?= round($ACEL_PCT*100) ?>%</div>
        <div class="d">Al cumplir Unidades se abre +30% en ese indicador. Con los 3 al 100%, +30% en cada uno.</div>
      </div>
    </div>
  </div>

  <div class="tabs">
    <button class="tab-btn active" data-tab="tab-jefes" onclick="switchTab('tab-jefes')">🏪 Jefes de Tienda</button>
    <button class="tab-btn" data-tab="tab-asesores" onclick="switchTab('tab-asesores')">🧑‍💼 Asesores</button>
  </div>

  <!-- ═════════ TAB JEFES ═════════ -->
  <div id="tab-jefes">
    <div class="section">
      <div class="filter-row">
        <input class="filter-input" id="fJefe" placeholder="🔍 Buscar tienda o zona..." oninput="filtrarJefes()">
        <select class="filter-select" id="fCatJefe" onchange="filtrarJefes()">
          <option value="">Todas las categorías</option>
          <option value="A4">A4</option><option value="A3">A3</option>
          <option value="B3">B3</option><option value="B2">B2</option>
        </select>
        <select class="filter-select" id="fEstadoJefe" onchange="filtrarJefes()">
          <option value="">Todos los estados</option>
          <option value="ganan">Solo los que ganan bono</option>
          <option value="pierden">Solo los que NO ganan</option>
        </select>
        <span style="color:var(--muted);font-size:12px;margin-left:auto">
          <span class="dot-live"></span> <?= $dbOk?'BD conectada':'Sin conexión' ?> · Actualizado <?= $genAt ?>
        </span>
      </div>
      <div class="table-wrap">
        <table class="dt" id="tblJefes">
          <thead>
            <tr>
              <th>Tienda</th><th>Zona</th><th>Cat</th>
              <th class="txt-right">Bono/ind</th>
              <th class="txt-center">Und M/R</th><th class="txt-center">🔑 Und OK</th>
              <th class="txt-right">+30% Und</th>
              <th class="txt-center">Créd M/R</th><th class="txt-center">Créd OK</th>
              <th class="txt-right">+30% Créd</th>
              <th class="txt-center">HERO M/R</th><th class="txt-center">HERO OK</th>
              <th class="txt-right">+30% HERO</th>
              <th class="txt-right">TOTAL EXTRA</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($jefesRows as $r): ?>
            <tr data-cat="<?= $r['cat'] ?>" data-gana="<?= $r['bono_total']>0?'1':'0' ?>"
                data-buscar="<?= htmlspecialchars(strtolower($r['nombre'].' '.$r['zona']), ENT_QUOTES) ?>">
              <td><b><?= htmlspecialchars($r['nombre']) ?></b></td>
              <td><?= htmlspecialchars($r['zona']) ?></td>
              <td class="txt-center"><span class="pill cat"><?= $r['cat'] ?></span></td>
              <td class="txt-right mono">L. <?= number_format($r['bono_ind'],0,'.',',') ?></td>
              <td class="txt-center mono"><?= $r['meta_und'] ?> / <b><?= $r['real_und'] ?></b></td>
              <td class="txt-center"><span class="pill <?= $r['cumple_und']?'ok':'no' ?>"><?= $r['cumple_und']?'✓ Sí':'✗ No' ?></span></td>
              <td class="txt-right mono bono">L. <?= number_format($r['bono_u'],0,'.',',') ?></td>
              <td class="txt-center mono"><?= $r['meta_cred'] ?> / <b><?= $r['real_cred'] ?></b></td>
              <td class="txt-center"><span class="pill <?= $r['cumple_cred']?'ok':'no' ?>"><?= $r['cumple_cred']?'✓ Sí':'✗ No' ?></span></td>
              <td class="txt-right mono bono">L. <?= number_format($r['bono_c'],0,'.',',') ?></td>
              <td class="txt-center mono"><?= $r['meta_hero'] ?> / <b><?= $r['real_hero'] ?></b></td>
              <td class="txt-center"><span class="pill <?= $r['cumple_hero']?'ok':'no' ?>"><?= $r['cumple_hero']?'✓ Sí':'✗ No' ?></span></td>
              <td class="txt-right mono bono">L. <?= number_format($r['bono_h'],0,'.',',') ?></td>
              <td class="txt-right mono total-row" style="color:#FFD700;font-size:14px">L. <?= number_format($r['bono_total'],0,'.',',') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="total-row">
              <td colspan="13" class="txt-right"><b>TOTAL BONO ACELERADOR · JEFES DE TIENDA</b></td>
              <td class="txt-right mono" style="color:#FFD700;font-size:15px"><b>L. <?= number_format($totalBonoJefe,0,'.',',') ?></b></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <!-- ═════════ TAB ASESORES ═════════ -->
  <div id="tab-asesores" class="hidden">
    <div class="section">
      <div class="filter-row">
        <input class="filter-input" id="fAses" placeholder="🔍 Buscar asesor, tienda o zona..." oninput="filtrarAsesores()">
        <select class="filter-select" id="fCatAses" onchange="filtrarAsesores()">
          <option value="">Todas las categorías</option>
          <option value="A4">A4</option><option value="A3">A3</option>
          <option value="B3">B3</option><option value="B2">B2</option>
        </select>
        <select class="filter-select" id="fT100" onchange="filtrarAsesores()">
          <option value="">Tienda al 100% (todos)</option>
          <option value="1">Solo tiendas al 100%</option>
          <option value="0">Solo tiendas NO al 100%</option>
        </select>
        <select class="filter-select" id="fEstadoAs" onchange="filtrarAsesores()">
          <option value="">Todos los estados</option>
          <option value="ganan">Solo los que ganan bono</option>
          <option value="pierden">Solo los que NO ganan</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="dt" id="tblAsesores">
          <thead>
            <tr>
              <th>Asesor</th><th>Cód</th><th>Tienda</th><th>Zona</th><th>Cat</th>
              <th class="txt-center">Meta Und</th><th class="txt-center">Real Und</th>
              <th class="txt-center">Cumplió</th>
              <th class="txt-center">Und extra</th>
              <th class="txt-center">Tienda 100%</th>
              <th class="txt-right">L./und</th>
              <th class="txt-right">BONO ACELERADOR</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($asesoresRows as $r): ?>
            <tr data-cat="<?= $r['cat'] ?>" data-t100="<?= $r['tienda_100']?'1':'0' ?>"
                data-gana="<?= $r['bono_acel']>0?'1':'0' ?>"
                data-buscar="<?= htmlspecialchars(strtolower($r['nombre'].' '.$r['suc_nombre'].' '.$r['zona']), ENT_QUOTES) ?>">
              <td><b><?= htmlspecialchars($r['nombre']) ?></b></td>
              <td class="mono" style="color:var(--muted)"><?= htmlspecialchars($r['cod']) ?></td>
              <td><?= htmlspecialchars($r['suc_nombre']) ?></td>
              <td><?= htmlspecialchars($r['zona']) ?></td>
              <td class="txt-center"><span class="pill cat"><?= $r['cat'] ?></span></td>
              <td class="txt-center mono"><?= $r['meta_und'] ?></td>
              <td class="txt-center mono"><b><?= $r['real_und'] ?></b></td>
              <td class="txt-center"><span class="pill <?= $r['cumple']?'ok':'no' ?>"><?= $r['cumple']?'✓ Sí':'✗ No' ?></span></td>
              <td class="txt-center mono"><b><?= $r['extras'] ?></b></td>
              <td class="txt-center"><?= $r['tienda_100']?'<span class="pill t100">⭐ Sí</span>':'<span class="pill no">✗ No</span>' ?></td>
              <td class="txt-right mono"><span class="pill rate">L. <?= $r['rate'] ?></span></td>
              <td class="txt-right mono bono" style="font-size:14px">L. <?= number_format($r['bono_acel'],0,'.',',') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="total-row">
              <td colspan="11" class="txt-right"><b>TOTAL BONO ACELERADOR · ASESORES</b></td>
              <td class="txt-right mono" style="color:#FFD700;font-size:15px"><b>L. <?= number_format($totalBonoAsesor,0,'.',',') ?></b></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

</div>

<div class="footer">
  Portal ACELERADOR S35 · Movesa · Vigente <?= date('d/m/Y', strtotime($INI)) ?> — <?= date('d/m/Y', strtotime($FIN)) ?>
  · Se paga junto al bono habitual el miércoles siguiente ·
  <a href="portal_incentivos.php">← Bono habitual</a> ·
  <a href="portal_weekly_payment.php">Weekly Payment BSC v2</a>
</div>

<script>
function switchTab(id){
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.toggle('active', b.dataset.tab===id));
  document.getElementById('tab-jefes').classList.toggle('hidden', id!=='tab-jefes');
  document.getElementById('tab-asesores').classList.toggle('hidden', id!=='tab-asesores');
}
function filtrarJefes(){
  const q=(document.getElementById('fJefe').value||'').toLowerCase();
  const cat=document.getElementById('fCatJefe').value;
  const est=document.getElementById('fEstadoJefe').value;
  document.querySelectorAll('#tblJefes tbody tr').forEach(tr=>{
    let ok=true;
    if(q && !tr.dataset.buscar.includes(q)) ok=false;
    if(cat && tr.dataset.cat!==cat) ok=false;
    if(est==='ganan' && tr.dataset.gana!=='1') ok=false;
    if(est==='pierden'&& tr.dataset.gana!=='0') ok=false;
    tr.style.display=ok?'':'none';
  });
}
function filtrarAsesores(){
  const q=(document.getElementById('fAses').value||'').toLowerCase();
  const cat=document.getElementById('fCatAses').value;
  const t100=document.getElementById('fT100').value;
  const est=document.getElementById('fEstadoAs').value;
  document.querySelectorAll('#tblAsesores tbody tr').forEach(tr=>{
    let ok=true;
    if(q && !tr.dataset.buscar.includes(q)) ok=false;
    if(cat && tr.dataset.cat!==cat) ok=false;
    if(t100!=='' && tr.dataset.t100!==t100) ok=false;
    if(est==='ganan' && tr.dataset.gana!=='1') ok=false;
    if(est==='pierden'&& tr.dataset.gana!=='0') ok=false;
    tr.style.display=ok?'':'none';
  });
}
</script>

</body>
</html>
