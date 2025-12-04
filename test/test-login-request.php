<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "=== PRUEBA DE PETICIÓN A /login ===\n\n";

// Simular el entorno completo
$_SERVER['HTTP_HOST'] = 'admin.minimosca.local';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/login';
$_SERVER['SCRIPT_NAME'] = '/index.php';

require_once __DIR__ . '/vendor/autoload.php';

try {
    echo "1. Inicializando aplicación...\n";
    $app = new Core\App();
    
    echo "2. Ejecutando aplicación...\n";
    ob_start();
    $app->run();
    $output = ob_get_clean();
    
    echo "3. Respuesta recibida:\n";
    echo "Longitud: " . strlen($output) . " bytes\n";
    echo "Primeros 500 caracteres:\n";
    echo substr($output, 0, 500) . "\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
}
