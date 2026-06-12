# Dashboard Comercial — Notas de Desarrollo

> Última actualización: 2026-04-22  
> Entorno: XAMPP local · SQL Server 192.168.1.3 · PHP MVC · Chart.js

---

## Changelog — Cambios recientes (2026-04-22)

### 14. Corrección de zona CSO1 al filtrar por región NOL

**Bug**: Al filtrar por región `NOL`, aparecía la zona `CSO1` en los gráficos.

**Causa raíz**: Las tiendas **SUC55 (MEGAMALL)** y **SUC56 (TOWNCENTER)** son sucursales de San Pedro Sula con `REGION = NOL` (correcto), pero en la tabla `OWHS` tienen `U_ZONA = CSO1` (dato incorrecto en OWHS).

**Diagnóstico**: Se confirmó con `debug_region.php` que ambas tienen `REGION = NOL` y `U_ZONA = CSO1`. Se verificó con `debug_sp_zonas.php` que el SP les asigna correctamente `SUC_ZONA = NORTE2`.

**Fix en `DashboardController.php`** — la resolución de zona en el loop de ventas ahora usa `$goalsMap` (del SP) como fuente autoritativa, con `U_ZONA` de OWHS solo como fallback:

```php
$sucCode = $v['ALMACEN_VENTA'];
// Zona: usar el SP (goalsMap) como fuente autoritativa.
// OWHS puede tener U_ZONA incorrecto para algunas tiendas (ej: SPS asignadas a CSO1).
$zona = trim($sucCode ?? '') && isset($goalsMap[trim($sucCode)])
    ? ($goalsMap[trim($sucCode)]['zona'] ?: $v['U_ZONA'])
    : $v['U_ZONA'];
```

**Resultado**: Al filtrar NOL, solo aparecen NORTE1 y NORTE2. CSO1 ya no aparece.

---

## Changelog — Cambios anteriores (2026-04-21)

### 8. Filtro de Región

- Nuevo campo `T0.REGION` agregado al SELECT de `getSalesData()`.
- `getSalesData()` acepta parámetro `$region = 'TODAS'`. WHERE: `LTRIM(RTRIM(T0.REGION)) COLLATE SQL_Latin1_General_CP850_CI_AS = :region OR :region2 = 'TODAS'`.
- `getFilterOptions()` devuelve ahora `{ zonas, modelos, regiones }` — query usa `LTRIM(RTRIM(T0.REGION))` para evitar espacios.
- `api_data()` lee `$_GET['region'] ?? 'TODAS'` y lo pasa a ambas llamadas `getSalesData()`.
- `$isFiltered` solo invalida metas para **Marca** y **Modelo** (la región NO invalida metas porque el SP devuelve metas por tienda individual).
- Dropdown `#regionFilter` agregado al topbar entre Marca y Zona, con opción por defecto `value="TODAS"`.
- `loadFilterOptions()` puebla `#regionFilter` desde `data.regiones`.
- `fetchData()` envía el parámetro `region` en los URL params.
- Pre-carga desde goalsRaw: cuando `$region !== 'TODAS'` se omite (el SP no tiene campo de región; solo aparecen tiendas con ventas reales). Las metas se aplican igual en el paso posterior.

### 9. Refactor de lógica de metas — `goalsMap` y aplicación en dos pasos

**Problema anterior**: las metas se asignaban dentro del loop de pre-carga, por lo que tiendas que llegaban solo desde el loop de ventas (con filtro de región activo) nunca recibían sus metas.

**Solución**:
1. Se construye `$goalsMap[SUC_CODE]` desde `$goalsRaw` antes de cualquier loop.
2. Pre-carga de tiendas/zonas desde `$goalsMap` (solo cuando `$region === 'TODAS'`; respeta filtro de zona).
3. Después de procesar todo el loop de ventas, se aplican metas en un segundo paso iterando `$tiendasData` y cruzando con `$goalsMap`. Esto garantiza que tiendas que solo aparecen por ventas reales también reciban sus metas.
4. Las metas en `$chartPorZona` también se acumulan en este segundo paso.

### 10. Corrección de descuadre Zonas vs Tiendas

**Bug**: `$chartPorZona` acumulaba unidades desde `$v['U_ZONA']` en el loop de ventas. Si el `LEFT JOIN OWHS` no encontraba match para un `SUC_CODE`, `U_ZONA` quedaba `NULL` y esa venta se sumaba a la tienda pero NO a la zona.

**Fix**: después del loop de ventas y antes de aplicar metas, se resetean los totales de ventas en `$chartPorZona` y se recalculan sumando desde `$tiendasData` (agrupando por `$tienda['zona']`). Así los totales de zona siempre son exactamente la suma de sus tiendas.

### 11. Dona de % Participación por Región en Resumen Ejecutivo

- `$chartPorRegion` acumulado en el loop de ventas (por `T0.REGION`), enviado en `charts.regiones`.
- Layout del Resumen Ejecutivo: `.main-chart` pasó de `grid-column: 1/-1` a `span 2`; la dona de región ocupa la columna restante con clase `.region-chart` (400px).
- `renderCharts()` llama a `renderPercentDoughnut('regionesParticipacion', 'chartRegionesParticipacion', ...)`.

### 12. Exportación a Excel — Tiendas y Asesores

- SheetJS (`xlsx@0.18.5`) agregado vía CDN en `main.php`.
- Botón **📥 Exportar Excel** en las vistas `tiendas.php` y `asesores.php`, mismo estilo glass verde que el resto del dashboard.
- `exportTiendasToExcel()`: exporta la tabla de tiendas con los mismos datos y orden que la vista (ranking por venta descendente), incluye fila TOTAL GENERAL. Archivo: `Tiendas_AAAAMMDD.xlsx`.
- `exportAsesorestoExcel()`: exporta la tabla de asesores ordenada por tienda + unidades. Archivo: `Asesores_AAAAMMDD.xlsx`.
- Ambas funciones leen de `window.currentData` (respetan filtros activos al momento de exportar).
- **Nota**: usar `sed -i 's/\\!/!/g'` si se agregan funciones via bash heredoc, ya que bash escapa los `!` en ese contexto.

### 13. Topbar — título eliminado

- Se eliminó el bloque `<div class="page-title">` del topbar en `main.php`. El topbar ahora muestra solo los filtros.

---

## Changelog — Cambios anteriores (2026-04-20)

### 7. Rediseño de Vista de Zonas y Lógica de Metas

- **Gráficos en Zonas**: La sección de gráficos en `dashboard/zonas.php` se dividió en dos columnas (50/50). Altura fija de **400px** para evitar deformaciones y mejorar la visualización del donut.
- **Reordenamiento de Columnas**: En las tablas de **Zonas** y **Tiendas**, se cambió el orden de las columnas para mostrar primero la **Meta** y luego la **Venta Actual** (ej: `Meta Total | Venta Total`).
- **Filtrado de Metas**: Las metas obtenidas del SP son globales. Se implementó una lógica en `DashboardController` que pone las metas en 0 si se aplica un filtro de **Marca** o **Modelo**, evitando comparaciones de cumplimiento incorrectas.
- **Inicialización de Tablas**: Ahora las tablas de Zonas y Tiendas se inicializan con todas las sucursales/zonas definidas en las metas, permitiendo ver filas con ventas en 0 si la zona no ha tenido actividad bajo los filtros seleccionados.

### 1. Filtros dinámicos de Zona y Modelo en el topbar

- Nuevo endpoint `GET /dashboard/api_filters` que devuelve `{ zonas, modelos }` distintos de los últimos 24 meses.
- `loadFilterOptions()` en `dashboard.js` pobla los selects `#zoneFilter` y `#modelFilter` al cargar.
- `getSalesData()` y el controlador `api_data()` aceptan parámetros `zone` y `model` con sentinelas `TODAS` / `TODOS` (sin filtro).
- Los dropdowns siguen el mismo estilo `glass-input` del filtro de Marca existente.

### 2. Selector de Granularidad (Día / Semana / Mes)

- Dropdown `#granularity` en el topbar, default **Día**.
- Al cambiar ajusta **automáticamente** el rango de fechas y dispara `fetchData()` (ver tabla abajo).
- La agregación visual de la gráfica de Evolución la hace el helper `aggregateEvolucion(obj, gran, refYear)` en cliente (ISO week + nombre de mes en español, sin cambios en backend).
- Afecta KPIs, los tres gráficos del Resumen Ejecutivo y la tabla Detalle por Zona.

### 3. Alineación de `U_ZONA` con `ALMACEN_VENTA` (SUC_CODE)

- Antes: la zona venía de `OWHS` joined por `T0.WHSCODE` (almacén de stock) → inconsistencia con tiendas.
- Ahora: JOIN `OWHS T7` por `T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS`.
- `ALMACEN_VENTA` se expone como alias de `T0.SUC_CODE`, alineado con la tabla de referencia `#DETALLE_VENTAS`.
- Se eliminó por completo el antiguo JOIN `T5` sobre WHSCODE.
- Aplicado también en `getFilterOptions()` para que las zonas del dropdown sean las de la sucursal de venta.

### 4. Split del área de Zonas + donut de % participación

- La grilla `.charts-container` pasó de `2fr 1fr` a `repeat(3, 1fr)`.
- Layout del Resumen Ejecutivo ahora tiene 4 gráficos: **Evolución** (full-width) + **Ventas por Zona** (bar) + **% Participación por Zona** (donut) + **Mix por Segmento** (donut).
- Nuevo `<canvas id="chartZonasParticipacion">` en `dashboard/index.php`.

### 5. % participación + leyenda blanca en donuts

- Plugin Chart.js `DoughnutPercentPlugin` dibuja el `%` dentro de cada porción (omite < 4% para no solapar).
- La leyenda muestra `Etiqueta XX.X%`, forzando `fontColor: '#ffffff'` y `color: '#ffffff'` en cada item para sobrescribir `Chart.defaults.color = '#94a3b8'`.
- Tooltip muestra valor formateado (USD/unidades) + porcentaje.
- Todo extraído al helper reusable `renderPercentDoughnut(chartKey, canvasId, labels, values, isUSD)`.

### 6. Toggle USD / Unidades

- El dropdown `#metricToggle` cambia entre valor monetario y unidades en todos los charts sin refetch (re-render con `window.currentData`).

---

## Filtros del topbar (orden izquierda → derecha)

| Control      | ID               | Tipo                    | Valor por defecto     | Efecto al cambiar                      |
| ------------ | ---------------- | ----------------------- | --------------------- | -------------------------------------- |
| Granularidad | `#granularity`   | select (Día/Semana/Mes) | Día                   | Ajusta rango de fechas + `fetchData()` |
| Métrica      | `#metricToggle`  | select (USD/Unidades)   | USD                   | Re-render sin refetch                  |
| Fecha inicio | `#startDate`     | date                    | `Y-m-01`              | Aplica al click en Filtrar             |
| Fecha fin    | `#endDate`       | date                    | `Y-m-t`               | Aplica al click en Filtrar             |
| Marca        | `#brandFilter`   | select                  | Todas                 | Aplica al click en Filtrar             |
| Región       | `#regionFilter`  | select (dinámico)       | Todas las Regiones    | Aplica al click en Filtrar             |
| Zona         | `#zoneFilter`    | select (dinámico)       | Todas las Zonas       | Aplica al click en Filtrar             |
| Modelo       | `#modelFilter`   | select (dinámico)       | Todos los Modelos     | Aplica al click en Filtrar             |
| Filtrar      | `#btnFilter`     | button                  | —                     | Dispara `fetchData()`                  |

---

## Arquitectura del Proyecto

```
metricas/
├── index.php                        ← Entry point, autoloader y router
├── app/
│   ├── Core/
│   │   ├── Database.php             ← Singleton PDO (SQL Server via sqlsrv)
│   │   ├── Controller.php           ← Base controller (jsonResponse, view)
│   │   └── Router.php               ← Dispatcher URL → Controller::method
│   ├── Controllers/
│   │   └── DashboardController.php  ← api_data(), index(), zonas(), tiendas(), asesores()
│   ├── Models/
│   │   └── SalesRepository.php      ← Queries SQL y SP calls
│   └── Views/
│       ├── layouts/main.php         ← Layout principal con nav, CSS, JS
│       └── dashboard/
│           ├── index.php            ← Resumen Ejecutivo (KPIs + charts)
│           ├── zonas.php            ← Tabla detalle por zona
│           ├── tiendas.php          ← Tabla ranking de tiendas
│           └── asesores.php         ← Tabla ranking de asesores
└── public/
    ├── css/main.css
    └── js/dashboard.js              ← Chart.js + renderizado dinámico
```

---

## Base de Datos

- **Servidor**: 192.168.1.3
- **DB principal**: `MOVESA`
- **Usuario app**: `rjovel`
- **Vista principal de ventas**: `MOVESA..PT_VW_GENERAL_VENTAS_MOTOS`
- **Vista usuarios/vendedores**: `MOVESA..PT_VW_USUARIOS` (campo nombre: `NOMBRE`)
- **SP de metas**: `MOVESA..SP_MOTOS_DASHBOARD_GENERAL`

### Llamada al SP de metas

```sql
EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL
    @FUNCION = 'KPI X TIENDA',
    @VENDEDOR = NULL,
    @PLANILLA = '202604'   -- formato YYYYMM
```

**Columnas relevantes del SP:**
| Campo | Descripción |
|---|---|
| `SUC_CODE` | Clave de la sucursal (join con `ALMACEN_VENTA`) |
| `SUC_ZONA` | Zona de la sucursal (join con zonas) |
| `SUC_DESCRIPCION` | Nombre de la sucursal |
| `META_CREDITO` | Meta USD ventas de crédito |
| `META_CONTADO` | Meta USD ventas de contado |
| `META_UNIDADES` | Meta en unidades |

---

## SalesRepository — Métodos

### `getSalesData($startDate, $endDate, $brand, $zone='TODAS', $model='TODOS', $region='TODAS')`

- Query principal sobre `PT_VW_GENERAL_VENTAS_MOTOS`
- Filtra por `CANAL IN ('CD','TELEVENTAS')`
- Filtros opcionales: `MARCA`, `U_ZONA`, `MODELO`, `REGION` (sentinelas `TODAS`/`TODOS` = sin filtro)
- Filtro de región usa `LTRIM(RTRIM(T0.REGION)) COLLATE SQL_Latin1_General_CP850_CI_AS` para evitar problemas de collation y espacios.
- **Código de sucursal**: `ALMACEN_VENTA` = `T0.SUC_CODE`
- **Zona y nombre de sucursal**: JOIN `OWHS T7` por `T7.WhsCode = T0.SUC_CODE` (NO por `T0.WHSCODE`). `U_ZONA` puede ser NULL si no hay match en OWHS — ver nota sobre recálculo de zonas.
- Devuelve: `VENDEDOR`, `NOMBRE_VENDEDOR`, `ALMACEN_VENTA`, `NOMBRE_ALMACEN_VENTA`, `U_ZONA`, `REGION`, `FECHA`, `CANTIDAD`, `TOTAL_CONTADO_USD`, `TOTAL_CREDITO_USD`, `MARCA`, `MODELO`, `SEGMENTO`

### `getFilterOptions()`

- Devuelve `{ zonas: [...], modelos: [...], regiones: [...] }` tomando valores distintos de los últimos 24 meses
- Región usa `LTRIM(RTRIM(T0.REGION))` en SELECT y ORDER para consistencia con el filtro del WHERE
- Usado por el endpoint `api_filters` para poblar los dropdowns del topbar

### `getZonasGoals($startDate)`

- Llama al SP con `@PLANILLA` derivada de la fecha de inicio
- Retorna todas las filas del SP (una por sucursal)

### `getLast3MonthsSalesBySeller($endDate)`

- Calcula los 3 meses completos anteriores al mes de `$endDate`
- Agrupa por `VENDEDOR + SUC_CODE`, devuelve `UNIDADES_3M`
- Usada para calcular la proporción de carga por vendedor

---

## DashboardController — Flujo `api_data()`

```
Parámetros GET: start, end, brand, zone, model, region

1. getSalesData(mesActual,   brand, zone, model, region) → ventas
2. getSalesData(mesAnterior, brand, zone, model, region) → ventasPrev (YoY)
3. getZonasGoals(startDate)                              → goalsRaw
4. getLast3MonthsSalesBySeller(endDate)                  → hist3m

5. Construir $goalsMap[SUC_CODE] desde goalsRaw
   $isFiltered = (brand !== 'TODAS' || model !== 'TODOS')
   — Región y zona NO invalidan metas

6. Pre-cargar $tiendasData y $chartPorZona desde $goalsMap
   (solo si region === 'TODAS'; respeta filtro de zona)

7. Loop ventas → agregar:
   - KPIs globales
   - chartPorMarca, chartPorSegmento, chartPorRegion
   - chartPorZona ventas (via U_ZONA — puede ser NULL si OWHS sin match)
   - tiendasData  (via SUC_CODE — siempre confiable)
   - asesoresData (indexado por VENDEDOR)
   - evolucionDiaria (rellenada con todos los días del rango)

8. Recalcular totales de ventas en chartPorZona sumando desde tiendasData
   (corrige discrepancias por U_ZONA = NULL en el JOIN con OWHS)

9. Aplicar metas desde $goalsMap a cada entrada de $tiendasData
   (si !$isFiltered). También acumula metas en chartPorZona.

10. Calcular diasRestantes (excluye domingos)
    desde max(hoy, startDate) hasta endDate

11. Loop hist3m → hist3mBySuc[SUC_CODE][VENDEDOR] = UNIDADES_3M

12. Loop asesoresData → calcular por vendedor:
    - proporcion         = seller3m / total3m_tienda
    - faltante_asignado  = faltante_tienda * proporcion
    - req_diario         = faltante_asignado / diasRestantes

13. jsonResponse({ diasRestantes, kpis, charts, tiendas, asesores })
```

### Regla de metas (`$isFiltered`)

| Filtro activo | ¿Se muestran metas? | Motivo |
|---|---|---|
| Ninguno | ✅ Sí | Comparación válida |
| Solo Zona | ✅ Sí | SP devuelve metas por tienda individual |
| Solo Región | ✅ Sí | SP devuelve metas por tienda individual |
| Marca o Modelo | ❌ No (= 0) | SP es global de motos, no por marca/modelo |

---

## Estructura JSON de respuesta

```json
{
  "diasRestantes": 10,
  "kpis": { "unidades": 609, "venta_total_usd": 1025665, ... },
  "charts": {
    "marcas":   { "HERO": { "usd": 90795, "unidades": 66 }, ... },
    "regiones": { "NOL": { "usd": 450000, "unidades": 210 }, "CSO": { ... }, ... },
    "zonas": {
      "CSO1": {
        "usd": 249011, "unidades": 131,
        "credito": 78397, "contado": 170613,
        "meta_credito": 321200, "meta_contado": 262800, "meta_unidades": 360
      }
    },
    "zonas_prev": { ... },
    "evolucion": { "04-01": { "usd": 68428, "unidades": 38, "is_sunday": false }, ... },
    "evolucion_prev": { ... }
  },
  "tiendas": {
    "SUC01": {
      "nombre": "Sucursal Movesa SPS Las Acacias",
      "zona": "NORTE2", "ventas": 59606, "unidades": 36,
      "credito": 32737, "contado": 26869,
      "meta_credito": 72600, "meta_contado": 59400, "meta_unidades": 88
    }
  },
  "asesores": {
    "CD1201": {
      "nombre": "Juan Pérez López", "codigo": "CD1201",
      "suc_code": "SUC01", "tienda": "...", "zona": "NORTE2",
      "ventas": 10431, "unidades": 8,
      "unidades_3m": 45, "proporcion": 54.2,
      "faltante_asignado": 28.2, "req_diario": 2.8
    }
  }
}
```

---

## Frontend — `dashboard.js`

### Funciones principales

| Función                                                       | Descripción                                                                                     |
| ------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| `fetchData()`                                                 | Llama a `api_data` (con brand, region, zone, model) y despacha a cada render según la vista    |
| `updateKPIs(kpis)`                                            | Rellena los badges de KPI del Resumen Ejecutivo                                                 |
| `renderCharts(charts)`                                        | Dibuja Evolución, Zonas barra, Zonas donut %, Regiones donut %, Segmentos donut %               |
| `renderPercentDoughnut(key, canvasId, labels, values, isUSD)` | Helper reusable: donut con % dentro de la porción, leyenda con % al lado, tooltip con valor + % |
| `renderZonas(zonas, zonasPrev)`                               | Gráfico + tabla detalle de zonas con metas                                                      |
| `renderTiendas(tiendas, diasRestantes)`                       | Tabla ranking tiendas con metas + Req. Diario + TOTAL GENERAL                                   |
| `renderAsesores(asesores, diasRestantes)`                     | Tabla asesores con proporción 3M + req. diario, ordenada por tienda                             |
| `filterTable(tableId, query)`                                 | Filtro en tiempo real; re-numera el ranking tras filtrar                                        |
| `aggregateEvolucion(obj, gran, refYear)`                      | Re-agrega evolución diaria a nivel semana/mes (ISO week + mes en español)                       |
| `loadFilterOptions()`                                         | Puebla los dropdowns de Región, Zona y Modelo al cargar la página                               |
| `exportTiendasToExcel()`                                      | Exporta tabla de tiendas a `Tiendas_AAAAMMDD.xlsx` usando SheetJS                               |
| `exportAsesorestoExcel()`                                     | Exporta tabla de asesores a `Asesores_AAAAMMDD.xlsx` usando SheetJS                             |

### Filtro de Granularidad (topbar)

Dropdown `#granularity` con tres valores: **Día** (default), **Semana**, **Mes**.
Al cambiar, el handler **ajusta automáticamente el rango de fechas** y dispara `fetchData()` para que KPIs, gráficos y tablas (incluida Detalle por Zona) se recalculen.

| Granularidad | Rango de fechas aplicado                                                |
| ------------ | ----------------------------------------------------------------------- |
| Día          | Mes actual (`Y-m-01` → `Y-m-t`)                                         |
| Semana       | Año en curso completo (`Y-01-01` → `Y-12-31`), eje X = ISO week         |
| Mes          | Año en curso completo (`Y-01-01` → `Y-12-31`), eje X = meses en español |

### Semáforos de colores

| Contexto               | Verde        | Blanco/Neutro | Rojo   |
| ---------------------- | ------------ | ------------- | ------ |
| % Logro metas          | ≥ 100%       | —             | < 100% |
| Req. Diario (Tiendas)  | ≤ 3 unid/día | 4–6           | > 6    |
| Req. Diario (Asesores) | ≤ 2 unid/día | 3–4           | > 4    |

### Gráficos combinados (Chart.js)

- **Barras**: Año Actual
- **Línea punteada**: Año Anterior
- `interaction: { mode: 'index', intersect: false }` → tooltip muestra ambos valores al hover
- Domingos marcados en rojo en el eje X

---

## Vistas — Columnas de tablas

### Zonas (`/dashboard/zonas`)

`Zona | Venta Crédito | Meta Crédito | % Crédito | Venta Contado | Meta Contado | % Contado | Venta Total | Meta Total | % General | Unidades | Meta Unidades | % Unidades`

### Tiendas (`/dashboard/tiendas`)

`# | Tienda | Zona | Venta Crédito | Meta Crédito | % Crédito | Venta Contado | Meta Contado | % Contado | Venta Total | Meta Total | % General | Unidades | Meta Unidades | % Unidades | Req. Diario`

- Fila **TOTAL GENERAL** al pie
- Filtro de búsqueda en tiempo real

### Asesores (`/dashboard/asesores`)

`# | Vendedor (Nombre + Código) | Tienda | Zona | Venta (USD) | Unidades Mes | Unidades 3M | % Carga Tienda | Unid. Asignadas | Req. Diario`

- Línea separadora por tienda
- Filtro de búsqueda en tiempo real

---

## Notas Importantes

1. **`error_reporting(0)` en `api_data()`**: suprime warnings para no corromper el JSON.
2. **`$tiendasData` indexada por `SUC_CODE`**: permite el cruce exacto con el SP de metas.
3. **Cache busting**: los archivos CSS/JS se cargan con `?v=<?= time() ?>` en `main.php`.
4. **Sin historial 3M**: si un vendedor no tiene datos históricos, la carga se divide equitativamente entre los vendedores de su tienda.
5. **`diasRestantes`**: excluye domingos estrictamente. No contempla feriados (posible mejora futura).
6. **U_ZONA puede ser NULL o incorrecto**: el JOIN `LEFT JOIN OWHS T7 ON T7.WhsCode = T0.SUC_CODE` no garantiza match ni datos correctos para todos los registros. Dos problemas conocidos: (a) NULL cuando no hay match en OWHS — por eso los totales de `$chartPorZona` se recalculan desde `$tiendasData`; (b) `U_ZONA` incorrecto en OWHS (ej: SUC55 y SUC56 tienen `U_ZONA=CSO1` pero son tiendas de SPS/NORTE2) — por eso el loop de ventas usa `$goalsMap` (SP) como fuente autoritativa de zona.
7. **SheetJS vía CDN**: `xlsx@0.18.5` cargado en `main.php`. Los exports leen `window.currentData` directamente, respetando los filtros activos al momento de exportar.
8. **Bash heredoc y `!`**: al agregar código JS vía `cat >> file << 'HEREDOC'`, bash puede escapar `!` como `\!`. Corregir con `sed -i 's/\\!/!/g' archivo.js`.
9. **`use PDOException;`** declarado en `SalesRepository.php` para que Intelephense resuelva la clase desde el namespace global y no como `app\Models\PDOException`.

---

## Pendientes Futuros

- [ ] Migrar credenciales DB a archivo `.env`
- [ ] Agregar cache a nivel servidor para el SP de metas
- [ ] Integrar `fact_metas` para comparativa directa contra presupuesto
- [ ] Contemplar feriados en el cálculo de `diasRestantes`
- [ ] Exportación a Excel en vista de Zonas
