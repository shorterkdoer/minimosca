<?php $this->layout('layouts/app', ['title' => $profesionale->id ? 'Editar profesionales' : 'Nuevo profesionales']) ?>

<h1><?= $profesionale->id ? 'Editar' : 'Nuevo' ?> profesionales</h1>

<form method="post" action="<?= $profesionale->id ? '/profesionales/'.$profesionale->id : '/profesionales' ?>">

    <div class="form-group">
        <label>Nombre</label>
        <input type="text" name="nombre" value="<?= e($profesionale->nombre) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Matricula</label>
        <input type="text" name="matricula" value="<?= e($profesionale->matricula) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Especialidad id</label>
        <input type="number" name="especialidad_id" value="<?= e($profesionale->especialidad_id) ?>" class="form-control" step="0.01">
    </div>

    <div class="form-group">
        <label>Email</label>
        <input type="text" name="email" value="<?= e($profesionale->email) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Telefono</label>
        <input type="text" name="telefono" value="<?= e($profesionale->telefono) ?>" class="form-control">
    </div>

    <button class="btn btn-primary">Guardar</button>
</form>
