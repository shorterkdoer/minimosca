<?php $this->layout('layouts/app', ['title' => 'consultas']) ?>

<h1>consultas</h1>

<a href="/consultas/crear" class="btn btn-primary">Nuevo</a>

<table class="table">
    <thead>
        <tr>
            <th>id</th>\n            <th>paciente_id</th>\n            <th>profesional_id</th>\n            <th>fecha</th>\n            <th>hora</th>\n            <th>estado</th>\n            <th>motivo</th>\n            <th>observaciones</th>\n            <th>created_at</th>\n            <th>updated_at</th>\n            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($consultas as $consulta): ?>
        <tr>
            <td><?= e($consulta->id) ?></td>\n            <td><?= e($consulta->paciente_id) ?></td>\n            <td><?= e($consulta->profesional_id) ?></td>\n            <td><?= e($consulta->fecha) ?></td>\n            <td><?= e($consulta->hora) ?></td>\n            <td><?= e($consulta->estado) ?></td>\n            <td><?= e($consulta->motivo) ?></td>\n            <td><?= e($consulta->observaciones) ?></td>\n            <td><?= e($consulta->created_at) ?></td>\n            <td><?= e($consulta->updated_at) ?></td>\n            <td>
                <a href="/consultas/<?= $consulta->id ?>/editar">Editar</a>
                <form action="/consultas/<?= $consulta->id ?>/borrar" method="post" style="display:inline">
                    <button onclick="return confirm('¿Seguro?')">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
