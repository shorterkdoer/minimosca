<?php $this->layout('layouts/app', ['title' => $especialidade->id ? 'Editar especialidades' : 'Nuevo especialidades']) ?>

<h1><?= $especialidade->id ? 'Editar' : 'Nuevo' ?> especialidades</h1>

<form method="post" action="<?= $especialidade->id ? '/especialidades/'.$especialidade->id : '/especialidades' ?>">

    <div class="form-group">
        <label>Nombre</label>
        <input type="text" name="nombre" value="<?= e($especialidade->nombre) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Descripcion</label>
        <input type="text" name="descripcion" value="<?= e($especialidade->descripcion) ?>" class="form-control">
    </div>

    <button class="btn btn-primary">Guardar</button>
</form>
