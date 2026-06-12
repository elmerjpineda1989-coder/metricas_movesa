<?php
// Autoloader básico basado en espacios de nombres
spl_autoload_register(function ($className) {
    $path = __DIR__ . '/' . str_replace('\\', '/', $className) . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
});

// Despachar la ruta
use app\Core\Router;

$url = $_GET['url'] ?? 'dashboard/index';
$router = new Router();
$router->dispatch($url);
