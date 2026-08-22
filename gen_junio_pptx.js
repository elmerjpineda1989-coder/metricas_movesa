// =============================================================
// Análisis Resultados Junio 2026 — CD MOVESA
// Script PptxGenJS — datos reales del dashboard (junio_data_output.json)
// =============================================================
const pptxgen = require("pptxgenjs");
const path = require("path");

const pres = new pptxgen();
pres.layout = "LAYOUT_16x9";
pres.author = "Dirección Comercial CD MOVESA";
pres.title = "Análisis Resultados Junio 2026";

// ── PALETA ────────────────────────────────────────────────────
const C = {
  navy:"1A2B5E", teal:"006D77", teal2:"83C5BE", white:"FFFFFF",
  offWhite:"F4F7FB", gray:"64748B", gray2:"E2E8F0", dark:"1E293B",
  green:"00897B", red:"C62828", amber:"EF8C00", gold:"F6A623", slate:"334155",
};
const NOL_COLOR = "1A3A5C", CSO_COLOR = "006D5B";
const FONT = "Calibri";
const makeShadow = () => ({ type:"outer", blur:8, offset:2, angle:135, color:"000000", opacity:0.10 });

// ── HELPERS ───────────────────────────────────────────────────
function pct(a,b){ if(!b) return "N/A"; const v=((a-b)/b)*100; return (v>=0?"+":"−")+Math.abs(v).toFixed(1)+"%"; }
function fmt(n){ return Number(n).toLocaleString("en-US"); }
const NP = "N"; // page total helper
const TP = 23;  // total páginas
function pageNum(sl, n){ sl.addText(`${n} / ${TP}`, { x:9.2, y:5.35, w:0.7, h:0.2, fontFace:FONT, fontSize:8, color:C.gray, align:"right", margin:0 }); }
function header(sl, title, sub, barColor){
  barColor = barColor || C.navy;
  sl.addShape(pres.shapes.RECTANGLE, { x:0, y:0, w:10, h:0.85, fill:{color:barColor}, line:{color:barColor} });
  sl.addText(title, { x:0.4, y:0, w:7.4, h:0.85, fontFace:FONT, fontSize:18, bold:true, color:C.white, valign:"middle", margin:0 });
  sl.addText("CD MOVESA  |  Análisis Resultados Junio 2026", { x:5.6, y:0, w:4.2, h:0.85, fontFace:FONT, fontSize:9, color:C.teal2, align:"right", valign:"middle", margin:0 });
  if(sub){ sl.addText(sub, { x:0.4, y:0.92, w:9.3, h:0.32, fontFace:FONT, fontSize:11, italic:true, color:C.slate, margin:0 }); }
}
function kpiCard(sl, x, y, w, h, k){
  sl.addShape(pres.shapes.RECTANGLE, { x, y, w, h, fill:{color:C.white}, line:{color:C.gray2, width:1}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x, y, w, h:0.07, fill:{color:k.pos?C.green:C.red}, line:{color:k.pos?C.green:C.red} });
  sl.addText(k.label, { x, y:y+0.12, w, h:0.28, fontFace:FONT, fontSize:9, color:C.gray, align:"center", bold:true, margin:0 });
  sl.addText(k.val,   { x, y:y+0.38, w, h:0.45, fontFace:FONT, fontSize:21, bold:true, color:C.dark, align:"center", margin:0 });
  sl.addText(k.pv,    { x, y:y+0.80, w, h:0.28, fontFace:FONT, fontSize:16, bold:true, color:k.pos?C.green:C.red, align:"center", margin:0 });
  sl.addText(k.sub,   { x, y:y+1.07, w, h:0.20, fontFace:FONT, fontSize:8, color:C.gray, align:"center", margin:0 });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 1 — PORTADA
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.navy };
  sl.addShape(pres.shapes.RECTANGLE, { x:0, y:0, w:0.35, h:5.625, fill:{color:C.teal}, line:{color:C.teal, width:0} });
  sl.addText("CD MOVESA", { x:0.55, y:0.45, w:9, h:0.6, fontFace:FONT, fontSize:13, bold:true, color:C.teal2, charSpacing:5, margin:0 });
  sl.addText("Análisis de Resultados", { x:0.55, y:1.05, w:9, h:0.9, fontFace:FONT, fontSize:38, bold:true, color:C.white, margin:0 });
  sl.addText("Junio 2026", { x:0.55, y:1.90, w:9, h:0.85, fontFace:FONT, fontSize:46, bold:true, color:C.gold, margin:0 });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.55, y:2.82, w:5.5, h:0.03, fill:{color:C.teal2}, line:{color:C.teal2} });
  sl.addText("Comparativo Mayo vs Junio, Picos Semanales por Tipo de Venta y Plan Estratégico Julio 2026", { x:0.55, y:2.92, w:8.7, h:0.45, fontFace:FONT, fontSize:13, color:C.teal2, margin:0 });
  sl.addText([
    { text:"Alcance: ", options:{ bold:true, color:C.gray2 } },
    { text:"Comparativo Junio 2025 vs Junio 2026 y Mayo vs Junio 2026 — Total y Mismas Tiendas, Crédito y Contado,\nPicos Semanales, Regiones NOL/CSO, Mix de Producto, Contexto Promo SKG y 14° Mes, Plan y Tiendas Críticas.", options:{ color:"9FB3C8" } },
  ], { x:0.55, y:3.50, w:8.8, h:0.95, fontFace:FONT, fontSize:11, margin:0 });
  sl.addText("Junio 2026  ·  Documento Confidencial  ·  Dirección Comercial", { x:0.55, y:5.05, w:9, h:0.3, fontFace:FONT, fontSize:10, color:"9FB3C8", margin:0 });
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 2 — HALLAZGOS CLAVE JUNIO 2026 (vs Junio 2025)
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Hallazgos Clave de Junio 2026", "Junio sostiene el volumen de Mayo y dispara el valor: temporada del 14° mes eleva el ticket y el crédito en USD.");
  const KW=2.22, KH=1.25, KX0=0.22, KY=1.32;
  const row1=[
    { label:"Total CD Junio 2026", val:"1,288 unid", sub:"vs 1,130 en Junio 2025", pv:"+14.0%", pos:true },
    { label:"USD Total CD",        val:"$2,266,857", sub:"vs $1,690,354 · Jun 2025", pv:"+34.1%", pos:true },
    { label:"Contado Total CD",    val:"610 unid",   sub:"vs 411 en Junio 2025", pv:"+48.4%", pos:true },
    { label:"Crédito Total CD",    val:"678 unid",   sub:"vs 719 en Junio 2025", pv:"−5.7%",  pos:false },
  ];
  row1.forEach((k,i)=>kpiCard(sl, KX0+i*(KW+0.08), KY, KW, KH, k));
  const row2=[
    { label:"Mismas Tiendas (44)", val:"1,136 unid", sub:"vs 1,126 · Jun 2025", pv:"+0.9%",  pos:true },
    { label:"USD Crédito",         val:"$1,101,756", sub:"vs $1,047,856", pv:"+5.1%",  pos:true },
    { label:"Ticket Promedio",     val:"$1,760",     sub:"vs $1,496 · Jun 2025", pv:"+17.7%", pos:true },
    { label:"Tiendas Nuevas",      val:"8 tiendas",  sub:"152 unidades (11.8%)", pv:"+0.9%",  pos:true },
  ];
  const KY2=2.70;
  row2.forEach((k,i)=>kpiCard(sl, KX0+i*(KW+0.08), KY2, KW, KH, k));
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:4.08, w:9.56, h:1.25, fill:{color:"E8EEF5"}, line:{color:C.gray2} });
  sl.addText("Lectura ejecutiva", { x:0.35, y:4.12, w:3, h:0.28, fontFace:FONT, fontSize:10, bold:true, color:C.navy, margin:0 });
  const bullets=[
    "Junio 2026 crece +14.0% en unidades vs Junio 2025 y +34.1% en USD. El valor sube mucho más que el volumen: el ticket promedio salta a $1,760 (+17.7%).",
    "Efecto 14° mes (temporada doce): el aguinaldo de mitad de año eleva el poder de compra hacia modelos de mayor valor — el USD de crédito sube +5.1% pese a caer −5.7% en unidades de crédito.",
    "El CONTADO se consolida como motor: +48.4% en unidades y +81.3% en USD vs Junio 2025.",
    "Mismas Tiendas casi planas (+0.9%): el crecimiento sano viene de valor, no de volumen orgánico. El crédito en Mismas Tiendas cae −15.9% — presión sistémica que persiste.",
    "8 tiendas nuevas aportan 152 unidades (11.8% del total).",
  ];
  sl.addText(bullets.map((b,i)=>({ text:b, options:{ bullet:true, breakLine:i<bullets.length-1, paraSpaceAfter:2 } })), { x:0.35, y:4.42, w:9.3, h:0.85, fontFace:FONT, fontSize:8.5, color:C.slate, margin:0 });
  pageNum(sl,2);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 3 — COMPARATIVO MAYO vs JUNIO 2026 (MoM) ★ NUEVO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Comparativo Mayo vs Junio 2026", "Volumen prácticamente igual, pero Junio genera +13.6% en USD: el mes de mayor valor del año.", C.teal);
  const stats=[
    { label:"Unidades",     may:"1,284", jun:"1,288", pv:"+0.3%",  pos:true },
    { label:"USD Total",    may:"$1.996M", jun:"$2.267M", pv:"+13.6%", pos:true },
    { label:"Ticket Prom.", may:"$1,554", jun:"$1,760", pv:"+13.2%", pos:true },
  ];
  stats.forEach((s,i)=>{
    const x=0.22+i*3.22;
    sl.addShape(pres.shapes.RECTANGLE, { x, y:1.30, w:3.05, h:1.42, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
    sl.addShape(pres.shapes.RECTANGLE, { x, y:1.30, w:3.05, h:0.08, fill:{color:C.teal}, line:{color:C.teal} });
    sl.addText(s.label, { x, y:1.38, w:3.05, h:0.26, fontFace:FONT, fontSize:9, bold:true, color:C.gray, align:"center", margin:0 });
    sl.addText([{text:"May ",options:{color:C.gray,fontSize:11}},{text:s.may,options:{color:C.slate,bold:true,fontSize:15}},{text:"  →  ",options:{color:C.gray,fontSize:11}},{text:s.jun,options:{color:C.dark,bold:true,fontSize:17}}], { x, y:1.66, w:3.05, h:0.5, fontFace:FONT, align:"center", valign:"middle", margin:0 });
    sl.addText(s.pv, { x, y:2.18, w:3.05, h:0.4, fontFace:FONT, fontSize:17, bold:true, color:s.pos?C.green:C.red, align:"center", margin:0 });
  });
  // Chart crédito/contado unidades + USD May vs Jun
  sl.addChart(pres.charts.BAR, [
    { name:"Mayo 2026", labels:["Crédito u.","Contado u.","Créd USDk","Cont USDk"], values:[661,623,941,1055] },
    { name:"Junio 2026", labels:["Crédito u.","Contado u.","Créd USDk","Cont USDk"], values:[678,610,1102,1165] },
  ], {
    x:0.2, y:2.85, w:5.0, h:2.5, barDir:"col", barGrouping:"clustered",
    chartColors:[C.teal2, C.teal], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, catAxisLabelFontSize:8, valAxisLabelColor:C.gray, valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:true, legendPos:"b", legendFontSize:9,
    showTitle:true, title:"Unidades y USD (miles): Mayo vs Junio", titleFontSize:9, titleColor:C.navy,
  });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.35, y:2.85, w:4.45, h:2.5, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.35, y:2.85, w:0.07, h:2.5, fill:{color:C.teal}, line:{color:C.teal} });
  sl.addText("Qué cambió de Mayo a Junio", { x:5.55, y:2.92, w:4.1, h:0.3, fontFace:FONT, fontSize:11, bold:true, color:C.navy, margin:0 });
  sl.addText([
    { text:"Mismas unidades, más valor: el volumen es plano (+0.3%) pero el USD sube +13.6%. El comprador de Junio adquiere motos de mayor precio.\n\n", options:{} },
    { text:"El crédito revierte en USD: +17.1% en dólares aunque solo +2.6% en unidades — tickets de crédito más altos por el 14° mes.\n\n", options:{} },
    { text:"El contado cede levemente en unidades (−2.1%) tras el pico promocional de Mayo, pero conserva +10.5% en USD.\n\n", options:{} },
    { text:"Lectura: Mayo fue un mes de volumen impulsado por promoción; Junio es un mes de valor impulsado por estacionalidad (aguinaldo).", options:{ bold:true, color:C.navy } },
  ], { x:5.55, y:3.26, w:4.1, h:2.0, fontFace:FONT, fontSize:9, color:C.slate, margin:0 });
  pageNum(sl,3);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 4 — CRECIMIENTO POR ZONA (Jun26 vs Jun25 y vs May)
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Crecimiento por Zona — Junio 2026");
  const ZON=[
    { z:"CSO1", j:310, m:254, y:188 },
    { z:"NORTE2", j:272, m:261, y:236 },
    { z:"CSO2", j:187, m:232, y:234 },
    { z:"LITORAL", j:155, m:156, y:135 },
    { z:"NORTE1", j:128, m:129, y:114 },
    { z:"OCCIDENTE", j:120, m:131, y:110 },
    { z:"SUR", j:116, m:121, y:109 },
  ];
  sl.addChart(pres.charts.BAR, [
    { name:"Junio 2025", labels:ZON.map(z=>z.z), values:ZON.map(z=>z.y) },
    { name:"Mayo 2026",  labels:ZON.map(z=>z.z), values:ZON.map(z=>z.m) },
    { name:"Junio 2026", labels:ZON.map(z=>z.z), values:ZON.map(z=>z.j) },
  ], {
    x:0.2, y:1.05, w:5.7, h:4.15, barDir:"col", barGrouping:"clustered",
    chartColors:[C.gray2, C.teal2, C.teal], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, catAxisLabelFontSize:8, valAxisLabelColor:C.gray,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:true, legendPos:"b", legendFontSize:9,
    showTitle:true, title:"Unidades por zona", titleFontSize:10, titleColor:C.navy,
  });
  // Tabla
  const rows=[[
    {text:"Zona",options:{bold:true,color:C.white,fill:C.navy,fontSize:9}},
    {text:"Jun",options:{bold:true,color:C.white,fill:C.navy,fontSize:9,align:"center"}},
    {text:"vs May",options:{bold:true,color:C.white,fill:C.navy,fontSize:9,align:"center"}},
    {text:"vs Jun25",options:{bold:true,color:C.white,fill:C.navy,fontSize:9,align:"center"}},
  ]];
  ZON.forEach(z=>{
    const vm=pct(z.j,z.m), vy=pct(z.j,z.y);
    rows.push([
      {text:z.z,options:{fontSize:9,color:C.dark}},
      {text:String(z.j),options:{fontSize:9,align:"center",color:C.dark}},
      {text:vm,options:{fontSize:9,align:"center",color:vm.startsWith("+")?C.green:C.red,bold:true}},
      {text:vy,options:{fontSize:9,align:"center",color:vy.startsWith("+")?C.green:C.red,bold:true}},
    ]);
  });
  sl.addTable(rows, { x:6.05, y:1.15, w:3.75, colW:[1.35,0.7,0.85,0.85], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.32, valign:"middle" });
  sl.addShape(pres.shapes.RECTANGLE, { x:6.05, y:3.95, w:3.75, h:1.35, fill:{color:"E8EEF5"}, line:{color:C.gray2} });
  sl.addText("Conclusión", { x:6.18, y:3.99, w:3, h:0.26, fontFace:FONT, fontSize:10, bold:true, color:C.navy, margin:0 });
  sl.addText([
    { text:"CSO1 lidera: +64.9% vs Jun25 y +22% vs Mayo (Comayagua 96 u.).\n", options:{} },
    { text:"CSO2 es la zona de alerta: −20.1% YoY y −19.4% vs Mayo — Oriente pierde tracción tras el pico de Mayo.\n", options:{} },
    { text:"Occidente y Sur retroceden vs Mayo; el resto se mantiene.", options:{} },
  ], { x:6.18, y:4.26, w:3.5, h:1.0, fontFace:FONT, fontSize:8.5, color:C.slate, margin:0 });
  pageNum(sl,4);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 5 — RESUMEN REGIÓN NOL
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Resumen Región NOL — Junio 2026", "Norte, Occidente y Litoral: +20.0% vs Junio 2025. Contado impulsa +44.8%; crédito estable +2.3%.", NOL_COLOR);
  const cards=[
    { label:"Total NOL Junio", val:"714 unid", sub:"vs 595 · Jun 2025", pv:"+20.0%", pos:true },
    { label:"Crédito NOL",     val:"355 unid", sub:"vs 347 · Jun 2025", pv:"+2.3%",  pos:true },
    { label:"Contado NOL",     val:"359 unid", sub:"vs 248 · Jun 2025", pv:"+44.8%", pos:true },
    { label:"USD NOL (Junio)", val:"$1.27M",   sub:"mejor región del mes", pv:"+17.3%", pos:true },
  ];
  cards.forEach((k,i)=>kpiCard(sl, 0.22+i*2.40, 1.32, 2.28, 1.25, k));
  sl.addText("Top Tiendas NOL — Junio 2026", { x:0.3, y:2.72, w:5, h:0.3, fontFace:FONT, fontSize:11, bold:true, color:NOL_COLOR, margin:0 });
  const top=[
    ["Tienda","Zona","Jun","Cr","Ct","vsMay"],
    ["SPS Las Acacias","NORTE2","85","44","41","+23"],
    ["SPS Principal","NORTE2","72","41","31","="],
    ["La Ceiba","LITORAL","42","22","20","+9"],
    ["Progreso","NORTE1","37","16","21","−1"],
    ["Santa Cruz Yojoa","NORTE2","31","18","13","nueva"],
    ["Gracias","OCCIDENTE","30","11","19","+2"],
    ["Roatán","LITORAL","22","15","7","+9"],
  ];
  const trows=top.map((r,ri)=>r.map((c,ci)=>({ text:c, options:{ fontSize:8.5, bold:ri===0, color:ri===0?C.white:C.dark, fill:ri===0?NOL_COLOR:(ri%2?"FFFFFF":"EEF3F9"), align:ci===0?"left":"center" } })));
  sl.addTable(trows, { x:0.22, y:3.02, w:5.0, colW:[1.75,1.0,0.6,0.55,0.55,0.6], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.29, valign:"middle" });
  sl.addText("Tiendas Críticas NOL (caída YoY)", { x:5.45, y:2.72, w:4.3, h:0.3, fontFace:FONT, fontSize:11, bold:true, color:C.red, margin:0 });
  const dec=[
    ["Tienda","Jun26","Jun25","Dif","Cr26","Cr25"],
    ["Santa Rosa Copán","10","30","−20","6","13"],
    ["Villanueva","14","26","−12","8","14"],
    ["SPS Principal","72","81","−9","41","51"],
    ["SPS Las Acacias","85","93","−8","44","63"],
    ["Sabá","11","18","−7","6","14"],
    ["Progreso","37","42","−5","16","26"],
  ];
  const drows=dec.map((r,ri)=>r.map((c,ci)=>({ text:c, options:{ fontSize:8.5, bold:ri===0, color:ri===0?C.white:(ci===3&&ri>0?C.red:C.dark), fill:ri===0?C.red:(ri%2?"FFFFFF":"FBEEEE"), align:ci===0?"left":"center" } })));
  sl.addTable(drows, { x:5.45, y:3.02, w:4.33, colW:[1.63,0.6,0.6,0.55,0.5,0.45], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.29, valign:"middle" });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:4.95, w:9.56, h:0.62, fill:{color:"FBEEEE"}, line:{color:"E9C6C6"} });
  sl.addText([
    { text:"Alerta crédito: ", options:{ bold:true, color:C.red, fontSize:9 } },
    { text:"Acacias y Principal, líderes de volumen, erosionan colocación (Acacias −19 crédito YoY). Santa Rosa de Copán cae a un tercio (30→10). El plan de Julio debe recuperar crédito en NORTE2 y Occidente.", options:{ color:C.dark, fontSize:9 } },
  ], { x:0.35, y:4.99, w:9.3, h:0.54, fontFace:FONT, valign:"middle", margin:0 });
  pageNum(sl,5);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 6 — RESUMEN REGIÓN CSO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Resumen Región CSO — Junio 2026", "Centro, Sur y Oriente: +8.1% vs Junio 2025. Contado +55.9%; crédito baja −12.7%. CSO2 en alerta.", CSO_COLOR);
  const cards=[
    { label:"Total CSO Junio", val:"574 unid", sub:"vs 531 · Jun 2025", pv:"+8.1%",  pos:true },
    { label:"Crédito CSO",     val:"323 unid", sub:"vs 370 · Jun 2025", pv:"−12.7%", pos:false },
    { label:"Contado CSO",     val:"251 unid", sub:"vs 161 · Jun 2025", pv:"+55.9%", pos:true },
    { label:"USD CSO (Junio)", val:"$0.997M",  sub:"CSO1 lidera crecimiento", pv:"+9.2%", pos:true },
  ];
  cards.forEach((k,i)=>kpiCard(sl, 0.22+i*2.40, 1.32, 2.28, 1.25, k));
  sl.addText("Top Tiendas CSO — Junio 2026", { x:0.3, y:2.72, w:5, h:0.3, fontFace:FONT, fontSize:11, bold:true, color:CSO_COLOR, margin:0 });
  const top=[
    ["Tienda","Zona","Jun","Cr","Ct","vsMay"],
    ["Comayagua","CSO1","96","57","39","+24"],
    ["TGU Miramontes","CSO2","44","27","17","+2"],
    ["Danlí","CSO2","40","29","11","−19"],
    ["Siguatepeque","CSO1","36","17","19","+4"],
    ["Choluteca","SUR","34","16","18","−1"],
    ["Juticalpa","CSO1","31","18","13","+3"],
    ["Comayagua #2","CSO1","25","—","—","+8"],
  ];
  const trows=top.map((r,ri)=>r.map((c,ci)=>({ text:c, options:{ fontSize:8.5, bold:ri===0, color:ri===0?C.white:C.dark, fill:ri===0?CSO_COLOR:(ri%2?"FFFFFF":"EAF3F0"), align:ci===0?"left":"center" } })));
  sl.addTable(trows, { x:0.22, y:3.02, w:5.0, colW:[1.75,1.0,0.6,0.55,0.55,0.6], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.29, valign:"middle" });
  sl.addText("Tiendas Críticas CSO (caída YoY)", { x:5.45, y:2.72, w:4.3, h:0.3, fontFace:FONT, fontSize:11, bold:true, color:C.red, margin:0 });
  const dec=[
    ["Tienda","Jun26","Jun25","Dif","Cr26","Cr25"],
    ["Trojes","12","33","−21","8","30"],
    ["El Paraíso","16","31","−15","8","23"],
    ["TGU Santa Fe","18","32","−14","7","25"],
    ["El Triunfo Cho.","3","15","−12","2","12"],
    ["Suyapa","19","28","−9","10","16"],
    ["Metromall","9","16","−7","4","11"],
  ];
  const drows=dec.map((r,ri)=>r.map((c,ci)=>({ text:c, options:{ fontSize:8.5, bold:ri===0, color:ri===0?C.white:(ci===3&&ri>0?C.red:C.dark), fill:ri===0?C.red:(ri%2?"FFFFFF":"FBEEEE"), align:ci===0?"left":"center" } })));
  sl.addTable(drows, { x:5.45, y:3.02, w:4.33, colW:[1.63,0.6,0.6,0.55,0.5,0.45], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.29, valign:"middle" });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:4.95, w:9.56, h:0.62, fill:{color:"FBEEEE"}, line:{color:"E9C6C6"} });
  sl.addText([
    { text:"Alerta CSO2 (Oriente): ", options:{ bold:true, color:C.red, fontSize:9 } },
    { text:"Trojes, El Paraíso y TGU Santa Fe concentran la mayor caída de crédito del país. CSO2 pierde −20% YoY y −19% vs Mayo. Requiere plan de recuperación de crédito inmediato.", options:{ color:C.dark, fontSize:9 } },
  ], { x:0.35, y:4.99, w:9.3, h:0.54, fontFace:FONT, valign:"middle", margin:0 });
  pageNum(sl,6);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 7 — PICOS SEMANALES POR TIPO DE VENTA (May vs Jun) ★ NUEVO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Picos Semanales por Tipo de Venta", "Total CD por semana: el pico de Mayo (S22) fue de crédito por la promo SKG; el de Junio (S25) por el 14° mes.", C.teal);
  const labels=["S18","S19","S20","S21","S22","S23","S24","S25","S26","S27"];
  const cred=[30,114,125,150,242,125,144,176,163,70];
  const cont=[30,159,144,155,135,115,149,145,142,59];
  sl.addChart(pres.charts.BAR, [
    { name:"Crédito", labels, values:cred },
    { name:"Contado", labels, values:cont },
  ], {
    x:0.2, y:1.28, w:6.35, h:3.35, barDir:"col", barGrouping:"stacked",
    chartColors:[C.teal, C.gold], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, catAxisLabelFontSize:8, valAxisLabelColor:C.gray, valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:true, legendPos:"b", legendFontSize:9,
    showTitle:true, title:"Unidades por semana — Crédito + Contado", titleFontSize:10, titleColor:C.navy,
  });
  // Bandas mes
  sl.addText("MAYO 2026  (S18–S22)", { x:0.55, y:4.62, w:3.1, h:0.2, fontFace:FONT, fontSize:8, bold:true, color:C.teal, align:"center", margin:0 });
  sl.addText("JUNIO 2026  (S23–S27)", { x:3.7, y:4.62, w:2.65, h:0.2, fontFace:FONT, fontSize:8, bold:true, color:C.gold, align:"center", margin:0 });
  // Panel derecho
  sl.addShape(pres.shapes.RECTANGLE, { x:6.7, y:1.28, w:3.1, h:1.55, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:6.7, y:1.28, w:3.1, h:0.07, fill:{color:C.teal}, line:{color:C.teal} });
  sl.addText("Pico Mayo — S22 (25–30 May)", { x:6.82, y:1.36, w:2.9, h:0.24, fontFace:FONT, fontSize:9.5, bold:true, color:C.navy, margin:0 });
  sl.addText([
    {text:"377 unid",options:{bold:true,fontSize:15,color:C.dark}},
    {text:"  · récord del año\n",options:{fontSize:9,color:C.gray}},
    {text:"Crédito 242 (64%)",options:{bold:true,fontSize:10,color:C.teal}},
    {text:" · Contado 135\n",options:{fontSize:9,color:C.gray}},
    {text:"Impulso: Promo SKG 10% de prima",options:{italic:true,fontSize:8.5,color:C.slate}},
  ], { x:6.82, y:1.62, w:2.9, h:1.15, fontFace:FONT, margin:0 });
  sl.addShape(pres.shapes.RECTANGLE, { x:6.7, y:2.95, w:3.1, h:1.55, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:6.7, y:2.95, w:3.1, h:0.07, fill:{color:C.gold}, line:{color:C.gold} });
  sl.addText("Pico Junio — S25 (15–20 Jun)", { x:6.82, y:3.03, w:2.9, h:0.24, fontFace:FONT, fontSize:9.5, bold:true, color:C.navy, margin:0 });
  sl.addText([
    {text:"321 unid",options:{bold:true,fontSize:15,color:C.dark}},
    {text:"  · mejor semana de Junio\n",options:{fontSize:9,color:C.gray}},
    {text:"Crédito 176 (55%)",options:{bold:true,fontSize:10,color:C.gold}},
    {text:" · Contado 145\n",options:{fontSize:9,color:C.gray}},
    {text:"Impulso: pago del 14° mes (aguinaldo)",options:{italic:true,fontSize:8.5,color:C.slate}},
  ], { x:6.82, y:3.29, w:2.9, h:1.15, fontFace:FONT, margin:0 });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:4.9, w:9.56, h:0.67, fill:{color:"E8EEF5"}, line:{color:C.gray2} });
  sl.addText([
    { text:"Diferencia clave: ", options:{ bold:true, color:C.navy, fontSize:9 } },
    { text:"Mayo concentró su fuerza en UNA semana de crédito (S22, 64% crédito) por la promoción; al terminar la promo, S23 arrancó flojo (240). Junio distribuyó el volumen en tres semanas altas (S24–S26: 293/321/305) con mezcla más balanceada — crecimiento más sostenible impulsado por la temporada.", options:{ color:C.dark, fontSize:9 } },
  ], { x:0.35, y:4.94, w:9.3, h:0.59, fontFace:FONT, valign:"middle", margin:0 });
  pageNum(sl,7);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 8 — TENDENCIA SEMANAL NOL (Ene-Jun)
// ═══════════════════════════════════════════════════════════════
function weeklyRegionSlide(title, color, U, Cr, picoU, picoCr, minTxt, tendTxt, pg){
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.72,fill:{color:color},line:{color:color}});
  sl.addText(title,{ x:0.35,y:0,w:8.8,h:0.72,fontFace:FONT,fontSize:15,bold:true,color:C.white,valign:"middle",margin:0 });
  sl.addText(`${pg} / ${TP}`,{ x:9.2,y:0,w:0.7,h:0.72,fontFace:FONT,fontSize:8,color:C.teal2,align:"right",valign:"middle",margin:0 });
  const semLabels=["S1","S2","S3","S4","S5","S6","S7","S8","S9","S10","S11","S12","S13","S14","S15","S16","S17","S18","S19","S20","S21","S22","S23","S24","S25","S26","S27"];
  sl.addChart(pres.charts.LINE, [
    { name:"Unidades Total", labels:semLabels, values:U },
    { name:"Crédito", labels:semLabels, values:Cr },
  ], {
    x:0.22, y:0.78, w:9.56, h:3.85, chartColors:[color,C.amber], lineSize:2, lineDataSymbol:"none",
    valAxisMinVal:0, valAxisMaxVal:250, valAxisMajorUnit:50, valAxisLabelFontSize:8, catAxisLabelFontSize:7,
    showLegend:true, legendPos:"b", legendFontSize:9, showTitle:false,
    plotAreaBorderColor:"E2E8F0", valGridLine:{style:"solid",color:"E2E8F0",size:0.5},
  });
  const meses=[
    {l:"ENE",x:0.55,w:1.42},{l:"FEB",x:2.03,w:1.12},{l:"MAR",x:3.21,w:1.42},
    {l:"ABR",x:4.69,w:1.12},{l:"MAY",x:5.87,w:1.42},{l:"JUN",x:7.35,w:1.42},
  ];
  meses.forEach(m=>{
    sl.addShape(pres.shapes.RECTANGLE,{x:m.x,y:4.68,w:m.w,h:0.20,fill:{color:"D1D9E6"},line:{color:"B0BEC5",width:0.5}});
    sl.addText(m.l,{x:m.x,y:4.68,w:m.w,h:0.20,fontFace:FONT,fontSize:7,bold:true,color:color,align:"center",valign:"middle",margin:0});
  });
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.62,fill:{color:"E8F0FB"},line:{color:"B0C4DE",width:0.5}});
  sl.addText([
    {text:"Pico Unidades: ",options:{bold:true,color:color,fontSize:9}},
    {text:picoU+"    ",options:{color:C.dark,fontSize:9}},
    {text:"Pico Crédito: ",options:{bold:true,color:C.amber,fontSize:9}},
    {text:picoCr+"    ",options:{color:C.dark,fontSize:9}},
    {text:"Junio: ",options:{bold:true,color:C.green,fontSize:9}},
    {text:tendTxt,options:{color:C.dark,fontSize:9}},
  ],{x:0.35,y:4.99,w:9.3,h:0.54,fontFace:FONT,valign:"middle",margin:0});
  pageNum && pageNum;
}
// NOL Ene-Jun: sum region weekly per week (from data)
weeklyRegionSlide(
  "Tendencia Semanal Región NOL — Unidades y Crédito Ene-Jun 2026", NOL_COLOR,
  [39,121,137,144,169,126,173,190,178,164,163,165,151,100,165,135,162,25,149,147,171,210,121,167,185,160,81],
  [17,56,71,65,85,63,87,103,92,76,75,82,75,42,73,61,71,14,57,60,81,122,57,75,90,88,45],
  "S24/S8 (167–190)", "S22 122 unid (promo)", null,
  "3 semanas altas y sostenidas (S24–S26), sin caída post-promo", 8
);

// ═══════════════════════════════════════════════════════════════
// SLIDE 9 — TENDENCIA SEMANAL CSO (Ene-Jun)
// ═══════════════════════════════════════════════════════════════
weeklyRegionSlide(
  "Tendencia Semanal Región CSO — Unidades y Crédito Ene-Jun 2026", CSO_COLOR,
  [51,127,161,159,163,142,187,155,171,176,148,144,135,71,133,129,125,35,124,122,134,167,119,126,136,145,48],
  [25,72,96,85,86,80,105,89,99,98,80,91,86,40,69,78,59,16,57,65,69,120,68,69,86,75,25],
  "S7 187 unid", "S22 120 unid (promo)", null,
  "Recuperación moderada; crédito aún por debajo del pico de Mayo", 9
);

// ═══════════════════════════════════════════════════════════════
// SLIDE 10 — CONTADO Y CRÉDITO: EL MIX DE JUNIO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Contado y Crédito — El Mix de Junio", "Contado se consolida (+48% YoY); el crédito baja en unidades pero sube en valor por tickets del 14° mes.", C.teal);
  const stats=[
    { label:"Contado Total", val:"610", sub:"unidades", pct:"+48.4%", ctx:"vs 411 · Jun 2025", pos:true },
    { label:"USD Contado",   val:"$1.17M", sub:"generados", pct:"+81.3%", ctx:"vs $642K · Jun 2025", pos:true },
    { label:"USD Crédito",   val:"$1.10M", sub:"generados", pct:"+5.1%",  ctx:"crédito −5.7% en unid", pos:true },
  ];
  stats.forEach((s,i)=>{
    const x=0.22+i*3.22;
    sl.addShape(pres.shapes.RECTANGLE, { x, y:1.30, w:3.05, h:1.55, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
    sl.addShape(pres.shapes.RECTANGLE, { x, y:1.30, w:3.05, h:0.08, fill:{color:s.pos?C.green:C.red}, line:{color:s.pos?C.green:C.red} });
    sl.addText(s.label, { x, y:1.40, w:3.05, h:0.28, fontFace:FONT, fontSize:9, bold:true, color:C.gray, align:"center", margin:0 });
    sl.addText(s.val,   { x, y:1.65, w:3.05, h:0.52, fontFace:FONT, fontSize:30, bold:true, color:C.dark, align:"center", margin:0 });
    sl.addText(s.sub,   { x, y:2.15, w:3.05, h:0.20, fontFace:FONT, fontSize:10, color:C.gray, align:"center", margin:0 });
    sl.addText(s.pct,   { x, y:2.37, w:3.05, h:0.28, fontFace:FONT, fontSize:16, bold:true, color:s.pos?C.green:C.red, align:"center", margin:0 });
    sl.addText(s.ctx,   { x, y:2.64, w:3.05, h:0.18, fontFace:FONT, fontSize:8, color:C.gray, align:"center", margin:0 });
  });
  sl.addChart(pres.charts.BAR, [
    { name:"Junio 2025", labels:["Contado","Crédito"], values:[411,719] },
    { name:"Junio 2026", labels:["Contado","Crédito"], values:[610,678] },
  ], {
    x:0.2, y:2.95, w:4.5, h:2.4, barDir:"col", barGrouping:"clustered",
    chartColors:[C.teal2, C.teal], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, valAxisLabelColor:C.gray,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:true, legendPos:"b", legendFontSize:9, showValue:true, dataLabelFontSize:10, dataLabelColor:C.dark,
    showTitle:true, title:"Unidades: Contado vs Crédito (YoY)", titleFontSize:10, titleColor:C.navy,
  });
  sl.addShape(pres.shapes.RECTANGLE, { x:4.9, y:2.95, w:4.9, h:2.4, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:4.9, y:2.95, w:0.07, h:2.4, fill:{color:C.teal}, line:{color:C.teal} });
  sl.addText("¿Por qué es relevante?", { x:5.1, y:3.02, w:4.5, h:0.30, fontFace:FONT, fontSize:11, bold:true, color:C.navy, margin:0 });
  sl.addText([
    { text:"El contado ya no es un pico, es tendencia: 4° mes consecutivo por encima de 2025. El perfil de riesgo del portafolio mejora.\n\n", options:{} },
    { text:"El crédito cae en unidades (−5.7%) pero crece en USD (+5.1%): en Junio se colocan menos operaciones pero de mayor monto — efecto directo del 14° mes.\n\n", options:{} },
    { text:"Riesgo: la caída de unidades de crédito en Mismas Tiendas (−15.9%) sigue siendo el punto débil estructural. El valor del 14° mes maquilla, pero no resuelve, la baja colocación.", options:{ bold:true, color:C.navy } },
  ], { x:5.1, y:3.36, w:4.6, h:1.95, fontFace:FONT, fontSize:9, color:C.slate, margin:0 });
  pageNum(sl,10);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 11 — CRÉDITO BAJO PRESIÓN + CONTEXTO PROMO SKG
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Crédito: Presión en Tiendas Maduras", "Mismas Tiendas: crédito −15.9% YoY. La promo SKG de Mayo probó que la prima mueve la colocación.");
  const cards=[
    { label:"Crédito Mismas Tds.", val:"603 unid", sub:"vs 717 · Jun 2025", pv:"−15.9%", pos:false },
    { label:"Crédito Total CD",    val:"678 unid", sub:"vs 719 · Jun 2025", pv:"−5.7%",  pos:false },
    { label:"USD Crédito",         val:"$1.10M",   sub:"+5.1% (ticket 14° mes)", pv:"+5.1%", pos:true },
  ];
  cards.forEach((k,i)=>kpiCard(sl, 0.22+i*2.45, 1.32, 2.33, 1.2, k));
  sl.addShape(pres.shapes.RECTANGLE, { x:7.55, y:1.32, w:2.23, h:1.2, fill:{color:"FFF6E9"}, line:{color:C.gold} });
  sl.addText("ZONA MÁS CRÍTICA", { x:7.6, y:1.4, w:2.13, h:0.24, fontFace:FONT, fontSize:8.5, bold:true, color:C.amber, align:"center", margin:0 });
  sl.addText("CSO2 Oriente", { x:7.6, y:1.66, w:2.13, h:0.35, fontFace:FONT, fontSize:16, bold:true, color:C.red, align:"center", margin:0 });
  sl.addText("−12.7% crédito región\nTrojes, El Paraíso, Sta Fe", { x:7.6, y:2.02, w:2.13, h:0.45, fontFace:FONT, fontSize:8, color:C.slate, align:"center", margin:0 });
  // Contexto promo SKG box
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:2.68, w:4.75, h:2.62, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:2.68, w:4.75, h:0.4, fill:{color:C.teal}, line:{color:C.teal} });
  sl.addText("Contexto — Promo SKG «Semana del 10%»", { x:0.35, y:2.68, w:4.5, h:0.4, fontFace:FONT, fontSize:10.5, bold:true, color:C.white, valign:"middle", margin:0 });
  sl.addText([
    { text:"Vigencia: 26–30 Mayo 2026 (últimas 2 semanas del mes, semana ISO 22).\n", options:{} },
    { text:"Mecánica: solo 10% de prima sobre precio de lista para 12 modelos, perfiles formales e informales, crédito directo e intermediado (SKG Credit).\n", options:{} },
    { text:"Impacto: S22 fue el récord del año con 377 unidades; el crédito saltó a 242 (64% del total semanal) vs ~60–70 de crédito en semanas normales.\n", options:{} },
    { text:"Aprendizaje: la reducción de prima es la palanca más efectiva para reactivar colocación. CRX 200 multiplicó ×7 su promedio.", options:{ bold:true, color:C.navy } },
  ], { x:0.35, y:3.15, w:4.5, h:2.1, fontFace:FONT, fontSize:8.7, color:C.slate, margin:0 });
  // Chart crédito por zona (Junio 2026)
  sl.addChart(pres.charts.BAR, [
    { name:"Crédito Jun26", labels:["CSO1","NORTE2","CSO2","LITORAL","NORTE1","SUR","OCC"], values:[163,142,111,89,66,66,41] },
  ], {
    x:5.1, y:2.68, w:4.7, h:2.62, barDir:"col", barGrouping:"clustered",
    chartColors:[C.teal], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, catAxisLabelFontSize:8, valAxisLabelColor:C.gray,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:false, showValue:true, dataLabelFontSize:9, dataLabelColor:C.dark,
    showTitle:true, title:"Unidades de crédito por zona — Junio 2026", titleFontSize:10, titleColor:C.navy,
  });
  pageNum(sl,11);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 12 — TENDENCIA MENSUAL Ene-Jun 2026 vs 2025
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Tendencia Mensual Ene–Jun 2026 vs 2025");
  const meses=["Ene","Feb","Mar","Abr","May","Jun"];
  const t26=[1271,1322,1379,1069,1284,1288];
  const t25=[1126,1196,1284,1052,1130,1130];
  sl.addChart(pres.charts.LINE, [
    { name:"Total 2025", labels:meses, values:t25 },
    { name:"Total 2026", labels:meses, values:t26 },
  ], {
    x:0.2, y:1.05, w:5.0, h:4.2, chartColors:[C.gray, C.teal], lineSize:2.5, lineDataSymbol:"circle", lineDataSymbolSize:6,
    valAxisMinVal:900, valAxisMaxVal:1500, valAxisMajorUnit:100, valAxisLabelFontSize:8, catAxisLabelFontSize:9,
    showLegend:true, legendPos:"b", legendFontSize:9, showTitle:true, title:"Unidades totales por mes", titleFontSize:10, titleColor:C.navy,
    valGridLine:{style:"solid",color:"E2E8F0",size:0.5},
  });
  const cr=[658,718,729,518,661,678];
  const ct=[613,604,650,551,623,610];
  sl.addChart(pres.charts.BAR, [
    { name:"Crédito", labels:meses, values:cr },
    { name:"Contado", labels:meses, values:ct },
  ], {
    x:5.35, y:1.05, w:4.45, h:4.2, barDir:"col", barGrouping:"stacked",
    chartColors:[C.teal, C.gold], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, catAxisLabelFontSize:9, valAxisLabelColor:C.gray, valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:true, legendPos:"b", legendFontSize:9,
    showTitle:true, title:"Mix Crédito / Contado por mes", titleFontSize:10, titleColor:C.navy,
  });
  pageNum(sl,12);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 13 — MIX DE PRODUCTO: MARCAS Y MODELOS
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Mix de Producto — Marcas y Modelos Junio 2026");
  sl.addText("Top 10 Modelos Junio 2026", { x:0.3, y:1.0, w:5, h:0.3, fontFace:FONT, fontSize:11, bold:true, color:C.navy, margin:0 });
  const mod=[
    ["#","Modelo","Segmento","Uds"],
    ["1","CRX200","Sport","59"],
    ["2","ZIGO","Automática","52"],
    ["3","SX1","Todoterreno","51"],
    ["4","Terra180","Cuatrimoto","51"],
    ["5","HUNK125R","HERO","49"],
    ["6","300 PRO","Todoterreno","48"],
    ["7","Runga","Motocargo","48"],
    ["8","SX2","Todoterreno","45"],
    ["9","NITRO150S","Trabajo","44"],
    ["10","MG150-7S","Trabajo","43"],
  ];
  const mrows=mod.map((r,ri)=>r.map((c,ci)=>({ text:c, options:{ fontSize:9, bold:ri===0, color:ri===0?C.white:C.dark, fill:ri===0?C.navy:(ri%2?"FFFFFF":"EEF3F9"), align:ci===0||ci===3?"center":"left" } })));
  sl.addTable(mrows, { x:0.22, y:1.32, w:4.6, colW:[0.5,1.7,1.6,0.8], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.34, valign:"middle" });
  // Segmentos chart
  sl.addChart(pres.charts.BAR, [
    { name:"Junio 2025", labels:["Todoterr.","Cuatrim.","HERO","Sport","Automát.","CFMOTO2R","Trabajo","Motocargo"], values:[323,124,136,132,100,35,165,63] },
    { name:"Junio 2026", labels:["Todoterr.","Cuatrim.","HERO","Sport","Automát.","CFMOTO2R","Trabajo","Motocargo"], values:[260,183,163,147,119,113,109,101] },
  ], {
    x:5.0, y:1.05, w:4.8, h:3.05, barDir:"bar", barGrouping:"clustered",
    chartColors:[C.gray2, C.teal], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, catAxisLabelFontSize:8, valAxisLabelColor:C.gray, valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:true, legendPos:"b", legendFontSize:8,
    showTitle:true, title:"Unidades por segmento (YoY)", titleFontSize:10, titleColor:C.navy,
  });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.0, y:4.22, w:4.8, h:1.1, fill:{color:"E8EEF5"}, line:{color:C.gray2} });
  sl.addText("Análisis del Mix", { x:5.13, y:4.26, w:3, h:0.26, fontFace:FONT, fontSize:10, bold:true, color:C.navy, margin:0 });
  sl.addText([
    { text:"Ganadores: ", options:{ bold:true, color:C.green, fontSize:8.5 } },
    { text:"CFMOTO 2R +223%, Motocargo +60%, KTM +57%, Cuatrimoto +48%, HERO +20%.  ", options:{ color:C.slate, fontSize:8.5 } },
    { text:"Perdedores: ", options:{ bold:true, color:C.red, fontSize:8.5 } },
    { text:"Trabajo −34% y Todoterreno −20%, la base de volumen masivo, ceden terreno frente a segmentos premium y utilitarios.", options:{ color:C.slate, fontSize:8.5 } },
  ], { x:5.13, y:4.52, w:4.55, h:0.75, fontFace:FONT, margin:0 });
  pageNum(sl,13);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 14 — CONTEXTO: PROMO SKG (Mayo) vs 14° MES (Junio) ★ NUEVO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Contexto: Los Dos Motores del Bimestre", "Dos palancas distintas explican Mayo y Junio: una promocional (crédito) y una estacional (valor).", C.teal);
  // Mayo card
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:1.3, w:4.7, h:3.95, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:1.3, w:4.7, h:0.55, fill:{color:C.teal}, line:{color:C.teal} });
  sl.addText("MAYO — Promo SKG «Semana del 10%»", { x:0.35, y:1.3, w:4.45, h:0.55, fontFace:FONT, fontSize:11.5, bold:true, color:C.white, valign:"middle", margin:0 });
  sl.addText([
    { text:"Naturaleza: ", options:{bold:true} }, { text:"palanca promocional de crédito.\n\n", options:{} },
    { text:"Qué fue: ", options:{bold:true} }, { text:"10% de prima sobre lista para 12 modelos (26–30 May), formales e informales, crédito directo e intermediado.\n\n", options:{} },
    { text:"Efecto: ", options:{bold:true} }, { text:"pico artificial de crédito en la última semana (S22: 242 crédito, 64% del total). Concentrado, potente, pero de vida corta.\n\n", options:{} },
    { text:"Riesgo: ", options:{bold:true, color:C.red} }, { text:"adelanta demanda de crédito — S23 (1ª de Junio) arrancó flojo.", options:{} },
  ], { x:0.4, y:1.95, w:4.35, h:3.2, fontFace:FONT, fontSize:9, color:C.slate, margin:0 });
  // Junio card
  sl.addShape(pres.shapes.RECTANGLE, { x:5.08, y:1.3, w:4.7, h:3.95, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.08, y:1.3, w:4.7, h:0.55, fill:{color:C.gold}, line:{color:C.gold} });
  sl.addText("JUNIO — Temporada del 14° Mes", { x:5.21, y:1.3, w:4.45, h:0.55, fontFace:FONT, fontSize:11.5, bold:true, color:C.white, valign:"middle", margin:0 });
  sl.addText([
    { text:"Naturaleza: ", options:{bold:true} }, { text:"palanca estacional de valor.\n\n", options:{} },
    { text:"Qué es: ", options:{bold:true} }, { text:"el 14° mes (aguinaldo de mitad de año) se paga por ley en Honduras hacia mediados/fin de Junio, elevando el poder de compra.\n\n", options:{} },
    { text:"Efecto: ", options:{bold:true} }, { text:"ticket promedio +17.7% YoY ($1,760), USD +34.1%, y volumen sostenido en 3 semanas (S24–S26). Pico S25 (15–20 Jun) con mezcla balanceada.\n\n", options:{} },
    { text:"Oportunidad: ", options:{bold:true, color:C.green} }, { text:"combinar estacionalidad con una promo de prima para reactivar también unidades de crédito.", options:{} },
  ], { x:5.26, y:1.95, w:4.35, h:3.2, fontFace:FONT, fontSize:9, color:C.slate, margin:0 });
  pageNum(sl,14);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 15 — TIENDAS CRÍTICAS ★ NUEVO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Tiendas Críticas — Foco Julio 2026", "Prioridad por caída sostenida (Mayo→Junio y vs Junio 2025) y erosión de crédito.", C.red);
  sl.addText("Mayores caídas Mayo → Junio", { x:0.3, y:1.02, w:5, h:0.28, fontFace:FONT, fontSize:11, bold:true, color:C.red, margin:0 });
  const mom=[
    ["Tienda","Zona","May","Jun","Dif"],
    ["Danlí","CSO2","59","40","−19"],
    ["Trojes","CSO2","28","12","−16"],
    ["El Paraíso","CSO2","28","16","−12"],
    ["Monjarás","SUR","23","12","−11"],
    ["Omoa","NORTE2","29","18","−11"],
    ["La Entrada","OCCID.","24","13","−11"],
    ["Suyapa","CSO2","28","19","−9"],
    ["Sabá","LITORAL","20","11","−9"],
  ];
  const mrows=mom.map((r,ri)=>r.map((c,ci)=>({ text:c, options:{ fontSize:8.5, bold:ri===0, color:ri===0?C.white:(ci===4&&ri>0?C.red:C.dark), fill:ri===0?C.slate:(ri%2?"FFFFFF":"F1F3F6"), align:ci===0?"left":"center" } })));
  sl.addTable(mrows, { x:0.22, y:1.32, w:4.55, colW:[1.7,1.0,0.6,0.6,0.65], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.315, valign:"middle" });
  sl.addText("Mayores caídas vs Junio 2025", { x:5.25, y:1.02, w:5, h:0.28, fontFace:FONT, fontSize:11, bold:true, color:C.red, margin:0 });
  const yoy=[
    ["Tienda","Zona","J26","J25","Dif"],
    ["Trojes","CSO2","12","33","−21"],
    ["Santa Rosa Copán","OCC.","10","30","−20"],
    ["El Paraíso","CSO2","16","31","−15"],
    ["TGU Santa Fe","CSO2","18","32","−14"],
    ["El Triunfo","SUR","3","15","−12"],
    ["Villanueva","NORTE2","14","26","−12"],
    ["SPS Principal","NORTE2","72","81","−9"],
    ["Suyapa","CSO2","19","28","−9"],
  ];
  const yrows=yoy.map((r,ri)=>r.map((c,ci)=>({ text:c, options:{ fontSize:8.5, bold:ri===0, color:ri===0?C.white:(ci===4&&ri>0?C.red:C.dark), fill:ri===0?C.slate:(ri%2?"FFFFFF":"F1F3F6"), align:ci===0?"left":"center" } })));
  sl.addTable(yrows, { x:5.25, y:1.32, w:4.55, colW:[1.7,0.95,0.6,0.6,0.7], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.315, valign:"middle" });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:3.95, w:9.56, h:1.4, fill:{color:"FBEEEE"}, line:{color:"E9C6C6"} });
  sl.addText("Diagnóstico y prioridad", { x:0.35, y:3.99, w:4, h:0.26, fontFace:FONT, fontSize:10, bold:true, color:C.red, margin:0 });
  sl.addText([
    { text:"1. CSO2 Oriente es el foco #1: ", options:{ bold:true, color:C.navy } },
    { text:"Trojes, El Paraíso, TGU Santa Fe, Suyapa y Danlí concentran la mayor pérdida de unidades y de crédito, tanto vs Mayo como vs 2025.\n", options:{} },
    { text:"2. Erosión de crédito en NORTE2: ", options:{ bold:true, color:C.navy } },
    { text:"SPS Principal y Acacias, líderes de volumen, pierden colocación (Acacias 63→44 crédito YoY).\n", options:{} },
    { text:"3. Occidente y Sur puntuales: ", options:{ bold:true, color:C.navy } },
    { text:"Santa Rosa de Copán (30→10) y El Triunfo (15→3) son caídas severas que requieren intervención de equipo y prospección.", options:{} },
  ], { x:0.35, y:4.26, w:9.3, h:1.05, fontFace:FONT, fontSize:9, color:C.slate, margin:0 });
  pageNum(sl,15);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 16 — PLAN DE ACCIÓN JULIO 2026 ★ NUEVO
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Plan de Acción — Julio 2026", "Seguimiento del plan de Junio y ejes para Julio.", NOL_COLOR);
  // Seguimiento plan junio
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:1.28, w:9.56, h:1.05, fill:{color:"EAF3F0"}, line:{color:"BFE0D6"} });
  sl.addText("Seguimiento del Plan de Junio (metas fijadas en Mayo)", { x:0.35, y:1.31, w:9, h:0.26, fontFace:FONT, fontSize:10, bold:true, color:CSO_COLOR, margin:0 });
  sl.addText([
    { text:"✔ Roatán ", options:{bold:true,color:C.green} }, { text:"13→22 u. (crédito 3→15, gran recuperación).   ", options:{} },
    { text:"✔ Acacias ", options:{bold:true,color:C.green} }, { text:"62→85 u. (crédito 36→44).   ", options:{} },
    { text:"◐ Choloma ", options:{bold:true,color:C.amber} }, { text:"23→28 u. (meta +8, parcial).   ", options:{} },
    { text:"✖ NOL ", options:{bold:true,color:C.red} }, { text:"714 u. (meta ≥750) y crédito 355 (meta ≥370): no alcanzadas, aunque +20% YoY.", options:{} },
  ], { x:0.35, y:1.58, w:9.3, h:0.72, fontFace:FONT, fontSize:9, color:C.slate, margin:0 });
  const cols=[
    { t:"1. Recuperar Crédito CSO2", c:C.teal, items:[
      "Foco Trojes, El Paraíso, TGU Santa Fe, Suyapa",
      "Revisión semanal de solicitudes y tiempos SKG",
      "Reactivar promo de prima (modelo Semana del 10%)",
      "Meta: crédito CSO ≥ 360 unid",
    ]},
    { t:"2. Equipos y Cobertura", c:CSO_COLOR, items:[
      "Completar jefes: Choloma, Town Center, Villanueva",
      "5° asesor en SPS Principal y Acacias",
      "Capacitación crédito: Sta Rosa Copán y El Triunfo",
      "Acompañamiento supervisor en tiendas críticas",
    ]},
    { t:"3. Activación Comercial", c:NOL_COLOR, items:[
      "20 llamadas CRM/asesor · 2 carpas/semana",
      "Inversión redes: CSO2 + Santa Rosa + Villanueva",
      "Sostener contado (precios de entrada, promotores)",
      "Convertir tráfico de contado a crédito",
    ]},
  ];
  cols.forEach((col,i)=>{
    const x=0.22+i*3.23;
    sl.addShape(pres.shapes.RECTANGLE, { x, y:2.5, w:3.08, h:2.5, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
    sl.addShape(pres.shapes.RECTANGLE, { x, y:2.5, w:3.08, h:0.45, fill:{color:col.c}, line:{color:col.c} });
    sl.addText(col.t, { x:x+0.05, y:2.5, w:2.98, h:0.45, fontFace:FONT, fontSize:9.5, bold:true, color:C.white, align:"center", valign:"middle", margin:0 });
    sl.addText(col.items.map((it,j)=>({ text:it, options:{ bullet:{code:"2022"}, breakLine:true, paraSpaceAfter:5 } })), { x:x+0.12, y:3.05, w:2.85, h:1.9, fontFace:FONT, fontSize:8.5, color:C.slate, margin:0 });
  });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:5.12, w:9.56, h:0.42, fill:{color:C.navy}, line:{color:C.navy} });
  sl.addText([
    { text:"Objetivo Julio 2026:  ", options:{ bold:true, color:C.gold, fontSize:10 } },
    { text:"Total CD ≥ 1,300 unid  ·  Crédito ≥ 700  ·  CSO2 recuperación +25 unid  ·  Santa Rosa Copán +10  ·  sostener ticket del 14° mes", options:{ color:C.white, fontSize:10 } },
  ], { x:0.35, y:5.12, w:9.3, h:0.42, fontFace:FONT, valign:"middle", margin:0 });
  pageNum(sl,16);
}

// ═══════════════════════════════════════════════════════════════
// SLIDE 17 — CONCLUSIONES Y RECOMENDACIONES
// ═══════════════════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, "Conclusiones y Recomendaciones");
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:1.05, w:4.75, h:4.25, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:1.05, w:4.75, h:0.45, fill:{color:C.navy}, line:{color:C.navy} });
  sl.addText("Conclusiones", { x:0.35, y:1.05, w:4.5, h:0.45, fontFace:FONT, fontSize:12, bold:true, color:C.white, valign:"middle", margin:0 });
  sl.addText([
    "Junio es el mes de mayor VALOR del año: USD +34.1% YoY y ticket +17.7%, aun con volumen plano vs Mayo. El 14° mes elevó el poder de compra.",
    "El contado se consolidó como tendencia estructural (+48% YoY), mejorando el perfil de riesgo del portafolio.",
    "El crédito sigue bajo presión: −15.9% en Mismas Tiendas. El USD del crédito sube solo por tickets más altos, no por más colocación.",
    "La promo SKG de Mayo demostró que la prima es la palanca más efectiva para reactivar crédito (S22: +64% mix crédito).",
    "CSO2 Oriente es la zona crítica: cae tanto vs Mayo como vs 2025 en unidades y crédito.",
  ].map((b,i)=>({ text:b, options:{ bullet:true, breakLine:true, paraSpaceAfter:7 } })), { x:0.4, y:1.6, w:4.45, h:3.6, fontFace:FONT, fontSize:9.5, color:C.slate, margin:0 });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.08, y:1.05, w:4.7, h:4.25, fill:{color:C.white}, line:{color:C.gray2}, shadow:makeShadow() });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.08, y:1.05, w:4.7, h:0.45, fill:{color:C.teal}, line:{color:C.teal} });
  sl.addText("Recomendaciones para Julio", { x:5.21, y:1.05, w:4.5, h:0.45, fontFace:FONT, fontSize:12, bold:true, color:C.white, valign:"middle", margin:0 });
  sl.addText([
    "Reactivar una promo de prima estilo «Semana del 10%» en Julio para levantar unidades de crédito, priorizando CSO2 y NORTE2.",
    "Blindar el foco CSO2 Oriente: seguimiento semanal de solicitudes SKG, tiempos de aprobación y acompañamiento del supervisor.",
    "Sostener el motor de contado (precios de entrada, promotores) y convertir ese tráfico a crédito.",
    "Completar equipos en Choloma, Town Center, Villanueva y reforzar Santa Rosa de Copán y El Triunfo.",
    "Aprovechar el mix premium (CFMOTO 2R, KTM, Cuatrimoto, HERO) que crece fuerte, sin descuidar la base de Trabajo/Todoterreno.",
  ].map((b,i)=>({ text:b, options:{ bullet:true, breakLine:true, paraSpaceAfter:7 } })), { x:5.26, y:1.6, w:4.4, h:3.6, fontFace:FONT, fontSize:9.5, color:C.slate, margin:0 });
  pageNum(sl,17);
}

// ═══════════════════════════════════════════════════════════════
// ANEXO — ANÁLISIS SEMANAL JUNIO 2025 vs JUNIO 2026  (NUEVO)
//   Semanas por día del mes: S1=1-7 · S2=8-14 · S3=15-21 · S4=22-28 · S5=29-30
// ═══════════════════════════════════════════════════════════════
function weeklyYoYSlide(title, color, rows, tot25, tot26, narr, pg){
  const sl = pres.addSlide();
  sl.background = { color: C.offWhite };
  header(sl, title, "Semanas por día del mes: S1=1–7 · S2=8–14 · S3=15–21 · S4=22–28 · S5=29–30", color);
  const labels = rows.map(r=>r.s);
  sl.addChart(pres.charts.BAR, [
    { name:"Junio 2025", labels, values:rows.map(r=>r.u25) },
    { name:"Junio 2026", labels, values:rows.map(r=>r.u26) },
  ], {
    x:0.2, y:1.28, w:5.05, h:3.35, barDir:"col", barGrouping:"clustered",
    chartColors:[C.gray2, color], chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray, catAxisLabelFontSize:9, valAxisLabelColor:C.gray, valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0", size:0.5}, catGridLine:{style:"none"},
    showLegend:true, legendPos:"b", legendFontSize:9, showValue:true, dataLabelFontSize:8, dataLabelColor:C.dark,
    showTitle:true, title:"Unidades por semana — 2025 vs 2026", titleFontSize:10, titleColor:C.navy,
  });
  const head=["Sem","25·U","25·Cr","25·Ct","26·U","26·Cr","26·Ct"];
  const T=[head.map(h=>({text:h,options:{fontSize:8.5,bold:true,color:C.white,fill:color,align:"center"}}))];
  rows.forEach((r,ri)=>{
    const bg = ri%2 ? "FFFFFF":"EEF3F9";
    T.push([
      {text:r.s,options:{fontSize:8.5,bold:true,color:C.dark,align:"center",fill:bg}},
      {text:String(r.u25),options:{fontSize:8.5,color:C.gray,align:"center",fill:bg}},
      {text:String(r.cr25),options:{fontSize:8.5,color:C.gray,align:"center",fill:bg}},
      {text:String(r.ct25),options:{fontSize:8.5,color:C.gray,align:"center",fill:bg}},
      {text:String(r.u26),options:{fontSize:8.5,bold:true,color:C.dark,align:"center",fill:bg}},
      {text:String(r.cr26),options:{fontSize:8.5,color:C.teal,align:"center",fill:bg}},
      {text:String(r.ct26),options:{fontSize:8.5,color:C.gold,align:"center",fill:bg}},
    ]);
  });
  T.push([
    {text:"Total",options:{fontSize:8.5,bold:true,color:C.white,fill:C.navy,align:"center"}},
    {text:String(tot25),options:{fontSize:8.5,bold:true,color:C.white,fill:C.navy,align:"center"}},
    {text:"",options:{fill:C.navy}},{text:"",options:{fill:C.navy}},
    {text:String(tot26),options:{fontSize:8.5,bold:true,color:C.white,fill:C.navy,align:"center"}},
    {text:"",options:{fill:C.navy}},{text:"",options:{fill:C.navy}},
  ]);
  sl.addTable(T, { x:5.4, y:1.28, w:4.4, colW:[0.62,0.63,0.63,0.63,0.63,0.63,0.63], border:{type:"solid",color:C.gray2,pt:0.5}, rowH:0.3, valign:"middle" });
  sl.addText([{text:"U",options:{bold:true}},{text:"=unidades  ",options:{}},{text:"Cr",options:{bold:true,color:C.teal}},{text:"=crédito  ",options:{}},{text:"Ct",options:{bold:true,color:C.gold}},{text:"=contado",options:{}}], { x:5.4, y:3.28, w:4.4, h:0.22, fontFace:FONT, fontSize:7.5, color:C.gray, margin:0 });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.4, y:3.6, w:4.4, h:1.7, fill:{color:"E8EEF5"}, line:{color:C.gray2} });
  sl.addText("Lectura", { x:5.52, y:3.64, w:3, h:0.24, fontFace:FONT, fontSize:10, bold:true, color:C.navy, margin:0 });
  sl.addText(narr.map((b,i)=>({ text:b, options:{ bullet:true, breakLine:true, paraSpaceAfter:4 } })), { x:5.52, y:3.9, w:4.2, h:1.35, fontFace:FONT, fontSize:8.5, color:C.slate, margin:0 });
  pageNum(sl, pg);
}

weeklyYoYSlide(
  "Anexo — Semanal Total CD: Junio 2025 vs 2026", C.teal,
  [
    { s:"S1", u25:225, cr25:136, ct25:89, u26:241, cr26:125, ct26:116 },
    { s:"S2", u25:252, cr25:164, ct25:88, u26:292, cr26:144, ct26:148 },
    { s:"S3", u25:304, cr25:195, ct25:109, u26:321, cr26:176, ct26:145 },
    { s:"S4", u25:287, cr25:178, ct25:109, u26:305, cr26:163, ct26:142 },
    { s:"S5", u25:62,  cr25:46,  ct25:16, u26:129, cr26:70,  ct26:59 },
  ], 1130, 1288,
  [
    "2026 supera a 2025 en las 5 semanas: el mes crece +14.0% (1,130 → 1,288).",
    "El pico es S3 (15–21) en ambos años, por el pago del 14° mes: 304 → 321.",
    "El motor del alza es el CONTADO (S2 88→148, S3 109→145); el crédito baja ligeramente por semana.",
    "S5 (cierre 29–30) casi se duplica (62 → 129): mejor cierre de mes.",
  ], 18
);

weeklyYoYSlide(
  "Anexo — Semanal Región NOL: Junio 2025 vs 2026", NOL_COLOR,
  [
    { s:"S1", u25:115, cr25:66, ct25:49, u26:122, cr26:57, ct26:65 },
    { s:"S2", u25:133, cr25:77, ct25:56, u26:166, cr26:75, ct26:91 },
    { s:"S3", u25:167, cr25:93, ct25:74, u26:185, cr26:90, ct26:95 },
    { s:"S4", u25:150, cr25:90, ct25:60, u26:160, cr26:88, ct26:72 },
    { s:"S5", u25:30,  cr25:21, ct25:9,  u26:81,  cr26:45, ct26:36 },
  ], 595, 714,
  [
    "NOL crece en las 5 semanas: +20.0% (595 → 714), la región de mayor avance.",
    "El crecimiento es de CONTADO (S2 56→91, S3 74→95); el crédito se mantiene estable.",
    "S5 se multiplica (30 → 81): fuerte cierre en Norte, Occidente y Litoral.",
    "Pico semanal en S3 (185), alineado al pago del 14° mes.",
  ], 19
);

weeklyYoYSlide(
  "Anexo — Semanal Región CSO: Junio 2025 vs 2026", CSO_COLOR,
  [
    { s:"S1", u25:109, cr25:70, ct25:39, u26:119, cr26:68, ct26:51 },
    { s:"S2", u25:119, cr25:87, ct25:32, u26:126, cr26:69, ct26:57 },
    { s:"S3", u25:136, cr25:102, ct25:34, u26:136, cr26:86, ct26:50 },
    { s:"S4", u25:136, cr25:87, ct25:49, u26:145, cr26:75, ct26:70 },
    { s:"S5", u25:31,  cr25:24, ct25:7,  u26:48,  cr26:25, ct26:23 },
  ], 531, 574,
  [
    "CSO crece +8.1% (531 → 574), avance más modesto que NOL.",
    "Alerta crédito: cae cada semana vs 2025 (S2 87→69, S3 102→86, S4 87→75).",
    "El contado compensa con fuerza (S3 34→50, S4 49→70), sosteniendo el total.",
    "S3 iguala unidades (136) pero con más contado — menos colocación de crédito.",
  ], 20
);


// ═══════════════════════════════════════════════════════════════
// TAQUEADA MUNDIALISTA 2026 — INCENTIVO NACIONAL (NUEVO)
// ═══════════════════════════════════════════════════════════════
const TQ = { red:"CC0000", dark:"0D1117", dark2:"161B22", gold:"FFDD00", white:"FFFFFF", gray:"9AA4B2", line:"2A3441", green:"22AA55" };

// SLIDE 21 — Resumen del incentivo
{
  const sl = pres.addSlide();
  sl.background = { color: TQ.dark };
  sl.addShape(pres.shapes.RECTANGLE, { x:0, y:0, w:10, h:0.95, fill:{color:TQ.red}, line:{color:TQ.red} });
  sl.addText("⚽ TAQUEADA MUNDIALISTA 2026", { x:0.4, y:0.05, w:9.2, h:0.5, fontFace:FONT, fontSize:22, bold:true, color:TQ.white, valign:"middle", margin:0 });
  sl.addText("Incentivo Nacional CD MOVESA · Junio 2026 · Resultados finales del mes", { x:0.4, y:0.55, w:9.2, h:0.35, fontFace:FONT, fontSize:11, color:TQ.gold, valign:"middle", margin:0 });
  const stats=[
    { n:"52", l:"Tiendas participantes" },
    { n:"10", l:"Taqueadas · L. 3,000 c/u" },
    { n:"3",  l:"Camisetas Mundial (asesores)" },
    { n:"52.9%", l:"Cumplim. nacional del mes" },
  ];
  stats.forEach((s,i)=>{
    const x=0.22+i*2.42;
    sl.addShape(pres.shapes.RECTANGLE, { x, y:1.25, w:2.3, h:1.3, fill:{color:TQ.dark2}, line:{color:TQ.line, width:1} });
    sl.addShape(pres.shapes.RECTANGLE, { x, y:1.25, w:2.3, h:0.08, fill:{color:TQ.gold}, line:{color:TQ.gold} });
    sl.addText(s.n, { x, y:1.45, w:2.3, h:0.6, fontFace:FONT, fontSize:34, bold:true, color:TQ.gold, align:"center", margin:0 });
    sl.addText(s.l, { x:x+0.1, y:2.08, w:2.1, h:0.4, fontFace:FONT, fontSize:9, color:TQ.white, align:"center", margin:0 });
  });
  // Mecánica
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:2.75, w:4.75, h:2.55, fill:{color:TQ.dark2}, line:{color:TQ.line} });
  sl.addShape(pres.shapes.RECTANGLE, { x:0.22, y:2.75, w:4.75, h:0.45, fill:{color:TQ.red}, line:{color:TQ.red} });
  sl.addText("🏪 JEFES DE TIENDA — 10 Taqueadas", { x:0.35, y:2.75, w:4.5, h:0.45, fontFace:FONT, fontSize:11, bold:true, color:TQ.white, valign:"middle", margin:0 });
  sl.addText([
    { text:"Ganan las 10 tiendas con mayor % de cumplimiento sobre su meta mensual de unidades.\n\n", options:{} },
    { text:"Fuente: SP KPI X TIENDA, planilla 202606.\n", options:{ color:TQ.gray } },
    { text:"Desempate: unidades HERO del mes.\n", options:{ color:TQ.gray } },
    { text:"Premio: taqueada de L. 3,000 por tienda.", options:{ bold:true, color:TQ.gold } },
  ], { x:0.4, y:3.28, w:4.4, h:1.9, fontFace:FONT, fontSize:9.5, color:TQ.white, margin:0 });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.08, y:2.75, w:4.7, h:2.55, fill:{color:TQ.dark2}, line:{color:TQ.line} });
  sl.addShape(pres.shapes.RECTANGLE, { x:5.08, y:2.75, w:4.7, h:0.45, fill:{color:TQ.red}, line:{color:TQ.red} });
  sl.addText("👤 ASESORES — 3 Camisetas Mundial", { x:5.21, y:2.75, w:4.5, h:0.45, fontFace:FONT, fontSize:11, bold:true, color:TQ.white, valign:"middle", margin:0 });
  sl.addText([
    { text:"Ganan los 3 asesores con mayor % de cumplimiento sobre su meta de crédito.\n\n", options:{} },
    { text:"Meta: METAMOTOXVALOR planilla 06-2026 · VALOR × 0.55.\n", options:{ color:TQ.gray } },
    { text:"Logro: crédito real (TOTAL_CREDITO_USD) de Junio.\n", options:{ color:TQ.gray } },
    { text:"Premio: camiseta oficial de la selección · Mundial 2026.", options:{ bold:true, color:TQ.gold } },
  ], { x:5.21, y:3.28, w:4.4, h:1.9, fontFace:FONT, fontSize:9.5, color:TQ.white, margin:0 });
  sl.addText("21 / " + TP, { x:9.2, y:5.35, w:0.7, h:0.2, fontFace:FONT, fontSize:8, color:TQ.gray, align:"right", margin:0 });
}

// Helper podio
function podio(sl, x, y, arr, gold){
  // arr: [{pos, medal, name, sub, val}]
  const order=[1,0,2]; // 2do, 1ro, 3ro visual
  const hgt=[1.05,1.4,0.85];
  order.forEach((idx,slot)=>{
    const a=arr[idx]; if(!a) return;
    const bx=x+slot*1.42; const bh=hgt[slot]; const by=y+ (1.4-bh);
    const col = idx===0?gold:(idx===1?"C0C0C0":"CD7F32");
    sl.addShape(pres.shapes.RECTANGLE, { x:bx, y:by, w:1.34, h:bh, fill:{color:TQ.dark2}, line:{color:col, width:1.5} });
    sl.addShape(pres.shapes.RECTANGLE, { x:bx, y:by, w:1.34, h:0.06, fill:{color:col}, line:{color:col} });
    sl.addText(a.medal, { x:bx, y:by+0.06, w:1.34, h:0.34, fontFace:FONT, fontSize:16, align:"center", margin:0 });
    sl.addText(a.name, { x:bx+0.03, y:by+0.4, w:1.28, h:0.4, fontFace:FONT, fontSize:8, bold:true, color:TQ.white, align:"center", valign:"top", margin:0 });
    sl.addText(a.val, { x:bx, y:by+bh-0.3, w:1.34, h:0.28, fontFace:FONT, fontSize:12, bold:true, color:col, align:"center", margin:0 });
  });
}

// SLIDE 22 — Tiendas ganadoras
{
  const sl = pres.addSlide();
  sl.background = { color: TQ.dark };
  sl.addShape(pres.shapes.RECTANGLE, { x:0, y:0, w:10, h:0.8, fill:{color:TQ.red}, line:{color:TQ.red} });
  sl.addText("🏆 Ganadores — 10 Tiendas · Taqueada L. 3,000", { x:0.4, y:0, w:9.2, h:0.8, fontFace:FONT, fontSize:17, bold:true, color:TQ.white, valign:"middle", margin:0 });
  podio(sl, 2.9, 0.95, [
    { medal:"🥇", name:"Progreso", val:"102.8%" },
    { medal:"🥈", name:"Town Center SPS", val:"95.8%" },
    { medal:"🥉", name:"SPS Las Acacias", val:"95.5%" },
  ], TQ.gold);
  const T=[["#","Tienda","Zona","Cat","Meta","Vend.","% Cumpl.","HERO"]];
  const rows=[
    ["1","Progreso","NORTE1","B2","36","37","102.8%","5"],
    ["2","Town Center, SPS","CSO1","TC","24","23","95.8%","0"],
    ["3","SPS Las Acacias","NORTE2","A4","88","84","95.5%","16"],
    ["4","Santa Cruz Yojoa","NORTE1","B2","36","31","86.1%","6"],
    ["5","Comayagua","CSO1","A4","110","94","85.5%","11"],
    ["6","Yoro","NORTE1","B2","36","29","80.6%","3"],
    ["7","Talanga","CSO1","B2","36","29","80.6%","2"],
    ["8","3era Avenida SPS","NORTE2","A4","88","69","78.4%","10"],
    ["9","La Esperanza","CSO1","B3","36","28","77.8%","7"],
    ["10","Choloma","NORTE2","B2","36","28","77.8%","1"],
  ];
  T[0]=T[0].map(h=>({text:h,options:{fontSize:9,bold:true,color:TQ.dark,fill:TQ.gold,align:"center"}}));
  rows.forEach((r,ri)=>{
    const top3=ri<3;
    T.push(r.map((c,ci)=>({ text:c, options:{ fontSize:9, bold:ci===0||ci===6, color:top3?TQ.gold:TQ.white, fill:ri%2?TQ.dark:TQ.dark2, align:ci===1?"left":"center" } })));
  });
  sl.addTable(T, { x:0.6, y:2.5, w:8.8, colW:[0.5,2.5,1.2,0.7,0.9,0.9,1.3,0.8], border:{type:"solid",color:TQ.line,pt:0.5}, rowH:0.255, valign:"middle" });
  sl.addText("Cumplimiento sobre meta mensual de unidades (SP planilla 202606). Empate a 77.8% resuelto por unidades HERO.", { x:0.6, y:5.28, w:9, h:0.24, fontFace:FONT, fontSize:8, italic:true, color:TQ.gray, margin:0 });
  sl.addText("22 / " + TP, { x:9.2, y:5.35, w:0.7, h:0.2, fontFace:FONT, fontSize:8, color:TQ.gray, align:"right", margin:0 });
}

// SLIDE 23 — Asesores ganadores
{
  const sl = pres.addSlide();
  sl.background = { color: TQ.dark };
  sl.addShape(pres.shapes.RECTANGLE, { x:0, y:0, w:10, h:0.8, fill:{color:TQ.red}, line:{color:TQ.red} });
  sl.addText("👕 Ganadores — Asesores · Camiseta Mundial", { x:0.4, y:0, w:9.2, h:0.8, fontFace:FONT, fontSize:17, bold:true, color:TQ.white, valign:"middle", margin:0 });
  podio(sl, 2.9, 0.95, [
    { medal:"🥇", name:"Yony Cruz · Comayagua", val:"161.3%" },
    { medal:"🥈", name:"Josseline García · Acacias", val:"158.9%" },
    { medal:"🥉", name:"Francisco Rodríguez · Principal", val:"156.8%" },
  ], TQ.gold);
  const T=[["#","Asesor","Zona","Tienda","% Créd.","Créd. real"]];
  const rows=[
    ["1","Yony Alexander Cruz","CSO1","Comayagua","161.3%","$27,673"],
    ["2","Josseline A. García","NORTE2","SPS Las Acacias","158.9%","$28,840"],
    ["3","Francisco Rodríguez","NORTE2","SPS Principal","156.8%","$28,450"],
    ["4","Karolin P. Hernández","SUR","San Lorenzo","154.9%","$25,558"],
    ["5","Jancarlos Flores","NORTE2","Town Center, SPS","149.6%","$29,911"],
    ["6","Maycol A. Murillo","LITORAL","La Ceiba","130.9%","$23,756"],
    ["7","Cristian N. Martínez","NORTE1","Morazán Yoro","123.1%","$20,307"],
    ["8","Cristian A. Rodríguez","NORTE1","Progreso","118.8%","$19,609"],
    ["9","Nurian Y. Antúnez","LITORAL","Roatán","117.2%","$20,173"],
    ["10","Kebin A. Cruz","LITORAL","Tela Atlántida","115.5%","$19,063"],
  ];
  T[0]=T[0].map(h=>({text:h,options:{fontSize:9,bold:true,color:TQ.dark,fill:TQ.gold,align:"center"}}));
  rows.forEach((r,ri)=>{
    const top3=ri<3;
    T.push(r.map((c,ci)=>({ text:c, options:{ fontSize:9, bold:ci===0||ci===4, color:top3?TQ.gold:TQ.white, fill:ri%2?TQ.dark:TQ.dark2, align:(ci===1||ci===3)?"left":"center" } })));
  });
  sl.addTable(T, { x:0.5, y:2.5, w:9.0, colW:[0.5,2.35,1.05,2.4,1.1,1.5], border:{type:"solid",color:TQ.line,pt:0.5}, rowH:0.255, valign:"middle" });
  sl.addText("Cumplimiento de meta de crédito (METAMOTOXVALOR 06-2026 · VALOR × 0.55) vs crédito real Junio 2026.", { x:0.5, y:5.28, w:9, h:0.24, fontFace:FONT, fontSize:8, italic:true, color:TQ.gray, margin:0 });
  sl.addText("23 / " + TP, { x:9.2, y:5.35, w:0.7, h:0.2, fontFace:FONT, fontSize:8, color:TQ.gray, align:"right", margin:0 });
}

// ── GUARDAR ────────────────────────────────────────────────────
const outPath = path.join(__dirname, "Analisis_Resultados_Junio_2026.pptx");
pres.writeFile({ fileName: outPath }).then(() => {
  console.log("OK ->", outPath);
}).catch(e => { console.error("ERROR:", e); });
