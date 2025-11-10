<?php $this->layout('admin/layout', ['title' => 'Dashboard Root']) ?>

<?php $this->start('content') ?>
<div class="row">
    <div class="col-md-3">
        <div class="card text-white bg-primary mb-3">
            <div class="card-body">
                <h5 class="card-title">Total Tenants</h5>
                <h2 class="card-text"><?=$stats['total_tenants']?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success mb-3">
            <div class="card-body">
                <h5 class="card-title">Total Usuarios</h5>
                <h2 class="card-text"><?=$stats['total_users']?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning mb-3">
            <div class="card-body">
                <h5 class="card-title">Tenants Activos</h5>
                <h2 class="card-text"><?=$stats['active_tenants']?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info mb-3">
            <div class="card-body">
                <h5 class="card-title">Usuarios Activos</h5>
                <h2 class="card-text"><?=$stats['active_users']?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>Tenants Recientes</h5>
            </div>
            <div class="card-body">
                <?php if (count($stats['recent_tenants']) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($stats['recent_tenants'] as $tenant): ?>
                            <a href="<?=route('admin.tenant.detail', ['id' => $tenant->id])?>" 
                               class="list-group-item list-group-item-action">
                                <?=$this->e($tenant->name)?>
                                <small class="text-muted"><?=$tenant->created_at?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No hay tenants registrados</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>Usuarios Recientes</h5>
            </div>
            <div class="card-body">
                <?php if (count($stats['recent_users']) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($stats['recent_users'] as $user): ?>
                            <div class="list-group-item">
                                <strong><?=$this->e($user->name)?></strong>
                                <br>
                                <small class="text-muted"><?=$user->email?> - <?=$user->created_at?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No hay usuarios registrados</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $this->stop() ?>