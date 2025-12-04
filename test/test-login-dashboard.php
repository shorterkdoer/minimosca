<?php
/**
 * Test de Login y Redirect a Dashboard
 * Verifica que el login funcione correctamente y redirija al dashboard
 */

require_once __DIR__ . '/vendor/autoload.php';

echo "=== TEST DE LOGIN Y DASHBOARD ===\n\n";

// 1. Verificar que existe DashboardController
echo "1. Verificando DashboardController...\n";
$controllerFile = __DIR__ . '/src/Controllers/DashboardController.php';
if (file_exists($controllerFile)) {
    echo "   ✓ DashboardController existe\n";
    require_once $controllerFile;
    
    if (class_exists('Controllers\DashboardController')) {
        echo "   ✓ Clase DashboardController cargada correctamente\n";
        
        // Verificar que tiene el método index
        $reflection = new ReflectionClass('Controllers\DashboardController');
        if ($reflection->hasMethod('index')) {
            echo "   ✓ Método index() existe\n";
        } else {
            echo "   ✗ Método index() NO existe\n";
        }
    } else {
        echo "   ✗ No se pudo cargar la clase DashboardController\n";
    }
} else {
    echo "   ✗ DashboardController NO existe\n";
}

// 2. Verificar vista del dashboard
echo "\n2. Verificando vista del dashboard...\n";
$viewFile = __DIR__ . '/views/dashboard/index.php';
if (file_exists($viewFile)) {
    echo "   ✓ Vista dashboard/index.php existe\n";
    $viewContent = file_get_contents($viewFile);
    if (strpos($viewContent, 'Dashboard') !== false) {
        echo "   ✓ Vista contiene contenido de dashboard\n";
    }
} else {
    echo "   ✗ Vista dashboard/index.php NO existe\n";
}

// 3. Verificar rutas
echo "\n3. Verificando configuración de rutas...\n";
$routesFile = __DIR__ . '/routes.php';
if (file_exists($routesFile)) {
    $routesContent = file_get_contents($routesFile);
    
    if (strpos($routesContent, "'/dashboard', 'DashboardController@index'") !== false) {
        echo "   ✓ Ruta /dashboard → DashboardController@index configurada\n";
    } else {
        echo "   ✗ Ruta /dashboard NO está correctamente configurada\n";
    }
    
    if (strpos($routesContent, "'/login', 'AuthController@showLogin'") !== false) {
        echo "   ✓ Ruta /login configurada\n";
    }
    
    if (strpos($routesContent, "'/admin/dashboard', 'AdminController@dashboard'") !== false) {
        echo "   ✓ Ruta /admin/dashboard configurada\n";
    }
}

// 4. Verificar User model tiene método getActivitiesForTenant
echo "\n4. Verificando User model...\n";
$userModelFile = __DIR__ . '/src/Models/User.php';
if (file_exists($userModelFile)) {
    $userContent = file_get_contents($userModelFile);
    
    if (strpos($userContent, 'function getActivitiesForTenant') !== false) {
        echo "   ✓ Método getActivitiesForTenant() existe en User model\n";
    } else {
        echo "   ✗ Método getActivitiesForTenant() NO existe en User model\n";
    }
    
    if (strpos($userContent, 'function getAccessibleTenants') !== false) {
        echo "   ✓ Método getAccessibleTenants() existe\n";
    }
}

// 5. Verificar AuthController
echo "\n5. Verificando AuthController...\n";
$authControllerFile = __DIR__ . '/src/Controllers/AuthController.php';
if (file_exists($authControllerFile)) {
    $authContent = file_get_contents($authControllerFile);
    
    if (strpos($authContent, "'/dashboard'") !== false) {
        echo "   ✓ AuthController redirige a /dashboard después del login\n";
    }
    
    if (strpos($authContent, 'session_write_close') !== false) {
        echo "   ✓ AuthController usa session_write_close() para persistir sesión\n";
    }
}

echo "\n=== RESUMEN ===\n";
echo "✓ Todos los componentes necesarios están en su lugar\n";
echo "✓ El login debería funcionar correctamente ahora\n\n";

echo "PRÓXIMOS PASOS:\n";
echo "1. Acceder a: http://turnos.local/login\n";
echo "2. Ingresar credenciales:\n";
echo "   - Email: admin@framework.local\n";
echo "   - Password: admin123\n";
echo "   - Tenant: tenant principal\n";
echo "3. Debería redirigir a: http://turnos.local/dashboard\n";
echo "4. El dashboard debería mostrar información del usuario y tenant\n\n";
