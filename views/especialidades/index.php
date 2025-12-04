<?php $this->layout('layouts/app', ['title' => 'especialidades']) ?>

<h1>especialidades</h1>

<a href="/especialidades/crear" class="btn btn-primary">Nuevo</a>

<table class="table">
    <thead>
        <tr>
            <th>id</th>
            <th>nombre</th>
            <th>descripcion</th>
            <th>created_at</th>
            <th>updated_at</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($especialidades as $especialidade): ?>
        <tr>
            <td><?= e($especialidade->id) ?></td>
            <td><?= e($especialidade->nombre) ?></td>
            <td><?= e($especialidade->descripcion) ?></td>
            <td><?= e($especialidade->created_at) ?></td>
            <td><?= e($especialidade->updated_at) ?></td>
            <td>
                <a href="/especialidades/<?= $especialidade->id ?>/editar">Editar</a>
                <form action="/especialidades/<?= $especialidade->id ?>/borrar" method="post" style="display:inline">
                    <button onclick="return confirm('¿Seguro?')">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
