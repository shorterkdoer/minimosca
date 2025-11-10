<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=$this->e($title ?? 'Admin Panel')?> - Minimosca</title>
    <link href="<?=asset('css/bootstrap.min.css')?>" rel="stylesheet">
    <link href="<?=asset('css/admin.css')?>" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="<?=route('admin.dashboard')?>">Root Admin</a>
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="<?=route('admin.tenants')?>">Tenants</a>
                <a class="nav-link" href="<?=route('admin.users')?>">Usuarios</a>
                <a class="nav-link" href="<?=route('admin.activities')?>">Actividades</a>
                <a class="nav-link" href="<?=route('admin.logs')?>">Logs</a>
                <a class="nav-link" href="/dashboard">Ir a Mi Dashboard</a>
                <a class="nav-link" href="<?=route('logout')?>">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?=$this->e($success)?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?=$this->e($error)?></div>
        <?php endif; ?>

        <?=$this->section('content')?>
    </div>

    <script src="<?=asset('js/bootstrap.bundle.min.js')?>"></script>
    <script src="<?=asset('js/admin.js')?>"></script>
</body>
</html>
