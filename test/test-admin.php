<?php
// Script de diagnóstico para el error 500 en admin.minimosca.local

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "=== DIAGNÓSTICO DE MINIMOSCA ===\n\n";

// 1. Verificar PHP
echo "1. Versión de PHP: " . PHP_VERSION . "\n";

// 2. Verificar autoload
echo "2. Verificando autoload...\n";
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    echo "   ✓ vendor/autoload.php existe\n";
    require_once __DIR__ . '/vendor/autoload.php';
    echo "   ✓ Autoload cargado correctamente\n";
} else {
    echo "   ✗ vendor/autoload.php NO existe\n";
    echo "   Ejecuta: composer install\n";
    exit(1);
}

// 3. Verificar configuración de base de datos
echo "\n3. Verificando configuración de base de datos...\n";
if (file_exists(__DIR__ . '/config/database.php')) {
    echo "   ✓ config/database.php existe\n";
    $dbConfig = require __DIR__ . '/config/database.php';
    echo "   Base de datos: " . ($dbConfig['default']['database'] ?? 'NO CONFIGURADA') . "\n";
    echo "   Host: " . ($dbConfig['default']['host'] ?? 'NO CONFIGURADO') . "\n";
    echo "   Usuario: " . ($dbConfig['default']['username'] ?? 'NO CONFIGURADO') . "\n";
} else {
    echo "   ✗ config/database.php NO existe\n";
}

// 4. Verificar conexión a base de datos
echo "\n4. Probando conexión a base de datos...\n";
try {
    $dbConfig = require __DIR__ . '/config/database.php';
    $conn = new Database\Connection($dbConfig['default']);
    echo "   ✓ Conexión exitosa\n";
} catch (Exception $e) {
    echo "   ✗ Error de conexión: " . $e->getMessage() . "\n";
}

// 5. Verificar clases principales
echo "\n5. Verificando clases principales...\n";
$classes = [
    'Core\\App',
    'Core\\TenancyManager',
    'Core\\View',
    'Http\\Router',
    'Http\\Request',
    'Http\\Response',
    'Controllers\\AdminController',
    'Models\\Tenant'
];

foreach ($classes as $class) {
    if (class_exists($class)) {
        echo "   ✓ $class\n";
    } else {
        echo "   ✗ $class NO ENCONTRADA\n";
    }
}

// 6. Simular detección de tenant
echo "\n6. Simulando detección de tenant para admin.minimosca.local...\n";
$_SERVER['HTTP_HOST'] = 'admin.minimosca.local';
try {
    $tenant = Core\TenancyManager::detectTenant();
    if ($tenant) {
        echo "   ✓ Tenant detectado: " . $tenant->name . "\n";
    } else {
        echo "   ℹ No se detectó tenant (esperado para 'admin')\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error al detectar tenant: " . $e->getMessage() . "\n";
}

// 7. Verificar rutas
echo "\n7. Verificando rutas...\n";
try {
    $router = require __DIR__ . '/routes.php';
    if ($router instanceof Http\Router) {
        echo "   ✓ Router cargado correctamente\n";
    } else {
        echo "   ✗ Router no es una instancia válida\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error al cargar rutas: " . $e->getMessage() . "\n";
}

// 8. Verificar permisos de directorios
echo "\n8. Verificando permisos de directorios...\n";
$dirs = [
    'storage/logs',
    'storage/cache',
    'storage/migrations'
];

foreach ($dirs as $dir) {
    $path = __DIR__ . '/' . $dir;
    if (is_dir($path)) {
        if (is_writable($path)) {
            echo "   ✓ $dir (escribible)\n";
        } else {
            echo "   ✗ $dir (NO escribible)\n";
        }
    } else {
        echo "   ✗ $dir (NO existe)\n";
    }
}

// 9. Probar inicialización de App
echo "\n9. Probando inicialización de App...\n";
try {
    session_start();
    $app = new Core\App();
    echo "   ✓ App inicializada correctamente\n";
} catch (Exception $e) {
    echo "   ✗ Error al inicializar App: " . $e->getMessage() . "\n";
    echo "   Stack trace:\n";
    echo "   " . str_replace("\n", "\n   ", $e->getTraceAsString()) . "\n";
}

echo "\n=== FIN DEL DIAGNÓSTICO ===\n";
