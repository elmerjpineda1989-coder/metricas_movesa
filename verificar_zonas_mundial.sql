/* ============================================================================
   VERIFICACIÓN TIENDAS x ZONA — MUNDIAL NOL
   Semana 26 · 2026-06-22 a 2026-06-28
   Zonas del Mundial: NORTE1, NORTE2, OCCIDENTE, LITORAL

   Objetivo: confirmar que cada tienda cae COMPLETA en la zona que le pertenece
   y que ninguna unidad se pierde o cuenta en la zona equivocada.

   Contexto — hay 3 fuentes de zona en el sistema:
     1. PT_VW_USUARIOS.ZONA  -> zona del VENDEDOR (la que usa el tablero/incentivo)
     2. OWHS.U_Zona          -> zona de la TIENDA (puede estar desactualizada)
     3. SP_MOTOS_DASHBOARD_GENERAL.SUC_ZONA -> autoritativa del dashboard
   El total del supervisor sale de (1). Si un vendedor tiene la ZONA mal,
   o no está activo en PT_VW_USUARIOS, su tienda no suma bien.
   ============================================================================ */

DECLARE @ini DATE = '2026-06-22';   -- lunes Semana 26
DECLARE @fin DATE = '2026-06-28';   -- domingo Semana 26


/* ── Q1. DESGLOSE OFICIAL: tiendas por zona según el tablero (zona = vendedor) ──
   Es EXACTAMENTE como el tablero cuenta. Compara esta lista contra el roster
   oficial de cada zona para detectar tiendas faltantes o de más.            */
SELECT  U.ZONA,
        V.SUC_CODE,
        MAX(ISNULL(W.WhsName, V.SUC_CODE))                 AS tienda,
        SUM(CONVERT(INT, V.QUANTITY))                      AS und_total
FROM        MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
INNER JOIN  MOVESA..PT_VW_USUARIOS            AS U
        ON  U.[USER] = V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
        AND U.ROL = 'VENDEDOR' AND U.ESTADO = 1
LEFT  JOIN  MOVESA..OWHS                      AS W
        ON  W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
WHERE   V.DOCDATE BETWEEN @ini AND @fin
  AND   V.CANAL IN ('CD','TELEVENTAS')
  AND   U.ZONA IN ('NORTE1','NORTE2','OCCIDENTE','LITORAL')
GROUP BY U.ZONA, V.SUC_CODE
ORDER BY U.ZONA, und_total DESC;


/* ── Q2. FUGA ENTRE ZONAS: una tienda cuyos vendedores tienen ZONAS distintas ──
   Si aparece, esa tienda está "partida" entre dos zonas (mala asignación).   */
SELECT  V.SUC_CODE,
        MAX(ISNULL(W.WhsName, V.SUC_CODE))      AS tienda,
        COUNT(DISTINCT U.ZONA)                  AS zonas_distintas,
        MIN(U.ZONA)                             AS zona_a,
        MAX(U.ZONA)                             AS zona_b
FROM        MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
INNER JOIN  MOVESA..PT_VW_USUARIOS            AS U
        ON  U.[USER] = V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
        AND U.ROL = 'VENDEDOR' AND U.ESTADO = 1
LEFT  JOIN  MOVESA..OWHS                      AS W
        ON  W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
WHERE   V.DOCDATE BETWEEN @ini AND @fin
  AND   V.CANAL IN ('CD','TELEVENTAS')
GROUP BY V.SUC_CODE
HAVING  COUNT(DISTINCT U.ZONA) > 1
ORDER BY zonas_distintas DESC;


/* ── Q3. UNIDADES PERDIDAS: vendedores que vendieron pero NO están activos en ──
   PT_VW_USUARIOS (ROL='VENDEDOR' Y ESTADO=1). El INNER JOIN del tablero los
   descarta -> esas unidades NO cuentan en NINGUNA zona.                       */
SELECT  V.VENDEDOR,
        V.SUC_CODE,
        SUM(CONVERT(INT, V.QUANTITY))           AS und_no_contadas
FROM        MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
LEFT  JOIN  MOVESA..PT_VW_USUARIOS            AS U
        ON  U.[USER] = V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
        AND U.ROL = 'VENDEDOR' AND U.ESTADO = 1
WHERE   V.DOCDATE BETWEEN @ini AND @fin
  AND   V.CANAL IN ('CD','TELEVENTAS')
  AND   U.[USER] IS NULL
GROUP BY V.VENDEDOR, V.SUC_CODE
ORDER BY und_no_contadas DESC;


/* ── Q4. VENDEDORES SIN ZONA: activos pero con ZONA nula/vacía. Sus ventas ────
   caen en un grupo vacío que el tablero ignora.                              */
SELECT  [USER], NOMBRE, ZONA, SUC_CODE
FROM    MOVESA..PT_VW_USUARIOS
WHERE   ROL = 'VENDEDOR' AND ESTADO = 1
  AND  (ZONA IS NULL OR LTRIM(RTRIM(ZONA)) = '');


/* ── Q5. DISCREPANCIA TIENDA vs VENDEDOR: zona de la tienda en OWHS distinta ──
   de la zona del vendedor en PT_VW_USUARIOS (sólo zonas del Mundial).        */
SELECT DISTINCT
        V.SUC_CODE,
        ISNULL(W.WhsName, V.SUC_CODE)   AS tienda,
        W.U_Zona                        AS zona_tienda_OWHS,
        U.ZONA                          AS zona_vendedor_USUARIOS,
        U.[USER]                        AS vendedor
FROM        MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
INNER JOIN  MOVESA..PT_VW_USUARIOS            AS U
        ON  U.[USER] = V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
        AND U.ROL = 'VENDEDOR' AND U.ESTADO = 1
LEFT  JOIN  MOVESA..OWHS                      AS W
        ON  W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
WHERE   V.DOCDATE BETWEEN @ini AND @fin
  AND   V.CANAL IN ('CD','TELEVENTAS')
  AND   (U.ZONA IN ('NORTE1','NORTE2','OCCIDENTE','LITORAL')
         OR W.U_Zona IN ('NORTE1','NORTE2','OCCIDENTE','LITORAL'))
  AND   REPLACE(UPPER(LTRIM(RTRIM(ISNULL(W.U_Zona,'')))),' ','')
        <> REPLACE(UPPER(LTRIM(RTRIM(ISNULL(U.ZONA,'')))),' ','')
ORDER BY V.SUC_CODE;


/* ── Q6. TOTAL POR ZONA (debe cuadrar con el tablero del Mundial NOL) ────── */
SELECT  U.ZONA,
        SUM(CONVERT(INT, V.QUANTITY))   AS und_total
FROM        MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
INNER JOIN  MOVESA..PT_VW_USUARIOS            AS U
        ON  U.[USER] = V.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
        AND U.ROL = 'VENDEDOR' AND U.ESTADO = 1
WHERE   V.DOCDATE BETWEEN @ini AND @fin
  AND   V.CANAL IN ('CD','TELEVENTAS')
  AND   U.ZONA IN ('NORTE1','NORTE2','OCCIDENTE','LITORAL')
GROUP BY U.ZONA
ORDER BY U.ZONA;
