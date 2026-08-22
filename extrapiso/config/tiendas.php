<?php
/* ============================================================
 *  CONFIGURACION CENTRAL — MOVESA Extrapiso
 *  Zonas/regiones y tipos de actividad son estaticos aqui.
 *  Las TIENDAS viven en la tabla `tiendas` (BD) y se administran
 *  desde tiendas.php / tienda_form.php.
 * ============================================================ */

require_once __DIR__ . '/db.php';

/* ------------------------------------------------------------
 *  ZONAS (macro) -> REGIONES
 *    NOL = Norte1, Norte2, Litoral, Occidente
 *    CSO = CSO1, CSO2, Sur
 * ------------------------------------------------------------ */
$ZONAS = [
    'NOL' => ['Norte1', 'Norte2', 'Litoral', 'Occidente'],
    'CSO' => ['CSO1', 'CSO2', 'Sur'],
];

/* ------------------------------------------------------------
 *  TIPOS DE ACTIVIDAD EXTRAPISO
 * ------------------------------------------------------------ */
$TIPOS_ACTIVIDAD = [
    'Carpa comercial',
    'Visita empresa amiga',
    'Volanteo',
    'Barrido comercial',
    'Feria de motos',
];

/* ------------------------------------------------------------
 *  TIENDAS activas, agrupadas por region · clave => nombre visible
 *  (cargadas desde la tabla `tiendas`; usar tiendas.php para
 *  administrarlas)
 *  $TIENDAS_GPS: clave => ['lat'=>float,'lng'=>float] (o null si no
 *  tiene GPS cargado) — usado para centrar el mapa en actividad_form.php
 * ------------------------------------------------------------ */
$TIENDAS = [];
$TIENDAS_GPS = [];
foreach ($pdo->query('SELECT id, nombre, region, gps_lat, gps_lng FROM tiendas WHERE activo = 1 ORDER BY region, nombre') as $t) {
    $TIENDAS[$t['region']][$t['id']] = $t['nombre'];
    $TIENDAS_GPS[$t['id']] = ($t['gps_lat'] !== null && $t['gps_lng'] !== null)
        ? ['lat' => (float)$t['gps_lat'], 'lng' => (float)$t['gps_lng']]
        : null;
}

/* ============================================================
 *  Helpers derivados (no editar)
 * ============================================================ */

/** Devuelve la zona (NOL/CSO) a la que pertenece una region. */
function zonaDeRegion(string $region): string {
    global $ZONAS;
    foreach ($ZONAS as $zona => $regiones) {
        if (in_array($region, $regiones, true)) return $zona;
    }
    return '';
}

/** Devuelve el nombre visible de una tienda por su clave (incluye inactivas, para historico). */
function nombreTienda(string $tiendaId): string {
    global $pdo;
    static $cache = [];
    if (!array_key_exists($tiendaId, $cache)) {
        $st = $pdo->prepare('SELECT nombre FROM tiendas WHERE id = ?');
        $st->execute([$tiendaId]);
        $cache[$tiendaId] = $st->fetchColumn() ?: $tiendaId;
    }
    return $cache[$tiendaId];
}

/** Devuelve la region de una tienda por su clave (incluye inactivas, para historico). */
function regionDeTienda(string $tiendaId): string {
    global $pdo;
    static $cache = [];
    if (!array_key_exists($tiendaId, $cache)) {
        $st = $pdo->prepare('SELECT region FROM tiendas WHERE id = ?');
        $st->execute([$tiendaId]);
        $cache[$tiendaId] = $st->fetchColumn() ?: '';
    }
    return $cache[$tiendaId];
}
