<?php
/**
 * Debug script to test tenant creation step by step
 */

echo "Starting debug script...\n";

// Step 1: Test autoload
echo "1. Testing autoload...\n";
require_once __DIR__ . '/vendor/autoload.php';
echo "   ✓ Autoload OK\n";

// Step 2: Test config loading
echo "2. Loading database config...\n";
$dbConfig = require __DIR__ . '/config/database.php';
echo "   ✓ Config loaded\n";
echo "   Database: " . $dbConfig['default']['database'] . "\n";
echo "   Host: " . $dbConfig['default']['host'] . "\n";
echo "   Username: " . $dbConfig['default']['username'] . "\n";

// Step 3: Test database connection
echo "3. Testing database connection...\n";
try {
    $db = new Database\Connection($dbConfig['default']);
    echo "   ✓ Database connection OK\n";
} catch (Exception $e) {
    echo "   ✗ Database connection FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 4: Test simple query
echo "4. Testing simple query...\n";
try {
    $result = $db->query("SELECT 1 as test");
    echo "   ✓ Query OK\n";
} catch (Exception $e) {
    echo "   ✗ Query FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 5: Test Tenant model instantiation
echo "5. Testing Tenant model...\n";
try {
    $tenant = new Models\Tenant($db);
    echo "   ✓ Tenant model OK\n";
} catch (Exception $e) {
    echo "   ✗ Tenant model FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 6: Test checking for existing tenant
echo "6. Testing tenant query...\n";
try {
    $existing = $tenant->where('domain', 'test')->first();
    echo "   ✓ Tenant query OK\n";
    if ($existing) {
        echo "   Found existing tenant: " . $existing->name . "\n";
    } else {
        echo "   No existing tenant found\n";
    }
} catch (Exception $e) {
    echo "   ✗ Tenant query FAILED: " . $e->getMessage() . "\n";
    echo "   Error: " . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n✅ All tests passed!\n";
