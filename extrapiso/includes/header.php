<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/tiendas.php';
require_once __DIR__ . '/functions.php';
$page = $page ?? '';
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOVESA · Extrapiso</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="brand">MOVESA <span>· Extrapiso</span></div>
    <nav>
        <a href="index.php"           class="<?= $page==='dash'?'active':'' ?>">Actividades</a>
        <a href="actividad_form.php"  class="<?= $page==='form'?'active':'' ?>">+ Nueva actividad</a>
        <a href="tiendas.php"         class="<?= $page==='tiendas'?'active':'' ?>">Tiendas</a>
        <a href="reporte_excel.php"   class="<?= $page==='rep'?'active':'' ?>">Reporte Excel</a>
    </nav>
</header>
<main class="wrap">
