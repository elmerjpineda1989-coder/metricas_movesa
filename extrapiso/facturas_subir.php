<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/sqlserver.php';
require_once __DIR__ . '/includes/xlsx_lite.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ctype_digit($_POST['actividad_id'] ?? '')) {
    header('Location: index.php'); exit;
}
$actividadId = (int)$_POST['actividad_id'];

$st = $pdo->prepare('SELECT id FROM actividades WHERE id = ?');
$st->execute([$actividadId]);
if (!$st->fetch()) { header('Location: index.php'); exit; }

if (empty($_FILES['excel']) || $_FILES['excel']['error'] !== UPLOAD_ERR_OK) {
    header('Location: resultados.php?id=' . $actividadId . '&msg=factsinarchivo'); exit;
}
if (strtolower(pathinfo($_FILES['excel']['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
    header('Location: resultados.php?id=' . $actividadId . '&msg=facttipo'); exit;
}

try {
    $documentos = xlsx_leerColumna($_FILES['excel']['tmp_name'], 'Documento');
} catch (XlsxLiteException $e) {
    header('Location: resultados.php?id=' . $actividadId . '&msg=factparse'); exit;
}
$documentos = array_values(array_unique($documentos));

if (!$documentos) {
    header('Location: resultados.php?id=' . $actividadId . '&msg=factvacio'); exit;
}

$movesa = conectarMovesa();
$tasaCache = [];

$upsert = $pdo->prepare('INSERT INTO facturas_actividad
    (actividad_id, documento, encontrado, cardcode, tipo_venta, fecha_factura, moneda, valor_usd, descripcion, numero_serie)
    VALUES (:actividad_id, :documento, :encontrado, :cardcode, :tipo_venta, :fecha_factura, :moneda, :valor_usd, :descripcion, :numero_serie)
    ON DUPLICATE KEY UPDATE
        encontrado = VALUES(encontrado), cardcode = VALUES(cardcode), tipo_venta = VALUES(tipo_venta),
        fecha_factura = VALUES(fecha_factura), moneda = VALUES(moneda), valor_usd = VALUES(valor_usd),
        descripcion = VALUES(descripcion), numero_serie = VALUES(numero_serie)');

foreach ($documentos as $doc) {
    $data = [
        'actividad_id'  => $actividadId,
        'documento'     => $doc,
        'encontrado'    => 0,
        'cardcode'      => null,
        'tipo_venta'    => null,
        'fecha_factura' => null,
        'moneda'        => null,
        'valor_usd'     => null,
        'descripcion'   => null,
        'numero_serie'  => null,
    ];

    if ($movesa) {
        $factura = buscarFacturaOinv($movesa, $doc);
        if ($factura) {
            $data['encontrado']    = 1;
            $data['cardcode']      = $factura['CardCode'];
            $data['tipo_venta']    = tipoVentaDeCardCode($factura['CardCode']);
            $data['fecha_factura'] = substr((string)$factura['DocDate'], 0, 10);
            $data['moneda']        = $factura['DocCur'];
            $data['valor_usd']     = valorUsdDeFactura($movesa, $factura, $tasaCache);

            $lineas = lineasFacturaInv1($movesa, (int)$factura['DocEntry']);
            $data['descripcion']   = $lineas['descripcion'];
            $data['numero_serie']  = $lineas['numero_serie'];
        }
    }

    $upsert->execute($data);
}

header('Location: resultados.php?id=' . $actividadId . '&msg=fact'); exit;
