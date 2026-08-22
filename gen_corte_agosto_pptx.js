// =============================================================
// Resumen Ejecutivo — Corte al 06 de Agosto 2026 (acum 1-6)
// vs Agosto 2025 (1-6) y vs Julio 2026 (1-6) + Proyección cierre de semana (ISO 32)
// Excluye códigos no-tienda (ADMON/DCR/CORPORATIVO/SUC00). Zona = SUC_ZONA del SP.
// =============================================================
const pptxgen=require("pptxgenjs"); const path=require("path");
const pres=new pptxgen(); pres.layout="LAYOUT_16x9";
pres.author="Dirección Comercial CD MOVESA"; pres.title="Resumen Ejecutivo — Corte 06 Agosto 2026";
const C={navy:"1A2B5E",teal:"006D77",teal2:"83C5BE",white:"FFFFFF",offWhite:"F4F7FB",gray:"64748B",gray2:"E2E8F0",dark:"1E293B",green:"00897B",red:"C62828",amber:"EF8C00",gold:"F6A623",slate:"334155"};
const NOL_COLOR="1A3A5C",CSO_COLOR="006D5B",FONT="Calibri",TP=6;
const shd=()=>({type:"outer",blur:8,offset:2,angle:135,color:"000000",opacity:0.10});
function pctTxt(a,b){ if(!b) return a?"NUEVA":"—"; const v=(a-b)/b*100; return (v>=0?"+":"−")+Math.abs(v).toFixed(1)+"%"; }
function gc(s){ return s.startsWith("+")||s==="NUEVA"?C.green:(s==="—"?C.gray:C.red); }
function header(sl,t,sub,bar){ bar=bar||C.navy;
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:bar},line:{color:bar}});
  sl.addText(t,{x:0.4,y:0,w:7.4,h:0.85,fontFace:FONT,fontSize:17,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText("CD MOVESA  |  Corte al 06 Ago 2026",{x:5.7,y:0,w:4.1,h:0.85,fontFace:FONT,fontSize:9,color:C.teal2,align:"right",valign:"middle",margin:0});
  if(sub) sl.addText(sub,{x:0.4,y:0.9,w:9.3,h:0.34,fontFace:FONT,fontSize:11,italic:true,color:C.slate,margin:0});
}
function pg(sl,n){ sl.addText(n+" / "+TP,{x:9.2,y:5.35,w:0.7,h:0.2,fontFace:FONT,fontSize:8,color:C.gray,align:"right",margin:0}); }

// ── SLIDE 1 — PORTADA ──
{
  const sl=pres.addSlide(); sl.background={color:C.navy};
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:0.35,h:5.625,fill:{color:C.teal}});
  sl.addText("CD MOVESA",{x:0.55,y:0.55,w:9,h:0.5,fontFace:FONT,fontSize:13,bold:true,color:C.teal2,charSpacing:5,margin:0});
  sl.addText("Resumen Ejecutivo",{x:0.55,y:1.2,w:9,h:0.9,fontFace:FONT,fontSize:36,bold:true,color:C.white,margin:0});
  sl.addText("Corte al 06 de Agosto 2026",{x:0.55,y:2.05,w:9,h:0.8,fontFace:FONT,fontSize:34,bold:true,color:C.gold,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.55,y:2.95,w:5.5,h:0.03,fill:{color:C.teal2}});
  sl.addText("Avances por Región y Tienda (acum. 1–6) + Proyección de cierre de semana",{x:0.55,y:3.05,w:8.7,h:0.4,fontFace:FONT,fontSize:13,color:C.teal2,margin:0});
  sl.addText([{text:"Comparativos: ",options:{bold:true,color:C.gray2}},{text:"1–6 Ago 2026  vs  1–6 Ago 2025 (mismo mes año anterior)  vs  1–6 Jul 2026 (mes anterior).",options:{color:"9FB3C8"}}],{x:0.55,y:3.55,w:8.8,h:0.6,fontFace:FONT,fontSize:11,margin:0});
  sl.addText("Excluye códigos no-tienda (ADMON/DCR) · Zona autoritativa del SP · Documento Confidencial",{x:0.55,y:5.05,w:9,h:0.3,fontFace:FONT,fontSize:10,color:"9FB3C8",margin:0});
}

// ── SLIDE 2 — RESUMEN EJECUTIVO ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Resumen Ejecutivo — Total CD","Al 6 de agosto: por debajo de 2025 en volumen y crédito (el 6-ago-2025 fue día atípicamente alto). El contado sigue creciendo.");
  const cards=[
    {label:"Unidades (1–6 Ago)",val:"165",sub:"vs 181 · Ago 2025",pv:"−8.8%",pos:false},
    {label:"vs Julio (1–6)",val:"165",sub:"vs 239 · Jul 2026",pv:"−31.0%",pos:false},
    {label:"Crédito",val:"87 u",sub:"vs 120 · Ago 2025",pv:"−27.5%",pos:false},
    {label:"Contado",val:"78 u",sub:"vs 61 · Ago 2025",pv:"+27.9%",pos:true},
  ];
  const KW=2.22,KX=0.22,KY=1.32,KH=1.2;
  cards.forEach((k,i)=>{ const x=KX+i*(KW+0.08);
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:KH,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:0.07,fill:{color:k.pos?C.green:C.red}});
    sl.addText(k.label,{x,y:KY+0.12,w:KW,h:0.26,fontFace:FONT,fontSize:9,bold:true,color:C.gray,align:"center",margin:0});
    sl.addText(k.val,{x,y:KY+0.36,w:KW,h:0.42,fontFace:FONT,fontSize:22,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(k.pv,{x,y:KY+0.78,w:KW,h:0.26,fontFace:FONT,fontSize:15,bold:true,color:k.pos?C.green:C.red,align:"center",margin:0});
    sl.addText(k.sub,{x,y:KY+1.02,w:KW,h:0.18,fontFace:FONT,fontSize:8,color:C.gray,align:"center",margin:0});
  });
  sl.addChart(pres.charts.BAR,[
    {name:"Crédito",labels:["Ago 2025","Jul 2026","Ago 2026"],values:[120,126,87]},
    {name:"Contado",labels:["Ago 2025","Jul 2026","Ago 2026"],values:[61,113,78]},
  ],{x:0.2,y:2.75,w:5.3,h:2.55,barDir:"col",barGrouping:"stacked",chartColors:[C.teal,C.gold],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showValue:true,dataLabelFontSize:9,dataLabelColor:C.white,
    showTitle:true,title:"Unidades acum. 1–6 · Crédito + Contado",titleFontSize:10,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.6,y:2.75,w:4.2,h:2.55,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Lectura ejecutiva",{x:5.73,y:2.8,w:3,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Frente a 2025: ",options:{bold:true}},{text:"−8.8% en unidades y −8.1% en USD; el 6-ago-2025 fue un día muy fuerte (39 u) que ensancha la brecha.\n",options:{}},
    {text:"Alerta crédito: ",options:{bold:true,color:C.red}},{text:"−27.5% vs 2025; el contado (+27.9%) sostiene volumen pero no colocación.\n",options:{}},
    {text:"Vs Julio (−31%): ",options:{bold:true}},{text:"base alta por el remanente del 14° mes en el arranque de julio.",options:{}},
  ],{x:5.73,y:3.12,w:3.95,h:2.1,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,2);
}

// ── SLIDE 3 — REGIÓN Y ZONA ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Avance por Región y Zona","Unidades acumuladas 1–6. Zona según SUC_ZONA autoritativa del SP.",C.teal);
  const reg=[{r:"NOL",a:89,y:102,j:124,cr:41,cry:61,col:NOL_COLOR},{r:"CSO",a:76,y:79,j:115,cr:46,cry:59,col:CSO_COLOR}];
  reg.forEach((R,i)=>{ const x=0.22+i*2.45;
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.3,w:2.3,h:1.5,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:1.3,w:2.3,h:0.34,fill:{color:R.col}});
    sl.addText("Región "+R.r,{x,y:1.3,w:2.3,h:0.34,fontFace:FONT,fontSize:10,bold:true,color:C.white,align:"center",valign:"middle",margin:0});
    sl.addText(String(R.a)+" u",{x,y:1.66,w:2.3,h:0.4,fontFace:FONT,fontSize:20,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText([{text:"vs Ago25 ",options:{color:C.gray,fontSize:8}},{text:pctTxt(R.a,R.y),options:{bold:true,fontSize:9,color:gc(pctTxt(R.a,R.y))}},{text:"  ·  vs Jul ",options:{color:C.gray,fontSize:8}},{text:pctTxt(R.a,R.j),options:{bold:true,fontSize:9,color:gc(pctTxt(R.a,R.j))}}],{x,y:2.06,w:2.3,h:0.24,fontFace:FONT,align:"center",margin:0});
    sl.addText([{text:"Crédito "+R.cr+" ",options:{fontSize:8.5,color:C.slate}},{text:pctTxt(R.cr,R.cry)+" vs 25",options:{fontSize:8.5,bold:true,color:gc(pctTxt(R.cr,R.cry))}}],{x,y:2.34,w:2.3,h:0.24,fontFace:FONT,align:"center",margin:0});
  });
  const Z=[{z:"CSO1",a:29,y:39,j:47},{z:"NORTE2",a:38,y:41,j:56},{z:"CSO2",a:32,y:22,j:47},{z:"LITORAL",a:16,y:28,j:27},{z:"NORTE1",a:16,y:20,j:24},{z:"OCCIDENTE",a:19,y:13,j:17},{z:"SUR",a:15,y:18,j:21}];
  const head=["Zona","Ago26","Ago25","Jul26","vs Ago25","vs Jul"];
  const T=[head.map(h=>({text:h,options:{bold:true,color:C.white,fill:C.navy,fontSize:9,align:"center"}}))];
  Z.forEach((z,ri)=>{ const vy=pctTxt(z.a,z.y),vj=pctTxt(z.a,z.j); const bg=ri%2?"FFFFFF":"EEF3F9";
    T.push([
      {text:z.z,options:{fontSize:9,color:C.dark,fill:bg}},
      {text:String(z.a),options:{fontSize:9,align:"center",bold:true,color:C.dark,fill:bg}},
      {text:String(z.y),options:{fontSize:9,align:"center",color:C.gray,fill:bg}},
      {text:String(z.j),options:{fontSize:9,align:"center",color:C.gray,fill:bg}},
      {text:vy,options:{fontSize:9,align:"center",bold:true,color:gc(vy),fill:bg}},
      {text:vj,options:{fontSize:9,align:"center",bold:true,color:gc(vj),fill:bg}},
    ]);
  });
  sl.addTable(T,{x:5.05,y:1.3,w:4.75,colW:[1.15,0.75,0.72,0.72,0.75,0.66],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:3.0,w:4.75,h:2.3,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Lectura por región/zona",{x:0.35,y:3.05,w:4,h:0.26,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"NOL −12.7% y CSO −3.8% vs 2025: ",options:{bold:true}},{text:"ambas por debajo del año pasado, con el crédito cayendo −33% (NOL) y −22% (CSO).\n\n",options:{}},
    {text:"Al alza: ",options:{bold:true,color:C.green}},{text:"Occidente +46% y CSO2 +45% vs 2025.\n",options:{}},
    {text:"A la baja: ",options:{bold:true,color:C.red}},{text:"Litoral −43%, CSO1 −26%, Norte 1 −20% vs 2025.\n",options:{}},
    {text:"Vs Julio todas bajan por la base alta del arranque de mes.",options:{italic:true,color:C.gray}},
  ],{x:0.35,y:3.34,w:4.5,h:1.9,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,3);
}

// ── SLIDE 4 — POR TIENDA ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Avance por Tienda — Corte 1–6 Agosto","Top tiendas del período y mayores movimientos vs Agosto 2025.",C.teal);
  sl.addText("Top tiendas (1–6 Ago 2026)",{x:0.3,y:1.02,w:4.5,h:0.26,fontFace:FONT,fontSize:10.5,bold:true,color:C.navy,margin:0});
  const top=[["Tienda","Zona","Ago26","Cr"],
    ["SPS Las Acacias","NORTE2","14","9"],["SPS Principal","NORTE2","9","4"],["San Marcos Ocot.","OCCIDENTE","9","5"],
    ["TGU Miramontes","CSO2","7","3"],["La Ceiba","LITORAL","6","3"],["Progreso","NORTE1","6","2"],
    ["Suyapa","CSO2","6","3"],["Comayagua #2","CSO1","5","3"]];
  const tr=top.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?C.navy:(ri%2?"FFFFFF":"EEF3F9"),align:ci===0?"left":"center"}})));
  sl.addTable(tr,{x:0.22,y:1.32,w:4.55,colW:[1.9,1.15,0.75,0.75],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  sl.addText("Mayores alzas vs Ago 2025",{x:5.25,y:1.02,w:4.5,h:0.26,fontFace:FONT,fontSize:10.5,bold:true,color:C.green,margin:0});
  const up=[["Tienda","Zona","A26","A25","Dif"],
    ["San Marcos Ocot.","OCCIDENTE","9","0","+9"],["Comayagua #2","CSO1","5","0","+5"],["TGU Miramontes","CSO2","7","2","+5"],
    ["Santa Bárbara","OCCIDENTE","4","0","+4"],["Metromall","CSO2","4","1","+3"],["MegaMall SPS","NORTE2","3","0","+3"]];
  const ur=up.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===4&&ri>0?C.green:C.dark),fill:ri===0?C.green:(ri%2?"FFFFFF":"EAF3F0"),align:ci===0?"left":"center"}})));
  sl.addTable(ur,{x:5.25,y:1.32,w:4.55,colW:[1.75,1.1,0.55,0.55,0.6],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  sl.addText("Mayores caídas vs Ago 2025",{x:5.25,y:3.35,w:4.5,h:0.26,fontFace:FONT,fontSize:10.5,bold:true,color:C.red,margin:0});
  const dn=[["Tienda","Zona","A26","A25","Dif"],
    ["Comayagua","CSO1","4","14","−10"],["Omoa Cortés","NORTE2","1","5","−4"],["SPS Principal","NORTE2","9","13","−4"],
    ["Tela Atlántida","LITORAL","1","5","−4"],["Gracias","OCCIDENTE","4","8","−4"],["Villanueva","NORTE2","3","6","−3"]];
  const dr=dn.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:8.5,bold:ri===0,color:ri===0?C.white:(ci===4&&ri>0?C.red:C.dark),fill:ri===0?C.red:(ri%2?"FFFFFF":"FBEEEE"),align:ci===0?"left":"center"}})));
  sl.addTable(dr,{x:5.25,y:3.65,w:4.55,colW:[1.75,1.1,0.55,0.55,0.6],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.3,valign:"middle"});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:3.35,w:4.55,h:1.95,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Foco",{x:0.35,y:3.4,w:3,h:0.24,fontFace:FONT,fontSize:10,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"Acacias y Principal (NORTE2) lideran el arranque; aperturas/reactivaciones en San Marcos Ocotepeque (+9), Comayagua #2, Santa Bárbara y Metromall.\n\n",options:{}},
    {text:"Atención: ",options:{bold:true,color:C.red}},{text:"Comayagua cae fuerte (14→4) tras normalizar; Litoral (La Ceiba, Tela) y Villanueva débiles en crédito.",options:{}},
  ],{x:0.35,y:3.68,w:4.3,h:1.6,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,4);
}

// ── SLIDE 5 — PROYECCIÓN CIERRE DE SEMANA (ISO 32) ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Proyección de Cierre — Semana ISO 32","Lun 3 – sáb 8 Ago. 4 días hábiles corridos (lun–jue), faltan viernes y sábado.",C.teal);
  const cards=[
    {label:"Semana a la fecha",val:"120 u",sub:"lun–jue (4 días) · 30/día",pv:"62 crédito",pos:true},
    {label:"Proyección cierre",val:"~180 u",sub:"al ritmo actual (6 días)",pv:"est.",pos:true},
    {label:"vs misma sem. 2025",val:"208 u",sub:"proy. −13.5%",pv:"−13.5%",pos:false},
    {label:"vs semana previa",val:"328 u",sub:"ISO31 (cierre de julio)",pv:"−45%",pos:false},
  ];
  const KW=2.30,KX=0.22,KY=1.32,KH=1.25;
  cards.forEach((k,i)=>{ const x=KX+i*(KW+0.06);
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:KH,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
    sl.addShape(pres.shapes.RECTANGLE,{x,y:KY,w:KW,h:0.07,fill:{color:k.pos?C.teal:C.red}});
    sl.addText(k.label,{x,y:KY+0.12,w:KW,h:0.26,fontFace:FONT,fontSize:9,bold:true,color:C.gray,align:"center",margin:0});
    sl.addText(k.val,{x,y:KY+0.38,w:KW,h:0.44,fontFace:FONT,fontSize:21,bold:true,color:C.dark,align:"center",margin:0});
    sl.addText(k.pv,{x,y:KY+0.82,w:KW,h:0.24,fontFace:FONT,fontSize:12,bold:true,color:k.pos?C.teal:C.red,align:"center",margin:0});
    sl.addText(k.sub,{x,y:KY+1.05,w:KW,h:0.18,fontFace:FONT,fontSize:8,color:C.gray,align:"center",margin:0});
  });
  // daily chart with projected days
  sl.addChart(pres.charts.BAR,[
    {name:"Real",labels:["L 3","M 4","X 5","J 6","V 7*","S 8*"],values:[35,41,22,22,null,null]},
    {name:"Proyectado",labels:["L 3","M 4","X 5","J 6","V 7*","S 8*"],values:[null,null,null,null,30,30]},
  ],{x:0.2,y:2.85,w:5.6,h:2.45,barDir:"col",barGrouping:"clustered",chartColors:[C.teal,C.gray2],chartArea:{fill:{color:"FFFFFF"}},
    catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
    showLegend:true,legendPos:"b",legendFontSize:9,showValue:true,dataLabelFontSize:9,dataLabelColor:C.dark,
    showTitle:true,title:"Unidades por día — semana ISO 32 (*proyectado)",titleFontSize:9.5,titleColor:C.navy});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.9,y:2.85,w:3.9,h:2.45,fill:{color:"E8EEF5"},line:{color:C.gray2}});
  sl.addText("Lectura de la semana",{x:6.03,y:2.9,w:3.6,h:0.26,fontFace:FONT,fontSize:10.5,bold:true,color:C.navy,margin:0});
  sl.addText([
    {text:"El arranque fue bueno (L/M: 35 y 41), pero X/J desaceleran a 22.\n\n",options:{}},
    {text:"Al ritmo actual la semana cerraría en ~180 u (−13.5% vs la misma semana de 2025).\n\n",options:{}},
    {text:"Riesgo: ",options:{bold:true,color:C.red}},{text:"si el viernes/sábado no repuntan, el cierre real podría quedar por debajo de 180. El crédito es el factor a empujar.",options:{}},
  ],{x:6.03,y:3.2,w:3.7,h:2.05,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  pg(sl,5);
}

// ── SLIDE 6 — ANÁLISIS Y CONCLUSIONES ──
{
  const sl=pres.addSlide(); sl.background={color:C.offWhite};
  header(sl,"Análisis y Conclusiones");
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:4.75,h:4.25,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
  sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.05,w:4.75,h:0.45,fill:{color:C.navy}});
  sl.addText("Conclusiones",{x:0.35,y:1.05,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    "Al 6 de agosto el CD lleva 165 unidades: −8.8% vs el mismo corte de 2025 (día 6 de 2025 fue atípicamente alto) y −31% vs julio (base alta del 14° mes).",
    "El USD baja −8.1% vs 2025 aunque el ticket se mantiene ($1,752): la caída es de volumen, no de valor unitario.",
    "El crédito es la señal de alerta: −27.5% vs 2025; el contado (+27.9%) sostiene volumen pero no la colocación.",
    "Región: NOL −12.7% y CSO −3.8%; al alza Occidente y CSO2, flojos Litoral y CSO1.",
    "La semana ISO 32 proyecta ~180 u (−13.5% vs 2025) y viene desacelerando desde el martes.",
  ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:7}})),{x:0.4,y:1.6,w:4.45,h:3.6,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.05,w:4.7,h:4.25,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
  sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.05,w:4.7,h:0.45,fill:{color:C.teal}});
  sl.addText("Acciones inmediatas",{x:5.21,y:1.05,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText([
    "Empujar el cierre de semana (vie–sáb): foco crédito con promo de prima (estilo SKG 10%) en NOL (Norte 2, Litoral) y CSO1.",
    "Plan de recuperación en Comayagua (14→4) y seguimiento a Villanueva, Omoa y Tela.",
    "Sostener el motor de contado y convertir ese tráfico a crédito en piso de venta.",
    "Monitorear el corte diario esta semana para confirmar si es efecto de base o desaceleración real.",
  ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:8}})),{x:5.21,y:1.6,w:4.4,h:3.6,fontFace:FONT,fontSize:9.5,color:C.slate,margin:0});
  pg(sl,6);
}

const outPath=path.join(__dirname,"Resumen_Ejecutivo_Corte_06Ago2026.pptx");
pres.writeFile({fileName:outPath}).then(()=>console.log("OK ->",outPath)).catch(e=>console.error("ERROR:",e));
