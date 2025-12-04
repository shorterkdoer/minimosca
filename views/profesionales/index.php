<?php $this->layout('layouts/app', ['title' => 'profesionales']) ?>

<h1>profesionales</h1>

<a href="/profesionales/crear" class="btn btn-primary">Nuevo</a>

<table class="table">
    <thead>
        <tr>
            <th>id</th>
            <th>nombre</th>
            <th>matricula</th>
            <th>especialidad_id</th>
            <th>email</th>
            <th>telefono</th>
            <th>created_at</th>
            <th>updated_at</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($profesionales as $profesionale): ?>
        <tr>
            <td><?= e($profesionale->id) ?></td>
            <td><?= e($profesionale->nombre) ?></td>
            <td><?= e($profesionale->matricula) ?></td>
            <td><?= e($profesionale->especialidad_id) ?></td>
            <td><?= e($profesionale->email) ?></td>
            <td><?= e($profesionale->telefono) ?></td>
            <td><?= e($profesionale->created_at) ?></td>
            <td><?= e($profesionale->updated_at) ?></td>
            <td>
                <a href="/profesionales/<?= $profesionale->id ?>/editar">Editar</a>
                <form action="/profesionales/<?= $profesionale->id ?>/borrar" method="post" style="display:inline">
                    <button onclick="return confirm('¿Seguro?')">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
