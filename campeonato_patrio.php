<?php
/**
 * INCENTIVO CAMPEONATO PATRIO — Septiembre 2026 (Independencia de Honduras)
 * Mecánica: 10 celebraciones de L. 3,000 · Primeras 10 tiendas nacionales por % cumplimiento de meta
 * Tabla de Asesores: meta proporcional (meta_tienda / asesores_activos)
 * Fuente: SP_MOTOS_DASHBOARD_GENERAL + PT_VW_GENERAL_VENTAS_MOTOS
 */
error_reporting(0);
ini_set('display_errors', 0);

// ════════════════════════════════════════════════════════════════════════════
// API JSON — Portal Incentivos Semanales
// Uso: ?format=json&action=incentivo&semana=24&anio=2026
// ════════════════════════════════════════════════════════════════════════════
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');

    require_once __DIR__ . '/app/Core/Database.php';
    $pdo   = \app\Core\Database::getInstance()->getConnection();
    $dbOk  = ($pdo !== null);
    $action = $_GET['action'] ?? 'incentivo';

    // Calcular rango de la semana ISO solicitada
    $semana = intval($_GET['semana'] ?? date('W'));
    $anio   = intval($_GET['anio']   ?? date('Y'));
    $dto = new DateTime();
    $dto->setISODate($anio, $semana, 1);
    $fechaIni = $dto->format('Y-m-d');
    $dto->setISODate($anio, $semana, 7);
    $fechaFin = $dto->format('Y-m-d');
    $planilla = sprintf('%02d-%04d', intval(date('m', strtotime($fechaIni))), $anio);

    if (!$dbOk) {
        echo json_encode(['ok'=>false,'error'=>'DB connection failed']); exit;
    }

    // ── ASESORES activos + unidades semanales (total, crédito, HERO) ──────────
    if ($action === 'incentivo' || $action === 'asesores') {
        try {
            // 1. Lista de asesores activos con meta mensual
            $stmtU = $pdo->query("
                SELECT
                    A.[USER]                            AS cod,
                    ISNULL(A.NOMBRE, A.[USER])          AS nombre,
                    A.ZONA                              AS zona,
                    A.SUC_CODE                          AS suc_code,
                    ISNULL(A.SUC_ALIAS, A.SUC_CODE)     AS suc_alias,
                    ISNULL(B.VALOR, 0)                  AS meta_mensual
                FROM MOVESA..PT_VW_USUARIOS AS A
                LEFT JOIN MOVESAWEB..METAMOTOXVALOR AS B
                    ON B.Slpname = A.[USER] AND B.Planilla = '$planilla'
                WHERE A.ROL = 'VENDEDOR'
                  AND A.ESTADO = 1
            ");
            $usuarios = $stmtU->fetchAll(PDO::FETCH_ASSOC);

            // 2. Unidades semanales por vendedor (total, crédito, HERO)
            $ini = $fechaIni; $fin = $fechaFin;
            $stmtV = $pdo->prepare("
                SELECT
                    VENDEDOR                                           AS cod,
                    SUM(CONVERT(INT, QUANTITY))                        AS und_total,
                    SUM(CASE WHEN TOTAL_CREDITO_USD > 0
                             THEN CONVERT(INT, QUANTITY) ELSE 0 END)   AS und_credito,
                    SUM(CASE WHEN UPPER(MARCA) = 'HERO'
                             THEN CONVERT(INT, QUANTITY) ELSE 0 END)   AS und_hero
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS
                WHERE DOCDATE BETWEEN CONVERT(DATE,:ini,120)
                                  AND CONVERT(DATE,:fin,120)
                  AND CANAL IN ('CD','TELEVENTAS')
                  AND VENDEDOR IS NOT NULL
                  AND LTRIM(RTRIM(VENDEDOR)) <> ''
                GROUP BY VENDEDOR
            ");
            $stmtV->bindParam(':ini', $ini);
            $stmtV->bindParam(':fin', $fin);
            $stmtV->execute();
            $ventasMap = [];
            foreach ($stmtV->fetchAll(PDO::FETCH_ASSOC) as $v) {
                $ventasMap[trim($v['cod'])] = $v;
            }

            // 3. Combinar
            $result = [];
            foreach ($usuarios as $u) {
                $cod = trim($u['cod'] ?? '');
                $v   = $ventasMap[$cod] ?? [];
                $result[] = [
                    'cod'        => $cod,
                    'nombre'     => trim($u['nombre'] ?? $cod),
                    'zona'       => trim($u['zona']     ?? ''),
                    'suc_code'   => trim($u['suc_code'] ?? ''),
                    'suc_alias'  => trim($u['suc_alias']?? ''),
                    'und_total'  => (int)($v['und_total']  ?? 0),
                    'und_credito'=> (int)($v['und_credito']?? 0),
                    'und_hero'   => (int)($v['und_hero']   ?? 0),
                    'meta_mensual'=> (float)($u['meta_mensual'] ?? 0),
                ];
            }

            echo json_encode([
                'ok'          => true,
                'semana'      => $semana,
                'anio'        => $anio,
                'fecha_inicio'=> $fechaIni,
                'fecha_fin'   => $fechaFin,
                'planilla'    => $planilla,
                'total'       => count($result),
                'data'        => $result,
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
        }
        exit;
    }

    // ── TIENDAS — unidades semanales por sucursal ─────────────────────────────
    if ($action === 'tiendas') {
        try {
            $ini = $fechaIni; $fin = $fechaFin;
            $stmtT = $pdo->prepare("
                SELECT
                    T0.SUC_CODE                                         AS suc_code,
                    ISNULL(W.WhsName, T0.SUC_CODE)                     AS suc_alias,
                    ISNULL(W.U_Zona, '')                               AS zona,
                    SUM(CONVERT(INT, T0.QUANTITY))                      AS und_total,
                    SUM(CASE WHEN T0.TOTAL_CREDITO_USD > 0
                             THEN CONVERT(INT, T0.QUANTITY) ELSE 0 END) AS und_credito,
                    SUM(CASE WHEN UPPER(T0.MARCA) = 'HERO'
                             THEN CONVERT(INT, T0.QUANTITY) ELSE 0 END) AS und_hero
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
                LEFT JOIN MOVESA..OWHS AS W ON W.WhsCode = T0.SUC_CODE
                WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120)
                                     AND CONVERT(DATE,:fin,120)
                  AND T0.CANAL IN ('CD','TELEVENTAS')
                GROUP BY T0.SUC_CODE, W.WhsName, W.U_Zona
            ");
            $stmtT->bindParam(':ini', $ini);
            $stmtT->bindParam(':fin', $fin);
            $stmtT->execute();
            $rows = $stmtT->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['ok'=>true,'semana'=>$semana,'fecha_inicio'=>$fechaIni,'fecha_fin'=>$fechaFin,'data'=>$rows], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
        }
        exit;
    }

    // ── SUPERVISORES — unidades semanales por zona ────────────────────────────
    if ($action === 'supervisores') {
        try {
            $ini = $fechaIni; $fin = $fechaFin;
            $stmtZ = $pdo->prepare("
                SELECT
                    ISNULL(W.U_Zona, T0.SUC_CODE)                      AS zona,
                    SUM(CONVERT(INT, T0.QUANTITY))                      AS und_total,
                    SUM(CASE WHEN T0.TOTAL_CREDITO_USD > 0
                             THEN CONVERT(INT, T0.QUANTITY) ELSE 0 END) AS und_credito,
                    SUM(CASE WHEN UPPER(T0.MARCA) = 'HERO'
                             THEN CONVERT(INT, T0.QUANTITY) ELSE 0 END) AS und_hero
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
                LEFT JOIN MOVESA..OWHS AS W ON W.WhsCode = T0.SUC_CODE
                WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120)
                                     AND CONVERT(DATE,:fin,120)
                  AND T0.CANAL IN ('CD','TELEVENTAS')
                GROUP BY W.U_Zona, T0.SUC_CODE
            ");
            $stmtZ->bindParam(':ini', $ini);
            $stmtZ->bindParam(':fin', $fin);
            $stmtZ->execute();
            $rows = $stmtZ->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['ok'=>true,'semana'=>$semana,'fecha_inicio'=>$fechaIni,'fecha_fin'=>$fechaFin,'data'=>$rows], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
        }
        exit;
    }

    echo json_encode(['ok'=>false,'error'=>'action no reconocida']);
    exit;
}
// ════════════════════════════════════════════════════════════════════════════
// FIN API JSON — sigue el HTML normal de la Taqueada
// ════════════════════════════════════════════════════════════════════════════

header('Content-Type: text/html; charset=utf-8');

// ─── Config ──────────────────────────────────────────────────────────────────
const PLANILLA     = '202609';
const FECHA_INI    = '2026-09-01';
const FECHA_FIN    = '2026-09-30';
const PREMIOS        = 6;
const VALOR_PREMIO   = ''; // valor removido del display
const TOP_N_TIENDAS  = 6;  // tiendas ganadoras de la taqueada (Top 6)
const TOP_N_ASESORES = 3;  // asesores ganadores del kit escolar (Top 3)

// Las metas de tienda se toman del incentivo Taqueada Mundialista (Junio 2026),
// ya que las metas de Septiembre (202609) aún no están cargadas en el SP.
const META_PLANILLA = '202606';

// Meta fija de UNIDADES DE CRÉDITO por asesor: 12 unidades para TODOS.
const META_CREDITO_ASESOR = 12;

// ─── Conexión DB ─────────────────────────────────────────────────────────────
require_once __DIR__ . '/app/Core/Database.php';
$pdo     = \app\Core\Database::getInstance()->getConnection();
$dbError = \app\Core\Database::getInstance()->getLastError();
$dbOk    = ($pdo !== null);
$genAt   = date('d/m/Y H:i:s');

// ─── Helpers ─────────────────────────────────────────────────────────────────
function pct(float $v, float $m): float {
    return $m > 0 ? min(999.9, round($v / $m * 100, 1)) : 0.0;
}
function clean(string $s): string {
    // Quitar prefijo "Sucursal Movesa " para nombre corto
    $s = trim($s);
    $s = preg_replace('/^Sucursal\s+Movesa\s+/i', '', $s);
    $s = preg_replace('/^SUCURSAL\s+MOVESA\s+/i', '', $s);
    return $s ?: $s;
}
function zona_badge(string $z): string {
    $map = [
        'NOL' =>'#0073CF','NOL1'=>'#0073CF','NOL2'=>'#0073CF',
        'CSO' =>'#1a6ecc','CSO1'=>'#1a6ecc','CSO2'=>'#1a6ecc',
        'SUR' =>'#22aa55','NORTE'=>'#0073CF','CENTRO'=>'#1a6ecc',
    ];
    $color = $map[strtoupper(trim($z))] ?? '#555';
    return "<span style=\"background:{$color};color:white;padding:2px 8px;border-radius:10px;font-size:9px;letter-spacing:1px;font-weight:700;\">" . htmlspecialchars(strtoupper($z)) . "</span>";
}

// ════════════════════════════════════════════════════════════════════════════
// 1. TIENDAS — SP KPI X TIENDA (ya tiene meta + ventas + cumplimiento)
// ════════════════════════════════════════════════════════════════════════════
$tiendas           = [];
$tiendaGoalMap     = []; // SUC_CODE → META_UNIDADES
$tiendaCreditoMap  = []; // SUC_CODE → META_CREDITO USD (para asesores)
$tiendaCatMap      = []; // SUC_CODE → CATEGORIA (para meta de asesor)
$tiendasSinMeta    = []; // SUC_CODE → unidades: tiendas con venta en Sept pero sin meta

if ($dbOk) {
    try {
        // Metas de tienda = mismas del Taqueada Mundialista (planilla META_PLANILLA).
        // Las VENTAS se calculan aparte para Septiembre (bloque 1a2).
        $planilla = META_PLANILLA;
        $stmt = $pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
        $stmt->bindParam(':p', $planilla);
        $stmt->execute();

        // Avanzar resultado si el SP emite una fila vacía primero
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows) && $stmt->nextRowset()) {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($rows as $r) {
            $suc  = trim($r['SUC_CODE'] ?? '');
            $meta = (float)($r['META_UNIDADES'] ?? 0);
            if (!$suc || $meta <= 0) continue; // omitir filas sin meta (CORPORATIVO, etc.)

            $cat = trim($r['CATEGORIA'] ?? '');
            $tiendas[] = [
                'suc'        => $suc,
                'nombre'     => clean($r['SUC_DESCRIPCION'] ?? $suc),
                'nombre_full'=> $r['SUC_DESCRIPCION'] ?? $suc,
                'zona'       => trim($r['SUC_ZONA']      ?? ''),
                'supervisor' => trim($r['SUPERVISOR']    ?? ''),
                'categoria'  => $cat,
                'meta'       => (int)$meta,
                'vendidas'   => 0,     // se rellena con ventas de Septiembre (bloque 1a2)
                'pct'        => 0.0,   // idem
                'hero_units' => 0,     // se rellena en bloque 1c
            ];

            $tiendaGoalMap[$suc]    = (int)$meta;
            $tiendaCreditoMap[$suc] = (float)($r['META_CREDITO'] ?? 0);
            $tiendaCatMap[$suc]     = $cat;
        }
    } catch (Exception $e) {
        $dbError = $e->getMessage();
    }
}

// ════════════════════════════════════════════════════════════════════════════
// 1a2. VENTAS DE SEPTIEMBRE 2026 por tienda → rellena vendidas + % de cada tienda
//      y detecta tiendas que vendieron pero no tienen meta (para avisar).
// ════════════════════════════════════════════════════════════════════════════
if ($dbOk) {
    try {
        $ini = FECHA_INI; $fin = FECHA_FIN;
        $stmt = $pdo->prepare("
            SELECT T0.SUC_CODE AS SUC_CODE,
                   SUM(CONVERT(INT, T0.QUANTITY)) AS UDS
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
            WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND T0.CANAL IN ('CD','TELEVENTAS')
            GROUP BY T0.SUC_CODE
        ");
        $stmt->bindParam(':ini', $ini);
        $stmt->bindParam(':fin', $fin);
        $stmt->execute();

        $ventaSep = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $v) {
            $ventaSep[trim($v['SUC_CODE'])] = (int)$v['UDS'];
        }
        // Rellenar ventas/porcentaje de las tiendas con meta
        foreach ($tiendas as &$t) {
            $u = $ventaSep[$t['suc']] ?? 0;
            $t['vendidas'] = $u;
            $t['pct']      = pct($u, $t['meta']);
        }
        unset($t);
        // Tiendas con venta en Septiembre pero SIN meta (SUC56 se maneja aparte)
        foreach ($ventaSep as $suc => $u) {
            if ($u > 0 && $suc !== 'SUC56' && !isset($tiendaGoalMap[$suc])) {
                $tiendasSinMeta[$suc] = $u;
            }
        }
    } catch (Exception $e) { /* ventas septiembre no disponibles */ }
}

// ════════════════════════════════════════════════════════════════════════════
// 1b. TOWN CENTER — meta fija 24 uds (no está en el SP, se agrega manualmente)
// ════════════════════════════════════════════════════════════════════════════
const META_TOWNCENTER       = 24;
const META_ASESOR_TOWNCENTER = 12;

if ($dbOk) {
    try {
        $ini = FECHA_INI; $fin = FECHA_FIN;

        // SUC56 = Sucursal Movesa Town Center, SPS (código confirmado)
        $stmt = $pdo->query("
            SELECT WhsCode, ISNULL(WhsName, WhsCode) AS WhsName, ISNULL(U_Zona,'') AS U_Zona
            FROM MOVESA..OWHS
            WHERE WhsCode = 'SUC56'
        ");
        $tcStores = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tcStores as $tc) {
            $suc     = trim($tc['WhsCode']);
            $nombre  = trim($tc['WhsName']);
            $zona    = 'NORTE2'; // Town Center pertenece a la zona NORTE2 (forzado, OWHS puede diferir)

            // Ventas reales septiembre 2026 — Town Center usa canal CD/TELEVENTAS igual que las demás
            $sv = $pdo->prepare("
                SELECT SUM(CONVERT(INT, T0.QUANTITY)) AS VENDIDAS
                FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
                WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                  AND T0.SUC_CODE = :suc
                  AND T0.CANAL IN ('CD','TELEVENTAS')
            ");
            $sv->bindParam(':ini', $ini);
            $sv->bindParam(':fin', $fin);
            $sv->bindParam(':suc', $suc);
            $sv->execute();
            $vendidas = (int)($sv->fetchColumn() ?: 0);
            $cumpl    = pct($vendidas, META_TOWNCENTER);

            // Evitar duplicado si el SP ya la incluyó con meta
            $yaExiste = false;
            foreach ($tiendas as $t) {
                if ($t['suc'] === $suc) { $yaExiste = true; break; }
            }
            if ($yaExiste) continue;

            $tiendas[] = [
                'suc'        => $suc,
                'nombre'     => clean($nombre),
                'nombre_full'=> $nombre,
                'zona'       => $zona,
                'supervisor' => '',
                'categoria'  => 'TC',
                'meta'       => META_TOWNCENTER,
                'vendidas'   => $vendidas,
                'pct'        => round($cumpl, 1),
                'hero_units' => 0,
                'is_tc'      => true,
            ];
            // Registrar meta para que la usen sus asesores
            $tiendaGoalMap[$suc] = META_TOWNCENTER;
        }
    } catch (Exception $e) { /* Town Center no encontrada */ }
}

// ════════════════════════════════════════════════════════════════════════════
// 1b2. SIGUATEPEQUE HERO (SUC57) — no está en el SP. Se agrega manualmente con
//      la MISMA meta de Danli Hero (SUC44).
// ════════════════════════════════════════════════════════════════════════════
if ($dbOk) {
    try {
        $metaSUC57 = $tiendaGoalMap['SUC44'] ?? 0; // misma meta que Danli Hero
        $yaExiste57 = false;
        foreach ($tiendas as $t) { if ($t['suc'] === 'SUC57') { $yaExiste57 = true; break; } }

        if ($metaSUC57 > 0 && !$yaExiste57) {
            // Nombre y zona desde OWHS (si existe); si no, valores por defecto
            $nombre57 = 'Siguatepeque Hero'; $zona57 = $tiendas ? '' : '';
            try {
                $q57 = $pdo->query("SELECT ISNULL(WhsName,'Siguatepeque Hero') AS WhsName, ISNULL(U_Zona,'') AS U_Zona FROM MOVESA..OWHS WHERE WhsCode='SUC57'");
                if ($r57 = $q57->fetch(PDO::FETCH_ASSOC)) {
                    $nombre57 = trim($r57['WhsName']) ?: 'Siguatepeque Hero';
                    $zona57   = trim($r57['U_Zona']);
                }
            } catch (Exception $e) { /* usa valores por defecto */ }

            // Ventas de Septiembre de SUC57
            $ventas57 = null;
            try {
                $sv57 = $pdo->prepare("
                    SELECT SUM(CONVERT(INT, T0.QUANTITY)) AS UDS
                    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
                    WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
                      AND T0.SUC_CODE = 'SUC57'
                      AND T0.CANAL IN ('CD','TELEVENTAS')
                ");
                $iniS = FECHA_INI; $finS = FECHA_FIN;
                $sv57->bindParam(':ini', $iniS);
                $sv57->bindParam(':fin', $finS);
                $sv57->execute();
                $ventas57 = (int)($sv57->fetchColumn() ?: 0);
            } catch (Exception $e) { $ventas57 = 0; }

            $cat57 = $tiendaCatMap['SUC44'] ?? '';
            $tiendas[] = [
                'suc'        => 'SUC57',
                'nombre'     => clean($nombre57),
                'nombre_full'=> $nombre57,
                'zona'       => $zona57,
                'supervisor' => '',
                'categoria'  => $cat57,
                'meta'       => (int)$metaSUC57,
                'vendidas'   => (int)$ventas57,
                'pct'        => pct((float)$ventas57, (float)$metaSUC57),
                'hero_units' => 0,
            ];
            $tiendaGoalMap['SUC57'] = (int)$metaSUC57;
            $tiendaCatMap['SUC57']  = $cat57;
        }
    } catch (Exception $e) { /* SUC57 no disponible */ }
}

// ════════════════════════════════════════════════════════════════════════════
// 1c. HERO UNITS por tienda — Septiembre 2026 (factor de desempate)
// ════════════════════════════════════════════════════════════════════════════
if ($dbOk && !empty($tiendas)) {
    try {
        $ini = FECHA_INI; $fin = FECHA_FIN;
        $stmt = $pdo->prepare("
            SELECT T0.SUC_CODE,
                   SUM(CONVERT(INT, T0.QUANTITY)) AS HERO_UDS
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
            WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND T0.CANAL IN ('CD','TELEVENTAS')
              AND T0.MARCA = 'HERO'
            GROUP BY T0.SUC_CODE
        ");
        $stmt->bindParam(':ini', $ini);
        $stmt->bindParam(':fin', $fin);
        $stmt->execute();
        $heroMap = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $h) {
            $heroMap[trim($h['SUC_CODE'])] = (int)$h['HERO_UDS'];
        }
        foreach ($tiendas as &$t) {
            $t['hero_units'] = $heroMap[$t['suc']] ?? 0;
        }
        unset($t);
    } catch (Exception $e) { /* hero_units queda en 0 */ }
}

// Ordenar tiendas: % cumplimiento DESC, desempate por Hero units DESC
usort($tiendas, function($a, $b) {
    if ($b['pct'] !== $a['pct']) return $b['pct'] <=> $a['pct'];
    return $b['hero_units'] <=> $a['hero_units'];
});

// ════════════════════════════════════════════════════════════════════════════
// 2. ASESORES — Meta desde METAMOTOXVALOR + logro real crédito USD
//    Cumplimiento = UNIDADES DE CRÉDITO / META_CREDITO_ASESOR (12) * 100
// ════════════════════════════════════════════════════════════════════════════
$asesores = [];

if ($dbOk) {
    try {
        $ini = FECHA_INI; $fin = FECHA_FIN;

        // 2a. Metas exactas por vendedor desde METAMOTOXVALOR planilla '09-2026'
        $stmtMeta = $pdo->query("
            SELECT
                A.[USER]                             AS COD,
                A.ZONA                               AS ZONA,
                A.SUC_CODE                           AS SUC_CODE,
                ISNULL(A.SUC_ALIAS, A.SUC_CODE)      AS SUC_ALIAS,
                ISNULL(A.NOMBRE, A.[USER])            AS NOMBRE,
                ISNULL(B.VALOR * 0.55, 0)            AS META_CREDITO_USD,
                ISNULL(B.VALOR * 0.45, 0)            AS META_CONTADO_USD
            FROM MOVESA..PT_VW_USUARIOS AS A
            LEFT JOIN MOVESAWEB..METAMOTOXVALOR AS B
                ON B.Slpname = A.[USER]
                AND B.Planilla = '09-2026'
            WHERE A.ROL = 'VENDEDOR'
              AND A.ESTADO = 1
        ");
        $rawMetas = $stmtMeta->fetchAll(PDO::FETCH_ASSOC);

        // Indexar por COD de vendedor
        $metaMap = []; // [USER] → [meta_credito, zona, suc_code, nombre, suc_alias]
        foreach ($rawMetas as $m) {
            $cod = trim($m['COD'] ?? '');
            if (!$cod) continue;
            $metaMap[$cod] = [
                'meta_credito' => (float)$m['META_CREDITO_USD'],
                'meta_contado' => (float)$m['META_CONTADO_USD'],
                'zona'         => trim($m['ZONA'] ?? ''),
                'suc_code'     => trim($m['SUC_CODE'] ?? ''),
                'suc_alias'    => trim($m['SUC_ALIAS'] ?? ''),
                'nombre'       => trim($m['NOMBRE'] ?? $cod),
            ];
        }

        // ── Override manual de metas de crédito (códigos sin meta en METAMOTOXVALOR) ──
        // Estas metas ya vienen expresadas en $ de crédito (USD), se asignan directo.
        $metasManual = [
            'CD1304' => ['meta_credito' => 16500.00, 'tienda' => 'CHOLOMA'],
            'CD5602' => ['meta_credito' => 20000.00, 'tienda' => 'TOWN'],
            'CD0604' => ['meta_credito' => 18150.00, 'tienda' => 'CEIBA'],
            'CD0007' => ['meta_credito' => 18150.00, 'tienda' => 'PRINCIPAL'],
            'CD0106' => ['meta_credito' => 18150.00, 'tienda' => 'ACACIAS'],
            'CD2402' => ['meta_credito' => 16500.00, 'tienda' => 'SABA'],
            'CD0105' => ['meta_credito' => 18150.00, 'tienda' => 'ACACIAS'],
        ];
        foreach ($metasManual as $codM => $mm) {
            if (isset($metaMap[$codM])) {
                // El asesor ya existe (activo en PT_VW_USUARIOS): solo forzar su meta de crédito
                $metaMap[$codM]['meta_credito'] = $mm['meta_credito'];
            } else {
                // No está en la base de metas: crear entrada con datos mínimos
                $metaMap[$codM] = [
                    'meta_credito' => $mm['meta_credito'],
                    'meta_contado' => 0.0,
                    'zona'         => '',
                    'suc_code'     => '',
                    'suc_alias'    => $mm['tienda'],
                    'nombre'       => $codM,
                ];
            }
        }

        // 2b. Ventas reales de crédito en Septiembre 2026 por vendedor
        $stmtVentas = $pdo->prepare("
            SELECT
                T0.VENDEDOR                                     AS COD,
                T0.SUC_CODE                                     AS SUC_CODE,
                ISNULL(T7.WHSNAME, T0.SUC_CODE)                AS TIENDA,
                SUM(CONVERT(INT, T0.QUANTITY))                  AS VENDIDAS,
                SUM(CASE WHEN T0.TOTAL_CREDITO_USD > 0
                         THEN CONVERT(INT, T0.QUANTITY) ELSE 0 END) AS CREDITO_UDS,
                ISNULL(SUM(T0.TOTAL_CREDITO_USD), 0)           AS CREDITO_USD
            FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
            LEFT JOIN MOVESA..OWHS AS T7
                ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
            WHERE T0.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
              AND T0.CANAL IN ('CD','TELEVENTAS')
              AND T0.VENDEDOR IS NOT NULL
              AND LTRIM(RTRIM(T0.VENDEDOR)) <> ''
            GROUP BY T0.VENDEDOR, T0.SUC_CODE, T7.WHSNAME
        ");
        $stmtVentas->bindParam(':ini', $ini);
        $stmtVentas->bindParam(':fin', $fin);
        $stmtVentas->execute();
        $ventasMap = []; // COD → [vendidas, credito_usd, tienda]
        foreach ($stmtVentas->fetchAll(PDO::FETCH_ASSOC) as $v) {
            $cod = trim($v['COD'] ?? '');
            if (!$cod) continue;
            // Un vendedor puede tener ventas en varias tiendas; acumular
            if (!isset($ventasMap[$cod])) {
                $ventasMap[$cod] = [
                    'vendidas'    => 0,
                    'credito_uds' => 0,
                    'credito_usd' => 0.0,
                    'tienda'      => clean($v['TIENDA']),
                    'suc_code'    => trim($v['SUC_CODE'] ?? ''),
                ];
            }
            $ventasMap[$cod]['vendidas']    += (int)$v['VENDIDAS'];
            $ventasMap[$cod]['credito_uds'] += (int)($v['CREDITO_UDS'] ?? 0);
            $ventasMap[$cod]['credito_usd'] += (float)$v['CREDITO_USD'];
        }

        // 2c. Tabla de asesores — cumplimiento por UNIDADES DE CRÉDITO.
        //     Meta = 12 unidades de crédito fija para todos (META_CREDITO_ASESOR).
        foreach ($metaMap as $cod => $m) {
            $sucCode = trim($m['suc_code'] ?? '');
            $v       = $ventasMap[$cod] ?? [];
            if (!empty($v['suc_code'])) $sucCode = $v['suc_code']; // usar tienda real de venta si existe

            // Meta de unidades de crédito: 12 fija para todos los asesores
            $cat     = $tiendaCatMap[$sucCode] ?? '';
            $metaUds = META_CREDITO_ASESOR;

            $creditoUds  = (int)($v['credito_uds'] ?? 0);
            $vendidas    = (int)($v['vendidas']    ?? 0);
            $tiendaNombre= isset($v['tienda']) ? $v['tienda'] : clean($m['suc_alias'] ?: $m['suc_code']);
            $cumpl       = pct($creditoUds, $metaUds);

            $asesores[] = [
                'cod'          => $cod,
                'nombre'       => $m['nombre'],
                'zona'         => $m['zona'],
                'suc_code'     => $sucCode,
                'suc_alias'    => $m['suc_alias'],
                'tienda'       => $tiendaNombre,
                'categoria'    => $cat,
                'vendidas'     => $vendidas,
                'credito_uds'  => $creditoUds,
                'meta_credito' => $metaUds,   // ahora en UNIDADES de crédito
                'pct'          => round($cumpl, 1),
            ];
        }

        // 2c2. AUDITORÍA — incluir códigos con ventas en Septiembre que NO están en la
        //      lista de vendedores activos, para que aparezcan TODOS los asesores.
        foreach ($ventasMap as $cod => $v) {
            if (isset($metaMap[$cod])) continue; // ya incluido arriba
            $sucCode    = trim($v['suc_code'] ?? '');
            $cat        = $tiendaCatMap[$sucCode] ?? '';
            $metaUds    = META_CREDITO_ASESOR;
            $creditoUds = (int)($v['credito_uds'] ?? 0);
            $asesores[] = [
                'cod'          => $cod,
                'nombre'       => $cod,   // no está en maestro de vendedores → mostrar código
                'zona'         => '',
                'suc_code'     => $sucCode,
                'suc_alias'    => $sucCode,
                'tienda'       => $v['tienda'] ?? $sucCode,
                'categoria'    => $cat,
                'vendidas'     => (int)($v['vendidas'] ?? 0),
                'credito_uds'  => $creditoUds,
                'meta_credito' => $metaUds,
                'pct'          => round(pct($creditoUds, $metaUds), 1),
            ];
        }

        // 2d. Ordenar: % cumplimiento DESC, desempate por unidades de crédito DESC
        usort($asesores, function($a, $b) {
            if ($b['pct'] !== $a['pct']) return $b['pct'] <=> $a['pct'];
            return $b['credito_uds'] <=> $a['credito_uds'];
        });

    } catch (Exception $e) {
        // Asesores vacíos si falla — el error queda silencioso
    }
}

// ─── Stats para el header ────────────────────────────────────────────────────
$totalTiendas   = count($tiendas);
$tiendas100     = count(array_filter($tiendas, function($t) { return $t['pct'] >= 100; }));
$pctPromTiendas = $totalTiendas > 0 ? round(array_sum(array_column($tiendas,'pct'))/$totalTiendas, 1) : 0;
$totalUdsNac    = array_sum(array_column($tiendas,'vendidas'));
$totalMetaNac   = array_sum(array_column($tiendas,'meta'));
$pctNac         = pct($totalUdsNac, $totalMetaNac);
// Días restantes contando SOLO los 30 días de Septiembre 2026
$__hoy   = time();
$__iniS  = strtotime(FECHA_INI.' 00:00:00');   // 2026-09-01
$__finS  = strtotime(FECHA_FIN.' 23:59:59');   // 2026-09-30
if ($__hoy < $__iniS)      $diasRestantes = 30;                                       // antes de septiembre: mes completo
elseif ($__hoy > $__finS)  $diasRestantes = 0;                                        // septiembre finalizado
else                       $diasRestantes = min(30, max(0,(int)ceil(($__finS - $__hoy)/86400))); // en curso
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="1800">
<title>Campeonato Patrio 2026 — MOVESA · Tabla Nacional</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;600;700&family=Roboto:wght@400;700&display=swap');

:root {
  --red:    #0073CF;
  --red2:   #00509e;
  --gold:   #ffdd00;
  --gold2:  #ffaa00;
  --green:  #00cc66;
  --blue:   #1a6ecc;
  --dark:   #0a0a0a;
  --dark2:  #0d1117;
  --dark3:  #111820;
}
* { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior:smooth; }
body { background:var(--dark); font-family:'Roboto',sans-serif; color:white; min-width:320px; }

/* ── Botón flotante ───────────────────────────────────────────────── */
.fab {
  position:fixed; top:14px; right:14px; z-index:9999;
  background:linear-gradient(135deg,var(--red),var(--red2));
  color:white; border:none; border-radius:30px;
  padding:9px 20px; font-family:'Oswald',sans-serif;
  font-size:13px; letter-spacing:3px; text-transform:uppercase;
  cursor:pointer; box-shadow:0 4px 20px rgba(0,115,207,.55);
  display:flex; align-items:center; gap:7px;
  transition:transform .15s,box-shadow .15s;
}
.fab:hover { transform:translateY(-2px); box-shadow:0 6px 24px rgba(0,115,207,.75); }
.fab.spin .ic { animation:spin .6s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
.ic { display:inline-block; }
#cd { font-size:11px; color:rgba(255,255,255,.6); letter-spacing:1px; }

/* ── Status bar ──────────────────────────────────────────────────── */
.statusbar {
  padding:7px 20px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;
  font-family:'Oswald',sans-serif; font-size:11px; letter-spacing:1px;
}
.statusbar.ok  { background:rgba(0,204,102,.08); border-bottom:1px solid rgba(0,204,102,.2); color:rgba(0,204,102,.9); }
.statusbar.err { background:rgba(255,80,80,.1);  border-bottom:1px solid rgba(255,80,80,.3);  color:rgba(255,100,100,.9); }
.dot { width:7px; height:7px; border-radius:50%; flex-shrink:0; }
.dot.ok  { background:var(--green); box-shadow:0 0 6px var(--green); }
.dot.err { background:#ff4444;      box-shadow:0 0 6px #ff4444; }

/* ══════════════════════════════════════════════════════════════════
   HERO — Cabecera promocional
══════════════════════════════════════════════════════════════════ */
.hero {
  width:100%; max-width:1100px; margin:0 auto;
  background:var(--dark); position:relative; overflow:hidden;
  padding:clamp(24px,3.5vw,52px) clamp(20px,5vw,80px) clamp(20px,3vw,40px);
  display:flex; flex-direction:column; align-items:center;
}
.hero-bg {
  position:absolute; inset:0;
  background:
    radial-gradient(ellipse at 50% 120%, rgba(0,115,207,.28) 0%, transparent 60%),
    linear-gradient(180deg, #04101e 0%, #0a2a4a 50%, #06182e 100%);
}
.hero-stars {
  position:absolute; inset:0;
  background-image:
    radial-gradient(1px 1px at 8%  12%,white,transparent),
    radial-gradient(1px 1px at 22%  6%,white,transparent),
    radial-gradient(1px 1px at 38% 18%,white,transparent),
    radial-gradient(1px 1px at 58%  4%,white,transparent),
    radial-gradient(1px 1px at 72% 15%,white,transparent),
    radial-gradient(1px 1px at 90%  9%,white,transparent),
    radial-gradient(1.5px 1.5px at 14% 28%,rgba(255,255,255,.6),transparent),
    radial-gradient(1px 1px at 82% 32%,rgba(255,255,255,.5),transparent);
}
.corner { position:absolute; width:clamp(36px,5vw,70px); height:clamp(36px,5vw,70px); z-index:3; }
.c-tl { top:12px; left:12px; border-top:3px solid var(--red); border-left:3px solid var(--red); }
.c-tr { top:12px; right:12px; border-top:3px solid var(--red); border-right:3px solid var(--red); }
.c-bl { bottom:12px; left:12px; border-bottom:3px solid var(--red); border-left:3px solid var(--red); }
.c-br { bottom:12px; right:12px; border-bottom:3px solid var(--red); border-right:3px solid var(--red); }
.wc-badge {
  position:absolute; top:clamp(80px,10vw,120px); right:clamp(12px,2vw,28px);
  width:clamp(56px,7vw,90px); height:clamp(56px,7vw,90px);
  background:rgba(0,0,0,.5); border:2px solid rgba(255,221,0,.4); border-radius:50%;
  display:flex; flex-direction:column; align-items:center; justify-content:center; z-index:5;
  font-size:clamp(18px,3vw,32px);
}
.wc-badge span { font-family:'Bebas Neue',sans-serif; font-size:8px; letter-spacing:1.5px; color:var(--gold); margin-top:1px; }
.hero-inner { position:relative; z-index:4; width:100%; display:flex; flex-direction:column; align-items:center; gap:clamp(8px,1vw,14px); }
.brand-movesa {
  font-family:'Bebas Neue',sans-serif; font-size:clamp(52px,7.5vw,96px); color:white;
  letter-spacing:clamp(8px,1.2vw,16px); line-height:1;
  text-shadow:3px 3px 0 var(--red),6px 6px 0 rgba(0,115,207,.25),0 0 40px rgba(0,115,207,.45);
}
.brand-mundial {
  font-family:'Bebas Neue',sans-serif; font-size:clamp(30px,5vw,64px); color:var(--gold);
  letter-spacing:clamp(10px,1.8vw,22px); line-height:1; margin-top:-8px;
  text-shadow:2px 2px 0 rgba(180,130,0,.5),0 0 30px rgba(255,221,0,.35);
}
.title-main {
  font-family:'Bebas Neue',sans-serif; font-size:clamp(48px,8vw,110px); line-height:.92;
  text-align:center; color:white; letter-spacing:3px;
  text-shadow:0 0 30px rgba(0,115,207,.7),4px 4px 0 var(--red);
}
.title-accent { color:#ffffff; -webkit-text-stroke:1px var(--red); }
.emoji-row { font-size:clamp(24px,4vw,46px); letter-spacing:8px; filter:drop-shadow(0 0 8px rgba(255,200,0,.5)); }
.subtitle { font-family:'Oswald',sans-serif; font-size:clamp(13px,2vw,24px); color:var(--gold); letter-spacing:4px; text-transform:uppercase; text-align:center; }
.divider  { width:78%; height:2px; background:linear-gradient(90deg,transparent,var(--red),var(--gold),var(--red),transparent); }

/* Prize cards row */
.prize-row { display:flex; gap:clamp(10px,1.5vw,18px); flex-wrap:wrap; justify-content:center; width:100%; }
.prize-card {
  background:rgba(0,0,0,.55); border:1px solid rgba(0,115,207,.35); border-radius:16px;
  padding:clamp(12px,1.5vw,20px) clamp(16px,2vw,30px); text-align:center; flex:1; min-width:120px; max-width:200px;
  position:relative; overflow:hidden;
}
.prize-card::before { content:''; position:absolute; top:0; left:0; right:0; height:2px; background:linear-gradient(90deg,transparent,var(--gold),transparent); }
.prize-card .pc-num  { font-family:'Bebas Neue',sans-serif; font-size:clamp(38px,5vw,60px); color:white; line-height:1; }
.prize-card .pc-lbl  { font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:3px; color:rgba(255,255,255,.5); text-transform:uppercase; margin-top:3px; }
.prize-card .pc-sub  { font-family:'Oswald',sans-serif; font-size:clamp(12px,1.4vw,16px); color:var(--gold); font-weight:700; margin-top:2px; }

/* Mechanic box */
.mech-box {
  background:rgba(0,0,0,.55); border:1px solid rgba(0,115,207,.35); border-radius:18px;
  padding:clamp(14px,2vw,26px) clamp(20px,3vw,50px); width:96%; text-align:center;
}
.mech-title { font-family:'Oswald',sans-serif; font-size:12px; letter-spacing:5px; color:var(--red); text-transform:uppercase; margin-bottom:10px; }
.mech-text  { font-family:'Oswald',sans-serif; font-size:clamp(13px,1.7vw,20px); color:white; line-height:1.75; }
.mech-text b { color:var(--gold); }
.mech-text .r { color:#ff4444; }

/* National stat badges */
.stat-row { display:flex; gap:clamp(8px,1.2vw,14px); flex-wrap:wrap; justify-content:center; }
.stat-badge {
  background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1); border-radius:12px;
  padding:12px 20px; text-align:center; min-width:110px;
}
.stat-num  { font-family:'Bebas Neue',sans-serif; font-size:clamp(28px,4vw,48px); color:white; line-height:1; }
.stat-lbl  { font-family:'Oswald',sans-serif; font-size:9px; letter-spacing:3px; color:rgba(255,255,255,.4); text-transform:uppercase; margin-top:3px; }

/* ══════════════════════════════════════════════════════════════════
   SECTION — Tabla posiciones (tiendas + asesores)
══════════════════════════════════════════════════════════════════ */
.section {
  width:100%; max-width:1100px; margin:0 auto 0;
  background:var(--dark2); padding-bottom:32px;
}
.sec-header {
  background:linear-gradient(135deg,var(--red) 0%,var(--red2) 55%,var(--red) 100%);
  padding:clamp(16px,2vw,26px) clamp(20px,3.5vw,50px);
  display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;
  position:relative; overflow:hidden;
}
.sec-header::after { content:''; position:absolute; inset:0; background:repeating-linear-gradient(45deg,transparent,transparent 18px,rgba(255,255,255,.03) 18px,rgba(255,255,255,.03) 36px); }
.sec-h-title { position:relative; z-index:2; font-family:'Bebas Neue',sans-serif; font-size:clamp(22px,3.5vw,44px); letter-spacing:3px; text-shadow:2px 2px 0 rgba(0,0,0,.4); }
.sec-h-sub   { position:relative; z-index:2; font-family:'Oswald',sans-serif; font-size:clamp(10px,1.2vw,13px); letter-spacing:3px; color:rgba(255,255,255,.8); text-transform:uppercase; }
.sec-h-right { position:relative; z-index:2; text-align:right; line-height:1.1; }
.sec-h-right .t1 { font-family:'Bebas Neue',sans-serif; font-size:clamp(22px,3vw,36px); color:white; letter-spacing:5px; }
.sec-h-right .t2 { font-family:'Bebas Neue',sans-serif; font-size:clamp(14px,2vw,22px); color:var(--gold); letter-spacing:7px; }

.sec-meta {
  background:rgba(0,115,207,.08); border-bottom:1px solid rgba(0,115,207,.2);
  padding:10px clamp(16px,3vw,50px); display:flex; gap:clamp(16px,2.5vw,30px); align-items:center; flex-wrap:wrap;
}
.sec-meta-item { display:flex; align-items:center; gap:8px; font-family:'Oswald',sans-serif; font-size:12px; color:rgba(255,255,255,.65); letter-spacing:1px; }
.sec-meta-dot  { width:9px; height:9px; border-radius:50%; flex-shrink:0; }

/* Tabla */
.tbl-wrap { padding:16px clamp(12px,3vw,50px) 0; overflow-x:auto; -webkit-overflow-scrolling:touch; }
.tbl {
  width:100%; min-width:560px; border-collapse:separate; border-spacing:0;
  border-radius:14px; overflow:hidden; box-shadow:0 6px 32px rgba(0,0,0,.5);
}
.tbl thead tr { background:linear-gradient(90deg,#151a25,#121827); }
.tbl thead th {
  padding:13px 10px; font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:2px;
  color:rgba(255,255,255,.45); text-transform:uppercase; text-align:center;
  border-bottom:1px solid rgba(255,255,255,.07); font-weight:400; white-space:nowrap;
}
.tbl thead th.th-l { text-align:left; padding-left:14px; }

/* Fila base */
.tbl tbody tr { transition:background .15s; }
.tbl tbody tr:nth-child(odd)  { background:rgba(255,255,255,.025); }
.tbl tbody tr:nth-child(even) { background:rgba(0,0,0,.18); }
.tbl tbody td { padding:13px 10px; text-align:center; border-bottom:1px solid rgba(255,255,255,.04); vertical-align:middle; }
.tbl tbody td.td-l { text-align:left; padding-left:12px; }

/* Top 1-3 especiales */
.tbl tbody tr.r1 { background:linear-gradient(90deg,rgba(255,215,0,.12),rgba(255,215,0,.04)) !important; }
.tbl tbody tr.r2 { background:linear-gradient(90deg,rgba(192,192,192,.10),rgba(192,192,192,.03)) !important; }
.tbl tbody tr.r3 { background:linear-gradient(90deg,rgba(205,127,50,.10),rgba(205,127,50,.03)) !important; }
/* Top 4-10 ganadores */
.tbl tbody tr.winner { background:linear-gradient(90deg,rgba(0,180,80,.08),rgba(0,180,80,.02)) !important; }

/* Rank cell */
.rank-num {
  font-family:'Bebas Neue',sans-serif; font-size:22px; width:34px; display:block; line-height:1;
  color:rgba(255,255,255,.3);
}
.rank-num.g { color:var(--gold); text-shadow:0 0 10px rgba(255,221,0,.5); }
.rank-num.s { color:#ccc; }
.rank-num.b { color:#cd7f32; }
.rank-num.w { color:var(--green); }

/* Crown/medal icons */
.medal { font-size:16px; display:block; line-height:1; }

/* Nombre tienda / asesor */
.name-main { font-family:'Oswald',sans-serif; font-size:clamp(13px,1.5vw,17px); font-weight:700; color:white; line-height:1.2; }
.name-sub  { font-size:10px; color:rgba(255,255,255,.38); letter-spacing:1px; text-transform:uppercase; margin-top:2px; }
.winner-tag {
  display:inline-block; padding:2px 8px; border-radius:10px; font-size:8px; letter-spacing:2px;
  font-family:'Oswald',sans-serif; text-transform:uppercase; margin-left:6px; vertical-align:middle;
}
.winner-tag.gold  { background:rgba(255,215,0,.2);  color:var(--gold);   border:1px solid rgba(255,215,0,.4); }
.winner-tag.green { background:rgba(0,200,80,.15);  color:var(--green);  border:1px solid rgba(0,200,80,.3); }

/* Kit Escolar del Jefe de Tienda (Top 3) */
.gift-jefe {
  display:inline-block; margin-left:6px; padding:2px 9px; border-radius:9px; vertical-align:middle;
  font-family:'Oswald',sans-serif; font-size:10px; font-weight:700; letter-spacing:.5px; white-space:nowrap;
  background:linear-gradient(90deg,#0073CF,#ffd200); color:#0b0b0e; box-shadow:0 0 10px rgba(255,210,0,.45);
}
/* Acento lateral que resalta a los 3 primeros equipos ganadores */
.tbl tbody tr.r1 td:first-child { border-left:4px solid var(--gold); }
.tbl tbody tr.r2 td:first-child { border-left:4px solid #c0c0c0; }
.tbl tbody tr.r3 td:first-child { border-left:4px solid #cd7f32; }
.tbl tbody tr.r1 td, .tbl tbody tr.r2 td, .tbl tbody tr.r3 td { box-shadow: inset 0 0 0 9999px rgba(255,255,255,0); }

/* Progress bar */
.prog-wrap { background:rgba(255,255,255,.07); border-radius:20px; height:10px; overflow:hidden; margin-bottom:3px; min-width:80px; }
.prog-fill { height:100%; border-radius:20px; transition:width .4s ease; min-width:2px; }
.prog-race { position:relative; padding-top:10px; }
.prog-bike { position:absolute; top:0; transform:translateX(-50%); font-size:17px; line-height:1; transition:left .5s ease; pointer-events:none; filter:drop-shadow(0 1px 2px rgba(0,0,0,.8)); z-index:2; }
.prog-fill.red   { background:linear-gradient(90deg,var(--red),#ff4444); box-shadow:0 0 6px rgba(0,115,207,.4); }
.prog-fill.gold  { background:linear-gradient(90deg,var(--gold2),var(--gold)); box-shadow:0 0 6px rgba(255,221,0,.5); }
.prog-fill.green { background:linear-gradient(90deg,#00aa44,var(--green)); box-shadow:0 0 6px rgba(0,200,80,.5); }
.prog-fill.silver{ background:linear-gradient(90deg,#888,#ccc); }
.prog-pct  { font-family:'Bebas Neue',sans-serif; font-size:22px; color:white; white-space:nowrap; }
.prog-pct.g { color:var(--gold); text-shadow:0 0 10px rgba(255,221,0,.4); }
.prog-pct.gr{ color:var(--green); text-shadow:0 0 10px rgba(0,200,80,.4); }
.units-txt { font-family:'Oswald',sans-serif; font-size:11px; color:rgba(255,255,255,.45); white-space:nowrap; }

/* Status chip */
.chip { display:inline-block; padding:3px 10px; border-radius:16px; font-family:'Oswald',sans-serif; font-size:9px; letter-spacing:2px; text-transform:uppercase; white-space:nowrap; }
.chip-win  { background:rgba(255,215,0,.15);  color:var(--gold);   border:1px solid rgba(255,215,0,.35); }
.chip-ok   { background:rgba(0,200,80,.12);   color:var(--green);  border:1px solid rgba(0,200,80,.3); }
.chip-act  { background:rgba(255,255,255,.06);color:rgba(255,255,255,.5); border:1px solid rgba(255,255,255,.1); }

/* Note footer */
.sec-note {
  padding:8px clamp(12px,3vw,50px) 0;
  font-family:'Roboto',sans-serif; font-size:11px; color:rgba(255,255,255,.22);
  letter-spacing:.5px; line-height:1.7; text-align:center;
}

/* Page divider */
.pdiv { height:24px; background:var(--dark); display:flex; align-items:center; justify-content:center; }
.pdiv span { font-family:'Oswald',sans-serif; font-size:10px; letter-spacing:4px; color:rgba(255,255,255,.18); }

@media (max-width:600px) {
  .prize-row .prize-card { flex:1 1 120px; }
  .stat-row .stat-badge   { flex:1 1 90px; }
}
@media print {
  .fab, .statusbar { display:none; }
  body { background:white; }
}
</style>
</head>
<body>

<!-- ── Botón flotante ─────────────────────────────────────────── -->
<button class="fab" onclick="doRefresh()" title="Actualizar datos">
  <span class="ic" id="ico">↻</span> ACTUALIZAR
  <span id="cd">· 30:00</span>
</button>

<!-- ── Status DB ─────────────────────────────────────────────── -->
<div class="statusbar <?= $dbOk ? 'ok' : 'err' ?>">
  <span class="dot <?= $dbOk ? 'ok' : 'err' ?>"></span>
  <?php if ($dbOk): ?>
    <span>✓ BD en vivo · <?= $genAt ?> · Auto-refresh 30 min · <?= $totalTiendas ?> tiendas cargadas</span>
  <?php else: ?>
    <span>⚠ Sin conexión BD<?= $dbError ? ' — '.htmlspecialchars(substr($dbError,0,110)) : '' ?></span>
  <?php endif; ?>
</div>

<!-- ════════════════════════════════════════════════════════════
     HERO — Cabecera promocional
════════════════════════════════════════════════════════════ -->
<div class="hero">
  <div class="hero-bg"></div>
  <div class="hero-stars"></div>
  <div class="corner c-tl"></div><div class="corner c-tr"></div>
  <div class="corner c-bl"></div><div class="corner c-br"></div>
  <div class="wc-badge">🇭🇳<span>SEPT<br>2026</span></div>

  <div class="hero-inner">
    <div class="brand-movesa">MOVESA</div>
    <div class="brand-mundial">🇭🇳 HONDURAS 🇭🇳</div>

    <div class="title-main">CAMPEONATO<br><span class="title-accent">PATRIO</span></div>
    <div class="emoji-row">🇭🇳 ⭐ 🏆 ⭐ 🇭🇳</div>
    <div class="subtitle">¡Celebremos la Independencia compitiendo!</div>
    <div class="divider"></div>

    <!-- Prize cards -->
    <div class="prize-row">
      <div class="prize-card">
        <div class="pc-num">6</div>
        <div class="pc-lbl">Taqueadas ganadoras</div>
        <div class="pc-sub">🌮 Premios totales</div>
      </div>
      <div class="prize-card">
        <div class="pc-num" style="color:var(--gold);">🌮</div>
        <div class="pc-lbl">Premio por tienda</div>
        <div class="pc-sub">Taqueada para todo el equipo</div>
      </div>
      <div class="prize-card">
        <div class="pc-num"><?= $totalTiendas ?></div>
        <div class="pc-lbl">Tiendas compitiendo</div>
        <div class="pc-sub">🏪 A nivel nacional</div>
      </div>
      <div class="prize-card">
        <div class="pc-num" style="color:var(--green);"><?= $diasRestantes ?></div>
        <div class="pc-lbl">Días restantes</div>
        <div class="pc-sub">📅 Septiembre 2026</div>
      </div>
    </div>

    <!-- Mechanic -->
    <div class="mech-box">
      <div class="mech-title">📋 Mecánica del Incentivo</div>
      <div class="mech-text">
        Las <b>primeras 6 tiendas</b> a nivel nacional en alcanzar el<br>
        <b style="font-size:1.2em;">mayor % de cumplimiento sobre su meta mensual de unidades</b><br>
        ganarán una <span class="r">🌮 TAQUEADA PARA TODO EL EQUIPO 🌮</span><br>
        Meta asignada por tienda · Período: <b>1 al 30 de Septiembre 2026</b><br>
        <span style="color:var(--gold);">La taqueada se paga la <b>primera semana de Octubre 2026</b></span><br>
        <span style="display:inline-block;margin-top:6px;color:white;">🎒 Además, el <b>Jefe de Tienda</b> de los <b style="color:#ffd200;">3 primeros lugares</b> gana un <b>Kit Escolar</b> (adicional a la taqueada del equipo)</span>
      </div>
    </div>

    <!-- National stats -->
    <div class="stat-row">
      <div class="stat-badge">
        <div class="stat-num"><?= $pctNac ?>%</div>
        <div class="stat-lbl">Avance nacional</div>
      </div>
      <div class="stat-badge">
        <div class="stat-num"><?= $totalUdsNac ?></div>
        <div class="stat-lbl">Unidades vendidas</div>
      </div>
      <div class="stat-badge">
        <div class="stat-num"><?= $totalMetaNac ?></div>
        <div class="stat-lbl">Meta total nacional</div>
      </div>
      <div class="stat-badge">
        <div class="stat-num" style="color:var(--green);"><?= $tiendas100 ?></div>
        <div class="stat-lbl">Tiendas ≥ 100%</div>
      </div>
    </div>
  </div>
</div><!-- /hero -->

<div class="pdiv"><span>— — — TABLA DE POSICIONES NACIONAL — — —</span></div>

<!-- ════════════════════════════════════════════════════════════
     SECCIÓN 1 — TIENDAS
════════════════════════════════════════════════════════════ -->
<div class="section" id="s-tiendas">
  <div class="sec-header">
    <div>
      <div class="sec-h-title">🇭🇳 TABLA DE POSICIONES · TIENDAS</div>
      <div class="sec-h-sub">Ranking nacional · % cumplimiento de meta mensual de unidades · Septiembre 2026</div>
    </div>
    <div class="sec-h-right">
      <div class="t1">MOVESA</div>
      <div class="t2">🇭🇳 PATRIO</div>
    </div>
  </div>

  <div class="sec-meta">
    <div class="sec-meta-item"><span class="sec-meta-dot" style="background:var(--gold);box-shadow:0 0 6px rgba(255,221,0,.6);"></span><span><strong>🏆 TOP 6 GANAN 🌮 TAQUEADA</strong></span></div>
    <div class="sec-meta-item"><span class="sec-meta-dot" style="background:var(--red);box-shadow:0 0 6px rgba(0,115,207,.6);"></span><span>Ordenado por % cumplimiento DESC</span></div>
    <div class="sec-meta-item"><span class="sec-meta-dot" style="background:var(--green);box-shadow:0 0 6px rgba(0,200,80,.6);"></span><span>Meta individualizada por tienda</span></div>
    <div class="sec-meta-item" style="margin-left:auto;"><span style="color:rgba(255,255,255,.4);">Metas: Taqueada Mundialista (Plan. <?= META_PLANILLA ?>) · Ventas: Septiembre <?= PLANILLA ?></span></div>
  </div>

  <?php if (!empty($tiendasSinMeta)): ?>
  <div style="margin:6px clamp(12px,3vw,50px) 0;background:rgba(255,170,0,.08);border:1px solid rgba(255,170,0,.35);border-radius:12px;padding:12px 16px;">
    <div style="font-family:'Oswald',sans-serif;font-size:12px;letter-spacing:2px;color:#ffb300;text-transform:uppercase;margin-bottom:6px;">⚠ Tiendas con ventas en Septiembre pero SIN meta (no rankean)</div>
    <div style="font-family:'Roboto',sans-serif;font-size:12px;color:rgba(255,255,255,.75);line-height:1.6;">
      <?php foreach ($tiendasSinMeta as $sucSM => $udsSM): ?>
        <span style="display:inline-block;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:8px;padding:2px 8px;margin:2px 4px 2px 0;"><strong><?= htmlspecialchars($sucSM) ?></strong> · <?= (int)$udsSM ?> uds</span>
      <?php endforeach; ?>
      <div style="margin-top:6px;font-size:11px;color:rgba(255,255,255,.45);">Cargar su meta en la planilla del SP para que entren al ranking.</div>
    </div>
  </div>
  <?php endif; ?>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th style="width:36px;">#</th>
          <th></th>
          <th class="th-l" style="min-width:160px;">Tienda</th>
          <th>Zona</th>
          <th style="min-width:220px;">% Cumplimiento</th>
          <th style="min-width:80px;" title="Ventas Hero — factor de desempate">🏍️ Hero</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($tiendas as $i => $t):
        $rank  = $i + 1;
        $isTop = $rank <= TOP_N_TIENDAS;
        $trCls = $rank===1 ? 'r1' : ($rank===2 ? 'r2' : ($rank===3 ? 'r3' : ($isTop ? 'winner' : (''))));
        $rnCls = $rank===1 ? 'g' : ($rank===2 ? 's' : ($rank===3 ? 'b' : ($isTop ? 'w' : (''))));
        $icon  = $rank===1 ? '🥇' : ($rank===2 ? '🥈' : ($rank===3 ? '🥉' : ($isTop ? '🏆' : (''))));
        $pctFillCls = $rank<=3 ? 'green' : ($isTop ? 'gold' : ('red'));
        $pctCls     = $rank<=3 ? 'gr' : ($isTop ? 'g' : (''));
        $pctBar = min(100, $t['pct']);
      ?>
        <tr class="<?= $trCls ?>">
          <td>
            <span class="rank-num <?= $rnCls ?>"><?= $rank ?></span>
            <?php if($icon): ?><span class="medal"><?= $icon ?></span><?php endif; ?>
          </td>
          <td style="width:32px; padding:0 4px;">
            <?php if ($rank <= 3): ?>
              <span style="font-size:15px;">🎒</span>
            <?php elseif ($isTop): ?>
              <span style="font-size:14px;">🌮</span>
            <?php endif; ?>
          </td>
          <td class="td-l">
            <div class="name-main">
              <?= htmlspecialchars($t['nombre']) ?>
              <?php if ($isTop): ?>
                <span class="winner-tag <?= $rank<=3?'green':'gold' ?>">GANANDO 🌮</span>
              <?php endif; ?>
              <?php if ($rank <= 3): ?>
                <span class="gift-jefe">🎒 Jefe: Kit Escolar</span>
              <?php endif; ?>
            </div>
            <div class="name-sub"><?= htmlspecialchars($t['suc']) ?> <?= $t['categoria'] ? '· Cat. '.$t['categoria'] : '' ?></div>
          </td>
          <td><?= $t['zona'] ? zona_badge($t['zona']) : '<span style="color:rgba(255,255,255,.2);font-size:10px;">—</span>' ?></td>
          <td style="min-width:180px; padding:10px 12px;">
            <div class="prog-race">
              <div class="prog-bike" style="left:<?= $pctBar ?>%;">🏍️</div>
              <div class="prog-wrap">
                <div class="prog-fill <?= $pctFillCls ?>" style="width:<?= $pctBar ?>%;"></div>
              </div>
            </div>
            <div class="prog-pct <?= $pctCls ?>"><?= number_format($t['pct'],1) ?>%</div>
          </td>
          <td style="text-align:center;">
            <?php if ($t['hero_units'] > 0): ?>
              <span style="font-family:'Bebas Neue',sans-serif;font-size:22px;color:<?= $rank<=3 ? '#00cc66' : ($isTop ? 'var(--gold)' : '#ff6666') ?>;">
                <?= $t['hero_units'] ?>
              </span>
            <?php else: ?>
              <span style="color:rgba(255,255,255,.2);font-size:12px;">—</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($rank === 1): ?>
              <span class="chip chip-win">🥇 Líder</span>
            <?php elseif ($isTop): ?>
              <span class="chip chip-ok">🏆 Top <?= TOP_N_TIENDAS ?></span>
            <?php elseif ($t['pct'] >= 100): ?>
              <span class="chip chip-ok">✓ Meta</span>
            <?php else: ?>
              <span class="chip chip-act">En curso</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="sec-note">
    <?= $totalTiendas ?> tiendas activas · Ordenadas por % cumplimiento de meta mensual de unidades ·
    Las <strong>primeras <?= TOP_N_TIENDAS ?> tiendas</strong> ganan una taqueada para el equipo (se paga la 1ª semana de Octubre 2026) ·
    Actualizado: <?= $genAt ?>
  </div>
</div><!-- /s-tiendas -->

<div class="pdiv"><span>— — — TABLA DE ASESORES — — —</span></div>

<!-- ════════════════════════════════════════════════════════════
     SECCIÓN 2 — ASESORES
════════════════════════════════════════════════════════════ -->
<div class="section" id="s-asesores" style="margin-bottom:40px;">
  <div class="sec-header">
    <div>
      <div class="sec-h-title">🇭🇳 TABLA DE POSICIONES · ASESORES</div>
      <div class="sec-h-sub">Ranking nacional · % cumplimiento meta mensual · Septiembre 2026</div>
    </div>
    <div class="sec-h-right">
      <div class="t1">MOVESA</div>
      <div class="t2">🇭🇳 PATRIO</div>
    </div>
  </div>

  <div class="sec-meta">
    <div class="sec-meta-item"><span class="sec-meta-dot" style="background:var(--gold);"></span><strong><?= count($asesores) ?> asesores a nivel nacional</strong></div>
    <div class="sec-meta-item"><span class="sec-meta-dot" style="background:var(--green);"></span><span>Ranking por <strong>% de cumplimiento en unidades de crédito</strong></span></div>
    <div class="sec-meta-item"><span class="sec-meta-dot" style="background:var(--blue);"></span><span>Ordenado por % de cumplimiento DESC</span></div>
  </div>

  <!-- Premio asesores — Kit Escolar (Top 3) -->
  <div style="display:flex;gap:clamp(8px,1.2vw,14px);flex-wrap:wrap;padding:14px clamp(12px,3vw,50px) 4px;align-items:stretch;">

    <div style="flex:2;min-width:260px;background:linear-gradient(135deg,rgba(0,115,207,.22),rgba(255,215,0,.10));border:1px solid rgba(255,215,0,.45);border-radius:14px;padding:18px 22px;position:relative;overflow:hidden;">
      <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#0073CF,#ffd700,#0073CF);"></div>
      <div style="font-family:'Bebas Neue',sans-serif;font-size:13px;letter-spacing:5px;color:#ffd700;margin-bottom:6px;">🥇 TOP 3 LUGARES</div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <div style="font-size:clamp(34px,5vw,52px);line-height:1;">🎒</div>
        <div>
          <div style="font-family:'Bebas Neue',sans-serif;font-size:clamp(26px,3.5vw,40px);color:white;letter-spacing:1px;line-height:1;">KIT ESCOLAR</div>
          <div style="font-family:'Oswald',sans-serif;font-size:clamp(12px,1.5vw,15px);color:#ffd700;letter-spacing:1px;margin-top:4px;">Uno para cada uno de los 3 primeros</div>
        </div>
      </div>
      <div style="font-family:'Oswald',sans-serif;font-size:12px;color:rgba(255,255,255,.75);margin-top:8px;letter-spacing:1px;">Para los <strong style="color:#ffd700;">primeros 3 asesores</strong> del ranking nacional 🇭🇳</div>
    </div>

    <div style="flex:1;min-width:150px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:14px;padding:16px 18px;position:relative;overflow:hidden;">
      <div style="position:absolute;top:0;left:0;right:0;height:3px;background:rgba(255,255,255,.15);"></div>
      <div style="font-family:'Bebas Neue',sans-serif;font-size:12px;letter-spacing:4px;color:rgba(255,255,255,.45);margin-bottom:6px;">Ranking por</div>
      <div style="font-family:'Oswald',sans-serif;font-size:clamp(12px,1.5vw,16px);color:rgba(255,255,255,.75);line-height:1.5;margin-top:4px;">
        <strong style="color:white;">Cumplimiento de<br>unidades de crédito</strong>
      </div>
    </div>

  </div>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th style="width:36px;">#</th>
          <th></th>
          <th class="th-l" style="min-width:160px;">Asesor</th>
          <th class="th-l" style="min-width:120px;">Tienda</th>
          <th>Zona</th>
          <th style="min-width:190px;">% Cumpl. Unidades Crédito</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($asesores as $i => $a):
        $rank  = $i + 1;
        $isTop = $rank <= TOP_N_ASESORES;
        $trCls = $rank===1 ? 'r1' : ($rank===2 ? 'r2' : ($rank===3 ? 'r3' : ($isTop ? 'winner' : (''))));
        $rnCls = $rank===1 ? 'g' : ($rank===2 ? 's' : ($rank===3 ? 'b' : ($isTop ? 'w' : (''))));
        $icon       = $rank===1 ? '🥇' : ($rank===2 ? '🥈' : ($rank===3 ? '🥉' : ($isTop ? '🏅' : (''))));
        $rankIcon   = $rank<=3 ? '🇭🇳' : '';
        $pctFillCls = $rank<=3 ? 'green' : ($isTop ? 'gold' : ('red'));
        $pctCls     = $rank<=3 ? 'gr' : ($isTop ? 'g' : (''));
        $pctBar = min(100, $a['pct']);
        $noMeta = ($a['meta_credito'] <= 0);
      ?>
        <tr class="<?= $trCls ?>">
          <td>
            <span class="rank-num <?= $rnCls ?>"><?= $rank ?></span>
            <?php if($icon): ?><span class="medal"><?= $icon ?></span><?php endif; ?>
          </td>
          <td style="width:32px; padding:0 4px;"></td>
          <td class="td-l">
            <div class="name-main">
              <span style="font-size:15px;margin-right:5px;vertical-align:middle;"><?= $rankIcon ?></span><?= htmlspecialchars($a['nombre']) ?>
            </div>
            <div class="name-sub"><?= htmlspecialchars($a['cod']) ?></div>
          </td>
          <td class="td-l">
            <div class="name-main" style="font-size:13px;"><?= htmlspecialchars($a['tienda']) ?></div>
            <div class="name-sub"><?= htmlspecialchars($a['suc_alias'] ?? $a['suc_code']) ?></div>
          </td>
          <td><?= $a['zona'] ? zona_badge($a['zona']) : '<span style="color:rgba(255,255,255,.2);font-size:10px;">—</span>' ?></td>
          <td style="min-width:190px; padding:10px 12px;">
            <?php if ($noMeta): ?>
              <div style="font-family:'Oswald',sans-serif;font-size:11px;color:rgba(255,255,255,.3);">Sin meta asignada</div>
            <?php else: ?>
              <div class="prog-race">
                <div class="prog-bike" style="left:<?= $pctBar ?>%;">🏍️</div>
                <div class="prog-wrap">
                  <div class="prog-fill <?= $pctFillCls ?>" style="width:<?= $pctBar ?>%;"></div>
                </div>
              </div>
              <div class="prog-pct <?= $pctCls ?>"><?= number_format($a['pct'],1) ?>%</div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($rank === 1): ?>
              <span class="chip chip-win">⭐ Mejor</span>
            <?php elseif ($isTop): ?>
              <span class="chip chip-ok">Top <?= TOP_N_ASESORES ?></span>
            <?php elseif ($a['pct'] >= 100): ?>
              <span class="chip chip-ok">✓ Meta</span>
            <?php else: ?>
              <span class="chip chip-act">En curso</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($asesores)): ?>
        <tr><td colspan="8" style="text-align:center;padding:40px;color:rgba(255,255,255,.3);font-family:'Oswald',sans-serif;letter-spacing:3px;">SIN DATOS DE ASESORES PARA SEPTIEMBRE 2026</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="sec-note">
    Cumplimiento por UNIDADES DE CRÉDITO · Septiembre 2026 ·
    Premio: primeros 3 lugares → Kit Escolar · Actualizado: <?= $genAt ?>
  </div>
</div><!-- /s-asesores -->

<script>
// ── Countdown + refresh ──────────────────────────────────────────────────────
let rem = 1800;
function pad(n){ return String(n).padStart(2,'0'); }
function tick(){
  rem--;
  if(rem<=0){ doRefresh(); return; }
  const el=document.getElementById('cd');
  if(el) el.textContent='· '+pad(Math.floor(rem/60))+':'+pad(rem%60);
}
function doRefresh(){
  const b=document.querySelector('.fab');
  if(b) b.classList.add('spin');
  setTimeout(()=>location.reload(),300);
}
setInterval(tick,1000);

// ── Scroll suave a sección al cargar ────────────────────────────────────────
// (sin saltar — el usuario puede hacer scroll libremente)
</script>
</body>
</html>
