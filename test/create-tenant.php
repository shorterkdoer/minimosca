<?php
/**
 * Script para crear un nuevo tenant en el sistema
 * 
 * Uso: php create-tenant.php
 */

require_once __DIR__ . '/vendor/autoload.php';

use Database\Connection;
use Models\Tenant;
use Models\User;
use Models\Profile;

// ============================================
// BOOTSTRAP PARA CLI (sin inicializar App completa)
// ============================================

// Cargar configuración de base de datos
$dbConfig = require __DIR__ . '/config/database.php';

// Crear conexión directa a la base de datos
$db = new Connection($dbConfig['default']);

// Helper function para usar en el script
if (!function_exists('app')) {
    function app($key = null) {
        global $db;
        if ($key === 'db') {
            return $db;
        }
        return null;
    }
}

// ============================================
// CONFIGURACIÓN - MODIFICAR SEGÚN NECESIDAD
// ============================================

$tenantData = [
    'name' => 'Empresa Test',
    'domain' => 'test',  // Subdominio o identificador único (solo letras minúsculas y guiones)
    'database_name' => 'mm_tenant_test',
    'is_active' => 1
];

$adminData = [
    'name' => 'Administrador Test',
    'email' => 'admin@test.com',
    'password' => 'Test123!'  // ⚠️ CAMBIAR por una contraseña segura
];

// ============================================
// PROCESO DE CREACIÓN
// ============================================

echo "\n";
echo "╔════════════════════════════════════════════════════════╗\n";
echo "║        CREACIÓN DE NUEVO TENANT                        ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

try {
    // Inicializar modelos con la conexión de base de datos
    $tenantModel = new Tenant($db);
    $userModel = new User($db);
    $profileModel = new Profile($db);
    
    // Validar que el dominio no exista
    $existingTenant = $tenantModel->where('domain', $tenantData['domain'])->first();
    if ($existingTenant) {
        throw new Exception("Ya existe un tenant con el dominio '{$tenantData['domain']}'");
    }
    
    // Validar que el email no exista
    $existingUser = $userModel->where('email', $adminData['email'])->first();
    if ($existingUser) {
        throw new Exception("Ya existe un usuario con el email '{$adminData['email']}'");
    }
    
    // 1. Crear el tenant
    echo "1. Creando tenant '{$tenantData['name']}'...\n";
    
    $tenant = new Tenant($db);
    $tenant->name = $tenantData['name'];
    $tenant->domain = $tenantData['domain'];
    $tenant->database_name = $tenantData['database_name'];
    $tenant->is_active = $tenantData['is_active'];
    $tenant->save();
    
    echo "   ✓ Tenant creado con ID: {$tenant->id}\n\n";
    
    // 2. Crear usuario administrador del tenant
    echo "2. Creando usuario administrador...\n";
    
    $user = new User($db);
    $user->name = $adminData['name'];
    $user->email = $adminData['email'];
    $user->password = password_hash($adminData['password'], PASSWORD_DEFAULT);
    $user->is_active = 1;  // Use 1 instead of true for MySQL compatibility
    $user->is_super_admin = 0;  // Use 0 instead of false for MySQL compatibility
    $user->tenant_id = $tenant->id;
    $user->save();
    
    echo "   ✓ Usuario creado con ID: {$user->id}\n\n";
    
    // 3. Crear perfil de administrador para el tenant
    echo "3. Creando perfil de administrador...\n";
    
    $profile = new Profile($db);
    $profile->name = 'Administrador';
    $profile->description = 'Perfil con todos los permisos del tenant';
    $profile->is_active = 1;  // Use 1 instead of true for MySQL compatibility
    $profile->is_super_admin = 0;  // Use 0 instead of false for MySQL compatibility
    $profile->tenant_id = $tenant->id;
    $profile->save();
    
    echo "   ✓ Perfil creado con ID: {$profile->id}\n\n";
    
    // 4. Asignar perfil al usuario
    echo "4. Asignando perfil al usuario...\n";
    
    $db->execute(
        "INSERT INTO user_profiles (user_id, profile_id, tenant_id, is_active, created_at, updated_at) 
         VALUES (?, ?, ?, ?, NOW(), NOW())",
        [$user->id, $profile->id, $tenant->id, 1]
    );
    
    echo "   ✓ Perfil asignado correctamente\n\n";
    
    // 5. Crear actividades básicas para el tenant
    echo "5. Creando actividades básicas...\n";
    
    $activities = [
        ['Dashboard - Ver', 'dashboard.view', 'Acceder al dashboard', 'dashboard'],
        ['Usuarios - Ver', 'users.view', 'Ver listado de usuarios', 'users'],
        ['Usuarios - Crear', 'users.create', 'Crear nuevos usuarios', 'users'],
        ['Usuarios - Editar', 'users.edit', 'Editar usuarios existentes', 'users'],
        ['Usuarios - Eliminar', 'users.delete', 'Eliminar usuarios', 'users'],
        ['Perfiles - Ver', 'profiles.view', 'Ver listado de perfiles', 'profiles'],
        ['Perfiles - Crear', 'profiles.create', 'Crear nuevos perfiles', 'profiles'],
        ['Perfiles - Editar', 'profiles.edit', 'Editar perfiles', 'profiles'],
        ['Reportes - Ver', 'reports.view', 'Ver reportes del sistema', 'reports'],
        ['Configuración - Ver', 'settings.view', 'Ver configuración', 'settings'],
        ['Configuración - Editar', 'settings.edit', 'Editar configuración', 'settings'],
    ];
    
    $activityCount = 0;
    foreach ($activities as $activityData) {
        // Agregar tenant_id al código para hacerlo único por tenant
        $uniqueCode = $activityData[1] . '_tenant_' . $tenant->id;
        
        $db->execute(
            "INSERT INTO activities (name, code, description, `group`, is_active, tenant_id, created_at, updated_at) 
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            [$activityData[0], $uniqueCode, $activityData[2], $activityData[3], 1, $tenant->id]
        );
        
        $activityId = $db->lastInsertId();
        
        // Asignar actividad al perfil de administrador
        $db->execute(
            "INSERT INTO profile_activities (profile_id, activity_id, created_at, updated_at) 
             VALUES (?, ?, NOW(), NOW())",
            [$profile->id, $activityId]
        );
        
        $activityCount++;
    }
    
    echo "   ✓ {$activityCount} actividades creadas y asignadas\n\n";
    
    // Resumen
    echo "╔════════════════════════════════════════════════════════╗\n";
    echo "║          TENANT CREADO EXITOSAMENTE                    ║\n";
    echo "╚════════════════════════════════════════════════════════╝\n\n";
    
    echo "📋 Detalles del Tenant:\n";
    echo "   • Nombre: {$tenant->name}\n";
    echo "   • Dominio: {$tenant->domain}\n";
    echo "   • Base de datos: {$tenant->database_name}\n";
    echo "   • ID: {$tenant->id}\n";
    echo "   • Estado: " . ($tenant->is_active ? 'Activo' : 'Inactivo') . "\n\n";
    
    echo "👤 Credenciales del Administrador:\n";
    echo "   • Nombre: {$user->name}\n";
    echo "   • Email: {$user->email}\n";
    echo "   • Password: {$adminData['password']}\n";
    echo "   • ID Usuario: {$user->id}\n\n";
    
    echo "🔐 Perfil Asignado:\n";
    echo "   • Nombre: {$profile->name}\n";
    echo "   • Permisos: {$activityCount} actividades\n";
    echo "   • ID Perfil: {$profile->id}\n\n";
    
    echo "📝 Próximos pasos:\n";
    echo "   1. Cambiar la contraseña del administrador en el primer login\n";
    echo "   2. Configurar permisos adicionales según necesidad\n";
    echo "   3. Crear usuarios adicionales para el tenant\n";
    echo "   4. Probar el login en: http://admin.minimosca.local/login\n\n";
    
    echo "✅ Proceso completado exitosamente!\n\n";
    
} catch (Exception $e) {
    echo "\n";
    echo "╔════════════════════════════════════════════════════════╗\n";
    echo "║                    ERROR                               ║\n";
    echo "╚════════════════════════════════════════════════════════╝\n\n";
    echo "❌ Error al crear tenant: " . $e->getMessage() . "\n\n";
    
    // Mostrar stack trace en modo desarrollo
    $isDevelopment = (getenv('APP_ENV') === 'development') || 
                     (isset($_SERVER['APP_ENV']) && $_SERVER['APP_ENV'] === 'development') ||
                     true; // Por defecto mostrar en CLI para debugging
    
    if ($isDevelopment) {
        echo "Stack trace:\n";
        echo $e->getTraceAsString() . "\n\n";
        echo "\nArchivo: " . $e->getFile() . "\n";
        echo "Línea: " . $e->getLine() . "\n\n";
    }
    
    exit(1);
}
