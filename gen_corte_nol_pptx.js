// =============================================================
// Resumen NOL — Corte al 09 de Agosto 2026 (acum 1-9)
// Zonas: Norte 1, Norte 2, Litoral, Occidente · tiendas vs Ago 2025 y vs Jul 2026
// Excluye no-tienda (ADMON/DCR). Zona = SUC_ZONA del SP.
// =============================================================
const pptxgen=require("pptxgenjs"); const path=require("path");
const pres=new pptxgen(); pres.layout="LAYOUT_16x9";
pres.author="Dirección Comercial CD MOVESA"; pres.title="Resumen NOL — Corte 07 Ago 2026";
const C={navy:"1A2B5E",teal:"006D77",teal2:"83C5BE",white:"FFFFFF",offWhite:"F4F7FB",gray:"64748B",gray2:"E2E8F0",dark:"1E293B",green:"00897B",red:"C62828",amber:"EF8C00",gold:"F6A623",slate:"334155"};
const NOL="1A3A5C",FONT="Calibri",TP=13;
// Semanal por zona (ISO week 1-32) 2025 vs 2026 (Ene - 07 Ago)
const SEM={
 "NORTE1":{u25:[3,12,14,17,18,19,22,21,29,18,19,26,20,20,26,12,24,16,27,19,25,21,20,22,28,33,31,17,18,23,23,16],u26:[7,21,28,31,32,27,36,40,31,31,34,35,36,23,33,33,34,35,41,35,35,57,28,36,51,36,41,24,36,24,48,20]},
 "NORTE2":{u25:[14,44,48,37,46,29,47,51,45,37,36,45,44,52,53,30,35,40,52,30,47,48,50,54,58,54,44,53,61,67,57,28],u26:[16,55,46,61,60,45,59,71,66,60,53,51,44,38,51,42,62,35,52,39,67,65,45,57,67,63,77,60,46,36,65,32]},
 "LITORAL":{u25:[15,19,28,34,37,28,36,36,31,35,30,42,32,38,41,20,33,31,29,32,40,32,24,28,40,34,39,35,30,35,31,24],u26:[10,28,31,22,39,22,29,40,41,27,30,36,37,15,36,26,35,29,28,43,33,48,24,40,36,38,40,32,34,34,37,22]},
 "OCCIDENTE":{u25:[6,13,24,29,32,38,40,33,32,28,31,37,32,31,26,22,24,18,22,21,18,23,15,20,33,19,18,16,16,25,24,11],u26:[6,16,30,28,36,31,47,36,38,40,43,42,31,22,39,31,28,33,25,29,31,36,21,27,30,22,27,31,33,21,34,15]},
};
const SEMLAB=Array.from({length:32},(_,i)=>"S"+(i+1));
function zoneWeekChart(sl,x,y,w,h,zname){
  const s=SEM[zname]; const t25=s.u25.reduce((a,b)=>a+b,0), t26=s.u26.reduce((a,b)=>a+b,0);
  sl.addChart(pres.charts.LINE,[
    {name:zname+" 2025",labels:SEMLAB,values:s.u25},
    {name:zname+" 2026",labels:SEMLAB,values:s.u26},
  ],{x,y,w,h,chartColors:[C.gray2,NOL],lineSize:2,lineDataSymbol:"none",
    valAxisMinVal:0,valAxisLabelFontSize:7,catAxisLabelFontSize:6,
    showLegend:true,legendPos:"b",legendFontSize:8,showTitle:true,
    title:zname+"  (Ene-Ago 2025 vs 2026)",titleFontSize:9.5,titleColor:C.navy,
    valGridLine:{style:"solid",color:"E2E8F0",size:0.5}});
}
const shd=()=>({type:"outer",blur:8,offset:2,angle:135,color:"000000",opacity:0.10});
function pctTxt(a,b){ if(!b) return a?"NUEVA":"—"; const v=(a-b)/b*100; return (v>=0?"+":"−")+Math.abs(v).toFixed(0)+"%"; }
function gc(s){ return s.startsWith("+")||s==="NUEVA"?C.green:(s==="—"?C.gray:C.red); }
function header(sl,t,sub,bar){ bar=bar||NOL;
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:bar},line:{color:bar}});
  sl.addText(t,{x:0.4,y:0,w:7.4,h:0.85,fontFace:FONT,fontSize:17,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText("CD MOVESA  |  NOL · Corte 09 Ago 2026",{x:5.7,y:0,w:4.1,h:0.85,fontFace:FONT,fontSize:9,color:C.teal2,align:"right",valign:"middle",margin:0});
  if(sub) sl.addText(sub,{x:0.4,y:0.9,w:9.3,h:0.34,fontFace:FONT,fontSize:11,italic:true,color:C.slate,margin:0});
}
function pg(sl,n){ sl.addText(n+" / "+TP,{x:9.2,y:5.35,w:0.7,h:0.2,fontFace:FONT,fontSize:8,color:C.gray,align:"right",margin:0}); }

// datos tienda por zona: [nombre, A26, A25, J26, Cr26, Cr25]
const Z={
 "NORTE1":[["Progreso",9,8,2,7], ["YORO, YORO",7,10,1,9], ["Progreso #2",6,0,3,0], ["Morazan Yoro",4,6,1,5], ["El Negrito",2,4,1,3], ["Santa Cruz Yojoa",1,0,0,0], ["Peña Blanca",0,4,0,2]],
 "NORTE2":[["SPS Las Acacias",18,20,8,14], ["SPS Principal",16,18,8,11], ["Choloma",5,4,3,2], ["MegaMall, SPS",4,0,2,0], ["Town Center, SPS",3,0,1,0], ["Villanueva",3,7,1,4], ["Omoa Cortes",3,8,3,6], ["KTM",0,2,0,0], ["Cuyamel Cortes",0,2,0,1]],
 "LITORAL":[["La ceiba",7,14,3,1], ["San Juan",5,3,2,2], ["Olanchito",4,6,2,3], ["Saba",4,3,3,0], ["Roatan",3,5,2,4], ["Sucursal TELA Altantida",3,7,2,5], ["Tocoa",2,8,0,4]],
 "OCCIDENTE":[["San Marcos Ocotepeque",11,7,7,3], ["Gracias",6,11,1,4], ["Santa Barbara",5,1,2,1], ["Cucuyagua",3,4,0,2], ["La Entrada",2,0,1,0], ["Santa Rosa de Copan",2,5,1,3]],
};
const ZTOT={
 "NORTE1":[29,32,8,26],
 "NORTE2":[52,61,26,38],
 "LITORAL":[28,46,14,19],
 "OCCIDENTE":[29,28,12,13],
};
// Semanas ISO de Agosto por zona: {w: [u2026, u2025]} · semanas 31-35
const AGOISO={
 "NORTE1":{31:[48,23],32:[19,23],33:[null,19],34:[null,15],35:[null,27]},
 "NORTE2":{31:[68,57],32:[29,42],33:[null,47],34:[null,48],35:[null,47]},
 "LITORAL":{31:[37,31],32:[22,37],33:[null,37],34:[null,29],35:[null,35]},
 "OCCIDENTE":{31:[34,24],32:[15,19],33:[null,18],34:[null,24],35:[null,20]},
};
const ISOLAB={31:"S31 (29jul–2ago)",32:"S32 (3–9ago)*",33:"S33 (10–16ago)",34:"S34 (17–23ago)",35:"S35 (24–30ago)"};

// ── SLIDE 1 — PORTADA ──
{
  const sl=pres.addSlide(); sl.background={color:C.navy};
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:0.35,h:5.625,fill:{color:C.teal}});
  sl.addText("CD MOVESA · REGIÓN NOL",{x:0.55,y:0.55,w:9,h:0.5,fontFace:FONT,fontSize:13,bold:true,color:C.teal2,charSpacing:3,margin:0});
  sl.addText("Resumen Ejecutivo NOL",{x:0.55,y:1.2,w:9,h:0.9,fontFace:FONT,fontSize:34,bold:true,color:C.white,margin:0});
  sl.addText("Corte al 09 de Agosto 2026",{x:0.55,y:2.05,w:9,h:0.8,fontFace:FONT,fontSize:32,bold:true,color:C.gold,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.55,y:2.95,w:5.5,h:0.03,fill:{color:C.teal2}});
  sl.addText("Norte 1 · Norte 2 · Litoral · Occidente — comparativos vs Ago 2025 y metas al 17",{x:0.55,y:3.05,w:8.7,h:0.4,fontFace:FONT,fontSize:13,color:C.teal2,margin:0});
  sl.addText([{text:"Acumulado 1–9 (fin de semana cerrado). ",options:{bold:true,color:C.gray2}},{text:"Excluye códigos no-tienda (ADMON/DCR). Zona autoritativa del SP.",options:{color:"9FB3C8"}}],{x:0.55,y:3.55,w:8.8,h:0.6,fontFace:FONT,fontSize:11,margin:0});
}

// ── SLIDE 2 — RESUMEN NOL POR ZONA ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"NOL por Zona — Corte 1–9 Agosto","NOL −17% vs 2025 (GAP −29 u); el crédito −38% es la mayor alerta (Norte 1 −69%).");
  const zk=["NORTE1","NORTE2","LITORAL","OCCIDENTE"];
  sl.addChart(pres.charts.BAR,[
    {name:"Ago 2025",labels:zk,values:zk.map(z=>ZTOT[z][1])},
    {name:"Ago 2026",labels:zk,values:zk.map(z=>ZTOT[z][0])},
  ],{x:0.2,y:1.3,w:5.5,h:3.9,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,NOL],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showValue:true,dataLabelFontSize:8,dataLabelColor:C.dark,
    showTitle:true,title:"Unidades por zona (acum. 1–9)",titleFontSize:10,titleColor:C.navy});
  const head=["Zona","2026","2025","vs25","Cr26","CrvsA25"];
  const T=[head.map(h=>({text:h,options:{bold:true,color:C.white,fill:NOL,fontSize:9,align:"center"}}))];
  zk.forEach((z,ri)=>{ const v=ZTOT[z]; const vy=pctTxt(v[0],v[1]),cvy=pctTxt(v[2],v[3]); const bg=ri%2?"FFFFFF":"EEF3F9";
    T.push([
      {text:z,options:{fontSize:9,color:C.dark,fill:bg}},
      {text:String(v[0]),options:{fontSize:9,align:"center",bold:true,color:C.dark,fill:bg}},
      {text:String(v[1]),options:{fontSize:9,align:"center",color:C.gray,fill:bg}},
      {text:vy,options:{fontSize:9,align:"center",bold:true,color:gc(vy),fill:bg}},
      {text:String(v[2]),options:{fontSize:9,align:"center",color:C.dark,fill:bg}},
      {text:cvy,options:{fontSize:9,align:"center",bold:true,color:gc(cvy),fill:bg}},
    ]);
  });
  T.push([{text:"NOL",options:{fontSize:9,bold:true,color:C.white,fill:C.navy}},
    {text:"138",options:{fontSize:9,align:"center",bold:true,color:C.white,fill:C.navy}},
    {text:"167",options:{fontSize:9,align:"center",color:C.white,fill:C.navy}},
    {text:"−17%",options:{fontSize:9,align:"center",bold:true,color:"FFB3B3",fill:C.navy}},
    {text:"60",options:{fontSize:9,align:"center",bold:true,color:C.white,fill:C.navy}},
    {text:"−38%",options:{fontSize:9,align:"center",bold:true,color:"FFB3B3",fill:C.navy}}]);
  sl.addTable(T,{x:5.85,y:1.35,w:3.95,colW:[1.2,0.6,0.6,0.6,0.5,0.65],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.34,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.85,y:3.7,w:3.95,h:1.6,fill:{color:"FBEEEE"},line:{color:"E9C6C6"}});
  sl.addText("Lectura",{x:5.98,y:3.75,w:3,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:C.red,margin:0});
  sl.addText([
    {text:"Occidente ",options:{bold:true,color:C.green}},{text:"es la única que crece (+4% u, crédito casi a la par).\n",options:{}},
    {text:"Litoral −39% ",options:{bold:true,color:C.red}},{text:"y Norte 2 −15% arrastran el volumen.\n",options:{}},
    {text:"Norte 1: ",options:{bold:true,color:C.red}},{text:"volumen casi igual (−9%) pero crédito se desploma 26→8 (−69%).",options:{}},
  ],{x:5.98,y:4.0,w:3.7,h:1.25,fontFace:FONT,fontSize:8.5,color:C.slate,margin:0});
  pg(sl,2);
}

// helper tabla de tiendas por zona
function zonaTable(sl,x,y,w,zname,color){
  sl.addText(zname,{x,y:y-0.28,w:w,h:0.26,fontFace:FONT,fontSize:11,bold:true,color:color,margin:0});
  const head=["Tienda","2026","2025","Var","Cr26"];
  const T=[head.map(h=>({text:h,options:{bold:true,color:C.white,fill:color,fontSize:8,align:"center"}}))];
  Z[zname].forEach((r,ri)=>{ const bg=ri%2?"FFFFFF":"EEF3F9"; const vy=pctTxt(r[1],r[2]);
    T.push([
      {text:r[0],options:{fontSize:8,color:C.dark,fill:bg,align:"left"}},
      {text:String(r[1]),options:{fontSize:8,align:"center",bold:true,color:C.dark,fill:bg}},
      {text:String(r[2]),options:{fontSize:8,align:"center",color:C.gray,fill:bg}},
      {text:vy,options:{fontSize:8,align:"center",bold:true,color:gc(vy),fill:bg}},
      {text:String(r[3]),options:{fontSize:8,align:"center",color:C.teal,fill:bg}},
    ]);
  });
  sl.addTable(T,{x,y,w,colW:[w-2.15,0.45,0.45,0.65,0.6],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.235,valign:"middle"});
}

// ── SLIDE 3 — NORTE 1 y NORTE 2 ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Tiendas — Norte 1 y Norte 2","Unidades acum. 1–9 vs 2025 (Var) · Cr26 = crédito Ago 2026.",C.teal);
  zonaTable(sl,0.22,1.5,4.55,"NORTE1",NOL);
  zonaTable(sl,5.23,1.5,4.55,"NORTE2",NOL);
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.55,w:9.56,h:0.75,fill:{color:"FBEEEE"},line:{color:"E9C6C6"}});
  sl.addText([{text:"Alerta: ",options:{bold:true,color:C.red,fontSize:9}},{text:"Norte 1 pierde crédito casi en todas sus tiendas (Yoro 9→1, Morazán 5→1, Peña Blanca 2→0). En Norte 2, Omoa (8→3) y Villanueva (7→3) caen; Acacias (20→18) y Principal (18→16) sostienen el volumen.",options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.6,w:9.3,h:0.66,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,3);
}

// ── SLIDE 4 — LITORAL y OCCIDENTE ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Tiendas — Litoral y Occidente","Unidades acum. 1–9 vs 2025 (Var) · Cr26 = crédito Ago 2026.",C.teal);
  zonaTable(sl,0.22,1.5,4.55,"LITORAL",NOL);
  zonaTable(sl,5.23,1.5,4.55,"OCCIDENTE",NOL);
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.55,w:9.56,h:0.75,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText([{text:"Lectura: ",options:{bold:true,color:C.navy,fontSize:9}},{text:"Litoral es la zona más débil (La Ceiba 14→7, Tocoa 8→2, Tela 7→3). Occidente es la excepción positiva: San Marcos Ocotepeque dispara (7→11, crédito 3→7) y Santa Bárbara aporta; pero Gracias (11→6) y Santa Rosa de Copán (5→2) caen.",options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.6,w:9.3,h:0.66,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,4);
}

// ── SLIDE 5 — SEMANAL NORTE 1 y NORTE 2 (2026 vs 2025) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Semanal por Zona — Norte 1 y Norte 2","Unidades por semana ISO (Ene – 07 Ago) · 2026 vs 2025. S32 parcial.",C.teal);
  zoneWeekChart(sl,0.2,1.3,4.75,3.5,"NORTE1");
  zoneWeekChart(sl,5.05,1.3,4.75,3.5,"NORTE2");
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.6,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText([{text:"Lectura: ",options:{bold:true,color:C.navy,fontSize:9}},{text:"Norte 1 y Norte 2 vienen todo el año por encima de 2025 (acum. Ene-Ago: N1 1,059 vs 659; N2 1,686 vs 1,436); la caída solo aparece en las primeras semanas de agosto (S32 parcial).",options:{color:C.dark,fontSize:9}}],{x:0.35,y:5.0,w:9.3,h:0.5,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,5);
}

// ── SLIDE 6 — SEMANAL LITORAL y OCCIDENTE (2026 vs 2025) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Semanal por Zona — Litoral y Occidente","Unidades por semana ISO (Ene – 07 Ago) · 2026 vs 2025. S32 parcial.",C.teal);
  zoneWeekChart(sl,0.2,1.3,4.75,3.5,"LITORAL");
  zoneWeekChart(sl,5.05,1.3,4.75,3.5,"OCCIDENTE");
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.95,w:9.56,h:0.6,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText([{text:"Lectura: ",options:{bold:true,color:C.navy,fontSize:9}},{text:"Litoral corre casi a la par de 2025 (1,022 vs 1,019) — es la zona más plana. Occidente crece con claridad (959 vs 777). En ambas, agosto arranca por debajo del año pasado (S32).",options:{color:C.dark,fontSize:9}}],{x:0.35,y:5.0,w:9.3,h:0.5,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,6);
}

// ── SLIDE 7 — TABLAS COMPARATIVAS SEMANAS DE AGOSTO ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Semanas de Agosto por Zona — 2026 vs 2025","Por número de semana ISO. S31 incluye el cierre de julio; S32 de 2026 va parcial (al 7 ago); S33–S35 son referencia 2025.",C.teal);
  const zk=["NORTE1","NORTE2","LITORAL","OCCIDENTE"];
  const wks=[31,32,33,34,35];
  const pos=[[0.3,1.55],[5.15,1.55],[0.3,3.5],[5.15,3.5]];
  zk.forEach((z,i)=>{
    const [x,y]=pos[i]; const a=AGOISO[z];
    sl.addText(z,{x,y:y-0.26,w:4.5,h:0.24,fontFace:FONT,fontSize:10.5,bold:true,color:NOL,margin:0});
    const head=["Semana ISO","2026","2025","Var"];
    const T=[head.map(h=>({text:h,options:{bold:true,color:C.white,fill:NOL,fontSize:8.5,align:"center"}}))];
    wks.forEach((w,ri)=>{
      const u26=a[w][0], u25=a[w][1];
      const varTxt=(u26===null)?"—":((u26-u25>=0?"+":"−")+Math.abs(Math.round((u26-u25)/u25*100))+"%");
      const bg=ri%2?"FFFFFF":"EEF3F9";
      T.push([
        {text:ISOLAB[w],options:{fontSize:8,color:C.dark,fill:bg,align:"left"}},
        {text:u26===null?"—":String(u26),options:{fontSize:8.5,bold:true,color:u26===null?C.gray2:C.dark,fill:bg,align:"center"}},
        {text:String(u25),options:{fontSize:8.5,color:C.gray,fill:bg,align:"center"}},
        {text:varTxt,options:{fontSize:8.5,bold:true,color:(u26===null)?C.gray2:(u26>=u25?C.green:C.red),fill:bg,align:"center"}},
      ]);
    });
    sl.addTable(T,{x,y,w:4.55,colW:[2.05,0.8,0.8,0.9],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.235,valign:"middle"});
  });
  pg(sl,7);
}

// ── SLIDE 8 — TIENDAS FOCO DE PRIORIDAD ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Tiendas Foco de Prioridad — NOL","Caída de volumen/crédito vs 2025. Meta sem = unidades del 10 al 17 para llegar a +20% vs 2025.",C.red);
  const foco=[
    ["#","Tienda","Zona","2026","2025","Dif","Cr26","Meta sem","Motivo"],
    ["1","La Ceiba","LITORAL","7","14","−7","3","21","Tienda ancla, volumen −50%"],
    ["2","Tocoa","LITORAL","2","8","−6","0","10","Volumen y crédito a cero"],
    ["3","Omoa Cortés","NORTE2","3","8","−5","3","8","Caída severa de volumen"],
    ["4","Gracias","OCCIDENTE","6","11","−5","1","12","Volumen y crédito a la baja"],
    ["5","Yoro","NORTE1","7","10","−3","1","11","Colapso de crédito (9→1)"],
    ["6","Villanueva","NORTE2","3","7","−4","1","14","Volumen y crédito abajo"],
    ["7","Tela Atlántida","LITORAL","3","7","−4","2","13","Caída de volumen"],
    ["8","SPS Principal","NORTE2","16","18","−2","8","28","Ancla, cede crédito"],
    ["9","Santa Rosa Copán","OCCIDENTE","2","5","−3","1","10","Caída sostenida"],
    ["10","Morazán Yoro","NORTE1","4","6","−2","1","7","Crédito 5→1"],
  ];
  const rows=foco.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0||ci===0||(ci===7&&ri>0),color:ri===0?C.white:(ci===5&&ri>0?C.red:(ci===7&&ri>0?C.teal:C.dark)),fill:ri===0?C.red:(ri%2?"FFFFFF":"FBEEEE"),align:(ci===1||ci===8)?"left":"center"}})));
  sl.addTable(rows,{x:0.22,y:1.35,w:9.56,colW:[0.4,1.9,1.15,0.55,0.55,0.55,0.55,0.55,3.36],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.34,valign:"middle"});
  pg(sl,8);
}

// ── SLIDE 9 — PRIORIDAD MEDIA ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Tiendas Prioridad Media — NOL","Caídas moderadas vs 2025: seguimiento. Meta sem = unidades del 10 al 17 para +20% vs 2025.",C.amber);
  const med=[
    ["Tienda","Zona","2026","2025","Dif","Cr26","Meta sem","Nota"],
    ["SPS Las Acacias","NORTE2","18","20","−2","8","24","Ancla; cuidar crédito (14→8)"],
    ["Peña Blanca","NORTE1","0","4","−4","0","11","Sin ventas; reactivar"],
    ["Roatán","LITORAL","3","5","−2","2","13","Ritmo lento, insular"],
    ["Olanchito","LITORAL","4","6","−2","2","10","Volumen a la baja"],
    ["El Negrito","NORTE1","2","4","−2","1","3","Volumen y crédito abajo"],
    ["Cuyamel","NORTE2","0","2","−2","0","4","Sin ventas al corte"],
    ["KTM","NORTE2","0","2","−2","0","5","Tienda especializada"],
    ["Cucuyagua","OCCIDENTE","3","4","−1","0","7","Leve baja de crédito"],
  ];
  const mr=med.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0||(ci===6&&ri>0),color:ri===0?C.white:(ci===4&&ri>0?C.red:(ci===6&&ri>0?C.teal:C.dark)),fill:ri===0?C.amber:(ri%2?"FFFFFF":"FFF6E9"),align:(ci===1||ci===7)?"left":"center"}})));
  sl.addTable(mr,{x:0.22,y:1.35,w:9.56,colW:[1.85,1.1,0.6,0.6,0.55,0.55,0.55,3.16],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.36,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.75,w:9.56,h:0.55,fill:{color:"FFF6E9"},line:{color:C.gold}});
  sl.addText([{text:"Acción: ",options:{bold:true,color:C.amber,fontSize:9}},{text:"seguimiento semanal y reactivación de las que están sin ventas (Peña Blanca, Cuyamel, KTM). Acacias es ancla: proteger la colocación de crédito.",options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.8,w:9.3,h:0.45,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,9);
}

// ── SLIDE 10 — TIENDAS QUE DEBEN CRECER MÁS (NO DEJAR DE SUMAR) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Tiendas que Deben Crecer Más — NOL","Ya suman vs 2025; deben sostener y crecer para compensar a las que caen y llevar NOL a positivo.",C.teal);
  const gr=[
    ["Tienda","Zona","2026","2025","Aporte","Cr26","Meta sem"],
    ["San Marcos Ocotepeque","OCCIDENTE","11","7","+4","7","12"],
    ["Progreso #2 (nueva)","NORTE1","6","0","+6","3","9"],
    ["Santa Bárbara","OCCIDENTE","5","1","+4","2","6"],
    ["MegaMall SPS (nueva)","NORTE2","4","0","+4","2","6"],
    ["Town Center SPS (nueva)","NORTE2","3","0","+3","1","5"],
    ["San Juan","LITORAL","5","3","+2","2","6"],
    ["Progreso","NORTE1","9","8","+1","2","8"],
    ["Choloma","NORTE2","5","4","+1","3","6"],
    ["Sabá","LITORAL","4","3","+1","3","5"],
    ["La Entrada (nueva)","OCCIDENTE","2","0","+2","0","4"],
  ];
  const grr=gr.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0||(ci===4&&ri>0)||(ci===6&&ri>0),color:ri===0?C.white:((ci===4||ci===6)&&ri>0?C.green:C.dark),fill:ri===0?"006D5B":(ri%2?"FFFFFF":"EAF3F0"),align:(ci===1)?"left":"center"}})));
  grr.forEach((r,ri)=>{ if(ri>0){ r[0].options.align="left"; } });
  sl.addTable(grr,{x:0.22,y:1.35,w:9.56,colW:[3.0,1.15,0.7,0.7,0.85,0.7,2.46],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.34,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:4.7,w:9.56,h:0.6,fill:{color:"EAF3F0"},line:{color:"BFE0D6"}});
  sl.addText([{text:"Meta sem (10–17) = ",options:{bold:true,color:"006D5B",fontSize:9}},{text:"unidades objetivo de esta semana para sostener y crecer (las nuevas no comparan vs 2025). Estas tiendas son el motor que compensa la caída de Litoral y Norte 2; si aflojan, NOL no revierte. Prioridad: sostener San Marcos, Progreso #2, Santa Bárbara y las nuevas de SPS.",options:{color:C.dark,fontSize:9}}],{x:0.35,y:4.74,w:9.3,h:0.52,fontFace:FONT,valign:"middle",margin:0});
  pg(sl,10);
}

// ── SLIDE 11 — CORTE DEFINITIVO 1-9 + META LUNES 10 ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Corte al 9 de Agosto (definitivo) + Meta Lunes 10","Acum 1–9 vs 2025 por zona (fin de semana ya cerrado). Meta Lun = unidades hoy para recuperar GAP y quedar +5% vs 2025.",C.red);
  const zt=[["Zona","2026","2025","vs25","MetaLun","Cr vs25"],
    ["NORTE1","29","32","−9%","5","−69%"],["NORTE2","52","61","−15%","13","−32%"],
    ["LITORAL","28","46","−39%","21","−26%"],["OCCIDENTE","29","28","+4%","1","−8%"],
    ["NOL","138","167","−17%","40","−38%"]];
  const zr=zt.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:9,bold:(ri===0||ri===zt.length-1),color:(ri===0||ri===zt.length-1)?C.white:((ci===3||ci===5)&&ri>0?(c.indexOf("+")>=0?C.green:C.red):(ci===4?NOL:C.dark)),fill:ri===0?NOL:(ri===zt.length-1?C.navy:(ri%2?"FFFFFF":"EEF3F9")),align:ci===0?"left":"center"}})));
  sl.addText("Por Zona (1–9 vs 2025) · Meta del lunes",{x:0.3,y:1.28,w:4.7,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:NOL,margin:0});
  sl.addTable(zr,{x:0.22,y:1.55,w:4.85,colW:[1.2,0.62,0.62,0.72,0.82,0.85],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.33,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:3.85,w:4.85,h:1.45,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText([{text:"Cómo entramos el lunes: ",options:{bold:true,color:C.navy,fontSize:9}},{text:"NOL −17% vs 2025 (GAP −29 u). Litoral (−39%) concentra el 62% del retraso; Occidente ya está en positivo (+4%). Para revertir hoy, NOL necesita 40 u (Litoral 21, Norte 2 13). El crédito sigue siendo la alerta (−38%; Norte 1 −69%).",options:{color:C.dark,fontSize:9}}],{x:0.35,y:3.9,w:4.6,h:1.35,fontFace:FONT,valign:"top",margin:0});
  sl.addText("Decrecen vs 2025",{x:5.15,y:1.28,w:4.7,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:C.red,margin:0});
  const dn=[["Tienda","Zona","Dif"],["La Ceiba","LITORAL","−7"],["Tocoa","LITORAL","−6"],["Omoa Cortés","NORTE2","−5"],["Gracias","OCCID.","−5"],["Villanueva","NORTE2","−4"],["Tela Atlántida","LITORAL","−4"],["Peña Blanca","NORTE1","−4"],["Santa Rosa Copán","OCCID.","−3"]];
  const dr=dn.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===2&&ri>0?C.red:C.dark),fill:ri===0?C.red:(ri%2?"FFFFFF":"FBEEEE"),align:ci===0?"left":"center"}})));
  sl.addTable(dr,{x:5.15,y:1.55,w:2.75,colW:[1.55,0.75,0.45],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.29,valign:"middle"});
  sl.addText("Crecen vs 2025",{x:8.05,y:1.28,w:1.75,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:C.green,margin:0});
  const up=[["Tienda","Dif"],["Progreso #2","+6"],["San Marcos O.","+4"],["Santa Bárbara","+4"],["MegaMall","+4"],["Town Center","+3"],["San Juan","+2"]];
  const ur=up.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===1&&ri>0?C.green:C.dark),fill:ri===0?C.green:(ri%2?"FFFFFF":"EAF3F0"),align:ci===0?"left":"center"}})));
  sl.addTable(ur,{x:8.05,y:1.55,w:1.75,colW:[1.25,0.5],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.29,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.15,y:3.85,w:4.65,h:1.45,fill:{color:"EAF3F0"},line:{color:"BFE0D6"}});
  sl.addText([{text:"Prioridad: ",options:{bold:true,color:C.teal,fontSize:9}},{text:"recuperar volumen en Litoral (La Ceiba, Tocoa, Tela) y Norte 2 (Omoa, Villanueva). Sostener el impulso de nuevas (Progreso #2, MegaMall, Town Center) y de Occidente (San Marcos, Santa Bárbara).",options:{color:C.dark,fontSize:9}}],{x:5.28,y:3.9,w:4.4,h:1.35,fontFace:FONT,valign:"top",margin:0});
  pg(sl,13);
}

// ── SLIDE 12 — METAS AL 17 DE AGOSTO POR ZONA ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Metas al 17 de Agosto por Zona","Meta = +20% vs 2025 (Occidente +30% por venir positiva). Proyección al ritmo actual. 7 días hábiles hoy→17.",C.teal);
  const M=[["Zona","Act 1–9","Meta %","Meta 17","Faltan","Prom/día","Proy. ritmo"],
    ["NORTE1","29","+20%","62","33","5","58"],
    ["NORTE2","52","+20%","130","78","12","104"],
    ["LITORAL","28","+20%","100","72","11","56"],
    ["OCCIDENTE","29","+30%","60","31","5","58"],
    ["NOL","138","—","352","214","31","276"]];
  const mr=M.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:10,bold:(ri===0||ri===M.length-1||ci===3||ci===5),color:(ri===0||ri===M.length-1)?C.white:(ci===3?C.teal:(ci===5?NOL:C.dark)),fill:ri===0?C.teal:(ri===M.length-1?C.navy:(ri%2?"FFFFFF":"EEF3F9")),align:ci===0?"left":"center"}})));
  sl.addTable(mr,{x:0.4,y:1.35,w:9.2,colW:[1.7,1.1,1.05,1.1,1.05,1.15,2.05],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.42,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.4,y:3.95,w:9.2,h:1.35,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Lectura",{x:0.53,y:4.0,w:3,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Para crecer 20% al 17-ago, NOL debe llegar a 352 u: faltan 214 en 7 días hábiles = ~31/día (vs ~20/día del ritmo actual, un +55%).\n",options:{}},
    {text:"Al ritmo de hoy la proyección es 276 u (−76 vs meta). ",options:{bold:true,color:C.red}},
    {text:"Norte 1 y Occidente casi alcanzan su meta con el ritmo actual; Norte 2 queda algo corto; ",options:{}},
    {text:"Litoral es la brecha grande (proy. 56 vs meta 100) — foco #1 del acelerador.",options:{bold:true,color:C.navy}},
  ],{x:0.53,y:4.27,w:8.95,h:1.0,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  pg(sl,12);
}

// ── SLIDE 13 — CONCLUSIONES Y ACCIONES ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Conclusiones y Acciones — NOL");
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:4.75,h:4.25,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:4.75,h:0.45,fill:{color:NOL}});
  sl.addText("Conclusiones",{x:0.35,y:1.05,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    "NOL al 9 de agosto (definitivo): 138 u, −17% vs 2025 (GAP −29 u).",
    "El crédito es la alerta central: −38% vs 2025 (60 vs 96), con Norte 1 en desplome (26→8, −69%).",
    "Litoral es la zona más débil (−39%); Norte 2 cede −15%; Occidente crece +4% (única al alza).",
    "Para crecer +20% al 17-ago NOL debe llegar a 352 u: ~31/día desde hoy (vs ~20/día actual); Litoral es la brecha grande.",
  ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:8}})),{x:0.4,y:1.6,w:4.45,h:3.6,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.05,w:4.7,h:4.25,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.05,w:4.7,h:0.45,fill:{color:C.teal}});
  sl.addText("Acciones inmediatas",{x:5.21,y:1.05,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    "Promo de prima (estilo SKG 10%) enfocada en crédito, con prioridad Norte 1 y Litoral.",
    "Intervención en las 10 tiendas foco: acompañamiento del supervisor, revisión de solicitudes y tiempos SKG.",
    "Plan puntual en Omoa, Gracias, Yoro y Morazán (crédito casi nulo) y sostener a Principal y La Ceiba.",
    "Replicar el modelo de San Marcos Ocotepeque (3→9, crédito 1→7) en las tiendas vecinas de Occidente.",
    "Seguimiento diario del cierre de semana para asegurar el repunte de crédito.",
  ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:7}})),{x:5.21,y:1.6,w:4.4,h:3.6,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  pg(sl,11);
}

const outPath=path.join(__dirname,"Resumen_NOL_Corte_07Ago2026.pptx");
pres.writeFile({fileName:outPath}).then(()=>console.log("OK ->",outPath)).catch(e=>console.error("ERROR:",e));
