# MOVESA · Plataforma Extrapiso

Plataforma para que cada jefe de tienda **calendarice actividades extrapiso**, defina metas y registre lo obtenido vs. la meta. Incluye **mapa (Leaflet + OpenStreetMap, sin API key)**, filtro por **número de semana (Lun–Sáb)** y **reporte ejecutivo en Excel** consolidado por zona (NOL/CSO) → región → tienda.

## Requisitos
- XAMPP con **PHP 7.4+** y **MySQL/MariaDB** (tu instalación de `C:\xampp` ya lo trae).
- Conexión a internet en el navegador (para el mapa y la búsqueda de lugares).

## Instalación (5 pasos)

1. **Copia la carpeta** `metricas-extrapiso` dentro de tu htdocs, por ejemplo:
   `C:\xampp\htdocs\metricas\extrapiso`  (o donde prefieras).

2. **Crea la base de datos.** Abre phpMyAdmin (`http://localhost/phpmyadmin`) → pestaña *Importar* → selecciona `sql/schema.sql` → *Continuar*.
   Esto crea la base `movesa_extrapiso` y la tabla `actividades`.

3. **Revisa la conexión** en `config/db.php`. Por defecto usa `root` sin contraseña (estándar de XAMPP). Si tu MySQL tiene clave, ponla ahí.

4. **Carga tus 52 tiendas reales** editando **únicamente** `config/tiendas.php`:
   - Reemplaza cada `TIENDA_XXX_## (reemplazar)` por el nombre real.
   - Ajusta cuántas tiendas tiene cada región hasta sumar 52.
   - Verifica el mapeo de zonas al inicio del archivo:
     `NOL = Norte1, Norte2, Litoral, Occidente` · `CSO = CSO1, CSO2, Sur` (cámbialo si tu agrupación es distinta).

5. **Abre la plataforma:**
   `http://localhost/metricas/extrapiso/index.php`

## Uso

- **+ Nueva actividad:** selecciona tienda (la zona y región se asignan solas), tipo de actividad, busca el lugar en el mapa o haz clic para fijar el punto, elige fecha de inicio/fin (la semana se calcula automáticamente), y captura las metas de cotizaciones, ingresos de crédito y venta.
- **Resultados:** en cada fila del listado, botón *Resultados* para capturar lo obtenido vs. la meta y el estado.
- **Filtros:** por zona, región, tienda, tipo, **número de semana** y año.
- **Reporte Excel:** botón *Descargar reporte Excel* (respeta los filtros activos). Genera un consolidado ejecutivo agrupado por zona → región → tienda, con subtotales, % de cumplimiento y gran total nacional. Se descarga como `.xls` que Excel abre directamente.

## Estructura
```
metricas-extrapiso/
├─ index.php            Dashboard + filtros + KPIs
├─ actividad_form.php   Alta/edición con mapa Leaflet
├─ guardar.php          Guarda (calcula semana y zona/región)
├─ resultados.php       Captura obtenido vs meta
├─ eliminar.php
├─ reporte_excel.php    Reporte ejecutivo consolidado (.xls)
├─ config/
│  ├─ db.php            Conexión MySQL
│  └─ tiendas.php       *** ZONAS + REGIONES + 52 TIENDAS (editar aquí) ***
├─ includes/            header, footer, funciones (semana Lun–Sáb)
├─ assets/style.css
└─ sql/schema.sql       Base de datos
```

## Notas
- **Tiendas placeholder:** el archivo viene con nombres de ejemplo. Debes reemplazarlos por los reales (paso 4).
- **Agrupación de zonas:** es un supuesto editable en `config/tiendas.php`.
- **Multi-usuario:** todos los jefes de tienda comparten la misma base MySQL, por eso el reporte consolida a nivel nacional. Para acceso desde otras PC, apunta a la IP del servidor donde corre XAMPP.
