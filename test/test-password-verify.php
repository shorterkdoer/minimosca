<?php
/**
 * Test password verification
 */

require_once __DIR__ . '/vendor/autoload.php';

use Database\Connection;

// Load database config
$dbConfig = require __DIR__ . '/config/database.php';
$db = new Connection($dbConfig['default']);

echo "\n╔════════════════════════════════════════════════════════╗\n";
echo "║          TEST: VERIFICACIÓN DE CONTRASEÑAS             ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

// Test both users
$testUsers = [
    ['email' => 'admin@test.com', 'password' => 'Test123!'],
    ['email' => 'jane@acme.com', 'password' => 'Acme2024!']
];

foreach ($testUsers as $testUser) {
    echo "Testing user: {$testUser['email']}\n";
    
    $result = $db->query(
        "SELECT id, name, email, password FROM users WHERE email = ?",
        [$testUser['email']]
    );
    
    if (empty($result)) {
        echo "   ❌ User not found\n\n";
        continue;
    }
    
    $user = $result[0];
    $passwordMatch = password_verify($testUser['password'], $user['password']);
    
    if ($passwordMatch) {
        echo "   ✓ Password verification successful\n";
        echo "   • User ID: {$user['id']}\n";
        echo "   • Name: {$user['name']}\n\n";
    } else {
        echo "   ❌ Password verification failed\n\n";
    }
}

echo "✅ Password verification test completed!\n\n";
