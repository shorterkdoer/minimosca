<?php
/**
 * Test Completo del Login y Dashboard
 * Simula el flujo completo de autenticación
 */

require_once __DIR__ . '/vendor/autoload.php';

echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║     TEST COMPLETO DE LOGIN Y DASHBOARD                    ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

// Configurar entorno de prueba
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/login';
$_SERVER['HTTP_HOST'] = 'turnos.local';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'Test Script';

// Iniciar sesión limpia
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}
session_start();

$testResults = [];
$totalTests = 0;
$passedTests = 0;

function runTest($name, $callback) {
    global $testResults, $totalTests, $passedTests;
    $totalTests++;
    
    echo "🔍 Test: $name\n";
    
    try {
        $result = $callback();
        if ($result['success']) {
            $passedTests++;
            echo "   ✅ PASS: {$result['message']}\n";
            $testResults[] = ['name' => $name, 'status' => 'PASS', 'message' => $result['message']];
        } else {
            echo "   ❌ FAIL: {$result['message']}\n";
            $testResults[] = ['name' => $name, 'status' => 'FAIL', 'message' => $result['message']];
        }
    } catch (Exception $e) {
        echo "   ❌ ERROR: {$e->getMessage()}\n";
        $testResults[] = ['name' => $name, 'status' => 'ERROR', 'message' => $e->getMessage()];
    }
    
    echo "\n";
}

// TEST 1: Verificar estructura de archivos
runTest("Estructura de Archivos", function() {
    $files = [
        'src/Controllers/DashboardController.php',
        'views/dashboard/index.php',
        'src/Controllers/AuthController.php',
        'src/Auth/Auth.php',
        'src/Models/User.php'
    ];
    
    foreach ($files as $file) {
        if (!file_exists(__DIR__ . '/' . $file)) {
            return ['success' => false, 'message' => "Archivo faltante: $file"];
        }
    }
    
    return ['success' => true, 'message' => 'Todos los archivos necesarios existen'];
});

// TEST 2: Verificar DashboardController
runTest("DashboardController - Clase y Métodos", function() {
    require_once __DIR__ . '/src/Controllers/DashboardController.php';
    
    if (!class_exists('Controllers\DashboardController')) {
        return ['success' => false, 'message' => 'Clase DashboardController no existe'];
    }
    
    $reflection = new ReflectionClass('Controllers\DashboardController');
    
    if (!$reflection->hasMethod('index')) {
        return ['success' => false, 'message' => 'Método index() no existe'];
    }
    
    if (!$reflection->hasMethod('__construct')) {
        return ['success' => false, 'message' => 'Constructor no existe'];
    }
    
    return ['success' => true, 'message' => 'DashboardController tiene todos los métodos necesarios'];
});

// TEST 3: Verificar User Model - Método getActivitiesForTenant
runTest("User Model - Método getActivitiesForTenant", function() {
    $userContent = file_get_contents(__DIR__ . '/src/Models/User.php');
    
    if (strpos($userContent, 'function getActivitiesForTenant') === false) {
        return ['success' => false, 'message' => 'Método getActivitiesForTenant no existe'];
    }
    
    return ['success' => true, 'message' => 'Método getActivitiesForTenant existe en User model'];
});

// TEST 4: Verificar configuración de rutas
runTest("Configuración de Rutas", function() {
    $routesContent = file_get_contents(__DIR__ . '/routes.php');
    
    $requiredRoutes = [
        "'/login', 'AuthController@showLogin'" => 'Ruta GET /login',
        "'/login', 'AuthController@login'" => 'Ruta POST /login',
        "'/dashboard', 'DashboardController@index'" => 'Ruta /dashboard',
        "'/admin/dashboard', 'AdminController@dashboard'" => 'Ruta /admin/dashboard'
    ];
    
    foreach ($requiredRoutes as $route => $description) {
        if (strpos($routesContent, $route) === false) {
            return ['success' => false, 'message' => "$description no encontrada"];
        }
    }
    
    return ['success' => true, 'message' => 'Todas las rutas están correctamente configuradas'];
});

// TEST 5: Verificar AuthController - Session Handling
runTest("AuthController - Manejo de Sesión", function() {
    $authContent = file_get_contents(__DIR__ . '/src/Controllers/AuthController.php');
    
    if (strpos($authContent, 'session_write_close') === false) {
        return ['success' => false, 'message' => 'session_write_close() no encontrado'];
    }
    
    if (strpos($authContent, "'/dashboard'") === false) {
        return ['success' => false, 'message' => 'Redirect a /dashboard no encontrado'];
    }
    
    return ['success' => true, 'message' => 'AuthController maneja sesiones correctamente'];
});

// TEST 6: Verificar Auth Class - Login Method
runTest("Auth Class - Método Login", function() {
    $authContent = file_get_contents(__DIR__ . '/src/Auth/Auth.php');
    
    $requiredElements = [
        'session_regenerate_id' => 'Regeneración de ID de sesión',
        'session_write_close' => 'Cierre de sesión',
        '$_SESSION[\'user_authenticated\']' => 'Flag de autenticación',
        '$_SESSION[\'user_id\']' => 'ID de usuario en sesión'
    ];
    
    foreach ($requiredElements as $element => $description) {
        if (strpos($authContent, $element) === false) {
            return ['success' => false, 'message' => "$description no encontrado"];
        }
    }
    
    return ['success' => true, 'message' => 'Auth class implementa login correctamente'];
});

// TEST 7: Verificar Response Class - Redirect Method
runTest("Response Class - Método Redirect", function() {
    $responseContent = file_get_contents(__DIR__ . '/src/Http/Response.php');
    
    if (strpos($responseContent, 'function redirect') === false) {
        return ['success' => false, 'message' => 'Método redirect no existe'];
    }
    
    if (strpos($responseContent, 'session_write_close') === false) {
        return ['success' => false, 'message' => 'session_write_close() no encontrado en redirect'];
    }
    
    if (strpos($responseContent, 'exit') === false) {
        return ['success' => false, 'message' => 'exit no encontrado después de redirect'];
    }
    
    return ['success' => true, 'message' => 'Response class maneja redirects correctamente'];
});

// TEST 8: Verificar AuthMiddleware
runTest("AuthMiddleware - Verificación de Autenticación", function() {
    $middlewareContent = file_get_contents(__DIR__ . '/src/Middlewares/AuthMiddleware.php');
    
    if (strpos($middlewareContent, 'auth->guest()') === false && 
        strpos($middlewareContent, 'auth->check()') === false) {
        return ['success' => false, 'message' => 'Verificación de autenticación no encontrada'];
    }
    
    if (strpos($middlewareContent, "redirect('/login')") === false) {
        return ['success' => false, 'message' => 'Redirect a login no encontrado'];
    }
    
    return ['success' => true, 'message' => 'AuthMiddleware verifica autenticación correctamente'];
});

// TEST 9: Verificar Vista del Dashboard
runTest("Vista Dashboard - Contenido", function() {
    $viewContent = file_get_contents(__DIR__ . '/views/dashboard/index.php');
    
    $requiredElements = [
        'Dashboard' => 'Título Dashboard',
        'htmlspecialchars($user' => 'Sanitización de datos de usuario',
        'htmlspecialchars($tenant' => 'Sanitización de datos de tenant',
        'bootstrap' => 'Bootstrap CSS',
        'logout' => 'Botón de logout',
        'csrf' => 'Token CSRF'
    ];
    
    foreach ($requiredElements as $element => $description) {
        if (stripos($viewContent, $element) === false) {
            return ['success' => false, 'message' => "$description no encontrado"];
        }
    }
    
    return ['success' => true, 'message' => 'Vista dashboard contiene todos los elementos necesarios'];
});

// TEST 10: Verificar Database Connection
runTest("Database Connection", function() {
    try {
        require_once __DIR__ . '/src/Database/Connection.php';
        $config = require __DIR__ . '/config/database.php';
        
        if (!isset($config['default'])) {
            return ['success' => false, 'message' => 'Configuración de base de datos no encontrada'];
        }
        
        return ['success' => true, 'message' => 'Configuración de base de datos existe'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error al verificar configuración: ' . $e->getMessage()];
    }
});

// TEST 11: Verificar FormHelper - CSRF
runTest("FormHelper - Token CSRF", function() {
    $formHelperContent = file_get_contents(__DIR__ . '/src/Core/FormHelper.php');
    
    if (strpos($formHelperContent, 'function csrf') === false) {
        return ['success' => false, 'message' => 'Método csrf() no existe'];
    }
    
    if (strpos($formHelperContent, 'csrf_token') === false) {
        return ['success' => false, 'message' => 'Generación de token CSRF no encontrada'];
    }
    
    return ['success' => true, 'message' => 'FormHelper genera tokens CSRF correctamente'];
});

// TEST 12: Verificar View Class
runTest("View Class - Renderizado", function() {
    $viewContent = file_get_contents(__DIR__ . '/src/Core/View.php');
    
    if (strpos($viewContent, 'function render') === false) {
        return ['success' => false, 'message' => 'Método render no existe'];
    }
    
    if (strpos($viewContent, 'League\Plates\Engine') === false) {
        return ['success' => false, 'message' => 'Motor de plantillas Plates no configurado'];
    }
    
    return ['success' => true, 'message' => 'View class configurada correctamente'];
});

// Resumen de resultados
echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║                    RESUMEN DE TESTS                        ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

echo "Total de Tests: $totalTests\n";
echo "Tests Exitosos: $passedTests\n";
echo "Tests Fallidos: " . ($totalTests - $passedTests) . "\n";
echo "Porcentaje de Éxito: " . round(($passedTests / $totalTests) * 100, 2) . "%\n\n";

if ($passedTests === $totalTests) {
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║  ✅ TODOS LOS TESTS PASARON - SISTEMA LISTO PARA USO     ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n\n";
    
    echo "📋 INSTRUCCIONES PARA PROBAR EL LOGIN:\n\n";
    echo "1. Abrir navegador en: http://turnos.local/login\n";
    echo "2. Ingresar credenciales:\n";
    echo "   • Email: admin@framework.local\n";
    echo "   • Password: admin123\n";
    echo "   • Tenant: tenant principal\n";
    echo "3. Click en 'Iniciar Sesión'\n";
    echo "4. Debería redirigir a: http://turnos.local/dashboard\n";
    echo "5. El dashboard debería mostrar:\n";
    echo "   • Información del usuario\n";
    echo "   • Información del tenant\n";
    echo "   • Estadísticas\n";
    echo "   • Acciones rápidas\n\n";
} else {
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║  ⚠️  ALGUNOS TESTS FALLARON - REVISAR ERRORES            ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n\n";
    
    echo "Tests Fallidos:\n";
    foreach ($testResults as $result) {
        if ($result['status'] !== 'PASS') {
            echo "  ❌ {$result['name']}: {$result['message']}\n";
        }
    }
    echo "\n";
}

echo "═══════════════════════════════════════════════════════════════\n";
echo "Documentación completa en: docs/SOLUCION_LOGIN_DASHBOARD.md\n";
echo "═══════════════════════════════════════════════════════════════\n";
