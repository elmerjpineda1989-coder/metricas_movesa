// =============================================================
// Crecimiento por Zona y Tienda — CD MOVESA Junio 2026
// vs Mayo 2026 y vs Junio 2025 · Foco: unidades de crédito
// =============================================================
const pptxgen = require("pptxgenjs");
const path = require("path");
const pres = new pptxgen();
pres.layout = "LAYOUT_16x9";
pres.author = "Dirección Comercial CD MOVESA";
pres.title = "Crecimiento por Zona y Tienda — Junio 2026";

const C = { navy:"1A2B5E", teal:"006D77", teal2:"83C5BE", white:"FFFFFF", offWhite:"F4F7FB",
  gray:"64748B", gray2:"E2E8F0", dark:"1E293B", green:"00897B", red:"C62828", amber:"EF8C00",
  gold:"F6A623", slate:"334155", blue:"1F6FB2" };
const NOL_COLOR="1A3A5C", CSO_COLOR="006D5B";
const FONT="Calibri";
const makeShadow=()=>({type:"outer",blur:8,offset:2,angle:135,color:"000000",opacity:0.10});
let TP=19;
function pctTxt(a,b){ if(!b) return a>0?"NUEVA":"—"; const v=(a-b)/b*100; if(v>300) return ">+300%"; return (v>=0?"+":"−")+Math.abs(v).toFixed(1)+"%"; }
function delta(a,b){ const v=a-b; return (v>=0?"+":"−")+Math.abs(v); }
function header(sl,title,sub,bar){ bar=bar||C.navy;
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:bar},line:{color:bar}});
  sl.addText(title,{x:0.4,y:0,w:7.5,h:0.85,fontFace:FONT,fontSize:17,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText("CD MOVESA  |  Crecimiento Junio 2026",{x:5.7,y:0,w:4.1,h:0.85,fontFace:FONT,fontSize:9,color:C.teal2,align:"right",valign:"middle",margin:0});
  if(sub) sl.addText(sub,{x:0.4,y:0.9,w:9.3,h:0.32,fontFace:FONT,fontSize:11,italic:true,color:C.slate,margin:0});
}
function pg(sl,n){ sl.addText(n+" / "+TP,{x:9.2,y:5.35,w:0.7,h:0.2,fontFace:FONT,fontSize:8,color:C.gray,align:"right",margin:0}); }
function growthColor(s){ return s.startsWith("+")||s==="NUEVA"?C.green:(s==="—"?C.gray:C.red); }

const ZONA_SEM = {
  "CSO1": { u25:[33, 44, 45, 54, 12], c25:[21, 31, 25, 37, 9], u26:[68, 72, 69, 72, 29], c26:[41, 39, 40, 33, 10] },
  "NORTE2": { u25:[52, 60, 62, 55, 7], c25:[34, 35, 37, 39, 5], u26:[42, 60, 74, 62, 34], c26:[17, 30, 38, 39, 18] },
  "CSO2": { u25:[52, 52, 52, 65, 13], c25:[33, 38, 42, 38, 9], u26:[44, 44, 45, 45, 9], c26:[23, 23, 30, 29, 6] },
  "LITORAL": { u25:[24, 28, 40, 34, 9], c25:[16, 21, 28, 19, 5], u26:[24, 40, 36, 38, 17], c26:[13, 20, 24, 23, 9] },
  "NORTE1": { u25:[20, 22, 28, 33, 11], c25:[12, 13, 15, 20, 9], u26:[23, 28, 35, 27, 15], c26:[12, 14, 14, 14, 12] },
  "OCCIDENTE": { u25:[19, 23, 37, 28, 3], c25:[4, 8, 13, 12, 2], u26:[23, 30, 31, 23, 13], c26:[10, 8, 9, 8, 6] },
  "SUR": { u25:[24, 23, 39, 17, 6], c25:[16, 18, 35, 12, 6], u26:[17, 18, 31, 38, 12], c26:[9, 10, 21, 17, 9] },
};
const TIENDAS_NOL = [
  { n:"Santa Cruz Yojoa", z:"NORTE2", u26:31, u25:0, uMay:26, cr26:18, cr25:0, crMay:10 },
  { n:"San Juan", z:"LITORAL", u26:15, u25:1, uMay:16, cr26:11, cr25:0, crMay:8 },
  { n:"Omoa Cortes", z:"NORTE2", u26:18, u25:0, uMay:29, cr26:9, cr25:0, crMay:17 },
  { n:"MegaMall, SPS", z:"CSO1", u26:16, u25:0, uMay:17, cr26:9, cr25:0, crMay:9 },
  { n:"La ceiba", z:"LITORAL", u26:42, u25:27, uMay:33, cr26:22, cr25:14, crMay:18 },
  { n:"Town Center, SPS", z:"CSO1", u26:23, u25:0, uMay:8, cr26:8, cr25:0, crMay:5 },
  { n:"Gracias", z:"OCCIDENTE", u26:30, u25:19, uMay:25, cr26:11, cr25:4, crMay:12 },
  { n:"Morazan Yoro", z:"NORTE1", u26:23, u25:15, uMay:20, cr26:13, cr25:6, crMay:12 },
  { n:"Santa Barbara", z:"OCCIDENTE", u26:26, u25:9, uMay:20, cr26:11, cr25:5, crMay:7 },
  { n:"Progreso #2", z:"NORTE2", u26:12, u25:0, uMay:19, cr26:6, cr25:0, crMay:7 },
  { n:"Cuyamel Cortes", z:"NORTE2", u26:8, u25:0, uMay:14, cr26:3, cr25:0, crMay:7 },
  { n:"Peña Blanca", z:"NORTE1", u26:24, u25:18, uMay:23, cr26:11, cr25:9, crMay:8 },
  { n:"El Negrito", z:"NORTE1", u26:14, u25:12, uMay:17, cr26:9, cr25:8, crMay:7 },
  { n:"La Entrada", z:"OCCIDENTE", u26:13, u25:17, uMay:24, cr26:3, cr25:3, crMay:5 },
  { n:"Sucursal TELA Altantida", z:"LITORAL", u26:21, u25:20, uMay:25, cr26:14, cr25:15, crMay:10 },
  { n:"San Marcos Ocotepeque", z:"OCCIDENTE", u26:29, u25:20, uMay:27, cr26:8, cr25:10, crMay:9 },
  { n:"Cucuyagua", z:"OCCIDENTE", u26:12, u25:15, uMay:18, cr26:2, cr25:4, crMay:4 },
  { n:"YORO, YORO", z:"NORTE1", u26:30, u25:27, uMay:29, cr26:17, cr25:20, crMay:20 },
  { n:"Tocoa", z:"LITORAL", u26:24, u25:23, uMay:23, cr26:9, cr25:12, crMay:11 },
  { n:"Roatan", z:"LITORAL", u26:22, u25:22, uMay:13, cr26:15, cr25:18, crMay:3 },
  { n:"Choloma", z:"NORTE2", u26:28, u25:29, uMay:23, cr26:12, cr25:16, crMay:15 },
  { n:"Olanchito", z:"LITORAL", u26:20, u25:24, uMay:26, cr26:12, cr25:16, crMay:13 },
  { n:"KTM", z:"NORTE2", u26:4, u25:7, uMay:6, cr26:1, cr25:6, crMay:4 },
  { n:"Villanueva", z:"NORTE2", u26:14, u25:26, uMay:10, cr26:8, cr25:14, crMay:3 },
  { n:"Santa Rosa de Copan", z:"OCCIDENTE", u26:10, u25:30, uMay:17, cr26:6, cr25:13, crMay:9 },
  { n:"Saba", z:"LITORAL", u26:11, u25:18, uMay:20, cr26:6, cr25:14, crMay:13 },
  { n:"SPS Principal", z:"NORTE2", u26:72, u25:81, uMay:72, cr26:41, cr25:51, crMay:32 },
  { n:"Progreso", z:"NORTE1", u26:37, u25:42, uMay:40, cr26:16, cr25:26, crMay:20 },
  { n:"SPS Las Acacias", z:"NORTE2", u26:85, u25:93, uMay:62, cr26:44, cr25:63, crMay:36 },
];
const TIENDAS_CSO = [
  { n:"Comayagua #2", z:"CSO1", u26:25, u25:0, uMay:17, cr26:14, cr25:0, crMay:6 },
  { n:"Danli", z:"CSO2", u26:40, u25:31, uMay:59, cr26:29, cr25:18, crMay:40 },
  { n:"La Esperanza", z:"CSO1", u26:28, u25:17, uMay:21, cr26:17, cr25:9, crMay:9 },
  { n:"Marcala", z:"SUR", u26:19, u25:0, uMay:24, cr26:8, cr25:0, crMay:12 },
  { n:"Comayagua", z:"CSO1", u26:96, u25:75, uMay:72, cr26:57, cr25:50, crMay:30 },
  { n:"Kennedy TGA", z:"CSO2", u26:13, u25:5, uMay:5, cr26:5, cr25:0, crMay:2 },
  { n:"TGU MIRAMONTES", z:"CSO2", u26:44, u25:42, uMay:42, cr26:27, cr25:24, crMay:17 },
  { n:"Talanga", z:"CSO1", u26:29, u25:16, uMay:28, cr26:11, cr25:8, crMay:19 },
  { n:"Juticalpa", z:"CSO1", u26:31, u25:22, uMay:27, cr26:18, cr25:16, crMay:16 },
  { n:"Siguatepeque", z:"CSO1", u26:36, u25:29, uMay:32, cr26:17, cr25:16, crMay:18 },
  { n:"Danli HERO", z:"CSO2", u26:16, u25:16, uMay:26, cr26:13, cr25:13, crMay:20 },
  { n:"San Lorenzo", z:"SUR", u26:22, u25:18, uMay:15, cr26:15, cr25:16, crMay:9 },
  { n:"San Marcos de Colon Choluteca", z:"SUR", u26:8, u25:9, uMay:10, cr26:6, cr25:7, crMay:7 },
  { n:"La Paz, La Paz", z:"SUR", u26:18, u25:17, uMay:18, cr26:11, cr25:13, crMay:12 },
  { n:"Suyapa", z:"CSO2", u26:19, u25:28, uMay:28, cr26:10, cr25:16, crMay:9 },
  { n:"Monjaras Choluteca", z:"SUR", u26:12, u25:14, uMay:23, cr26:8, cr25:14, crMay:16 },
  { n:"Metromall", z:"CSO2", u26:9, u25:16, uMay:1, cr26:4, cr25:11, crMay:0 },
  { n:"Choluteca", z:"SUR", u26:34, u25:36, uMay:28, cr26:16, cr25:25, crMay:19 },
  { n:"El Triunfo Choluteca", z:"SUR", u26:3, u25:15, uMay:3, cr26:2, cr25:12, crMay:0 },
  { n:"Catacamas", z:"CSO1", u26:26, u25:29, uMay:32, cr26:12, cr25:24, crMay:22 },
  { n:"El Paraiso, El Paraiso", z:"CSO2", u26:16, u25:31, uMay:28, cr26:8, cr25:23, crMay:17 },
  { n:"TGU Santa FE", z:"CSO2", u26:18, u25:32, uMay:15, cr26:7, cr25:25, crMay:8 },
  { n:"Trojes, El Paraiso", z:"CSO2", u26:12, u25:33, uMay:28, cr26:8, cr25:30, crMay:19 },
];
const SEMTIENDA_NOL = [
  { n:"SPS Las Acacias", z:"NORTE2", w:[5, 11, 11, 10, 7], t26:44, t25:63 },
  { n:"SPS Principal", z:"NORTE2", w:[5, 8, 12, 10, 6], t26:41, t25:51 },
  { n:"La ceiba", z:"LITORAL", w:[4, 3, 6, 7, 2], t26:22, t25:14 },
  { n:"Santa Cruz Yojoa", z:"NORTE2", w:[2, 4, 5, 5, 2], t26:18, t25:0 },
  { n:"YORO, YORO", z:"NORTE1", w:[3, 3, 4, 3, 4], t26:17, t25:20 },
  { n:"Progreso", z:"NORTE1", w:[2, 4, 4, 3, 3], t26:16, t25:26 },
  { n:"Roatan", z:"LITORAL", w:[3, 3, 4, 3, 2], t26:15, t25:18 },
  { n:"Sucursal TELA Altantida", z:"LITORAL", w:[2, 1, 5, 4, 2], t26:14, t25:15 },
  { n:"Morazan Yoro", z:"NORTE1", w:[4, 1, 3, 3, 2], t26:13, t25:6 },
  { n:"Olanchito", z:"LITORAL", w:[1, 4, 4, 3, 0], t26:12, t25:16 },
  { n:"Choloma", z:"NORTE2", w:[1, 5, 2, 4, 0], t26:12, t25:16 },
  { n:"San Juan", z:"LITORAL", w:[2, 2, 4, 2, 1], t26:11, t25:0 },
  { n:"Peña Blanca", z:"NORTE1", w:[1, 0, 3, 4, 3], t26:11, t25:9 },
  { n:"Gracias", z:"OCCIDENTE", w:[1, 2, 1, 4, 3], t26:11, t25:4 },
  { n:"Santa Barbara", z:"OCCIDENTE", w:[4, 3, 2, 1, 1], t26:11, t25:5 },
  { n:"Tocoa", z:"LITORAL", w:[1, 4, 1, 2, 1], t26:9, t25:12 },
  { n:"El Negrito", z:"NORTE1", w:[2, 6, 0, 1, 0], t26:9, t25:8 },
  { n:"MegaMall, SPS", z:"CSO1", w:[3, 2, 1, 3, 0], t26:9, t25:0 },
  { n:"Omoa Cortes", z:"NORTE2", w:[4, 1, 3, 1, 0], t26:9, t25:0 },
  { n:"Villanueva", z:"NORTE2", w:[0, 0, 1, 6, 1], t26:8, t25:14 },
  { n:"San Marcos Ocotepeque", z:"OCCIDENTE", w:[1, 2, 3, 1, 1], t26:8, t25:10 },
  { n:"Town Center, SPS", z:"CSO1", w:[2, 1, 4, 1, 0], t26:8, t25:0 },
  { n:"Saba", z:"LITORAL", w:[0, 3, 0, 2, 1], t26:6, t25:14 },
  { n:"Santa Rosa de Copan", z:"OCCIDENTE", w:[1, 1, 2, 1, 1], t26:6, t25:13 },
  { n:"Progreso #2", z:"NORTE2", w:[0, 1, 2, 2, 1], t26:6, t25:0 },
  { n:"La Entrada", z:"OCCIDENTE", w:[1, 0, 1, 1, 0], t26:3, t25:3 },
  { n:"Cuyamel Cortes", z:"NORTE2", w:[0, 0, 1, 1, 1], t26:3, t25:0 },
  { n:"Cucuyagua", z:"OCCIDENTE", w:[2, 0, 0, 0, 0], t26:2, t25:4 },
  { n:"KTM", z:"NORTE2", w:[0, 0, 1, 0, 0], t26:1, t25:6 },
];
const SEMTIENDA_CSO = [
  { n:"Comayagua", z:"CSO1", w:[16, 14, 10, 13, 4], t26:57, t25:50 },
  { n:"Danli", z:"CSO2", w:[5, 5, 9, 8, 2], t26:29, t25:18 },
  { n:"TGU MIRAMONTES", z:"CSO2", w:[2, 3, 12, 8, 2], t26:27, t25:24 },
  { n:"Juticalpa", z:"CSO1", w:[5, 5, 3, 4, 1], t26:18, t25:16 },
  { n:"Siguatepeque", z:"CSO1", w:[4, 2, 7, 3, 1], t26:17, t25:16 },
  { n:"La Esperanza", z:"CSO1", w:[4, 4, 4, 3, 2], t26:17, t25:9 },
  { n:"Choluteca", z:"SUR", w:[2, 6, 3, 4, 1], t26:16, t25:25 },
  { n:"San Lorenzo", z:"SUR", w:[3, 3, 6, 2, 1], t26:15, t25:16 },
  { n:"Comayagua #2", z:"CSO1", w:[4, 4, 5, 1, 0], t26:14, t25:0 },
  { n:"Danli HERO", z:"CSO2", w:[3, 4, 0, 4, 2], t26:13, t25:13 },
  { n:"Catacamas", z:"CSO1", w:[3, 3, 2, 3, 1], t26:12, t25:24 },
  { n:"Talanga", z:"CSO1", w:[0, 4, 4, 2, 1], t26:11, t25:8 },
  { n:"La Paz, La Paz", z:"SUR", w:[2, 0, 3, 4, 2], t26:11, t25:13 },
  { n:"Suyapa", z:"CSO2", w:[3, 0, 3, 4, 0], t26:10, t25:16 },
  { n:"El Paraiso, El Paraiso", z:"CSO2", w:[3, 3, 1, 1, 0], t26:8, t25:23 },
  { n:"Trojes, El Paraiso", z:"CSO2", w:[1, 4, 1, 2, 0], t26:8, t25:30 },
  { n:"Monjaras Choluteca", z:"SUR", w:[0, 0, 1, 4, 3], t26:8, t25:14 },
  { n:"Marcala", z:"SUR", w:[1, 1, 3, 2, 1], t26:8, t25:0 },
  { n:"TGU Santa FE", z:"CSO2", w:[2, 2, 3, 0, 0], t26:7, t25:25 },
  { n:"San Marcos de Colon Choluteca", z:"SUR", w:[1, 0, 4, 0, 1], t26:6, t25:7 },
  { n:"Kennedy TGA", z:"CSO2", w:[2, 1, 1, 1, 0], t26:5, t25:0 },
  { n:"Metromall", z:"CSO2", w:[2, 1, 0, 1, 0], t26:4, t25:11 },
  { n:"El Triunfo Choluteca", z:"SUR", w:[0, 0, 1, 1, 0], t26:2, t25:12 },
];

// Zona resumen (und y credito: 26/25/May)
const ZSUM=[
  { z:"CSO1",     u:[310,188,254], c:[163,123,134] },
  { z:"NORTE2",   u:[272,236,261], c:[142,150,131] },
  { z:"CSO2",     u:[187,234,232], c:[111,160,132] },
  { z:"LITORAL",  u:[155,135,156], c:[89,89,76] },
  { z:"NORTE1",   u:[128,114,129], c:[66,69,67] },
  { z:"OCCIDENTE",u:[120,110,131], c:[41,39,46] },
  { z:"SUR",      u:[116,109,121], c:[66,87,75] },
];

// ── SLIDE 1 — PORTADA ──
{
  const sl=pres.addSlide(); sl.background={color:C.navy};
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:0.35,h:5.625,fill:{color:C.teal}});
  sl.addText("CD MOVESA",{x:0.55,y:0.5,w:9,h:0.5,fontFace:FONT,fontSize:13,bold:true,color:C.teal2,charSpacing:5,margin:0});
  sl.addText("Crecimiento por Zona y Tienda",{x:0.55,y:1.15,w:9,h:0.9,fontFace:FONT,fontSize:34,bold:true,color:C.white,margin:0});
  sl.addText("Junio 2026",{x:0.55,y:2.0,w:9,h:0.8,fontFace:FONT,fontSize:44,bold:true,color:C.gold,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.55,y:2.9,w:5.5,h:0.03,fill:{color:C.teal2}});
  sl.addText("Crecimiento vs Mayo 2026 y vs Junio 2025 · Línea de venta y crédito por semana",{x:0.55,y:3.0,w:8.7,h:0.4,fontFace:FONT,fontSize:13,color:C.teal2,margin:0});
  sl.addText([{text:"Foco: ",options:{bold:true,color:C.gray2}},{text:"unidades de CRÉDITO por zona y por tienda, con detalle semanal 2025 vs 2026.",options:{color:"9FB3C8"}}],{x:0.55,y:3.55,w:8.8,h:0.6,fontFace:FONT,fontSize:11,margin:0});
  sl.addText("Documento Confidencial · Dirección Comercial",{x:0.55,y:5.05,w:9,h:0.3,fontFace:FONT,fontSize:10,color:"9FB3C8",margin:0});
}

// ── SLIDE 2 — RESUMEN ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Resumen — Crecimiento de Junio 2026","Volumen total plano vs Mayo pero +14% vs 2025; el crédito crece en valor pero cae en unidades en tiendas maduras.");
  const cards=[
    { label:"Unidades vs May 2026", val:"1,288", pv:"+0.3%", pos:true },
    { label:"Unidades vs Jun 2025", val:"1,288", pv:"+14.0%", pos:true },
    { label:"Crédito (u) vs May", val:"678", pv:"+2.6%", pos:true },
    { label:"Crédito (u) vs Jun 2025", val:"678", pv:"−5.7%", pos:false },
  ];
  const KW=2.22,KH=1.2,KX=0.22,KY=1.32;
  cards.forEach((k,i)=>{ const x=KX+i*(KW+0.08);
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:KH,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:0.07,fill:{color:k.pos?C.green:C.red}});
    sl.addText(k.label,{x,y:KY+0.12,w:KW,h:0.28,fontFace:FONT,fontSize:9,bold:true,color:C.gray,align:"center",margin:0});
    sl.addText(k.val,{x,y:KY+0.38,w:KW,h:0.42,fontFace:FONT,fontSize:22,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(k.pv,{x,y:KY+0.8,w:KW,h:0.3,fontFace:FONT,fontSize:17,bold:true,color:k.pos?C.green:C.red,align:"center",margin:0});
  });
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:2.75,w:9.56,h:2.55,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Foco crédito — dónde crece y dónde cae la colocación (unidades)",{x:0.35,y:2.8,w:9,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Crédito al alza vs 2025: ",options:{bold:true,color:C.green}},
    {text:"CSO1 +32.5% y Occidente +5.1% son las únicas zonas que crecen en colocación.\n",options:{}},
    {text:"Crédito a la baja vs 2025: ",options:{bold:true,color:C.red}},
    {text:"CSO2 −30.6%, Sur −24.1%, Norte 2 −5.3% y Norte 1 −4.3%; Litoral queda igual.\n",options:{}},
    {text:"Vs Mayo 2026: ",options:{bold:true,color:C.navy}},
    {text:"el crédito sube en CSO1 (+21.6%), Litoral (+17.1%) y Norte 2 (+8.4%), pero baja en CSO2 (−15.9%), Sur (−12%) y Occidente (−10.9%).\n",options:{}},
    {text:"Tiendas nuevas ",options:{bold:true}},
    {text:"(Santa Cruz Yojoa, Comayagua #2, Town Center, San Juan) aportan crédito que no existía en 2025.\n",options:{}},
    {text:"Mayores caídas de crédito vs 2025: ",options:{bold:true,color:C.red}},
    {text:"Trojes −22, Acacias −19, TGU Santa Fe −18, El Paraíso −15, Catacamas −12.",options:{}},
  ],{x:0.35,y:3.15,w:9.3,h:2.05,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  pg(sl,2);
}

// ── SLIDE 3 — ZONA UNIDADES ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Crecimiento por Zona — Unidades");
  sl.addChart(pres.charts.BAR,[
    {name:"Junio 2025",labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.u[1])},
    {name:"Mayo 2026", labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.u[2])},
    {name:"Junio 2026",labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.u[0])},
  ],{x:0.2,y:1.05,w:5.7,h:4.2,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,C.teal2,C.teal],
    chartArea:{fill:{color:"FFFFFF"}},catAxisLabelColor:C.gray,catAxisLabelFontSize:8,valAxisLabelColor:C.gray,
    valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},showLegend:true,legendPos:"b",legendFontSize:9,
    showTitle:true,title:"Unidades por zona",titleFontSize:10,titleColor:C.navy});
  const rows=[[ {text:"Zona"},{text:"Jun26"},{text:"vs May"},{text:"vs Jun25"} ].map(c=>({text:c.text,options:{bold:true,color:C.white,fill:C.navy,fontSize:9,align:"center"}}))];
  ZSUM.forEach((z,ri)=>{ const vm=pctTxt(z.u[0],z.u[2]),vy=pctTxt(z.u[0],z.u[1]);
    rows.push([
      {text:z.z,options:{fontSize:9,color:C.dark,fill:ri%2?"FFFFFF":"EEF3F9"}},
      {text:String(z.u[0]),options:{fontSize:9,align:"center",color:C.dark,bold:true,fill:ri%2?"FFFFFF":"EEF3F9"}},
      {text:vm,options:{fontSize:9,align:"center",color:growthColor(vm),bold:true,fill:ri%2?"FFFFFF":"EEF3F9"}},
      {text:vy,options:{fontSize:9,align:"center",color:growthColor(vy),bold:true,fill:ri%2?"FFFFFF":"EEF3F9"}},
    ]);
  });
  sl.addTable(rows,{x:6.05,y:1.2,w:3.75,colW:[1.35,0.8,0.8,0.8],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.34,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.05,y:4.35,w:3.75,h:0.95,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText([{text:"CSO1 lidera",options:{bold:true,color:C.green}},{text:" (+64.9% vs 2025). ",options:{}},{text:"CSO2 cae",options:{bold:true,color:C.red}},{text:" (−20.1%) y es la única zona por debajo de 2025 y de Mayo.",options:{}}],{x:6.18,y:4.4,w:3.5,h:0.85,fontFace:FONT,fontSize:9,color:C.slate,valign:"top",margin:0});
  pg(sl,3);
}

// ── SLIDE 4 — ZONA CRÉDITO (FOCO) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Crecimiento por Zona — Crédito (foco)","Unidades de crédito colocadas: Junio 2026 vs Mayo 2026 vs Junio 2025.",C.teal);
  sl.addChart(pres.charts.BAR,[
    {name:"Junio 2025",labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.c[1])},
    {name:"Mayo 2026", labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.c[2])},
    {name:"Junio 2026",labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.c[0])},
  ],{x:0.2,y:1.28,w:5.7,h:4.0,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,C.teal2,C.teal],
    chartArea:{fill:{color:"FFFFFF"}},catAxisLabelColor:C.gray,catAxisLabelFontSize:8,valAxisLabelColor:C.gray,
    valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},showLegend:true,legendPos:"b",legendFontSize:9,
    showTitle:true,title:"Unidades de crédito por zona",titleFontSize:10,titleColor:C.navy});
  const rows=[[ {text:"Zona"},{text:"Cr26"},{text:"Cr25"},{text:"vs May"},{text:"vs 25"} ].map(c=>({text:c.text,options:{bold:true,color:C.white,fill:C.teal,fontSize:9,align:"center"}}))];
  ZSUM.forEach((z,ri)=>{ const vm=pctTxt(z.c[0],z.c[2]),vy=pctTxt(z.c[0],z.c[1]);
    rows.push([
      {text:z.z,options:{fontSize:9,color:C.dark,fill:ri%2?"FFFFFF":"EAF3F0"}},
      {text:String(z.c[0]),options:{fontSize:9,align:"center",bold:true,color:C.dark,fill:ri%2?"FFFFFF":"EAF3F0"}},
      {text:String(z.c[1]),options:{fontSize:9,align:"center",color:C.gray,fill:ri%2?"FFFFFF":"EAF3F0"}},
      {text:vm,options:{fontSize:9,align:"center",color:growthColor(vm),bold:true,fill:ri%2?"FFFFFF":"EAF3F0"}},
      {text:vy,options:{fontSize:9,align:"center",color:growthColor(vy),bold:true,fill:ri%2?"FFFFFF":"EAF3F0"}},
    ]);
  });
  sl.addTable(rows,{x:6.05,y:1.35,w:3.75,colW:[1.25,0.6,0.6,0.7,0.6],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.34,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.05,y:4.25,w:3.75,h:1.05,fill:{color:"FBEEEE"},line:{color:"E9C6C6"}});
  sl.addText([{text:"Alerta: ",options:{bold:true,color:C.red}},{text:"solo CSO1 (+32.5%) y Occidente (+5.1%) crecen en crédito vs 2025. CSO2 (−30.6%) y Sur (−24.1%) son las caídas más fuertes.",options:{}}],{x:6.18,y:4.3,w:3.5,h:0.95,fontFace:FONT,fontSize:9,color:C.slate,valign:"top",margin:0});
  pg(sl,4);
}

// ── Helper: línea semanal por zona (Venta + Crédito, 2025 vs 2026) ──
const SEMLAB=["S1","S2","S3","S4","S5"];
function zonaSemSlide(zname, color, pgn){
  const z=ZONA_SEM[zname]; const s=ZSUM.find(x=>x.z===zname);
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Semanal por Zona — "+zname, "Línea de venta y crédito por semana · Junio 2025 vs 2026 (S1=1–7 … S5=29–30).", color);
  sl.addChart(pres.charts.LINE,[
    {name:"Venta 2025",labels:SEMLAB,values:z.u25},
    {name:"Venta 2026",labels:SEMLAB,values:z.u26},
    {name:"Crédito 2025",labels:SEMLAB,values:z.c25},
    {name:"Crédito 2026",labels:SEMLAB,values:z.c26},
  ],{x:0.2,y:1.28,w:6.3,h:3.9,chartColors:[C.gray2,color,C.amber,C.red],
    lineSize:2.25,lineDataSymbol:"circle",lineDataSymbolSize:5,
    valAxisMinVal:0,valAxisLabelFontSize:8,catAxisLabelFontSize:10,
    showLegend:true,legendPos:"b",legendFontSize:9,showTitle:false,
    valGridLine:{style:"solid",color:"E2E8F0",size:0.5}});
  // Panel derecho: crecimiento
  const uV=pctTxt(s.u[0],s.u[1]), cV=pctTxt(s.c[0],s.c[1]);
  const uM=pctTxt(s.u[0],s.u[2]), cM=pctTxt(s.c[0],s.c[2]);
  sl.addShape(pres.shapes.RECTANGLE,{x:6.65,y:1.28,w:3.15,h:1.8,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.65,y:1.28,w:3.15,h:0.07,fill:{color:color}});
  sl.addText("Crecimiento de la zona",{x:6.77,y:1.36,w:2.9,h:0.26,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Unidades vs 2025: ",options:{fontSize:10,color:C.slate}},{text:uV+"\n",options:{fontSize:11,bold:true,color:growthColor(uV)}},
    {text:"Crédito vs 2025: ",options:{fontSize:10,color:C.slate}},{text:cV+"\n",options:{fontSize:11,bold:true,color:growthColor(cV)}},
    {text:"Unidades vs Mayo: ",options:{fontSize:10,color:C.slate}},{text:uM+"\n",options:{fontSize:11,bold:true,color:growthColor(uM)}},
    {text:"Crédito vs Mayo: ",options:{fontSize:10,color:C.slate}},{text:cM,options:{fontSize:11,bold:true,color:growthColor(cM)}},
  ],{x:6.77,y:1.66,w:2.95,h:1.35,fontFace:FONT,margin:0});
  // Tabla semanal crédito
  const T=[[ {text:"Sem"},{text:"Vta25"},{text:"Vta26"},{text:"Cr25"},{text:"Cr26"} ].map(c=>({text:c.text,options:{fontSize:8,bold:true,color:C.white,fill:color,align:"center"}}))];
  for(let i=0;i<5;i++) T.push([
    {text:SEMLAB[i],options:{fontSize:8,bold:true,align:"center",color:C.dark,fill:i%2?"FFFFFF":"EEF3F9"}},
    {text:String(z.u25[i]),options:{fontSize:8,align:"center",color:C.gray,fill:i%2?"FFFFFF":"EEF3F9"}},
    {text:String(z.u26[i]),options:{fontSize:8,align:"center",color:C.dark,fill:i%2?"FFFFFF":"EEF3F9"}},
    {text:String(z.c25[i]),options:{fontSize:8,align:"center",color:C.amber,fill:i%2?"FFFFFF":"EEF3F9"}},
    {text:String(z.c26[i]),options:{fontSize:8,align:"center",color:C.red,fill:i%2?"FFFFFF":"EEF3F9"}},
  ]);
  sl.addTable(T,{x:6.65,y:3.2,w:3.15,colW:[0.55,0.65,0.65,0.65,0.65],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  pg(sl,pgn);
}
zonaSemSlide("CSO1", CSO_COLOR, 5);
zonaSemSlide("NORTE2", NOL_COLOR, 6);
zonaSemSlide("CSO2", CSO_COLOR, 7);
zonaSemSlide("LITORAL", NOL_COLOR, 8);
zonaSemSlide("NORTE1", NOL_COLOR, 9);
zonaSemSlide("OCCIDENTE", NOL_COLOR, 10);
zonaSemSlide("SUR", CSO_COLOR, 11);

// ── SLIDE 12 — CRÉDITO: GANADORES Y CAÍDAS (tienda) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Crecimiento de Crédito por Tienda — Top y Caídas","Variación de unidades de crédito vs Junio 2025 (Δ = Cr26 − Cr25).",C.teal);
  const all=TIENDAS_NOL.concat(TIENDAS_CSO);
  const sorted=all.slice().sort((a,b)=>(b.cr26-b.cr25)-(a.cr26-a.cr25));
  const top=sorted.slice(0,10), bot=sorted.slice(-10).reverse();
  function mk(arr,head,fill){
    const T=[[ {text:"Tienda"},{text:"Zona"},{text:"Cr26"},{text:"Cr25"},{text:"Δ25"} ].map(c=>({text:c.text,options:{bold:true,color:C.white,fill,fontSize:8.5,align:"center"}}))];
    arr.forEach((r,ri)=>{ const dd=r.cr26-r.cr25; const ds=(dd>=0?"+":"−")+Math.abs(dd);
      T.push([
        {text:r.n,options:{fontSize:8.5,color:C.dark,fill:ri%2?"FFFFFF":"F1F3F6",align:"left"}},
        {text:r.z,options:{fontSize:8,color:C.gray,fill:ri%2?"FFFFFF":"F1F3F6",align:"center"}},
        {text:String(r.cr26),options:{fontSize:8.5,color:C.dark,bold:true,fill:ri%2?"FFFFFF":"F1F3F6",align:"center"}},
        {text:String(r.cr25),options:{fontSize:8.5,color:C.gray,fill:ri%2?"FFFFFF":"F1F3F6",align:"center"}},
        {text:ds,options:{fontSize:8.5,bold:true,color:dd>=0?C.green:C.red,fill:ri%2?"FFFFFF":"F1F3F6",align:"center"}},
      ]);
    });
    return T;
  }
  sl.addText("▲ Mayor crecimiento de crédito",{x:0.3,y:1.02,w:4.5,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.green,margin:0});
  sl.addTable(mk(top,0,C.green),{x:0.22,y:1.32,w:4.65,colW:[2.0,1.05,0.55,0.5,0.55],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  sl.addText("▼ Mayor caída de crédito",{x:5.25,y:1.02,w:4.5,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.red,margin:0});
  sl.addTable(mk(bot,0,C.red),{x:5.15,y:1.32,w:4.65,colW:[2.0,1.05,0.55,0.5,0.55],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  pg(sl,12);
}

// ── Helper tabla crecimiento por tienda (paginada) ──
function storeGrowthSlide(title,color,arr,from,to,pgn){
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,title,"U=unidades · Cr=crédito · Δ vs Mayo 2026 y vs Junio 2025.",color);
  const head=["Tienda","Zona","U26","ΔMay","Δ25","Cr26","ΔMay","Δ25"];
  const T=[head.map(h=>({text:h,options:{bold:true,color:C.white,fill:color,fontSize:8,align:"center"}}))];
  arr.slice(from,to).forEach((r,ri)=>{
    const uM=r.u26-(r.crMay!=null? (r.u_may!=null?r.u_may:0):0); // placeholder not used
    const cr_dM=r.cr26-r.crMay, cr_d25=r.cr26-r.cr25;
    const bg=ri%2?"FFFFFF":"EEF3F9";
    // Unidades vs May/25 usan solo lo disponible: mostramos delta credito (foco) + U26
    T.push([
      {text:r.n,options:{fontSize:8,color:C.dark,fill:bg,align:"left"}},
      {text:r.z,options:{fontSize:7.5,color:C.gray,fill:bg,align:"center"}},
      {text:String(r.u26),options:{fontSize:8,color:C.dark,fill:bg,align:"center"}},
      {text:pctTxt(r.u26,r.uMay!=null?r.uMay:r.u26),options:{fontSize:7.5,color:C.gray,fill:bg,align:"center"}},
      {text:pctTxt(r.u26,r.u25),options:{fontSize:7.5,color:growthColor(pctTxt(r.u26,r.u25)),fill:bg,align:"center"}},
      {text:String(r.cr26),options:{fontSize:8,bold:true,color:C.dark,fill:bg,align:"center"}},
      {text:(cr_dM>=0?"+":"−")+Math.abs(cr_dM),options:{fontSize:8,bold:true,color:cr_dM>=0?C.green:C.red,fill:bg,align:"center"}},
      {text:(cr_d25>=0?"+":"−")+Math.abs(cr_d25),options:{fontSize:8,bold:true,color:cr_d25>=0?C.green:C.red,fill:bg,align:"center"}},
    ]);
  });
  sl.addTable(T,{x:0.35,y:1.3,w:9.3,colW:[2.7,1.25,0.75,0.85,0.85,0.75,0.85,0.85],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.245,valign:"middle"});
  sl.addText("ΔMay/Δ25 de crédito en unidades absolutas · unidades U26 vs Jun2025 en %.",{x:0.35,y:5.28,w:9,h:0.22,fontFace:FONT,fontSize:7.5,italic:true,color:C.gray,margin:0});
  pg(sl,pgn);
}
storeGrowthSlide("Tiendas NOL — Crecimiento (1/2)",NOL_COLOR,TIENDAS_NOL,0,15,13);
storeGrowthSlide("Tiendas NOL — Crecimiento (2/2)",NOL_COLOR,TIENDAS_NOL,15,29,14);
storeGrowthSlide("Tiendas CSO — Crecimiento",CSO_COLOR,TIENDAS_CSO,0,23,15);

// ── Helper anexo semanal de crédito por tienda ──
function storeWeekSlide(title,color,arr,from,to,pgn){
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,title,"Unidades de crédito por semana (2026) · S1=1–7 … S5=29–30 · Cr25 = total crédito Junio 2025.",color);
  const head=["Tienda","Zona","S1","S2","S3","S4","S5","Cr26","Cr25"];
  const T=[head.map(h=>({text:h,options:{bold:true,color:C.white,fill:color,fontSize:8,align:"center"}}))];
  arr.slice(from,to).forEach((r,ri)=>{
    const bg=ri%2?"FFFFFF":"EEF3F9";
    const cells=[
      {text:r.n,options:{fontSize:8,color:C.dark,fill:bg,align:"left"}},
      {text:r.z,options:{fontSize:7.5,color:C.gray,fill:bg,align:"center"}},
    ];
    r.w.forEach(v=>cells.push({text:String(v),options:{fontSize:8,color:v>0?C.dark:C.gray2,fill:bg,align:"center"}}));
    cells.push({text:String(r.t26),options:{fontSize:8,bold:true,color:C.teal,fill:bg,align:"center"}});
    cells.push({text:String(r.t25),options:{fontSize:8,color:C.gray,fill:bg,align:"center"}});
    T.push(cells);
  });
  sl.addTable(T,{x:0.35,y:1.3,w:9.3,colW:[2.75,1.25,0.62,0.62,0.62,0.62,0.62,0.75,0.75],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.242,valign:"middle"});
  pg(sl,pgn);
}
storeWeekSlide("Anexo — Crédito Semanal por Tienda · NOL (1/2)",NOL_COLOR,SEMTIENDA_NOL,0,15,16);
storeWeekSlide("Anexo — Crédito Semanal por Tienda · NOL (2/2)",NOL_COLOR,SEMTIENDA_NOL,15,29,17);
storeWeekSlide("Anexo — Crédito Semanal por Tienda · CSO",CSO_COLOR,SEMTIENDA_CSO,0,23,18);

// ── SLIDE 19 — CONCLUSIONES ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Conclusiones — Crecimiento Zona y Tienda");
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:9.56,h:4.25,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:9.56,h:0.45,fill:{color:C.teal}});
  sl.addText("Lo que dice el crecimiento por zona y tienda",{x:0.35,y:1.05,w:9,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    "El crecimiento total de Junio (+14% vs 2025) es de VOLUMEN y CONTADO; la colocación de crédito en unidades cae −5.7% vs 2025 y solo crece en CSO1 y Occidente.",
    "CSO1 es la zona estrella: unidades +64.9% y crédito +32.5% vs 2025, con Comayagua, Comayagua #2, Talanga y La Esperanza empujando.",
    "CSO2 (Oriente) es la alerta crítica: crédito −30.6% vs 2025 y −15.9% vs Mayo. Trojes (−22), El Paraíso (−15) y TGU Santa Fe (−18) concentran la caída.",
    "SUR pierde crédito −24.1% vs 2025 pese a crecer en unidades — el mix se corre a contado (El Triunfo y Monjarás caen fuerte en colocación).",
    "En NORTE2, las tiendas grandes (Acacias −19, Principal −10) erosionan crédito aunque crecen en unidades; el semanal muestra la caída concentrada en S1–S2.",
    "Las tiendas nuevas (Santa Cruz Yojoa, Comayagua #2, Town Center, San Juan) aportan crédito nuevo y sostienen el total.",
  ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:8}})),{x:0.45,y:1.65,w:9.1,h:3.5,fontFace:FONT,fontSize:10.5,color:C.slate,margin:0});
  pg(sl,19);
}

// ── GUARDAR ──
const outPath = path.join(__dirname, "Crecimiento_Zona_Tienda_Junio_2026.pptx");
pres.writeFile({ fileName: outPath }).then(()=>console.log("OK ->",outPath)).catch(e=>console.error("ERROR:",e));
