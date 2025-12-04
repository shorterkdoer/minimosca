# Guía: Incorporar nuevas actividades al menú

El menú debe reflejar **las actividades disponibles** para el usuario actual, respetando **permisos** y, si aplica, el **tenant actual**.

---

## 1) Definición de entradas del menú

Archivo sugerido: `config/menu.php`

```php
return [
  [
    'label' => 'Dashboard',
    'icon'  => 'home',
    'url'   => '/dashboard',
    'perm'  => null, // público para logueados
  ],
  [
    'label' => 'Clientes',
    'icon'  => 'users',
    'url'   => '/clientes',
    'perm'  => 'clientes.index', // requiere permiso
  ],
  [
    'label' => 'Pedidos',
    'icon'  => 'list',
    'url'   => '/pedidos',
    'perm'  => 'pedidos.index',
    'children' => [
      ['label'=>'Nuevo pedido','url'=>'/pedidos/crear','perm'=>'pedidos.create']
    ]
  ],
  [
    'label' => 'Administración',
    'icon'  => 'settings',
    'perm'  => 'admin.access',
    'children' => [
      ['label'=>'Usuarios','url'=>'/admin/usuarios','perm'=>'usuarios.index'],
      ['label'=>'Roles','url'=>'/admin/roles','perm'=>'roles.index'],
      ['label'=>'Tenants','url'=>'/admin/tenants','perm'=>'tenants.index'],
    ]
  ]
];
```

---

## 2) Render del menú (filtro por permisos)

Helper (pseudocódigo):

```php
function buildMenu(array $items): array {
    $user = user();
    $out = [];
    foreach ($items as $it) {
        $perm = $it['perm'] ?? null;
        if ($perm && !$user->hasPermission($perm)) {
            continue;
        }
        if (!empty($it['children'])) {
            $children = buildMenu($it['children']);
            if (!$children) continue; // si no quedan visibles, ocultar padre
            $it['children'] = $children;
        }
        $out[] = $it;
    }
    return $out;
}
```

En la vista de layout:

```php
$menu = buildMenu(require base_path('config/menu.php'));
foreach ($menu as $item) {
  // render <li> con $item['label'], $item['url'], $item['icon']
}
```

---

## 3) Agregar una **nueva actividad** al menú

1. Crear el **CRUD** o funcionalidad (rutas/controlador/vistas).
2. Definir **permisos** `*.index`, `*.create`, etc. (ver `03-Esquema-de-Permisos.md`).
3. Asignar permisos al/los **roles** adecuados.
4. Agregar la entrada en `config/menu.php` con la clave `perm` que controle visibilidad.

---

## 4) Estados activos y breadcrumbs (opcional)

- Agregar en cada entrada una clave `match` con patrón de ruta para “activo”.
- Generar breadcrumbs leyendo la ruta actual y el árbol de menú.

---

## 5) Checklist

- [ ] Entrada agregada en `config/menu.php`
- [ ] Permiso asociado creado
- [ ] Roles actualizados
- [ ] Render filtra por permisos
