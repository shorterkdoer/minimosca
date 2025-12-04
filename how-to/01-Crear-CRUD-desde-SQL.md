# Guía: Crear un CRUD partiendo de un archivo `.sql`

Esta guía explica cómo generar rápidamente un CRUD cuando ya tenés el **esquema de una tabla** definido en un `.sql`. Está pensada para el framework Minimosca (MVC simple, router propio y vistas con Plates).

> Objetivo de ejemplo: tabla `clientes` con campos básicos.

---

## 1) Preparar el archivo `.sql`

Colocá tu archivo en `database/sql/clientes.sql` con un `CREATE TABLE` idempotente:

```sql
CREATE TABLE IF NOT EXISTS clientes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  email VARCHAR(160) UNIQUE,
  telefono VARCHAR(40),
  activo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

> Si tu tabla ya existe, asegurate de que el archivo use `IF NOT EXISTS` y/o generá un script diferencial `ALTER TABLE` en `database/sql/patches/`.

---

## 2) Ejecutar el SQL (migraciones simples)

Si el proyecto ya tiene un runner de migraciones, agregá un entry para `clientes.sql`. Si no, podés ejecutar desde CLI:

```bash
mysql -h <host> -u <user> -p <database> < database/sql/clientes.sql
```

> Sugerencia: mantené un script `bin/migrate` que ejecute todos los `.sql` en orden.

---

## 3) Crear el **Model**

Archivo: `src/Models/Cliente.php`

```php
<?php
namespace Models;

use Database\Model;

class Cliente extends Model
{
    protected string $table = 'clientes';
    protected string $primaryKey = 'id';

    // Campos de asignación masiva
    protected array $fillable = ['nombre','email','telefono','activo'];

    // (Opcional) Casts simples
    protected array $casts = [
        'id' => 'int',
        'activo' => 'bool',
    ];
}
```

---

## 4) Crear el **Controller**

Archivo: `src/Controllers/ClientesController.php`

```php
<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Models\Cliente;

class ClientesController
{
    // GET /clientes
    public function index(Request $req, Response $res) {
        $items = Cliente::query()->orderBy('id','DESC')->get();
        return view('clientes/index', compact('items'));
    }

    // GET /clientes/crear
    public function create(Request $req, Response $res) {
        return view('clientes/form', ['item' => new Cliente()]);
    }

    // POST /clientes
    public function store(Request $req, Response $res) {
        $data = $req->only(['nombre','email','telefono','activo']);
        $this->validate($data, [
            'nombre' => 'required|min:2',
            'email'  => 'nullable|email',
        ]);
        $item = Cliente::create($data);
        return $res->redirect('/clientes')->with('ok', 'Cliente creado');
    }

    // GET /clientes/{id}/editar
    public function edit(Request $req, Response $res, $id) {
        $item = Cliente::findOrFail($id);
        return view('clientes/form', compact('item'));
    }

    // POST /clientes/{id}
    public function update(Request $req, Response $res, $id) {
        $item = Cliente::findOrFail($id);
        $data = $req->only(['nombre','email','telefono','activo']);
        $this->validate($data, [
            'nombre' => 'required|min:2',
            'email'  => 'nullable|email',
        ]);
        $item->fill($data)->save();
        return $res->redirect('/clientes')->with('ok', 'Cliente actualizado');
    }

    // POST /clientes/{id}/borrar
    public function destroy(Request $req, Response $res, $id) {
        $item = Cliente::findOrFail($id);
        $item->delete();
        return $res->redirect('/clientes')->with('ok', 'Cliente eliminado');
    }

    private function validate(array $data, array $rules) {
        // Reemplazar por tu validador del framework si lo tenés
        if (empty($data['nombre'])) {
            throw new \InvalidArgumentException('El nombre es obligatorio');
        }
    }
}
```

---

## 5) Registrar **Rutas**

En `routes.php`:

```php
$router->group(['middleware' => Middlewares\AuthMiddleware::class], function($router) {
    $router->get('/clientes', 'ClientesController@index')->name('clientes.index');
    $router->get('/clientes/crear', 'ClientesController@create')->name('clientes.create');
    $router->post('/clientes', 'ClientesController@store')->name('clientes.store');
    $router->get('/clientes/{id}/editar', 'ClientesController@edit')->name('clientes.edit');
    $router->post('/clientes/{id}', 'ClientesController@update')->name('clientes.update');
    $router->post('/clientes/{id}/borrar', 'ClientesController@destroy')->name('clientes.destroy');
});
```

---

## 6) Crear **Vistas** (Plates)

`views/clientes/index.php`

```php
<?php $this->layout('layouts/app', ['title' => 'Clientes']) ?>

<h1>Clientes</h1>

<a href="/clientes/crear" class="btn">Nuevo</a>

<table class="table">
  <thead>
    <tr><th>ID</th><th>Nombre</th><th>Email</th><th>Teléfono</th><th>Activo</th><th></th></tr>
  </thead>
  <tbody>
    <?php foreach ($items as $c): ?>
    <tr>
      <td><?= $c->id ?></td>
      <td><?= e($c->nombre) ?></td>
      <td><?= e($c->email) ?></td>
      <td><?= e($c->telefono) ?></td>
      <td><?= $c->activo ? 'Sí' : 'No' ?></td>
      <td>
        <a href="/clientes/<?= $c->id ?>/editar">Editar</a>
        <form action="/clientes/<?= $c->id ?>/borrar" method="post" style="display:inline">
          <button onclick="return confirm('¿Borrar?')">Borrar</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
```

`views/clientes/form.php`

```php
<?php $this->layout('layouts/app', ['title' => $item->id ? 'Editar cliente' : 'Nuevo cliente']) ?>

<h1><?= $item->id ? 'Editar' : 'Nuevo' ?> cliente</h1>

<form method="post" action="<?= $item->id ? '/clientes/'.$item->id : '/clientes' ?>">
  <label>Nombre</label>
  <input type="text" name="nombre" value="<?= e($item->nombre) ?>" required />

  <label>Email</label>
  <input type="email" name="email" value="<?= e($item->email) ?>" />

  <label>Teléfono</label>
  <input type="text" name="telefono" value="<?= e($item->telefono) ?>" />

  <label>Activo</label>
  <input type="checkbox" name="activo" value="1" <?= $item->activo ? 'checked' : '' ?> />

  <button>Guardar</button>
</form>
```

---

## 7) Permisos y Menú (vistazo rápido)

- Ver **Permisos** en `03-Esquema-de-Permisos.md`.
- Agregar al **menú** en `05-Actividades-en-el-Menú.md`.

---

## 8) Checklist

- [ ] SQL aplicado
- [ ] Modelo creado
- [ ] Controlador CRUD
- [ ] Rutas protegidas
- [ ] Vistas
- [ ] Permisos de la actividad
- [ ] Entrada de menú
