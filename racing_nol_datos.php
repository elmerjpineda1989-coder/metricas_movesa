<?php
/* ============================================================================
 *  racing_nol_datos.php  —  Endpoint JSON para el portal GRAN PREMIO NOL
 *
 *  Devuelve las unidades por zona (crédito + contado = unidades totales) en el
 *  rango fijo del Gran Premio: 2026-08-23 (domingo, 2 tiendas) a 2026-08-31.
 *  Zona = zona de la TIENDA (OWHS.U_Zona), igual que la pestaña "Jefe de Tienda"
 *  del portal de incentivos (esa es la fuente del dato que audita el usuario).
 *
 *  Colocar en la raíz del proyecto: localhost/metricas/racing_nol_datos.php
 *  Se puede sobre-escribir el rango con ?ini=YYYY-MM-DD&fin=YYYY-MM-DD
 * ========================================================================== */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

require_once __DIR__ . '/app/Core/Database.php';

// Rango del Gran Premio (fijo, con override opcional por GET)
$ini = $_GET['ini'] ?? '2026-08-23';
$fin = $_GET['fin'] ?? '2026-08-31';

// Excluir zonas administrativas
function gp_excluir(string $s): bool {
    $u = strtoupper($s);
    return strpos($u, 'DCR') !== false || strpos($u, 'CORPORATIVO') !== false;
}

$pdo = \app\Core\Database::getInstance()->getConnection();
if ($pdo === null) {
    echo json_encode(['ok' => false, 'error' => 'Sin conexión a la base de datos']);
    exit;
}

try {
    $st = $pdo->prepare("
        SELECT
            ISNULL(W.U_Zona, '')                                            AS zona,
            SUM(CONVERT(INT, V.QUANTITY))                                   AS und_total,
            SUM(CASE WHEN V.TOTAL_CREDITO_USD > 0
                     THEN CONVERT(INT, V.QUANTITY) ELSE 0 END)              AS und_credito,
            SUM(CASE WHEN V.TOTAL_CREDITO_USD > 0
                     THEN 0 ELSE CONVERT(INT, V.QUANTITY) END)              AS und_contado
        FROM        MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS V
        LEFT JOIN   MOVESA..OWHS                      AS W
                ON  W.WhsCode = V.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
        WHERE   V.DOCDATE BETWEEN CONVERT(DATE, :ini, 120) AND CONVERT(DATE, :fin, 120)
          AND   V.CANAL IN ('CD','TELEVENTAS')
        GROUP BY W.U_Zona
    ");
    $st->execute([':ini' => $ini, ':fin' => $fin]);

    $rows = array_values(array_filter(
        $st->fetchAll(PDO::FETCH_ASSOC),
        function ($r) { return !gp_excluir($r['zona'] ?? ''); }
    ));

    echo json_encode([
        'ok'          => true,
        'ini'         => $ini,
        'fin'         => $fin,
        'actualizado' => date('d/M H:i'),
        'data'        => $rows,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
