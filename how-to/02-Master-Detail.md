# Guía: Crear un Master–Detail (Maestro–Detalle)

Ejemplo: `Pedidos` (maestro) y `PedidoItems` (detalle). Cada pedido tiene varios ítems.

---

## 1) Tablas

```sql
CREATE TABLE IF NOT EXISTS pedidos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  total DECIMAL(12,2) DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedido_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  producto VARCHAR(120) NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  precio_unit DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) AS (cantidad * precio_unit) STORED,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

---

## 2) Modelos

`src/Models/Pedido.php`
```php
<?php
namespace Models;

use Database\Model;

class Pedido extends Model
{
    protected string $table = 'pedidos';
    protected array $fillable = ['cliente_id','fecha','total'];

    public function items()
    {
        return $this->hasMany(PedidoItem::class, 'pedido_id', 'id');
    }
}
```

`src/Models/PedidoItem.php`
```php
<?php
namespace Models;

use Database\Model;

class PedidoItem extends Model
{
    protected string $table = 'pedido_items';
    protected array $fillable = ['pedido_id','producto','cantidad','precio_unit'];
}
```

---

## 3) Controlador

`src/Controllers/PedidosController.php`
```php
<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Models\{Pedido, PedidoItem};

class PedidosController
{
    public function index(Request $req, Response $res) {
        $items = Pedido::query()->orderBy('id','DESC')->get();
        return view('pedidos/index', compact('items'));
    }

    public function create(Request $req, Response $res) {
        return view('pedidos/form', ['pedido' => new Pedido(), 'items' => []]);
    }

    public function store(Request $req, Response $res) {
        $data = $req->only(['cliente_id','fecha']);
        $pedido = Pedido::create($data);

        $rows = $req->input('items', []); // array de filas del detalle
        foreach ($rows as $row) {
            if (empty($row['producto'])) { continue; }
            PedidoItem::create([
                'pedido_id'  => $pedido->id,
                'producto'   => $row['producto'],
                'cantidad'   => (float)($row['cantidad'] ?? 1),
                'precio_unit'=> (float)($row['precio_unit'] ?? 0),
            ]);
        }

        $this->recalcularTotal($pedido->id);
        return $res->redirect('/pedidos')->with('ok','Pedido creado');
    }

    public function edit(Request $req, Response $res, $id) {
        $pedido = Pedido::findOrFail($id);
        $items  = $pedido->items()->get();
        return view('pedidos/form', compact('pedido','items'));
    }

    public function update(Request $req, Response $res, $id) {
        $pedido = Pedido::findOrFail($id);
        $pedido->fill($req->only(['cliente_id','fecha']))->save();

        // Sincronizar detalle (simple: borrar y recrear)
        PedidoItem::query()->where('pedido_id',$pedido->id)->delete();
        foreach ($req->input('items', []) as $row) {
            if (empty($row['producto'])) { continue; }
            PedidoItem::create([
                'pedido_id'  => $pedido->id,
                'producto'   => $row['producto'],
                'cantidad'   => (float)($row['cantidad'] ?? 1),
                'precio_unit'=> (float)($row['precio_unit'] ?? 0),
            ]);
        }

        $this->recalcularTotal($pedido->id);
        return $res->redirect('/pedidos')->with('ok','Pedido actualizado');
    }

    public function destroy(Request $req, Response $res, $id) {
        $pedido = Pedido::findOrFail($id);
        $pedido->delete(); // items caen por ON DELETE CASCADE
        return $res->redirect('/pedidos')->with('ok','Pedido eliminado');
    }

    private function recalcularTotal(int $pedidoId): void {
        $suma = PedidoItem::query()
            ->where('pedido_id',$pedidoId)
            ->sum('subtotal');
        Pedido::query()->where('id',$pedidoId)->update(['total' => $suma ?? 0]);
    }
}
```

---

## 4) Rutas

```php
$router->group(['middleware' => Middlewares\AuthMiddleware::class], function($router) {
    $router->get('/pedidos', 'PedidosController@index');
    $router->get('/pedidos/crear', 'PedidosController@create');
    $router->post('/pedidos', 'PedidosController@store');
    $router->get('/pedidos/{id}/editar', 'PedidosController@edit');
    $router->post('/pedidos/{id}', 'PedidosController@update');
    $router->post('/pedidos/{id}/borrar', 'PedidosController@destroy');
});
```

---

## 5) Vista del Form (con filas dinámicas)

`views/pedidos/form.php` (extracto del detalle)

```php
<table id="detalle" class="table">
  <thead>
    <tr><th>Producto</th><th>Cant.</th><th>Precio</th><th></th></tr>
  </thead>
  <tbody>
    <?php $rows = $items ?? []; if (!$rows) $rows=[['producto'=>'','cantidad'=>1,'precio_unit'=>0]]; ?>
    <?php foreach ($rows as $i => $it): ?>
      <tr>
        <td><input name="items[<?= $i ?>][producto]" value="<?= e($it['producto'] ?? $it->producto ?? '') ?>"></td>
        <td><input name="items[<?= $i ?>][cantidad]" type="number" step="0.01" value="<?= e($it['cantidad'] ?? $it->cantidad ?? 1) ?>"></td>
        <td><input name="items[<?= $i ?>][precio_unit]" type="number" step="0.01" value="<?= e($it['precio_unit'] ?? $it->precio_unit ?? 0) ?>"></td>
        <td><button type="button" class="remove">X</button></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<button type="button" id="add-row">Agregar ítem</button>

<script>
document.getElementById('add-row').addEventListener('click', () => {
  const tbody = document.querySelector('#detalle tbody');
  const idx = tbody.children.length;
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td><input name="items[${idx}][producto]"></td>
    <td><input name="items[${idx}][cantidad]" type="number" step="0.01" value="1"></td>
    <td><input name="items[${idx}][precio_unit]" type="number" step="0.01" value="0"></td>
    <td><button type="button" class="remove">X</button></td>`;
  tbody.appendChild(tr);
});
document.addEventListener('click', e => {
  if (e.target.matches('.remove')) e.target.closest('tr').remove();
});
</script>
```

---

## 6) Reglas de integridad

- `ON DELETE CASCADE` para limpiar detalle cuando se borra el maestro.
- Recalcular `total` luego de guardar/editar ítems.
- Validar filas con cantidades y precios > 0.

---

## 7) Checklist

- [ ] Tablas con FK
- [ ] Modelos maestro/detalle
- [ ] Controlador con sincronización del detalle
- [ ] Rutas
- [ ] Vista con filas dinámicas
- [ ] Cálculo de totales
