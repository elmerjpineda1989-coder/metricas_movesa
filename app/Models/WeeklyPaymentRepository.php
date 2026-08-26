<?php
namespace app\Models;

use PDO;
use PDOException;
use app\Core\Database;
use DateTime;
use Exception;

/**
 * WeeklyPaymentRepository — Esquema Semanal de Pago BSC v2
 *
 * Reglas:
 *  - BSC = suma ponderada de 4 indicadores:
 *      Crédito 35%, Contado 30%, Unidades 25%, HERO 10%
 *  - Umbral mínimo: 80% (por debajo, bono BSC = 0)
 *  - Jefe de Tienda: techo 120% del BSC
 *  - Asesor: sin techo
 *  - Bono CF moto INDEPENDIENTE (siempre suma):
 *      Asesor L. 1,500 por unidad · Jefe de Tienda L. 1,000 por unidad de la tienda
 *
 * Variable al 100% BSC:
 *  A4 L.5,000 · A3 L.4,500 · B3 L.3,500 · B2 L.3,000 · Asesor L.3,500
 *
 * Persistencia: MOVESAWEB..WEEKLY_PAYMENT_LOG (upsert por anio+semana+tipo+suc+cod)
 * Datos reales: MOVESA..PT_VW_GENERAL_VENTAS_MOTOS (canal CD/TELEVENTAS)
 * Categorías tienda: MOVESAWEB..WEEKLY_TIENDA_CATEGORIA
 */
class WeeklyPaymentRepository
{
    /** Ponderación BSC v2 */
    const W_CREDITO  = 0.35;
    const W_CONTADO  = 0.30;
    const W_UNIDADES = 0.25;
    const W_HERO     = 0.10;

    const UMBRAL_MIN     = 0.80;   // 80%
    const TECHO_JEFE     = 1.20;   // 120%

    const VAR_A4 = 5000.0;
    const VAR_A3 = 4500.0;
    const VAR_B3 = 3500.0;
    const VAR_B2 = 3000.0;
    const VAR_ASESOR = 3500.0;

    const CF_MOTO_ASESOR = 1500.0;
    const CF_MOTO_JEFE   = 1000.0;

    /** Marcas consideradas "CF moto" - ajustar según SKU/MARCA reales */
    const CF_MOTO_MARCAS = ['CFMOTO', 'CF MOTO', 'CF-MOTO'];

    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function isConnected(): bool
    {
        return $this->pdo !== null;
    }

    /**
     * Devuelve fechas ISO (lunes/domingo) para semana y año dados
     * @return array [ini, fin] en formato YYYY-MM-DD
     */
    public static function isoWeekDates(int $sem, int $anio): array
    {
        $d = new DateTime();
        $d->setISODate($anio, $sem, 1);
        $ini = $d->format('Y-m-d');
        $d->setISODate($anio, $sem, 7);
        return [$ini, $d->format('Y-m-d')];
    }

    public static function currentIsoWeek(): int
    {
        return (int)date('W');
    }

    public static function currentIsoYear(): int
    {
        return (int)date('o'); // año ISO
    }

    /** ---------------- Cálculo ---------------- */

    public static function variablePorCategoria(?string $cat): float
    {
        switch (strtoupper((string)$cat)) {
            case 'A4': return self::VAR_A4;
            case 'A3': return self::VAR_A3;
            case 'B3': return self::VAR_B3;
            case 'B2': return self::VAR_B2;
            default:   return 0.0;
        }
    }

    /**
     * Calcula BSC ponderado y montos de bonos.
     * @param array $r  ['tipo'=>'JEFE'|'ASESOR', 'categoria'=>'A4', 'meta_*'=>..., 'real_*'=>..., 'unidades_cf_moto'=>N]
     * @return array con campos calculados agregados
     */
    public static function calcularBono(array $r): array
    {
        $cump_c = $r['meta_credito_usd'] > 0 ? $r['real_credito_usd'] / $r['meta_credito_usd'] : 0;
        $cump_d = $r['meta_contado_usd'] > 0 ? $r['real_contado_usd'] / $r['meta_contado_usd'] : 0;
        $cump_u = $r['meta_unidades']    > 0 ? $r['real_unidades']    / $r['meta_unidades']    : 0;
        $cump_h = $r['meta_hero']        > 0 ? $r['real_hero']        / $r['meta_hero']        : 0;

        $bsc = $cump_c * self::W_CREDITO
             + $cump_d * self::W_CONTADO
             + $cump_u * self::W_UNIDADES
             + $cump_h * self::W_HERO;

        $tipo = strtoupper($r['tipo'] ?? 'ASESOR');
        // BSC efectivo: aplica techo si es JEFE, sino sin tope
        $bsc_ef = $bsc;
        if ($tipo === 'JEFE' && $bsc_ef > self::TECHO_JEFE) {
            $bsc_ef = self::TECHO_JEFE;
        }

        // Variable 100%
        if ($tipo === 'JEFE') {
            $var100 = self::variablePorCategoria($r['categoria'] ?? null);
        } else {
            $var100 = self::VAR_ASESOR;
        }

        // Bono BSC: 0 si no alcanza umbral
        $bono_bsc = ($bsc < self::UMBRAL_MIN) ? 0.0 : ($bsc_ef * $var100);

        // Bono CF moto (independiente)
        $cf_units = (int)($r['unidades_cf_moto'] ?? 0);
        $cf_rate  = ($tipo === 'JEFE') ? self::CF_MOTO_JEFE : self::CF_MOTO_ASESOR;
        $bono_cf  = $cf_units * $cf_rate;

        $total = $bono_bsc + $bono_cf;

        // Clasificación
        if ($bsc >= 1.00)      $clas = 'Estrella';
        elseif ($bsc >= 0.80)  $clas = 'Punto Negro';
        elseif ($bsc >= 0.60)  $clas = 'Punto Naranja';
        else                   $clas = 'Punto Rojo';

        return array_merge($r, [
            'cump_credito'   => round($cump_c, 4),
            'cump_contado'   => round($cump_d, 4),
            'cump_unidades'  => round($cump_u, 4),
            'cump_hero'      => round($cump_h, 4),
            'bsc_pct'        => round($bsc, 4),
            'bsc_efectivo'   => round($bsc_ef, 4),
            'variable_100'   => round($var100, 2),
            'bono_bsc'       => round($bono_bsc, 2),
            'unidades_cf_moto'=> $cf_units,
            'bono_cf_moto'   => round($bono_cf, 2),
            'total_semanal'  => round($total, 2),
            'clasificacion'  => $clas,
        ]);
    }

    /** ---------------- Queries a SQL Server ---------------- */

    /** Reales semanales por tienda (para Jefe de Tienda) */
    public function realesPorTienda(string $ini, string $fin): array
    {
        if (!$this->pdo) return [];
        $marcas = "'" . implode("','", self::CF_MOTO_MARCAS) . "'";
        $sql = "
            SELECT
                V.SUC_CODE                                              AS suc_code,
                ISNULL(W.WhsName, V.SUC_CODE)                           AS suc_nombre,
                ISNULL(W.U_Zona, '')                                    AS zona,
                SUM(CASE WHEN V.TOTAL_CREDITO_USD > 0
                         THEN CONVERT(DECIMAL(18,2), V.TOTAL_CREDITO_USD)
                         ELSE 0 END)                                    AS real_credito_usd,
                SUM(CASE WHEN V.TOTAL_CREDITO_USD = 0
                         THEN CONVERT(DECIMAL(18,2), V.TOTAL_CONTADO_USD)
                         ELSE 0 END)                                    AS real_contado_usd,
                SUM(CONVERT(INT, V.QUANTITY))                           AS real_unidades,
                SUM(CASE WHEN UPPER(V.MARCA) = 'HERO'
                         THEN CONVERT(INT, V.QUANTITY) ELSE 0 END)      AS real_hero,
                SUM(CASE WHEN UPPER(V.MARCA) IN ($marcas)
                         THEN CONVERT(INT, V.QUANTITY) ELSE 0 END)      AS unidades_cf_moto
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
            LEFT JOIN MOVESA..OWHS AS W
                ON W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND V.CANAL IN ('CD','TELEVENTAS')
            GROUP BY V.SUC_CODE, W.WhsName, W.U_Zona
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':ini' => $ini, ':fin' => $fin]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Reales semanales por asesor */
    public function realesPorAsesor(string $ini, string $fin): array
    {
        if (!$this->pdo) return [];
        $marcas = "'" . implode("','", self::CF_MOTO_MARCAS) . "'";
        $sql = "
            SELECT
                V.VENDEDOR                                              AS cod,
                V.SUC_CODE                                              AS suc_code,
                SUM(CASE WHEN V.TOTAL_CREDITO_USD > 0
                         THEN CONVERT(DECIMAL(18,2), V.TOTAL_CREDITO_USD)
                         ELSE 0 END)                                    AS real_credito_usd,
                SUM(CASE WHEN V.TOTAL_CREDITO_USD = 0
                         THEN CONVERT(DECIMAL(18,2), V.TOTAL_CONTADO_USD)
                         ELSE 0 END)                                    AS real_contado_usd,
                SUM(CONVERT(INT, V.QUANTITY))                           AS real_unidades,
                SUM(CASE WHEN UPPER(V.MARCA) = 'HERO'
                         THEN CONVERT(INT, V.QUANTITY) ELSE 0 END)      AS real_hero,
                SUM(CASE WHEN UPPER(V.MARCA) IN ($marcas)
                         THEN CONVERT(INT, V.QUANTITY) ELSE 0 END)      AS unidades_cf_moto
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
            WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND V.CANAL IN ('CD','TELEVENTAS')
              AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR)) <> ''
            GROUP BY V.VENDEDOR, V.SUC_CODE
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':ini' => $ini, ':fin' => $fin]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Catálogo de asesores activos */
    public function asesoresActivos(): array
    {
        if (!$this->pdo) return [];
        $st = $this->pdo->query("
            SELECT A.[USER] AS cod, ISNULL(A.NOMBRE, A.[USER]) AS nombre,
                   A.ZONA AS zona, A.SUC_CODE AS suc_code,
                   ISNULL(A.SUC_ALIAS, A.SUC_CODE) AS suc_alias
            FROM MOVESA..PT_VW_USUARIOS AS A
            WHERE A.ROL = 'VENDEDOR' AND A.ESTADO = 1
        ");
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Metas por categoría/tienda */
    public function categoriasTienda(): array
    {
        if (!$this->pdo) return [];
        try {
            $st = $this->pdo->query("
                SELECT suc_code, suc_nombre, categoria,
                       meta_und_sem, meta_cred_sem, meta_hero_sem,
                       meta_cred_usd, meta_cont_usd
                FROM MOVESAWEB..WEEKLY_TIENDA_CATEGORIA
                WHERE activo = 1
            ");
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /** Metas $ mensuales por vendedor (planilla MM-YYYY) */
    public function metasVendedor(string $planilla): array
    {
        if (!$this->pdo) return [];
        try {
            $st = $this->pdo->prepare("
                SELECT A.[USER] AS cod,
                       ISNULL(B.VALOR * 0.55, 0) AS meta_cred_mes,
                       ISNULL(B.VALOR * 0.45, 0) AS meta_cont_mes
                FROM MOVESA..PT_VW_USUARIOS AS A
                LEFT JOIN MOVESAWEB..METAMOTOXVALOR AS B
                    ON B.Slpname = A.[USER] AND B.Planilla = :pl
                WHERE A.ROL = 'VENDEDOR' AND A.ESTADO = 1
            ");
            $st->execute([':pl' => $planilla]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /** ---------------- Pipeline principal ---------------- */

    /**
     * Calcula (y opcionalmente persiste) los bonos de una semana.
     * @param int $sem  Semana ISO 1..53
     * @param int $anio Año
     * @param bool $persist Si true, guarda en WEEKLY_PAYMENT_LOG (upsert)
     * @return array ['ok'=>bool, 'jefes'=>[], 'asesores'=>[], 'semana'=>..., 'ini'=>..., 'fin'=>...]
     */
    public function calcularSemana(int $sem, int $anio, bool $persist = false): array
    {
        [$ini, $fin] = self::isoWeekDates($sem, $anio);
        $planilla = sprintf('%02d-%04d', (int)date('m', strtotime($ini)), (int)date('Y', strtotime($ini)));

        $categorias = $this->categoriasTienda();
        $catBySuc = [];
        foreach ($categorias as $c) $catBySuc[strtoupper(trim($c['suc_code']))] = $c;

        // --- Jefes de Tienda (por sucursal) ---
        $realesT = $this->realesPorTienda($ini, $fin);
        $jefes = [];
        foreach ($realesT as $t) {
            $suc = strtoupper(trim($t['suc_code']));
            $cat = $catBySuc[$suc] ?? null;
            if (!$cat) continue; // solo procesa tiendas con categoría
            if ($this->excluir($t['suc_nombre'])) continue;

            $row = [
                'anio' => $anio, 'semana' => $sem,
                'fecha_ini' => $ini, 'fecha_fin' => $fin,
                'tipo' => 'JEFE',
                'suc_code' => $suc,
                'suc_nombre' => trim($t['suc_nombre']),
                'zona' => trim($t['zona']),
                'categoria' => $cat['categoria'],
                'cod_colaborador' => null,
                'nombre_colaborador' => null,
                'meta_credito_usd' => (float)$cat['meta_cred_usd'],
                'meta_contado_usd' => (float)$cat['meta_cont_usd'],
                'meta_unidades'    => (int)$cat['meta_und_sem'],
                'meta_hero'        => (int)$cat['meta_hero_sem'],
                'real_credito_usd' => (float)$t['real_credito_usd'],
                'real_contado_usd' => (float)$t['real_contado_usd'],
                'real_unidades'    => (int)$t['real_unidades'],
                'real_hero'        => (int)$t['real_hero'],
                'unidades_cf_moto' => (int)$t['unidades_cf_moto'],
            ];
            $jefes[] = self::calcularBono($row);
        }

        // --- Asesores ---
        $asesores = [];
        $asesoresCat = $this->asesoresActivos();
        $realesA = $this->realesPorAsesor($ini, $fin);
        $realesByCod = [];
        foreach ($realesA as $a) $realesByCod[trim($a['cod'])] = $a;

        $metasV = $this->metasVendedor($planilla);
        $metaByCod = [];
        foreach ($metasV as $m) $metaByCod[trim($m['cod'])] = $m;

        // Cuántos asesores activos hay por tienda (para dividir meta de tienda si no hay meta individual)
        $asPorSuc = [];
        foreach ($asesoresCat as $a) {
            $suc = strtoupper(trim($a['suc_code']));
            $asPorSuc[$suc] = ($asPorSuc[$suc] ?? 0) + 1;
        }

        foreach ($asesoresCat as $u) {
            $cod = trim($u['cod']);
            if (!$cod) continue;
            if ($this->excluir($u['nombre']) || $this->excluir($u['suc_alias'])) continue;

            $suc = strtoupper(trim($u['suc_code']));
            $cat = $catBySuc[$suc] ?? null;
            $mV  = $metaByCod[$cod] ?? null;
            $r   = $realesByCod[$cod] ?? null;

            // Meta $ semanal individual: mensual/4 desde METAMOTOXVALOR
            $meta_cred = $mV ? ((float)$mV['meta_cred_mes'] / 4.0) : 0.0;
            $meta_cont = $mV ? ((float)$mV['meta_cont_mes'] / 4.0) : 0.0;

            // Fallback: si no hay meta individual, tomar meta tienda / N asesores
            if (($meta_cred + $meta_cont) <= 0 && $cat) {
                $n = max(1, (int)($asPorSuc[$suc] ?? 1));
                $meta_cred = ((float)$cat['meta_cred_usd']) / $n;
                $meta_cont = ((float)$cat['meta_cont_usd']) / $n;
            }

            // Meta unidades y HERO: meta tienda / N asesores
            $n = max(1, (int)($asPorSuc[$suc] ?? 1));
            $meta_und  = $cat ? ceil(((int)$cat['meta_und_sem'])  / $n) : 0;
            $meta_hero = $cat ? ceil(((int)$cat['meta_hero_sem']) / $n) : 0;

            $row = [
                'anio' => $anio, 'semana' => $sem,
                'fecha_ini' => $ini, 'fecha_fin' => $fin,
                'tipo' => 'ASESOR',
                'suc_code' => $suc,
                'suc_nombre' => trim($u['suc_alias']),
                'zona' => trim($u['zona']),
                'categoria' => $cat ? $cat['categoria'] : null,
                'cod_colaborador' => $cod,
                'nombre_colaborador' => trim($u['nombre']),
                'meta_credito_usd' => $meta_cred,
                'meta_contado_usd' => $meta_cont,
                'meta_unidades'    => (int)$meta_und,
                'meta_hero'        => (int)$meta_hero,
                'real_credito_usd' => (float)($r['real_credito_usd'] ?? 0),
                'real_contado_usd' => (float)($r['real_contado_usd'] ?? 0),
                'real_unidades'    => (int)($r['real_unidades'] ?? 0),
                'real_hero'        => (int)($r['real_hero'] ?? 0),
                'unidades_cf_moto' => (int)($r['unidades_cf_moto'] ?? 0),
            ];
            $asesores[] = self::calcularBono($row);
        }

        if ($persist) {
            $this->persistLog(array_merge($jefes, $asesores));
        }

        return [
            'ok' => true,
            'semana' => $sem,
            'anio' => $anio,
            'ini' => $ini,
            'fin' => $fin,
            'total_jefes'    => count($jefes),
            'total_asesores' => count($asesores),
            'jefes'    => $jefes,
            'asesores' => $asesores,
        ];
    }

    /** Upsert al histórico */
    public function persistLog(array $rows): int
    {
        if (!$this->pdo || empty($rows)) return 0;
        $saved = 0;
        $sqlDel = "DELETE FROM MOVESAWEB..WEEKLY_PAYMENT_LOG
                   WHERE anio=:anio AND semana=:semana AND tipo=:tipo
                     AND suc_code=:suc AND (cod_colaborador=:cod OR (cod_colaborador IS NULL AND :cod2 IS NULL))";
        $sqlIns = "INSERT INTO MOVESAWEB..WEEKLY_PAYMENT_LOG
            (anio, semana, fecha_ini, fecha_fin, tipo, suc_code, suc_nombre, zona, categoria,
             cod_colaborador, nombre_colaborador,
             meta_credito_usd, meta_contado_usd, meta_unidades, meta_hero,
             real_credito_usd, real_contado_usd, real_unidades, real_hero,
             cump_credito, cump_contado, cump_unidades, cump_hero,
             bsc_pct, bsc_efectivo, variable_100, bono_bsc,
             unidades_cf_moto, bono_cf_moto, total_semanal, clasificacion)
            VALUES
            (:anio, :semana, :fini, :ffin, :tipo, :suc, :sucn, :zona, :cat,
             :cod, :nom,
             :mc, :md, :mu, :mh,
             :rc, :rd, :ru, :rh,
             :cc, :cd, :cu, :ch,
             :bsc, :bsce, :v100, :bbsc,
             :cfu, :bcf, :tot, :clas)";
        try {
            $this->pdo->beginTransaction();
            $del = $this->pdo->prepare($sqlDel);
            $ins = $this->pdo->prepare($sqlIns);
            foreach ($rows as $r) {
                $del->execute([
                    ':anio' => $r['anio'], ':semana' => $r['semana'],
                    ':tipo' => $r['tipo'], ':suc' => $r['suc_code'],
                    ':cod' => $r['cod_colaborador'], ':cod2' => $r['cod_colaborador'],
                ]);
                $ins->execute([
                    ':anio' => $r['anio'], ':semana' => $r['semana'],
                    ':fini' => $r['fecha_ini'], ':ffin' => $r['fecha_fin'],
                    ':tipo' => $r['tipo'], ':suc' => $r['suc_code'],
                    ':sucn' => $r['suc_nombre'], ':zona' => $r['zona'], ':cat' => $r['categoria'],
                    ':cod' => $r['cod_colaborador'], ':nom' => $r['nombre_colaborador'],
                    ':mc' => $r['meta_credito_usd'], ':md' => $r['meta_contado_usd'],
                    ':mu' => $r['meta_unidades'], ':mh' => $r['meta_hero'],
                    ':rc' => $r['real_credito_usd'], ':rd' => $r['real_contado_usd'],
                    ':ru' => $r['real_unidades'], ':rh' => $r['real_hero'],
                    ':cc' => $r['cump_credito'], ':cd' => $r['cump_contado'],
                    ':cu' => $r['cump_unidades'], ':ch' => $r['cump_hero'],
                    ':bsc' => $r['bsc_pct'], ':bsce' => $r['bsc_efectivo'],
                    ':v100' => $r['variable_100'], ':bbsc' => $r['bono_bsc'],
                    ':cfu' => $r['unidades_cf_moto'], ':bcf' => $r['bono_cf_moto'],
                    ':tot' => $r['total_semanal'], ':clas' => $r['clasificacion'],
                ]);
                $saved++;
            }
            $this->pdo->commit();
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('WeeklyPayment persistLog: ' . $e->getMessage());
        }
        return $saved;
    }

    /** Semanas con registros históricos */
    public function semanasHistoricas(int $anio): array
    {
        if (!$this->pdo) return [];
        try {
            $st = $this->pdo->prepare("
                SELECT DISTINCT semana, MIN(fecha_ini) AS ini, MIN(fecha_fin) AS fin,
                       COUNT(*) AS registros,
                       SUM(total_semanal) AS total_pagado
                FROM MOVESAWEB..WEEKLY_PAYMENT_LOG
                WHERE anio = :anio
                GROUP BY semana
                ORDER BY semana
            ");
            $st->execute([':anio' => $anio]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /** Recuperar log de una semana desde BD (histórico ya guardado) */
    public function leerLog(int $sem, int $anio): array
    {
        if (!$this->pdo) return ['jefes' => [], 'asesores' => []];
        try {
            $st = $this->pdo->prepare("
                SELECT * FROM MOVESAWEB..WEEKLY_PAYMENT_LOG
                WHERE anio = :anio AND semana = :sem
                ORDER BY tipo DESC, categoria, suc_nombre, nombre_colaborador
            ");
            $st->execute([':anio' => $anio, ':sem' => $sem]);
            $all = $st->fetchAll(PDO::FETCH_ASSOC);
            $jefes = array_values(array_filter($all, fn($r) => $r['tipo'] === 'JEFE'));
            $asesores = array_values(array_filter($all, fn($r) => $r['tipo'] === 'ASESOR'));
            return ['jefes' => $jefes, 'asesores' => $asesores];
        } catch (Exception $e) {
            return ['jefes' => [], 'asesores' => []];
        }
    }

    private function excluir(?string $s): bool
    {
        $u = strtoupper((string)$s);
        return strpos($u, 'DCR') !== false || strpos($u, 'CORPORATIVO') !== false;
    }
}
