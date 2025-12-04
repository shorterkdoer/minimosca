<!DOCTYPE html>
<html>
<head>
    <title><?=$this->e($title ?? 'Minimosca')?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { background: #f8f9fa; padding: 10px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <a href="/">Inicio</a> | 
        <a href="/dashboard">Dashboard</a> | 
        <a href="/admin/dashboard">Admin</a> |
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/logout">Cerrar Sesión</a>
        <?php else: ?>
            <a href="/login">Login</a>
        <?php endif; ?>
    </div>
    
    <?=$this->section('main')?>
</body>
</html>
