<?php $this->layout('layouts/app', ['title' => 'pacientes']) ?>

<h1>pacientes</h1>

<a href="/pacientes/crear" class="btn btn-primary">Nuevo</a>

<table class="table">
    <thead>
        <tr>
            <th>id</th>
            <th>nombre</th>
            <th>documento</th>
            <th>email</th>
            <th>telefono</th>
            <th>fecha_nacimiento</th>
            <th>observaciones</th>
            <th>created_at</th>
            <th>updated_at</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($pacientes as $paciente): ?>
        <tr>
            <td><?= e($paciente->id) ?></td>
            <td><?= e($paciente->nombre) ?></td>
            <td><?= e($paciente->documento) ?></td>
            <td><?= e($paciente->email) ?></td>
            <td><?= e($paciente->telefono) ?></td>
            <td><?= e($paciente->fecha_nacimiento) ?></td>
            <td><?= e($paciente->observaciones) ?></td>
            <td><?= e($paciente->created_at) ?></td>
            <td><?= e($paciente->updated_at) ?></td>
            <td>
                <a href="/pacientes/<?= $paciente->id ?>/editar">Editar</a>
                <form action="/pacientes/<?= $paciente->id ?>/borrar" method="post" style="display:inline">
                    <button onclick="return confirm('¿Seguro?')">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
