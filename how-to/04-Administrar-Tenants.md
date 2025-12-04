# Guía: Administración de Tenants (Multi-tenant)

Esta guía explica cómo el **admin de la plataforma** puede crear y gestionar **tenants** (organizaciones), usuarios y roles dentro de cada tenant.

---

## 1) Conceptos

- **Tenant**: organización o instancia lógica (ej. empresa A, empresa B).
- **Usuarios**: pueden pertenecer a uno o varios tenants (según tu modelo).
- **Roles y permisos**: se asignan por tenant cuando corresponda.

---

## 2) Tablas sugeridas

```sql
CREATE TABLE IF NOT EXISTS tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(160) NOT NULL,
  slug VARCHAR(120) UNIQUE NOT NULL,
  dominio VARCHAR(160) NULL,
  activo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS tenant_user (
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NULL,
  PRIMARY KEY (tenant_id, user_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
```

> Si tu modelo de roles es por-tenant, `role_id` en `tenant_user` es válido. Alternativamente, gestioná roles en `user_role` con `tenant_id`.

---

## 3) TenancyManager

`src/Core/TenancyManager.php` (responsable de determinar tenant por **subdominio** o **dominio** y fijarlo en el contexto de la request).

Pseudocódigo:

```php
class TenancyManager
{
    public function resolveFromRequest(Request $req): ?Tenant {
        $host = $req->host();
        // 1) match por dominio exacto
        $tenant = Tenant::where('dominio', $host)->first();
        if ($tenant) return $tenant;
        // 2) subdominio: acme.midominio.com -> acme
        $sub = $this->extractSubdomain($host);
        return $sub ? Tenant::where('slug',$sub)->first() : null;
    }

    public function setCurrent(Tenant $t = null): void { app()->set('tenant', $t); }
    public function current(): ?Tenant { return app('tenant'); }
}
```

Middleware global (early):

```php
$tenant = app('tenancy')->resolveFromRequest($request);
app('tenancy')->setCurrent($tenant);
```

---

## 4) Panel de administración (super admin global)

Rutas típicas (solo super admin):

```php
$router->group(['prefix' => '/admin', 'middleware' => Middlewares\PermissionMiddleware::class], function($router) {
    $router->get('/tenants', 'Admin\TenantsController@index');      // listar
    $router->get('/tenants/crear', 'Admin\TenantsController@create');
    $router->post('/tenants', 'Admin\TenantsController@store');
    $router->get('/tenants/{id}/editar', 'Admin\TenantsController@edit');
    $router->post('/tenants/{id}', 'Admin\TenantsController@update');
    $router->post('/tenants/{id}/borrar', 'Admin\TenantsController@destroy');
});
```

Controlador (resumen de responsabilidades):
- Crear/editar **tenant**.
- Gestionar **usuarios del tenant** (alta, invitación, reset de clave).
- Asignar **roles** a usuarios dentro del tenant.
- Activar/desactivar tenant.

---

## 5) Alcance de datos por tenant

- Strategy A (más simple): **columna `tenant_id`** en cada tabla de negocio. Todos los `SELECT/INSERT/UPDATE` filtran por `tenant_id = currentTenantId()`.
- Strategy B: **database por tenant** (requiere resolver conexión por tenant en runtime).
- Strategy C: **schema por tenant** (MySQL no aplica igual; en Postgres sí).

Para A, en el **Model** base:

```php
protected function applyTenantScope($query) {
    if ($t = app('tenancy')->current()) {
        $query->where($this->table.'.tenant_id', $t->id);
    }
}
```

Y en `create()` fijar `tenant_id` por defecto si no vino.

---

## 6) Gestión de usuarios y roles dentro del tenant

- Alta de usuario → asociar en `tenant_user` con rol.
- Cambios de rol → actualizar `tenant_user.role_id` (o `user_role` con `tenant_id`).
- Desactivar usuario en un tenant → flag en pivot o eliminación suave.

---

## 7) Seguridad

- El **super admin global** puede ver/gestionar todos los tenants.
- Los **admins de tenant** solo gestionan su propio tenant (usuarios, roles, datos).
- Middleware que verifique que `user()->belongsTo(currentTenant)` antes de acceder.

---

## 8) Checklist

- [ ] TenancyManager funcional y cargado al inicio
- [ ] Modelo de datos (tenants + pivots)
- [ ] Panel CRUD de tenants (solo super admin)
- [ ] Alcance de datos por tenant en modelos
- [ ] Gestión de usuarios/roles por tenant
