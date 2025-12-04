<?php
/**
 * Test script to create a second tenant
 */

require_once __DIR__ . '/vendor/autoload.php';

use Database\Connection;
use Models\Tenant;
use Models\User;
use Models\Profile;

// ============================================
// CLI BOOTSTRAP - No App initialization
// ============================================

// Load database config
$dbConfig = require __DIR__ . '/config/database.php';
$db = new Connection($dbConfig['default']);

// Helper function for CLI context
function app($key = null) {
    global $db;
    if ($key === 'db') {
        return $db;
    }
    return null;
}

// ============================================
// CONFIGURACIÓN - Second Tenant
// ============================================

$tenantData = [
    'name' => 'Acme Corporation',
    'domain' => 'acme',
    'database_name' => 'mm_tenant_acme',
    'is_active' => true
];

$adminData = [
    'name' => 'Jane Smith',
    'email' => 'jane@acme.com',
    'password' => 'Acme2024!'
];

// ============================================
// PROCESO DE CREACIÓN
// ============================================

echo "\n";
echo "╔════════════════════════════════════════════════════════╗\n";
echo "║     TEST: CREACIÓN DE SEGUNDO TENANT                   ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

try {
    // Validar que el dominio no exista
    $existingTenant = Tenant::where('domain', $tenantData['domain'], $db)->first();
    if ($existingTenant) {
        throw new Exception("Ya existe un tenant con el dominio '{$tenantData['domain']}'");
    }
    
    // Validar que el email no exista
    $existingUser = User::where('email', $adminData['email'], $db)->first();
    if ($existingUser) {
        throw new Exception("Ya existe un usuario con el email '{$adminData['email']}'");
    }
    
    // 1. Crear el tenant
    echo "1. Creando tenant '{$tenantData['name']}'...\n";
    
    $tenant = new Tenant($db);
    $tenant->name = $tenantData['name'];
    $tenant->domain = $tenantData['domain'];
    $tenant->database_name = $tenantData['database_name'];
    $tenant->is_active = 1;
    $tenant->save();
    
    echo "   ✓ Tenant creado con ID: {$tenant->id}\n\n";
    
    // 2. Crear usuario administrador
    echo "2. Creando usuario administrador...\n";
    
    $user = new User($db);
    $user->name = $adminData['name'];
    $user->email = $adminData['email'];
    $user->password = password_hash($adminData['password'], PASSWORD_DEFAULT);
    $user->is_active = 1;
    $user->is_super_admin = 0;
    $user->tenant_id = $tenant->id;
    $user->save();
    
    echo "   ✓ Usuario creado con ID: {$user->id}\n\n";
    
    // 3. Crear perfil
    echo "3. Creando perfil de administrador...\n";
    
    $profile = new Profile($db);
    $profile->name = 'Administrador';
    $profile->description = 'Perfil con todos los permisos del tenant';
    $profile->is_active = 1;
    $profile->is_super_admin = 0;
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
    
    // 5. Crear actividades
    echo "5. Creando actividades básicas...\n";
    
    $activities = [
        ['Gestión de Usuarios', 'users', 'Crear, editar y eliminar usuarios', 'admin'],
        ['Gestión de Perfiles', 'profiles', 'Administrar perfiles y permisos', 'admin'],
        ['Gestión de Actividades', 'activities', 'Administrar actividades del sistema', 'admin'],
        ['Gestión de Tenants', 'tenants', 'Administrar organizaciones', 'admin'],
        ['Reportes', 'reports', 'Generar y visualizar reportes', 'reports'],
        ['Configuración', 'config', 'Configuración del sistema', 'config'],
        ['Dashboard', 'dashboard', 'Panel de control principal', 'dashboard'],
        ['Auditoría', 'audit', 'Registro de auditoría del sistema', 'audit'],
    ];
    
    $activityCount = 0;
    foreach ($activities as $activityData) {
        // Código único por tenant
        $uniqueCode = $activityData[1] . '_' . $tenant->id;
        
        $db->execute(
            "INSERT INTO activities (name, code, description, `group`, is_active, tenant_id, created_at, updated_at) 
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            [$activityData[0], $uniqueCode, $activityData[2], $activityData[3], 1, $tenant->id]
        );
        
        $activityId = $db->lastInsertId();
        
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
    echo "║       SEGUNDO TENANT CREADO EXITOSAMENTE               ║\n";
    echo "╚════════════════════════════════════════════════════════╝\n\n";
    
    echo "📋 Detalles del Tenant:\n";
    echo "   • Nombre: {$tenant->name}\n";
    echo "   • Dominio: {$tenant->domain}\n";
    echo "   • ID: {$tenant->id}\n\n";
    
    echo "👤 Credenciales del Administrador:\n";
    echo "   • Nombre: {$user->name}\n";
    echo "   • Email: {$user->email}\n";
    echo "   • Password: {$adminData['password']}\n\n";
    
    echo "✅ Test de repetibilidad exitoso!\n\n";
    
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n\n";
    exit(1);
}
