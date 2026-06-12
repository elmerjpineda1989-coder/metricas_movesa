const pptxgen = require("pptxgenjs");
const path = require("path");
const pres = new pptxgen();
pres.layout = "LAYOUT_16x9";
pres.author = "Direccion Comercial CD MOVESA";
pres.title = "Analisis Impacto Promo Semana del 10%";

const C = {
  navy:"0D1B2A", navy2:"1A3A5C", teal:"006D77", teal2:"83C5BE",
  white:"FFFFFF", offWhite:"F4F7FB", gray:"64748B", gray2:"E2E8F0",
  dark:"1E293B", green:"00897B", red:"C62828", amber:"EF8C00",
  gold:"F6A623", slate:"334155", promo:"FF6B35",
};
const FONT = "Calibri";
const S = (c)=>({type:"outer",blur:8,offset:2,angle:135,color:"000000",opacity:0.12});

// ── DATA ──────────────────────────────────────────────────────
const SEM = ["S1","S2","S3","S4","S5","S6","S7","S8","S9","S10","S11","S12","S13","S14","S15","S16","S17","S18","S19","S20","S21","S22"];
const MESES_BANDS = [
  {label:"ENERO",   start:0,count:5},
  {label:"FEBRERO", start:5,count:4},
  {label:"MARZO",   start:9,count:5},
  {label:"ABRIL",   start:14,count:4},
  {label:"MAYO",    start:18,count:4},
];

const MODELOS = [
  {name:"SX2 150",    key:"sx2",    u:[0,15,18,19,12,13,22,14,19,26,15,21,18,7,15,15,15,7,14,21,15,34],  cr:[0,7,10,11,8,8,13,7,10,15,7,12,10,4,9,8,8,4,5,10,7,29],  color:"1A3A5C"},
  {name:"CRX 200",    key:"crx",    u:[4,1,6,12,10,4,3,4,3,2,6,10,2,3,1,3,5,4,7,10,16,39],              cr:[3,1,4,8,7,3,2,3,2,2,4,7,2,2,1,2,4,3,5,8,13,35],          color:"006D77"},
  {name:"MG150",      key:"mg",     u:[4,8,11,13,10,9,8,15,13,8,14,11,11,4,19,15,11,15,13,13,13,21],     cr:[2,5,8,7,6,6,5,9,9,5,8,7,7,2,11,9,7,9,8,8,8,15],         color:"8B5CF6"},
  {name:"NITRO 150",  key:"nit",    u:[4,8,11,17,15,13,11,8,10,9,6,10,15,8,7,5,4,6,5,5,8,6],            cr:[2,5,7,11,9,9,7,5,7,6,4,7,10,5,5,4,3,4,4,4,6,4],         color:"EF4444"},
  {name:"NITRO 150S", key:"nits",   u:[2,17,17,20,14,17,20,13,17,15,14,10,12,6,17,15,15,9,7,12,15,22],  cr:[1,9,11,12,8,11,14,8,10,9,9,7,8,4,11,9,10,6,5,8,9,18],   color:"0EA5E9"},
  {name:"ZM150",      key:"zm",     u:[2,7,8,4,9,3,3,12,8,6,9,5,9,1,3,4,5,5,3,7,6,10],                 cr:[0,4,5,2,5,2,2,7,5,4,5,3,5,1,2,2,3,3,2,4,3,8],           color:"F59E0B"},
  {name:"MAXX 125",   key:"maxx",   u:[6,6,10,6,3,6,6,10,15,11,7,3,9,7,6,3,8,10,6,4,10,6],             cr:[4,4,6,4,2,4,4,6,10,7,5,2,6,4,4,2,5,6,4,3,7,4],          color:"EC4899"},
  {name:"AKTIVA",     key:"akt",    u:[1,0,1,0,0,0,0,2,0,0,0,0,1,0,0,0,0,0,1,0,1,0],                   cr:[1,0,1,0,0,0,0,2,0,0,0,0,1,0,0,0,0,0,1,0,1,0],           color:"94A3B8"},
  {name:"RAPID 150",  key:"rap",    u:[3,1,3,6,3,4,7,2,5,2,7,5,1,1,4,3,6,3,6,8,6,7],                   cr:[1,0,2,4,2,3,5,1,4,1,5,3,1,1,3,2,4,2,4,5,4,5],           color:"10B981"},
  {name:"ZIGO 150",   key:"zigo",   u:[2,10,13,10,11,14,15,18,12,10,11,14,6,6,5,15,11,8,13,10,17,19],   cr:[0,5,8,6,7,9,9,10,7,5,6,9,3,3,3,9,7,4,7,6,10,14],        color:"6366F1"},
  {name:"ECO 150",    key:"eco",    u:[2,7,4,5,8,8,6,7,5,4,4,8,8,2,8,5,8,3,3,6,5,17],                  cr:[2,5,3,4,6,6,4,5,3,3,3,6,5,2,6,4,5,2,2,4,4,15],          color:"F97316"},
  {name:"ECO DELUXE", key:"ecod",   u:[4,4,6,13,15,6,11,11,6,4,3,6,2,2,4,3,5,3,6,5,3,11],              cr:[3,3,4,9,11,4,8,8,4,3,2,5,2,2,3,2,4,2,4,4,2,10],         color:"BE185D"},
];

// Derived stats
MODELOS.forEach(m=>{
  m.total = m.u.reduce((a,b)=>a+b,0);
  m.totalCr = m.cr.reduce((a,b)=>a+b,0);
  m.s22 = m.u[21]; m.s22cr = m.cr[21];
  m.s21 = m.u[20];
  m.avg = +(m.u.slice(0,21).reduce((a,b)=>a+b,0)/21).toFixed(1);
  m.varS22vsS21 = m.s21>0 ? +((m.s22-m.s21)/m.s21*100).toFixed(1) : 999;
  m.varS22vsAvg = m.avg>0 ? +((m.s22-m.avg)/m.avg*100).toFixed(1) : 999;
});

const GEN_U  = Array.from({length:22},(_,i)=>MODELOS.reduce((a,m)=>a+m.u[i],0));
const GEN_CR = Array.from({length:22},(_,i)=>MODELOS.reduce((a,m)=>a+m.cr[i],0));
const GEN_TOT = GEN_U.reduce((a,b)=>a+b,0);
const GEN_CR_TOT = GEN_CR.reduce((a,b)=>a+b,0);
const GEN_AVG = +(GEN_U.slice(0,21).reduce((a,b)=>a+b,0)/21).toFixed(1);

// Helper: slide header
function addHeader(sl, title, sub, n, total, color){
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.72,fill:{color:color||C.navy2},line:{color:color||C.navy2}});
  sl.addText(title,{x:0.35,y:0,w:8.5,h:0.72,fontFace:FONT,fontSize:16,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText(`${n} / ${total}`,{x:9.2,y:0,w:0.7,h:0.72,fontFace:FONT,fontSize:8,color:C.teal2,align:"right",valign:"middle",margin:0});
  if(sub) sl.addText(sub,{x:0.35,y:0.76,w:9.3,h:0.26,fontFace:FONT,fontSize:9.5,italic:true,color:C.slate,margin:0});
}

// Helper: mini line chart (2-up layout)
function addMiniChart(sl, modelo, x, y, w, h){
  sl.addChart(pres.charts.LINE,
    [
      {name:"Unidades", labels:SEM, values:modelo.u},
      {name:"Credito",  labels:SEM, values:modelo.cr},
    ],{
      x,y,w,h,
      chartColors:[modelo.color,"EF8C00"],
      lineSize:1.8,
      lineDataSymbol:"none",
      valAxisMinVal:0,
      valAxisLabelFontSize:7,
      catAxisLabelFontSize:7,
      showLegend:true, legendPos:"b", legendFontSize:7.5,
      showTitle:false,
      plotAreaBorderColor:"E2E8F0",
    }
  );
}

// ══════════════════════════════════════════════════
// SLIDE 1 — PORTADA
// ══════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background = {color:C.navy};
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:0.30,h:5.625,fill:{color:C.promo},line:{color:C.promo}});
  sl.addText("CD MOVESA  ×  SKG CREDIT",{x:0.55,y:0.50,w:9,h:0.45,fontFace:FONT,fontSize:11,bold:true,color:C.promo,charSpacing:4,margin:0});
  sl.addText("Impacto de la Promocion",{x:0.55,y:1.05,w:9,h:0.75,fontFace:FONT,fontSize:36,bold:true,color:C.white,margin:0});
  sl.addText("Semana del 10%",{x:0.55,y:1.75,w:9,h:0.85,fontFace:FONT,fontSize:48,bold:true,color:C.gold,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.55,y:2.72,w:5.5,h:0.03,fill:{color:C.promo},line:{color:C.promo}});
  sl.addText("Analisis de comportamiento semanal de los 12 modelos seleccionados  |  Enero – Mayo 2026",{
    x:0.55,y:2.82,w:9,h:0.40,fontFace:FONT,fontSize:12,color:"9FB3C8",margin:0});
  const kp=[
    {v:"12",l:"modelos analizados"},{v:"22",l:"semanas (Ene-May)"},{v:"2,169",l:"unidades Ene-May"},{v:"S22",l:"semana de promo"},
  ];
  kp.forEach((k,i)=>{
    const x=0.55+i*2.38;
    sl.addText(k.v,{x,y:3.55,w:2.2,h:0.60,fontFace:FONT,fontSize:30,bold:true,color:C.gold,align:"center",margin:0});
    sl.addText(k.l,{x,y:4.15,w:2.2,h:0.28,fontFace:FONT,fontSize:9,color:"7FB3D3",align:"center",margin:0});
  });
  sl.addText("Junio 2026  ·  Documento Confidencial  ·  Direccion Comercial",{x:0.55,y:5.15,w:9,h:0.28,fontFace:FONT,fontSize:8.5,color:"4E6180",margin:0});
}

// ══════════════════════════════════════════════════
// SLIDE 2 — RESUMEN GENERAL 12 MODELOS
// ══════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background={color:C.offWhite};
  addHeader(sl,"Resumen General — 12 Modelos Agregados","Total semanal Ene-May 2026: Unidades y Credito de los 12 modelos de la promocion","2","11");

  // KPI cards
  const kpis=[
    {l:"Total Ene-May",    v:"2,169 unid",  pv:"+67% S22 vs S21",  pos:true,  sub:"12 modelos · 22 semanas"},
    {l:"Semana Pico",      v:"S22 · 192",   pv:"Mejor semana 2026", pos:true,  sub:"Semana de la promocion"},
    {l:"Credito S22",      v:"144 unid",    pv:"75% del total S22", pos:true,  sub:"vs 56 en S21 (+157%)"},
    {l:"Prom. S1-S21",     v:"~100 unid",   pv:"base historica",    pos:true,  sub:"referencia semanal"},
  ];
  const KW=2.22,KH=1.10,KY=1.08;
  kpis.forEach((k,i)=>{
    const x=0.22+i*(KW+0.10);
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:KH,fill:{color:C.white},line:{color:C.gray2,width:1},shadow:S()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:0.07,fill:{color:k.pos?C.green:C.red},line:{color:k.pos?C.green:C.red}});
    sl.addText(k.l,{x,y:KY+0.12,w:KW,h:0.24,fontFace:FONT,fontSize:8.5,color:C.gray,align:"center",bold:true,margin:0});
    sl.addText(k.v,{x,y:KY+0.34,w:KW,h:0.36,fontFace:FONT,fontSize:18,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(k.pv,{x,y:KY+0.68,w:KW,h:0.24,fontFace:FONT,fontSize:11,bold:true,color:k.pos?C.green:C.red,align:"center",margin:0});
    sl.addText(k.sub,{x,y:KY+0.90,w:KW,h:0.18,fontFace:FONT,fontSize:7.5,color:C.gray,align:"center",margin:0});
  });

  // Chart general
  sl.addChart(pres.charts.LINE,
    [
      {name:"Unidades Total", labels:SEM, values:GEN_U},
      {name:"Credito",        labels:SEM, values:GEN_CR},
    ],{
      x:0.22,y:2.30,w:9.56,h:2.88,
      chartColors:[C.navy2,"EF8C00"],
      lineSize:2,
      lineDataSymbol:"none",
      valAxisMinVal:0, valAxisMaxVal:220,
      valAxisMajorUnit:50,
      valAxisLabelFontSize:8, catAxisLabelFontSize:7.5,
      showLegend:true, legendPos:"b", legendFontSize:9,
      showTitle:false,
      plotAreaBorderColor:"E2E8F0",
      valGridLine:{style:"solid",color:"E2E8F0",size:0.5},
    }
  );

  // Mes labels
  const mX=[0.55,2.28,3.65,5.38,6.75];
  const mW=[1.65,1.37,1.65,1.37,1.10];
  const mL=["ENERO","FEBRERO","MARZO","ABRIL","MAYO"];
  mL.forEach((m,i)=>{
    sl.addShape(pres.shapes.RECTANGLE,{x:mX[i],y:5.22,w:mW[i],h:0.18,fill:{color:"D1D9E6"},line:{color:"B0BEC5",width:0.5}});
    sl.addText(m,{x:mX[i],y:5.22,w:mW[i],h:0.18,fontFace:FONT,fontSize:6.5,bold:true,color:C.navy2,align:"center",valign:"middle",margin:0});
  });
  // S22 promo marker
  sl.addShape(pres.shapes.RECTANGLE,{x:8.30,y:5.22,w:0.60,h:0.18,fill:{color:C.promo},line:{color:C.promo}});
  sl.addText("PROMO",{x:8.30,y:5.22,w:0.60,h:0.18,fontFace:FONT,fontSize:6,bold:true,color:C.white,align:"center",valign:"middle",margin:0});
}

// ══════════════════════════════════════════════════
// SLIDE 3 — IMPACTO S22 TABLA COMPARATIVA
// ══════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background={color:C.offWhite};
  addHeader(sl,"Impacto Semana 22 — Promo vs Historico","S22 (26-30 Mayo): comparativo vs promedio S1-S21 y vs S21 para los 12 modelos","3","11");

  const hdrs=["Modelo","Prom S1-S21","S21","S22 Promo","Var vs Prom","Var vs S21","Credito S22","Evaluacion"];
  const rows=[hdrs];
  const sorted=[...MODELOS].sort((a,b)=>b.varS22vsAvg-a.varS22vsAvg);
  sorted.forEach(m=>{
    const eval_ = m.varS22vsAvg>=100?"Excelente":m.varS22vsAvg>=50?"Muy bueno":m.varS22vsAvg>=20?"Bueno":m.varS22vsAvg>=0?"Leve":m.name==="AKTIVA"?"Inactivo":"Sin respuesta";
    const evalColor = m.varS22vsAvg>=100?"1B5E20":m.varS22vsAvg>=50?"2E7D32":m.varS22vsAvg>=20?"388E3C":m.varS22vsAvg>=0?"F57F17":"C62828";
    rows.push([
      m.name,
      String(m.avg),
      String(m.s21),
      String(m.s22),
      (m.varS22vsAvg>0?"+":"")+m.varS22vsAvg+"%",
      (m.varS22vsS21>0?"+":"")+m.varS22vsS21+"%",
      String(m.s22cr)+" ("+(m.s22>0?Math.round(m.s22cr/m.s22*100):0)+"%)",
      eval_,
    ]);
  });

  sl.addTable(rows.map((row,ri)=>row.map((cell,ci)=>{
    const isH=ri===0;
    const m=sorted[ri-1];
    const isGood=!isH&&m&&m.varS22vsAvg>=50;
    const isOk=!isH&&m&&m.varS22vsAvg>=0&&m.varS22vsAvg<50;
    const isBad=!isH&&m&&m.varS22vsAvg<0;
    const isEval=ci===7;
    const isVar=ci===4||ci===5;
    const varNeg=isVar&&String(cell).startsWith("-");
    const varPos=isVar&&String(cell).startsWith("+");
    return {
      text:cell,
      options:{
        fill:isH?{color:C.navy2}:isGood?{color:"E8F5E9"}:isOk?{color:"FFFDE7"}:{color:"FFF0F0"},
        color:isH?C.white:isEval?(isGood?"1B5E20":isOk?"7B4F00":"C62828"):varNeg?C.red:varPos?C.green:C.dark,
        bold:isH||isEval||isVar,
        fontSize:isH?8:8.5,
        align:ci===0?"left":"center",
        valign:"middle",
      }
    };
  })),{
    x:0.18,y:1.08,w:9.64,h:3.82,
    rowH:0.305,
    border:{color:C.gray2,pt:0.5},
    colW:[1.15,0.85,0.60,0.85,0.92,0.92,1.0,1.05],
  });

  // Footer nota
  sl.addShape(pres.shapes.RECTANGLE,{x:0.18,y:4.96,w:9.64,h:0.58,fill:{color:"FFF8E1"},line:{color:"EF8C00",width:1}});
  sl.addText([
    {text:"Nota promo: ",options:{bold:true,color:"7B4F00"}},
    {text:"Promedio S1-S21 = base historica de las 21 semanas previas a la promocion. La Semana 22 fue la unica semana activa de la Promo Semana del 10% (26-30 Mayo 2026). AKTIVA tuvo solo 7 unidades en todo el periodo Ene-May, lo que la hace estadisticamente no representativa.",options:{color:"5A3A00"}},
  ],{x:0.28,y:4.99,w:9.44,h:0.52,fontFace:FONT,fontSize:8.5,margin:0});
}

// ══════════════════════════════════════════════════
// SLIDE 4 — TOP GANADORES S22
// ══════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background={color:C.navy};

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.72,fill:{color:C.promo},line:{color:C.promo}});
  sl.addText("Top Modelos Ganadores — Semana 22 (Promo)",{x:0.35,y:0,w:8.5,h:0.72,fontFace:FONT,fontSize:16,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText("4 / 11",{x:9.2,y:0,w:0.7,h:0.72,fontFace:FONT,fontSize:8,color:C.gold,align:"right",valign:"middle",margin:0});
  sl.addText("Modelos con mayor incremento porcentual en S22 vs promedio historico S1-S21",{x:0.35,y:0.76,w:9.3,h:0.26,fontFace:FONT,fontSize:9.5,italic:true,color:"9FB3C8",margin:0});

  const top5=[...MODELOS].sort((a,b)=>b.varS22vsAvg-a.varS22vsAvg).slice(0,5);
  const medals=["#1","#2","#3","#4","#5"];
  const mColors=["F6A623","C0C0C0","CD7F32","83C5BE","83C5BE"];

  top5.forEach((m,i)=>{
    const x=0.20+i*1.96, w=1.82;
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.08,w:w,h:4.22,fill:{color:"162032"},line:{color:"253A55",width:0.5},shadow:S()});
    sl.addShape(pres.shapes.OVAL,{x:x+w/2-0.32,y:1.14,w:0.64,h:0.52,fill:{color:mColors[i]},line:{color:mColors[i]}});
    sl.addText(medals[i],{x:x+w/2-0.32,y:1.14,w:0.64,h:0.52,fontFace:FONT,fontSize:14,bold:true,color:C.navy,align:"center",valign:"middle",margin:0});
    sl.addText(m.name,{x,y:1.70,w:w,h:0.40,fontFace:FONT,fontSize:11,bold:true,color:C.white,align:"center",margin:0});
    sl.addShape(pres.shapes.RECTANGLE,{x:x+0.20,y:2.18,w:w-0.40,h:0.04,fill:{color:mColors[i]},line:{color:mColors[i]}});
    // S22 big number
    sl.addText(String(m.s22),{x,y:2.28,w:w,h:0.65,fontFace:FONT,fontSize:40,bold:true,color:C.gold,align:"center",margin:0});
    sl.addText("unid S22",{x,y:2.90,w:w,h:0.24,fontFace:FONT,fontSize:8.5,color:"9FB3C8",align:"center",margin:0});
    sl.addText((m.varS22vsAvg>0?"+":"")+m.varS22vsAvg+"%",{x,y:3.18,w:w,h:0.50,fontFace:FONT,fontSize:26,bold:true,color:C.green,align:"center",margin:0});
    sl.addText("vs prom historico",{x,y:3.66,w:w,h:0.22,fontFace:FONT,fontSize:7.5,color:"9FB3C8",align:"center",margin:0});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:3.92,w:w,h:0.50,fill:{color:"0F1E35"},line:{color:"253A55"}});
    sl.addText(`Prom: ${m.avg}  |  S21: ${m.s21}  |  Cr: ${m.s22cr}`,{x,y:3.92,w:w,h:0.50,fontFace:FONT,fontSize:8,color:"7EC8E3",align:"center",valign:"middle",margin:0});
    sl.addText(`Acum. Ene-May: ${m.total} unid`,{x,y:4.46,w:w,h:0.28,fontFace:FONT,fontSize:8,color:"4E6E8E",align:"center",margin:0});
    sl.addText(`Credito total: ${m.totalCr} (${Math.round(m.totalCr/m.total*100)}%)`,{x,y:4.72,w:w,h:0.26,fontFace:FONT,fontSize:7.5,color:"4E6E8E",align:"center",margin:0});
  });
}


// ══════════════════════════════════════════════════
// Helper: slide 2-up con charts
// ══════════════════════════════════════════════════
function slide2Up(m1, m2, n, total){
  const sl = pres.addSlide();
  sl.background={color:C.offWhite};
  const title = m2 ? `${m1.name}  vs  ${m2.name}` : m1.name;
  addHeader(sl,`Analisis Semanal: ${title}`,"Unidades Totales (linea principal) y Credito (linea naranja)  |  Semanas S1-S22  |  S22 = semana promo",n,total);

  [m1,m2].filter(Boolean).forEach((m,i)=>{
    const x = i===0 ? 0.18 : 5.10;
    const w = 4.70;

    // Model card header
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.08,w:w,h:0.38,fill:{color:m.color},line:{color:m.color}});
    sl.addText(m.name,{x:x+0.12,y:1.08,w:w*0.55,h:0.38,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
    // Mini KPIs inline
    sl.addText(`S22: ${m.s22}u  |  Prom: ${m.avg}u  |  Var: ${m.varS22vsAvg>0?"+":""}${m.varS22vsAvg}%`,{
      x:x+w*0.56,y:1.08,w:w*0.42,h:0.38,fontFace:FONT,fontSize:8,color:C.white,align:"right",valign:"middle",margin:0});

    // Chart
    sl.addChart(pres.charts.LINE,
      [
        {name:"Unidades", labels:SEM, values:m.u},
        {name:"Credito",  labels:SEM, values:m.cr},
      ],{
        x,y:1.50,w:w,h:2.55,
        chartColors:[m.color,"EF8C00"],
        lineSize:2,
        lineDataSymbol:"none",
        valAxisMinVal:0,
        valAxisLabelFontSize:7,
        catAxisLabelFontSize:7,
        showLegend:true, legendPos:"b", legendFontSize:7.5,
        showTitle:false,
        plotAreaBorderColor:"E2E8F0",
      }
    );

    // Mes strip
    const mXr=[x+0.38,x+1.04,x+1.56,x+2.60,x+3.14];
    const mWr=[0.60,0.52,1.0,0.52,0.48];
    const mLr=["Ene","Feb","Mar","Abr","May"];
    mLr.forEach((ml,j)=>{
      sl.addShape(pres.shapes.RECTANGLE,{x:mXr[j],y:4.08,w:mWr[j],h:0.14,fill:{color:"D1D9E6"},line:{color:"B0BEC5",width:0.5}});
      sl.addText(ml,{x:mXr[j],y:4.08,w:mWr[j],h:0.14,fontFace:FONT,fontSize:6,bold:true,color:C.navy2,align:"center",valign:"middle",margin:0});
    });
    // Promo badge
    sl.addShape(pres.shapes.RECTANGLE,{x:x+w-0.55,y:4.08,w:0.52,h:0.14,fill:{color:C.promo},line:{color:C.promo}});
    sl.addText("S22",{x:x+w-0.55,y:4.08,w:0.52,h:0.14,fontFace:FONT,fontSize:6,bold:true,color:C.white,align:"center",valign:"middle",margin:0});

    // Stats bar
    sl.addShape(pres.shapes.RECTANGLE,{x,y:4.26,w:w,h:1.10,fill:{color:"E8EEF5"},line:{color:C.gray2,width:0.5}});
    // Row 1
    const stats1=[
      {l:"Total Ene-May",v:`${m.total} unid`},
      {l:"Credito total",v:`${m.totalCr} (${Math.round(m.totalCr/m.total*100)}%)`},
      {l:"Prom semanal",v:`${m.avg} u/sem`},
    ];
    stats1.forEach((s,j)=>{
      const sx=x+0.08+j*(w/3);
      sl.addText(s.l,{x:sx,y:4.30,w:w/3-0.05,h:0.20,fontFace:FONT,fontSize:7,color:C.gray,align:"center",margin:0});
      sl.addText(s.v,{x:sx,y:4.48,w:w/3-0.05,h:0.26,fontFace:FONT,fontSize:11,bold:true,color:C.dark,align:"center",margin:0});
    });
    // Row 2
    const stats2=[
      {l:"S22 unid",v:`${m.s22}`,color:m.varS22vsAvg>=0?C.green:C.red},
      {l:"vs Prom",v:`${m.varS22vsAvg>0?"+":""}${m.varS22vsAvg}%`,color:m.varS22vsAvg>=0?C.green:C.red},
      {l:"Credito S22",v:`${m.s22cr} (${m.s22>0?Math.round(m.s22cr/m.s22*100):0}%)`,color:C.amber},
    ];
    stats2.forEach((s,j)=>{
      const sx=x+0.08+j*(w/3);
      sl.addText(s.l,{x:sx,y:4.76,w:w/3-0.05,h:0.20,fontFace:FONT,fontSize:7,color:C.gray,align:"center",margin:0});
      sl.addText(s.v,{x:sx,y:4.92,w:w/3-0.05,h:0.30,fontFace:FONT,fontSize:12,bold:true,color:s.color,align:"center",margin:0});
    });
  });
}

// ══════════════════════════════════════════════════
// SLIDES 5-10 — Por modelo (2 up)
// ══════════════════════════════════════════════════
const M = MODELOS;
slide2Up(M[0], M[1],  "5","11");  // SX2 150, CRX 200
slide2Up(M[4], M[9],  "6","11");  // NITRO 150S, ZIGO 150
slide2Up(M[2], M[10], "7","11");  // MG150, ECO 150
slide2Up(M[11],M[5],  "8","11");  // ECO DELUXE, ZM150
slide2Up(M[6], M[8],  "9","11");  // MAXX 125, RAPID 150
slide2Up(M[3], M[7],  "10","11"); // NITRO 150, AKTIVA

// ══════════════════════════════════════════════════
// SLIDE 11 — CONCLUSIONES Y RECOMENDACIONES
// ══════════════════════════════════════════════════
{
  const sl = pres.addSlide();
  sl.background={color:C.navy};
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.72,fill:{color:C.promo},line:{color:C.promo}});
  sl.addText("Conclusiones y Recomendaciones",{x:0.35,y:0,w:8.5,h:0.72,fontFace:FONT,fontSize:17,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText("11 / 11",{x:9.2,y:0,w:0.7,h:0.72,fontFace:FONT,fontSize:8,color:C.gold,align:"right",valign:"middle",margin:0});

  const cols=[
    {
      title:"HALLAZGOS CLAVE", color:"1A3A5C",
      items:[
        "S22 fue la MEJOR semana del periodo: 192 unid vs promedio de 100 (base historica +92%)",
        "Credito explotio en S22: 144 unid (75% del total) vs promedio 58/sem (+148%)",
        "5 modelos respondieron EXCELENTEMENTE a la promo: ECO DELUXE +267%, ECO 150 +208%, CRX 200 +609%, SX2 150 +122%, NITRO 150S +63%",
        "CRX 200: solo 5.5 u/sem historico → 39 en S22. El modelo con mayor multiplicador de la promo",
        "AKTIVA: practicamente inactivo (7 unid en todo 2026). Requiere revision de stock/disponibilidad",
      ]
    },
    {
      title:"MODELOS A POTENCIAR", color:"006D5B",
      items:[
        "CRX 200: Alta sensibilidad a condiciones de credito. Priorizar en proximas promos",
        "ECO 150 y ECO DELUXE: respondieron 200%+. Segmento muy sensible a prima",
        "SX2 150: lider por volumen (355 total) y S22=34. Modelo ancla de cualquier promo",
        "NITRO 150S: consistente todo el ano y mejora en promo. Mantener en listado",
        "ZIGO 150: buen volumen acumulado (250), promo lo activo a 19 unid en S22",
      ]
    },
    {
      title:"ACCIONES RECOMENDADAS", color:"7B2D8B",
      items:[
        "Replicar Semana del 10% en Agosto o Septiembre con los mismos 12 modelos",
        "Excluir AKTIVA del proximo listado y sustituir por modelo con mayor rotacion",
        "Investigar NITRO 150 y MAXX 125: por que no respondieron? (stock, precio, perfil?)",
        "Anticipar la promo con 2 semanas: comunicacion previa impulsa demanda reprimida",
        "Medir expedientes ingresados S22 vs aprobados para calcular conversion real de la promo",
      ]
    },
  ];

  cols.forEach((col,ci)=>{
    const x=0.18+ci*3.28, w=3.10;
    sl.addShape(pres.shapes.RECTANGLE,{x,y:0.85,w:w,h:0.36,fill:{color:col.color},line:{color:col.color}});
    sl.addText(col.title,{x,y:0.85,w:w,h:0.36,fontFace:FONT,fontSize:9,bold:true,color:C.white,align:"center",valign:"middle",margin:0});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.21,w:w,h:4.05,fill:{color:"162032"},line:{color:"253A55",width:0.5}});
    sl.addText(col.items.map((item,j)=>({
      text:item,
      options:{bullet:true,breakLine:j<col.items.length-1,paraSpaceAfter:6,fontSize:8.5,color:C.white}
    })),{x:x+0.10,y:1.27,w:w-0.18,h:3.94,fontFace:FONT,fontSize:8.5,color:C.white,margin:0});
  });

  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:5.32,w:10,h:0.30,fill:{color:"1A3A5C"},line:{color:"1A3A5C"}});
  sl.addText("Promo Semana del 10%  ·  26-30 Mayo 2026  ·  12 modelos  ·  Total S22: 192 unid / 144 credito  ·  Impacto general: +92% vs historico",{
    x:0.22,y:5.33,w:9.56,h:0.28,fontFace:FONT,fontSize:8,color:"B0C4DE",align:"center",valign:"middle",margin:0});
}

// ══════════════════════════════════════════════════
// GUARDAR
// ══════════════════════════════════════════════════
const outPath = path.join(__dirname, "Promo_SemanaDelDiez_Analisis.pptx");
pres.writeFile({ fileName: outPath }).then(() => {
  console.log("OK:" + outPath);
}).catch(e => {
  console.error("ERROR:" + e.message);
});
