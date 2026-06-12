<?php
/**
 * TAQUEADA MUNDIALISTA — Arte Poster para WhatsApp
 * Fondo: cancha de fútbol verde · Logo MOVESA · URL clicable
 * 1080 × 1350px — screenshot y compartir en WhatsApp
 */
$diasES  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$mesesES = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$hoy     = new DateTime();
$diaSem  = $diasES[(int)$hoy->format('w')];
$diaNum  = $hoy->format('j');
$mes     = $mesesES[(int)$hoy->format('n')];
$anio    = $hoy->format('Y');
// Días hábiles restantes Lun–Sáb (excluye domingos) incluyendo hoy
$diasRest = 0;
$curr = clone $hoy;
$finMes = new DateTime('2026-06-30');
while ($curr <= $finMes) {
    if ((int)$curr->format('w') !== 0) $diasRest++; // 0 = domingo
    $curr->modify('+1 day');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=1080">
<title>Taqueada Mundialista · Arte WhatsApp</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;700;900&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
html, body { background:#0d1a0d; display:flex; flex-direction:column; align-items:center; padding:48px 0 40px; }

/* ── Hint barra ── */
.hint {
  position:fixed; top:0; left:0; right:0;
  background:#0a120a; color:rgba(255,255,255,.45);
  font-family:sans-serif; font-size:13px; text-align:center;
  padding:8px; letter-spacing:.5px; z-index:100;
  border-bottom:1px solid rgba(255,255,255,.08);
}
@media print { .hint { display:none; } }

/* ══════════════════════════════════════
   POSTER 1080 × 1350
══════════════════════════════════════ */
.poster {
  width:1080px; height:1350px;
  position:relative; overflow:hidden;
  font-family:'Bebas Neue', sans-serif;
  flex-shrink:0; margin-top:8px;
}

/* ── CANCHA DE FÚTBOL ─────────────────
   Franjas horizontales claras/oscuras */
.field {
  position:absolute; inset:0;
  background:
    /* franjas de césped */
    repeating-linear-gradient(
      180deg,
      #1c6b1c 0px,   #1c6b1c 67px,
      #175917 67px,  #175917 134px
    );
}
/* Iluminación central tipo estadio */
.field::after {
  content:'';
  position:absolute; inset:0;
  background:
    radial-gradient(ellipse 900px 700px at 50% 45%, rgba(255,255,230,.07) 0%, transparent 70%),
    radial-gradient(ellipse 1080px 200px at 50% 0%, rgba(0,0,0,.35) 0%, transparent 100%),
    radial-gradient(ellipse 1080px 200px at 50% 100%, rgba(0,0,0,.45) 0%, transparent 100%);
}

/* ── LÍNEAS DE CANCHA ─────────────────── */
.lines { position:absolute; inset:0; pointer-events:none; }

/* ── BORDE LATERAL ROJO ── */
.side-l { position:absolute; left:0; top:0; bottom:0; width:10px; background:#CC0000; z-index:10; }
.side-r { position:absolute; right:0; top:0; bottom:0; width:10px; background:#CC0000; z-index:10; }

/* ── CAPA OSCURA CENTRAL para legibilidad ── */
.overlay {
  position:absolute; inset:0;
  background:linear-gradient(
    180deg,
    rgba(0,0,0,.55) 0%,
    rgba(0,0,0,.22) 22%,
    rgba(0,0,0,.10) 42%,
    rgba(0,0,0,.10) 60%,
    rgba(0,0,0,.35) 80%,
    rgba(0,0,0,.65) 100%
  );
  z-index:2;
}

/* ── CONTENIDO ── */
.con {
  position:absolute; inset:0; z-index:5;
  display:flex; flex-direction:column; align-items:center;
  padding:0 36px;
}

/* ── HEADER: logo + marca ── */
.header-band {
  width:100%;
  display:flex; align-items:center; justify-content:space-between;
  padding:26px 0 16px;
}
.logo-movesa {
  display:flex; flex-direction:column; align-items:center; gap:4px;
}
.logo-movesa svg { width:104px; height:90px; }
.logo-movesa-name {
  font-family:'Bebas Neue',sans-serif;
  font-size:32px; color:white; letter-spacing:6px;
  text-shadow:2px 2px 0 rgba(0,0,0,.6);
}

.header-mid {
  text-align:center; flex:1;
}
.hm-mundial {
  font-family:'Oswald',sans-serif; font-weight:900;
  font-size:15px; letter-spacing:8px; color:rgba(255,255,255,.65);
  text-transform:uppercase;
}
.hm-ball { font-size:52px; line-height:1; }
.hm-year {
  font-family:'Bebas Neue',sans-serif;
  font-size:22px; color:#FFD700; letter-spacing:8px;
}

.header-right {
  display:flex; flex-direction:column; align-items:center; gap:4px;
  background:rgba(0,0,0,.45); border:1px solid rgba(255,255,255,.15);
  border-radius:14px; padding:12px 18px; text-align:center;
}
.hr-days {
  font-size:52px; color:white; line-height:1;
  text-shadow:0 0 20px rgba(255,215,0,.4);
}
.hr-label {
  font-family:'Oswald',sans-serif; font-size:11px;
  letter-spacing:3px; color:rgba(255,255,255,.55); text-transform:uppercase;
}

/* ── TÍTULO PRINCIPAL ── */
.title-wrap { width:100%; text-align:center; margin-top:4px; }
.t-taqueada {
  font-size:162px; color:white; line-height:.9; letter-spacing:2px;
  text-shadow:
    0 0 80px rgba(204,0,0,.6),
    0 6px 0 rgba(0,0,0,.7),
    0 10px 0 rgba(0,0,0,.4);
}
.t-mundialista {
  font-size:90px; color:#CC0000; letter-spacing:5px; line-height:1;
  text-shadow:
    0 0 40px rgba(255,0,0,.5),
    0 4px 0 rgba(80,0,0,.8);
}

/* ── FECHA CHIP ── */
.chips-row {
  display:flex; gap:12px; margin:14px 0 12px; align-items:center;
}
.chip {
  font-family:'Oswald',sans-serif; font-weight:700;
  background:rgba(204,0,0,.85); color:white;
  font-size:16px; letter-spacing:3px; padding:8px 26px;
  border-radius:30px; text-transform:uppercase;
  border:1px solid rgba(255,100,100,.3);
  text-shadow:0 1px 3px rgba(0,0,0,.5);
}
.chip.outline {
  background:transparent; border:2px solid #FFD700; color:#FFD700;
}

/* ── DIVISOR ── */
.div-line {
  width:88%; height:3px;
  background:linear-gradient(90deg,transparent,#CC0000 20%,#FFD700 50%,#CC0000 80%,transparent);
  border-radius:2px; margin:8px 0 14px;
}

/* ── BLOQUES DE PREMIOS ── */
.prizes { width:100%; display:flex; gap:14px; margin-bottom:14px; }
.prize-card {
  flex:1; border-radius:18px; padding:22px 18px 18px;
  position:relative; overflow:hidden;
  backdrop-filter:blur(2px);
}
.prize-card.st {
  background:linear-gradient(155deg, rgba(30,10,10,.85), rgba(60,10,10,.7));
  border:1.5px solid rgba(204,0,0,.5);
  box-shadow:inset 0 0 40px rgba(204,0,0,.08), 0 4px 20px rgba(0,0,0,.4);
}
.prize-card.as {
  background:linear-gradient(155deg, rgba(10,10,30,.85), rgba(10,20,60,.7));
  border:1.5px solid rgba(68,136,255,.4);
  box-shadow:inset 0 0 40px rgba(68,136,255,.06), 0 4px 20px rgba(0,0,0,.4);
}
/* Top glow */
.prize-card.st::before { content:''; position:absolute; top:-20px; right:-20px; width:120px; height:120px; background:radial-gradient(circle,rgba(204,0,0,.22),transparent); border-radius:50%; }
.prize-card.as::before { content:''; position:absolute; top:-20px; right:-20px; width:120px; height:120px; background:radial-gradient(circle,rgba(68,136,255,.18),transparent); border-radius:50%; }

.pc-head {
  display:flex; align-items:center; gap:10px; margin-bottom:12px;
}
.pc-icon { font-size:28px; }
.pc-label {
  font-family:'Oswald',sans-serif; font-weight:900;
  font-size:17px; letter-spacing:3px; text-transform:uppercase;
}
.prize-card.st .pc-label { color:#FF7777; }
.prize-card.as .pc-label { color:#88AAFF; }
.pc-desc {
  font-family:'Oswald',sans-serif; font-size:12px;
  color:rgba(255,255,255,.45); letter-spacing:1px;
  line-height:1.5; margin-bottom:14px;
}
.pc-desc b { color:rgba(255,255,255,.8); }
.pc-prize-row {
  display:flex; align-items:center; gap:12px;
  background:rgba(0,0,0,.4); border-radius:12px;
  padding:14px 16px; margin-bottom:12px;
}
.pc-big-icon { font-size:42px; }
.pc-prize-num {
  font-size:52px; line-height:1;
}
.prize-card.st .pc-prize-num { color:#FFD700; }
.prize-card.as .pc-prize-num { color:#88AAFF; }
.pc-prize-sub {
  font-family:'Oswald',sans-serif; font-size:13px;
  color:rgba(255,255,255,.5); margin-top:2px;
}
.tags { display:flex; gap:6px; flex-wrap:wrap; }
.tag {
  font-family:'Oswald',sans-serif; font-size:10px;
  padding:3px 10px; border-radius:10px; font-weight:700; letter-spacing:1px;
}
.tg  { background:rgba(255,215,0,.15);  color:#FFD700; border:1px solid rgba(255,215,0,.3); }
.ts  { background:rgba(192,192,192,.1); color:#C0C0C0; border:1px solid rgba(192,192,192,.25); }
.tb  { background:rgba(205,127,50,.12); color:#CD7F32; border:1px solid rgba(205,127,50,.3); }
.tgr { background:rgba(0,200,80,.1);   color:#00CC66; border:1px solid rgba(0,200,80,.25); }
.tbl { background:rgba(68,136,255,.1); color:#88AAFF; border:1px solid rgba(68,136,255,.25); }

/* ── HERO BANNER ── */
.hero-banner {
  width:100%;
  background:rgba(0,0,0,.45); border:1px solid rgba(255,140,0,.25);
  border-radius:12px; padding:12px 20px;
  display:flex; align-items:center; justify-content:center; gap:12px;
  margin-bottom:14px;
}
.hero-txt {
  font-family:'Oswald',sans-serif; font-size:13.5px;
  letter-spacing:1.5px; color:rgba(255,255,255,.55);
}
.hero-txt b { color:#FFA500; }

/* ── URL BLOCK ── */
.url-block {
  width:100%;
  background:rgba(0,0,0,.55);
  border:2px solid rgba(255,215,0,.45);
  border-radius:14px; padding:16px 24px;
  display:flex; align-items:center; gap:16px;
  margin-bottom:14px;
  text-decoration:none;
  transition:background .2s;
}
.url-block:hover { background:rgba(0,0,0,.7); }
.url-icon { font-size:28px; flex-shrink:0; }
.url-text { flex:1; }
.url-label {
  font-family:'Oswald',sans-serif; font-size:13px;
  letter-spacing:3px; color:rgba(255,255,255,.45);
  text-transform:uppercase; margin-bottom:3px;
}
.url-href {
  font-family:'Bebas Neue',sans-serif; font-size:22px;
  color:#FFD700; letter-spacing:2px;
  text-shadow:0 0 15px rgba(255,215,0,.35);
}
.url-arrow {
  font-size:28px; color:rgba(255,215,0,.6); flex-shrink:0;
}

/* ── CTA ── */
.cta { width:100%; text-align:center; margin-bottom:12px; }
.cta-main {
  font-size:72px; color:white; letter-spacing:4px;
  text-shadow:0 0 30px rgba(204,0,0,.5), 0 4px 0 rgba(0,0,0,.6);
}
.cta-main span { color:#FFD700; }
.cta-sub {
  font-family:'Oswald',sans-serif; font-size:14px;
  letter-spacing:4px; color:rgba(255,255,255,.35); margin-top:4px;
}

/* ── BOTTOM BAR ── */
.bot-bar {
  position:absolute; bottom:0; left:0; right:0; height:60px;
  background:#CC0000; display:flex; align-items:center;
  justify-content:space-between; padding:0 46px; overflow:hidden; z-index:6;
}
.bot-bar::after {
  content:''; position:absolute; inset:0;
  background:repeating-linear-gradient(45deg,transparent,transparent 16px,rgba(0,0,0,.1) 16px,rgba(0,0,0,.1) 32px);
}
.bb { position:relative; z-index:2; font-family:'Oswald',sans-serif; font-size:14px; letter-spacing:3px; color:white; }
.bb.gld { color:#FFD700; font-weight:900; font-size:17px; }
</style>
</head>
<body>

<div class="hint">📸 Captura de pantalla del poster · Ctrl+Shift+S en Edge · Compartir en WhatsApp · El enlace es clicable</div>

<div class="poster">

  <!-- ── FONDO CANCHA ── -->
  <div class="field"></div>

  <!-- ── LÍNEAS DE CANCHA SVG ── -->
  <svg class="lines" viewBox="0 0 1080 1350" xmlns="http://www.w3.org/2000/svg">
    <!-- Perímetro -->
    <rect x="40" y="100" width="1000" height="1130" fill="none" stroke="white" stroke-width="2.5" stroke-opacity=".18"/>
    <!-- Línea central -->
    <line x1="40" y1="665" x2="1040" y2="665" stroke="white" stroke-width="2" stroke-opacity=".14"/>
    <!-- Círculo central -->
    <circle cx="540" cy="665" r="160" fill="none" stroke="white" stroke-width="2" stroke-opacity=".13"/>
    <!-- Punto central -->
    <circle cx="540" cy="665" r="6" fill="white" fill-opacity=".12"/>
    <!-- Área penal superior -->
    <rect x="240" y="100" width="600" height="160" fill="none" stroke="white" stroke-width="2" stroke-opacity=".12"/>
    <rect x="360" y="100" width="360" height="80" fill="none" stroke="white" stroke-width="2" stroke-opacity=".1"/>
    <!-- Área penal inferior -->
    <rect x="240" y="1090" width="600" height="140" fill="none" stroke="white" stroke-width="2" stroke-opacity=".12"/>
    <rect x="360" y="1170" width="360" height="60" fill="none" stroke="white" stroke-width="2" stroke-opacity=".1"/>
    <!-- Punto penal superior -->
    <circle cx="540" cy="210" r="5" fill="white" fill-opacity=".1"/>
    <!-- Punto penal inferior -->
    <circle cx="540" cy="1160" r="5" fill="white" fill-opacity=".1"/>
    <!-- Arco corner superior izq -->
    <path d="M40,140 A60,60 0 0 1 80,100" fill="none" stroke="white" stroke-width="2" stroke-opacity=".1"/>
    <!-- Arco corner superior der -->
    <path d="M1000,100 A60,60 0 0 1 1040,140" fill="none" stroke="white" stroke-width="2" stroke-opacity=".1"/>
    <!-- Arco corner inferior izq -->
    <path d="M40,1190 A60,60 0 0 0 80,1230" fill="none" stroke="white" stroke-width="2" stroke-opacity=".1"/>
    <!-- Arco corner inferior der -->
    <path d="M1000,1230 A60,60 0 0 0 1040,1190" fill="none" stroke="white" stroke-width="2" stroke-opacity=".1"/>
  </svg>

  <!-- ── OVERLAY DE LEGIBILIDAD ── -->
  <div class="overlay"></div>

  <!-- ── BARRAS LATERALES ── -->
  <div class="side-l"></div>
  <div class="side-r"></div>

  <!-- ══════════════ CONTENIDO ══════════════ -->
  <div class="con">

    <!-- HEADER: Logo + Ball + Days -->
    <div class="header-band">

      <!-- Logo MOVESA — polígonos geométricos como el original -->
      <div class="logo-movesa">
        <svg viewBox="0 0 208 178" xmlns="http://www.w3.org/2000/svg">
          <!-- Fondo blanco -->
          <rect x="0" y="0" width="208" height="178" rx="14" fill="white"/>
          <!-- ── Brazo izq exterior: tira diagonal izq→centro ── -->
          <polygon points="16,14 40,14 104,106 80,106" fill="#CC0000"/>
          <!-- ── Brazo izq interior: paralela, más interna ── -->
          <polygon points="52,14 76,14 108,78 84,78" fill="#CC0000"/>
          <!-- ── Brazo der exterior: espejo ── -->
          <polygon points="192,14 168,14 104,106 128,106" fill="#CC0000"/>
          <!-- ── Brazo der interior: espejo ── -->
          <polygon points="156,14 132,14 100,78 124,78" fill="#CC0000"/>
          <!-- ── Pata izquierda negra ── -->
          <polygon points="76,118 98,118 90,160 68,160" fill="#1a1a1a"/>
          <!-- ── Pata derecha negra ── -->
          <polygon points="110,118 132,118 140,160 118,160" fill="#1a1a1a"/>
          <!-- ── Texto MOVESA ── -->
          <text x="104" y="176" text-anchor="middle"
                font-family="Arial Black, Helvetica, sans-serif"
                font-size="30" font-weight="900" fill="#1a1a1a"
                letter-spacing="4">MOVESA</text>
        </svg>
      </div>

      <!-- Centro: ⚽ y Mundial -->
      <div class="header-mid">
        <div class="hm-mundial">MOVESA</div>
        <div class="hm-ball">⚽</div>
        <div class="hm-year">MUNDIAL 2026</div>
      </div>

      <!-- Días restantes -->
      <div class="header-right">
        <div class="hr-days"><?= $diasRest ?></div>
        <div class="hr-label">Días hábiles</div>
        <div style="font-size:20px;margin-top:4px;">🏆</div>
      </div>

    </div><!-- /header-band -->

    <!-- TÍTULO -->
    <div class="title-wrap">
      <div class="t-taqueada">TAQUEADA</div>
      <div class="t-mundialista">MUNDIALISTA</div>
    </div>

    <!-- FECHA + PERÍODO -->
    <div class="chips-row">
      <div class="chip">📅 1 AL 30 DE JUNIO 2026</div>
      <div class="chip outline">Canal Directo · Televentas</div>
    </div>

    <div class="div-line"></div>

    <!-- PREMIOS -->
    <div class="prizes">

      <!-- TIENDAS -->
      <div class="prize-card st">
        <div class="pc-head">
          <span class="pc-icon">🏪</span>
          <span class="pc-label">Jefes de Tienda</span>
        </div>
        <div class="pc-desc">% Cumplimiento de meta mensual de <b>Unidades</b> — 55 tiendas nacionales</div>
        <div class="pc-prize-row">
          <span class="pc-big-icon">🌮</span>
          <div>
            <div class="pc-prize-num">×10</div>
            <div class="pc-prize-sub">Taqueadas para el equipo</div>
          </div>
        </div>
        <div class="tags">
          <span class="tag tg">🥇 1er lugar</span>
          <span class="tag ts">🥈 2do lugar</span>
          <span class="tag tb">🥉 3er lugar</span>
          <span class="tag tgr">🏆 4to–10mo</span>
        </div>
      </div>

      <!-- ASESORES -->
      <div class="prize-card as">
        <div class="pc-head">
          <span class="pc-icon">👤</span>
          <span class="pc-label">Asesores</span>
        </div>
        <div class="pc-desc">% Cumplimiento de meta mensual de <b>Crédito USD</b> — todos los asesores</div>
        <div class="pc-prize-row">
          <span class="pc-big-icon">👕</span>
          <div>
            <div class="pc-prize-num">×3</div>
            <div class="pc-prize-sub">Camiseta oficial del Mundial</div>
          </div>
        </div>
        <div class="tags">
          <span class="tag tg">🥇 Camiseta</span>
          <span class="tag ts">🥈 Camiseta</span>
          <span class="tag tb">🥉 Camiseta</span>
          <span class="tag tbl">Selección 2026</span>
        </div>
      </div>

    </div><!-- /prizes -->

    <!-- DESEMPATE HERO -->
    <div class="hero-banner">
      <span style="font-size:22px;">🏍️</span>
      <div class="hero-txt">Desempate tiendas: <b>mayor cantidad de unidades HERO vendidas en el mes</b></div>
      <span style="font-size:22px;">🏍️</span>
    </div>

    <!-- URL CLICABLE -->
    <a class="url-block" href="http://192.168.1.70/metricas/taqueada_mundial.php" target="_blank">
      <span class="url-icon">📊</span>
      <div class="url-text">
        <div class="url-label">Ver posiciones en tiempo real →</div>
        <div class="url-href">192.168.1.70/metricas/taqueada_mundial.php</div>
      </div>
      <span class="url-arrow">↗</span>
    </a>

    <!-- CTA -->
    <div class="cta">
      <div class="cta-main">¡A DAR <span>TODO!</span></div>
      <div class="cta-sub"><?= strtoupper($diaSem) ?> <?= $diaNum ?> DE <?= strtoupper($mes) ?> · <?= $anio ?></div>
    </div>

  </div><!-- /con -->

  <!-- BOTTOM BAR -->
  <div class="bot-bar">
    <span class="bb">MOVESA · CANAL DIRECTO</span>
    <span class="bb gld">⚽ 10 TAQUEADAS + 3 CAMISETAS EN JUEGO ⚽</span>
    <span class="bb">JUNIO <?= $anio ?></span>
  </div>

</div><!-- /poster -->

</body>
</html>
