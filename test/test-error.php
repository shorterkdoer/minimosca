<?php
// Enable all error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Testing minimosca.local error...\n\n";

// Set environment to development
$_SERVER['APP_ENV'] = 'development';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/login';
$_SERVER['HTTP_HOST'] = 'minimosca.local';

try {
    require_once __DIR__ . '/vendor/autoload.php';
    
    echo "Autoload OK\n";
    
    $app = new Core\App();
    echo "App created OK\n";
    
    $app->run();
    echo "App run OK\n";
    
} catch (Throwable $e) {
    echo "\n=== ERROR CAUGHT ===\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
}
