<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/vendor/autoload.php';

echo "=== PRUEBA DE RUTAS ===\n\n";

// Simular el entorno
$_SERVER['HTTP_HOST'] = 'admin.minimosca.local';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/login';

try {
    // Cargar el router
    $router = require __DIR__ . '/routes.php';
    
    echo "Router cargado correctamente\n";
    echo "Tipo de router: " . get_class($router) . "\n\n";
    
    // Obtener todas las rutas usando reflection
    $reflection = new ReflectionClass($router);
    $routesProperty = $reflection->getProperty('routes');
    $routesProperty->setAccessible(true);
    $routes = $routesProperty->getValue($router);
    
    echo "Total de rutas registradas: " . count($routes) . "\n\n";
    
    echo "Rutas GET:\n";
    foreach ($routes as $route) {
        if ($route['method'] === 'GET') {
            echo "  - {$route['path']} => {$route['handler']}";
            if ($route['name']) {
                echo " (nombre: {$route['name']})";
            }
            echo "\n";
        }
    }
    
    echo "\n¿Existe ruta GET /login? ";
    $found = false;
    foreach ($routes as $route) {
        if ($route['method'] === 'GET' && $route['path'] === '/login') {
            $found = true;
            echo "SÍ\n";
            echo "Handler: {$route['handler']}\n";
            echo "Middleware: " . json_encode($route['middleware']) . "\n";
            break;
        }
    }
    
    if (!$found) {
        echo "NO\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
