<?php $this->layout('layouts/app', ['title' => $paciente->id ? 'Editar pacientes' : 'Nuevo pacientes']) ?>

<h1><?= $paciente->id ? 'Editar' : 'Nuevo' ?> pacientes</h1>

<form method="post" action="<?= $paciente->id ? '/pacientes/'.$paciente->id : '/pacientes' ?>">

    <div class="form-group">
        <label>Nombre</label>
        <input type="text" name="nombre" value="<?= e($paciente->nombre) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Documento</label>
        <input type="text" name="documento" value="<?= e($paciente->documento) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Email</label>
        <input type="text" name="email" value="<?= e($paciente->email) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Telefono</label>
        <input type="text" name="telefono" value="<?= e($paciente->telefono) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Fecha nacimiento</label>
        <input type="date" name="fecha_nacimiento" value="<?= e($paciente->fecha_nacimiento) ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Observaciones</label>
        <textarea name="observaciones" class="form-control"><?= e($paciente->observaciones) ?></textarea>
    </div>

    <button class="btn btn-primary">Guardar</button>
</form>
