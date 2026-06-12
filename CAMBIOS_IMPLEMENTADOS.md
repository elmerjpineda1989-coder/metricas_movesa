# Cambios Implementados - BI Dashboard

## 📋 Resumen

Se han mejorado tanto el **Stored Procedure** como la **interfaz PHP** para:
- ✅ Validar existencia de datos antes de procesar
- ✅ Limpiar duplicados antes de insertar
- ✅ Agregar dropdowns de fecha en la interfaz
- ✅ Crear un botón para ejecutar la carga

---

## 1️⃣ Mejoras al Stored Procedure SQL

### 📝 Archivo: `usp_InvDashboard_CargarHistorico_MEJORADO.sql`

**Cambios principales:**

#### a) **Validación de Existencia de Datos**
```sql
-- VALIDAR SI EXISTE DATA EN LAS TABLAS ORIGEN
IF EXISTS (
    SELECT 1
    FROM INV1 I
    JOIN OINV O ON O.DocEntry = I.DocEntry
    ...
)
OR EXISTS (
    SELECT 1
    FROM RIN1 R
    JOIN ORIN O ON O.DocEntry = R.DocEntry
    ...
)
BEGIN
    SET @ExistenDatos = 1
END
```

**¿Qué hace?**
- Verifica si hay datos en las tablas source (INV1 y RIN1) para el período especificado
- Si NO existen datos, salta el almacén actual sin procesar
- Evita procesar períodos vacíos innecesariamente

#### b) **Limpieza de Duplicados ANTES de Insertar**
```sql
-- LIMPIAR DATA EXISTENTE ANTES DE INSERTAR
DELETE FROM MOVESAWEB.dbo.InvDashboard_MovMensual
WHERE YearMonth = @YearMonth
  AND WhsCode = @WhsCode

SET @RegistrosEliminados = @@ROWCOUNT

IF @RegistrosEliminados > 0
BEGIN
    PRINT '✓ Eliminados ' + CAST(@RegistrosEliminados AS VARCHAR(10)) + ' registros duplicados'
END
```

**¿Qué hace?**
- Elimina TODOS los registros del mes y almacén antes de insertar nuevos
- Previene duplicidos si el usuario ejecuta la carga múltiples veces
- Registra cuántos registros se eliminaron en los logs

#### c) **Logging Mejorado**
Se agregaron mensajes descriptivos:
```
Procesando Mes: 202404
  Almacén: ALM01
    ⚠ No se encontraron datos para procesar en este almacén  (si no hay datos)
    ✓ Eliminados 45 registros duplicados                     (si se eliminaron)
    ✓ Insertados 120 nuevos registros                        (registros nuevos)
```

---

## 2️⃣ Interfaz PHP con Dropdowns

### 📝 Archivo: `bi_index_template.php`

**Características:**

#### a) **Formulario con Dropdowns de Fecha**
```php
<!-- Mes Inicio (1-12) -->
<select name="mes_inicio">
    <option>Enero</option>
    <option>Febrero</option>
    ...
</select>

<!-- Año Inicio -->
<select name="ano_inicio">
    <option>2019</option>
    <option>2020</option>
    ...
</select>

<!-- Lo mismo para Mes Fin y Año Fin -->
```

**Ventajas:**
- Interfaz amigable y intuitiva
- Validación en cliente antes de enviar
- Previene errores de formato de fecha

#### b) **Validaciones**
```php
// Validar que se hayan seleccionado fechas
if (empty($_POST['mes_inicio']) || empty($_POST['ano_inicio'])) {
    // Error
}

// Validar que fecha fin >= fecha inicio
if (strtotime($fechaFin) < strtotime($fechaInicio)) {
    // Error
}
```

#### c) **Botones de Acción**
- **🚀 Cargar Histórico** - Ejecuta el SP
- **🔄 Limpiar** - Limpia el formulario

#### d) **Diseño Moderno**
- Gradiente purple/blue
- Responsive (funciona en móvil)
- Mensajes de éxito/error con colores
- Info box con notas importantes

---

## 🔧 Implementación

### Paso 1: Actualizar el SP en SQL Server
```sql
-- Ejecutar en SSMS:
-- Abrir archivo: usp_InvDashboard_CargarHistorico_MEJORADO.sql
-- Cambiar el nombre de "ALTER" a "CREATE" si es nueva
-- Ejecutar en la BD MOVESA
```

### Paso 2: Actualizar el archivo PHP
```php
// Opción A: Copiar el contenido completo de bi_index_template.php
// a tu archivo bi/index.php

// Opción B: Si ya tienes código en bi/index.php,
// integrar solo las partes de formulario
```

### Paso 3: Actualizar la Conexión SQL Server
En el archivo PHP, busca esta sección:
```php
// Preparar y ejecutar el SP
// $stmt = $conn->prepare("EXEC [dbo].[usp_InvDashboard_CargarHistorico] @FechaInicio = ?, @FechaFin = ?");
// $stmt->execute([$fechaInicio, $fechaFin]);
```

Reemplazarlo con tu código de conexión real (PDO, mysqli, etc.):

**Ejemplo con PDO:**
```php
try {
    $conn = new PDO('sqlsrv:Server=TU_SERVIDOR;Database=MOVESA', 'USUARIO', 'CONTRASEÑA');
    $stmt = $conn->prepare("EXEC [dbo].[usp_InvDashboard_CargarHistorico] @FechaInicio = ?, @FechaFin = ?");
    $stmt->execute([$fechaInicio, $fechaFin]);
    
    $mensaje = "✓ Carga iniciada para el período {$fechaInicio} a {$fechaFin}";
    $tipoMensaje = 'success';
} catch (PDOException $e) {
    $mensaje = 'Error: ' . $e->getMessage();
    $tipoMensaje = 'error';
}
```

---

## 📊 Flujo de Ejecución

```
Usuario selecciona fechas y presiona "Cargar Histórico"
    ↓
PHP valida fechas (inicio <= fin)
    ↓
PHP ejecuta SP con @FechaInicio y @FechaFin
    ↓
SP itera por cada mes en el rango
    ↓
Para cada mes e almacén:
    ✓ Valida si existen datos en source tables
    ✓ Si existen: Elimina registros duplicados
    ✓ Inserta nuevos datos
    ✓ Registra logs
    ↓
Muestra resultado al usuario
```

---

## 🎯 Beneficios

| Aspecto | Antes | Después |
|--------|--------|---------|
| **Duplicados** | Se acumulaban si usuario ejecutaba 2 veces | Se limpian automáticamente |
| **Interfaz** | Manual (escribir fechas) | Dropdowns validados |
| **Validación** | Solo en SP | En PHP + SP |
| **Logs** | Básicos | Detallados con recuentos |
| **UX** | Errores confusos | Mensajes claros |

---

## ⚠️ Notas Importantes

1. **El SP SIEMPRE limpia antes de insertar**
   - Incluso si se ejecuta una sola vez, elimina y reinserta
   - Garantiza datos frescos y sin duplicados

2. **Validación de existencia**
   - Si no hay datos en INV1 ni RIN1 para ese período, salta sin procesar
   - Evita filas vacías en la tabla destino

3. **Performance**
   - Para rangos grandes (ej: 1 año), puede tomar varios minutos
   - Se recomienda ejecutar en horarios no pico

4. **Logging**
   - Los mensajes PRINT van al log de SQL Server
   - Revisa en SSMS para debugging

---

## 📞 Soporte

Si hay errores, verifica:
1. ✅ El SP está actualizado en SQL Server
2. ✅ Las credenciales de conexión en PHP son correctas
3. ✅ Las tablas fuente (INV1, RIN1, OITM) existen
4. ✅ Los permisos de usuario en SQL Server incluyen EXECUTE en el SP
