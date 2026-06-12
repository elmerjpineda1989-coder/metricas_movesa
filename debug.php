<?php
$_GET['start'] = '2026-04-01';
$_GET['end'] = '2026-04-20';
require 'app/Core/Controller.php';
require 'app/Core/Database.php';
require 'app/Models/SalesRepository.php';
require 'app/Controllers/DashboardController.php';

$controller = new \app\Controllers\DashboardController();
ob_start();
$controller->api_data();
$out = ob_get_clean();
$data = json_decode($out, true);
echo json_encode(['evolucion' => array_slice($data['charts']['evolucion'], 0, 1), 'zonas' => array_slice($data['charts']['zonas'], 0, 1)]);
