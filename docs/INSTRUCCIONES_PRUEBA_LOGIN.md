# Instrucciones para Probar el Fix del Login Loop

## ⚠️ CREDENCIALES CORRECTAS

Según el archivo de migración `storage/migrations/20250103_000000_seed_initial_data.php`, las credenciales correctas son:

```
Email: admin@framework.local
Password: admin123
```

**NOTA IMPORTANTE**: El usuario mencionado originalmente (`admin@minimosca.local`) NO existe en la base de datos. El usuario correcto es `admin@framework.local`.

## Cómo Probar en el Navegador

1. Abrir el navegador y navegar a:
   ```
   http://admin.minimosca.local/login
   ```

2. Ingresar las credenciales:
   - **Email**: `admin@framework.local`
   - **Password**: `admin123`

3. Click en "Iniciar Sesión"

4. **Resultado Esperado**:
   - ✅ Redirección exitosa a `/dashboard`
   - ✅ NO hay loop infinito
   - ✅ El dashboard se muestra correctamente

5. **Si hay problemas**:
   - ❌ Si redirige de vuelta a `/login` → El loop aún existe
   - ❌ Si muestra "Credenciales inválidas" → Verificar que el usuario existe en la BD

## Cambios Implementados

### 1. src/Auth/Auth.php
- ✅ Agregado `session_regenerate_id(true)` para seguridad
- ✅ Agregado `session_write_close()` para forzar guardado de sesión
- ✅ Reinicio de sesión con `initSession()` después del guardado

### 2. src/Http/Response.php
- ✅ Guardado de sesión antes del redirect en `redirect()`
- ✅ Agregado `exit` en `send()` para redirects

### 3. src/Controllers/AuthController.php
- ✅ Doble verificación de guardado de sesión antes del redirect

## Verificar Usuario en Base de Datos

Si necesitas verificar que el usuario existe, ejecuta:

```bash
cd /var/www/minimosca
php -r "
require 'vendor/autoload.php';
\$user = Models\User::where('email', 'admin@framework.local')->first();
if (\$user) {
    echo 'Usuario encontrado: ' . \$user->email . PHP_EOL;
    echo 'Activo: ' . (\$user->is_active ? 'Sí' : 'No') . PHP_EOL;
    echo 'Super Admin: ' . (\$user->is_super_admin ? 'Sí' : 'No') . PHP_EOL;
} else {
    echo 'Usuario NO encontrado' . PHP_EOL;
}
"
```

## Crear Usuario con Email Personalizado (Opcional)

Si prefieres usar `admin@minimosca.local`, puedes crear el usuario ejecutando:

```bash
cd /var/www/minimosca
php -r "
require 'vendor/autoload.php';
\$db = new Database\Connection(require 'config/database.php')['default'];
\$hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
\$db->execute(
    'INSERT INTO users (name, email, password, is_active, is_super_admin, tenant_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())',
    ['Admin Minimosca', 'admin@minimosca.local', \$hashedPassword, 1, 1, 1]
);
echo 'Usuario admin@minimosca.local creado exitosamente' . PHP_EOL;
"
```

## Scripts de Prueba Disponibles

### 1. Test Simple (Recomendado)
```bash
cd /var/www/minimosca
php test-login-simple.php
```

### 2. Test con Curl
```bash
cd /var/www/minimosca
./test-login-curl.sh
```

### 3. Test Completo
```bash
cd /var/www/minimosca
php test-login-fix.php
```

## Solución de Problemas

### Problema: "Credenciales inválidas"
**Causa**: El usuario no existe o la contraseña es incorrecta
**Solución**: 
1. Verificar que usas `admin@framework.local` (no `admin@minimosca.local`)
2. Verificar que el usuario existe en la BD
3. Si es necesario, crear el usuario con el script anterior

### Problema: Loop infinito persiste
**Causa**: Los cambios no se aplicaron correctamente
**Solución**:
1. Verificar que los archivos fueron modificados correctamente
2. Limpiar caché de PHP si existe: `php -r "opcache_reset();"`
3. Reiniciar el servidor web: `sudo systemctl restart apache2`

### Problema: Error 500
**Causa**: Error en el código o configuración
**Solución**:
1. Revisar logs de PHP: `tail -f /var/log/apache2/error.log`
2. Revisar logs de la aplicación: `tail -f storage/logs/php_errors.log`

## Documentación Adicional

- **SOLUCION_LOGIN_LOOP.md** - Documentación técnica completa del fix
- **RESUMEN_CAMBIOS_LOGIN.md** - Resumen de todos los cambios realizados

## Soporte

Si después de seguir estas instrucciones el problema persiste:
1. Verificar los logs de error
2. Asegurarse de que Apache/Nginx está configurado correctamente
3. Verificar permisos de archivos de sesión
4. Verificar que PHP puede escribir en el directorio de sesiones

---

**Última actualización**: 2024
**Framework**: MiniMosca PHP Framework v1.0.0
