USE [MOVESA]
GO
/****** Object:  StoredProcedure [dbo].[usp_InvDashboard_CargarHistorico]    Script Date: 4/22/2026 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
ALTER PROCEDURE [dbo].[usp_InvDashboard_CargarHistorico]
(
    @FechaInicio DATE,
    @FechaFin    DATE
)
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @FechaProceso DATE
    DECLARE @IniMes DATE
    DECLARE @FinMes DATE
    DECLARE @YearMonth INT
    DECLARE @WhsCode NVARCHAR(8)
    DECLARE @ExistenDatos BIT
    DECLARE @RegistrosEliminados INT
    DECLARE @RegistrosInsertados INT
    ---------------------------------------------------------
    -- Validación básica
    ---------------------------------------------------------
    IF @FechaFin < @FechaInicio
    BEGIN
        RAISERROR('FechaFin no puede ser menor que FechaInicio',16,1)
        RETURN
    END
    ---------------------------------------------------------
    -- Empezamos en el primer día del mes inicial
    ---------------------------------------------------------
    SET @FechaProceso = DATEFROMPARTS(YEAR(@FechaInicio), MONTH(@FechaInicio), 1)
    WHILE @FechaProceso <= @FechaFin
    BEGIN
        SET @IniMes = DATEFROMPARTS(YEAR(@FechaProceso), MONTH(@FechaProceso), 1)
        SET @FinMes = EOMONTH(@IniMes)
        SET @YearMonth = YEAR(@IniMes) * 100 + MONTH(@IniMes)
        PRINT 'Procesando Mes: ' + CAST(@YearMonth AS VARCHAR(6))
        ---------------------------------------------------------
        -- Cursor de almacenes
        ---------------------------------------------------------
        DECLARE curAlmacenes CURSOR FAST_FORWARD FOR
        SELECT WHSCODE
        FROM ArmadoMotos.dbo.DICCIONARIO
        UNION ALL
        SELECT 'DCR00'
        OPEN curAlmacenes
        FETCH NEXT FROM curAlmacenes INTO @WhsCode
        WHILE @@FETCH_STATUS = 0
        BEGIN
            PRINT '  Almacén: ' + @WhsCode

            SET @ExistenDatos = 0
            SET @RegistrosEliminados = 0
            SET @RegistrosInsertados = 0

            ---------------------------------------------------------
            -- VALIDAR SI EXISTE DATA EN LAS TABLAS ORIGEN
            ---------------------------------------------------------
            IF EXISTS (
                SELECT 1
                FROM INV1 I
                JOIN OINV O ON O.DocEntry = I.DocEntry
                JOIN OITM T ON T.ItemCode = I.ItemCode
                WHERE O.DocDate BETWEEN @IniMes AND @FinMes
                  AND I.WhsCode = @WhsCode
                  AND T.ItmsGrpCod NOT IN
                    (526,527,528,530,538,533,531,532,492,529,
                     154,496,534,494,480,166,170,167,537,497)
            )
            OR EXISTS (
                SELECT 1
                FROM RIN1 R
                JOIN ORIN O ON O.DocEntry = R.DocEntry
                JOIN OITM T ON T.ItemCode = R.ItemCode
                WHERE O.DocDate BETWEEN @IniMes AND @FinMes
                  AND R.WhsCode = @WhsCode
                  AND T.ItmsGrpCod NOT IN
                    (526,527,528,530,538,533,531,532,492,529,
                     154,496,534,494,480,166,170,167,537,497)
            )
            BEGIN
                SET @ExistenDatos = 1
            END

            ---------------------------------------------------------
            -- SI NO EXISTEN DATOS, SALTAR AL SIGUIENTE ALMACÉN
            ---------------------------------------------------------
            IF @ExistenDatos = 0
            BEGIN
                PRINT '    ⚠ No se encontraron datos para procesar en este almacén'
                FETCH NEXT FROM curAlmacenes INTO @WhsCode
                CONTINUE
            END

            ---------------------------------------------------------
            -- LIMPIAR DATA EXISTENTE ANTES DE INSERTAR
            ---------------------------------------------------------
            DELETE FROM MOVESAWEB.dbo.InvDashboard_MovMensual
            WHERE YearMonth = @YearMonth
              AND WhsCode = @WhsCode

            SET @RegistrosEliminados = @@ROWCOUNT

            IF @RegistrosEliminados > 0
            BEGIN
                PRINT '    ✓ Eliminados ' + CAST(@RegistrosEliminados AS VARCHAR(10)) + ' registros duplicados'
            END

            ---------------------------------------------------------
            -- Insertar ventas y devoluciones
            ---------------------------------------------------------
            INSERT INTO MOVESAWEB.dbo.InvDashboard_MovMensual
            (
                YearMonth,
                WhsCode,
                ItemCode,
                VentasQty,
                DevQty
            )
            SELECT
                @YearMonth,
                @WhsCode,
                X.ItemCode,
                SUM(X.VentasQty),
                SUM(X.DevQty)
            FROM
            (
                -------------------------------------------------
                -- Ventas
                -------------------------------------------------
                SELECT
                    I.ItemCode,
                    SUM(I.Quantity) AS VentasQty,
                    0 AS DevQty
                FROM INV1 I
                JOIN OINV O ON O.DocEntry = I.DocEntry
                JOIN OITM T ON T.ItemCode = I.ItemCode
                WHERE O.DocDate BETWEEN @IniMes AND @FinMes
                  AND I.WhsCode = @WhsCode
                  AND T.ItmsGrpCod NOT IN
                    (526,527,528,530,538,533,531,532,492,529,
                     154,496,534,494,480,166,170,167,537,497)
                GROUP BY I.ItemCode
                UNION ALL
                -------------------------------------------------
                -- Devoluciones
                -------------------------------------------------
                SELECT
                    R.ItemCode,
                    0 AS VentasQty,
                    SUM(R.Quantity) AS DevQty
                FROM RIN1 R
                JOIN ORIN O ON O.DocEntry = R.DocEntry
                JOIN OITM T ON T.ItemCode = R.ItemCode
                WHERE O.DocDate BETWEEN @IniMes AND @FinMes
                  AND R.WhsCode = @WhsCode
                  AND T.ItmsGrpCod NOT IN
                    (526,527,528,530,538,533,531,532,492,529,
                     154,496,534,494,480,166,170,167,537,497)
                GROUP BY R.ItemCode
            ) X
            GROUP BY X.ItemCode

            SET @RegistrosInsertados = @@ROWCOUNT
            PRINT '    ✓ Insertados ' + CAST(@RegistrosInsertados AS VARCHAR(10)) + ' nuevos registros'

            FETCH NEXT FROM curAlmacenes INTO @WhsCode
        END
        CLOSE curAlmacenes
        DEALLOCATE curAlmacenes
        ---------------------------------------------------------
        -- Siguiente mes
        ---------------------------------------------------------
        SET @FechaProceso = DATEADD(MONTH, 1, @FechaProceso)
    END
    PRINT '✓ Proceso finalizado correctamente.'
END
