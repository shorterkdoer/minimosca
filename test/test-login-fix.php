<?php
/**
 * Script de prueba para verificar el fix del login loop
 */

require_once __DIR__ . '/vendor/autoload.php';

echo "=== Test de Login Fix ===\n\n";

// Simular inicio de sesión
session_start();

// Limpiar sesión anterior
session_unset();
session_destroy();
session_start();

echo "1. Sesión limpia iniciada\n";
echo "   Session ID: " . session_id() . "\n\n";

// Conectar a la base de datos
$dbConfig = require __DIR__ . '/config/database.php';
$db = new Database\Connection($dbConfig['default']);

echo "2. Conexión a base de datos establecida\n\n";

// Crear instancia de Auth
$auth = new Auth\Auth($db);

echo "3. Auth inicializado\n";
echo "   Usuario autenticado: " . ($auth->check() ? 'Sí' : 'No') . "\n\n";

// Intentar login con las credenciales proporcionadas
$credentials = [
    'email' => 'admin@minimosca.local',
    'password' => 'admin123'
];

echo "4. Intentando login con:\n";
echo "   Email: {$credentials['email']}\n";
echo "   Password: {$credentials['password']}\n\n";

$result = $auth->attempt($credentials, false);

echo "5. Resultado del intento de login: " . ($result ? 'ÉXITO' : 'FALLO') . "\n\n";

if ($result) {
    echo "6. Verificando sesión después del login:\n";
    echo "   Session ID: " . session_id() . "\n";
    echo "   user_id: " . ($_SESSION['user_id'] ?? 'NO SET') . "\n";
    echo "   user_authenticated: " . ($_SESSION['user_authenticated'] ?? 'NO SET') . "\n";
    echo "   login_time: " . ($_SESSION['login_time'] ?? 'NO SET') . "\n";
    echo "   current_tenant_id: " . ($_SESSION['current_tenant_id'] ?? 'NO SET') . "\n\n";
    
    echo "7. Verificando Auth::check():\n";
    echo "   Auth::check(): " . ($auth->check() ? 'true' : 'false') . "\n";
    echo "   Auth::user(): " . ($auth->user() ? $auth->user()->email : 'NULL') . "\n\n";
    
    // Simular cierre y reapertura de sesión (como ocurre en el redirect)
    echo "8. Simulando redirect (cerrar y reabrir sesión):\n";
    $sessionId = session_id();
    session_write_close();
    echo "   Sesión cerrada\n";
    
    session_id($sessionId);
    session_start();
    echo "   Sesión reabierta con mismo ID\n";
    echo "   Session ID: " . session_id() . "\n\n";
    
    echo "9. Verificando datos de sesión después de reabrir:\n";
    echo "   user_id: " . ($_SESSION['user_id'] ?? 'NO SET') . "\n";
    echo "   user_authenticated: " . ($_SESSION['user_authenticated'] ?? 'NO SET') . "\n";
    echo "   login_time: " . ($_SESSION['login_time'] ?? 'NO SET') . "\n\n";
    
    // Crear nueva instancia de Auth para simular nueva request
    echo "10. Creando nueva instancia de Auth (simula nueva request):\n";
    $auth2 = new Auth\Auth($db);
    echo "    Auth::check(): " . ($auth2->check() ? 'true' : 'false') . "\n";
    echo "    Auth::user(): " . ($auth2->user() ? $auth2->user()->email : 'NULL') . "\n\n";
    
    if ($auth2->check()) {
        echo "✅ LOGIN FIX EXITOSO - La sesión persiste correctamente\n";
    } else {
        echo "❌ LOGIN FIX FALLIDO - La sesión no persiste después del redirect\n";
    }
} else {
    echo "❌ LOGIN FALLIDO - Verificar credenciales en la base de datos\n";
    
    // Verificar si el usuario existe
    $user = Models\User::where('email', $credentials['email'])->first();
    if ($user) {
        echo "\n   Usuario encontrado en BD:\n";
        echo "   - ID: {$user->id}\n";
        echo "   - Email: {$user->email}\n";
        echo "   - Activo: " . ($user->is_active ? 'Sí' : 'No') . "\n";
        echo "   - Password hash existe: " . (!empty($user->password) ? 'Sí' : 'No') . "\n";
        
        // Verificar password
        if (password_verify($credentials['password'], $user->password)) {
            echo "   - Password verificado: ✅ CORRECTO\n";
        } else {
            echo "   - Password verificado: ❌ INCORRECTO\n";
        }
    } else {
        echo "\n   ❌ Usuario NO encontrado en la base de datos\n";
    }
}

echo "\n=== Fin del Test ===\n";
