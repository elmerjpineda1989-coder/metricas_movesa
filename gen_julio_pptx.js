// =============================================================
// Análisis Resultados Julio 2026 — CD MOVESA (sin Taqueada)
// Comparativos: vs Julio 2025 y vs Junio 2026
// =============================================================
const pptxgen = require("pptxgenjs");
const path = require("path");
const pres = new pptxgen();
pres.layout = "LAYOUT_16x9";
pres.author = "Dirección Comercial CD MOVESA";
pres.title = "Análisis Resultados Julio 2026";

const C = { navy:"1A2B5E", teal:"006D77", teal2:"83C5BE", white:"FFFFFF", offWhite:"F4F7FB",
  gray:"64748B", gray2:"E2E8F0", dark:"1E293B", green:"00897B", red:"C62828", amber:"EF8C00",
  gold:"F6A623", slate:"334155" };
const NOL_COLOR="1A3A5C", CSO_COLOR="006D5B";
const FONT="Calibri";
const TP=23;
const makeShadow=()=>({type:"outer",blur:8,offset:2,angle:135,color:"000000",opacity:0.10});
function pctTxt(a,b){ if(!b) return "N/A"; const v=(a-b)/b*100; return (v>=0?"+":"−")+Math.abs(v).toFixed(1)+"%"; }
function header(sl,title,sub,bar){ bar=bar||C.navy;
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:bar},line:{color:bar}});
  sl.addText(title,{x:0.4,y:0,w:7.5,h:0.85,fontFace:FONT,fontSize:18,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText("CD MOVESA  |  Análisis Resultados Julio 2026",{x:5.6,y:0,w:4.2,h:0.85,fontFace:FONT,fontSize:9,color:C.teal2,align:"right",valign:"middle",margin:0});
  if(sub) sl.addText(sub,{x:0.4,y:0.9,w:9.3,h:0.32,fontFace:FONT,fontSize:11,italic:true,color:C.slate,margin:0});
}
function pg(sl,n){ sl.addText(n+" / "+TP,{x:9.2,y:5.35,w:0.7,h:0.2,fontFace:FONT,fontSize:8,color:C.gray,align:"right",margin:0}); }
function kpiCard(sl,x,y,w,h,k){
  sl.addShape(pres.shapes.RECTANGLE,{x,y,w,h,fill:{color:C.white},line:{color:C.gray2,width:1},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x,y,w,h:0.07,fill:{color:k.pos?C.green:C.red}});
  sl.addText(k.label,{x,y:y+0.12,w,h:0.28,fontFace:FONT,fontSize:9,color:C.gray,align:"center",bold:true,margin:0});
  sl.addText(k.val,{x,y:y+0.38,w,h:0.45,fontFace:FONT,fontSize:21,bold:true,color:C.dark,align:"center",margin:0});
  sl.addText(k.pv,{x,y:y+0.80,w,h:0.28,fontFace:FONT,fontSize:16,bold:true,color:k.pos?C.green:C.red,align:"center",margin:0});
  sl.addText(k.sub,{x,y:y+1.07,w,h:0.20,fontFace:FONT,fontSize:8,color:C.gray,align:"center",margin:0});
}

// Zona resumen (U y Cr: jul26 / jun26 / jul25) — ZONA AUTORITATIVA del SP (SUC_ZONA), igual que el portal
const ZSUM=[
  { z:"CSO1",     u:[224,270,192], c:[109,146,121] },
  { z:"NORTE2",   u:[246,268,269], c:[129,135,160] },
  { z:"CSO2",     u:[206,187,211], c:[126,111,137] },
  { z:"LITORAL",  u:[158,155,152], c:[80,89,97] },
  { z:"NORTE1",   u:[150,171,92],  c:[86,90,60] },
  { z:"OCCIDENTE",u:[131,120,111], c:[42,41,39] },
  { z:"SUR",      u:[111,116,130], c:[74,66,94] },
];
// Semanal region Ene-Jul 2026 (ISO weeks: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31] )
const NOL_U = [39, 121, 137, 144, 169, 126, 173, 190, 178, 164, 163, 165, 151, 26, 165, 135, 162, 25, 149, 147, 171, 210, 121, 167, 185, 160, 108, 147, 149, 115, 166] ;
const NOL_CR= [17, 56, 71, 65, 85, 63, 87, 103, 92, 76, 75, 82, 75, 12, 73, 61, 71, 14, 57, 60, 81, 122, 57, 75, 90, 88, 53, 75, 70, 56, 83] ;
const CSO_U = [51, 127, 161, 159, 163, 142, 187, 155, 171, 176, 148, 144, 135, 12, 133, 129, 125, 35, 124, 122, 134, 167, 119, 126, 135, 145, 96, 104, 118, 98, 125] ;
const CSO_CR= [25, 72, 96, 85, 86, 80, 105, 89, 99, 98, 80, 91, 86, 4, 69, 78, 59, 16, 57, 65, 69, 120, 68, 69, 86, 75, 55, 62, 66, 49, 77] ;
const NWEEKS= 31 ;
const YOY_TOT={u25:[222, 285, 268, 276, 123],c25:[149, 161, 167, 156, 78],t25:[73, 124, 101, 120, 45],u26:[288, 241, 264, 260, 173],c26:[153, 127, 140, 124, 102],t26:[135, 114, 124, 136, 71]};
const YOY_NOL={u25:[118, 147, 143, 144, 72],c25:[77, 74, 86, 74, 45],t25:[41, 73, 57, 70, 27],u26:[150, 147, 151, 134, 103],c26:[75, 73, 72, 61, 56],t26:[75, 74, 79, 73, 47]};
const YOY_CSO={u25:[99, 131, 124, 128, 51],c25:[71, 86, 81, 81, 33],t25:[28, 45, 43, 47, 18],u26:[138, 94, 113, 126, 70],c26:[78, 54, 68, 63, 46],t26:[60, 40, 45, 63, 24]};

// ── SLIDE 1 — PORTADA ──
{
  const sl=pres.addSlide(); sl.background={color:C.navy};
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:0.35,h:5.625,fill:{color:C.teal}});
  sl.addText("CD MOVESA",{x:0.55,y:0.45,w:9,h:0.6,fontFace:FONT,fontSize:13,bold:true,color:C.teal2,charSpacing:5,margin:0});
  sl.addText("Análisis de Resultados",{x:0.55,y:1.05,w:9,h:0.9,fontFace:FONT,fontSize:38,bold:true,color:C.white,margin:0});
  sl.addText("Julio 2026",{x:0.55,y:1.90,w:9,h:0.85,fontFace:FONT,fontSize:46,bold:true,color:C.gold,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.55,y:2.82,w:5.5,h:0.03,fill:{color:C.teal2}});
  sl.addText("Comparativo Julio 2025 vs Julio 2026 y Junio 2026 · Picos Semanales y Plan Estratégico Agosto 2026",{x:0.55,y:2.92,w:8.7,h:0.45,fontFace:FONT,fontSize:12.5,color:C.teal2,margin:0});
  sl.addText([{text:"Alcance: ",options:{bold:true,color:C.gray2}},{text:"Total y Mismas Tiendas, Crédito y Contado, Picos Semanales, Regiones NOL/CSO,\nMix de Producto, Tiendas Críticas y Plan de Acción Agosto 2026.",options:{color:"9FB3C8"}}],{x:0.55,y:3.50,w:8.8,h:0.95,fontFace:FONT,fontSize:11,margin:0});
  sl.addText("Julio 2026  ·  Documento Confidencial  ·  Dirección Comercial",{x:0.55,y:5.05,w:9,h:0.3,fontFace:FONT,fontSize:10,color:"9FB3C8",margin:0});
}

// ── SLIDE 2 — HALLAZGOS CLAVE (vs Julio 2025) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Hallazgos Clave de Julio 2026","Julio crece vs 2025 sostenido por contado, pero cede vs Junio al disiparse el efecto del 14° mes; el crédito sigue bajo presión.");
  const KW=2.22,KH=1.25,KX0=0.22;
  const r1=[
    {label:"Total CD Julio 2026",val:"1,226 unid",sub:"vs 1,174 en Julio 2025",pv:"+4.4%",pos:true},
    {label:"USD Total CD",val:"$2,097,294",sub:"vs $1,882,839 · Jul 2025",pv:"+11.4%",pos:true},
    {label:"Contado Total CD",val:"580 unid",sub:"vs 463 en Julio 2025",pv:"+25.3%",pos:true},
    {label:"Crédito Total CD",val:"646 unid",sub:"vs 711 en Julio 2025",pv:"−9.1%",pos:false},
  ];
  r1.forEach((k,i)=>kpiCard(sl,KX0+i*(KW+0.08),1.32,KW,KH,k));
  const r2=[
    {label:"Mismas Tiendas (46)",val:"1,134 unid",sub:"vs 1,145 · Jul 2025",pv:"−1.0%",pos:false},
    {label:"USD Crédito",val:"$1,002,201",sub:"vs $1,069,021",pv:"−6.3%",pos:false},
    {label:"Ticket Promedio",val:"$1,711",sub:"vs $1,604 · Jul 2025",pv:"+6.7%",pos:true},
    {label:"Tiendas Nuevas",val:"5 tiendas",sub:"92 unidades aportadas",pv:"+7.5%",pos:true},
  ];
  r2.forEach((k,i)=>kpiCard(sl,KX0+i*(KW+0.08),2.70,KW,KH,k));
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.08,w:9.56,h:1.25,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Lectura ejecutiva",{x:0.35,y:4.12,w:3,h:0.28,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  const b=[
    "Julio 2026 sube +4.4% en unidades y +11.4% en USD vs Julio 2025, pero baja −4.7% vs Junio: se normaliza tras el pico del 14° mes.",
    "El CONTADO sigue siendo el motor: +25.3% en unidades y +34.6% en USD vs 2025 — 5° mes consecutivo por encima del año anterior.",
    "El CRÉDITO retrocede −9.1% vs 2025 (y −13.4% en Mismas Tiendas): la baja colocación es el problema estructural persistente.",
    "El ticket sube a $1,711 (+6.7% vs 2025): se mantiene el mix de mayor valor aunque cae levemente vs Junio ($1,760).",
    "5 tiendas nuevas aportan 92 unidades. HERO +20.7%, Automática +56%, CFMOTO 2R +145%; Sport −36% y Trabajo −27% ceden.",
  ];
  sl.addText(b.map((t,i)=>({text:t,options:{bullet:true,breakLine:i<b.length-1,paraSpaceAfter:2}})),{x:0.35,y:4.42,w:9.3,h:0.85,fontFace:FONT,fontSize:8.5,color:C.slate,margin:0});
  pg(sl,2);
}

// ── SLIDE 3 — COMPARATIVO JUNIO vs JULIO (MoM) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Comparativo Junio vs Julio 2026","Julio desacelera ~5% frente a Junio al terminar la temporada del 14° mes, pero se mantiene sobre 2025.",C.teal);
  const stats=[
    {label:"Unidades",jun:"1,287",jul:"1,226",pv:"−4.7%"},
    {label:"USD Total",jun:"$2.265M",jul:"$2.097M",pv:"−7.4%"},
    {label:"Ticket Prom.",jun:"$1,760",jul:"$1,711",pv:"−2.8%"},
  ];
  stats.forEach((s,i)=>{ const x=0.22+i*3.22;
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.30,w:3.05,h:1.42,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.30,w:3.05,h:0.08,fill:{color:C.red}});
    sl.addText(s.label,{x,y:1.38,w:3.05,h:0.26,fontFace:FONT,fontSize:9,bold:true,color:C.gray,align:"center",margin:0});
    sl.addText([{text:"Jun ",options:{color:C.gray,fontSize:11}},{text:s.jun,options:{color:C.slate,bold:true,fontSize:15}},{text:"  →  ",options:{color:C.gray,fontSize:11}},{text:s.jul,options:{color:C.dark,bold:true,fontSize:17}}],{x,y:1.66,w:3.05,h:0.5,fontFace:FONT,align:"center",valign:"middle",margin:0});
    sl.addText(s.pv,{x,y:2.18,w:3.05,h:0.4,fontFace:FONT,fontSize:17,bold:true,color:C.red,align:"center",margin:0});
  });
  sl.addChart(pres.charts.BAR,[
    {name:"Junio 2026",labels:["Crédito u.","Contado u.","Créd USDk","Cont USDk"],values:[678,609,1102,1164]},
    {name:"Julio 2026",labels:["Crédito u.","Contado u.","Créd USDk","Cont USDk"],values:[646,580,1002,1095]},
  ],{x:0.2,y:2.85,w:5.0,h:2.5,barDir:"col",barGrouping:"clustered",chartColors:[C.teal2,C.teal],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:8,valAxisLabelColor:C.gray,valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},showLegend:true,legendPos:"b",legendFontSize:9,
    showTitle:true,title:"Unidades y USD (miles): Junio vs Julio",titleFontSize:9,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.35,y:2.85,w:4.45,h:2.5,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.35,y:2.85,w:0.07,h:2.5,fill:{color:C.teal}});
  sl.addText("Qué cambió de Junio a Julio",{x:5.55,y:2.92,w:4.1,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Normalización estacional: al pagarse el 14° mes en Junio, Julio retrocede en volumen (−4.7%) y valor (−7.4%), un patrón esperado.\n\n",options:{}},
    {text:"La baja es pareja: crédito −4.7% y contado −4.8% en unidades; el ticket cede solo −2.8%.\n\n",options:{}},
    {text:"Aun así, Julio 2026 queda por encima de Julio 2025 en unidades (+4.4%) y USD (+11.4%): la base de comparación anual sigue mejorando.",options:{bold:true,color:C.navy}},
  ],{x:5.55,y:3.26,w:4.1,h:2.0,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,3);
}

// ── SLIDE 4 — CRECIMIENTO POR ZONA ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Crecimiento por Zona — Julio 2026");
  sl.addChart(pres.charts.BAR,[
    {name:"Julio 2025",labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.u[2])},
    {name:"Junio 2026",labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.u[1])},
    {name:"Julio 2026",labels:ZSUM.map(z=>z.z),values:ZSUM.map(z=>z.u[0])},
  ],{x:0.2,y:1.05,w:5.7,h:4.15,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,C.teal2,C.teal],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:8,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showTitle:true,title:"Unidades por zona",titleFontSize:10,titleColor:C.navy});
  const rows=[[{text:"Zona"},{text:"Jul"},{text:"vs Jun"},{text:"vs Jul25"}].map(c=>({text:c.text,options:{bold:true,color:C.white,fill:C.navy,fontSize:9,align:"center"}}))];
  ZSUM.forEach((z,ri)=>{ const vm=pctTxt(z.u[0],z.u[1]),vy=pctTxt(z.u[0],z.u[2]);
    rows.push([
      {text:z.z,options:{fontSize:9,color:C.dark,fill:ri%2?"FFFFFF":"EEF3F9"}},
      {text:String(z.u[0]),options:{fontSize:9,align:"center",bold:true,color:C.dark,fill:ri%2?"FFFFFF":"EEF3F9"}},
      {text:vm,options:{fontSize:9,align:"center",color:vm.startsWith("+")?C.green:C.red,bold:true,fill:ri%2?"FFFFFF":"EEF3F9"}},
      {text:vy,options:{fontSize:9,align:"center",color:vy.startsWith("+")?C.green:C.red,bold:true,fill:ri%2?"FFFFFF":"EEF3F9"}},
    ]);
  });
  sl.addTable(rows,{x:6.05,y:1.15,w:3.75,colW:[1.35,0.7,0.85,0.85],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.32,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.05,y:3.95,w:3.75,h:1.35,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Conclusión",{x:6.18,y:3.99,w:3,h:0.26,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText("NORTE1 sorprende: +63% vs 2025 (aunque −12% vs Junio). CSO1 sigue arriba (+17% vs 2025) tras el pico de Comayagua. CSO2 recupera +10% vs Junio. NORTE2 y SUR ceden frente a 2025. Zonas según SUC_ZONA del SP (igual que el portal).",{x:6.18,y:4.26,w:3.5,h:1.0,fontFace:FONT,fontSize:8,color:C.slate,margin:0});
  pg(sl,4);
}

// ── SLIDE 5 — RESUMEN NOL ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Resumen Región NOL — Julio 2026","Norte, Occidente y Litoral: +9.8% vs Julio 2025. Contado +29.9%; crédito −5.3%. Cede −4.1% vs Junio.",NOL_COLOR);
  const cards=[
    {label:"Total NOL Julio",val:"685 unid",sub:"vs 624 · Jul 2025",pv:"+9.8%",pos:true},
    {label:"Crédito NOL",val:"337 unid",sub:"vs 356 · Jul 2025",pv:"−5.3%",pos:false},
    {label:"Contado NOL",val:"348 unid",sub:"vs 268 · Jul 2025",pv:"+29.9%",pos:true},
    {label:"USD NOL (Julio)",val:"$1.17M",sub:"mejor región del mes",pv:"−7.6% vs Jun",pos:false},
  ];
  cards.forEach((k,i)=>kpiCard(sl,0.22+i*2.40,1.32,2.28,1.25,k));
  sl.addText("Top Tiendas NOL — Julio 2026",{x:0.3,y:2.72,w:5,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:NOL_COLOR,margin:0});
  const top=[["Tienda","Zona","Jul","Cr","Ct","vsJun"],
    ["SPS Las Acacias","NORTE2","91","49","42","+6"],
    ["SPS Principal","NORTE2","71","41","30","−1"],
    ["Progreso","NORTE1","39","19","20","+2"],
    ["La Ceiba","LITORAL","34","17","17","−8"],
    ["Santa Cruz Yojoa","NORTE1","24","10","14","−7"],
    ["Gracias","OCCIDENTE","24","10","14","−6"],
    ["Sta Rosa de Copán","OCCIDENTE","19","5","14","+9"]];
  const tr=top.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?NOL_COLOR:(ri%2?"FFFFFF":"EEF3F9"),align:ci===0?"left":"center"}})));
  sl.addTable(tr,{x:0.22,y:3.02,w:5.0,colW:[1.75,1.0,0.6,0.55,0.55,0.6],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.29,valign:"middle"});
  sl.addText("Tiendas Críticas NOL (caída YoY)",{x:5.45,y:2.72,w:4.3,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:C.red,margin:0});
  const dec=[["Tienda","J26","J25","Dif","Cr26","Cr25"],
    ["SPS Principal","71","88","−17","41","54"],
    ["Villanueva","10","27","−17","3","18"],
    ["KTM","0","12","−12","0","7"],
    ["Choloma","22","34","−12","12","18"],
    ["SPS Las Acacias","91","102","−11","49","60"],
    ["Roatán","19","28","−9","10","17"]];
  const dr=dec.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===3&&ri>0?C.red:C.dark),fill:ri===0?C.red:(ri%2?"FFFFFF":"FBEEEE"),align:ci===0?"left":"center"}})));
  sl.addTable(dr,{x:5.45,y:3.02,w:4.33,colW:[1.63,0.6,0.6,0.55,0.5,0.45],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.29,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.62,fill:{color:"FBEEEE"},line:{color:"E9C6C6"}});
  sl.addText([{text:"Alerta NORTE2: ",options:{bold:true,color:C.red,fontSize:9}},{text:"Principal, Acacias, Villanueva, Choloma y KTM concentran la caída de crédito de la región. La colocación en Norte 2 sigue erosionándose vs 2025.",options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.99,w:9.3,h:0.54,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,5);
}

// ── SLIDE 6 — RESUMEN CSO ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Resumen Región CSO — Julio 2026","Centro, Sur y Oriente: +1.5% vs Julio 2025. Contado +28.2%; crédito −12.2%. Cede −5.6% vs Junio.",CSO_COLOR);
  const cards=[
    {label:"Total CSO Julio",val:"541 unid",sub:"vs 533 · Jul 2025",pv:"+1.5%",pos:true},
    {label:"Crédito CSO",val:"309 unid",sub:"vs 352 · Jul 2025",pv:"−12.2%",pos:false},
    {label:"Contado CSO",val:"232 unid",sub:"vs 181 · Jul 2025",pv:"+28.2%",pos:true},
    {label:"USD CSO (Julio)",val:"$0.92M",sub:"−7.2% vs Junio",pv:"−7.2% vs Jun",pos:false},
  ];
  cards.forEach((k,i)=>kpiCard(sl,0.22+i*2.40,1.32,2.28,1.25,k));
  sl.addText("Top Tiendas CSO — Julio 2026",{x:0.3,y:2.72,w:5,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:CSO_COLOR,margin:0});
  const top=[["Tienda","Zona","Jul","Cr","Ct","vsJun"],
    ["Comayagua","CSO1","70","41","29","−26"],
    ["TGU Miramontes","CSO2","49","25","24","+5"],
    ["Danlí","CSO2","37","27","10","−3"],
    ["Choluteca","SUR","35","25","10","+1"],
    ["Suyapa","CSO2","34","13","21","+15"],
    ["Juticalpa","CSO1","33","18","15","+2"],
    ["Siguatepeque","CSO1","27","9","18","−8"]];
  const tr=top.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?CSO_COLOR:(ri%2?"FFFFFF":"EAF3F0"),align:ci===0?"left":"center"}})));
  sl.addTable(tr,{x:0.22,y:3.02,w:5.0,colW:[1.75,1.0,0.6,0.55,0.55,0.6],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.29,valign:"middle"});
  sl.addText("Tiendas Críticas CSO (caída YoY)",{x:5.45,y:2.72,w:4.3,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:C.red,margin:0});
  const dec=[["Tienda","J26","J25","Dif","Cr26","Cr25"],
    ["TGU Santa Fe","9","29","−20","4","20"],
    ["Monjarás","9","28","−19","5","25"],
    ["Trojes","17","35","−18","13","27"],
    ["La Esperanza","18","33","−15","8","14"],
    ["San Lorenzo","23","30","−7","17","21"],
    ["Choluteca","35","40","−5","25","25"]];
  const dr=dec.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===3&&ri>0?C.red:C.dark),fill:ri===0?C.red:(ri%2?"FFFFFF":"FBEEEE"),align:ci===0?"left":"center"}})));
  sl.addTable(dr,{x:5.45,y:3.02,w:4.33,colW:[1.63,0.6,0.6,0.55,0.5,0.45],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.29,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.62,fill:{color:"FBEEEE"},line:{color:"E9C6C6"}});
  sl.addText([{text:"Alerta CSO2 + Sur: ",options:{bold:true,color:C.red,fontSize:9}},{text:"TGU Santa Fe, Trojes y Monjarás siguen entre las mayores caídas de crédito del país, tanto vs 2025 como en el acumulado. Oriente y Sur son el foco crítico.",options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.99,w:9.3,h:0.54,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,6);
}

// ── SLIDE 7 — PICOS SEMANALES POR TIPO DE VENTA (Julio) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Ventas Semanales por Tipo de Venta — Julio","Semana del mes (S1=1–7 … S5=29–31). Arranque fuerte y repunte de cierre; el crédito sostiene ~50% del mix.",C.teal);
  const labels=["S1","S2","S3","S4","S5"];
  sl.addChart(pres.charts.BAR,[
    {name:"Crédito",labels,values:YOY_TOT.c26},
    {name:"Contado",labels,values:YOY_TOT.t26},
  ],{x:0.2,y:1.28,w:6.35,h:3.55,barDir:"col",barGrouping:"stacked",chartColors:[C.teal,C.gold],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},showLegend:true,legendPos:"b",legendFontSize:9,
    showTitle:true,title:"Unidades por semana — Crédito + Contado (Julio 2026)",titleFontSize:10,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.7,y:1.28,w:3.1,h:1.6,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.7,y:1.28,w:3.1,h:0.07,fill:{color:C.teal}});
  sl.addText("Semana pico — S1 (1–7 jul)",{x:6.82,y:1.36,w:2.9,h:0.24,fontFace:FONT,fontSize:9.5,bold:true,color:C.navy,margin:0});
  sl.addText([{text:"288 unid\n",options:{bold:true,fontSize:15,color:C.dark}},{text:"Crédito 153 (53%) · Contado 135\n",options:{fontSize:9,color:C.gray}},{text:"Arranque fuerte con el remanente del aguinaldo.",options:{italic:true,fontSize:8.5,color:C.slate}}],{x:6.82,y:1.62,w:2.9,h:1.2,fontFace:FONT,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.7,y:3.0,w:3.1,h:1.55,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.7,y:3.0,w:3.1,h:0.07,fill:{color:C.gold}});
  sl.addText("Repunte de cierre",{x:6.82,y:3.08,w:2.9,h:0.24,fontFace:FONT,fontSize:9.5,bold:true,color:C.navy,margin:0});
  sl.addText([{text:"S31 (26–31 jul): 291 u",options:{bold:true,fontSize:11,color:C.dark}},{text:" — mejor semana ISO del mes.\n",options:{fontSize:9,color:C.gray}},{text:"El medio de mes (S2/S4) es el más suave, típico post-aguinaldo.",options:{italic:true,fontSize:8.5,color:C.slate}}],{x:6.82,y:3.34,w:2.9,h:1.15,fontFace:FONT,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.62,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText([{text:"Lectura: ",options:{bold:true,color:C.navy,fontSize:9}},{text:"Julio mantiene un ritmo estable (~250 u/semana) sin el pico único de crédito que dio la promo en Mayo; el crédito aporta la mitad del volumen semanal, sin repuntes extraordinarios.",options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.99,w:9.3,h:0.54,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,7);
}

// ── Helper línea semanal por región (Ene-Jul) ──
function weeklyRegionSlide(title,color,U,Cr,picoTxt,tendTxt,pgn){
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.72,fill:{color:color}});
  sl.addText(title,{x:0.35,y:0,w:8.8,h:0.72,fontFace:FONT,fontSize:15,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText(pgn+" / "+TP,{x:9.2,y:0,w:0.7,h:0.72,fontFace:FONT,fontSize:8,color:C.teal2,align:"right",valign:"middle",margin:0});
  const lab=Array.from({length:NWEEKS},(_,i)=>"S"+(i+1));
  sl.addChart(pres.charts.LINE,[
    {name:"Unidades Total",labels:lab,values:U},
    {name:"Crédito",labels:lab,values:Cr},
  ],{x:0.22,y:0.78,w:9.56,h:3.85,chartColors:[color,C.amber],lineSize:2,lineDataSymbol:"none",
    valAxisMinVal:0,valAxisMaxVal:250,valAxisMajorUnit:50,valAxisLabelFontSize:8,catAxisLabelFontSize:6.5,
    showLegend:true,legendPos:"b",legendFontSize:9,showTitle:false,plotAreaBorderColor:"E2E8F0",valGridLine:{style:"solid",color:"E2E8F0",size:0.5}});
  const meses=[{l:"ENE",x:0.55,w:1.42},{l:"FEB",x:2.01,w:1.14},{l:"MAR",x:3.18,w:1.42},{l:"ABR",x:4.64,w:1.14},{l:"MAY",x:5.81,w:1.14},{l:"JUN",x:6.98,w:1.42},{l:"JUL",x:8.44,w:1.14}];
  meses.forEach(m=>{ sl.addShape(pres.shapes.RECTANGLE,{x:m.x,y:4.68,w:m.w,h:0.20,fill:{color:"D1D9E6"},line:{color:"B0BEC5",width:0.5}});
    sl.addText(m.l,{x:m.x,y:4.68,w:m.w,h:0.20,fontFace:FONT,fontSize:7,bold:true,color:color,align:"center",valign:"middle",margin:0}); });
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.62,fill:{color:"E8F0FB"},line:{color:"B0C4DE",width:0.5}});
  sl.addText([{text:"Pico: ",options:{bold:true,color:color,fontSize:9}},{text:picoTxt+"    ",options:{color:C.dark,fontSize:9}},{text:"Julio: ",options:{bold:true,color:C.green,fontSize:9}},{text:tendTxt,options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.99,w:9.3,h:0.54,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,pgn);
}
weeklyRegionSlide("Tendencia Semanal Región NOL — Unidades y Crédito Ene-Jul 2026",NOL_COLOR,NOL_U,NOL_CR,"S8 190 unid","4 semanas estables (S27-S31); crédito sin repuntes",8);
weeklyRegionSlide("Tendencia Semanal Región CSO — Unidades y Crédito Ene-Jul 2026",CSO_COLOR,CSO_U,CSO_CR,"S7 187 unid","recuperación moderada; crédito por debajo de 2025",9);

// ── Helper anexo semanal YoY ──
function yoySlide(title,color,D,tot25,tot26,narr,pgn){
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,title,"Semanas por día del mes: S1=1–7 · S2=8–14 · S3=15–21 · S4=22–28 · S5=29–31",color);
  const lab=["S1","S2","S3","S4","S5"];
  sl.addChart(pres.charts.BAR,[
    {name:"Julio 2025",labels:lab,values:D.u25},
    {name:"Julio 2026",labels:lab,values:D.u26},
  ],{x:0.2,y:1.28,w:5.05,h:3.35,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,color],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},showLegend:true,legendPos:"b",legendFontSize:9,
    showValue:true,dataLabelFontSize:8,dataLabelColor:C.dark,showTitle:true,title:"Unidades por semana — 2025 vs 2026",titleFontSize:10,titleColor:C.navy});
  const head=["Sem","25·U","25·Cr","25·Ct","26·U","26·Cr","26·Ct"];
  const T=[head.map(h=>({text:h,options:{fontSize:8.5,bold:true,color:C.white,fill:color,align:"center"}}))];
  for(let i=0;i<5;i++){ const bg=i%2?"FFFFFF":"EEF3F9";
    T.push([
      {text:lab[i],options:{fontSize:8.5,bold:true,color:C.dark,align:"center",fill:bg}},
      {text:String(D.u25[i]),options:{fontSize:8.5,color:C.gray,align:"center",fill:bg}},
      {text:String(D.c25[i]),options:{fontSize:8.5,color:C.gray,align:"center",fill:bg}},
      {text:String(D.t25[i]),options:{fontSize:8.5,color:C.gray,align:"center",fill:bg}},
      {text:String(D.u26[i]),options:{fontSize:8.5,bold:true,color:C.dark,align:"center",fill:bg}},
      {text:String(D.c26[i]),options:{fontSize:8.5,color:C.teal,align:"center",fill:bg}},
      {text:String(D.t26[i]),options:{fontSize:8.5,color:C.gold,align:"center",fill:bg}},
    ]);
  }
  T.push([{text:"Total",options:{fontSize:8.5,bold:true,color:C.white,fill:C.navy,align:"center"}},
    {text:String(tot25),options:{fontSize:8.5,bold:true,color:C.white,fill:C.navy,align:"center"}},{text:"",options:{fill:C.navy}},{text:"",options:{fill:C.navy}},
    {text:String(tot26),options:{fontSize:8.5,bold:true,color:C.white,fill:C.navy,align:"center"}},{text:"",options:{fill:C.navy}},{text:"",options:{fill:C.navy}}]);
  sl.addTable(T,{x:5.4,y:1.28,w:4.4,colW:[0.62,0.63,0.63,0.63,0.63,0.63,0.63],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  sl.addText([{text:"U",options:{bold:true}},{text:"=unidades  ",options:{}},{text:"Cr",options:{bold:true,color:C.teal}},{text:"=crédito  ",options:{}},{text:"Ct",options:{bold:true,color:C.gold}},{text:"=contado",options:{}}],{x:5.4,y:3.28,w:4.4,h:0.22,fontFace:FONT,fontSize:7.5,color:C.gray,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.4,y:3.6,w:4.4,h:1.7,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Lectura",{x:5.52,y:3.64,w:3,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText(narr.map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:4}})),{x:5.52,y:3.9,w:4.2,h:1.35,fontFace:FONT,fontSize:8.5,color:C.slate,margin:0});
  pg(sl,pgn);
}
yoySlide("Anexo — Semanal Total CD: Julio 2025 vs 2026",C.teal,YOY_TOT,1174,1226,[
  "Julio 2026 supera a 2025 en el total (+4.4%), impulsado por S1 (arranque) y S5 (cierre).",
  "El medio de mes (S2, S4) queda por debajo de 2025 en crédito.",
  "El motor es el CONTADO: crece en todas las semanas (S1 73→135, S5 45→71).",
],18===18?10:10);
yoySlide("Anexo — Semanal Región NOL: Julio 2025 vs 2026",NOL_COLOR,YOY_NOL,624,685,[
  "NOL crece +9.8% vs 2025, con S1 y S5 como semanas fuertes.",
  "El crédito cae casi todas las semanas (S3 86→72, S4 74→61).",
  "El contado sostiene el crecimiento (S1 41→75).",
],11);
yoySlide("Anexo — Semanal Región CSO: Julio 2025 vs 2026",CSO_COLOR,YOY_CSO,533,541,[
  "CSO apenas crece +1.5%; S2 y S3 caen frente a 2025.",
  "Alerta crédito: baja cada semana media del mes (S2 86→54, S3 81→68).",
  "El contado compensa (S1 28→60), sosteniendo el total.",
],12);

// ── SLIDE 13 — CONTADO Y CRÉDITO ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Contado y Crédito — El Mix de Julio","El contado se consolida (+25% YoY); el crédito cae en unidades y en valor: la colocación no repunta.",C.teal);
  const stats=[
    {label:"Contado Total",val:"580",sub:"unidades",pct:"+25.3%",ctx:"vs 463 · Jul 2025",pos:true},
    {label:"USD Contado",val:"$1.10M",sub:"generados",pct:"+34.6%",ctx:"vs $814K · Jul 2025",pos:true},
    {label:"USD Crédito",val:"$1.00M",sub:"generados",pct:"−6.3%",ctx:"crédito −9.1% en unid",pos:false},
  ];
  stats.forEach((s,i)=>{ const x=0.22+i*3.22;
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.30,w:3.05,h:1.55,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.30,w:3.05,h:0.08,fill:{color:s.pos?C.green:C.red}});
    sl.addText(s.label,{x,y:1.40,w:3.05,h:0.28,fontFace:FONT,fontSize:9,bold:true,color:C.gray,align:"center",margin:0});
    sl.addText(s.val,{x,y:1.65,w:3.05,h:0.52,fontFace:FONT,fontSize:30,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(s.sub,{x,y:2.15,w:3.05,h:0.20,fontFace:FONT,fontSize:10,color:C.gray,align:"center",margin:0});
    sl.addText(s.pct,{x,y:2.37,w:3.05,h:0.28,fontFace:FONT,fontSize:16,bold:true,color:s.pos?C.green:C.red,align:"center",margin:0});
    sl.addText(s.ctx,{x,y:2.64,w:3.05,h:0.18,fontFace:FONT,fontSize:8,color:C.gray,align:"center",margin:0});
  });
  sl.addChart(pres.charts.BAR,[
    {name:"Julio 2025",labels:["Contado","Crédito"],values:[463,711]},
    {name:"Julio 2026",labels:["Contado","Crédito"],values:[580,646]},
  ],{x:0.2,y:2.95,w:4.5,h:2.4,barDir:"col",barGrouping:"clustered",chartColors:[C.teal2,C.teal],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showValue:true,dataLabelFontSize:10,dataLabelColor:C.dark,
    showTitle:true,title:"Unidades: Contado vs Crédito (YoY)",titleFontSize:10,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:4.9,y:2.95,w:4.9,h:2.4,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:4.9,y:2.95,w:0.07,h:2.4,fill:{color:C.teal}});
  sl.addText("¿Por qué es relevante?",{x:5.1,y:3.02,w:4.5,h:0.30,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"El contado ya es tendencia: 5° mes consecutivo por encima de 2025. Mejora el perfil de riesgo, pero desplaza a la colocación de crédito.\n\n",options:{}},
    {text:"El crédito cae en unidades (−9.1%) y en USD (−6.3%): a diferencia de Junio, ahora ni el ticket lo compensa.\n\n",options:{}},
    {text:"En Mismas Tiendas el crédito cae −13.4%: es el punto estructural a atacar en Agosto con una promo de prima.",options:{bold:true,color:C.navy}},
  ],{x:5.1,y:3.36,w:4.6,h:1.95,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,13);
}

// ── SLIDE 14 — VENTAS TOTALES: TIENDAS MADURAS ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Ventas Totales: Tiendas Maduras","Mismas Tiendas (46 activas en Jul 2025 y 2026): el volumen orgánico queda plano; el crecimiento del total viene de tiendas nuevas y del contado.");
  const cards=[
    {label:"Total Mismas Tds.",val:"1,134 unid",sub:"vs 1,145 · Jul 2025",pv:"−1.0%",pos:false},
    {label:"Contado Mismas",val:"527 unid",sub:"vs 444 · Jul 2025",pv:"+18.7%",pos:true},
    {label:"Crédito Mismas",val:"607 unid",sub:"vs 701 · Jul 2025",pv:"−13.4%",pos:false},
  ];
  cards.forEach((k,i)=>kpiCard(sl,0.22+i*2.45,1.32,2.33,1.2,k));
  sl.addShape(pres.shapes.RECTANGLE,{x:7.55,y:1.32,w:2.23,h:1.2,fill:{color:"EAF3F0"},line:{color:C.teal}});
  sl.addText("TIENDAS NUEVAS",{x:7.6,y:1.4,w:2.13,h:0.24,fontFace:FONT,fontSize:8.5,bold:true,color:CSO_COLOR,align:"center",margin:0});
  sl.addText("5 tiendas · 92 u",{x:7.6,y:1.66,w:2.13,h:0.35,fontFace:FONT,fontSize:15,bold:true,color:C.green,align:"center",margin:0});
  sl.addText("aportan el crecimiento que\nlas maduras no dan",{x:7.6,y:2.04,w:2.13,h:0.4,fontFace:FONT,fontSize:8,color:C.slate,align:"center",margin:0});
  const ZMIS=[{z:"CSO1",j26:202,j25:192},{z:"NORTE2",j26:220,j25:257},{z:"CSO2",j26:206,j25:211},{z:"LITORAL",j26:158,j25:152},{z:"NORTE1",j26:106,j25:92},{z:"OCCIDENTE",j26:131,j25:111},{z:"SUR",j26:111,j25:130}];
  sl.addChart(pres.charts.BAR,[
    {name:"Julio 2025",labels:ZMIS.map(z=>z.z),values:ZMIS.map(z=>z.j25)},
    {name:"Julio 2026",labels:ZMIS.map(z=>z.z),values:ZMIS.map(z=>z.j26)},
  ],{x:0.2,y:2.7,w:6.0,h:2.6,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,C.teal],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:8,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showValue:true,dataLabelFontSize:8,dataLabelColor:C.dark,
    showTitle:true,title:"Unidades totales por zona — Mismas Tiendas (YoY)",titleFontSize:10,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.35,y:2.7,w:3.45,h:2.6,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.35,y:2.7,w:0.07,h:2.6,fill:{color:C.teal}});
  sl.addText("Hallazgos",{x:6.5,y:2.77,w:3,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Las tiendas maduras venden casi lo mismo que en 2025 (−1.0%): no hay crecimiento orgánico de volumen.\n\n",options:{}},
    {text:"Crecen: ",options:{bold:true,color:C.green}},{text:"Occidente +18%, Norte 1 +15%, CSO1 +5%, Litoral +4%.\n",options:{}},
    {text:"Caen: ",options:{bold:true,color:C.red}},{text:"Sur −15%, Norte 2 −14%, CSO2 −2%.\n\n",options:{}},
    {text:"El +4.4% del total CD proviene de 5 tiendas nuevas y del contado, no de las maduras.",options:{bold:true,color:C.navy}},
  ],{x:6.5,y:3.1,w:3.2,h:2.15,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,14);
}

// ── SLIDE 14 — CRÉDITO BAJO PRESIÓN ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Crédito: Presión en Tiendas Maduras","Mismas Tiendas: crédito −13.4% YoY. La colocación es el problema estructural del semestre.");
  const cards=[
    {label:"Crédito Mismas Tds.",val:"607 unid",sub:"vs 701 · Jul 2025",pv:"−13.4%",pos:false},
    {label:"Crédito Total CD",val:"646 unid",sub:"vs 711 · Jul 2025",pv:"−9.1%",pos:false},
    {label:"USD Crédito",val:"$1.00M",sub:"vs $1.07M · Jul 2025",pv:"−6.3%",pos:false},
  ];
  cards.forEach((k,i)=>kpiCard(sl,0.22+i*2.45,1.32,2.33,1.2,k));
  sl.addShape(pres.shapes.RECTANGLE,{x:7.55,y:1.32,w:2.23,h:1.2,fill:{color:"FBEEEE"},line:{color:C.red}});
  sl.addText("ZONAS CRÍTICAS",{x:7.6,y:1.4,w:2.13,h:0.24,fontFace:FONT,fontSize:8.5,bold:true,color:C.red,align:"center",margin:0});
  sl.addText("SUR / NORTE2 / LITORAL",{x:7.6,y:1.66,w:2.13,h:0.35,fontFace:FONT,fontSize:12,bold:true,color:C.red,align:"center",margin:0});
  sl.addText("Crédito −21% / −19% / −18% vs 2025",{x:7.6,y:2.04,w:2.13,h:0.4,fontFace:FONT,fontSize:8,color:C.slate,align:"center",margin:0});
  sl.addChart(pres.charts.BAR,[
    {name:"Crédito Jul25",labels:["NORTE2","CSO2","CSO1","LITORAL","SUR","NORTE1","OCC"],values:[160,137,121,97,94,60,39]},
    {name:"Crédito Jul26",labels:["NORTE2","CSO2","CSO1","LITORAL","SUR","NORTE1","OCC"],values:[129,126,109,80,74,86,42]},
  ],{x:0.2,y:2.7,w:6.0,h:2.6,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,C.teal],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:8,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showValue:true,dataLabelFontSize:8,dataLabelColor:C.dark,
    showTitle:true,title:"Unidades de crédito por zona (YoY)",titleFontSize:10,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.35,y:2.7,w:3.45,h:2.6,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:6.35,y:2.7,w:0.07,h:2.6,fill:{color:C.red}});
  sl.addText("Hallazgos",{x:6.5,y:2.77,w:3,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Crecen en crédito vs 2025 solo NORTE1 (+43%) y Occidente (+8%).\n\n",options:{}},
    {text:"SUR es la peor (−21%), seguida de NORTE2 (−19%) y Litoral (−18%).\n\n",options:{}},
    {text:"Recomendación: reactivar una promo de prima estilo «Semana del 10%» (SKG) en Agosto, priorizando SUR, NORTE2 y CSO2.",options:{bold:true,color:C.navy}},
  ],{x:6.5,y:3.1,w:3.2,h:2.15,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,15);
}

// ── SLIDE 15 — TENDENCIA MENSUAL Ene-Jul ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Tendencia Mensual Ene–Jul 2026 vs 2025");
  const meses=["Ene","Feb","Mar","Abr","May","Jun","Jul"];
  sl.addChart(pres.charts.LINE,[
    {name:"Total 2025",labels:meses,values:[1126,1196,1284,1052,1083,1130,1174]},
    {name:"Total 2026",labels:meses,values:[1271,1322,1379,1069,1284,1287,1226]},
  ],{x:0.2,y:1.05,w:5.0,h:4.2,chartColors:[C.gray,C.teal],lineSize:2.5,lineDataSymbol:"circle",lineDataSymbolSize:6,
    valAxisMinVal:900,valAxisMaxVal:1450,valAxisMajorUnit:100,valAxisLabelFontSize:8,catAxisLabelFontSize:9,
    showLegend:true,legendPos:"b",legendFontSize:9,showTitle:true,title:"Unidades totales por mes",titleFontSize:10,titleColor:C.navy,valGridLine:{style:"solid",color:"E2E8F0",size:0.5}});
  sl.addChart(pres.charts.BAR,[
    {name:"Crédito",labels:meses,values:[658,718,729,518,661,678,646]},
    {name:"Contado",labels:meses,values:[613,604,650,551,623,609,580]},
  ],{x:5.35,y:1.05,w:4.45,h:4.2,barDir:"col",barGrouping:"stacked",chartColors:[C.teal,C.gold],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},showLegend:true,legendPos:"b",legendFontSize:9,
    showTitle:true,title:"Mix Crédito / Contado por mes",titleFontSize:10,titleColor:C.navy});
  pg(sl,16);
}

// ── SLIDE 16 — MIX DE PRODUCTO ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Mix de Producto — Marcas y Modelos Julio 2026");
  sl.addText("Top 10 Modelos Julio 2026",{x:0.3,y:1.0,w:5,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  const mod=[["#","Modelo","Segmento","Uds"],
    ["1","SX2","Todoterreno","71"],["2","ZIGO","Automática","64"],["3","Terra180","Cuatrimoto","60"],
    ["4","ECO DELUXE","HERO","59"],["5","MG150-7S","Trabajo","57"],["6","SX1","Todoterreno","50"],
    ["7","NITRO150S","Trabajo","48"],["8","300 PRO","Todoterreno","44"],["9","XY200GY-8","Todoterreno","39"],["10","HUNK125R","HERO","37"]];
  const mr=mod.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:9,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?C.navy:(ri%2?"FFFFFF":"EEF3F9"),align:ci===0||ci===3?"center":"left"}})));
  sl.addTable(mr,{x:0.22,y:1.32,w:4.6,colW:[0.5,1.7,1.6,0.8],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.34,valign:"middle"});
  sl.addChart(pres.charts.BAR,[
    {name:"Julio 2025",labels:["Todoterr.","HERO","Cuatrim.","Automát.","Trabajo","Sport","KTM","CFMOTO2R"],values:[271,135,139,87,175,176,65,31]},
    {name:"Julio 2026",labels:["Todoterr.","HERO","Cuatrim.","Automát.","Trabajo","Sport","KTM","CFMOTO2R"],values:[270,163,158,136,128,113,80,76]},
  ],{x:5.0,y:1.05,w:4.8,h:3.05,barDir:"bar",barGrouping:"clustered",chartColors:[C.gray2,C.teal],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:8,valAxisLabelColor:C.gray,valAxisLabelFontSize:8,
    valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},showLegend:true,legendPos:"b",legendFontSize:8,
    showTitle:true,title:"Unidades por segmento (YoY)",titleFontSize:10,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.0,y:4.22,w:4.8,h:1.1,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Análisis del Mix",{x:5.13,y:4.26,w:3,h:0.26,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText([{text:"Ganadores: ",options:{bold:true,color:C.green,fontSize:8.5}},{text:"CFMOTO 2R +145%, Automática +56%, KTM +23%, HERO +21%, Cuatrimoto +14%.  ",options:{color:C.slate,fontSize:8.5}},{text:"Perdedores: ",options:{bold:true,color:C.red,fontSize:8.5}},{text:"Sport −36% y Trabajo −27%; Todoterreno estable. El mix sigue premiumizándose.",options:{color:C.slate,fontSize:8.5}}],{x:5.13,y:4.52,w:4.55,h:0.75,fontFace:FONT,margin:0});
  pg(sl,17);
}

// ── SLIDE 17 — CONTEXTO ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Contexto: Julio, Mes de Normalización","Tras el pico estacional del 14° mes en Junio, Julio regresa a un ritmo base; el crédito no repunta solo.",C.teal);
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.3,w:4.7,h:3.95,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.3,w:4.7,h:0.55,fill:{color:C.gold}});
  sl.addText("Efecto estacional",{x:0.35,y:1.3,w:4.45,h:0.55,fontFace:FONT,fontSize:11.5,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    {text:"Sin aguinaldo: ",options:{bold:true}},{text:"el 14° mes se pagó en Junio; en Julio se agota ese poder de compra extra y el volumen baja −4.7%.\n\n",options:{}},
    {text:"Arranque y cierre: ",options:{bold:true}},{text:"S1 (remanente de aguinaldo, 288 u) y S31 (291 u) son los picos; el medio de mes es el más suave.\n\n",options:{}},
    {text:"Aun así, +4.4% vs 2025: ",options:{bold:true}},{text:"la tendencia anual sigue positiva, sostenida por el contado.",options:{}},
  ],{x:0.4,y:1.95,w:4.35,h:3.2,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.3,w:4.7,h:3.95,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.3,w:4.7,h:0.55,fill:{color:C.red}});
  sl.addText("El reto: crédito",{x:5.21,y:1.3,w:4.45,h:0.55,fontFace:FONT,fontSize:11.5,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    {text:"Colocación en baja: ",options:{bold:true}},{text:"el crédito cae −9.1% vs 2025 y −13.4% en Mismas Tiendas; sin promoción no repunta.\n\n",options:{}},
    {text:"Lección de Mayo: ",options:{bold:true}},{text:"la promo SKG del 10% de prima disparó la colocación (S22: 64% crédito). Es la palanca más efectiva.\n\n",options:{}},
    {text:"Oportunidad Agosto: ",options:{bold:true,color:C.green}},{text:"reactivar una promo de prima focalizada en NORTE2, CSO2 y Sur para levantar el crédito en el mes valle.",options:{}},
  ],{x:5.21,y:1.95,w:4.35,h:3.2,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  pg(sl,18);
}

// ── SLIDE 18 — TIENDAS CRÍTICAS ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Tiendas Críticas — Foco Agosto 2026","Prioridad por caída sostenida (Junio→Julio y vs Julio 2025) y erosión de crédito.",C.red);
  sl.addText("Mayores caídas Junio → Julio",{x:0.3,y:1.02,w:5,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.red,margin:0});
  const mom=[["Tienda","Zona","Jun","Jul","Dif"],
    ["Comayagua","CSO1","96","70","−26"],["Town Center","NORTE2","23","8","−15"],["La Esperanza","CSO1","28","18","−10"],
    ["Yoro","NORTE1","30","20","−10"],["Morazán Yoro","NORTE1","23","13","−10"],["TGU Santa Fe","CSO2","18","9","−9"],
    ["Siguatepeque","CSO1","35","27","−8"],["La Ceiba","LITORAL","42","34","−8"]];
  const mr=mom.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===4&&ri>0?C.red:C.dark),fill:ri===0?C.slate:(ri%2?"FFFFFF":"F1F3F6"),align:ci===0?"left":"center"}})));
  sl.addTable(mr,{x:0.22,y:1.32,w:4.55,colW:[1.7,1.0,0.6,0.6,0.65],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.315,valign:"middle"});
  sl.addText("Mayores caídas vs Julio 2025",{x:5.25,y:1.02,w:5,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.red,margin:0});
  const yoy=[["Tienda","Zona","J26","J25","Dif"],
    ["TGU Santa Fe","CSO2","9","29","−20"],["Monjarás","SUR","9","28","−19"],["Trojes","CSO2","17","35","−18"],
    ["SPS Principal","NORTE2","71","88","−17"],["Villanueva","NORTE2","10","27","−17"],["La Esperanza","CSO1","18","33","−15"],
    ["Choloma","NORTE2","22","34","−12"],["KTM","NORTE2","0","12","−12"]];
  const yr=yoy.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===4&&ri>0?C.red:C.dark),fill:ri===0?C.slate:(ri%2?"FFFFFF":"F1F3F6"),align:ci===0?"left":"center"}})));
  sl.addTable(yr,{x:5.25,y:1.32,w:4.55,colW:[1.7,0.95,0.6,0.6,0.7],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.315,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:3.95,w:9.56,h:1.4,fill:{color:"FBEEEE"},line:{color:"E9C6C6"}});
  sl.addText("Diagnóstico y prioridad",{x:0.35,y:3.99,w:4,h:0.26,fontFace:FONT,fontSize:10,bold:true,color:C.red,margin:0});
  sl.addText([
    {text:"1. CSO1 devuelve el pico de Junio: ",options:{bold:true,color:C.navy}},{text:"Comayagua (−26), La Esperanza y Siguatepeque normalizan tras el impulso del 14° mes; vigilar que no caigan por debajo de meta.\n",options:{}},
    {text:"2. NORTE2 erosiona crédito (crónico): ",options:{bold:true,color:C.navy}},{text:"Principal, Acacias, Villanueva, Choloma y KTM caen vs 2025 — foco de recuperación de colocación.\n",options:{}},
    {text:"3. CSO2 Oriente y SUR: ",options:{bold:true,color:C.navy}},{text:"TGU Santa Fe, Trojes y Monjarás siguen siendo las caídas más severas del país en crédito.",options:{}},
  ],{x:0.35,y:4.26,w:9.3,h:1.05,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,19);
}

// ── SLIDE 19 — PLAN DE ACCIÓN AGOSTO ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Plan de Acción — Agosto 2026","Recuperar crédito en el mes valle y sostener el contado.",NOL_COLOR);
  const cols=[
    {t:"1. Reactivar Crédito",c:C.teal,items:[
      "Promo de prima estilo «Semana del 10%» (SKG)",
      "Foco NORTE2, CSO2 y Sur (mayores caídas)",
      "Revisión semanal de solicitudes y tiempos SKG",
      "Meta: crédito CD ≥ 690 unid (revertir −9%)",
    ]},
    {t:"2. Tiendas Críticas",c:CSO_COLOR,items:[
      "TGU Santa Fe, Trojes, Monjarás (caída YoY)",
      "Sostener CSO1 tras normalización (Comayagua)",
      "NORTE2: recuperar colocación Principal/Acacias",
      "Cubrir vacantes y capacitación en crédito",
    ]},
    {t:"3. Sostener Volumen",c:NOL_COLOR,items:[
      "Mantener el motor de contado (precios entrada)",
      "Convertir tráfico de contado a crédito",
      "Empujar mix premium (CFMOTO 2R, KTM, HERO)",
      "Activación comercial: CRM + eventos de carpa",
    ]},
  ];
  cols.forEach((col,i)=>{ const x=0.22+i*3.23;
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.35,w:3.08,h:3.15,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.35,w:3.08,h:0.45,fill:{color:col.c}});
    sl.addText(col.t,{x:x+0.05,y:1.35,w:2.98,h:0.45,fontFace:FONT,fontSize:10,bold:true,color:C.white,align:"center",valign:"middle",margin:0});
    sl.addText(col.items.map(it=>({text:it,options:{bullet:{code:"2022"},breakLine:true,paraSpaceAfter:6}})),{x:x+0.12,y:1.95,w:2.85,h:2.45,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  });
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.7,w:9.56,h:0.6,fill:{color:C.navy}});
  sl.addText([{text:"Objetivo Agosto 2026:  ",options:{bold:true,color:C.gold,fontSize:11}},{text:"Total CD ≥ 1,250 unid  ·  Crédito ≥ 690  ·  recuperar colocación en NORTE2/CSO2/Sur  ·  sostener contado sobre 2025",options:{color:C.white,fontSize:11}}],{x:0.35,y:4.7,w:9.3,h:0.6,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,20);
}

// ── SLIDE 20 — CONCLUSIONES ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Conclusiones y Recomendaciones");
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:4.75,h:4.25,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:4.75,h:0.45,fill:{color:C.navy}});
  sl.addText("Conclusiones",{x:0.35,y:1.05,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    "Julio 2026 crece +4.4% en unidades y +11.4% en USD vs 2025, pero se normaliza vs Junio (−4.7%) al terminar la temporada del 14° mes.",
    "El contado es el motor sostenido (+25% YoY, 5° mes al alza); mejora el perfil de riesgo del portafolio.",
    "El crédito sigue en descenso: −9.1% total y −13.4% en Mismas Tiendas, sin repunte propio.",
    "CSO1 devuelve el pico de Junio; NORTE2 erosiona crédito de forma crónica; CSO2 y Sur son las caídas más severas.",
    "El mix se premiumiza (CFMOTO 2R, KTM, HERO, Automática) mientras Sport y Trabajo ceden.",
  ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:7}})),{x:0.4,y:1.6,w:4.45,h:3.6,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.05,w:4.7,h:4.25,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.05,w:4.7,h:0.45,fill:{color:C.teal}});
  sl.addText("Recomendaciones para Agosto",{x:5.21,y:1.05,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    "Reactivar una promo de prima estilo «Semana del 10%» (SKG) para levantar el crédito en el mes valle, priorizando NORTE2, CSO2 y Sur.",
    "Blindar las tiendas críticas: TGU Santa Fe, Trojes, Monjarás, Villanueva, Choloma con seguimiento semanal y acompañamiento.",
    "Sostener el motor de contado (precios de entrada, promotores) y convertir ese tráfico a crédito.",
    "Vigilar CSO1 tras la normalización de Comayagua para que no caiga por debajo de meta.",
    "Aprovechar el mix premium que crece sin descuidar la base de Trabajo y Todoterreno.",
  ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:7}})),{x:5.21,y:1.6,w:4.4,h:3.6,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  pg(sl,21);
}


// ═══════════════════════════════════════════════════════════════
// ANÁLISIS ESPECIAL — PROMO SKG 10% · HERO ECO DELUXE (16-31 Jul)
// ═══════════════════════════════════════════════════════════════
// SLIDE 21 — Impacto general
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Promo SKG 10% — HERO ECO DELUXE","Financiamiento del 10% de prima (perfiles formales e informales) · vigencia 16–31 Julio 2026.",C.teal);
  const cards=[
    {label:"Antes (1–15 jul)",val:"12 unid",sub:"9 crédito · 3 contado",pv:"base",pos:true},
    {label:"Durante promo (16–31)",val:"47 unid",sub:"vs 12 en la 1ª quincena",pv:"+292%",pos:true},
    {label:"Crédito en la promo",val:"91%",sub:"43 de 47 a crédito",pv:"+prima",pos:true},
    {label:"Total Julio 2026",val:"59 unid",sub:"récord del año (prom. ~25)",pv:"+228% vs Jun",pos:true},
  ];
  const KW=2.30,KX0=0.22;
  cards.forEach((k,i)=>kpiCard(sl,KX0+i*(KW+0.06),1.30,KW,1.28,k));
  sl.addChart(pres.charts.BAR,[
    {name:"Unidades",labels:["Ene","Feb","Mar","Abr","May","Jun","Jul"],values:[42,34,17,15,25,18,59]},
  ],{x:0.2,y:2.85,w:5.4,h:2.5,barDir:"col",chartColors:[C.teal],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:false,showValue:true,dataLabelFontSize:9,dataLabelColor:C.dark,showTitle:true,title:"ECO DELUXE — unidades por mes 2026",titleFontSize:10,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.75,y:2.85,w:4.05,h:2.5,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.75,y:2.85,w:0.07,h:2.5,fill:{color:C.teal}});
  sl.addText("Impacto de la promo",{x:5.9,y:2.92,w:3.7,h:0.3,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"El modelo casi cuadruplicó su ritmo: 12 → 47 unidades entre la 1ª y la 2ª quincena (+292%).\n\n",options:{}},
    {text:"El 80% de las ventas del mes (47 de 59) ocurrió durante la promo, y Julio se volvió el mejor mes del año para el ECO DELUXE.\n\n",options:{}},
    {text:"La palanca es el crédito: 91% de lo vendido en la promo fue a crédito — la prima del 10% activó colocación en un mes donde el crédito global cayó −9%.",options:{bold:true,color:C.navy}},
  ],{x:5.9,y:3.24,w:3.75,h:2.05,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,22);
}

// SLIDE 22 — Detalle semanal + zonas + conclusión
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Promo ECO DELUXE — Detalle y Conclusiones",'La aceleración arranca con la promo (16 jul) y cierra fuerte el mes; concentración en CSO2 y Sur.',C.teal);
  sl.addChart(pres.charts.BAR,[
    {name:"Crédito",labels:["S1","S2","S3","S4","S5"],values:[2,6,12,18,14]},
    {name:"Contado",labels:["S1","S2","S3","S4","S5"],values:[1,2,1,2,1]},
  ],{x:0.2,y:1.3,w:4.7,h:3.1,barDir:"col",barGrouping:"stacked",chartColors:[C.teal,C.gold],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showValue:true,dataLabelFontSize:8,dataLabelColor:C.dark,
    showTitle:true,title:"Unidades por semana del mes (S3=inicio promo)",titleFontSize:9.5,titleColor:C.navy});
  // Zona table
  sl.addText("Dónde pegó la promo (16–31 jul)",{x:5.05,y:1.28,w:4.7,h:0.26,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  const zt=[["Zona","Unid","Créd"],["CSO2","17","17"],["SUR","10","10"],["NORTE2","8","7"],["CSO1","6","4"],["LITORAL","3","3"],["NORTE1","3","2"]];
  const zr=zt.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?C.teal:(ri%2?"FFFFFF":"EAF3F0"),align:ci===0?"left":"center"}})));
  sl.addTable(zr,{x:5.05,y:1.56,w:2.25,colW:[1.15,0.55,0.55],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.28,valign:"middle"});
  sl.addText("Top tiendas en promo",{x:7.45,y:1.28,w:2.4,h:0.26,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  const tt=[["Tienda","U"],["Choluteca","5"],["Danlí","4"],["El Paraíso","3"],["Progreso","3"],["Principal","3"],["Acacias","3"]];
  const tr=tt.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?C.slate:(ri%2?"FFFFFF":"F1F3F6"),align:ci===0?"left":"center"}})));
  sl.addTable(tr,{x:7.45,y:1.56,w:2.35,colW:[1.85,0.5],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.28,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.05,y:3.5,w:4.75,h:0.9,fill:{color:"EAF3F0"},line:{color:"BFE0D6"}});
  sl.addText([{text:"Nota: ",options:{bold:true,color:CSO_COLOR}},{text:"la promo se concentró en CSO2 (Danlí, El Paraíso) y Sur (Choluteca, La Paz) — justo las zonas con mayor caída de crédito del mes. En Julio 2025 no hubo ventas de este modelo, así que todo es incremental.",options:{color:C.slate}}],{x:5.18,y:3.55,w:4.5,h:0.8,fontFace:FONT,fontSize:8.5,valign:"top",margin:0});
  // Conclusion band
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.55,w:9.56,h:0.95,fill:{color:C.white},line:{color:C.gray2},shadow:makeShadow()});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.55,w:0.07,h:0.95,fill:{color:C.teal}});
  sl.addText("Conclusión",{x:0.4,y:4.6,w:3,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText([{text:"La promo SKG del 10% de prima probó de nuevo ser la palanca más efectiva para el crédito: multiplicó ×3.9 el ritmo del ECO DELUXE en 15 días y lo llevó a récord anual, con 91% a crédito. ",options:{}},{text:"Recomendación: extender el mecanismo a más modelos HERO y a las zonas de crédito débil (Norte 2, CSO2, Sur) en Agosto.",options:{bold:true,color:C.navy}}],{x:0.4,y:4.85,w:9.3,h:0.6,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,23);
}

// ── GUARDAR ──
const outPath = path.join(__dirname, "Analisis_Resultados_Julio_2026.pptx");
pres.writeFile({ fileName: outPath }).then(()=>console.log("OK ->",outPath)).catch(e=>console.error("ERROR:",e));
