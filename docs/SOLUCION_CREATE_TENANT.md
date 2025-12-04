# Solución: create-tenant.php Script Fix

## Problema Identificado

El script `create-tenant.php` se colgaba después de mostrar el encabezado inicial. El problema raíz era que el script intentaba inicializar la clase `App` completa, que está diseñada para contexto web y no CLI.

### Causas del Problema:

1. **Inicialización de App**: El uso de `app('db')` disparaba `App::getInstance()` que incluye:
   - Manejo de sesiones (no necesario en CLI)
   - Detección de tenancy desde HTTP request
   - Inicialización de router
   - Manejo de errores para contexto web

2. **Modelos con dependencia de App**: Los modelos llamaban a `App::getInstance()` en su constructor cuando no se pasaba una conexión de base de datos explícita.

## Solución Implementada

### 1. Modificaciones en `create-tenant.php`

Se agregó un bootstrap CLI minimalista que:
- Carga la configuración de base de datos directamente
- Crea una conexión de base de datos sin inicializar App
- Proporciona una función helper `app()` simple para CLI
- Pasa la conexión explícitamente a los modelos

```php
// CLI BOOTSTRAP - No App initialization
$dbConfig = require __DIR__ . '/config/database.php';
$db = new Connection($dbConfig['default']);

function app($key = null) {
    global $db;
    if ($key === 'db') {
        return $db;
    }
    return null;
}
```

### 2. Modificaciones en `src/Models/BaseModel.php`

Se actualizó el constructor y métodos estáticos para:
- Verificar si existe la función global `app()` antes de llamar a `App::getInstance()`
- Aceptar parámetro `$db` opcional en métodos estáticos
- Permitir inyección de dependencias de base de datos

**Cambios clave:**
```php
public function __construct(?Connection $db = null) {
    if ($db) {
        $this->db = $db;
    } elseif (function_exists('app') && app('db')) {
        $this->db = app('db');
    } else {
        $this->db = \Core\App::getInstance()->make('db');
    }
}

public static function where($column, $value, ?Connection $db = null) {
    $instance = new static($db);
    // ... resto del código
}
```

### 3. Correcciones Adicionales

- **Valores booleanos**: Cambiados de `true/false` a `1/0` para compatibilidad con MySQL
- **Códigos de actividad únicos**: Se agregó el `tenant_id` al código para evitar violaciones de constraint UNIQUE
- **Estructura de tabla**: Se corrigió para usar columna `group` en lugar de `url`

## Testing Realizado

### ✅ Tests Exitosos:

1. **Ejecución del Script**
   - ✓ El script se ejecuta sin colgarse
   - ✓ Completa todo el proceso de creación

2. **Verificación de Base de Datos**
   - ✓ Tenant creado correctamente (ID: 5, Domain: "test")
   - ✓ Usuario creado (ID: 4, Email: "admin@test.com")
   - ✓ Perfil creado (ID: 3, Name: "Administrador")
   - ✓ Relación user-profile establecida
   - ✓ 11 actividades creadas para el tenant
   - ✓ 11 permisos asignados al perfil

3. **Test de Repetibilidad**
   - ✓ Segundo tenant creado exitosamente (ID: 7, Domain: "acme")
   - ✓ Usuario y perfil creados correctamente
   - ✓ Actividades y permisos asignados

4. **Validaciones**
   - ✓ Detección de dominios duplicados funciona
   - ✓ Detección de emails duplicados funciona
   - ✓ Manejo de errores apropiado

5. **Verificación de Contraseñas**
   - ✓ Hash de contraseñas correcto
   - ✓ `password_verify()` funciona para ambos usuarios

## Archivos Modificados

### Archivos Principales:
1. **create-tenant.php** - Script principal con bootstrap CLI
2. **src/Models/BaseModel.php** - Soporte para inyección de DB en CLI

### Archivos de Test Creados:
1. **test-create-second-tenant.php** - Test de repetibilidad
2. **test-password-verify.php** - Verificación de hashes de contraseña
3. **test-create-tenant-debug.php** - Debug de creación paso a paso
4. **test-where-debug.php** - Test de método where()

## Resultados de Testing

### Tenant 1 (test):
```
ID: 5
Nombre: Empresa Test
Dominio: test
Base de datos: mm_tenant_test
Usuario: admin@test.com (ID: 4)
Perfil: Administrador (ID: 3)
Actividades: 11
Estado: Activo ✓
```

### Tenant 2 (acme):
```
ID: 7
Nombre: Acme Corporation
Dominio: acme
Base de datos: mm_tenant_acme
Usuario: jane@acme.com (ID: 6)
Perfil: Administrador (ID: 4)
Actividades: 8
Estado: Activo ✓
```

## Uso del Script

### Ejecución:
```bash
php create-tenant.php
```

### Configuración:
Editar las variables en el script antes de ejecutar:

```php
$tenantData = [
    'name' => 'Nombre de la Empresa',
    'domain' => 'dominio',  // único, solo letras minúsculas
    'database_name' => 'mm_tenant_dominio',
    'is_active' => true
];

$adminData = [
    'name' => 'Nombre del Administrador',
    'email' => 'admin@empresa.com',  // único
    'password' => 'ContraseñaSegura123!'
];
```

## Beneficios de la Solución

1. **Sin dependencias web**: El script funciona independientemente del framework web
2. **Reutilizable**: El patrón de bootstrap CLI puede usarse en otros scripts
3. **Mantenible**: Los cambios en BaseModel son retrocompatibles
4. **Robusto**: Validaciones y manejo de errores apropiados
5. **Testeado**: Múltiples tests confirman funcionalidad correcta

## Próximos Pasos Recomendados

1. ✅ Script funciona correctamente
2. ⏭️ Crear script similar para otras operaciones CLI (ej: delete-tenant.php)
3. ⏭️ Considerar crear una clase CLIBootstrap reutilizable
4. ⏭️ Agregar más validaciones (formato de email, complejidad de contraseña)
5. ⏭️ Implementar logging de operaciones

## Notas Técnicas

- **Compatibilidad**: PHP 8.0+
- **Base de datos**: MySQL/MariaDB
- **Framework**: MiniMosca PHP Framework
- **Patrón**: Inyección de dependencias para contexto CLI

---

**Fecha de solución**: 2024
**Estado**: ✅ Completado y testeado
**Versión**: 1.0
