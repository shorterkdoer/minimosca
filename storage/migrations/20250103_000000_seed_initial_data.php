<?php
use Database\Migration;

class Migration_20250103_000000_Seed_Initial_Data extends Migration {
    public function up() {
        // 1. Crear tenant por defecto
        $this->connection->execute(
            "INSERT INTO tenants (name, domain, database_name, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
            ['Tenant Principal', 'default', 'framework_tenant_default', 1]
        );
        
        $tenantId = $this->connection->lastInsertId();

        // 2. Crear usuario super administrador
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $this->connection->execute(
            "INSERT INTO users (name, email, password, is_active, is_super_admin, tenant_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            ['Administrador', 'admin@framework.local', $hashedPassword, 1, 1, $tenantId]
        );
        
        $userId = $this->connection->lastInsertId();

        // 3. Crear perfil de administrador
        $this->connection->execute(
            "INSERT INTO profiles (name, description, is_active, is_super_admin, tenant_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())",
            ['Administrador', 'Perfil con todos los permisos del sistema', 1, 1, $tenantId]
        );
        
        $profileId = $this->connection->lastInsertId();

        // 4. Asignar perfil al usuario
/*
        $this->connection->execute(
            "INSERT INTO user_profiles (user_id, profile_id, tenant_id, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
            [$userId, $profileId, $tenantId, true]
        );
*/
    
    // En la sección de asignación de perfiles, usar el modelo UserProfile
        $this->connection->execute(
            "INSERT INTO user_profiles (user_id, profile_id, tenant_id, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
            [$userId, $profileId, $tenantId, 1]
        );
        // 5. Crear actividades básicas del sistema
        $activities = [
            // Actividades globales del sistema
            ['Gestión de Usuarios - Ver', 'users.view', 'Ver listado de usuarios', 'users'],
            ['Gestión de Usuarios - Crear', 'users.create', 'Crear nuevos usuarios', 'users'],
            ['Gestión de Usuarios - Editar', 'users.edit', 'Editar usuarios existentes', 'users'],
            ['Gestión de Usuarios - Eliminar', 'users.delete', 'Eliminar usuarios', 'users'],
            
            ['Gestión de Perfiles - Ver', 'profiles.view', 'Ver listado de perfiles', 'profiles'],
            ['Gestión de Perfiles - Crear', 'profiles.create', 'Crear nuevos perfiles', 'profiles'],
            ['Gestión de Perfiles - Editar', 'profiles.edit', 'Editar perfiles existentes', 'profiles'],
            ['Gestión de Perfiles - Eliminar', 'profiles.delete', 'Eliminar perfiles', 'profiles'],
            
            ['Gestión de Actividades - Ver', 'activities.view', 'Ver listado de actividades', 'activities'],
            ['Gestión de Actividades - Asignar', 'activities.assign', 'Asignar actividades a perfiles', 'activities'],
            
            // Actividades de administración
            ['Dashboard - Ver', 'dashboard.view', 'Acceder al dashboard', 'dashboard'],
            ['Reportes - Ver', 'reports.view', 'Ver reportes del sistema', 'reports'],
            ['Configuración - Ver', 'settings.view', 'Ver configuración del sistema', 'settings'],
            ['Configuración - Editar', 'settings.edit', 'Editar configuración del sistema', 'settings'],
        ];

        foreach ($activities as $activity) {
            $this->connection->execute(
                "INSERT INTO activities (name, code, description, `group`, is_active, tenant_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
                [$activity[0], $activity[1], $activity[2], $activity[3], 1, $tenantId]
            );
            
            $activityId = $this->connection->lastInsertId();
            
            // Asignar todas las actividades al perfil de administrador
            $this->connection->execute(
                "INSERT INTO profile_activities (profile_id, activity_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())",
                [$profileId, $activityId]
            );
        }

        // 6. Crear tenant de ejemplo para desarrollo
        $this->connection->execute(
            "INSERT INTO tenants (name, domain, database_name, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
            ['Empresa Ejemplo', 'ejemplo', 'framework_tenant_ejemplo', 1]
        );
        
        $tenantEjemploId = $this->connection->lastInsertId();

        // 7. Crear usuario para el tenant de ejemplo
        $this->connection->execute(
            "INSERT INTO users (name, email, password, is_active, is_super_admin, tenant_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            ['Usuario Ejemplo', 'usuario@ejemplo.local', $hashedPassword, 1, 0, $tenantEjemploId]
        );

        echo "✅ Datos iniciales insertados correctamente\n";
        echo "👤 Usuario super administrador creado:\n";
        echo "   Email: admin@framework.local\n";
        echo "   Password: admin123\n";
        echo "   Tenant: Tenant Principal\n";
    }

    public function down() {
        // Eliminar todos los datos en orden inverso
        $this->connection->execute("DELETE FROM profile_activities");
        $this->connection->execute("DELETE FROM user_profiles");
        $this->connection->execute("DELETE FROM activities");
        $this->connection->execute("DELETE FROM profiles");
        $this->connection->execute("DELETE FROM users");
        $this->connection->execute("DELETE FROM tenants");
        $this->connection->execute("DELETE FROM login_logs");
        
        echo "🗑️  Todos los datos iniciales fueron eliminados\n";
    }
}