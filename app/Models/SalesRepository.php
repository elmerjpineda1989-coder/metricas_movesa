<?php

namespace app\Models;

use app\Core\Database;
use PDO;
use PDOException;

class SalesRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getSalesData($startDate, $endDate, $brand, $zone = 'TODAS', $model = 'TODOS', $region = 'TODAS', $tipoVenta = 'TODOS')
    {
        if (!$this->db) {
            return $this->getMockData($startDate, $endDate);
        }

        // Código de la sucursal = T0.SUC_CODE (campo ALMACEN_VENTA en la referencia #DETALLE_VENTAS).
        // U_ZONA y NOMBRE_ALMACEN_VENTA se obtienen uniendo OWHS por ALMACEN_VENTA,
        // NO por T0.WHSCODE (que es el almacén de stock, no la sucursal de venta).
        //
        // NOTA: El filtro de zona NO se aplica aquí en SQL porque la fuente autoritativa
        // de zona es el SP_MOTOS_DASHBOARD_GENERAL (goalsMap en el controlador), NO OWHS.
        // Si se filtrara por T7.U_ZONA se excluirían tiendas que OWHS marca en una zona
        // diferente a la que el SP les asigna. El filtro de zona se aplica en PHP
        // después de resolver la zona real de cada tienda.
        $sql = "
            SELECT
                T0.DOCNUM,
                T0.CANAL,
                T0.REGION,
                T7.U_ZONA,
                T0.SUC_CODE AS ALMACEN_VENTA,
                ISNULL(T7.WHSNAME,'CEDIS') AS NOMBRE_ALMACEN_VENTA,
                T0.[VENDEDOR],
                ISNULL(T4.NOMBRE, T0.VENDEDOR) AS NOMBRE_VENDEDOR,
                CONVERT(VARCHAR(10), t0.DOCDATE, 120) as FECHA,
                UPPER(t0.TIPO) AS TIPO_VENTA,
                CONVERT(INT,T0.QUANTITY) AS [CANTIDAD],
                T0.MARCA,
                T0.MODELO,
                T0.SEGMENTO AS SEGMENTO,
                TOTAL_CONTADO_USD,
                TOTAL_CREDITO_USD
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
            LEFT JOIN MOVESAWEB..TBL_SUCURSALES AS T2 ON T2.SUC_CODE = T0.SUC_CODE
            LEFT JOIN MOVESA..PT_VW_USUARIOS AS T4 ON T4.[USER] = T0.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
            LEFT JOIN MOVESA..OCRD AS T1 ON T1.CARDCODE = T0.CARDCODE
            LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE
                T0.DOCDATE BETWEEN CONVERT(DATE, :startDate, 120) AND CONVERT(DATE, :endDate, 120)
                AND (
                    :tipoVenta = 'TODOS'
                    OR (:tipoVenta2 = 'CONTADO' AND T0.CARDCODE LIKE 'CL%')
                    OR (:tipoVenta3 = 'CREDITO' AND T0.CARDCODE LIKE 'SK%')
                )
                AND (T0.MARCA = :brand OR :brand2 = 'TODAS')
                AND (T0.MODELO = :model OR :model2 = 'TODOS')
                AND (LTRIM(RTRIM(T0.REGION)) COLLATE SQL_Latin1_General_CP850_CI_AS = :region OR :region2 = 'TODAS')
                AND T0.CANAL IN ('CD','TELEVENTAS')
                -- Excluir códigos no-tienda (administrativos / bodegas) de todos los indicadores de venta
                AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
                AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':startDate',  $startDate);
        $stmt->bindParam(':endDate',    $endDate);
        $stmt->bindParam(':tipoVenta',  $tipoVenta);
        $stmt->bindParam(':tipoVenta2', $tipoVenta);
        $stmt->bindParam(':tipoVenta3', $tipoVenta);
        $stmt->bindParam(':brand',      $brand);
        $stmt->bindParam(':brand2',     $brand);
        $stmt->bindParam(':model',      $model);
        $stmt->bindParam(':model2',     $model);
        $stmt->bindParam(':region',     $region);
        $stmt->bindParam(':region2',    $region);

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Returns distinct zones and models to populate the filter dropdowns.
     * Limited to the last 24 months of sales to keep the query fast.
     */
    public function getFilterOptions()
    {
        if (!$this->db) {
            return [
                'zonas'   => ['NORTE1', 'NORTE2', 'LITORAL', 'OCCIDENTE', 'CSO1', 'SUR'],
                'modelos' => []
            ];
        }

        $zonas = [];
        $modelos = [];

        try {
            // Unimos OWHS por T0.SUC_CODE (= ALMACEN_VENTA) para obtener la zona
            // asociada a la sucursal de venta, no al almacén de stock.
            $sqlZ = "
                SELECT DISTINCT T7.U_ZONA AS ZONA
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
                LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
                WHERE T0.CANAL IN ('CD','TELEVENTAS')
                  AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
                  AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
                  AND T0.DOCDATE >= DATEADD(MONTH, -24, GETDATE())
                  AND T7.U_ZONA IS NOT NULL
                  AND LTRIM(RTRIM(T7.U_ZONA)) <> ''
                ORDER BY T7.U_ZONA
            ";
            $stmt = $this->db->query($sqlZ);
            $zonas = array_values(array_filter(array_map(
                function($r) { return trim($r['ZONA'] ?? ''); },
                $stmt->fetchAll()
            )));
        } catch (\PDOException $e) {
            $zonas = [];
        }

        try {
            $sqlM = "
                SELECT DISTINCT T0.MODELO AS MODELO
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
                WHERE T0.CANAL IN ('CD','TELEVENTAS')
                  AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
                  AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
                  AND T0.DOCDATE >= DATEADD(MONTH, -24, GETDATE())
                  AND T0.MODELO IS NOT NULL
                  AND LTRIM(RTRIM(T0.MODELO)) <> ''
                ORDER BY T0.MODELO
            ";
            $stmt = $this->db->query($sqlM);
            $modelos = array_values(array_filter(array_map(
                function($r) { return trim($r['MODELO'] ?? ''); },
                $stmt->fetchAll()
            )));
        } catch (\PDOException $e) {
            $modelos = [];
        }

        $regiones = [];
        try {
            $sqlR = "
                SELECT DISTINCT LTRIM(RTRIM(T0.REGION)) AS REGION
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
                WHERE T0.CANAL IN ('CD','TELEVENTAS')
                  AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
                  AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
                  AND T0.DOCDATE >= DATEADD(MONTH, -24, GETDATE())
                  AND T0.REGION IS NOT NULL
                  AND LTRIM(RTRIM(T0.REGION)) <> ''
                ORDER BY LTRIM(RTRIM(T0.REGION))
            ";
            $stmt = $this->db->query($sqlR);
            $regiones = array_values(array_filter(array_map(
                function($r) { return trim($r['REGION'] ?? ''); },
                $stmt->fetchAll()
            )));
        } catch (\PDOException $e) {
            $regiones = [];
        }

        return ['zonas' => $zonas, 'modelos' => $modelos, 'regiones' => $regiones];
    }

    public function getZonasGoals($startDate, $brand = 'TODAS', $zone = 'TODAS', $model = 'TODOS')
    {
        if (!$this->db) return [];
        $planilla = date('Ym', strtotime($startDate));

        // Intentamos pasar los filtros al SP por si los soporta (muchos SP corporativos tienen estos parámetros opcionales)
        // Si no los soporta, el SP simplemente los ignorará o fallará si no están definidos como opcionales.
        // Dado que el usuario pide que "respete los filtros", es probable que el SP los acepte.
        $sql = "EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL 
                @FUNCION = 'KPI X TIENDA', 
                @VENDEDOR = NULL, 
                @PLANILLA = :planilla";

        // Nota: Si el SP falla al agregar parámetros nuevos, revertiremos a la versión básica 
        // y manejaremos el filtrado de metas en el controlador (poniéndolas a 0 si hay filtro de marca).

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':planilla', $planilla);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getLast3MonthsSalesBySeller($endDate)
    {
        if (!$this->db) return [];
        // 3 full months back from first day of the month of endDate
        $firstOfMonth = date('Y-m-01', strtotime($endDate));
        $start = date('Y-m-01', strtotime('-3 months', strtotime($firstOfMonth)));
        $end   = date('Y-m-t', strtotime('-1 month',  strtotime($firstOfMonth)));

        $sql = "
            SELECT
                T0.VENDEDOR,
                ISNULL(T4.NOMBRE, T0.VENDEDOR) AS NOMBRE_VENDEDOR,
                T0.SUC_CODE AS ALMACEN_VENTA,
                SUM(CONVERT(INT, T0.QUANTITY)) AS UNIDADES_3M
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
            LEFT JOIN MOVESA..PT_VW_USUARIOS AS T4
                ON T4.[USER] = T0.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE
                T0.DOCDATE BETWEEN CONVERT(DATE, :start, 120) AND CONVERT(DATE, :end, 120)
                AND T0.CANAL IN ('CD','TELEVENTAS')
                AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT LIKE 'DCR%'
                AND UPPER(LTRIM(RTRIM(T0.SUC_CODE))) NOT IN ('ADMON','SUC00','CORPORATIVO','CEDIS')
            GROUP BY T0.VENDEDOR, T4.NOMBRE, T0.SUC_CODE
        ";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':start', $start);
            $stmt->bindParam(':end',   $end);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getMockData($startDate = '2026-01-01', $endDate = null)
    {
        if (!$endDate) $endDate = date('Y-m-d');

        $data = [];
        $marcas = ['HERO', 'ZMOTO', 'SHINERAY', 'KTM', 'CFMOTO', 'HERO', 'ZMOTO'];
        $segmentos = ['TRABAJO', 'SPORT', 'TODOTERRENO', 'CUATRIMOTO'];
        $tipos = ['CREDITO', 'CONTADO'];
        $zonas = ['NORTE1', 'NORTE2', 'LITORAL', 'OCCIDENTE', 'CSO1', 'SUR'];
        $sucCodes = ['SPS01', 'TGU01', 'TGU02', 'SPS02', 'CEI01'];
        $regiones = ['CENTRO', 'NORTE', 'SUR'];

        $tsStart = strtotime($startDate);
        $tsEnd   = strtotime($endDate);
        $rangeDays = max(1, (int)(($tsEnd - $tsStart) / 86400) + 1);

        for ($i = 0; $i < 300; $i++) {
            $tipo = $tipos[array_rand($tipos)];
            $precio = rand(1000, 3000);
            $cant = rand(1, 3);
            $randomDay = rand(0, $rangeDays - 1);
            $fecha = date('Y-m-d', $tsStart + $randomDay * 86400);
            $suc = $sucCodes[array_rand($sucCodes)];

            $data[] = [
                'FECHA'               => $fecha,
                'CANTIDAD'            => $cant,
                'TIPO_VENTA'          => $tipo,
                'TOTAL_CONTADO_USD'   => $tipo == 'CONTADO' ? ($precio * $cant) : 0,
                'TOTAL_CREDITO_USD'   => $tipo == 'CREDITO' ? ($precio * $cant) : 0,
                'MARCA'               => $marcas[array_rand($marcas)],
                'SEGMENTO'            => $segmentos[array_rand($segmentos)],
                'U_ZONA'              => $zonas[array_rand($zonas)],
                'ALMACEN_VENTA'       => $suc,
                'NOMBRE_ALMACEN_VENTA'=> 'Tienda ' . $suc,
                'VENDEDOR'            => 'VND' . rand(1, 10),
                'NOMBRE_VENDEDOR'     => 'Vendedor ' . rand(1, 10),
                'REGION'              => $regiones[array_rand($regiones)],
            ];
        }
        return $data;
    }
}
