# Guía: Esquema de permisos por actividad

El objetivo es definir **quién puede ver/crear/editar/borrar** en cada actividad (ruta/funcionalidad). Se propone un modelo simple de **Roles → Permisos → Actividades** con soporte opcional por Tenant.

---

## 1) Estructura de tablas sugerida

```sql
CREATE TABLE IF NOT EXISTS roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  slug VARCHAR(80) UNIQUE NOT NULL,
  is_super_admin TINYINT(1) DEFAULT 0
);

CREATE TABLE IF NOT EXISTS permisos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  clave VARCHAR(120) UNIQUE NOT NULL, -- p.ej: clientes.index, clientes.create
  descripcion VARCHAR(160) NULL
);

CREATE TABLE IF NOT EXISTS role_permiso (
  role_id INT UNSIGNED NOT NULL,
  permiso_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permiso_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_role (
  user_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NULL, -- si hay multi-tenant
  PRIMARY KEY (user_id, role_id, tenant_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);
```

---

## 2) Convención de permisos

- **Una actividad = 1..N permisos** (listar, ver, crear, editar, borrar).
- Claves recomendadas:
  - `clientes.index`
  - `clientes.create`
  - `clientes.edit`
  - `clientes.delete`
- Para vistas de sólo lectura podés usar `clientes.view`.

---

## 3) Middleware de autorización

`src/Middlewares/PermissionMiddleware.php`

```php
<?php
namespace Middlewares;

use Http\{Request, Response};

class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(private string $permisoClave) {}

    public function handle(Request $req, Response $res, callable $next) {
        $auth = app('auth');
        $user = $auth->user();

        if (!$user) {
            return $res->redirect('/login');
        }
        if ($user->is_super_admin) {
            return $next($req, $res);
        }
        if (!$user->hasPermission($this->permisoClave)) {
            return $res->setStatusCode(403)->setContent('Acceso denegado');
        }
        return $next($req, $res);
    }
}
```

> La inyección del `permisoClave` puede resolverse al registrar la ruta, p.ej. `$router->get('/clientes', 'ClientesController@index')->middleware(new PermissionMiddleware('clientes.index'));`

---

## 4) Helper en el **User**

`src/Models/User.php` (extracto)

```php
public function roles()   { return $this->belongsToMany(Role::class, 'user_role', 'user_id', 'role_id'); }
public function permisos()
{
    // Agregar cache si es necesario
    return $this->roles()->flatMap(fn($r) => $r->permisos()->pluck('clave'))->unique();
}

public function hasPermission(string $clave): bool
{
    if ($this->is_super_admin) return true;
    return in_array($clave, $this->permisos()->all(), true);
}
```

---

## 5) Registro de permisos por actividad (seed)

```php
INSERT INTO permisos (clave, descripcion) VALUES
('clientes.index','Listar clientes'),
('clientes.create','Crear clientes'),
('clientes.edit','Editar clientes'),
('clientes.delete','Eliminar clientes');
```

Asociación a roles (ejemplo):
- `admin` → todos los permisos
- `operador` → `index`, `create`, `edit`
- `consulta` → `index`

---

## 6) Uso en vistas/menú

Renderizar u ocultar botones según permisos:

```php
<?php if (user()->hasPermission('clientes.create')): ?>
  <a href="/clientes/crear" class="btn">Nuevo</a>
<?php endif; ?>
```

En el menú, filtrar entradas por permiso (ver guía `05-Actividades-en-el-Menú.md`).

---

## 7) Checklist

- [ ] Tablas de roles y permisos
- [ ] Helper `hasPermission()`
- [ ] Middleware de permiso
- [ ] Seeds de permisos por actividad
- [ ] Vistas y menú respetan permisos
