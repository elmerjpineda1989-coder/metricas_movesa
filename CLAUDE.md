# Metricas — Dashboard Comercial CD

## Stack
- PHP 8.2.12 en XAMPP (Windows)
- SQL Server 2012 en `192.168.1.3`, base de datos `MOVESA`
- Driver: PDO + pdo_sqlsrv + ODBC Driver 18 for SQL Server
- Frontend: Chart.js, vanilla JS (`public/js/dashboard.js`)

## Estructura
```
app/
  Controllers/DashboardController.php   — API endpoints: api_data, api_filters
  Models/SalesRepository.php            — Queries SQL Server
  Core/Database.php                     — Singleton PDO connection
  Views/
    layouts/main.php                    — Header con todos los filtros
    dashboard/index.php                 — Resumen Ejecutivo
    dashboard/zonas.php
    dashboard/tiendas.php
    dashboard/asesores.php
public/js/dashboard.js                  — fetchData(), renderCharts(), etc.
diagnostico.php                         — Página de diagnóstico de conexión (mantener)
```

## Origen de datos principal
Vista: `MOVESA..PT_VW_GENERAL_VENTAS_MOTOS`  
Canal filtrado: `T0.CANAL IN ('CD','TELEVENTAS')`

### Lógica de tipo de venta (CARDCODE)
- **CONTADO** → `T0.CARDCODE LIKE 'CL%'`
- **CRÉDITO** → `T0.CARDCODE LIKE 'SK%'`

### Zona autoritativa
La zona real de cada tienda viene del SP `SP_MOTOS_DASHBOARD_GENERAL` (campo `SUC_ZONA`), NO de `OWHS.U_ZONA` (puede estar desactualizado). El filtro de zona se aplica en PHP después de resolver la zona real.

## Filtros del dashboard (orden en UI)
1. Granularidad (Día / Semana / Mes)
2. Métrica (USD / Unidades)
3. Fecha inicio / Fecha fin
4. **Tipo de Venta** (TODOS / CONTADO / CREDITO) ← parámetro GET: `tipoVenta`
5. Marca → parámetro GET: `brand`
6. Región → parámetro GET: `region`
7. Zona → parámetro GET: `zone`
8. Modelo → parámetro GET: `model`

## Convenciones SQL importantes
- **Siempre usar** `CONVERT(VARCHAR(10), fecha, 120)` para fechas → formato `YYYY-MM-DD`  
  **Nunca usar** `FORMAT(fecha, 'yyyy-MM-dd')` — es locale-dependiente en SQL Server
- **Parámetros PDO repetidos**: PDO_SQLSRV no permite el mismo `:param` más de una vez.  
  Usar `:param`, `:param2`, `:param3` y bindear el mismo valor a cada uno.  
  Ejemplo ya en uso: `:brand`/`:brand2`, `:region`/`:region2`, `:tipoVenta`/`:tipoVenta2`/`:tipoVenta3`
- WHERE de fecha: `CONVERT(DATE, :startDate, 120)` — estilo 120 = ISO `yyyy-mm-dd`

## Configuración de conexión (Database.php)
```php
$dsn = "sqlsrv:Server=192.168.1.3;Database=MOVESA;TrustServerCertificate=1";
// Después de conectar:
$pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
```
- `TrustServerCertificate=1` — necesario con ODBC Driver 18 (el 17 no lo requería)
- `SET LANGUAGE us_english` — evita que el locale de Windows (español) afecte SQL Server
- `SET DATEFORMAT ymd` — fuerza interpretación ISO de fechas

## Mock data
`SalesRepository::getMockData($startDate, $endDate)` genera 300 registros aleatorios  
dentro del rango de fechas del filtro activo. Se activa automáticamente si la conexión falla.  
La respuesta JSON incluye `"db_status": "mock"` o `"live"` para diagnóstico.

## Problema resuelto (mayo 2026)
Al mover el proyecto de PC inglés → PC español:
1. ODBC Driver 18 no estaba instalado → instalar desde `https://go.microsoft.com/fwlink/?LinkId=163712`
2. Driver 18 requiere `TrustServerCertificate=1` en el DSN
3. SQL Server heredaba locale español → `SET LANGUAGE us_english` al conectar
4. `FORMAT()` reemplazado por `CONVERT()` para fechas locale-safe

---

# Portal Incentivos Semanales — Junio 2026

## Archivo fuente
`Esquema_Incentivo_Junio2026_v2.xlsx` → guardado en `C:\xampp\htdocs\metricas\`

## Archivos del portal
- `portal_incentivos.php` — portal admin completo (acceso interno)
- `portal_incentivos_publico.php` — vista pública solo rankings sin bonos
- `app/Views/dashboard/incentivos.php` — vista embebida en el dashboard (pestaña 🏆 Incentivos)
- `taqueada_mundial.php` — contiene endpoint JSON `?format=json&action=supervisor|jefe|asesores&semana=N&anio=2026`

## Vigencia y semanas
- Junio 2026 · Semanas ISO 24, 25, 26, 27
- S24: Jun 8–14 · S25: Jun 15–21 · S26: Jun 22–28 · S27: Jun 29–Jul 5
- Pago cada miércoles. Meta reinicia cada lunes (no acumulable).

## Queries de datos semanales
```sql
-- Unidades por asesor (semana)
SELECT V.VENDEDOR AS cod,
       SUM(CONVERT(INT,V.QUANTITY))                              AS und_total,
       SUM(CASE WHEN V.TOTAL_CREDITO_USD>0
                THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)        AS und_credito,
       SUM(CASE WHEN UPPER(V.MARCA)='HERO'
                THEN CONVERT(INT,V.QUANTITY) ELSE 0 END)        AS und_hero
FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
  AND V.CANAL IN ('CD','TELEVENTAS')
  AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR))<>''
GROUP BY V.VENDEDOR

-- Asesores activos con meta mensual
SELECT A.[USER] AS cod, ISNULL(A.NOMBRE,A.[USER]) AS nombre,
       A.ZONA, A.SUC_CODE, ISNULL(A.SUC_ALIAS,A.SUC_CODE) AS suc_alias
FROM MOVESA..PT_VW_USUARIOS AS A
WHERE A.ROL='VENDEDOR' AND A.ESTADO=1

-- Zonas en PT_VW_USUARIOS: NORTE1, NORTE2, OCCIDENTE, LITORAL, CSO1, CSO2, SUR
-- (sin espacios, mayúsculas — no "Norte 1")

-- Unidades por zona (JOIN con PT_VW_USUARIOS para zona autoritativa)
SELECT U.ZONA, SUM(CONVERT(INT,V.QUANTITY)) AS und_total, ...
FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
INNER JOIN MOVESA..PT_VW_USUARIOS AS U
    ON U.[USER]=V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
    AND U.ROL='VENDEDOR' AND U.ESTADO=1
WHERE V.DOCDATE BETWEEN ... AND V.CANAL IN ('CD','TELEVENTAS')
GROUP BY U.ZONA
```

## Indicadores clave
- **Unidades crédito** = `TOTAL_CREDITO_USD > 0` → `CONVERT(INT,QUANTITY)`
- **Unidades HERO** = `UPPER(MARCA) = 'HERO'`
- **Excluir** = `DCR` en código/nombre, `CORPORATIVO` en zona/nombre

## Mecánica general (los 3 roles)
- Meta Unidades = condición de entrada. Sin cumplirla, no se pagan Crédito ni HERO.
- Metas son semanales, se reinician el lunes.

---

## SUPERVISOR DE ZONA — Metas semanales

| Zona     | Und | Créd | HERO | Tiendas Foco                          | Meta Foco |
|----------|-----|------|------|---------------------------------------|-----------|
| Norte 1  | 37  | 22   | 6    | Progreso #2, Peña Blanca              | 16        |
| Norte 2  | 77  | 46   | 13   | Choloma, Villanueva                   | 14        |
| Occidente| 41  | 24   | 7    | Santa Rosa de Copán, Santa Bárbara    | 14        |
| Litoral  | 46  | 27   | 8    | Roatán, La Ceiba                      | 24        |
| CSO 1    | 70  | 42   | 12   | Comayagua, Comayagua #2               | 36        |
| CSO 2    | 72  | 43   | 12   | Kennedy, Suyapa                       | 15        |
| Sur      | 38  | 23   | 6    | San Lorenzo, Choluteca                | 21        |

### Bonificación supervisor
| Indicador  | Sin tiendas foco | Con 2 tiendas foco |
|------------|------------------|--------------------|
| Unidades   | L. 700           | L. 1,500           |
| Crédito    | L. 700           | L. 1,500           |
| HERO       | L. 1,000         | L. 2,000           |

---

## JEFE DE TIENDA — Metas semanales exactas por sucursal

| Ruta      | Tienda                            | Cat | Und | Créd | HERO | L.Und | L.Créd | L.HERO |
|-----------|-----------------------------------|-----|-----|------|------|-------|--------|--------|
| Litoral   | La Ceiba                          | A3  | 12  | 7    | 3    | 750   | 750    | 750    |
| Litoral   | Roatán                            | A3  | 12  | 7    | 3    | 750   | 750    | 750    |
| Litoral   | Sabá                              | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Litoral   | Olanchito                         | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Litoral   | Tela Atlántida                    | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Litoral   | San Juan                          | B2  | 6   | 3    | 2    | 600   | 600    | 600    |
| Litoral   | Tocoa                             | B3  | 10  | 6    | 3    | 600   | 600    | 600    |
| Norte 1   | Yoro, Yoro                        | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Norte 1   | Peña Blanca                       | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Norte 1   | Morazán Yoro                      | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Norte 1   | Progreso #2                       | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Norte 1   | El Negrito                        | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Norte 1   | Progreso                          | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Norte 1   | Santa Cruz Yojoa                  | B2  | 6   | 3    | 2    | 600   | 600    | 600    |
| Norte 2   | SPS Acacias                       | A4  | 22  | 12   | 4    | 850   | 850    | 850    |
| Norte 2   | SPS Principal                     | A4  | 22  | 12   | 4    | 850   | 850    | 850    |
| Norte 2   | Villanueva                        | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Norte 2   | Omoa                              | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Norte 2   | Cuyamel                           | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Norte 2   | KTM                               | B2  | 4   | 2    | 0    | 1000  | 1000   | 0      |
| Norte 2   | Choloma                           | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Norte 2   | Towncenter SPS                    | B2  | 6   | 3    | 0    | 1000  | 1000   | 0      |
| Norte 2   | MegaMall SPS                      | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Occidente | San Marcos Ocotepeque             | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Occidente | Cucuyagua                         | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Occidente | Gracias                           | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Occidente | Santa Bárbara                     | B2  | 5   | 3    | 2    | 600   | 600    | 600    |
| Occidente | La Entrada                        | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Occidente | Santa Rosa de Copán               | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| CSO 1     | Catacamas                         | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| CSO 1     | Comayagua                         | A4  | 27  | 15   | 4    | 850   | 850    | 850    |
| CSO 1     | Juticalpa                         | B3  | 14  | 8    | 3    | 600   | 600    | 600    |
| CSO 1     | La Esperanza                      | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| CSO 1     | Siguatepeque                      | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| CSO 1     | Talanga                           | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| CSO 1     | Comayagua #2                      | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| CSO 2     | Danli HERO                        | B2  | 8   | 4    | 0    | 900   | 900    | 0      |
| CSO 2     | Danlí                             | A3  | 17  | 9    | 3    | 750   | 750    | 750    |
| CSO 2     | El Paraíso, El Paraíso            | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| CSO 2     | Kennedy                           | B2  | 5   | 3    | 2    | 600   | 600    | 600    |
| CSO 2     | Metromall                         | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| CSO 2     | Suyapa                            | A3  | 10  | 6    | 3    | 750   | 750    | 750    |
| CSO 2     | TGU Miramontes                    | A4  | 15  | 8    | 4    | 850   | 850    | 850    |
| CSO 2     | TGU Santa Fe                      | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| CSO 2     | Trojes, El Paraíso                | A3  | 13  | 7    | 3    | 750   | 750    | 750    |
| Sur       | Choluteca                         | B3  | 14  | 8    | 3    | 600   | 600    | 600    |
| Sur       | El Triunfo Choluteca              | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Sur       | La Paz, La Paz                    | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Sur       | Monjarás Choluteca                | B2  | 9   | 5    | 2    | 600   | 600    | 600    |
| Sur       | San Lorenzo                       | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Sur       | San Marcos de Colón Choluteca     | B2  | 7   | 4    | 2    | 600   | 600    | 600    |
| Sur       | Marcala                           | B2  | 7   | 4    | 2    | 600   | 600    | 600    |

---

## ASESOR DE TIENDA — Metas semanales

| Categoría tienda | Meta Und | Bono base | Bono con HERO/DUAL 230 |
|------------------|----------|-----------|------------------------|
| A4               | 5        | L. 600    | L. 850                 |
| A3               | 4        | L. 500    | L. 750                 |
| B3               | 4        | L. 500    | L. 750                 |
| B2               | 4        | L. 500    | L. 750                 |

### Tiendas especiales asesores
| Tienda                  | Meta Und | Bono base | Bono HERO/DUAL | Notas              |
|-------------------------|----------|-----------|----------------|--------------------|
| Sucursal Movesa Danlí HERO | 4     | L. 700    | L. 700         | Excl. HERO         |
| Sucursal CF Town Center | 3        | L. 800    | L. 1,000       |                    |
| Sucursal Movesa KTM     | 3        | L. 1,000  | L. 1,000       | Excl. HERO         |

---

## Queries de metas — METAMOTOXVALOR
```sql
-- Metas mensuales por vendedor (crédito + contado USD)
SELECT [USER], ZONA, SUC_CODE, SUC_ALIAS, NOMBRE,
       B.VALOR * 0.55 AS META_CREDITO_USD,
       B.VALOR * 0.45 AS META_CONTADO_USD
FROM MOVESA..PT_VW_USUARIOS AS A
LEFT JOIN MOVESAWEB..METAMOTOXVALOR AS B
    ON B.Slpname = A.[USER] AND Planilla = '06-2026'
WHERE ROL = 'VENDEDOR' AND ESTADO = 1
```
- Formato Planilla en METAMOTOXVALOR: `MM-YYYY` (ej: `06-2026`)
- Formato Planilla en SP_MOTOS_DASHBOARD_GENERAL: `AAAAMM` (ej: `202606`)
- VALOR × 0.55 = meta crédito USD mensual por vendedor
- VALOR × 0.45 = meta contado USD mensual por vendedor
