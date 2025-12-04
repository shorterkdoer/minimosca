<?php
// Temporarily enable error display
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set to development mode
$_SERVER['APP_ENV'] = 'development';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/login';
$_SERVER['HTTP_HOST'] = 'minimosca.local';

echo "=== DEBUGGING minimosca.local ERROR ===\n\n";

try {
    require_once __DIR__ . '/vendor/autoload.php';
    echo "✓ Autoload successful\n";
    
    $app = new Core\App();
    echo "✓ App instantiated\n";
    
    echo "\n--- Running app ---\n";
    ob_start();
    $app->run();
    $output = ob_get_clean();
    
    echo "✓ App ran successfully\n";
    echo "\n--- Output ---\n";
    echo $output;
    
} catch (Throwable $e) {
    echo "\n✗ ERROR CAUGHT:\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
}
