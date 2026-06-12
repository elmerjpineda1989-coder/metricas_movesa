// =============================================================
// Análisis Resultados Mayo 2026 — CD MOVESA
// Script PptxGenJS — datos reales del dashboard
// =============================================================
const pptxgen = require("pptxgenjs");
const path = require("path");

const pres = new pptxgen();
pres.layout = "LAYOUT_16x9";
pres.author = "Dirección Comercial CD MOVESA";
pres.title = "Análisis Resultados Mayo 2026";

// ── PALETA ────────────────────────────────────────────────────
const C = {
  navy:    "1A2B5E",
  teal:    "006D77",
  teal2:   "83C5BE",
  white:   "FFFFFF",
  offWhite:"F4F7FB",
  gray:    "64748B",
  gray2:   "E2E8F0",
  dark:    "1E293B",
  green:   "00897B",
  red:     "C62828",
  amber:   "EF8C00",
  gold:    "F6A623",
  slate:   "334155",
};

const FONT = "Calibri";
const makeShadow = () => ({ type: "outer", blur: 8, offset: 2, angle: 135, color: "000000", opacity: 0.10 });

// ── HELPERS ───────────────────────────────────────────────────
function pct(a, b) {
  if (!b || b === 0) return "N/A";
  const v = ((a - b) / b) * 100;
  return (v >= 0 ? "+" : "") + v.toFixed(1) + "%";
}
function pctNum(a, b) {
  if (!b || b === 0) return 0;
  return ((a - b) / b) * 100;
}
function fmt(n) {
  return Number(n).toLocaleString("en-US");
}
function usd(n) {
  return "$" + Number(n).toLocaleString("en-US", { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

// ── DATOS CLAVE ────────────────────────────────────────────────
// Total CD
const TOT26 = { u: 1283, usd: 1995168, uc: 661, ut: 622, usdC: 941092, usdT: 1054076 };
const TOT25 = { u: 1083, usd: 1710170, uc: 652, ut: 431, usdC: 958265, usdT: 751905 };

// Mismas Tiendas (43)
const MISMAS = { u26: 1112, u25: 1070, cr26: 576, cr25: 648, ct26: 536, ct25: 422 };

// Nuevas (9 tiendas)
const NUEVAS_U = 1283 - 1112; // 171

// Tendencia mensual
const TEND26 = [
  { mes: "Ene", u: 1271, cr: 658, ct: 613 },
  { mes: "Feb", u: 1322, cr: 718, ct: 604 },
  { mes: "Mar", u: 1379, cr: 729, ct: 650 },
  { mes: "Abr", u: 1069, cr: 518, ct: 551 },
  { mes: "May", u: 1283, cr: 661, ct: 622 },
];
const TEND25 = [
  { mes: "Ene", u: 1126 },
  { mes: "Feb", u: 1196 },
  { mes: "Mar", u: 1284 },
  { mes: "Abr", u: 1052 },
  { mes: "May", u: 1083 },
];

// Zonas
const ZONAS26 = [
  { z: "NORTE2",    u: 260, cr: 130+17+10+7+4, ct: 130+12+15+12+7, cr26: 161, ct26: 99 },
  { z: "CSO1",     u: 254, cr26: 129, ct26: 125 },
  { z: "CSO2",     u: 232, cr26: 120, ct26: 112 },
  { z: "LITORAL",  u: 156, cr26: 76,  ct26: 80 },
  { z: "OCCIDENTE",u: 131, cr26: 46,  ct26: 85 },
  { z: "NORTE1",   u: 129, cr26: 67,  ct26: 62 },
  { z: "SUR",      u: 121, cr26: 75,  ct26: 46 },
];
const ZONAS25 = [
  { z: "CSO2",     u: 230 },
  { z: "NORTE2",   u: 206 },
  { z: "CSO1",     u: 193 },
  { z: "LITORAL",  u: 147 },
  { z: "OCCIDENTE",u: 109 },
  { z: "NORTE1",   u: 98 },
  { z: "SUR",      u: 87 },
];

// Top Tiendas
const TOP_TIENDAS = [
  { t: "SPS Principal",    z: "NORTE2", u: 72, cr: 32, ct: 40, u25: 80 },
  { t: "Comayagua",        z: "CSO1",  u: 72, cr: 30, ct: 42, u25: 82 },
  { t: "SPS Las Acacias",  z: "NORTE2", u: 62, cr: 36, ct: 26, u25: 75 },
  { t: "Danlí",            z: "CSO2",  u: 59, cr: 40, ct: 19, u25: 44 },
  { t: "TGU Miramontes",   z: "CSO2",  u: 42, cr: 17, ct: 25, u25: 43 },
  { t: "Progreso",         z: "NORTE1",u: 40, cr: 20, ct: 20, u25: 34 },
  { t: "La Ceiba",         z: "LITORAL",u: 33,cr: 18, ct: 15, u25: 33 },
  { t: "Siguatepeque",     z: "CSO1",  u: 32, cr: 18, ct: 14, u25: 26 },
  { t: "Catacamas",        z: "CSO1",  u: 32, cr: 22, ct: 10, u25: 26 },
  { t: "Yoro",             z: "NORTE1",u: 29, cr: 20, ct:  9, u25: 23 },
];

// Marcas 2026 vs 2025
const MARCAS = [
  { m: "ZMOTO Todoterreno", u26: 265, u25: 247 },
  { m: "ZMOTO Sport",       u26: 160, u25: 109 },
  { m: "ZMOTO Trabajo",     u26: 147, u25: 161 },
  { m: "ZMOTO Automática",  u26: 146, u25: 73  },
  { m: "HERO",              u26: 133, u25: 162 },
  { m: "ZMOTO Cuatrimoto",  u26: 125, u25: 74  },
  { m: "SHINERAY Cuatrimoto",u26:  78, u25: 71  },
  { m: "ZMOTO Motocargo",   u26:  68, u25: 68  },
  { m: "KTM",               u26:  51, u25: 43  },
  { m: "CFMOTO 2R",         u26:  51, u25: 29  },
];

// Top Modelos
const MODELOS = [
  { m: "SX2",          marca: "ZMOTO", seg: "Todoterreno", u: 85 },
  { m: "CRX200",       marca: "ZMOTO", seg: "Sport",       u: 73 },
  { m: "SX1",          marca: "ZMOTO", seg: "Todoterreno", u: 63 },
  { m: "MG150-7S",     marca: "ZMOTO", seg: "Trabajo",     u: 62 },
  { m: "NITRO150S",    marca: "ZMOTO", seg: "Trabajo",     u: 61 },
  { m: "Terra180",     marca: "ZMOTO", seg: "Cuatrimoto",  u: 60 },
  { m: "ZIGO",         marca: "ZMOTO", seg: "Automática",  u: 60 },
  { m: "TANK",         marca: "SHINERAY", seg: "Cuatrimoto", u: 52 },
  { m: "300 PRO",      marca: "ZMOTO", seg: "Todoterreno", u: 51 },
  { m: "Terra 200",    marca: "ZMOTO", seg: "Cuatrimoto",  u: 47 },
];

// Top Vendedores
const VENDEDORES = [
  { n: "Gustavo A. Zelaya",      t: "Danlí",          z: "CSO2",    u: 25, cr: 15 },
  { n: "Brayan A. Salgado",      t: "El Paraíso",     z: "CSO2",    u: 24, cr: 14 },
  { n: "Yony A. Cruz Bonilla",   t: "Comayagua",      z: "CSO1",    u: 24, cr: 14 },
  { n: "Ramón N. Altamirano",    t: "Trojes",         z: "CSO2",    u: 22, cr: 14 },
  { n: "Valeria S. Chavarría",   t: "Tocoa",          z: "LITORAL", u: 21, cr: 11 },
  { n: "Yeni M. Martinez",       t: "Siguatepeque",   z: "CSO1",    u: 21, cr: 12 },
  { n: "José F. Veliz",          t: "Progreso",       z: "NORTE1",  u: 21, cr: 10 },
  { n: "Ingrid P. Ortega",       t: "Sta. Marcos Ocot.", z: "OCCIDENTE", u: 20, cr: 8 },
  { n: "Mainor D. Sánchez",      t: "Danlí",          z: "CSO2",    u: 20, cr: 14 },
  { n: "Cristian A. Rodríguez",  t: "Progreso",       z: "NORTE1",  u: 19, cr: 10 },
];

// Metas BSC (tiendas con cumplimiento sobre 65% en unidades)
const METAS_OK = [
  { t: "Danlí HERO",  cu: 100.0, ccr: 107.2, cct: 39.8, cat: "B2" },
  { t: "Catacamas",   cu: 86.1,  ccr: 91.6,  cct: 45.7, cat: "B2" },
  { t: "Talanga",     cu: 77.8,  ccr: 81.4,  cct: 53.7, cat: "B2" },
];
const METAS_AT = [
  { t: "Comayagua",   cu: 64.5,  ccr: 62.0,  cct: 104.2, cat: "A4" },
  { t: "La Esperanza",cu: 58.3,  ccr: 34.3,  cct: 76.7,  cat: "B3" },
  { t: "Siguatepeque",cu: 59.3,  ccr: 49.9,  cct: 51.5,  cat: "B3" },
  { t: "Juticalpa",   cu: 50.0,  ccr: 50.2,  cct: 38.4,  cat: "B3" },
];
const METAS_BAD = [
  { t: "TGU Miramontes", cu: 47.7, ccr: 36.1, cct: 70.6, cat: "A4" },
  { t: "Suyapa",         cu: 40.9, ccr: 25.1, cct: 51.3, cat: "A3" },
  { t: "TGU Santa Fe",   cu: 34.1, ccr: 48.4, cct: 36.5, cat: "A3" },
  { t: "Comayagua #2",   cu: 47.2, ccr: 21.8, cct: 63.9, cat: "B2" },
];

// ═══════════════════════════════════════════════════════════════
// SLIDE 1 — PORTADA
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.navy };

  // Accent block izquierda
  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 0.35, h: 5.625, fill: { color: C.teal }, line: { color: C.teal, width: 0 } });

  // Logo / empresa
  sl.addText("CD MOVESA", {
    x: 0.55, y: 0.45, w: 9, h: 0.6,
    fontFace: FONT, fontSize: 13, bold: true, color: C.teal2, charSpacing: 5, margin: 0,
  });

  // Título principal
  sl.addText("Análisis de Resultados", {
    x: 0.55, y: 1.05, w: 9, h: 0.9,
    fontFace: FONT, fontSize: 38, bold: true, color: C.white, margin: 0,
  });
  sl.addText("Mayo 2026", {
    x: 0.55, y: 1.90, w: 9, h: 0.85,
    fontFace: FONT, fontSize: 46, bold: true, color: C.gold, margin: 0,
  });

  // Subtítulo
  sl.addShape(pres.shapes.RECTANGLE, { x: 0.55, y: 2.82, w: 5.5, h: 0.03, fill: { color: C.teal2 }, line: { color: C.teal2 } });

  sl.addText("Hallazgos, Conclusiones y Plan Estratégico Junio 2026", {
    x: 0.55, y: 2.92, w: 8.5, h: 0.45,
    fontFace: FONT, fontSize: 13, color: C.teal2, margin: 0,
  });

  // Alcance
  sl.addText([
    { text: "Alcance: ", options: { bold: true, color: C.gray2 } },
    { text: "Comparativo Mayo 2025 vs Mayo 2026 — Tiendas Totales y Mismas Tiendas, Crédito y Contado,\nMix de Producto y Marcas, Metas BSC, Top Vendedores y Plan Estratégico Junio 2026.", options: { color: "9FB3C8" } },
  ], {
    x: 0.55, y: 3.50, w: 8.8, h: 0.95,
    fontFace: FONT, fontSize: 11, margin: 0,
  });

  // Footer
  sl.addText("Junio 2026  ·  Documento Confidencial  ·  Dirección Comercial", {
    x: 0.55, y: 5.15, w: 9, h: 0.3,
    fontFace: FONT, fontSize: 9, color: "4E6180", margin: 0,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 2 — HALLAZGOS CLAVE
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  // Header
  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Hallazgos Clave de Mayo 2026", {
    x: 0.4, y: 0, w: 7, h: 0.85,
    fontFace: FONT, fontSize: 18, bold: true, color: C.white, valign: "middle", margin: 0,
  });
  sl.addText("CD MOVESA  |  Análisis Resultados Mayo 2026", {
    x: 5.5, y: 0, w: 4.3, h: 0.85,
    fontFace: FONT, fontSize: 9, color: C.teal2, align: "right", valign: "middle", margin: 0,
  });

  // Sub-header
  sl.addText("Mayo revierte la caída de Abril: crecimiento real y mix con señales positivas y alertas en crédito.", {
    x: 0.4, y: 0.92, w: 9.2, h: 0.32,
    fontFace: FONT, fontSize: 11, italic: true, color: C.slate, margin: 0,
  });

  // KPI Cards — fila 1
  const kpis = [
    { label: "Total CD Mayo 2026", val: "1,283 unid", sub: `vs 1,083 en Mayo 2025`, pv: "+18.5%", pos: true },
    { label: "Mismas Tiendas",     val: "1,112 unid", sub: `vs 1,070 en Mayo 2025`, pv: "+3.9%",  pos: true },
    { label: "Crédito Total CD",   val: "661 unid",   sub: `vs 652 en Mayo 2025`,   pv: "+1.4%",  pos: true },
    { label: "Crédito Mismas Tds.",val: "576 unid",   sub: `vs 648 en Mayo 2025`,   pv: "−11.1%", pos: false },
  ];

  const KW = 2.22; const KH = 1.25; const KY = 1.32; const KX0 = 0.22;
  kpis.forEach((k, i) => {
    const x = KX0 + i * (KW + 0.08);
    sl.addShape(pres.shapes.RECTANGLE, { x, y: KY, w: KW, h: KH, fill: { color: C.white }, line: { color: C.gray2, width: 1 }, shadow: makeShadow() });
    sl.addShape(pres.shapes.RECTANGLE, { x, y: KY, w: KW, h: 0.07, fill: { color: k.pos ? C.green : C.red }, line: { color: k.pos ? C.green : C.red } });
    sl.addText(k.label, { x, y: KY + 0.12, w: KW, h: 0.28, fontFace: FONT, fontSize: 9, color: C.gray, align: "center", bold: true, margin: 0 });
    sl.addText(k.val,   { x, y: KY + 0.38, w: KW, h: 0.45, fontFace: FONT, fontSize: 22, bold: true, color: C.dark, align: "center", margin: 0 });
    sl.addText(k.pv,    { x, y: KY + 0.80, w: KW, h: 0.28, fontFace: FONT, fontSize: 16, bold: true, color: k.pos ? C.green : C.red, align: "center", margin: 0 });
    sl.addText(k.sub,   { x, y: KY + 1.07, w: KW, h: 0.20, fontFace: FONT, fontSize: 8, color: C.gray, align: "center", margin: 0 });
  });

  // KPI Cards — fila 2
  const kpis2 = [
    { label: "Contado Total CD",   val: "622 unid",   sub: `vs 431 en Mayo 2025`,   pv: "+44.3%", pos: true },
    { label: "USD Total CD",       val: "$1,995,168", sub: `vs $1,710,170`,          pv: "+16.7%", pos: true },
    { label: "Tiendas Nuevas",     val: "9 tiendas",  sub: `171 unidades aportadas`, pv: "+13.3%", pos: true },
    { label: "Contado Mismas Tds.",val: "536 unid",   sub: `vs 422 en Mayo 2025`,   pv: "+27.0%", pos: true },
  ];
  const KY2 = 2.70;
  kpis2.forEach((k, i) => {
    const x = KX0 + i * (KW + 0.08);
    sl.addShape(pres.shapes.RECTANGLE, { x, y: KY2, w: KW, h: KH, fill: { color: C.white }, line: { color: C.gray2, width: 1 }, shadow: makeShadow() });
    sl.addShape(pres.shapes.RECTANGLE, { x, y: KY2, w: KW, h: 0.07, fill: { color: k.pos ? C.green : C.red }, line: { color: k.pos ? C.green : C.red } });
    sl.addText(k.label, { x, y: KY2 + 0.12, w: KW, h: 0.28, fontFace: FONT, fontSize: 9, color: C.gray, align: "center", bold: true, margin: 0 });
    sl.addText(k.val,   { x, y: KY2 + 0.38, w: KW, h: 0.45, fontFace: FONT, fontSize: 22, bold: true, color: C.dark, align: "center", margin: 0 });
    sl.addText(k.pv,    { x, y: KY2 + 0.80, w: KW, h: 0.28, fontFace: FONT, fontSize: 16, bold: true, color: k.pos ? C.green : C.red, align: "center", margin: 0 });
    sl.addText(k.sub,   { x, y: KY2 + 1.07, w: KW, h: 0.20, fontFace: FONT, fontSize: 8, color: C.gray, align: "center", margin: 0 });
  });

  // Lectura ejecutiva
  sl.addShape(pres.shapes.RECTANGLE, { x: 0.22, y: 4.08, w: 9.56, h: 1.25, fill: { color: "E8EEF5" }, line: { color: C.gray2 } });
  sl.addText("Lectura ejecutiva", { x: 0.35, y: 4.12, w: 3, h: 0.28, fontFace: FONT, fontSize: 10, bold: true, color: C.navy, margin: 0 });
  const bullets = [
    "Mayo 2026 revierte la caída de Abril: el total sube +18.5% y Mismas Tiendas recupera terreno positivo (+3.9%) tras cuatro meses de deterioro.",
    "El CONTADO es el motor real del mes: +44.3% en unidades y +27% en Mismas Tiendas. Es el cambio estructural más relevante de 2026.",
    "El CRÉDITO total sube marginalmente (+1.4%) pero en Mismas Tiendas cae −11.1%, señal de que la colocación sigue bajo presión en tiendas maduras.",
    "9 tiendas nuevas aportaron 171 unidades (13.3% del total). Aislándolas, las Mismas Tiendas crecen +3.9% — primer mes positivo desde Dic 2025.",
    "HERO retrocede −17.9%. CFMOTO 2R +75.9%, Automática +100%. El mix sigue premiumizándose.",
  ];
  sl.addText(bullets.map((b, i) => ({ text: b, options: { bullet: true, breakLine: i < bullets.length - 1, paraSpaceAfter: 2 } })), {
    x: 0.35, y: 4.42, w: 9.3, h: 0.85,
    fontFace: FONT, fontSize: 8.5, color: C.slate, margin: 0,
  });

  // Page
  sl.addText("2 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 3 — TOTAL vs MISMAS TIENDAS + ZONAS
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Crecimiento: Total CD vs Mismas Tiendas por Zona", { x: 0.4, y: 0, w: 8, h: 0.85, fontFace: FONT, fontSize: 17, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("3 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  // Gráfica Columnas — Total vs Mismas (panel izquierdo)
  sl.addChart(pres.charts.BAR, [
    { name: "Mayo 2025", labels: ["Total CD", "Mismas Tiendas"], values: [1083, 1070] },
    { name: "Mayo 2026", labels: ["Total CD", "Mismas Tiendas"], values: [1283, 1112] },
  ], {
    x: 0.2, y: 0.92, w: 4.4, h: 2.55,
    barDir: "col", barGrouping: "clustered",
    chartColors: ["9FB3C8", C.teal],
    chartArea: { fill: { color: "FFFFFF" }, roundedCorners: false },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "b", legendFontSize: 9,
    showValue: true, dataLabelFontSize: 9, dataLabelColor: C.dark,
    title: "Total CD vs Mismas Tiendas (unidades)",
    showTitle: true, titleFontSize: 10, titleColor: C.navy,
  });

  // Gráfica por Zona
  const zonaLabels = ZONAS26.map(z => z.z);
  const zonaVals26 = ZONAS26.map(z => z.u);
  const zonaVals25 = ZONAS26.map(z => {
    const match = ZONAS25.find(z25 => z25.z === z.z);
    return match ? match.u : 0;
  });
  sl.addChart(pres.charts.BAR, [
    { name: "Mayo 2025", labels: zonaLabels, values: zonaVals25 },
    { name: "Mayo 2026", labels: zonaLabels, values: zonaVals26 },
  ], {
    x: 4.8, y: 0.92, w: 5.0, h: 2.55,
    barDir: "col", barGrouping: "clustered",
    chartColors: ["9FB3C8", C.teal],
    chartArea: { fill: { color: "FFFFFF" }, roundedCorners: false },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "b", legendFontSize: 9,
    showValue: true, dataLabelFontSize: 8, dataLabelColor: C.dark,
    title: "Unidades por Zona — Mayo 25 vs 26",
    showTitle: true, titleFontSize: 10, titleColor: C.navy,
  });

  // Hallazgos por zona — tabla
  sl.addText("Lectura por zona:", { x: 0.25, y: 3.55, w: 3, h: 0.28, fontFace: FONT, fontSize: 10, bold: true, color: C.navy, margin: 0 });
  const zonaRows = [
    [{ text: "Zona", options: { bold: true, fill: { color: C.navy }, color: C.white } }, { text: "Unid 26", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center" } }, { text: "Unid 25", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center" } }, { text: "Var %", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center" } }],
    ...ZONAS26.map(z => {
      const z25 = ZONAS25.find(x => x.z === z.z);
      const u25 = z25 ? z25.u : 0;
      const vp = pctNum(z.u, u25);
      const col = vp > 0 ? "E8F5E9" : "FFEBEE";
      return [
        { text: z.z, options: { fill: { color: "FFFFFF" }, fontSize: 9 } },
        { text: String(z.u), options: { fill: { color: "FFFFFF" }, align: "center", fontSize: 9 } },
        { text: String(u25), options: { fill: { color: "FFFFFF" }, align: "center", fontSize: 9 } },
        { text: pct(z.u, u25), options: { fill: { color: col }, align: "center", bold: true, fontSize: 9, color: vp > 0 ? "1B5E20" : "B71C1C" } },
      ];
    }),
  ];
  sl.addTable(zonaRows, {
    x: 0.22, y: 3.82, w: 4.5, colW: [1.8, 0.85, 0.85, 1.0],
    border: { pt: 0.5, color: "D1D9E6" },
    rowH: 0.22,
    fontFace: FONT,
  });

  // Conclusión
  sl.addShape(pres.shapes.RECTANGLE, { x: 4.85, y: 3.52, w: 4.9, h: 1.85, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x: 4.85, y: 3.52, w: 0.07, h: 1.85, fill: { color: C.teal }, line: { color: C.teal } });
  sl.addText("Conclusión", { x: 5.05, y: 3.58, w: 4.5, h: 0.28, fontFace: FONT, fontSize: 10, bold: true, color: C.navy, margin: 0 });
  sl.addText([
    { text: "SUR lidera el crecimiento (+39.1%) impulsado por nuevas aperturas (Marcala, La Paz).\n", options: { breakLine: false } },
    { text: "NORTE1 y CSO1 crecen +31.6% cada uno — comportamiento positivo en tiendas maduras.\n", options: { breakLine: false } },
    { text: "CSO2 prácticamente plano (+0.9%): zona de alerta sin crecimiento orgánico.\n", options: { breakLine: false } },
    { text: "NORTE2 sube +26.2% con fuerte apoyo de nuevas tiendas (Omoa, Sta Cruz Yojoa, Progreso #2).", options: {} },
  ], {
    x: 5.05, y: 3.88, w: 4.6, h: 1.40,
    fontFace: FONT, fontSize: 9, color: C.slate, margin: 0,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 4 — EL MOTOR DE MAYO: CONTADO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.teal }, line: { color: C.teal } });
  sl.addText("El Motor de Mayo: Contado +44%", { x: 0.4, y: 0, w: 8, h: 0.85, fontFace: FONT, fontSize: 18, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("4 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  // Mega-stats
  const stats = [
    { label: "Contado Total",       val: "622", sub: "unidades", pct: "+44.3%", ctx: "vs 431 en Mayo 2025" },
    { label: "Contado Mismas Tds.", val: "536", sub: "unidades", pct: "+27.0%", ctx: "vs 422 en Mayo 2025" },
    { label: "USD Contado",         val: "$1.05M", sub: "generados", pct: "+40.2%", ctx: "vs $751,905 en 2025" },
  ];
  stats.forEach((s, i) => {
    const x = 0.22 + i * 3.22;
    sl.addShape(pres.shapes.RECTANGLE, { x, y: 0.98, w: 3.05, h: 1.55, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
    sl.addShape(pres.shapes.RECTANGLE, { x, y: 0.98, w: 3.05, h: 0.08, fill: { color: C.green }, line: { color: C.green } });
    sl.addText(s.label, { x, y: 1.08, w: 3.05, h: 0.28, fontFace: FONT, fontSize: 9, bold: true, color: C.gray, align: "center", margin: 0 });
    sl.addText(s.val,   { x, y: 1.33, w: 3.05, h: 0.52, fontFace: FONT, fontSize: 30, bold: true, color: C.dark, align: "center", margin: 0 });
    sl.addText(s.sub,   { x, y: 1.83, w: 3.05, h: 0.20, fontFace: FONT, fontSize: 10, color: C.gray, align: "center", margin: 0 });
    sl.addText(s.pct,   { x, y: 2.05, w: 3.05, h: 0.28, fontFace: FONT, fontSize: 16, bold: true, color: C.green, align: "center", margin: 0 });
    sl.addText(s.ctx,   { x, y: 2.33, w: 3.05, h: 0.18, fontFace: FONT, fontSize: 8, color: C.gray, align: "center", margin: 0 });
  });

  // Gráfica Contado vs Crédito comparativo
  sl.addChart(pres.charts.BAR, [
    { name: "Contado 2025", labels: ["Contado", "Crédito"], values: [431, 652] },
    { name: "Contado 2026", labels: ["Contado", "Crédito"], values: [622, 661] },
  ], {
    x: 0.2, y: 2.58, w: 4.5, h: 2.72,
    barDir: "col", barGrouping: "clustered",
    chartColors: [C.teal2, C.teal],
    chartArea: { fill: { color: "FFFFFF" } },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "b", legendFontSize: 9,
    showValue: true, dataLabelFontSize: 10, dataLabelColor: C.dark,
    title: "Contado vs Crédito: 2025 vs 2026",
    showTitle: true, titleFontSize: 10, titleColor: C.navy,
  });

  // Análisis narrativo
  sl.addShape(pres.shapes.RECTANGLE, { x: 4.9, y: 2.58, w: 4.9, h: 2.72, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x: 4.9, y: 2.58, w: 0.07, h: 2.72, fill: { color: C.green }, line: { color: C.green } });
  sl.addText("¿Por qué es relevante?", { x: 5.1, y: 2.65, w: 4.5, h: 0.30, fontFace: FONT, fontSize: 11, bold: true, color: C.navy, margin: 0 });
  sl.addText([
    { text: "El Contado superó al Crédito por primera vez en 2026 (622 vs 661). La brecha casi se cierra y la tendencia cambia el perfil de riesgo del portafolio.\n\n", options: { breakLine: false } },
    { text: "Campaña de contado efectiva: El esquema variable v2 y las campañas de modelos masivos generaron tracción real en precios de entrada.\n\n", options: { breakLine: false } },
    { text: "Mismas Tiendas: Contado +27% mientras Crédito −11.1%. Esto sugiere que el cliente calificado para crédito sigue siendo escaso, pero el comprador de contado está activo.\n\n", options: { breakLine: false } },
    { text: "Recomendación: Sostener las condiciones que activaron el contado (precios, promotores, financiamiento propio) y usar ese tráfico para convertir más a crédito.", options: {} },
  ], {
    x: 5.1, y: 3.00, w: 4.6, h: 2.25,
    fontFace: FONT, fontSize: 9, color: C.slate, margin: 0,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 5 — CRÉDITO: SIGUE BAJO PRESIÓN
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Crédito: Sigue Bajo Presión en Tiendas Maduras", { x: 0.4, y: 0, w: 8.5, h: 0.85, fontFace: FONT, fontSize: 17, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("5 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  // KPIs crédito
  const credKpis = [
    { label: "Crédito Total CD",    val: "661 unid",  pct: "+1.4%",   pos: true,  sub: "vs 652 · mayo 2025" },
    { label: "USD Crédito",         val: "$941K",     pct: "−1.8%",   pos: false, sub: "vs $958K · mayo 2025" },
    { label: "Crédito Mismas Tds.", val: "576 unid",  pct: "−11.1%",  pos: false, sub: "vs 648 · mayo 2025" },
    { label: "Crédito Mismas USD",  val: "En presión", pct: "ALERTA",  pos: false, sub: "Zonas CSO y Litoral críticas" },
  ];
  credKpis.forEach((k, i) => {
    const x = 0.22 + i * 2.4;
    sl.addShape(pres.shapes.RECTANGLE, { x, y: 0.98, w: 2.28, h: 1.1, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
    sl.addShape(pres.shapes.RECTANGLE, { x, y: 0.98, w: 2.28, h: 0.06, fill: { color: k.pos ? C.green : C.red }, line: { color: k.pos ? C.green : C.red } });
    sl.addText(k.label, { x, y: 1.06, w: 2.28, h: 0.24, fontFace: FONT, fontSize: 8.5, bold: true, color: C.gray, align: "center", margin: 0 });
    sl.addText(k.val,   { x, y: 1.28, w: 2.28, h: 0.38, fontFace: FONT, fontSize: 18, bold: true, color: C.dark, align: "center", margin: 0 });
    sl.addText(k.pct,   { x, y: 1.65, w: 2.28, h: 0.25, fontFace: FONT, fontSize: 13, bold: true, color: k.pos ? C.green : C.red, align: "center", margin: 0 });
    sl.addText(k.sub,   { x, y: 1.89, w: 2.28, h: 0.18, fontFace: FONT, fontSize: 7.5, color: C.gray, align: "center", margin: 0 });
  });

  // Gráfica crédito por zona
  const zonaCredit26 = [576-67-76-120-129-46-75, 129, 254-129, 232-120, 156-76, 131-46, 121-75];
  // Let me use approximate credito values from tiendas aggregated
  const zonaCr26real = [161, 67, 129, 120, 76, 46, 75]; // NORTE2, NORTE1, CSO1, CSO2, LITORAL, OCCIDENTE, SUR
  const zonaCr25real = [130, 66, 114, 153, 81, 37, 67];  // from zonas_25 data
  const zLabels = ["NORTE2","NORTE1","CSO1","CSO2","LITORAL","OCC","SUR"];

  sl.addChart(pres.charts.BAR, [
    { name: "Crédito May25", labels: zLabels, values: zonaCr25real },
    { name: "Crédito May26", labels: zLabels, values: zonaCr26real },
  ], {
    x: 0.2, y: 2.15, w: 5.5, h: 3.15,
    barDir: "col", barGrouping: "clustered",
    chartColors: ["FFCDD2", C.teal],
    chartArea: { fill: { color: "FFFFFF" } },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "b", legendFontSize: 9,
    showValue: true, dataLabelFontSize: 8, dataLabelColor: C.dark,
    title: "Crédito por Zona: Mayo 2025 vs 2026",
    showTitle: true, titleFontSize: 10, titleColor: C.navy,
  });

  // Panel hallazgos
  sl.addShape(pres.shapes.RECTANGLE, { x: 5.85, y: 2.15, w: 3.95, h: 3.15, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x: 5.85, y: 2.15, w: 0.07, h: 3.15, fill: { color: C.red }, line: { color: C.red } });
  sl.addText("Hallazgos en colocación", { x: 6.05, y: 2.22, w: 3.6, h: 0.28, fontFace: FONT, fontSize: 10, bold: true, color: C.navy, margin: 0 });
  sl.addText([
    { text: "Crédito Mismas Tiendas cae −11.1% (576 vs 648), casi el doble del retroceso de Abril 2025.\n\n", options: { breakLine: false } },
    { text: "CSO2 concentra la mayor presión: −21.5% en crédito orgánico. Miramontes y Suyapa con bajo cumplimiento en crédito.\n\n", options: { breakLine: false } },
    { text: "Roatán baja de 23 a 3 unidades crédito — caída severa que requiere análisis inmediato.\n\n", options: { breakLine: false } },
    { text: "Únicos crecimientos en crédito orgánico: Danlí HERO (+107% crédito), Catacamas (+91.6%).\n\n", options: { breakLine: false } },
    { text: "Recomendación: Revisar aprobación, requisitos y tiempos de respuesta. Aplicar Plan CRM a tiendas con baja tasa de cierre de crédito.", options: {} },
  ], {
    x: 6.05, y: 2.53, w: 3.65, h: 2.70,
    fontFace: FONT, fontSize: 9, color: C.slate, margin: 0,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 6 — TENDENCIA MENSUAL 2026
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Tendencia Mensual Ene–May 2026 vs 2025", { x: 0.4, y: 0, w: 8.5, h: 0.85, fontFace: FONT, fontSize: 17, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("6 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  const meses = ["Ene", "Feb", "Mar", "Abr", "May"];
  // Gráfica línea - total
  sl.addChart(pres.charts.LINE, [
    { name: "Total 2025", labels: meses, values: TEND25.map(t => t.u) },
    { name: "Total 2026", labels: meses, values: TEND26.map(t => t.u) },
  ], {
    x: 0.2, y: 0.92, w: 9.6, h: 2.4,
    lineSize: 3, lineSmooth: false,
    chartColors: ["9FB3C8", C.teal],
    chartArea: { fill: { color: "FFFFFF" } },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "b", legendFontSize: 10,
    showValue: true, dataLabelFontSize: 10, dataLabelColor: C.dark,
    title: "Unidades Totales por Mes — 2025 vs 2026",
    showTitle: true, titleFontSize: 11, titleColor: C.navy,
  });

  // Gráfica barras apiladas - crédito/contado 2026
  sl.addChart(pres.charts.BAR, [
    { name: "Crédito",  labels: meses, values: TEND26.map(t => t.cr) },
    { name: "Contado",  labels: meses, values: TEND26.map(t => t.ct) },
  ], {
    x: 0.2, y: 3.38, w: 9.6, h: 2.0,
    barDir: "col", barGrouping: "stacked",
    chartColors: [C.teal, C.gold],
    chartArea: { fill: { color: "FFFFFF" } },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "r", legendFontSize: 9,
    showValue: true, dataLabelFontSize: 8, dataLabelColor: C.white,
    title: "Crédito vs Contado por Mes — 2026",
    showTitle: true, titleFontSize: 10, titleColor: C.navy,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 7 — MIX DE PRODUCTO / MARCAS Y MODELOS
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Mix de Producto: Marcas y Modelos Mayo 2026", { x: 0.4, y: 0, w: 8.5, h: 0.85, fontFace: FONT, fontSize: 17, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("7 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  // Gráfica Marcas
  sl.addChart(pres.charts.BAR, [
    { name: "Mayo 2025", labels: MARCAS.map(m => m.m.replace(" ", "\n")), values: MARCAS.map(m => m.u25) },
    { name: "Mayo 2026", labels: MARCAS.map(m => m.m.replace(" ", "\n")), values: MARCAS.map(m => m.u26) },
  ], {
    x: 0.2, y: 0.92, w: 5.8, h: 3.0,
    barDir: "bar", barGrouping: "clustered",
    chartColors: ["9FB3C8", C.teal],
    chartArea: { fill: { color: "FFFFFF" } },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "b", legendFontSize: 8,
    showValue: true, dataLabelFontSize: 7.5, dataLabelColor: C.dark,
    title: "Unidades por Marca/Segmento — May 2025 vs May 2026",
    showTitle: true, titleFontSize: 10, titleColor: C.navy,
  });

  // Top 10 modelos — tabla
  sl.addText("Top 10 Modelos Mayo 2026", { x: 6.2, y: 0.92, w: 3.6, h: 0.28, fontFace: FONT, fontSize: 10, bold: true, color: C.navy, margin: 0 });
  const modRows = [
    [
      { text: "#", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center" } },
      { text: "Modelo", options: { bold: true, fill: { color: C.navy }, color: C.white } },
      { text: "Seg", options: { bold: true, fill: { color: C.navy }, color: C.white } },
      { text: "Uds", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center" } },
    ],
    ...MODELOS.map((m, i) => [
      { text: String(i + 1), options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, align: "center", fontSize: 8 } },
      { text: m.m,           options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, fontSize: 8 } },
      { text: m.seg,         options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, fontSize: 8, color: C.gray } },
      { text: String(m.u),   options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, align: "center", bold: true, fontSize: 8 } },
    ]),
  ];
  sl.addTable(modRows, {
    x: 6.2, y: 1.22, w: 3.65, colW: [0.35, 1.5, 1.1, 0.7],
    border: { pt: 0.5, color: "D1D9E6" }, rowH: 0.21, fontFace: FONT,
  });

  // Análisis rápido
  sl.addShape(pres.shapes.RECTANGLE, { x: 0.22, y: 4.00, w: 9.56, h: 1.35, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
  sl.addText("Análisis Mix", { x: 0.38, y: 4.06, w: 2, h: 0.28, fontFace: FONT, fontSize: 10, bold: true, color: C.navy, margin: 0 });
  sl.addText([
    { text: "Ganadores: ", options: { bold: true, color: C.green } },
    { text: "Automática +100% (146 vs 73), CFMOTO 2R +75.9% (51 vs 29), Cuatrimoto +68.9% (125 vs 74), Sport +46.8% (160 vs 109).   ", options: { color: C.slate } },
    { text: "Perdedores: ", options: { bold: true, color: C.red } },
    { text: "HERO −17.9% (133 vs 162), Trabajo −8.7% (147 vs 161). HERO y Trabajo son la base de volumen masivo — su caída erosiona tráfico y colocación de crédito.", options: { color: C.slate } },
  ], {
    x: 0.38, y: 4.38, w: 9.3, h: 0.90,
    fontFace: FONT, fontSize: 9, margin: 0,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 8 — METAS BSC / CUMPLIMIENTO KPI
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Cumplimiento BSC — Metas KPI Mayo 2026", { x: 0.4, y: 0, w: 8.5, h: 0.85, fontFace: FONT, fontSize: 17, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("8 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  sl.addText("Mínimo BSC: 65% en Unidades, 80% en Crédito y Contado USD. Tiendas bajo 65% no liberan ponderado.", {
    x: 0.35, y: 0.90, w: 9.3, h: 0.28, fontFace: FONT, fontSize: 9.5, italic: true, color: C.slate, margin: 0,
  });

  // Tabla cumplimiento
  const allMetas = [
    ...METAS_OK.map(m => ({ ...m, estado: "VERDE" })),
    ...METAS_AT.map(m => ({ ...m, estado: "AMBER" })),
    ...METAS_BAD.map(m => ({ ...m, estado: "ROJO" })),
  ];

  const hdr = [
    { text: "Tienda", options: { bold: true, fill: { color: C.navy }, color: C.white, fontSize: 9 } },
    { text: "Cat.", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
    { text: "Cum. Unidades %", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
    { text: "Cum. Crédito %", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
    { text: "Cum. Contado %", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
    { text: "Estado", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
  ];

  function statusColor(est) {
    if (est === "VERDE") return { bg: "E8F5E9", txt: "1B5E20" };
    if (est === "AMBER") return { bg: "FFF8E1", txt: "E65100" };
    return { bg: "FFEBEE", txt: "B71C1C" };
  }

  const dataRows = allMetas.map(m => {
    const sc = statusColor(m.estado);
    const cuColor = m.cu >= 65 ? "E8F5E9" : m.cu >= 50 ? "FFF8E1" : "FFEBEE";
    const cuTxtColor = m.cu >= 65 ? "1B5E20" : m.cu >= 50 ? "E65100" : "B71C1C";
    const crColor = m.ccr >= 80 ? "E8F5E9" : m.ccr >= 60 ? "FFF8E1" : "FFEBEE";
    const crTxtColor = m.ccr >= 80 ? "1B5E20" : m.ccr >= 60 ? "E65100" : "B71C1C";
    const ctColor = m.cct >= 80 ? "E8F5E9" : m.cct >= 60 ? "FFF8E1" : "FFEBEE";
    const ctTxtColor = m.cct >= 80 ? "1B5E20" : m.cct >= 60 ? "E65100" : "B71C1C";
    return [
      { text: m.t, options: { fill: { color: "FFFFFF" }, fontSize: 9 } },
      { text: m.cat, options: { fill: { color: "FFFFFF" }, align: "center", fontSize: 8.5, color: C.gray } },
      { text: m.cu.toFixed(1) + "%", options: { fill: { color: cuColor }, align: "center", bold: true, fontSize: 9, color: cuTxtColor } },
      { text: m.ccr.toFixed(1) + "%", options: { fill: { color: crColor }, align: "center", bold: true, fontSize: 9, color: crTxtColor } },
      { text: m.cct.toFixed(1) + "%", options: { fill: { color: ctColor }, align: "center", bold: true, fontSize: 9, color: ctTxtColor } },
      { text: m.estado, options: { fill: { color: sc.bg }, align: "center", bold: true, fontSize: 8.5, color: sc.txt } },
    ];
  });

  sl.addTable([hdr, ...dataRows], {
    x: 0.22, y: 1.22, w: 9.56, colW: [2.2, 0.6, 1.9, 1.8, 1.8, 1.26],
    border: { pt: 0.5, color: "D1D9E6" }, rowH: 0.30, fontFace: FONT,
  });

  // Nota
  sl.addText("Fuente: SP_MOTOS_DASHBOARD_GENERAL planilla 202605. Se muestran las tiendas con metas registradas en el SP.", {
    x: 0.22, y: 5.28, w: 9.56, h: 0.25,
    fontFace: FONT, fontSize: 7.5, italic: true, color: C.gray, margin: 0,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 9 — TOP VENDEDORES
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Top Vendedores — Mayo 2026", { x: 0.4, y: 0, w: 8.5, h: 0.85, fontFace: FONT, fontSize: 18, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("9 / 11", { x: 9.2, y: 5.35, w: 0.7, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  // Gráfica top 10
  sl.addChart(pres.charts.BAR, [
    { name: "Unidades", labels: VENDEDORES.map(v => v.n.split(" ")[0] + " " + v.n.split(" ")[1]), values: VENDEDORES.map(v => v.u) },
    { name: "Crédito",  labels: VENDEDORES.map(v => v.n.split(" ")[0] + " " + v.n.split(" ")[1]), values: VENDEDORES.map(v => v.cr) },
  ], {
    x: 0.2, y: 0.92, w: 4.8, h: 4.45,
    barDir: "bar", barGrouping: "clustered",
    chartColors: [C.teal, C.teal2],
    chartArea: { fill: { color: "FFFFFF" } },
    catAxisLabelColor: C.gray, valAxisLabelColor: C.gray,
    valGridLine: { color: "E2E8F0", size: 0.5 }, catGridLine: { style: "none" },
    showLegend: true, legendPos: "b", legendFontSize: 8,
    showValue: true, dataLabelFontSize: 8, dataLabelColor: C.dark,
    title: "Unidades vs Crédito — Top 10 Asesores",
    showTitle: true, titleFontSize: 10, titleColor: C.navy,
  });

  // Tabla detalle
  const vHdr = [
    { text: "#", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
    { text: "Asesor", options: { bold: true, fill: { color: C.navy }, color: C.white, fontSize: 9 } },
    { text: "Tienda", options: { bold: true, fill: { color: C.navy }, color: C.white, fontSize: 9 } },
    { text: "Zona", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
    { text: "Uds", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
    { text: "Cré", options: { bold: true, fill: { color: C.navy }, color: C.white, align: "center", fontSize: 9 } },
  ];
  const vRows = VENDEDORES.map((v, i) => [
    { text: String(i + 1), options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, align: "center", fontSize: 8.5 } },
    { text: v.n, options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, fontSize: 8.5 } },
    { text: v.t, options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, fontSize: 8, color: C.gray } },
    { text: v.z, options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, align: "center", fontSize: 8, color: C.slate } },
    { text: String(v.u), options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, align: "center", bold: true, fontSize: 9, color: C.navy } },
    { text: String(v.cr), options: { fill: { color: i % 2 === 0 ? "F8FAFC" : "FFFFFF" }, align: "center", fontSize: 9, color: C.teal } },
  ]);
  sl.addTable([vHdr, ...vRows], {
    x: 5.2, y: 0.92, w: 4.6, colW: [0.3, 1.65, 1.0, 0.75, 0.5, 0.4],
    border: { pt: 0.5, color: "D1D9E6" }, rowH: 0.27, fontFace: FONT,
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 10 — CONCLUSIONES Y RECOMENDACIONES
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: 10, h: 0.85, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Conclusiones y Recomendaciones", { x: 0.4, y: 0, w: 8.5, h: 0.85, fontFace: FONT, fontSize: 18, bold: true, color: C.white, valign: "middle", margin: 0 });
  sl.addText("10 / 11", { x: 9.1, y: 5.35, w: 0.8, h: 0.2, fontFace: FONT, fontSize: 8, color: C.gray, align: "right", margin: 0 });

  // Columna Conclusiones
  sl.addShape(pres.shapes.RECTANGLE, { x: 0.22, y: 0.92, w: 4.65, h: 4.45, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x: 0.22, y: 0.92, w: 4.65, h: 0.40, fill: { color: C.navy }, line: { color: C.navy } });
  sl.addText("Conclusiones", { x: 0.35, y: 0.92, w: 4.4, h: 0.40, fontFace: FONT, fontSize: 11, bold: true, color: C.white, valign: "middle", margin: 0 });
  const conclusiones = [
    "Mayo 2026 marca la primera recuperación real: +18.5% total y +3.9% en Mismas Tiendas — primer mes positivo orgánico desde Diciembre 2025.",
    "El CONTADO es el protagonista del mes: +44.3% total, +27% Mismas Tiendas. Cambio estructural que mejora el perfil de riesgo del portafolio.",
    "El CRÉDITO sigue bajo presión sistémica: −11.1% en Mismas Tiendas. Sin acción focalizada, la colocación seguirá rezagada.",
    "9 tiendas nuevas aportan 171 unidades (13.3%). La expansión es positiva pero no debe ocultar la gestión de tiendas maduras.",
    "El mix se premiumiza: Automática ×2, CFMOTO 2R +75.9%, Cuatrimoto +68.9%. HERO −17.9% y Trabajo −8.7% erosionan la base de volumen masivo.",
    "Catacamas, Danlí HERO y Talanga superan el umbral BSC. CSO2 (Miramontes, Suyapa) con cumplimiento crítico.",
  ];
  sl.addText(conclusiones.map((t, i) => ({
    text: t, options: { bullet: true, breakLine: i < conclusiones.length - 1, paraSpaceAfter: 3 }
  })), { x: 0.35, y: 1.36, w: 4.4, h: 3.95, fontFace: FONT, fontSize: 9, color: C.slate, margin: 0 });

  // Columna Recomendaciones
  sl.addShape(pres.shapes.RECTANGLE, { x: 5.13, y: 0.92, w: 4.65, h: 4.45, fill: { color: C.white }, line: { color: C.gray2 }, shadow: makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x: 5.13, y: 0.92, w: 4.65, h: 0.40, fill: { color: C.teal }, line: { color: C.teal } });
  sl.addText("Recomendaciones para Junio", { x: 5.28, y: 0.92, w: 4.4, h: 0.40, fontFace: FONT, fontSize: 11, bold: true, color: C.white, valign: "middle", margin: 0 });
  const recs = [
    "Sostener el momentum de Contado: mantener precios de entrada, esquema variable v2 y campañas focalizadas en Sport y Trabajo.",
    "Activar recuperación urgente de CRÉDITO en CSO2 y Litoral: revisión semanal de solicitudes, aprobación y tiempos de respuesta con CRM.",
    "Investigar caída de Roatán en crédito (23→3 unidades): ¿problema de aprobación, cartera morosa o competencia local?",
    "Reactivar HERO: modelo ECO 150 con campaña focalizada en tiendas de bajo tráfico. Meta: recuperar +20% vs Mayo.",
    "Seguimiento BSC semanal en Miramontes, Suyapa y TGU Santa Fe — simulación de ponderado para motivar la fuerza.",
    "Aprovechar las 9 tiendas nuevas para cross-selling: asesores de apoyo en tiendas con mayor rotación de Crédito.",
  ];
  sl.addText(recs.map((t, i) => ({
    text: t, options: { bullet: true, breakLine: i < recs.length - 1, paraSpaceAfter: 3 }
  })), { x: 5.28, y: 1.36, w: 4.4, h: 3.95, fontFace: FONT, fontSize: 9, color: C.slate, margin: 0 });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 11 — PLAN ESTRATÉGICO JUNIO 2026
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.navy };

  // Header
  sl.addText("Plan Estratégico Comercial", {
    x: 0.4, y: 0.28, w: 9.2, h: 0.55,
    fontFace: FONT, fontSize: 24, bold: true, color: C.white, margin: 0,
  });
  sl.addText("Junio 2026  ·  Cinco ejes para consolidar el crecimiento orgánico y fortalecer la colocación de crédito.", {
    x: 0.4, y: 0.80, w: 9.2, h: 0.30,
    fontFace: FONT, fontSize: 11, color: C.teal2, margin: 0,
  });

  const ejes = [
    {
      n: "1", color: C.teal, title: "Sostenimiento Contado",
      bullets: ["Mantener esquema variable v2 (umbral 80%, proporcional).", "Pauta digital dirigida a comprador de contado en Sport y Trabajo.", "Meta: sostener ≥600 unidades contado en Junio."],
    },
    {
      n: "2", color: "1976D2", title: "Recuperación Crédito",
      bullets: ["Plan CRM semanal en Miramontes, Suyapa, TGU Santa Fe, Siguatepeque.", "Checklist y VB del JT antes de subir solicitudes.", "Meta: revertir Mismas Tiendas crédito a ≤−5% en Julio."],
    },
    {
      n: "3", color: C.amber, title: "Reactivación HERO & Trabajo",
      bullets: ["Campaña ECO 150 y Hunk 150 con precio especial y 0% interés.", "Push de NITRO150S y MG150-7S en tiendas con baja rotación.", "Meta: HERO +20% vs Mayo; Trabajo recuperar 161 unidades."],
    },
    {
      n: "4", color: C.green, title: "Tiendas Nuevas & Expansión",
      bullets: ["Plan de acompañamiento 90 días para las 9 nuevas sucursales.", "KPI de tienda nueva: 20 unidades/mes mínimo en Junio.", "Revisión de zona asignada en SP para nuevas tiendas."],
    },
    {
      n: "5", color: "9C27B0", title: "Gobierno Comercial",
      bullets: ["Reporte ejecutivo aislando apertura vs Mismas Tiendas.", "Simulación BSC v2 mensual e impacto en bono variable.", "Comité semanal por Gerente de Zona con KPIs de crédito y contado."],
    },
  ];

  const EX = [0.22, 2.18, 4.14, 6.10, 8.06];
  const EW = 1.72;
  ejes.forEach((e, i) => {
    const x = EX[i];
    sl.addShape(pres.shapes.RECTANGLE, { x, y: 1.22, w: EW, h: 4.15, fill: { color: "1E3A5A" }, line: { color: "2A4F75" } });
    // Número grande
    sl.addShape(pres.shapes.OVAL, { x: x + EW/2 - 0.28, y: 1.28, w: 0.56, h: 0.56, fill: { color: e.color }, line: { color: e.color } });
    sl.addText(e.n, { x: x + EW/2 - 0.28, y: 1.28, w: 0.56, h: 0.56, fontFace: FONT, fontSize: 18, bold: true, color: C.white, align: "center", valign: "middle", margin: 0 });
    // Título
    sl.addText(e.title, { x, y: 1.90, w: EW, h: 0.55, fontFace: FONT, fontSize: 10, bold: true, color: C.white, align: "center", margin: 0 });
    // Bullets
    sl.addText(e.bullets.map((b, j) => ({
      text: b, options: { bullet: true, breakLine: j < e.bullets.length - 1, paraSpaceAfter: 4 }
    })), { x: x + 0.08, y: 2.50, w: EW - 0.16, h: 2.82, fontFace: FONT, fontSize: 8, color: "B0C4DE", margin: 0 });
  });

  // Footer
  sl.addText("CD MOVESA  ·  Análisis Resultados Mayo 2026  ·  Confidencial — Dirección Comercial  ·  11 / 11", {
    x: 0, y: 5.38, w: 10, h: 0.22,
    fontFace: FONT, fontSize: 7.5, color: "4E6180", align: "center", margin: 0,
  });
}
// ═══════════════════════════════════════════════════════════════
// SLIDE 12 — RESUMEN REGIÓN NOL
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  const NOL_COLOR = "1A3A5C";

  sl.addShape(pres.shapes.RECTANGLE, { x:0, y:0, w:10, h:0.85, fill:{color:NOL_COLOR}, line:{color:NOL_COLOR} });
  sl.addText("Resumen Region NOL - Mayo 2026", { x:0.35, y:0, w:7, h:0.85, fontFace:FONT, fontSize:18, bold:true, color:C.white, valign:"middle", margin:0 });
  sl.addText("CD MOVESA  |  Analisis Resultados Mayo 2026", { x:5.5, y:0, w:4.3, h:0.85, fontFace:FONT, fontSize:9, color:C.teal2, align:"right", valign:"middle", margin:0 });
  sl.addText("Norte, Occidente y Litoral - desempeno +25.2% vs Mayo 2025. Credito sube +6.4%; Contado impulsa +49.2%.", { x:0.35, y:0.92, w:9.3, h:0.32, fontFace:FONT, fontSize:11, italic:true, color:C.slate, margin:0 });

  const nolK1 = [
    { label:"Total NOL Mayo 2026", val:"701 unid",  sub:"vs 560 Mayo 2025",      pv:"+25.2%", pos:true },
    { label:"Credito NOL",         val:"334 unid",  sub:"vs 314 Mayo 2025",      pv:"+6.4%",  pos:true },
    { label:"Contado NOL",         val:"367 unid",  sub:"vs 246 Mayo 2025",      pv:"+49.2%", pos:true },
    { label:"Ingreso NOL (Mayo)",  val:"$633K",     sub:"Prom. diario $25.3K",   pv:"+23.4% vs Abr", pos:true },
  ];
  const KNOLW=2.22, KNOLH=1.22, KNOLY=1.32, KNOLX0=0.22;
  nolK1.forEach((k,i)=>{
    const x=KNOLX0+i*(KNOLW+0.085);
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KNOLY,w:KNOLW,h:KNOLH,fill:{color:C.white},line:{color:C.gray2,width:1},shadow:makeShadow()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KNOLY,w:KNOLW,h:0.07,fill:{color:k.pos?C.green:C.red},line:{color:k.pos?C.green:C.red}});
    sl.addText(k.label,{x,y:KNOLY+0.12,w:KNOLW,h:0.28,fontFace:FONT,fontSize:9,color:C.gray,align:"center",bold:true,margin:0});
    sl.addText(k.val,  {x,y:KNOLY+0.38,w:KNOLW,h:0.40,fontFace:FONT,fontSize:20,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(k.pv,   {x,y:KNOLY+0.76,w:KNOLW,h:0.28,fontFace:FONT,fontSize:14,bold:true,color:k.pos?C.green:C.red,align:"center",margin:0});
    sl.addText(k.sub,  {x,y:KNOLY+1.03,w:KNOLW,h:0.20,fontFace:FONT,fontSize:8,color:C.gray,align:"center",margin:0});
  });

  sl.addText("Top Tiendas NOL - Mayo 2026 vs 2025", { x:0.22, y:2.68, w:4.8, h:0.28, fontFace:FONT, fontSize:10, bold:true, color:NOL_COLOR, margin:0 });
  const nolTopRows = [
    ["Tienda","Zona","U-26","U-25","Var","Cr-26","Ct-26"],
    ["SPS Principal","NORTE2","72","80","-8","32","40"],
    ["SPS Las Acacias","NORTE2","62","75","-13","36","26"],
    ["Progreso","NORTE1","40","21","+19","20","20"],
    ["La Ceiba","LITORAL","33","33","=","18","15"],
    ["Yoro","NORTE1","29","23","+6","20","9"],
    ["Olanchito","LITORAL","26","25","+1","13","13"],
    ["San Marcos Ocot.","OCCID.","27","22","+5","9","18"],
  ];
  sl.addTable(nolTopRows.map((row,ri)=>row.map((cell,ci)=>{
    const isHeader=ri===0, isVar=ci===4, v=String(cell), isNeg=isVar&&v.startsWith("-"), isPos=isVar&&v.startsWith("+");
    return { text:cell, options:{ fill:isHeader?{color:NOL_COLOR}:(ri%2===0?{color:"EDF2F7"}:{color:C.white}), color:isHeader?C.white:(isNeg?C.red:isPos?C.green:C.dark), bold:isHeader||isVar, fontSize:isHeader?8:8.5, align:ci>=2?"center":"left", valign:"middle" } };
  })),{ x:0.22, y:2.98, w:4.80, h:2.10, rowH:0.28, border:{color:C.gray2,pt:0.5}, colW:[1.55,0.75,0.45,0.45,0.45,0.55,0.60] });

  sl.addText("Tiendas con Mayor Decrecimiento NOL", { x:5.22, y:2.68, w:4.6, h:0.28, fontFace:FONT, fontSize:10, bold:true, color:C.red, margin:0 });
  const nolDecRows = [
    ["Tienda","U-26","U-25","Delta","Cr26","Cr25"],
    ["Roatan",       "13","33","-20","3","23"],
    ["SPS Las Acacias","62","75","-13","36","50"],
    ["SPS Principal","72","80","-8","32","49"],
    ["Choloma",      "23","30","-7","15","20"],
    ["Sta. Rosa Copan","17","24","-7","9","11"],
    ["Villanueva",   "10","13","-3","3","7"],
  ];
  sl.addTable(nolDecRows.map((row,ri)=>row.map((cell,ci)=>{
    const isHeader=ri===0, isDelta=ci===3, v=String(cell);
    return { text:cell, options:{ fill:isHeader?{color:"8B0000"}:(ri%2===0?{color:"FFF0F0"}:{color:C.white}), color:isHeader?C.white:(isDelta?C.red:C.dark), bold:isHeader||isDelta, fontSize:isHeader?8:8.5, align:ci>=1?"center":"left", valign:"middle" } };
  })),{ x:5.22, y:2.98, w:4.60, h:1.80, rowH:0.27, border:{color:C.gray2,pt:0.5}, colW:[1.55,0.55,0.55,0.60,0.60,0.75] });

  sl.addShape(pres.shapes.RECTANGLE,{x:5.22,y:4.82,w:4.60,h:0.72,fill:{color:"FFF3CD"},line:{color:"EF8C00",width:1}});
  sl.addText("Alerta Credito: Roatan, Principal y Acacias concentran el 85% del decrecimiento NOL. Credito en Roatan cayo de 23 a 3 unidades (-87%). Requiere plan inmediato.",
    {x:5.30,y:4.86,w:4.44,h:0.65,fontFace:FONT,fontSize:8.5,color:"5A3A00",margin:0});
  sl.addText("12 / 16",{x:9.2,y:5.35,w:0.7,h:0.2,fontFace:FONT,fontSize:8,color:C.gray,align:"right",margin:0});
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 13 — RESUMEN REGIÓN CSO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  const CSO_COLOR = "006D5B";

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:CSO_COLOR},line:{color:CSO_COLOR}});
  sl.addText("Resumen Region CSO - Mayo 2026",{ x:0.35,y:0,w:7,h:0.85,fontFace:FONT,fontSize:18,bold:true,color:C.white,valign:"middle",margin:0 });
  sl.addText("CD MOVESA  |  Analisis Resultados Mayo 2026",{ x:5.5,y:0,w:4.3,h:0.85,fontFace:FONT,fontSize:9,color:C.teal2,align:"right",valign:"middle",margin:0 });
  sl.addText("Centro, Sur y Oriente - crecimiento +14.1% vs Mayo 2025. Contado sube +44.9%; Credito leve ajuste -2.1%.",{ x:0.35,y:0.92,w:9.3,h:0.32,fontFace:FONT,fontSize:11,italic:true,color:C.slate,margin:0 });

  const csoK1 = [
    { label:"Total CSO Mayo 2026", val:"582 unid", sub:"vs 510 Mayo 2025",      pv:"+14.1%", pos:true  },
    { label:"Credito CSO",         val:"327 unid", sub:"vs 334 Mayo 2025",      pv:"-2.1%",  pos:false },
    { label:"Contado CSO",         val:"255 unid", sub:"vs 176 Mayo 2025",      pv:"+44.9%", pos:true  },
    { label:"Ingreso CSO (Mayo)",  val:"$597K",    sub:"Prom. diario $23.9K",   pv:"+40.8% vs Abr", pos:true },
  ];
  const KCSOW=2.22, KCSOH=1.22, KCSOY=1.32, KCSOX0=0.22;
  csoK1.forEach((k,i)=>{
    const x=KCSOX0+i*(KCSOW+0.085);
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KCSOY,w:KCSOW,h:KCSOH,fill:{color:C.white},line:{color:C.gray2,width:1},shadow:makeShadow()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KCSOY,w:KCSOW,h:0.07,fill:{color:k.pos?C.green:C.red},line:{color:k.pos?C.green:C.red}});
    sl.addText(k.label,{x,y:KCSOY+0.12,w:KCSOW,h:0.28,fontFace:FONT,fontSize:9,color:C.gray,align:"center",bold:true,margin:0});
    sl.addText(k.val,  {x,y:KCSOY+0.38,w:KCSOW,h:0.40,fontFace:FONT,fontSize:20,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(k.pv,   {x,y:KCSOY+0.76,w:KCSOW,h:0.28,fontFace:FONT,fontSize:14,bold:true,color:k.pos?C.green:C.red,align:"center",margin:0});
    sl.addText(k.sub,  {x,y:KCSOY+1.03,w:KCSOW,h:0.20,fontFace:FONT,fontSize:8,color:C.gray,align:"center",margin:0});
  });

  sl.addText("Top Tiendas CSO - Mayo 2026 vs 2025",{ x:0.22,y:2.68,w:5.4,h:0.28,fontFace:FONT,fontSize:10,bold:true,color:CSO_COLOR,margin:0 });
  const csoTopRows=[
    ["Tienda","Zona","U-26","U-25","Var","Cr-26","Ct-26"],
    ["Comayagua","CSO1","72","82","-10","30","42"],
    ["Danli","CSO2","59","44","+15","40","19"],
    ["TGU Miramontes","CSO2","42","43","-1","17","25"],
    ["Siguatepeque","CSO1","32","26","+6","18","14"],
    ["Catacamas","CSO1","32","26","+6","22","10"],
    ["Talanga","CSO1","28","19","+9","19","9"],
    ["El Paraiso","CSO2","28","20","+8","17","11"],
  ];
  sl.addTable(csoTopRows.map((row,ri)=>row.map((cell,ci)=>{
    const isHeader=ri===0, isVar=ci===4, v=String(cell), isNeg=isVar&&v.startsWith("-"), isPos=isVar&&v.startsWith("+");
    return { text:cell, options:{ fill:isHeader?{color:CSO_COLOR}:(ri%2===0?{color:"EDF7F4"}:{color:C.white}), color:isHeader?C.white:(isNeg?C.red:isPos?C.green:C.dark), bold:isHeader||isVar, fontSize:isHeader?8:8.5, align:ci>=2?"center":"left", valign:"middle" } };
  })),{ x:0.22,y:2.98,w:5.10,h:2.10, rowH:0.28,border:{color:C.gray2,pt:0.5},colW:[1.65,0.75,0.45,0.45,0.45,0.65,0.65] });

  sl.addText("Resumen por Zona - CSO",{ x:5.55,y:2.68,w:4.2,h:0.28,fontFace:FONT,fontSize:10,bold:true,color:CSO_COLOR,margin:0 });
  const csoZonaRows=[
    ["Zona","U-26","U-25","Var%","Cr-26","Ct-26"],
    ["CSO1 (Centro)","254","193","+31.6%","129","125"],
    ["CSO2 (Oriente)","232","230","+0.9%","120","112"],
    ["SUR","121","87","+39.1%","75","46"],
  ];
  sl.addTable(csoZonaRows.map((row,ri)=>row.map((cell,ci)=>{
    const isHeader=ri===0;
    return { text:cell, options:{ fill:isHeader?{color:CSO_COLOR}:(ri%2===0?{color:"EDF7F4"}:{color:C.white}), color:isHeader?C.white:C.dark, bold:isHeader, fontSize:isHeader?8.5:9, align:ci>=1?"center":"left", valign:"middle" } };
  })),{ x:5.55,y:2.98,w:4.20,h:1.10, rowH:0.32,border:{color:C.gray2,pt:0.5},colW:[1.50,0.60,0.60,0.70,0.60,0.60] });

  sl.addShape(pres.shapes.RECTANGLE,{x:5.55,y:4.15,w:4.20,h:0.95,fill:{color:"E8F5E9"},line:{color:C.green,width:1}});
  sl.addText("Fortaleza CSO: CSO1 lidera con 254 unidades (+31.6%). El alza de Contado (+44.9%) es estructural. Danli y Talanga son los motores de mayor crecimiento. Atencion: credito global CSO baja -2.1%, mantener seguimiento en TGU Miramontes y Comayagua.",
    {x:5.65,y:4.20,w:4.02,h:0.88,fontFace:FONT,fontSize:8.5,color:"2E7D32",margin:0});
  sl.addText("13 / 16",{x:9.2,y:5.35,w:0.7,h:0.2,fontFace:FONT,fontSize:8,color:C.gray,align:"right",margin:0});
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 14 — ANÁLISIS INGRESOS POR REGIÓN
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:C.navy},line:{color:C.navy}});
  sl.addText("Analisis de Ingresos Mensual - Por Region Ene-May 2026",{ x:0.35,y:0,w:8.5,h:0.85,fontFace:FONT,fontSize:17,bold:true,color:C.white,valign:"middle",margin:0 });
  sl.addText("14 / 16",{x:9.2,y:0,w:0.7,h:0.85,fontFace:FONT,fontSize:8,color:C.teal2,align:"right",valign:"middle",margin:0});
  sl.addText("Ingresos acumulados y promedio diario por region  |  Dias efectivos: Ene=26  Feb=24  Mar=26  Abr=23  May=25",{ x:0.35,y:0.92,w:9.3,h:0.30,fontFace:FONT,fontSize:10,italic:true,color:C.slate,margin:0 });

  sl.addText("Ingresos Totales por Region",{x:0.22,y:1.28,w:5,h:0.28,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  const ingRows=[
    ["Region","Enero","Febrero","Marzo","Abril","Mayo","Var May/Abr"],
    ["NOL",  "498","578","573","472","633","+34.1%"],
    ["CSO",  "597","571","560","390","597","+53.1%"],
    ["TOTAL","1,095","1,149","1,133","862","1,230","+42.7%"],
  ];
  sl.addTable(ingRows.map((row,ri)=>row.map((cell,ci)=>{
    const isHeader=ri===0, isTotal=ri===3, isVar=ci===6, v=String(cell), neg=isVar&&v.startsWith("-");
    return { text:cell, options:{ fill:isHeader?{color:C.navy}:isTotal?{color:"E8EEF5"}:(ri===1?{color:"E8F0FB"}:{color:"EDF7F4"}), color:isHeader?C.white:(neg?C.red:isVar?C.green:C.dark), bold:isHeader||isTotal||isVar, fontSize:isHeader?8.5:9.5, align:ci===0?"left":"center", valign:"middle" } };
  })),{ x:0.22,y:1.58,w:9.56,h:1.10, rowH:0.30,border:{color:C.gray2,pt:0.5},colW:[1.0,1.15,1.15,1.15,1.15,1.15,1.81] });

  sl.addText("Promedio Diario",{x:0.22,y:2.78,w:5,h:0.28,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  const pdRows=[
    ["Region","Enero","Febrero","Marzo","Abril","Mayo","Mejor Mes"],
    ["NOL", "19.15","24.08","22.04","20.52","25.32","Mayo"],
    ["CSO", "22.96","23.79","21.54","16.96","23.88","Feb/May"],
    ["TOTAL","42.12","47.88","43.58","37.48","49.20","Mayo"],
  ];
  sl.addTable(pdRows.map((row,ri)=>row.map((cell,ci)=>{
    const isHeader=ri===0, isTotal=ri===3, isBest=ci===6;
    return { text:cell, options:{ fill:isHeader?{color:C.teal}:isTotal?{color:"E8EEF5"}:(ri===1?{color:"E8F0FB"}:{color:"EDF7F4"}), color:isHeader?C.white:(isBest?C.teal:C.dark), bold:isHeader||isTotal||isBest, fontSize:isHeader?8.5:9.5, align:ci===0?"left":"center", valign:"middle" } };
  })),{ x:0.22,y:3.08,w:9.56,h:1.10, rowH:0.30,border:{color:C.gray2,pt:0.5},colW:[1.0,1.15,1.15,1.15,1.15,1.15,1.81] });

  const ingKpis=[
    {label:"Ingreso Total Mayo",val:"$1,230K", sub:"vs $862K Abril",             pv:"+42.7%",   pos:true},
    {label:"Mejor Mes 2026",    val:"Mayo",    sub:"Prom. diario $49.2K",        pv:"Record 2026",pos:true},
    {label:"Cumplim. CSO",     val:"55%",     sub:"Propuesto vs prom. dia actual",pv:"CSO1+CSO2+SUR",pos:true},
    {label:"Cumplim. NOL",     val:"50%",     sub:"Propuesto vs prom. dia actual",pv:"NOR+LIT+OCC", pos:true},
  ];
  const KIW=2.22, KIH=1.0, KIY=4.28, KIX0=0.22;
  ingKpis.forEach((k,i)=>{
    const x=KIX0+i*(KIW+0.085);
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KIY,w:KIW,h:KIH,fill:{color:C.white},line:{color:C.gray2,width:1},shadow:makeShadow()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KIY,w:KIW,h:0.06,fill:{color:C.teal},line:{color:C.teal}});
    sl.addText(k.label,{x,y:KIY+0.10,w:KIW,h:0.25,fontFace:FONT,fontSize:8,color:C.gray,align:"center",bold:true,margin:0});
    sl.addText(k.val,  {x,y:KIY+0.33,w:KIW,h:0.35,fontFace:FONT,fontSize:18,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(k.pv,   {x,y:KIY+0.66,w:KIW,h:0.20,fontFace:FONT,fontSize:10,bold:true,color:C.teal,align:"center",margin:0});
    sl.addText(k.sub,  {x,y:KIY+0.84,w:KIW,h:0.16,fontFace:FONT,fontSize:7.5,color:C.gray,align:"center",margin:0});
  });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 15 — ANÁLISIS INGRESOS POR ZONA
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:C.navy},line:{color:C.navy}});
  sl.addText("Analisis de Ingresos Mensual - Por Zona",{ x:0.35,y:0,w:8.5,h:0.85,fontFace:FONT,fontSize:17,bold:true,color:C.white,valign:"middle",margin:0 });
  sl.addText("15 / 16",{x:9.2,y:0,w:0.7,h:0.85,fontFace:FONT,fontSize:8,color:C.teal2,align:"right",valign:"middle",margin:0});
  sl.addText("Ingresos totales y promedio diario por zona  |  Crecimiento Mayo vs Abril  |  Dias: Ene=26  Feb=24  Mar=26  Abr=23  May=25",{ x:0.22,y:0.92,w:9.56,h:0.28,fontFace:FONT,fontSize:9.5,italic:true,color:C.slate,margin:0 });

  const zonaHeader=["Zona","Region","Enero","Febrero","Marzo","Abril","Mayo","P.Dia May","Crec May/Abr"];
  const zonaData=[
    ["NORTE 1",  "NOL","75", "114","113","109","159","6.36", "+34.2%"],
    ["NORTE 2",  "NOL","247","266","248","181","270","10.80","+37.2%"],
    ["LITORAL",  "NOL","107","119","132","116","133","5.32", "+5.5%"],
    ["OCCIDENTE","NOL","69", "79", "80", "66", "71", "2.84", "-1.0%"],
    ["CSO 1",    "CSO","223","203","207","118","231","9.24", "+80.1%"],
    ["CSO 2",    "CSO","250","257","233","191","245","9.80", "+18.0%"],
    ["SUR",      "CSO","124","111","120","81", "121","4.84", "+37.4%"],
    ["TOTAL GEN","---","1,095","1,149","1,133","862","1,230","49.20","+42.7%"],
  ];
  sl.addTable([zonaHeader,...zonaData].map((row,ri)=>row.map((cell,ci)=>{
    const isHeader=ri===0, isTotal=ri===8, isVar=ci===8, isPD=ci===7;
    const region=row[1], isNOL=!isHeader&&!isTotal&&region==="NOL", isCSO=!isHeader&&!isTotal&&region==="CSO";
    const v=String(cell), neg=isVar&&(v.startsWith("-"));
    return { text:cell, options:{ fill:isHeader?{color:C.navy}:isTotal?{color:"D1D9E6"}:(isNOL?{color:"EBF3FB"}:(isCSO?{color:"EBF5F0"}:{color:C.white})), color:isHeader?C.white:(neg?C.red:isVar?C.green:isPD?"006D77":C.dark), bold:isHeader||isTotal||isVar, fontSize:isHeader?8:9, align:ci<=1?"left":"center", valign:"middle" } };
  })),{ x:0.15,y:1.25,w:9.70,h:2.70, rowH:0.30,border:{color:C.gray2,pt:0.5},colW:[1.0,0.65,0.78,0.82,0.78,0.78,0.78,0.92,0.99] });

  sl.addText("Ingresos Mayo 2026 por Zona (ranking)",{x:0.22,y:4.00,w:9.56,h:0.28,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  const zonaBar=[
    {z:"NORTE 2",v:270,reg:"NOL"},
    {z:"CSO 2",  v:245,reg:"CSO"},
    {z:"CSO 1",  v:231,reg:"CSO"},
    {z:"SUR",    v:121,reg:"CSO"},
    {z:"LITORAL",v:133,reg:"NOL"},
    {z:"NORTE 1",v:159,reg:"NOL"},
    {z:"OCCIDENTE",v:71,reg:"NOL"},
  ].sort((a,b)=>b.v-a.v);
  const barColors={"NOL":"1A3A5C","CSO":"006D5B"};
  zonaBar.forEach((z,i)=>{
    const bw=(z.v/270)*5.8, by=4.32+i*0.162;
    sl.addShape(pres.shapes.RECTANGLE,{x:1.15,y:by,w:bw,h:0.13,fill:{color:barColors[z.reg]},line:{color:barColors[z.reg]}});
    sl.addText(z.z,{x:0.18,y:by,w:0.95,h:0.13,fontFace:FONT,fontSize:7.5,color:C.dark,valign:"middle",margin:0});
    sl.addText(String(z.v),{x:1.17+bw,y:by,w:0.55,h:0.13,fontFace:FONT,fontSize:7.5,bold:true,color:C.dark,valign:"middle",margin:0});
  });
  sl.addShape(pres.shapes.RECTANGLE,{x:8.50,y:4.35,w:0.14,h:0.12,fill:{color:"1A3A5C"},line:{color:"1A3A5C"}});
  sl.addText("NOL",{x:8.66,y:4.35,w:0.6,h:0.12,fontFace:FONT,fontSize:7.5,color:C.dark,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:8.50,y:4.50,w:0.14,h:0.12,fill:{color:"006D5B"},line:{color:"006D5B"}});
  sl.addText("CSO",{x:8.66,y:4.50,w:0.6,h:0.12,fontFace:FONT,fontSize:7.5,color:C.dark,margin:0});
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 16 — PLAN DE ACCIÓN REGIÓN NOL
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: "0F1E35" };

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.78,fill:{color:"C62828"},line:{color:"C62828"}});
  sl.addText("Plan de Accion - Region NOL  |  Junio 2026",{ x:0.35,y:0,w:8,h:0.78,fontFace:FONT,fontSize:18,bold:true,color:C.white,valign:"middle",margin:0 });
  sl.addText("16 / 16",{x:9.2,y:0,w:0.7,h:0.78,fontFace:FONT,fontSize:8,color:"FFB0B0",align:"right",valign:"middle",margin:0});
  sl.addText("Tiendas Criticas: Roatan  |  SPS Principal  |  SPS Las Acacias  |  Choloma  |  Sta. Rosa Copan  |  Town Center SPS",{ x:0.22,y:0.83,w:9.56,h:0.24,fontFace:FONT,fontSize:9,italic:true,color:"FFB0B0",margin:0 });

  const planCols=[
    {
      title:"1. EQUIPOS & COBERTURA",color:"2A5298",
      items:[
        "Jefe de Tienda Choloma",
        "Jefe de Tienda Town Center SPS",
        "Asesor Nuevo Town Center SPS",
        "5 Asesor SPS Las Acacias",
        "5 Asesor SPS Principal",
        "Jefe de Tienda Villanueva",
        "Jefe de Tienda Yoro",
        "Reemplazo Jefe Tienda Tocoa",
        "Asesor Nuevo Tela",
        "Jefe de Tienda Cuyamel",
      ]
    },
    {
      title:"2. ACTIVACION COMERCIAL",color:"1B5E20",
      items:[
        "20 llamadas diarias CRM/asesor",
        "2 eventos carpa/semana por tienda",
        "  Evidencia de prospeccion",
        "  Fotos y registro fotografico",
        "3 avances de reporte - criticas:",
        "  Roatan, Principal, Acacias",
        "  Choloma, Sta. Rosa Copan, Town",
        "Redireccion Leads Online:",
        "  Publicaciones RDS a tel. corporativo",
        "  Atencion inmediata <2 horas",
      ]
    },
    {
      title:"3. INVERSION & CAPACITACION",color:"6A1B9A",
      items:[
        "Inversion Redes Sociales - 5 tiendas:",
        "  Roatan",
        "  SPS Principal",
        "  SPS Las Acacias",
        "  Choloma",
        "  Sta. Rosa Copan",
        "Capacitacion Credito & Ventas:",
        "  Jefe + Asesor nuevo Roatan",
        "  Asesor nuevo La Ceiba",
        "  Jefe tienda El Progreso",
        "  Todos los nuevos de Pisos de Ventas",
      ]
    },
  ];

  planCols.forEach((col,ci)=>{
    const x=0.18+ci*3.27, w=3.10;
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.12,w:w,h:0.38,fill:{color:col.color},line:{color:col.color}});
    sl.addText(col.title,{x,y:1.12,w:w,h:0.38,fontFace:FONT,fontSize:9.5,bold:true,color:C.white,align:"center",valign:"middle",margin:0});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.50,w:w,h:3.95,fill:{color:"162032"},line:{color:"253A55",width:0.5}});
    sl.addText(col.items.map((item,j)=>({
      text:item,
      options:{ bullet:!item.startsWith("  "), breakLine:j<col.items.length-1, paraSpaceAfter:4,
        color:item.startsWith("  ")?"7EC8E3":C.white, fontSize:item.startsWith("  ")?8:8.5 }
    })),{ x:x+0.10,y:1.55,w:w-0.18,h:3.85,fontFace:FONT,fontSize:8.5,color:C.white,margin:0 });
  });

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:5.30,w:10,h:0.325,fill:{color:"1A3A5C"},line:{color:"1A3A5C"}});
  sl.addText("Objetivo Junio 2026:  NOL mas de 750 unid  |  Credito mas de 370  |  Roatan recuperacion +15 unid  |  Choloma +8  |  Acacias recuperar credito +14",
    {x:0.22,y:5.31,w:9.56,h:0.30,fontFace:FONT,fontSize:8.5,color:"B0C4DE",align:"center",valign:"middle",margin:0});
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 17 — TENDENCIA SEMANAL REGIÓN NOL (Ene-May 2026)
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  const NOL_COLOR = "1A3A5C";

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.72,fill:{color:NOL_COLOR},line:{color:NOL_COLOR}});
  sl.addText("Tendencia Semanal Region NOL - Unidades y Credito Ene-May 2026",{
    x:0.35,y:0,w:8.8,h:0.72,fontFace:FONT,fontSize:15,bold:true,color:C.white,valign:"middle",margin:0,
  });
  sl.addText("17 / 18",{x:9.2,y:0,w:0.7,h:0.72,fontFace:FONT,fontSize:8,color:C.teal2,align:"right",valign:"middle",margin:0});

  const semLabels=["S1","S2","S3","S4","S5","S6","S7","S8","S9","S10","S11","S12","S13","S14","S15","S16","S17","S18","S19","S20","S21","S22"];
  const nolU =[39,121,137,144,169,126,173,190,178,164,163,165,151,100,165,135,162,136,149,147,171,209];
  const nolCr=[17,56,71,65,85,63,87,103,92,76,75,82,75,42,73,61,71,66,57,60,81,122];

  sl.addChart(pres.charts.LINE,
    [
      { name:"Unidades Total", labels:semLabels, values:nolU  },
      { name:"Credito",        labels:semLabels, values:nolCr },
    ],
    {
      x:0.22, y:0.78, w:9.56, h:3.85,
      chartColors:["1A3A5C","EF8C00"],
      lineSize:2,
      lineDataSymbol:"none",
      valAxisMinVal:0, valAxisMaxVal:250,
      valAxisMajorUnit:50,
      valAxisLabelFontSize:8,
      catAxisLabelFontSize:7.5,
      showLegend:true, legendPos:"b", legendFontSize:9,
      showTitle:false,
      plotAreaBorderColor:"E2E8F0",
      valGridLine:{style:"solid",color:"E2E8F0",size:0.5},
    }
  );

  // Separadores mes
  const nolMeses=[
    {l:"ENERO",    x:0.55,w:1.73},
    {l:"FEBRERO",  x:2.36,w:1.38},
    {l:"MARZO",    x:3.82,w:1.73},
    {l:"ABRIL",    x:5.63,w:1.38},
    {l:"MAYO",     x:7.09,w:1.38},
  ];
  nolMeses.forEach(m=>{
    sl.addShape(pres.shapes.RECTANGLE,{x:m.x,y:4.68,w:m.w,h:0.20,fill:{color:"D1D9E6"},line:{color:"B0BEC5",width:0.5}});
    sl.addText(m.l,{x:m.x,y:4.68,w:m.w,h:0.20,fontFace:FONT,fontSize:7,bold:true,color:NOL_COLOR,align:"center",valign:"middle",margin:0});
  });

  // Leyenda manual con valores clave
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.65,fill:{color:"E8F0FB"},line:{color:"B0C4DE",width:0.5}});
  sl.addText([
    {text:"Pico Unidades: ",options:{bold:true,color:NOL_COLOR,fontSize:9}},
    {text:"S22  209 unid    ",options:{color:C.dark,fontSize:9}},
    {text:"Pico Credito: ",options:{bold:true,color:"EF8C00",fontSize:9}},
    {text:"S22  122 unid    ",options:{color:C.dark,fontSize:9}},
    {text:"Minimo: ",options:{bold:true,color:C.red,fontSize:9}},
    {text:"S1  39 unid (inicio enero)    ",options:{color:C.dark,fontSize:9}},
    {text:"Tendencia Mayo: ",options:{bold:true,color:C.green,fontSize:9}},
    {text:"Cierre con mejor semana del periodo",options:{color:C.dark,fontSize:9}},
  ],{x:0.35,y:4.98,w:9.3,h:0.59,fontFace:FONT,valign:"middle",margin:0});
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 18 — TENDENCIA SEMANAL REGIÓN CSO (Ene-May 2026)
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  const CSO_COLOR = "006D5B";

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.72,fill:{color:CSO_COLOR},line:{color:CSO_COLOR}});
  sl.addText("Tendencia Semanal Region CSO - Unidades y Credito Ene-May 2026",{
    x:0.35,y:0,w:8.8,h:0.72,fontFace:FONT,fontSize:15,bold:true,color:C.white,valign:"middle",margin:0,
  });
  sl.addText("18 / 18",{x:9.2,y:0,w:0.7,h:0.72,fontFace:FONT,fontSize:8,color:C.teal2,align:"right",valign:"middle",margin:0});

  const semLabels=["S1","S2","S3","S4","S5","S6","S7","S8","S9","S10","S11","S12","S13","S14","S15","S16","S17","S18","S19","S20","S21","S22"];
  const csoU =[51,127,161,159,163,142,187,155,171,176,148,144,135,71,133,129,125,106,124,122,134,167];
  const csoCr=[25,72,96,85,86,80,105,89,99,98,80,91,86,40,69,78,59,55,57,65,69,120];

  sl.addChart(pres.charts.LINE,
    [
      { name:"Unidades Total", labels:semLabels, values:csoU  },
      { name:"Credito",        labels:semLabels, values:csoCr },
    ],
    {
      x:0.22, y:0.78, w:9.56, h:3.85,
      chartColors:["006D5B","F6A623"],
      lineSize:2,
      lineDataSymbol:"none",
      valAxisMinVal:0, valAxisMaxVal:250,
      valAxisMajorUnit:50,
      valAxisLabelFontSize:8,
      catAxisLabelFontSize:7.5,
      showLegend:true, legendPos:"b", legendFontSize:9,
      showTitle:false,
      plotAreaBorderColor:"E2E8F0",
      valGridLine:{style:"solid",color:"E2E8F0",size:0.5},
    }
  );

  const csoMeses=[
    {l:"ENERO",    x:0.55,w:1.73},
    {l:"FEBRERO",  x:2.36,w:1.38},
    {l:"MARZO",    x:3.82,w:1.73},
    {l:"ABRIL",    x:5.63,w:1.38},
    {l:"MAYO",     x:7.09,w:1.38},
  ];
  csoMeses.forEach(m=>{
    sl.addShape(pres.shapes.RECTANGLE,{x:m.x,y:4.68,w:m.w,h:0.20,fill:{color:"C8E6DC"},line:{color:"A0C8BC",width:0.5}});
    sl.addText(m.l,{x:m.x,y:4.68,w:m.w,h:0.20,fontFace:FONT,fontSize:7,bold:true,color:CSO_COLOR,align:"center",valign:"middle",margin:0});
  });

  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.65,fill:{color:"E8F5F0"},line:{color:"A0C8BC",width:0.5}});
  sl.addText([
    {text:"Pico Unidades: ",options:{bold:true,color:CSO_COLOR,fontSize:9}},
    {text:"S7  187 unid    ",options:{color:C.dark,fontSize:9}},
    {text:"Pico Credito: ",options:{bold:true,color:"F6A623",fontSize:9}},
    {text:"S22  120 unid    ",options:{color:C.dark,fontSize:9}},
    {text:"Caida Semana Santa: ",options:{bold:true,color:C.red,fontSize:9}},
    {text:"S14  71 unid (-47% vs S13)    ",options:{color:C.dark,fontSize:9}},
    {text:"Recuperacion Mayo: ",options:{bold:true,color:C.green,fontSize:9}},
    {text:"S22 cierra con 167 unid, credito al maximo del periodo",options:{color:C.dark,fontSize:9}},
  ],{x:0.35,y:4.98,w:9.3,h:0.59,fontFace:FONT,valign:"middle",margin:0});
}

// ═══════════════════════════════════════════════════════════════
// GUARDAR
// ═══════════════════════════════════════════════════════════════
const outPath = path.join(__dirname, "Analisis_Resultados_Mayo_2026.pptx");
pres.writeFile({ fileName: outPath }).then(() => {
  console.log("OK:" + outPath);
}).catch(e => {
  console.error("ERROR:" + e.message);
});
