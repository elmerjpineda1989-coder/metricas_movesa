<?php
/* ============================================================================
 *  guerreros_nol_calc.php — Config + cálculo compartido de GUERREROS NOL
 *  Lo usan guerreros_nol_datos.php (portal) y guerreros_nol_excel.php (export).
 *  No emite salida; solo define funciones.
 * ========================================================================== */

function gn_config() {
    return [
        'ini'         => '2026-09-03',   // histórico desde el 3 de Septiembre 2026
        'fin'         => '2026-09-19',
        'meta_asesor' => 2,
        'premio'      => 500,
        'tiendas'     => [
            'RSPS01' => ['nombre' => 'Principal 3ra Ave', 'meta' => 3],
            'SUC01'  => ['nombre' => 'Acacias',           'meta' => 3],
            'SUC26'  => ['nombre' => 'Villanueva',        'meta' => 2],
            'SUC13'  => ['nombre' => 'Choloma',           'meta' => 2],
        ],
    ];
}

/* Asesores ACTIVOS de las 4 tiendas (aparecen aunque vayan en 0) */
function gn_asesores_activos($pdo, $sucs) {
    $inList = "'" . implode("','", $sucs) . "'";
    $st = $pdo->query("
        SELECT A.[USER] AS cod, ISNULL(A.NOMBRE, A.[USER]) AS nombre, A.SUC_CODE AS suc
        FROM MOVESA..PT_VW_USUARIOS AS A
        WHERE A.ROL = 'VENDEDOR' AND A.ESTADO = 1 AND A.SUC_CODE IN ($inList)
    ");
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[trim($r['cod'])] = ['nombre' => trim($r['nombre']), 'suc' => trim($r['suc'])];
    }
    return $out;
}

/* Ventas agrupadas por DÍA en un rango: asesores y tiendas */
function gn_ventas_por_dia($pdo, $ini, $fin, $sucs) {
    $inList = "'" . implode("','", $sucs) . "'";
    $aseDia = []; $tieDia = [];

    $st = $pdo->prepare("
        SELECT CONVERT(VARCHAR(10), V.DOCDATE, 120) AS d,
               V.VENDEDOR  AS cod,
               V.SUC_CODE  AS suc,
               SUM(CONVERT(INT, V.QUANTITY)) AS uds,
               SUM(ISNULL(V.TOTAL_CONTADO_USD,0) + ISNULL(V.TOTAL_CREDITO_USD,0)) AS ingresos
        FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
        WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
          AND V.SUC_CODE IN ($inList)
          AND V.CANAL IN ('CD','TELEVENTAS')
          AND V.VENDEDOR IS NOT NULL AND LTRIM(RTRIM(V.VENDEDOR)) <> ''
        GROUP BY CONVERT(VARCHAR(10), V.DOCDATE, 120), V.VENDEDOR, V.SUC_CODE
    ");
    $st->execute([':ini' => $ini, ':fin' => $fin]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $aseDia[$r['d']][] = [
            'cod'      => trim($r['cod']),
            'suc'      => trim($r['suc']),
            'uds'      => (int)$r['uds'],
            'ingresos' => (float)$r['ingresos'],
        ];
    }

    $st2 = $pdo->prepare("
        SELECT CONVERT(VARCHAR(10), V.DOCDATE, 120) AS d,
               V.SUC_CODE AS suc,
               SUM(CONVERT(INT, V.QUANTITY)) AS uds,
               SUM(ISNULL(V.TOTAL_CONTADO_USD,0) + ISNULL(V.TOTAL_CREDITO_USD,0)) AS ingresos
        FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
        WHERE V.DOCDATE BETWEEN CONVERT(DATE,:ini,120) AND CONVERT(DATE,:fin,120)
          AND V.SUC_CODE IN ($inList)
          AND V.CANAL IN ('CD','TELEVENTAS')
        GROUP BY CONVERT(VARCHAR(10), V.DOCDATE, 120), V.SUC_CODE
    ");
    $st2->execute([':ini' => $ini, ':fin' => $fin]);
    foreach ($st2->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $tieDia[$r['d']][trim($r['suc'])] = ['uds' => (int)$r['uds'], 'ingresos' => (float)$r['ingresos']];
    }

    return ['aseDia' => $aseDia, 'tieDia' => $tieDia];
}

/* Ganador de un día: asesor (min meta_asesor) y jefe (mejor % sobre su meta) */
function gn_win_dia($aseRows, $tieSuc, $tiendas, $metaAsesor) {
    $win = ['ase' => null, 'jefe' => null];

    $cand = array_values(array_filter($aseRows, function($r) use ($metaAsesor){ return $r['uds'] >= $metaAsesor; }));
    usort($cand, function($a,$b){
        if ($b['uds'] != $a['uds']) return $b['uds'] <=> $a['uds'];
        return $b['ingresos'] <=> $a['ingresos'];
    });
    if (!empty($cand)) $win['ase'] = $cand[0]['cod'];

    $jrows = [];
    foreach ($tiendas as $suc => $info) {
        $v = $tieSuc[$suc] ?? ['uds' => 0, 'ingresos' => 0];
        if ($v['uds'] >= $info['meta']) {
            $jrows[] = ['suc' => $suc, 'pct' => $v['uds'] / $info['meta'], 'uds' => $v['uds'], 'ingresos' => $v['ingresos']];
        }
    }
    usort($jrows, function($a,$b){
        if ($b['pct'] != $a['pct']) return $b['pct'] <=> $a['pct'];
        if ($b['uds'] != $a['uds']) return $b['uds'] <=> $a['uds'];
        return $b['ingresos'] <=> $a['ingresos'];
    });
    if (!empty($jrows)) $win['jefe'] = $jrows[0]['suc'];

    return $win;
}

/* Acumulado de premios por colaborador y por semana ISO en el rango [ini, fin] */
function gn_acumulado($pdo, $ini, $fin, $cfg) {
    $sucs = array_keys($cfg['tiendas']);
    $vp   = gn_ventas_por_dia($pdo, $ini, $fin, $sucs);
    $aseDia = $vp['aseDia']; $tieDia = $vp['tieDia'];

    $acAse = []; $acJefe = []; $semAse = []; $semJefe = []; $semanas = [];

    $d = $ini;
    while ($d <= $fin) {
        $ts = strtotime($d);
        $wk = date('o', $ts) . '-W' . str_pad(date('W', $ts), 2, '0', STR_PAD_LEFT);
        if (!isset($semanas[$wk])) $semanas[$wk] = ['ini' => $d, 'fin' => $d];
        else $semanas[$wk]['fin'] = $d;

        $win = gn_win_dia($aseDia[$d] ?? [], $tieDia[$d] ?? [], $cfg['tiendas'], $cfg['meta_asesor']);
        if ($win['ase']) {
            $acAse[$win['ase']] = ($acAse[$win['ase']] ?? 0) + $cfg['premio'];
            $semAse[$win['ase']][$wk] = ($semAse[$win['ase']][$wk] ?? 0) + $cfg['premio'];
        }
        if ($win['jefe']) {
            $acJefe[$win['jefe']] = ($acJefe[$win['jefe']] ?? 0) + $cfg['premio'];
            $semJefe[$win['jefe']][$wk] = ($semJefe[$win['jefe']][$wk] ?? 0) + $cfg['premio'];
        }
        $d = date('Y-m-d', strtotime($d . ' +1 day'));
    }

    return compact('acAse', 'acJefe', 'semAse', 'semJefe', 'semanas');
}

/* Etiqueta corta de semana: "3–6 Sep" / "31 Ago–6 Sep" */
function gn_sem_label($ini, $fin) {
    $m = ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    $di = (int)date('j', strtotime($ini)); $df = (int)date('j', strtotime($fin));
    $mi = $m[(int)date('n', strtotime($ini))]; $mf = $m[(int)date('n', strtotime($fin))];
    return ($mi === $mf) ? "$di–$df $mf" : "$di $mi–$df $mf";
}
