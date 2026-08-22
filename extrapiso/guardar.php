<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/tiendas.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$tienda_id = trim($_POST['tienda_id'] ?? '');
$region    = regionDeTienda($tienda_id);
$zona      = zonaDeRegion($region);
if ($tienda_id === '' || $region === '') { die('Tienda inválida.'); }

$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin    = $_POST['fecha_fin'] ?? '';
$sem = semanaDeFecha($fecha_inicio);

$data = [
    'zona'              => $zona,
    'region'            => $region,
    'tienda_id'         => $tienda_id,
    'tienda_nombre'     => nombreTienda($tienda_id),
    'jefe_tienda'       => trim($_POST['jefe_tienda'] ?? ''),
    'tipo_actividad'    => trim($_POST['tipo_actividad'] ?? ''),
    'lugar_nombre'      => trim($_POST['lugar_nombre'] ?? ''),
    'lugar_lat'         => ($_POST['lugar_lat'] ?? '') !== '' ? $_POST['lugar_lat'] : null,
    'lugar_lng'         => ($_POST['lugar_lng'] ?? '') !== '' ? $_POST['lugar_lng'] : null,
    'fecha_inicio'      => $fecha_inicio,
    'fecha_fin'         => $fecha_fin,
    'hora_inicio'       => ($_POST['hora_inicio'] ?? '') !== '' ? $_POST['hora_inicio'] : null,
    'hora_fin'          => ($_POST['hora_fin'] ?? '') !== '' ? $_POST['hora_fin'] : null,
    'semana'            => $sem['semana'],
    'anio'              => $sem['anio'],
    'meta_cotizaciones' => (int)($_POST['meta_cotizaciones'] ?? 0),
    'meta_ingresos'     => (int)($_POST['meta_ingresos'] ?? 0),
    'meta_venta'        => (float)($_POST['meta_venta'] ?? 0),
    'objetivo'          => trim($_POST['objetivo'] ?? ''),
];

if (!empty($_POST['id']) && ctype_digit($_POST['id'])) {
    // UPDATE
    $data['id'] = (int)$_POST['id'];
    $sql = 'UPDATE actividades SET
        zona=:zona, region=:region, tienda_id=:tienda_id, tienda_nombre=:tienda_nombre,
        jefe_tienda=:jefe_tienda, tipo_actividad=:tipo_actividad, lugar_nombre=:lugar_nombre,
        lugar_lat=:lugar_lat, lugar_lng=:lugar_lng, fecha_inicio=:fecha_inicio, fecha_fin=:fecha_fin,
        hora_inicio=:hora_inicio, hora_fin=:hora_fin,
        semana=:semana, anio=:anio, meta_cotizaciones=:meta_cotizaciones, meta_ingresos=:meta_ingresos,
        meta_venta=:meta_venta, objetivo=:objetivo
        WHERE id=:id';
    $pdo->prepare($sql)->execute($data);
    header('Location: index.php?msg=upd'); exit;
} else {
    // INSERT
    $sql = 'INSERT INTO actividades
        (zona, region, tienda_id, tienda_nombre, jefe_tienda, tipo_actividad, lugar_nombre,
         lugar_lat, lugar_lng, fecha_inicio, fecha_fin, hora_inicio, hora_fin, semana, anio,
         meta_cotizaciones, meta_ingresos, meta_venta, objetivo)
        VALUES
        (:zona, :region, :tienda_id, :tienda_nombre, :jefe_tienda, :tipo_actividad, :lugar_nombre,
         :lugar_lat, :lugar_lng, :fecha_inicio, :fecha_fin, :hora_inicio, :hora_fin, :semana, :anio,
         :meta_cotizaciones, :meta_ingresos, :meta_venta, :objetivo)';
    $pdo->prepare($sql)->execute($data);
    header('Location: index.php?msg=new'); exit;
}
