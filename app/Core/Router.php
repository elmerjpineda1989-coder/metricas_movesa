<?php
namespace app\Core;

class Router {
    public function dispatch($url) {
        $url = trim($url, '/');
        $parts = explode('/', $url);
        
        $controllerName = !empty($parts[0]) ? ucfirst($parts[0]) . 'Controller' : 'DashboardController';
        $methodName = !empty($parts[1]) ? $parts[1] : 'index';
        
        $controllerClass = "app\\Controllers\\$controllerName";
        
        if (class_exists($controllerClass)) {
            $controller = new $controllerClass();
            if (method_exists($controller, $methodName)) {
                $params = array_slice($parts, 2);
                call_user_func_array([$controller, $methodName], $params);
            } else {
                $this->notFound("Method $methodName not found in $controllerClass");
            }
        } else {
            $this->notFound("Controller $controllerClass not found");
        }
    }

    private function notFound($msg = "404 Not Found") {
        http_response_code(404);
        echo "<h1>404 Not Found</h1><p>$msg</p>";
    }
}
