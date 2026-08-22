<?php
require_once __DIR__ . '/config/db.php';

// Activar/desactivar (GET, sigue el mismo patron que eliminar.php)
if (isset($_GET['toggle']) && $_GET['toggle'] !== '') {
    $pdo->prepare('UPDATE tiendas SET activo = 1 - activo WHERE id = ?')->execute([$_GET['toggle']]);
    header('Location: tiendas.php?msg=toggle'); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: tiendas.php'); exit; }

$id      = trim($_POST['id'] ?? '');
$nombre  = trim($_POST['nombre'] ?? '');
$region  = trim($_POST['region'] ?? '');
$activo  = ($_POST['activo'] ?? '1') === '0' ? 0 : 1;
$gpsLat  = ($_POST['gps_lat'] ?? '') !== '' ? (float)$_POST['gps_lat'] : null;
$gpsLng  = ($_POST['gps_lng'] ?? '') !== '' ? (float)$_POST['gps_lng'] : null;
$esEdicion = ($_POST['modo'] ?? '') === 'edit';

if ($id === '' || $nombre === '' || $region === '') { die('Faltan datos obligatorios.'); }

if ($esEdicion) {
    $pdo->prepare('UPDATE tiendas SET nombre = ?, region = ?, gps_lat = ?, gps_lng = ?, activo = ? WHERE id = ?')
        ->execute([$nombre, $region, $gpsLat, $gpsLng, $activo, $id]);
    header('Location: tiendas.php?msg=upd'); exit;
}

// Alta: la clave debe ser unica
$st = $pdo->prepare('SELECT id FROM tiendas WHERE id = ?');
$st->execute([$id]);
if ($st->fetch()) { die('Ya existe una tienda con esa clave. Elige otra.'); }

$pdo->prepare('INSERT INTO tiendas (id, nombre, region, gps_lat, gps_lng, activo) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute([$id, $nombre, $region, $gpsLat, $gpsLng, $activo]);
header('Location: tiendas.php?msg=new'); exit;
