<?php
/**
 * TAQUEADA MUNDIALISTA — Arte Diario para WhatsApp
 * Formato 1080px · Top 10 Tiendas + Top 3 Asesores
 * Abrir en navegador → Ctrl+Shift+P (imprimir) → Guardar como imagen / Captura de pantalla
 */
error_reporting(0); ini_set('display_errors', 0);

require_once __DIR__ . '/app/Core/Database.php';
$pdo  = \app\Core\Database::getInstance()->getConnection();
$dbOk = ($pdo !== null);

// ── Fecha y tiempo ──────────────────────────────────────
setlocale(LC_TIME, 'es_HN.UTF-8', 'es_ES.UTF-8', 'Spanish');
$diasES  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$mesesES = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$hoy     = new DateTime();
$diaSem  = $diasES[(int)$hoy->format('w')];
$diaNum  = $hoy->format('j');
$mes     = $mesesES[(int)$hoy->format('n')];
$anio    = $hoy->format('Y');
$hora    = $hoy->format('H:i');
$fechaStr = "$diaSem $diaNum de $mes $anio";

// Días transcurridos y restantes del incentivo
$inicio  = new DateTime('2026-06-01');
$fin     = new DateTime('2026-06-30');
$diasTot = 30;
$diaActual = max(1, min(30, (int)$inicio->diff($hoy)->days + 1));
$diasRest  = max(0, (int)$hoy->diff($fin)->days);
$pctMes    = min(100, round($diaActual / $diasTot * 100));

// ── Queries ─────────────────────────────────────────────
$tiendas  = [];
$asesores = [];

if ($dbOk) {
    // TOP 10 TIENDAS — desde SP (ya tiene cumplimiento calculado)
    try {
        $pl = '202606';
        $st = $pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
        $st->bindParam(':p', $pl); $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows) && $st->nextRowset()) $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        // Hero units por tienda
        $ini = '2026-06-01'; $fin2 = '2026-06-30';
        $sh = $pdo->prepare("SELECT T0.SUC_CODE, SUM(CONVERT(INT,T0.QUANTITY)) AS H FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0 WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:i,120) AND CONVERT(DATE,:f,120) AND T0.CANAL IN ('CD','TELEVENTAS') AND T0.MARCA='HERO' GROUP BY T0.SUC_CODE");
        $sh->bindParam(':i',$ini); $sh->bindParam(':f',$fin2); $sh->execute();
        $heroMap = [];
        foreach ($sh->fetchAll(PDO::FETCH_ASSOC) as $h) $heroMap[trim($h['SUC_CODE'])] = (int)$h['H'];

        $tmp = [];
        foreach ($rows as $r) {
            $suc  = trim($r['SUC_CODE'] ?? '');
            $meta = (float)($r['META_UNIDADES'] ?? 0);
            if (!$suc || $meta <= 0) continue;
            $pct = round((float)($r['CUMPLIMIENTO_UNIDADES'] ?? 0), 1);
            $nom = trim($r['SUC_DESCRIPCION'] ?? $suc);
            $nom = preg_replace('/^Sucursal\s+Movesa\s*/i', '', $nom);
            $nom = preg_replace('/^SUCURSAL\s+MOVESA\s*/i', '', $nom);
            $tmp[] = ['suc'=>$suc,'nombre'=>strtoupper(trim($nom)),'zona'=>trim($r['SUC_ZONA']??''),'pct'=>$pct,'hero'=>$heroMap[$suc]??0,'vend'=>(int)($r['VENTA_UNIDADES']??0),'meta'=>(int)$meta];
        }
        // Town Center manual
        $sv2 = $pdo->prepare("SELECT SUM(CONVERT(INT,T0.QUANTITY)) AS V FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0 WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:i,120) AND CONVERT(DATE,:f,120) AND T0.SUC_CODE='SUC56' AND T0.CANAL IN ('CD','TELEVENTAS')");
        $sv2->bindParam(':i',$ini); $sv2->bindParam(':f',$fin2); $sv2->execute();
        $tcVend = (int)($sv2->fetchColumn() ?: 0);
        $tcPct  = round($tcVend/24*100, 1);
        $tcExiste = false;
        foreach ($tmp as $t) if ($t['suc']==='SUC56') { $tcExiste=true; break; }
        if (!$tcExiste) $tmp[] = ['suc'=>'SUC56','nombre'=>'TOWN CENTER SPS','zona'=>'NORTE2','pct'=>$tcPct,'hero'=>$heroMap['SUC56']??0,'vend'=>$tcVend,'meta'=>24];

        usort($tmp, function($a,$b){ if ($b['pct']!==$a['pct']) return $b['pct']<=>$a['pct']; return $b['hero']<=>$a['hero']; });
        $tiendas = array_slice($tmp, 0, 10);
    } catch (Exception $e) {}

    // TOP 3 ASESORES — % cumplimiento crédito desde METAMOTOXVALOR
    try {
        $stM = $pdo->query("SELECT A.[USER] AS COD, ISNULL(A.NOMBRE,A.[USER]) AS NOMBRE, A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS ALIAS, ISNULL(B.VALOR*0.55,0) AS META_CRED FROM MOVESA..PT_VW_USUARIOS AS A LEFT JOIN MOVESAWEB..METAMOTOXVALOR AS B ON B.Slpname=A.[USER] AND B.Planilla='06-2026' WHERE A.ROL='VENDEDOR' AND A.ESTADO=1");
        $metaMap = [];
        foreach ($stM->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $mc = (float)$m['META_CRED'];
            if ($mc>0) $metaMap[trim($m['COD'])] = ['meta'=>$mc,'nombre'=>trim($m['NOMBRE']),'alias'=>trim($m['ALIAS']),'zona'=>trim($m['ZONA'])];
        }
        $stV2 = $pdo->prepare("SELECT T0.VENDEDOR AS COD, ISNULL(SUM(T0.TOTAL_CREDITO_USD),0) AS CRED FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0 WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:i,120) AND CONVERT(DATE,:f,120) AND T0.CANAL IN ('CD','TELEVENTAS') AND T0.VENDEDOR IS NOT NULL GROUP BY T0.VENDEDOR");
        $stV2->bindParam(':i',$ini); $stV2->bindParam(':f',$fin2); $stV2->execute();
        $ventMap = [];
        foreach ($stV2->fetchAll(PDO::FETCH_ASSOC) as $v) $ventMap[trim($v['COD'])] = (float)$v['CRED'];

        $tmpA = [];
        foreach ($metaMap as $cod => $m) {
            $cred = $ventMap[$cod] ?? 0;
            $pct  = round($cred / $m['meta'] * 100, 2);
            $tmpA[] = ['cod'=>$cod,'nombre'=>$m['nombre'],'alias'=>$m['alias'],'zona'=>$m['zona'],'cred'=>$cred,'meta'=>$m['meta'],'pct'=>$pct];
        }
        usort($tmpA, function($a,$b){ if ($b['pct']!==$a['pct']) return $b['pct']<=>$a['pct']; return $b['cred']<=>$a['cred']; });
        $asesores = array_slice($tmpA, 0, 3);
    } catch (Exception $e) {}
}

// Tiendas nacionales que ya cruzaron 100%
$en100 = count(array_filter($tiendas, function($t) { return $t['pct'] >= 100; }));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=1080">
<title>Taqueada Mundialista · <?= $fechaStr ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;600;700&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
html, body { background:#0a0a0a; }

/* ── Wrapper fijo 1080px para captura ── */
.wrap {
  width: 1080px;
  background: #0a0a0a;
  margin: 0 auto;
  font-family: 'Roboto', sans-serif;
  color: white;
  position: relative;
  overflow: hidden;
}

/* ── HEADER ──────────────────────────── */
.header {
  background: #CC0000;
  padding: 0;
  position: relative;
  overflow: hidden;
}
.header-inner {
  display: flex;
  align-items: stretch;
  position: relative;
  z-index: 2;
}
.header-left {
  background: #990000;
  padding: 22px 30px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-width: 260px;
}
.header-brand {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 48px;
  color: white;
  letter-spacing: 8px;
  line-height: 1;
}
.header-sub {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 22px;
  color: #FFD700;
  letter-spacing: 10px;
  margin-top: 2px;
}
.header-mid {
  flex: 1;
  padding: 18px 28px;
  display: flex;
  flex-direction: column;
  justify-content: center;
}
.header-title {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 52px;
  color: white;
  letter-spacing: 4px;
  line-height: 1;
  text-shadow: 3px 3px 0 rgba(0,0,0,0.3);
}
.header-title span {
  color: #FFD700;
}
.header-date {
  font-family: 'Oswald', sans-serif;
  font-size: 16px;
  color: rgba(255,255,255,0.85);
  letter-spacing: 2px;
  margin-top: 6px;
}
.header-right {
  padding: 18px 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-width: 140px;
  text-align: center;
}
.header-day-num {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 62px;
  color: white;
  line-height: 1;
}
.header-day-lbl {
  font-family: 'Oswald', sans-serif;
  font-size: 11px;
  letter-spacing: 3px;
  color: rgba(255,255,255,0.7);
  text-transform: uppercase;
}
.header-emoji-row {
  font-size: 26px;
  letter-spacing: 4px;
}
/* diagonal pattern overlay */
.header::after {
  content: '';
  position: absolute;
  inset: 0;
  background: repeating-linear-gradient(45deg, transparent, transparent 22px, rgba(255,255,255,0.04) 22px, rgba(255,255,255,0.04) 44px);
  z-index: 1;
}

/* ── PROGRESS BAR DEL MES ────────────── */
.month-bar {
  background: #1a1a1a;
  padding: 10px 24px;
  display: flex;
  align-items: center;
  gap: 16px;
  border-bottom: 1px solid rgba(255,255,255,0.06);
}
.mb-label {
  font-family: 'Oswald', sans-serif;
  font-size: 11px;
  letter-spacing: 3px;
  color: rgba(255,255,255,0.4);
  text-transform: uppercase;
  white-space: nowrap;
}
.mb-track {
  flex: 1;
  height: 8px;
  background: rgba(255,255,255,0.08);
  border-radius: 10px;
  overflow: hidden;
}
.mb-fill {
  height: 100%;
  border-radius: 10px;
  background: linear-gradient(90deg, #CC0000, #FF4444);
  box-shadow: 0 0 8px rgba(204,0,0,0.5);
}
.mb-right {
  font-family: 'Oswald', sans-serif;
  font-size: 13px;
  color: #FFD700;
  font-weight: 700;
  white-space: nowrap;
}

/* ── SECTION HEADER ──────────────────── */
.sec-hdr {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 28px 10px;
}
.sec-hdr-title {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 30px;
  color: white;
  letter-spacing: 3px;
}
.sec-hdr-badge {
  font-family: 'Oswald', sans-serif;
  font-size: 11px;
  letter-spacing: 3px;
  padding: 4px 14px;
  border-radius: 20px;
  text-transform: uppercase;
}
.badge-red   { background: rgba(204,0,0,0.2); color: #ff6666; border: 1px solid rgba(204,0,0,0.4); }
.badge-blue  { background: rgba(68,136,255,0.15); color: #88aaff; border: 1px solid rgba(68,136,255,0.3); }
.badge-gold  { background: rgba(255,215,0,0.15); color: #FFD700; border: 1px solid rgba(255,215,0,0.35); }

/* ── TIENDAS TABLE ───────────────────── */
.tiendas-list {
  padding: 0 20px 8px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.row-tienda {
  display: flex;
  align-items: center;
  gap: 12px;
  background: rgba(255,255,255,0.03);
  border-radius: 10px;
  padding: 10px 14px;
  border: 1px solid rgba(255,255,255,0.06);
  position: relative;
  overflow: hidden;
}
.row-tienda.winner {
  background: linear-gradient(90deg, rgba(204,0,0,0.12), rgba(204,0,0,0.03));
  border-color: rgba(204,0,0,0.25);
}
.row-tienda.r1 { background: linear-gradient(90deg, rgba(255,215,0,0.14), rgba(255,215,0,0.03)); border-color: rgba(255,215,0,0.35); }
.row-tienda.r2 { background: linear-gradient(90deg, rgba(192,192,192,0.12), rgba(192,192,192,0.02)); border-color: rgba(192,192,192,0.3); }
.row-tienda.r3 { background: linear-gradient(90deg, rgba(205,127,50,0.12), rgba(205,127,50,0.02)); border-color: rgba(205,127,50,0.3); }
.row-tienda.r1::before, .row-tienda.r2::before, .row-tienda.r3::before,
.row-tienda.winner::before {
  content: '';
  position: absolute;
  left: 0; top: 0; bottom: 0;
  width: 4px;
}
.row-tienda.r1::before     { background: #FFD700; }
.row-tienda.r2::before     { background: #C0C0C0; }
.row-tienda.r3::before     { background: #CD7F32; }
.row-tienda.winner::before { background: #CC0000; }

.rank-num {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 28px;
  width: 36px;
  text-align: center;
  flex-shrink: 0;
  line-height: 1;
}
.rank-num.c-gold   { color: #FFD700; }
.rank-num.c-silver { color: #C0C0C0; }
.rank-num.c-bronze { color: #CD7F32; }
.rank-num.c-win    { color: #00CC66; }
.rank-num.c-gray   { color: rgba(255,255,255,0.3); }

.medal { font-size: 22px; width: 28px; text-align: center; flex-shrink: 0; }

.tienda-info { flex: 1; min-width: 0; }
.tienda-name {
  font-family: 'Oswald', sans-serif;
  font-size: 17px;
  font-weight: 700;
  color: white;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.tienda-sub {
  font-size: 10px;
  color: rgba(255,255,255,0.35);
  letter-spacing: 1px;
  margin-top: 1px;
}
.tienda-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
  min-width: 180px;
}
.prog-wrap {
  width: 160px;
  height: 8px;
  background: rgba(255,255,255,0.08);
  border-radius: 10px;
  overflow: hidden;
}
.prog-fill {
  height: 100%;
  border-radius: 10px;
  min-width: 2px;
}
.fill-gold   { background: linear-gradient(90deg, #cc8800, #FFD700); box-shadow: 0 0 6px rgba(255,215,0,0.5); }
.fill-silver { background: linear-gradient(90deg, #888, #C0C0C0); }
.fill-bronze { background: linear-gradient(90deg, #8B4513, #CD7F32); }
.fill-green  { background: linear-gradient(90deg, #00882a, #00CC66); box-shadow: 0 0 6px rgba(0,200,80,0.4); }
.fill-red    { background: linear-gradient(90deg, #CC0000, #FF4444); }
.fill-dim    { background: rgba(255,255,255,0.15); }

.pct-num {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 26px;
  line-height: 1;
}
.pct-num.c-gold   { color: #FFD700; }
.pct-num.c-silver { color: #C0C0C0; }
.pct-num.c-bronze { color: #CD7F32; }
.pct-num.c-green  { color: #00CC66; }
.pct-num.c-white  { color: white; }

.hero-tag {
  font-size: 9px;
  color: rgba(255,255,255,0.35);
  letter-spacing: 1px;
  text-align: right;
}
.hero-tag b { color: rgba(255,200,0,0.7); }

.ganando-chip {
  font-family: 'Oswald', sans-serif;
  font-size: 9px;
  letter-spacing: 2px;
  padding: 2px 8px;
  border-radius: 10px;
  background: rgba(204,0,0,0.2);
  color: #FF6666;
  border: 1px solid rgba(204,0,0,0.3);
  white-space: nowrap;
}
.ganando-chip.g { background: rgba(255,215,0,0.15); color: #FFD700; border-color: rgba(255,215,0,0.3); }

/* ── DIVIDER ──────────────────────────── */
.divider {
  height: 1px;
  background: linear-gradient(90deg, transparent, rgba(204,0,0,0.5), rgba(255,215,0,0.3), rgba(204,0,0,0.5), transparent);
  margin: 8px 24px;
}

/* ── ASESORES ─────────────────────────── */
.asesores-grid {
  display: flex;
  gap: 14px;
  padding: 0 20px 16px;
}
.asesor-card {
  flex: 1;
  border-radius: 14px;
  padding: 18px 16px;
  position: relative;
  overflow: hidden;
  border: 2px solid;
}
.asesor-card.gold   { background: linear-gradient(160deg, rgba(255,215,0,0.12), rgba(255,215,0,0.04)); border-color: rgba(255,215,0,0.45); }
.asesor-card.silver { background: linear-gradient(160deg, rgba(192,192,192,0.1),  rgba(192,192,192,0.03)); border-color: rgba(192,192,192,0.4); }
.asesor-card.bronze { background: linear-gradient(160deg, rgba(205,127,50,0.1),  rgba(205,127,50,0.03)); border-color: rgba(205,127,50,0.4); }

.asesor-top-bar {
  height: 4px;
  border-radius: 2px;
  margin-bottom: 12px;
}
.asesor-card.gold   .asesor-top-bar { background: #FFD700; }
.asesor-card.silver .asesor-top-bar { background: #C0C0C0; }
.asesor-card.bronze .asesor-top-bar { background: #CD7F32; }

.asesor-rank-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}
.asesor-medal { font-size: 30px; }
.asesor-rank-lbl {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 14px;
  letter-spacing: 4px;
}
.asesor-card.gold   .asesor-rank-lbl { color: #FFD700; }
.asesor-card.silver .asesor-rank-lbl { color: #C0C0C0; }
.asesor-card.bronze .asesor-rank-lbl { color: #CD7F32; }

.asesor-name {
  font-family: 'Oswald', sans-serif;
  font-size: 16px;
  font-weight: 700;
  color: white;
  line-height: 1.2;
  margin-bottom: 2px;
  /* Two lines max */
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.asesor-tienda {
  font-size: 10px;
  color: rgba(255,255,255,0.4);
  letter-spacing: 1px;
  margin-bottom: 12px;
}

.asesor-pct {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 46px;
  line-height: 1;
  margin-bottom: 4px;
}
.asesor-card.gold   .asesor-pct { color: #FFD700; }
.asesor-card.silver .asesor-pct { color: #C0C0C0; }
.asesor-card.bronze .asesor-pct { color: #CD7F32; }

.asesor-pct-lbl {
  font-family: 'Oswald', sans-serif;
  font-size: 10px;
  color: rgba(255,255,255,0.35);
  letter-spacing: 2px;
  text-transform: uppercase;
  margin-bottom: 8px;
}

.asesor-prog-wrap {
  height: 6px;
  background: rgba(255,255,255,0.08);
  border-radius: 10px;
  overflow: hidden;
  margin-bottom: 8px;
}
.asesor-prog-fill { height: 100%; border-radius: 10px; }
.asesor-card.gold   .asesor-prog-fill { background: linear-gradient(90deg,#cc8800,#FFD700); }
.asesor-card.silver .asesor-prog-fill { background: linear-gradient(90deg,#888,#C0C0C0); }
.asesor-card.bronze .asesor-prog-fill { background: linear-gradient(90deg,#8B4513,#CD7F32); }

.asesor-premio {
  font-family: 'Oswald', sans-serif;
  font-size: 11px;
  letter-spacing: 1px;
  display: flex;
  align-items: center;
  gap: 5px;
}
.asesor-card.gold   .asesor-premio { color: #FFD700; }
.asesor-card.silver .asesor-premio { color: #C0C0C0; }
.asesor-card.bronze .asesor-premio { color: #CD7F32; }

/* ── FOOTER ──────────────────────────── */
.footer {
  background: #CC0000;
  padding: 14px 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: relative;
  overflow: hidden;
}
.footer::after {
  content: '';
  position: absolute;
  inset: 0;
  background: repeating-linear-gradient(45deg, transparent, transparent 16px, rgba(0,0,0,0.08) 16px, rgba(0,0,0,0.08) 32px);
}
.footer-left {
  position: relative; z-index: 2;
  font-family: 'Bebas Neue', sans-serif;
  font-size: 22px;
  color: white;
  letter-spacing: 3px;
}
.footer-mid {
  position: relative; z-index: 2;
  text-align: center;
}
.footer-slogan {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 20px;
  color: #FFD700;
  letter-spacing: 4px;
}
.footer-url {
  font-family: 'Oswald', sans-serif;
  font-size: 11px;
  color: rgba(255,255,255,0.7);
  letter-spacing: 1px;
}
.footer-right {
  position: relative; z-index: 2;
  font-family: 'Oswald', sans-serif;
  font-size: 12px;
  color: rgba(255,255,255,0.75);
  letter-spacing: 1px;
  text-align: right;
}

/* ── No data state ───────────────────── */
.no-data {
  text-align: center;
  padding: 40px;
  font-family: 'Oswald', sans-serif;
  font-size: 14px;
  letter-spacing: 3px;
  color: rgba(255,255,255,0.2);
}

@media print {
  body { background: #0a0a0a !important; }
  .wrap { margin: 0; }
  .print-hint { display: none; }
}
</style>
</head>
<body>

<!-- PRINT HINT — solo visible en pantalla -->
<div class="print-hint" style="background:#1a1a1a;color:rgba(255,255,255,0.45);font-family:sans-serif;font-size:13px;text-align:center;padding:10px;letter-spacing:1px;">
  📸 Toma captura de pantalla del arte de abajo · Ctrl+Shift+S (Edge) o extensión de captura · Compartir en WhatsApp
</div>

<div class="wrap">

  <!-- ═══════ HEADER ═══════ -->
  <div class="header">
    <div class="header-inner">
      <div class="header-left">
        <div class="header-brand">MOVESA</div>
        <div class="header-sub">⚽ MUNDIAL ⚽</div>
      </div>
      <div class="header-mid">
        <div class="header-title">🌮 TAQUEADA <span>MUNDIALISTA</span></div>
        <div class="header-date">📅 <?= $fechaStr ?> · Actualizado <?= $hora ?></div>
      </div>
      <div class="header-right">
        <div class="header-day-num"><?= $diaActual ?></div>
        <div class="header-day-lbl">Día de Junio</div>
        <div class="header-emoji-row">⚽🌮</div>
      </div>
    </div>
  </div>

  <!-- ═══════ BARRA PROGRESO MES ═══════ -->
  <div class="month-bar">
    <span class="mb-label">Avance del mes</span>
    <div class="mb-track">
      <div class="mb-fill" style="width:<?= $pctMes ?>%"></div>
    </div>
    <span class="mb-right">Día <?= $diaActual ?>/30 · <?= $diasRest ?> días restantes</span>
  </div>

  <!-- ═══════ TIENDAS ═══════ -->
  <div class="sec-hdr">
    <div class="sec-hdr-title">🏪 TABLA DE TIENDAS</div>
    <div style="display:flex;gap:10px;align-items:center;">
      <?php if ($en100 > 0): ?>
        <span class="sec-hdr-badge badge-gold"><?= $en100 ?> en meta ✓</span>
      <?php endif; ?>
      <span class="sec-hdr-badge badge-red">Top 10 Ganan 🌮</span>
    </div>
  </div>

  <div class="tiendas-list">
    <?php if (empty($tiendas)): ?>
      <div class="no-data">SIN DATOS DISPONIBLES</div>
    <?php else: ?>
      <?php foreach ($tiendas as $i => $t):
        $rank  = $i + 1;
        $isTop = $rank <= 10;
        $cls   = $rank === 1 ? 'r1' : ($rank === 2 ? 'r2' : ($rank === 3 ? 'r3' : (($isTop?'winner':''))));
        $rnCls = $rank === 1 ? 'c-gold' : ($rank === 2 ? 'c-silver' : ($rank === 3 ? 'c-bronze' : (($isTop?'c-win':'c-gray'))));
        $icon  = $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : (($isTop?'🏆':''))));
        $fillCls = $rank === 1 ? 'fill-gold' : ($rank === 2 ? 'fill-silver' : ($rank === 3 ? 'fill-bronze' : (($isTop?'fill-green':'fill-red'))));
        $pctCls  = $rank === 1 ? 'c-gold' : ($rank === 2 ? 'c-silver' : ($rank === 3 ? 'c-bronze' : (($isTop?'c-green':'c-white'))));
        $bar     = min(100, $t['pct']);
      ?>
      <div class="row-tienda <?= $cls ?>">
        <span class="rank-num <?= $rnCls ?>"><?= $rank ?></span>
        <span class="medal"><?= $icon ?></span>
        <div class="tienda-info">
          <div class="tienda-name"><?= htmlspecialchars($t['nombre']) ?></div>
          <div class="tienda-sub"><?= htmlspecialchars($t['zona'] ?: $t['suc']) ?></div>
        </div>
        <div class="tienda-right">
          <div class="prog-wrap">
            <div class="prog-fill <?= $fillCls ?>" style="width:<?= $bar ?>%"></div>
          </div>
          <span class="pct-num <?= $pctCls ?>"><?= number_format($t['pct'],1) ?>%</span>
          <?php if ($t['hero'] > 0): ?>
            <span class="hero-tag">🏍️ Hero: <b><?= $t['hero'] ?> uds</b></span>
          <?php endif; ?>
        </div>
        <?php if ($isTop): ?>
          <span class="ganando-chip <?= $rank<=3?'g':'' ?>">GANANDO</span>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="divider"></div>

  <!-- ═══════ ASESORES ═══════ -->
  <div class="sec-hdr">
    <div class="sec-hdr-title">👤 TOP ASESORES · CRÉDITO</div>
    <span class="sec-hdr-badge badge-blue">👕 Camiseta Oficial Mundial</span>
  </div>

  <div class="asesores-grid">
    <?php
    $asClasses = ['gold','silver','bronze'];
    $asMedals  = ['🥇','🥈','🥉'];
    $asRanks   = ['1er LUGAR','2do LUGAR','3er LUGAR'];
    $asPremios = ['Camiseta Oficial','Camiseta Oficial','Camiseta Oficial'];

    if (empty($asesores)): ?>
      <div class="no-data" style="flex:1">SIN DATOS DE ASESORES</div>
    <?php else:
      foreach ($asesores as $i => $a):
        $cls2 = $asClasses[$i] ?? 'bronze';
        $pctBar2 = min(100, $a['pct']);
    ?>
    <div class="asesor-card <?= $cls2 ?>">
      <div class="asesor-top-bar"></div>
      <div class="asesor-rank-row">
        <span class="asesor-medal"><?= $asMedals[$i] ?></span>
        <span class="asesor-rank-lbl"><?= $asRanks[$i] ?></span>
      </div>
      <div class="asesor-name"><?= htmlspecialchars($a['nombre']) ?></div>
      <div class="asesor-tienda"><?= htmlspecialchars($a['alias'] ?: $a['zona']) ?></div>
      <div class="asesor-pct"><?= number_format($a['pct'],2) ?>%</div>
      <div class="asesor-pct-lbl">Cumpl. Crédito USD</div>
      <div class="asesor-prog-wrap">
        <div class="asesor-prog-fill" style="width:<?= $pctBar2 ?>%"></div>
      </div>
      <div class="asesor-premio">👕 <?= $asPremios[$i] ?> 2026</div>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- ═══════ FOOTER ═══════ -->
  <div class="footer">
    <div class="footer-left">JUNIO 2026</div>
    <div class="footer-mid">
      <div class="footer-slogan">¡A DAR TODO! · 10 TAQUEADAS EN JUEGO</div>
      <div class="footer-url">localhost/metricas → ⚽ Mundial Movesa</div>
    </div>
    <div class="footer-right">
      <?= $dbOk ? '🟢 Datos en vivo' : '🔴 Sin conexión' ?><br>
      Actualizado: <?= $hora ?>
    </div>
  </div>

</div><!-- /wrap -->

</body>
</html>
