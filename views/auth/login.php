<?php $this->layout('layouts/app', ['title' => 'Login']) ?>

<?php $this->start('content') ?>
<h2>Iniciar Sesión</h2>
<?php if (isset($error)): ?>
    <div style="color: red;"><?=$error?></div>
<?php endif; ?>
<form method="POST">
    <div>
        <label>Email:</label>
        <input type="email" name="email" required>
    </div>
    <div>
        <label>Password:</label>
        <input type="password" name="password" required>
    </div>
    <button type="submit">Entrar</button>
</form>
<?php $this->stop() ?>