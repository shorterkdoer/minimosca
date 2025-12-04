<?php
/**
 * Script para listar todos los tenants del sistema
 * 
 * Uso: php list-tenants.php
 */

require_once __DIR__ . '/vendor/autoload.php';

use Models\Tenant;
use Models\User;

echo "\n";
echo "╔════════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                        LISTADO DE TENANTS                                      ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════════╝\n\n";

try {
    $tenants = Tenant::all();
    
    if ($tenants->count() === 0) {
        echo "No hay tenants registrados en el sistema.\n\n";
        exit(0);
    }
    
    echo "Total de tenants: " . $tenants->count() . "\n\n";
    echo str_repeat("─", 100) . "\n";
    printf("%-5s %-30s %-20s %-30s %-10s %-10s\n", 
        "ID", "Nombre", "Dominio", "Base de Datos", "Activo", "Usuarios"
    );
    echo str_repeat("─", 100) . "\n";
    
    foreach ($tenants as $tenant) {
        // Contar usuarios del tenant
        $userCount = User::where('tenant_id', $tenant->id)->count();
        
        printf(
            "%-5d %-30s %-20s %-30s %-10s %-10d\n",
            $tenant->id,
            substr($tenant->name, 0, 28) . (strlen($tenant->name) > 28 ? '..' : ''),
            $tenant->domain,
            substr($tenant->database_name, 0, 28) . (strlen($tenant->database_name) > 28 ? '..' : ''),
            $tenant->is_active ? '✓ Sí' : '✗ No',
            $userCount
        );
    }
    
    echo str_repeat("─", 100) . "\n\n";
    
    // Mostrar detalles adicionales si se solicita
    if (isset($argv[1]) && $argv[1] === '--detailed') {
        echo "\n📋 DETALLES POR TENANT:\n\n";
        
        foreach ($tenants as $tenant) {
            echo "┌" . str_repeat("─", 78) . "┐\n";
            echo "│ Tenant ID: {$tenant->id} - {$tenant->name}" . str_repeat(" ", 78 - strlen("│ Tenant ID: {$tenant->id} - {$tenant->name}")) . "│\n";
            echo "├" . str_repeat("─", 78) . "┤\n";
            echo "│ Dominio: {$tenant->domain}" . str_repeat(" ", 78 - strlen("│ Dominio: {$tenant->domain}")) . "│\n";
            echo "│ Base de datos: {$tenant->database_name}" . str_repeat(" ", 78 - strlen("│ Base de datos: {$tenant->database_name}")) . "│\n";
            echo "│ Estado: " . ($tenant->is_active ? 'Activo' : 'Inactivo') . str_repeat(" ", 78 - strlen("│ Estado: " . ($tenant->is_active ? 'Activo' : 'Inactivo'))) . "│\n";
            echo "│ Creado: {$tenant->created_at}" . str_repeat(" ", 78 - strlen("│ Creado: {$tenant->created_at}")) . "│\n";
            
            // Listar usuarios del tenant
            $users = User::where('tenant_id', $tenant->id)->get();
            echo "│" . str_repeat(" ", 78) . "│\n";
            echo "│ Usuarios ({$users->count()}):" . str_repeat(" ", 78 - strlen("│ Usuarios ({$users->count()}):")) . "│\n";
            
            if ($users->count() > 0) {
                foreach ($users as $user) {
                    $userInfo = "  • {$user->name} ({$user->email})";
                    if ($user->is_super_admin) {
                        $userInfo .= " [SUPER ADMIN]";
                    }
                    echo "│ " . substr($userInfo, 0, 76) . str_repeat(" ", 77 - strlen(substr($userInfo, 0, 76))) . "│\n";
                }
            } else {
                echo "│   (Sin usuarios)" . str_repeat(" ", 78 - strlen("│   (Sin usuarios)")) . "│\n";
            }
            
            echo "└" . str_repeat("─", 78) . "┘\n\n";
        }
    } else {
        echo "💡 Tip: Usa 'php list-tenants.php --detailed' para ver más información\n\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error al listar tenants: " . $e->getMessage() . "\n\n";
    exit(1);
}
