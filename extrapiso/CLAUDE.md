# CLAUDE.md — Memoria del proyecto MOVESA · Extrapiso

> Archivo de contexto para continuar el desarrollo con **Claude en VS Code** (Claude Code).
> Claude Code lee automáticamente este archivo al abrir la carpeta.

## Qué es este proyecto

Plataforma web para que cada **jefe de tienda de MOVESA** calendarice actividades
**extrapiso**, defina metas y registre lo obtenido vs. la meta. Genera un **reporte
ejecutivo en Excel** consolidado por zona → región → tienda, y filtra por **número de
semana (Lunes–Sábado)**.

- **Stack:** PHP (PDO) + MySQL/MariaDB, corre en **XAMPP**.
- **Mapa:** Leaflet + OpenStreetMap (búsqueda con Nominatim) — sin API key.
- **Ubicación en el servidor:** `C:\xampp\htdocs\metricas\extrapiso`
- **URL local:** http://localhost/metricas/extrapiso/index.php
- **Base de datos:** `movesa_extrapiso` (usuario `root`, sin clave por defecto de XAMPP).

## Estructura de archivos

```
extrapiso/
├─ index.php            Dashboard + filtros (zona, región, tienda, tipo, semana, año) + KPIs
├─ actividad_form.php   Alta/edición de actividad con mapa Leaflet + cálculo de semana en vivo
├─ guardar.php          INSERT/UPDATE (calcula semana ISO y deriva zona/región de la tienda)
├─ resultados.php       Captura de obtenido vs meta + estado + observaciones
├─ eliminar.php         Borra actividad
├─ reporte_excel.php    Reporte ejecutivo .xls (agrupado zona→región→tienda, subtotales, % cumplimiento)
├─ reporte_semanal_excel.php  Reporte .xls plano por semana (# actividades, obt/meta, % efectividad,
│                        ventas USD contado/crédito de facturas) — mismos filtros que index.php
├─ tiendas.php          Listado admin de tiendas (activar/desactivar) agrupado por región
├─ tienda_form.php      Alta/edición de tienda (clave, nombre, región, estado, GPS)
├─ tienda_guardar.php   INSERT/UPDATE + toggle activo/inactivo (?toggle=id)
├─ facturas_subir.php   Recibe el Excel de facturas de resultados.php, valida contra
│                        OINV/ORTT (SQL Server) y guarda en facturas_actividad (MySQL)
├─ config/
│  ├─ db.php                 Conexión PDO a MySQL (movesa_extrapiso)
│  ├─ tiendas.php            $ZONAS y $TIPOS_ACTIVIDAD estáticos; $TIENDAS se carga de la
│  │                          tabla `tiendas` (BD). nombreTienda()/regionDeTienda() consultan BD.
│  ├─ sqlserver.local.php    Credenciales reales a SQL Server MOVESA (gitignored)
│  └─ sqlserver.example.php  Plantilla committeada de sqlserver.local.php
├─ includes/
│  ├─ header.php        Cabecera + navegación (incluye configs y functions)
│  ├─ footer.php
│  ├─ functions.php     semanaDeFecha(), rangoSemana(), h(), money(), pct(), pctClase(), horaFmt()
│  ├─ sqlserver.php     Conexión de SOLO LECTURA a SQL Server MOVESA + helpers de OINV/ORTT
│  ├─ xlsx_lite.php     Lector mínimo de .xlsx (ZipArchive + SimpleXML, sin PhpSpreadsheet)
│  └─ xlsx_writer.php   Escritor de .xlsx REAL (OOXML/ZIP vía ZipArchive) para los reportes —
│                        usado por reporte_excel.php y reporte_semanal_excel.php
├─ assets/style.css
└─ sql/schema.sql       Crea `movesa_extrapiso` + tablas `actividades`, `tiendas`, `facturas_actividad`
```

## Modelo de datos

**Zonas (macro) → Regiones**
- `NOL` = Norte1, Norte2, Litoral, Occidente
- `CSO` = CSO1, CSO2, Sur

**Tipos de actividad extrapiso:** Carpa comercial, Visita empresa amiga, Volanteo,
Barrido comercial, Feria de motos.

**52 tiendas** (tabla `tiendas` en BD; administrables desde `tiendas.php`):
Norte1 (7), Norte2 (9), Litoral (7), Occidente (6), CSO1 (7), CSO2 (9), Sur (7).
Dar de baja una tienda es *soft delete* (`activo=0`, nunca se borra la fila) para no
romper la resolución de nombre/región de actividades históricas.

**GPS de sucursales** (`tiendas.gps_lat`/`gps_lng`): cargado desde `UBICACIONES.xlsx`
(hoja SUCURSALES, columnas WHSCODE/WHSNAME/ZONA/LATITUDE/LONGITUDE) emparejado por
nombre contra las 52 tiendas — ver el bloque `INSERT ... ON DUPLICATE KEY UPDATE` en
`sql/schema.sql`. Se usa para centrar el mapa Leaflet en `actividad_form.php` al elegir
la tienda (JS `TIENDA_GPS`, ver `config/tiendas.php` → `$TIENDAS_GPS`). Editable desde
`tienda_form.php`.

**Tabla `actividades`** (ver `sql/schema.sql`): zona, region, tienda_id, tienda_nombre,
jefe_tienda, tipo_actividad, lugar_nombre, lugar_lat, lugar_lng, fecha_inicio, fecha_fin,
hora_inicio, hora_fin, semana, anio, meta_cotizaciones, meta_ingresos,
meta_venta (unidades, no $), objetivo, obt_cotizaciones, obt_ingresos,
obt_venta (unidades, no $), observaciones, estado.

**Tabla `facturas_actividad`**: detalle adicional por actividad — NO reemplaza
`obt_venta`/`obt_ingresos` (decisión explícita del usuario). Ver "Facturas reales
(OINV)" abajo.

## Facturas reales (OINV) — `resultados.php`

El jefe de tienda puede subir en `resultados.php` un `.xlsx` con una columna
**"Documento"** (números de factura/DocNum generados por la actividad).
`facturas_subir.php` los valida contra `MOVESA.dbo.OINV` (SQL Server, mismo servidor
del dashboard principal) usando `includes/sqlserver.php`:

- **Conexión de solo lectura** a MOVESA vía `conectarMovesa()` — credenciales en
  `config/sqlserver.local.php` (gitignored; plantilla en `sqlserver.example.php`).
  Nunca escribe en SQL Server.
- **`DocNum` NO es único en OINV** (se repite entre series/años distintos; `DocEntry`
  sí lo es) — `buscarFacturaOinv()` hace `ORDER BY DocEntry DESC` y toma la más
  reciente. Esto se descubrió probando en vivo: un DocNum devolvía por defecto una
  factura de 2023 en vez de la de 2026 real.
- **Tipo de venta** por prefijo de `CardCode`: `CL%` → CONTADO, `SK%` → CREDITO, si no
  → OTRO (misma convención que `c:\xampp\htdocs\metricas\CLAUDE.md`).
- **Descripción y N° de serie**: join a `INV1` por `DocEntry` (`OINV.DocEntry =
  INV1.DocEntry`, vía `lineasFacturaInv1()`), columnas `Dscription` y `U_MSERIE`.
  Una factura puede tener varias líneas (moto + accesorios + envío); se guardan
  concatenadas en `facturas_actividad.descripcion`/`numero_serie` (solo líneas con
  serie no vacía para `numero_serie`, ya que accesorios/envío no la tienen).
- **Valor en USD**: si `DocCur='USD'`, usa `DocTotalFC` directo. Si es LPS (caso más
  común), convierte `DocTotal / tasa` usando la tabla `ORTT` de SAP B1
  (`tasaUsdEnFecha()`): `SELECT TOP 1 Rate FROM ORTT WHERE Currency='USD' AND
  RateDate <= @fecha_factura ORDER BY RateDate DESC`. Importante: `ORTT` tiene filas
  basura con fechas futuras absurdas (año 2104) — filtrar por `RateDate <= @fecha`
  (la fecha real de la factura) las evita naturalmente.
- **Por qué OINV y no la vista `PT_VW_GENERAL_VENTAS_MOTOS`**: esa vista solo tiene
  líneas de motos; una factura de una actividad extrapiso puede incluir otros
  artículos y no aparecer ahí. Se confirmó en vivo con un `DocNum` real que no
  tenía filas en la vista. `OINV` es a nivel de encabezado, captura el total real.
- **Acumular, no reemplazar**: `facturas_actividad` tiene `UNIQUE(actividad_id,
  documento)` + `INSERT ... ON DUPLICATE KEY UPDATE`, así que subir un Excel nuevo
  agrega documentos nuevos y actualiza los que ya existían, sin duplicar filas
  (decisión explícita del usuario).
- **Lectura del .xlsx**: no hay PhpSpreadsheet instalado; `includes/xlsx_lite.php` lee
  el .xlsx con `ZipArchive` (extensión `zip` de PHP, habilitada a propósito para esto
  en `C:\xampp\php\php.ini` — estaba comentada `;extension=zip` de fábrica) +
  `SimpleXML` con namespaces despojados por regex.

## Lógica clave

- **Número de semana:** ISO-8601 (`date('W')` / `date('o')` en PHP). Cada semana va de
  **Lunes a Domingo**, así los días hábiles Lun–Sáb caen en la misma semana. Se calcula
  a partir de `fecha_inicio`. El preview en JS del formulario coincide exacto con PHP
  (verificado). Rango Lun–Sáb con `rangoSemana()`.
- **Derivación automática:** al guardar, la zona y región se derivan de la tienda
  seleccionada con `regionDeTienda()` y `zonaDeRegion()`.
- **Reporte Excel:** `reporte_excel.php` — **tabla plana**, una fila por actividad,
  con Semana/Zona/Región/Tienda/Tipo actividad como columnas reales (no filas de
  agrupación fusionadas). Respeta los mismos filtros del dashboard vía query string
  (acotan qué actividades trae la consulta) y además el rango se convierte en una
  **Tabla de Excel real** vía `xlsTabla()` (autofiltro incluido en el encabezado).
  *Nota: antes agrupaba NOL/CSO → región → tienda con filas de subtotal fusionadas;
  se aplanó porque una Tabla de Excel exige un rango rectangular uniforme (sin filas
  fusionadas/blancas en medio) — decisión explícita del usuario al pedir botones de
  filtro por columna.*
- **Reporte semanal:** `reporte_semanal_excel.php` — misma idea pero una fila por
  **Semana + Zona + Región + Tienda + Tipo actividad** (antes agregaba todo en una
  sola fila por semana; se desagregó para poder filtrar por esas columnas).
  Por fila: # actividades, cotizaciones/ingresos/venta obt vs meta, **Efectividad =
  obt_venta / obt_ingresos × 100** (no es promedio de indicadores — decisión
  explícita del usuario, mide qué % de los ingresos de crédito se convirtieron en
  venta), y las ventas reales en USD (contado/crédito) desde `facturas_actividad`,
  agregadas por semana+tienda+tipo. También con `xlsTabla()`.
- **Segmentación de datos (Slicers):** el usuario pidió botones de "Segmentación de
  datos" (Slicers) tipo tarjeta para Zona/Región/Semana/Tipo — **se decidió NO
  generarlos por código**: los Slicers de Excel sobre una Tabla normal usan una parte
  muy poco documentada del OOXML (Excel crea una tabla dinámica oculta por detrás) y
  el riesgo de corromper el archivo sin poder probarlo en Excel real era alto — ya
  hubo dos vueltas previas de "Excel no abre bien el archivo" en este proyecto
  (ver más abajo). En su lugar, ambos reportes exportan como **Tabla de Excel real**
  (`xlsTabla()`), y el usuario agrega los Slicers él mismo una vez abierto el archivo:
  clic en la tabla → pestaña "Diseño de tabla" → "Insertar Segmentación de datos" →
  marcar Zona/Región/Semana/Tipo actividad. Toma 10 segundos y no depende de que el
  XML generado a mano acierte en una parte del formato que no se puede validar sin
  Excel real.
- **`xlsTabla($rango, $nombre, $columnas)`** (en `includes/xlsx_writer.php`): convierte
  el rango encabezado+datos en una Tabla de Excel real (`xl/tables/table1.xml` +
  `xl/worksheets/_rels/sheet1.xml.rels` + `<tableParts>` en el worksheet + entrada en
  `[Content_Types].xml`). `$columnas` debe coincidir EXACTO con el texto del
  encabezado de cada columna. Las Tablas no admiten celdas fusionadas dentro de su
  rango — el caso "sin datos" escribe una fila con celdas vacías individuales, nunca
  una celda fusionada. `xlsFilaActual()` devuelve el número de fila actual para armar
  el rango (`"A{header}:O{ultima}"`) sin llevar la cuenta manualmente. Existe también
  `xlsAutoFiltro($rango)` (autofiltro simple, sin convertir a Tabla) para casos donde
  no haga falta una Tabla completa.
- **Formato de los reportes: .xlsx REAL** (OOXML/ZIP, vía `includes/xlsx_writer.php`
  + `ZipArchive`), no un truco de texto disfrazado de Excel. Historial de intentos:
  1. HTML-como-.xls → Excel mostraba "el formato y la extensión no coinciden".
  2. SpreadsheetML-como-.xls (XML nativo de Excel 2003) → **igual mostraba la
     advertencia** en Excel moderno (probado en vivo, no alcanzó).
  3. **.xlsx real armado a mano** (`[Content_Types].xml`, `_rels/`, `xl/workbook.xml`,
     `xl/styles.xml`, `xl/worksheets/sheet1.xml`, comprimidos con `ZipArchive`) → esta
     es la que quedó. Es el mismo formato binario que produce Excel al guardar, así
     que la advertencia no puede aparecer. Sigue sin requerir PhpSpreadsheet/Composer.
  `xlsx_writer.php` expone el mismo API que el escritor anterior (`xlsAbrir`,
  `xlsFilaInicio`/`xlsFilaFin`, `xlsCeldaTxt`/`xlsCeldaNum`/`xlsCeldaVacia`,
  `xlsCerrar`) para que `reporte_excel.php`/`reporte_semanal_excel.php` no tuvieran
  que cambiar su lógica, solo el `require` y la extensión de archivo.

## Instalación (recordatorio)

1. Importar `sql/schema.sql` en phpMyAdmin (con la base `movesa_extrapiso` seleccionada
   si vuelve el aviso "#1046 Base de datos no seleccionada").
2. Copiar la carpeta a `C:\xampp\htdocs\metricas\extrapiso`.
3. Apache + MySQL en Start. Abrir la URL local.

## ⚠️ Problema conocido / nota de codificación

Durante la creación inicial, `config/tiendas.php` recibió **bytes nulos (0x00)** que
causaban `Parse error: unexpected character 0x00`. Fue un artefacto del entorno de
edición remoto, no del contenido. **En VS Code esto no ocurre.**
- Si algún archivo vuelve a fallar con 0x00: guardarlo como **UTF-8 (sin BOM)**.
- La versión actual está limpia y corriendo.

## Próximos pasos sugeridos (para continuar en VS Code)

1. ~~**Autenticación / login** por tienda y por zona~~ — **diferido**: este desarrollo
   se integrará a otro portal que ya tiene su propio login/usuarios/roles. No implementar
   auth propia aquí; cuando se integre, conectar con ese sistema.
2. ~~**Mover las tiendas a la base de datos**~~ — **hecho**. Tabla `tiendas` (id, nombre,
   region, activo) + `tiendas.php`/`tienda_form.php`/`tienda_guardar.php` para administrarlas
   desde la interfaz (alta, edición, activar/desactivar). `config/tiendas.php` sigue
   exponiendo `$TIENDAS`, `nombreTienda()`, `regionDeTienda()`, `zonaDeRegion()` con la
   misma firma de antes, ahora respaldados por la BD — el resto de la app no cambió.
3. **Gráficas en el dashboard** (cumplimiento por región/semana) con Chart.js.
4. **Integración al menú del proyecto `metricas`** (enlace desde el sistema principal).
5. **Exportar a .xlsx real** con PhpSpreadsheet (composer) si se requiere formato nativo.
6. **Validaciones** (fecha_fin >= fecha_inicio, metas >= 0) y control de duplicados.
7. **Despliegue en red:** para acceso desde otras PC, servir por la IP del servidor XAMPP
   y ajustar permisos/firewall; considerar respaldo diario de la base.
8. **Commit a git:** existe el flujo `commit-metricas` (git add/commit/push a origin main).

## Comandos útiles

- Respaldo de BD: `mysqldump -u root movesa_extrapiso > backup.sql`
- Restaurar: `mysql -u root movesa_extrapiso < backup.sql`
