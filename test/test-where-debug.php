<?php
/**
 * Debug the where() method specifically
 */

echo "Testing where() method...\n";

require_once __DIR__ . '/vendor/autoload.php';

$dbConfig = require __DIR__ . '/config/database.php';
$db = new Database\Connection($dbConfig['default']);

// Helper function
if (!function_exists('app')) {
    function app($key = null) {
        global $db;
        if ($key === 'db') {
            return $db;
        }
        return null;
    }
}

echo "1. Creating Tenant instance...\n";
$tenant = new Models\Tenant($db);
echo "   ✓ Tenant created\n";

echo "2. Calling where() method...\n";
$query = $tenant->where('domain', 'test');
echo "   ✓ where() returned\n";
echo "   Query object type: " . get_class($query) . "\n";

echo "3. Checking whereClause...\n";
echo "   whereClause: " . ($query->whereClause ?? 'NOT SET') . "\n";
echo "   whereParams: " . json_encode($query->whereParams ?? []) . "\n";

echo "4. Calling first()...\n";
try {
    $result = $query->first();
    echo "   ✓ first() completed\n";
    if ($result) {
        echo "   Found: " . $result->name . "\n";
    } else {
        echo "   No result found\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

echo "\n✅ Test completed!\n";
