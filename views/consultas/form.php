<?php $this->layout('layouts/app', ['title' => $consulta->id ? 'Editar consultas' : 'Nuevo consultas']) ?>

<h1><?= $consulta->id ? 'Editar' : 'Nuevo' ?> consultas</h1>

<form method="post" action="<?= $consulta->id ? '/consultas/'.$consulta->id : '/consultas' ?>">


    <div class="form-group">
        <label>Paciente id</label>
        <input type="number" name="paciente_id" value="<?= e($consulta->paciente_id) ?>" class="form-control" step="0.01">
    </div>

    <div class="form-group">
        <label>Profesional id</label>
        <input type="number" name="profesional_id" value="<?= e($consulta->profesional_id) ?>" class="form-control" step="0.01">
    </div>

    <div class="form-group">
        <label>Fecha</label>
        <input type="date" name="fecha" value="<?= e($consulta->fecha) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Hora</label>
        <input type="date" name="hora" value="<?= e($consulta->hora) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Estado</label>
        <input type="text" name="estado" value="<?= e($consulta->estado) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Motivo</label>
        <input type="text" name="motivo" value="<?= e($consulta->motivo) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Observaciones</label>
        <textarea name="observaciones" class="form-control"><?= e($consulta->observaciones) ?></textarea>
    </div>


<h2>Detalle: consulta_items</h2>

<table class="table" id="md-detalle">
    <thead>
        <tr>
                <th>Id</th>\n                <th>Practica</th>\n                <th>Cantidad</th>\n                <th>Precio unit</th>\n                <th>Subtotal</th>\n                <th></th>\n        </tr>
    </thead>
    <tbody>
    <?php
        $rows = $items ?? [];
        if (!$rows) $rows = [ [] ];
        foreach (array_values($rows) as $i => $it):
            $cols = array (
  0 => 
  array (
    'name' => 'id',
    'type' => 'int',
    'nullable' => true,
  ),
  1 => 
  array (
    'name' => 'consulta_id',
    'type' => 'int',
    'nullable' => false,
  ),
  2 => 
  array (
    'name' => 'practica',
    'type' => 'varchar(150)',
    'nullable' => false,
  ),
  3 => 
  array (
    'name' => 'cantidad',
    'type' => 'decimal(10',
    'nullable' => false,
  ),
  4 => 
  array (
    'name' => 'precio_unit',
    'type' => 'decimal(12',
    'nullable' => false,
  ),
  5 => 
  array (
    'name' => 'subtotal',
    'type' => 'decimal(12',
    'nullable' => true,
  ),
  6 => 
  array (
    'name' => 'created_at',
    'type' => 'timestamp',
    'nullable' => true,
  ),
  7 => 
  array (
    'name' => 'updated_at',
    'type' => 'timestamp',
    'nullable' => true,
  ),
);
    ?>
        <tr>
        <?php foreach ($cols as $c):
            $name = $c['name'];
            if (in_array($name, ['consulta_id','created_at','updated_at','deleted_at'], true)) continue;
            $type = strtolower($c['type']);
            $value = is_object($it) ? ($it->$name ?? '') : ($it[$name] ?? '');
            if (strpos($type,'text') !== false): ?>
            <td><textarea name="items[<?= $i ?>][<?= $name ?>]" class="form-control"><?= e($value) ?></textarea></td>
        <?php elseif (strpos($type,'tinyint(1)') !== false): ?>
            <td style="text-align:center;"><input type="checkbox" name="items[<?= $i ?>][<?= $name ?>]" value="1" <?= $value ? 'checked' : '' ?>></td>
        <?php else:
            $extra = (strpos($type,'int')!==false || strpos($type,'decimal')!==false || strpos($type,'float')!==false || strpos($type,'double')!==false) ? ' step="0.01"' : '';
        ?>
            <td><input type="text" name="items[<?= $i ?>][<?= $name ?>]" value="<?= e($value) ?>" class="form-control"<?= $extra ?>></td>
        <?php endif; endforeach; ?>
            <td>
                <button type="button" class="btn btn-sm btn-danger md-remove-row">X</button>
                <input type="hidden" name="items[<?= $i ?>][id]" value="<?= e(is_object($it) ? ($it->id ?? '') : '') ?>">
                <input type="hidden" name="items[<?= $i ?>][__delete]" value="">
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<button type="button" id="md-add-row" class="btn btn-secondary">Agregar ítem</button>

<br><br>
<button class="btn btn-primary">Guardar</button>

</form>

<script>
// JS dinámico para agregar / borrar filas detalle
(function() {
    const tbody = document.querySelector('#md-detalle tbody');
    const addBtn = document.getElementById('md-add-row');

    function bindRemoveButtons() {
        tbody.querySelectorAll('.md-remove-row').forEach(btn => {
            btn.onclick = function() {
                const tr = this.closest('tr');
                if (!tr) return;

                const idInput  = tr.querySelector('input[name*="[id]"]');
                const delInput = tr.querySelector('input[name*="__delete"]');

                if (idInput && idInput.value) {
                    // fila existente => marcar delete y ocultar
                    if (delInput) delInput.value = '1';
                    tr.style.display = 'none';
                } else {
                    // fila nueva => eliminar del DOM
                    tr.remove();
                }
            };
        });
    }

    addBtn.addEventListener('click', () => {
        const i = tbody.children.length;
        let html = '            <td><input type="number" name="items[{{i}}][id]" class="form-control" step="0.01"></td>\n            <td><input type="text" name="items[{{i}}][practica]" class="form-control"></td>\n            <td><input type="number" name="items[{{i}}][cantidad]" class="form-control" step="0.01"></td>\n            <td><input type="number" name="items[{{i}}][precio_unit]" class="form-control" step="0.01"></td>\n            <td><input type="number" name="items[{{i}}][subtotal]" class="form-control" step="0.01"></td>\n            <td>\n                <button type="button" class="btn btn-sm btn-danger md-remove-row">X</button>\n                <input type="hidden" name="items[{{i}}][id]" value="">\n                <input type="hidden" name="items[{{i}}][__delete]" value="">\n            </td>\n';
        html = html.replace(/\{\{i\}\}/g, i);

        const tr = document.createElement('tr');
        tr.innerHTML = html;
        tbody.appendChild(tr);
        bindRemoveButtons();
    });

    bindRemoveButtons();
})();
</script>
