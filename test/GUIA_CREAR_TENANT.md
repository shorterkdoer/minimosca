# Guía para Crear un Nuevo Tenant

Esta guía explica cómo crear un nuevo tenant (empresa/organización) en el sistema MiniMosca PHP Framework.

## ¿Qué es un Tenant?

Un **tenant** es una organización o empresa independiente dentro del sistema multi-tenant. Cada tenant tiene:
- Su propia base de datos (o esquema)
- Sus propios usuarios
- Sus propios perfiles y permisos
- Su propia configuración

## Métodos para Crear un Tenant

### Método 1: Usando PHP Script (Recomendado)

Crea un archivo `create-tenant.php` en la raíz del proyecto:

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';

use Database\Connection;
use Models\Tenant;
use Models\User;
use Models\Profile;

// Configuración del nuevo tenant
$tenantData = [
    'name' => 'Mi Nueva Empresa',
    'domain' => 'minueva',  // Subdominio o identificador único
    'database_name' => 'framework_tenant_minueva',
    'is_active' => true
];

// Datos del usuario administrador del tenant
$adminData = [
    'name' => 'Administrador Empresa',
    'email' => 'admin@minueva.com',
    'password' => 'password123'  // Cambiar por una contraseña segura
];

try {
    // 1. Crear el tenant
    echo "Creando tenant '{$tenantData['name']}'...\n";
    
    $tenant = new Tenant();
    $tenant->name = $tenantData['name'];
    $tenant->domain = $tenantData['domain'];
    $tenant->database_name = $tenantData['database_name'];
    $tenant->is_active = $tenantData['is_active'];
    $tenant->save();
    
    echo "✓ Tenant creado con ID: {$tenant->id}\n";
    
    // 2. Crear usuario administrador del tenant
    echo "Creando usuario administrador...\n";
    
    $user = new User();
    $user->name = $adminData['name'];
    $user->email = $adminData['email'];
    $user->password = password_hash($adminData['password'], PASSWORD_DEFAULT);
    $user->is_active = true;
    $user->is_super_admin = false;  // Admin del tenant, no super admin
    $user->tenant_id = $tenant->id;
    $user->save();
    
    echo "✓ Usuario creado con ID: {$user->id}\n";
    
    // 3. Crear perfil de administrador para el tenant
    echo "Creando perfil de administrador...\n";
    
    $profile = new Profile();
    $profile->name = 'Administrador';
    $profile->description = 'Perfil con todos los permisos del tenant';
    $profile->is_active = true;
    $profile->is_super_admin = false;
    $profile->tenant_id = $tenant->id;
    $profile->save();
    
    echo "✓ Perfil creado con ID: {$profile->id}\n";
    
    // 4. Asignar perfil al usuario
    echo "Asignando perfil al usuario...\n";
    
    $db = app('db');
    $db->execute(
        "INSERT INTO user_profiles (user_id, profile_id, tenant_id, is_active, created_at, updated_at) 
         VALUES (?, ?, ?, ?, NOW(), NOW())",
        [$user->id, $profile->id, $tenant->id, 1]
    );
    
    echo "✓ Perfil asignado correctamente\n";
    
    // 5. Crear actividades básicas para el tenant
    echo "Creando actividades básicas...\n";
    
    $activities = [
        ['Dashboard - Ver', 'dashboard.view', 'Acceder al dashboard', 'dashboard'],
        ['Usuarios - Ver', 'users.view', 'Ver listado de usuarios', 'users'],
        ['Usuarios - Crear', 'users.create', 'Crear nuevos usuarios', 'users'],
        ['Usuarios - Editar', 'users.edit', 'Editar usuarios', 'users'],
        ['Reportes - Ver', 'reports.view', 'Ver reportes', 'reports'],
    ];
    
    foreach ($activities as $activityData) {
        $db->execute(
            "INSERT INTO activities (name, code, description, `group`, is_active, tenant_id, created_at, updated_at) 
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            [$activityData[0], $activityData[1], $activityData[2], $activityData[3], 1, $tenant->id]
        );
        
        $activityId = $db->lastInsertId();
        
        // Asignar actividad al perfil de administrador
        $db->execute(
            "INSERT INTO profile_activities (profile_id, activity_id, created_at, updated_at) 
             VALUES (?, ?, NOW(), NOW())",
            [$profile->id, $activityId]
        );
    }
    
    echo "✓ Actividades creadas y asignadas\n\n";
    
    // Resumen
    echo "╔════════════════════════════════════════════════════════╗\n";
    echo "║          TENANT CREADO EXITOSAMENTE                    ║\n";
    echo "╚════════════════════════════════════════════════════════╝\n\n";
    echo "Detalles del Tenant:\n";
    echo "  - Nombre: {$tenant->name}\n";
    echo "  - Dominio: {$tenant->domain}\n";
    echo "  - Base de datos: {$tenant->database_name}\n";
    echo "  - ID: {$tenant->id}\n\n";
    echo "Credenciales del Administrador:\n";
    echo "  - Email: {$user->email}\n";
    echo "  - Password: {$adminData['password']}\n";
    echo "  - ID Usuario: {$user->id}\n\n";
    echo "Próximos pasos:\n";
    echo "  1. Cambiar la contraseña del administrador\n";
    echo "  2. Configurar permisos adicionales según necesidad\n";
    echo "  3. Crear usuarios adicionales para el tenant\n";
    
} catch (Exception $e) {
    echo "✗ Error al crear tenant: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
```

**Ejecutar el script:**
```bash
cd /var/www/minimosca
php create-tenant.php
```

### Método 2: Usando SQL Directo

```sql
-- 1. Crear el tenant
INSERT INTO tenants (name, domain, database_name, is_active, created_at, updated_at) 
VALUES ('Mi Nueva Empresa', 'minueva', 'framework_tenant_minueva', 1, NOW(), NOW());

SET @tenant_id = LAST_INSERT_ID();

-- 2. Crear usuario administrador
INSERT INTO users (name, email, password, is_active, is_super_admin, tenant_id, created_at, updated_at) 
VALUES (
    'Administrador Empresa', 
    'admin@minueva.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',  -- password: password
    1, 
    0, 
    @tenant_id, 
    NOW(), 
    NOW()
);

SET @user_id = LAST_INSERT_ID();

-- 3. Crear perfil de administrador
INSERT INTO profiles (name, description, is_active, is_super_admin, tenant_id, created_at, updated_at) 
VALUES ('Administrador', 'Perfil con todos los permisos', 1, 0, @tenant_id, NOW(), NOW());

SET @profile_id = LAST_INSERT_ID();

-- 4. Asignar perfil al usuario
INSERT INTO user_profiles (user_id, profile_id, tenant_id, is_active, created_at, updated_at) 
VALUES (@user_id, @profile_id, @tenant_id, 1, NOW(), NOW());

-- 5. Crear actividades básicas
INSERT INTO activities (name, code, description, `group`, is_active, tenant_id, created_at, updated_at) 
VALUES 
    ('Dashboard - Ver', 'dashboard.view', 'Acceder al dashboard', 'dashboard', 1, @tenant_id, NOW(), NOW()),
    ('Usuarios - Ver', 'users.view', 'Ver usuarios', 'users', 1, @tenant_id, NOW(), NOW()),
    ('Usuarios - Crear', 'users.create', 'Crear usuarios', 'users', 1, @tenant_id, NOW(), NOW());

-- 6. Asignar actividades al perfil (ajustar IDs según corresponda)
INSERT INTO profile_activities (profile_id, activity_id, created_at, updated_at)
SELECT @profile_id, id, NOW(), NOW()
FROM activities 
WHERE tenant_id = @tenant_id;
```

**Ejecutar SQL:**
```bash
mysql -u root -p minimosca < create-tenant.sql
```

### Método 3: Usando la Consola PHP Interactiva

```bash
cd /var/www/minimosca
php console.php
```

Luego ejecutar:
```php
// Crear tenant
$tenant = new Models\Tenant();
$tenant->name = 'Mi Nueva Empresa';
$tenant->domain = 'minueva';
$tenant->database_name = 'framework_tenant_minueva';
$tenant->is_active = true;
$tenant->save();

// Crear usuario
$user = new Models\User();
$user->name = 'Admin Empresa';
$user->email = 'admin@minueva.com';
$user->password = password_hash('password123', PASSWORD_DEFAULT);
$user->is_active = true;
$user->tenant_id = $tenant->id;
$user->save();

echo "Tenant creado con ID: {$tenant->id}\n";
echo "Usuario creado con ID: {$user->id}\n";
```

## Estructura de un Tenant

### Campos de la Tabla `tenants`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT | ID único del tenant |
| `name` | VARCHAR(255) | Nombre de la empresa/organización |
| `domain` | VARCHAR(100) | Subdominio o identificador único |
| `database_name` | VARCHAR(100) | Nombre de la base de datos del tenant |
| `is_active` | BOOLEAN | Si el tenant está activo |
| `created_at` | TIMESTAMP | Fecha de creación |
| `updated_at` | TIMESTAMP | Fecha de última actualización |

### Convenciones de Nombres

- **Domain**: Usar minúsculas, sin espacios, sin caracteres especiales
  - ✅ Correcto: `empresa`, `minueva`, `acme-corp`
  - ❌ Incorrecto: `Mi Empresa`, `empresa@123`, `Empresa Nueva`

- **Database Name**: Prefijo `framework_tenant_` + domain
  - ✅ Correcto: `framework_tenant_empresa`, `framework_tenant_minueva`
  - ❌ Incorrecto: `empresa_db`, `tenant_empresa`

## Verificar Tenant Creado

### Opción 1: Consulta SQL
```bash
mysql -u root -p -e "USE minimosca; SELECT id, name, domain, is_active FROM tenants;"
```

### Opción 2: Script PHP
```bash
php -r "require 'vendor/autoload.php'; \$tenants = Models\Tenant::all(); foreach(\$tenants as \$t) { echo \$t->id . ' - ' . \$t->name . ' (' . \$t->domain . ')' . PHP_EOL; }"
```

## Probar Login con el Nuevo Tenant

1. Ir a: `http://admin.minimosca.local/login`
2. Ingresar credenciales del usuario creado
3. Seleccionar el tenant en el dropdown (si está disponible)
4. Iniciar sesión

## Gestión de Tenants

### Listar Todos los Tenants
```php
<?php
require 'vendor/autoload.php';

$tenants = Models\Tenant::all();

echo "Tenants en el sistema:\n";
echo str_repeat("-", 80) . "\n";
printf("%-5s %-30s %-20s %-10s\n", "ID", "Nombre", "Dominio", "Activo");
echo str_repeat("-", 80) . "\n";

foreach ($tenants as $tenant) {
    printf(
        "%-5d %-30s %-20s %-10s\n",
        $tenant->id,
        $tenant->name,
        $tenant->domain,
        $tenant->is_active ? 'Sí' : 'No'
    );
}
```

### Desactivar un Tenant
```php
<?php
require 'vendor/autoload.php';

$tenantId = 3; // ID del tenant a desactivar

$tenant = Models\Tenant::find($tenantId);
if ($tenant) {
    $tenant->is_active = false;
    $tenant->save();
    echo "Tenant '{$tenant->name}' desactivado\n";
} else {
    echo "Tenant no encontrado\n";
}
```

### Eliminar un Tenant (Con Precaución)
```php
<?php
require 'vendor/autoload.php';

$tenantId = 3; // ID del tenant a eliminar

$db = app('db');

// Eliminar en orden para respetar foreign keys
$db->execute("DELETE FROM profile_activities WHERE profile_id IN (SELECT id FROM profiles WHERE tenant_id = ?)", [$tenantId]);
$db->execute("DELETE FROM user_profiles WHERE tenant_id = ?", [$tenantId]);
$db->execute("DELETE FROM activities WHERE tenant_id = ?", [$tenantId]);
$db->execute("DELETE FROM profiles WHERE tenant_id = ?", [$tenantId]);
$db->execute("DELETE FROM users WHERE tenant_id = ?", [$tenantId]);
$db->execute("DELETE FROM tenants WHERE id = ?", [$tenantId]);

echo "Tenant eliminado completamente\n";
```

## Mejores Prácticas

1. **Siempre crear un usuario administrador** para cada tenant
2. **Usar contraseñas seguras** y cambiarlas después del primer login
3. **Documentar los tenants creados** con sus propósitos
4. **Hacer backup** antes de eliminar tenants
5. **Validar el dominio** para evitar duplicados
6. **Asignar permisos apropiados** según el rol del tenant

## Troubleshooting

### Error: "Duplicate entry for key 'domain'"
**Causa**: Ya existe un tenant con ese dominio
**Solución**: Usar un dominio diferente

### Error: "Cannot add foreign key constraint"
**Causa**: El tenant_id no existe
**Solución**: Verificar que el tenant fue creado correctamente

### Usuario no puede iniciar sesión
**Causa**: Usuario no tiene perfil asignado o tenant inactivo
**Solución**: 
1. Verificar que `is_active = 1` en el tenant
2. Verificar que el usuario tiene un perfil asignado en `user_profiles`

## Scripts Útiles

Todos los scripts mencionados están disponibles en:
- `create-tenant.php` - Script completo para crear tenant
- `list-tenants.php` - Listar todos los tenants
- `deactivate-tenant.php` - Desactivar un tenant

---

**Documentación**: MiniMosca PHP Framework v1.0.0  
**Última actualización**: 2024
