const pptxgen=require("pptxgenjs"); const path=require("path");
const pres=new pptxgen(); pres.layout="LAYOUT_16x9";
pres.author="Dirección Comercial CD MOVESA"; pres.title="Plan de Recuperación — Villanueva";
const C={navy:"1A2B5E",teal:"006D77",teal2:"83C5BE",white:"FFFFFF",offWhite:"F4F7FB",gray:"64748B",gray2:"E2E8F0",dark:"1E293B",green:"00897B",red:"C62828",amber:"EF8C00",gold:"F6A623",slate:"334155"};
const FONT="Calibri",TP=6;
const shd=()=>({type:"outer",blur:8,offset:2,angle:135,color:"000000",opacity:0.10});
function header(sl,t,sub,bar){bar=bar||C.navy;
  sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:10,h:0.85,fill:{color:bar},line:{color:bar}});
  sl.addText(t,{x:0.4,y:0,w:7.6,h:0.85,fontFace:FONT,fontSize:18,bold:true,color:C.white,valign:"middle",margin:0});
  sl.addText("CD MOVESA  |  Sucursal Villanueva",{x:5.7,y:0,w:4.1,h:0.85,fontFace:FONT,fontSize:9,color:C.teal2,align:"right",valign:"middle",margin:0});
  if(sub) sl.addText(sub,{x:0.4,y:0.9,w:9.3,h:0.34,fontFace:FONT,fontSize:11,italic:true,color:C.slate,margin:0});}
function pg(sl,n){sl.addText(n+" / "+TP,{x:9.2,y:5.35,w:0.7,h:0.2,fontFace:FONT,fontSize:8,color:C.gray,align:"right",margin:0});}

// SLIDE 1 — PORTADA
{const sl=pres.addSlide(); sl.background={color:C.navy};
 sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:0.35,h:5.625,fill:{color:C.teal}});
 sl.addText("CD MOVESA · DIRECCIÓN COMERCIAL",{x:0.55,y:0.5,w:9,h:0.5,fontFace:FONT,fontSize:13,bold:true,color:C.teal2,charSpacing:4,margin:0});
 sl.addText("Plan de Recuperación",{x:0.55,y:1.15,w:9,h:0.9,fontFace:FONT,fontSize:38,bold:true,color:C.white,margin:0});
 sl.addText("Sucursal Villanueva — Zona Norte 2",{x:0.55,y:2.0,w:9,h:0.7,fontFace:FONT,fontSize:26,bold:true,color:C.gold,margin:0});
 sl.addShape(pres.shapes.RECTANGLE,{x:0.55,y:2.85,w:5.5,h:0.03,fill:{color:C.teal2}});
 sl.addText("Propuesta de Incentivo Temporal al Jefe Volante · Agosto 2026",{x:0.55,y:2.95,w:8.7,h:0.4,fontFace:FONT,fontSize:13,color:C.teal2,margin:0});
 sl.addText([{text:"Presentado a: ",options:{bold:true,color:C.gray2}},{text:"Gerencia General",options:{color:"9FB3C8"}}],{x:0.55,y:3.55,w:8.8,h:0.4,fontFace:FONT,fontSize:12,margin:0});
 sl.addText("Documento Confidencial · 12 de agosto de 2026",{x:0.55,y:5.05,w:9,h:0.3,fontFace:FONT,fontSize:10,color:"9FB3C8",margin:0});}

// SLIDE 2 — SITUACIÓN ACTUAL
{const sl=pres.addSlide(); sl.background={color:C.offWhite};
 header(sl,"Situación Actual — Villanueva","Caída sostenida todo el año, acentuada en el 2° semestre. Requiere intervención dirigida.",C.red);
 const cards=[
  {l:"Unidades año (Ene–11 Ago)",v:"104",s:"vs 158 · 2025",p:"−34%"},
  {l:"Crédito año",v:"55 u",s:"vs 95 · 2025",p:"−42%"},
  {l:"Agosto (1–11)",v:"3 u",s:"vs 9 · 2025",p:"−67%"},
  {l:"Clasificación",v:"CRÍTICA",s:"Zona Norte 2",p:"Foco"},
 ];
 cards.forEach((k,i)=>{const x=0.22+i*2.40;
  sl.addShape(pres.shapes.RECTANGLE,{x,y:1.32,w:2.28,h:1.25,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
  sl.addShape(pres.shapes.RECTANGLE,{x,y:1.32,w:2.28,h:0.07,fill:{color:C.red}});
  sl.addText(k.l,{x,y:1.44,w:2.28,h:0.3,fontFace:FONT,fontSize:9,bold:true,color:C.gray,align:"center",margin:0});
  sl.addText(k.v,{x,y:1.72,w:2.28,h:0.42,fontFace:FONT,fontSize:19,bold:true,color:C.dark,align:"center",margin:0});
  sl.addText(k.p,{x,y:2.12,w:2.28,h:0.28,fontFace:FONT,fontSize:14,bold:true,color:C.red,align:"center",margin:0});
  sl.addText(k.s,{x,y:2.38,w:2.28,h:0.18,fontFace:FONT,fontSize:8,color:C.gray,align:"center",margin:0});});
 sl.addChart(pres.charts.BAR,[
  {name:"2025",labels:["Ene","Feb","Mar","Abr","May","Jun","Jul","Ago*"],values:[26,25,18,14,13,26,27,9]},
  {name:"2026",labels:["Ene","Feb","Mar","Abr","May","Jun","Jul","Ago*"],values:[17,16,16,18,10,14,10,3]},
 ],{x:0.2,y:2.75,w:5.6,h:2.55,barDir:"col",barGrouping:"clustered",chartColors:[C.gray2,C.red],chartArea:{fill:{color:"FFFFFF"}},
  catAxisLabelColor:C.gray,catAxisLabelFontSize:9,valAxisLabelColor:C.gray,valGridLine:{color:"E2E8F0",size:0.5},catGridLine:{style:"none"},
  showLegend:true,legendPos:"b",legendFontSize:9,showTitle:true,title:"Unidades por mes — 2026 vs 2025 (Ago = 1–11)",titleFontSize:10,titleColor:C.navy});
 sl.addShape(pres.shapes.RECTANGLE,{x:5.95,y:2.75,w:3.85,h:2.55,fill:{color:"FBEEEE"},line:{color:"E9C6C6"}});
 sl.addText("Diagnóstico",{x:6.08,y:2.8,w:3,h:0.28,fontFace:FONT,fontSize:11,bold:true,color:C.red,margin:0});
 sl.addText([
  {text:"Decrecimiento en 6 de 8 meses; se agrava en junio (−12) y julio (−17).\n\n",options:{}},
  {text:"La sucursal opera bajo jefe volante (sin jefatura fija), lo que limita la continuidad del piso de venta.\n\n",options:{}},
  {text:"El crédito cae aún más que el volumen (−42%): la colocación es el punto más débil.",options:{bold:true,color:C.navy}},
 ],{x:6.08,y:3.1,w:3.6,h:2.15,fontFace:FONT,fontSize:9,color:C.slate,margin:0});
 pg(sl,2);}

// SLIDE 3 — LA PROPUESTA (esquema de bonos)
{const sl=pres.addSlide(); sl.background={color:C.offWhite};
 header(sl,"Propuesta — Incentivo Semanal al Jefe Volante","Bonificación por cumplimiento de meta de unidades, escalonada durante agosto.",C.teal);
 const rows=[["Período","Meta unid.","Bono"],
  ["12 – 15 de agosto","7","L. 2,000.00"],
  ["17 – 22 de agosto","10","L. 2,500.00"],
  ["24 – 31 de agosto","12","L. 3,000.00"]];
 const tr=rows.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:12,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?C.teal:(ri%2?"FFFFFF":"EAF3F0"),align:ci===0?"left":"center"}})));
 sl.addTable(tr,{x:0.4,y:1.35,w:6.2,colW:[3.0,1.5,1.7],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.52,valign:"middle"});
 sl.addTable([["Subtotal bonos semanales","29","L. 7,500.00"].map((c,ci)=>({text:c,options:{fontSize:12,bold:true,color:C.white,fill:C.navy,align:ci===0?"left":"center"}}))],{x:0.4,y:3.43,w:6.2,colW:[3.0,1.5,1.7],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.5,valign:"middle"});
 // extras
 sl.addShape(pres.shapes.RECTANGLE,{x:6.85,y:1.35,w:2.95,h:2.55,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
 sl.addShape(pres.shapes.RECTANGLE,{x:6.85,y:1.35,w:2.95,h:0.07,fill:{color:C.gold}});
 sl.addText("Bono de cierre de mes",{x:6.98,y:1.44,w:2.7,h:0.28,fontFace:FONT,fontSize:10.5,bold:true,color:C.navy,margin:0});
 sl.addText([{text:"Giftcard L. 2,000.00\n",options:{bold:true,fontSize:13,color:C.dark}},{text:"si el cierre de agosto crece ≥ 10% vs 2025 (32 unidades).",options:{fontSize:9,color:C.slate}}],{x:6.98,y:1.72,w:2.7,h:0.8,fontFace:FONT,margin:0});
 // total
 sl.addShape(pres.shapes.RECTANGLE,{x:0.4,y:4.35,w:9.4,h:0.9,fill:{color:C.navy}});
 sl.addText([{text:"Inversión total máxima del incentivo:  ",options:{color:C.white,fontSize:13}},{text:"L. 9,500.00",options:{bold:true,color:C.gold,fontSize:18}},{text:"   (100% condicionada a resultados)",options:{color:C.teal2,fontSize:11}}],{x:0.55,y:4.35,w:9.1,h:0.9,fontFace:FONT,valign:"middle",margin:0});
 pg(sl,3);}

// SLIDE 4 — CONDICIONES
{const sl=pres.addSlide(); sl.background={color:C.offWhite};
 header(sl,"Condiciones del Incentivo Temporal");
 const conds=[
  ["1","Sustituye temporalmente el incentivo semanal nacional del jefe volante; se adecúa a este esquema temporal para el mes de agosto 2026."],
  ["2","La meta de unidades se cumple indistintamente sea venta a crédito o de contado."],
  ["3","Incentivo exclusivo para la Sucursal Villanueva; culmina el 31 de agosto de 2026."],
 ];
 let y=1.35;
 conds.forEach(c=>{
  sl.addShape(pres.shapes.OVAL,{x:0.5,y:y,w:0.5,h:0.5,fill:{color:C.teal}});
  sl.addText(c[0],{x:0.5,y:y,w:0.5,h:0.5,fontFace:FONT,fontSize:16,bold:true,color:C.white,align:"center",valign:"middle",margin:0});
  sl.addShape(pres.shapes.RECTANGLE,{x:1.2,y:y-0.02,w:8.6,h:0.9,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
  sl.addText(c[1],{x:1.4,y:y-0.02,w:8.2,h:0.9,fontFace:FONT,fontSize:12,color:C.slate,valign:"middle",margin:0});
  y+=1.15;});
 sl.addShape(pres.shapes.RECTANGLE,{x:0.5,y:4.9,w:9.3,h:0.5,fill:{color:"EAF3F0"},line:{color:"BFE0D6"}});
 sl.addText([{text:"Vigencia: ",options:{bold:true,color:C.teal}},{text:"12 al 31 de agosto de 2026.  Beneficiario: Jefe Volante asignado a Villanueva.",options:{color:C.dark}}],{x:0.65,y:4.9,w:9,h:0.5,fontFace:FONT,fontSize:11,valign:"middle",margin:0});
 pg(sl,4);}

// SLIDE 5 — JUSTIFICACIÓN / RETORNO
{const sl=pres.addSlide(); sl.background={color:C.offWhite};
 header(sl,"Justificación y Retorno Esperado",null,C.teal);
 sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.1,w:4.75,h:4.1,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
 sl.addShape(pres.shapes.RECTANGLE,{x:0.22,y:1.1,w:4.75,h:0.45,fill:{color:C.navy}});
 sl.addText("Por qué invertir aquí",{x:0.35,y:1.1,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
 sl.addText([
  "Villanueva es una de las tiendas críticas de la región (−34% en el año). Sin acción, seguirá restando a Norte 2 y a NOL.",
  "El incentivo es 100% variable: solo se paga si se cumplen las metas de unidades, sin costo fijo.",
  "Reemplaza el incentivo nacional del jefe volante, por lo que el costo incremental es acotado.",
 ].map(b=>({text:b,options:{bullet:true,breakLine:true,paraSpaceAfter:8}})),{x:0.4,y:1.65,w:4.45,h:3.4,fontFace:FONT,fontSize:10.5,color:C.slate,margin:0});
 sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.1,w:4.7,h:4.1,fill:{color:C.white},line:{color:C.gray2},shadow:shd()});
 sl.addShape(pres.shapes.RECTANGLE,{x:5.08,y:1.1,w:4.7,h:0.45,fill:{color:C.teal}});
 sl.addText("Retorno esperado",{x:5.21,y:1.1,w:4.5,h:0.45,fontFace:FONT,fontSize:12,bold:true,color:C.white,valign:"middle",margin:0});
 const rr=[["Concepto","Valor"],
  ["Meta de unidades (12–31 ago)","29 u"],
  ["Meta de cierre de mes (+10%)","32 u"],
  ["Inversión máxima del incentivo","L. 9,500"],
  ["Costo por unidad recuperada","≈ L. 330 / u"],
  ["Valor de venta estimado (32 u)","≈ L. 1.35 M"]];
 const tr=rr.map((r,ri)=>r.map((c,ci)=>({text:c,options:{fontSize:10.5,bold:ri===0,color:ri===0?C.white:C.dark,fill:ri===0?C.navy:(ri%2?"FFFFFF":"EEF3F9"),align:ci===0?"left":"center"}})));
 sl.addTable(tr,{x:5.24,y:1.7,w:4.4,colW:[2.85,1.55],border:{type:"solid",color:C.gray2,pt:0.5},rowH:0.44,valign:"middle"});
 sl.addText("El incentivo (máx. L. 9.5 mil) representa menos del 1% del valor de venta que busca recuperar.",{x:5.24,y:4.7,w:4.5,h:0.5,fontFace:FONT,fontSize:9,italic:true,color:C.slate,margin:0});
 pg(sl,5);}

// SLIDE 6 — SOLICITUD / CIERRE
{const sl=pres.addSlide(); sl.background={color:C.navy};
 sl.addShape(pres.shapes.RECTANGLE,{x:0,y:0,w:0.35,h:5.625,fill:{color:C.teal}});
 sl.addText("Solicitud de Aprobación",{x:0.6,y:1.5,w:9,h:0.8,fontFace:FONT,fontSize:30,bold:true,color:C.white,margin:0});
 sl.addText([
  {text:"Se solicita la aprobación del incentivo temporal para el Jefe Volante de la Sucursal Villanueva, por un monto máximo de ",options:{color:"D6E0EC",fontSize:14}},
  {text:"L. 9,500.00 (100% condicionado a resultados)",options:{bold:true,color:C.gold,fontSize:14}},
  {text:", vigente del 12 al 31 de agosto de 2026, con el objetivo de revertir la caída de la sucursal y cerrar el mes con crecimiento de al menos 10% vs 2025.",options:{color:"D6E0EC",fontSize:14}},
 ],{x:0.6,y:2.5,w:8.9,h:1.6,fontFace:FONT,margin:0});
 sl.addText("CD MOVESA · Dirección Comercial",{x:0.6,y:5.0,w:9,h:0.3,fontFace:FONT,fontSize:10,color:"9FB3C8",margin:0});}

const outPath=path.join(__dirname,"Plan_Recuperacion_Villanueva_Agosto2026.pptx");
pres.writeFile({fileName:outPath}).then(()=>console.log("OK ->",outPath)).catch(e=>console.error("ERR",e));
