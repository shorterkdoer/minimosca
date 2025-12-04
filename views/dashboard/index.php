<?php
/**
 * Dashboard Principal del Tenant
 * Vista para usuarios autenticados en un tenant específico
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Dashboard') ?> - <?= htmlspecialchars($tenant->name ?? 'Sistema') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .stat-card {
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .stat-card .icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        .welcome-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .quick-action {
            display: block;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            background: white;
            border: 1px solid #dee2e6;
            transition: all 0.2s;
        }
        .quick-action:hover {
            background: #f8f9fa;
            border-color: #667eea;
            color: #667eea;
            transform: translateX(5px);
        }
        .tenant-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-2">
                        <i class="bi bi-speedometer2"></i>
                        Dashboard
                    </h1>
                    <p class="mb-0">
                        <span class="tenant-badge">
                            <i class="bi bi-building"></i>
                            <?= htmlspecialchars($tenant->name ?? 'Sin Tenant') ?>
                        </span>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <?= htmlspecialchars($user->name ?? $user->email ?? 'Usuario') ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="/profile"><i class="bi bi-person"></i> Mi Perfil</a></li>
                            <li><a class="dropdown-item" href="/preferences"><i class="bi bi-gear"></i> Preferencias</a></li>
                            <?php if (count($accessibleTenants) > 1): ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/select-tenant"><i class="bi bi-building"></i> Cambiar Tenant</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="/logout" style="margin: 0;">
                                    <?= $this->form()->csrf() ?>
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h2 class="mb-3">
                <i class="bi bi-hand-wave text-warning"></i>
                ¡Bienvenido, <?= htmlspecialchars($user->name ?? 'Usuario') ?>!
            </h2>
            <p class="text-muted mb-0">
                Has iniciado sesión exitosamente en <strong><?= htmlspecialchars($tenant->name ?? 'el sistema') ?></strong>.
                Aquí puedes acceder a todas las funcionalidades disponibles para tu perfil.
            </p>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?= $stats['total_users'] ?></h3>
                            <p class="mb-0">Usuarios</p>
                        </div>
                        <div class="icon">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-success text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?= $stats['active_sessions'] ?></h3>
                            <p class="mb-0">Sesiones Activas</p>
                        </div>
                        <div class="icon">
                            <i class="bi bi-activity"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-warning text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?= $stats['pending_tasks'] ?></h3>
                            <p class="mb-0">Tareas Pendientes</p>
                        </div>
                        <div class="icon">
                            <i class="bi bi-list-check"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-info text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?= $stats['recent_activities'] ?></h3>
                            <p class="mb-0">Actividades Recientes</p>
                        </div>
                        <div class="icon">
                            <i class="bi bi-clock-history"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-lightning"></i>
                            Acciones Rápidas
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php if (!empty($userActivities)): ?>
                                <?php foreach ($userActivities as $activity): ?>
                                    <?php if (!empty($activity->url)): ?>
                                    <div class="col-md-6">
                                        <a href="<?= htmlspecialchars($activity->url) ?>" class="quick-action">
                                            <i class="bi bi-<?= htmlspecialchars($activity->icon ?? 'circle') ?>"></i>
                                            <?= htmlspecialchars($activity->name) ?>
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <i class="bi bi-info-circle"></i>
                                        No hay acciones rápidas disponibles. Contacta al administrador para configurar tus permisos.
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Info -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-person-badge"></i>
                            Información del Usuario
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2">
                            <strong>Nombre:</strong><br>
                            <?= htmlspecialchars($user->name ?? 'N/A') ?>
                        </p>
                        <p class="mb-2">
                            <strong>Email:</strong><br>
                            <?= htmlspecialchars($user->email ?? 'N/A') ?>
                        </p>
                        <p class="mb-2">
                            <strong>Tenant Actual:</strong><br>
                            <?= htmlspecialchars($tenant->name ?? 'N/A') ?>
                        </p>
                        <?php if (count($accessibleTenants) > 1): ?>
                        <p class="mb-0">
                            <strong>Tenants Accesibles:</strong><br>
                            <span class="badge bg-secondary"><?= count($accessibleTenants) ?></span>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($user->is_super_admin ?? false): ?>
                <div class="card mt-3">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-shield-check"></i>
                            Super Admin
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2">Tienes acceso de Super Administrador</p>
                        <a href="/admin/dashboard" class="btn btn-danger btn-sm w-100">
                            <i class="bi bi-gear"></i>
                            Panel de Administración
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Available Modules -->
        <?php if (!empty($userActivities)): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-grid"></i>
                            Módulos Disponibles
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php 
                            $modules = [];
                            foreach ($userActivities as $activity) {
                                if (!empty($activity->module)) {
                                    $modules[$activity->module][] = $activity;
                                }
                            }
                            ?>
                            <?php foreach ($modules as $moduleName => $activities): ?>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <h6 class="card-title">
                                            <i class="bi bi-folder"></i>
                                            <?= htmlspecialchars($moduleName) ?>
                                        </h6>
                                        <ul class="list-unstyled mb-0">
                                            <?php foreach ($activities as $activity): ?>
                                            <li class="mb-1">
                                                <a href="<?= htmlspecialchars($activity->url ?? '#') ?>" class="text-decoration-none">
                                                    <i class="bi bi-arrow-right-circle"></i>
                                                    <?= htmlspecialchars($activity->name) ?>
                                                </a>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="mt-5 py-4 bg-white border-top">
        <div class="container text-center text-muted">
            <p class="mb-0">
                &copy; <?= date('Y') ?> <?= htmlspecialchars($tenant->name ?? 'Sistema de Turnos') ?> - 
                Todos los derechos reservados
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
