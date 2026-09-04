<?php
namespace app\Controllers;

use app\Core\Controller;
use app\Models\SalesRepository;

class DashboardController extends Controller {
    private $salesRepo;

    public function __construct() {
        $this->salesRepo = new SalesRepository();
    }

    public function index() {
        $this->view('dashboard/index', [
            'title' => 'Dashboard Comercial CD'
        ]);
    }

    public function zonas() {
        $this->view('dashboard/zonas', [
            'title' => 'Rendimiento por Zonas'
        ]);
    }

    public function tiendas() {
        $this->view('dashboard/tiendas', [
            'title' => 'Desempeño de Tiendas'
        ]);
    }

    public function asesores() {
        $this->view('dashboard/asesores', [
            'title' => 'Ranking de Asesores'
        ]);
    }

    public function incentivos() {
        $this->view('dashboard/incentivos', [
            'title' => 'Incentivos Semanales'
        ]);
    }

    public function mundial_movesa() {
        $this->view('dashboard/mundial_movesa', [
            'title' => '⚽ Mundial Movesa — Taqueada Mundialista 2026'
        ]);
    }

    public function api_filters() {
        // Suppress PHP notices/warnings so they don't corrupt JSON output
        error_reporting(0);
        ini_set('display_errors', 0);
        $this->jsonResponse($this->salesRepo->getFilterOptions());
    }

    public function api_data() {
        // Suppress PHP notices/warnings so they don't corrupt JSON output
        error_reporting(0);
        ini_set('display_errors', 0);

        $db = \app\Core\Database::getInstance();
        $usingMock = ($db->getConnection() === null);
        $dbError   = $db->getLastError();

        $startDate  = $_GET['start']     ?? date('Y-m-01');
        $endDate    = $_GET['end']       ?? date('Y-m-d');
        $tipoVenta  = $_GET['tipoVenta'] ?? 'TODOS';   // TODOS | CONTADO | CREDITO
        $brand      = $_GET['brand']     ?? 'TODAS';
        $zone       = $_GET['zone']      ?? 'TODAS';
        $model      = $_GET['model']     ?? 'TODOS';
        $region     = $_GET['region']    ?? 'TODAS';

        // Fechas del año anterior
        $prevStartDate = date('Y-m-d', strtotime('-1 year', strtotime($startDate)));
        $prevEndDate = date('Y-m-d', strtotime('-1 year', strtotime($endDate)));

        $ventas     = $this->salesRepo->getSalesData($startDate, $endDate, $brand, $zone, $model, $region, $tipoVenta);
        $ventasPrev = $this->salesRepo->getSalesData($prevStartDate, $prevEndDate, $brand, $zone, $model, $region, $tipoVenta);
        $goalsRaw   = $this->salesRepo->getZonasGoals($startDate, $brand, $zone, $model);
        $hist3m     = $this->salesRepo->getLast3MonthsSalesBySeller($endDate);

        // Las metas del SP son por tienda (una fila por SUC_CODE).
        // Solo se invalidan cuando hay filtro de Marca o Modelo (el SP es global, no por marca).
        // Zona y Región NO invalidan metas: cada tienda tiene su propia meta independiente.
        $isFiltered = ($brand !== 'TODAS' || $model !== 'TODOS');

        // Construir mapa rápido SUC_CODE → metas para reutilizarlo después del loop de ventas.
        $goalsMap = [];
        // Códigos no-tienda (administrativos / bodegas) que NO deben entrar a las métricas.
        $excluirNoTienda = ['ADMON', 'SUC00', 'CORPORATIVO', 'CEDIS'];
        foreach ($goalsRaw as $g) {
            $s = trim($g['SUC_CODE'] ?? '');
            if (!$s) continue;
            $sU = strtoupper($s);
            if (in_array($sU, $excluirNoTienda, true) || strpos($sU, 'DCR') === 0) continue;
            $goalsMap[$s] = [
                'zona'          => $g['SUC_ZONA']        ?? '',
                'nombre'        => $g['SUC_DESCRIPCION'] ?? $s,
                'meta_credito'  => (float)($g['META_CREDITO']  ?? 0),
                'meta_contado'  => (float)($g['META_CONTADO']  ?? 0),
                'meta_unidades' => (int)  ($g['META_UNIDADES'] ?? 0),
            ];
        }

        $kpi = [
            'unidades' => 0,
            'venta_total_usd' => 0,
            'venta_contado_usd' => 0,
            'venta_credito_usd' => 0,
            'hero_usd' => 0,
            'unidades_prev' => 0,
            'venta_total_usd_prev' => 0,
            'hero_usd_prev' => 0
        ];

        $chartPorMarca = [];
        $chartPorSegmento = [];
        $chartPorRegion = [];
        $chartPorZona = [];
        $chartPorZonaPrev = [];
        $evolucionDiaria = [];
        $evolucionDiariaPrev = [];
        $tiendasData = [];
        $asesoresData = [];

        // 1. Pre-cargar zonas y tiendas desde el mapa de metas para que aparezcan aunque
        //    no hayan tenido ventas en el período.
        //    - Filtro de zona: omitir tiendas fuera de la zona seleccionada.
        //    - Filtro de región: NO pre-cargamos (el SP no tiene campo de región; las tiendas
        //      solo aparecerán si tienen ventas reales). Las metas se aplican en paso posterior.
        if ($region === 'TODAS') {
            foreach ($goalsMap as $sucCode => $goal) {
                $z = $goal['zona'];
                if ($zone !== 'TODAS' && $z !== $zone) continue;

                if ($z && !isset($chartPorZona[$z])) {
                    $chartPorZona[$z] = [
                        'usd' => 0, 'unidades' => 0, 'contado' => 0, 'credito' => 0,
                        'meta_credito' => 0, 'meta_contado' => 0, 'meta_unidades' => 0
                    ];
                }
                if (!isset($tiendasData[$sucCode])) {
                    $tiendasData[$sucCode] = [
                        'nombre' => $goal['nombre'], 'zona' => $z,
                        'ventas' => 0, 'unidades' => 0, 'contado' => 0, 'credito' => 0,
                        'meta_credito' => 0, 'meta_contado' => 0, 'meta_unidades' => 0
                    ];
                }
            }
        }

        // Rellenar todos los días del rango para que no haya huecos en la gráfica
        $currentDate = strtotime($startDate);
        $endDateUnix = strtotime($endDate);
        while ($currentDate <= $endDateUnix) {
            $mesDia = date('m-d', $currentDate);
            $isSunday = date('w', $currentDate) == 0;
            $evolucionDiaria[$mesDia] = ['usd' => 0, 'unidades' => 0, 'is_sunday' => $isSunday];
            $evolucionDiariaPrev[$mesDia] = ['usd' => 0, 'unidades' => 0];
            $currentDate = strtotime('+1 day', $currentDate);
        }

        foreach ($ventas as $v) {
            $cant = (int)$v['CANTIDAD'];
            $contado = (float)$v['TOTAL_CONTADO_USD'];
            $credito = (float)$v['TOTAL_CREDITO_USD'];
            $total = $contado + $credito;

            $sucCode = $v['ALMACEN_VENTA'];

            // Zona: usar el SP (goalsMap) como fuente autoritativa.
            // OWHS puede tener U_ZONA incorrecto para algunas tiendas (ej: SPS asignadas a CSO1).
            $zona = trim($sucCode ?? '') && isset($goalsMap[trim($sucCode)])
                ? ($goalsMap[trim($sucCode)]['zona'] ?: $v['U_ZONA'])
                : $v['U_ZONA'];

            // Filtro de zona aplicado en PHP usando la zona autoritativa (goalsMap/SP).
            // El SQL ya no filtra por U_ZONA de OWHS porque esa fuente puede estar desactualizada.
            // Se aplica ANTES de acumular KPIs para que los totales reflejen solo la zona filtrada.
            if ($zone !== 'TODAS' && $zona !== $zone) continue;

            $kpi['unidades'] += $cant;
            $kpi['venta_contado_usd'] += $contado;
            $kpi['venta_credito_usd'] += $credito;
            $kpi['venta_total_usd'] += $total;

            if (strtoupper($v['MARCA']) === 'HERO') {
                $kpi['hero_usd'] += $total;
            }

            $marca = $v['MARCA'];
            if (!isset($chartPorMarca[$marca])) $chartPorMarca[$marca] = ['usd' => 0, 'unidades' => 0];
            $chartPorMarca[$marca]['usd'] += $total;
            $chartPorMarca[$marca]['unidades'] += $cant;

            $segmento = $v['SEGMENTO'];
            if (!isset($chartPorSegmento[$segmento])) $chartPorSegmento[$segmento] = ['usd' => 0, 'unidades' => 0];
            $chartPorSegmento[$segmento]['usd'] += $total;
            $chartPorSegmento[$segmento]['unidades'] += $cant;

            $region_v = trim($v['REGION'] ?? '');
            if ($region_v) {
                if (!isset($chartPorRegion[$region_v])) $chartPorRegion[$region_v] = ['usd' => 0, 'unidades' => 0];
                $chartPorRegion[$region_v]['usd']      += $total;
                $chartPorRegion[$region_v]['unidades'] += $cant;
            }

            if ($zona) {
                if (!isset($chartPorZona[$zona])) {
                    $chartPorZona[$zona] = ['usd' => 0, 'unidades' => 0, 'contado' => 0, 'credito' => 0, 'meta_credito' => 0, 'meta_contado' => 0, 'meta_unidades' => 0];
                }
                $chartPorZona[$zona]['usd'] += $total;
                $chartPorZona[$zona]['contado'] += $contado;
                $chartPorZona[$zona]['credito'] += $credito;
                $chartPorZona[$zona]['unidades'] += $cant;
            }

            $fecha = $v['FECHA'];
            $mesDia = date('m-d', strtotime($fecha));
            if (isset($evolucionDiaria[$mesDia])) {
                $evolucionDiaria[$mesDia]['usd'] += $total;
                $evolucionDiaria[$mesDia]['unidades'] += $cant;
            }

            $tiendaNombre = $v['NOMBRE_ALMACEN_VENTA'];
            if ($sucCode) {
                if (!isset($tiendasData[$sucCode])) {
                    $tiendasData[$sucCode] = [
                        'nombre' => $tiendaNombre,
                        'zona' => $zona, 
                        'ventas' => 0, 
                        'unidades' => 0,
                        'contado' => 0,
                        'credito' => 0,
                        'meta_credito' => 0,
                        'meta_contado' => 0,
                        'meta_unidades' => 0
                    ];
                }
                $tiendasData[$sucCode]['ventas'] += $total;
                $tiendasData[$sucCode]['contado'] += $contado;
                $tiendasData[$sucCode]['credito'] += $credito;
                $tiendasData[$sucCode]['unidades'] += $cant;
            }

            $asesor = $v['VENDEDOR'] ?? 'Desconocido';
            $nombreVendedor = $v['NOMBRE_VENDEDOR'] ?? $asesor;
            if (!isset($asesoresData[$asesor])) {
                $asesoresData[$asesor] = [
                    'nombre'   => $nombreVendedor,
                    'codigo'   => $asesor,
                    'suc_code' => $sucCode,
                    'tienda'   => $tiendaNombre,
                    'zona'     => $zona,
                    'ventas'   => 0,
                    'unidades' => 0
                ];
            }
            $asesoresData[$asesor]['ventas']   += $total;
            $asesoresData[$asesor]['unidades'] += $cant;
        }

        // Agregar datos del año anterior
        foreach ($ventasPrev as $v) {
            $cant = (int)$v['CANTIDAD'];
            $total = (float)$v['TOTAL_CONTADO_USD'] + (float)$v['TOTAL_CREDITO_USD'];

            // Resolver zona del año anterior usando goalsMap como fuente autoritativa,
            // igual que el año actual. El filtro de zona se aplica ANTES de acumular
            // cualquier KPI para que los comparativos sean consistentes.
            $sucCodePrev = $v['ALMACEN_VENTA'] ?? '';
            $zonaPrev = trim($sucCodePrev) && isset($goalsMap[trim($sucCodePrev)])
                ? ($goalsMap[trim($sucCodePrev)]['zona'] ?: $v['U_ZONA'])
                : $v['U_ZONA'];

            if ($zone !== 'TODAS' && $zonaPrev !== $zone) continue;

            $kpi['unidades_prev'] += $cant;
            $kpi['venta_total_usd_prev'] += $total;

            if (strtoupper($v['MARCA']) === 'HERO') {
                $kpi['hero_usd_prev'] += $total;
            }

            // Map previous year date to current year date to align on the same chart axis (e.g. 2025-04-05 -> 04-05)
            $mesDia = date('m-d', strtotime($v['FECHA']));
            if (isset($evolucionDiariaPrev[$mesDia])) {
                $evolucionDiariaPrev[$mesDia]['usd'] += $total;
                $evolucionDiariaPrev[$mesDia]['unidades'] += $cant;
            }

            if ($zonaPrev) {
                if (!isset($chartPorZonaPrev[$zonaPrev])) $chartPorZonaPrev[$zonaPrev] = ['usd' => 0, 'unidades' => 0];
                $chartPorZonaPrev[$zonaPrev]['usd'] += $total;
                $chartPorZonaPrev[$zonaPrev]['unidades'] += $cant;
            }
        }

        // 2. Recalcular totales de ventas en $chartPorZona sumando desde $tiendasData.
        //    Esto corrige discrepancias cuando U_ZONA es NULL en alguna fila del JOIN con OWHS:
        //    la tienda sí recibe la venta (via SUC_CODE), pero la zona la perdería si dependemos
        //    de $v['U_ZONA']. Al sumar desde $tiendasData usamos la zona ya conocida de la tienda.
        foreach ($chartPorZona as $z => &$zData) {
            $zData['usd'] = $zData['contado'] = $zData['credito'] = $zData['unidades'] = 0;
        }
        unset($zData);
        foreach ($tiendasData as $tienda) {
            $z = $tienda['zona'] ?? '';
            if (!$z) continue;
            if (!isset($chartPorZona[$z])) {
                $chartPorZona[$z] = ['usd' => 0, 'unidades' => 0, 'contado' => 0, 'credito' => 0,
                                     'meta_credito' => 0, 'meta_contado' => 0, 'meta_unidades' => 0];
            }
            $chartPorZona[$z]['usd']      += $tienda['ventas'];
            $chartPorZona[$z]['contado']  += $tienda['contado'];
            $chartPorZona[$z]['credito']  += $tienda['credito'];
            $chartPorZona[$z]['unidades'] += $tienda['unidades'];
        }

        // 3. Aplicar metas desde $goalsMap a TODAS las tiendas que existan en $tiendasData.
        //    Se hace aquí (después del loop de ventas) para que las tiendas que solo aparecieron
        //    por ventas reales (p.ej. cuando hay filtro de región) también reciban sus metas.
        //    Si $isFiltered es true (filtro de marca/modelo activo) las metas quedan en 0.
        if (!$isFiltered) {
            foreach ($tiendasData as $sucCode => &$tienda) {
                $sk = trim($sucCode);
                if (!isset($goalsMap[$sk])) continue;
                $g = $goalsMap[$sk];
                $tienda['meta_credito']  = $g['meta_credito'];
                $tienda['meta_contado']  = $g['meta_contado'];
                $tienda['meta_unidades'] = $g['meta_unidades'];

                // Acumular metas en chartPorZona
                $z = $tienda['zona'];
                if ($z && isset($chartPorZona[$z])) {
                    $chartPorZona[$z]['meta_credito']  += $g['meta_credito'];
                    $chartPorZona[$z]['meta_contado']  += $g['meta_contado'];
                    $chartPorZona[$z]['meta_unidades'] += $g['meta_unidades'];
                }
            }
            unset($tienda);
        }

        // Normalizar evolucion diaria
        $evoLine = [];
        foreach ($evolucionDiaria as $f => $val) {
            $evoLine[$f] = $val;
        }
        
        ksort($evoLine);
        ksort($evolucionDiariaPrev);
        
        // Ordenar zonas alfabéticamente
        ksort($chartPorZona);
        ksort($chartPorZonaPrev);

        $kpi['ticket_promedio'] = $kpi['unidades'] > 0 ? $kpi['venta_total_usd'] / $kpi['unidades'] : 0;
        $kpi['porcentaje_hero'] = $kpi['venta_total_usd'] > 0 ? ($kpi['hero_usd'] / $kpi['venta_total_usd']) * 100 : 0;

        // Calcular crecimientos YoY
        $ticket_prev = $kpi['unidades_prev'] > 0 ? $kpi['venta_total_usd_prev'] / $kpi['unidades_prev'] : 0;
        $porcentaje_hero_prev = $kpi['venta_total_usd_prev'] > 0 ? ($kpi['hero_usd_prev'] / $kpi['venta_total_usd_prev']) * 100 : 0;

        $kpi['ticket_prev'] = $ticket_prev;
        $kpi['porcentaje_hero_prev'] = $porcentaje_hero_prev;

        $kpi['yoy_usd'] = $kpi['venta_total_usd_prev'] > 0 ? (($kpi['venta_total_usd'] - $kpi['venta_total_usd_prev']) / $kpi['venta_total_usd_prev']) * 100 : 0;
        $kpi['yoy_unidades'] = $kpi['unidades_prev'] > 0 ? (($kpi['unidades'] - $kpi['unidades_prev']) / $kpi['unidades_prev']) * 100 : 0;
        $kpi['yoy_ticket'] = $ticket_prev > 0 ? (($kpi['ticket_promedio'] - $ticket_prev) / $ticket_prev) * 100 : 0;
        $kpi['yoy_hero_pp'] = $kpi['porcentaje_hero'] - $porcentaje_hero_prev;

        $today = date('Y-m-d');
        $startCalc = max($today, $startDate);
        $diasRestantes = 0;
        $current = strtotime($startCalc);
        $end = strtotime($endDate);
        while ($current <= $end) {
            if (date('w', $current) != 0) {
                $diasRestantes++;
            }
            $current = strtotime('+1 day', $current);
        }

        // --- Build 3-month performance index per seller per store ---
        // hist3mBySuc[sucCode][vendedor] = unidades_3m
        $hist3mBySuc = [];
        foreach ($hist3m as $h) {
            $suc = $h['ALMACEN_VENTA'];
            $vnd = $h['VENDEDOR'];
            if (!isset($hist3mBySuc[$suc])) $hist3mBySuc[$suc] = [];
            $hist3mBySuc[$suc][$vnd] = (int)$h['UNIDADES_3M'];
        }

        // For each store, compute total 3m units and proportion per seller
        // Then assign: req_diario_asesor = store_faltante * (seller_share / total_store_3m) / diasRestantes
        foreach ($asesoresData as $cod => &$a) {
            $suc      = $a['suc_code'];
            $tiendaD  = $tiendasData[$suc] ?? null;
            $metaUnid = $tiendaD ? ($tiendaD['meta_unidades'] ?? 0) : 0;
            $vendidas = $tiendaD ? ($tiendaD['unidades']     ?? 0) : 0;
            $faltante = max(0, $metaUnid - $vendidas);

            $sucHist   = $hist3mBySuc[$suc] ?? [];
            $totalSuc3m = array_sum($sucHist);
            $seller3m   = $sucHist[$cod] ?? 0;

            // Proportion: if no 3m history, split equally among sellers of that store
            if ($totalSuc3m > 0) {
                $proporcion = $seller3m / $totalSuc3m;
            } else {
                // Count sellers in that store for equal split
                $sellersInStore = count(array_filter($asesoresData, function($x) use ($suc) { return $x['suc_code'] === $suc; }));
                $proporcion = $sellersInStore > 0 ? 1 / $sellersInStore : 0;
            }

            $a['unidades_3m']  = $seller3m;
            $a['proporcion']   = round($proporcion * 100, 1); // % de la carga de la tienda
            $a['faltante_asignado'] = round($faltante * $proporcion, 1);
            $a['req_diario']   = ($diasRestantes > 0 && $faltante > 0)
                ? round(($faltante * $proporcion) / $diasRestantes, 1)
                : 0;
        }
        unset($a);

        $this->jsonResponse([
            'db_status'     => $usingMock ? 'mock' : 'live',
            'db_error'      => $usingMock ? $dbError : null,
            'diasRestantes' => $diasRestantes,
            'kpis' => $kpi,
            'charts' => [
                'marcas'   => $chartPorMarca,
                'segmentos'=> $chartPorSegmento,
                'regiones' => $chartPorRegion,
                'zonas'    => $chartPorZona,
                'zonas_prev' => $chartPorZonaPrev,
                'evolucion' => $evoLine,
                'evolucion_prev' => $evolucionDiariaPrev
            ],
            'tiendas' => $tiendasData,
            'asesores' => $asesoresData
        ]);
    }
}
