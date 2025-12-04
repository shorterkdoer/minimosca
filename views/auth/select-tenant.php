<?php $this->layout('layouts/auth', ['title' => 'Seleccionar Empresa']) ?>

<?php $this->start('content') ?>
<div class="auth-header">
    <h3 class="mb-2">
        <i class="bi bi-building"></i>
        Seleccionar Empresa
    </h3>
    <p class="mb-0 opacity-75">Elige la empresa con la que deseas trabajar</p>
</div>

<div class="auth-body">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-auth alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?=$this->e($error)?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?=route('tenant.select')?>">
        <?=$this->form()->csrf()?>
        
        <div class="mb-4">
            <label class="form-label fw-bold">Empresas Disponibles</label>
            
            <?php if (!empty($tenants) && count($tenants) > 0): ?>
                <div class="list-group">
                    <?php foreach ($tenants as $tenant): ?>
                        <label class="list-group-item list-group-item-action d-flex align-items-center p-3 tenant-option">
                            <input class="form-check-input me-3" 
                                   type="radio" 
                                   name="tenant_id" 
                                   value="<?=$tenant->id?>" 
                                   <?=($current_tenant_id ?? '') == $tenant->id ? 'checked' : ''?>
                                   required>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?=$this->e($tenant->name)?></h6>
                                <small class="text-muted">
                                    <i class="bi bi-globe"></i> <?=$this->e($tenant->domain)?>
                                </small>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="bi bi-building-x display-4 text-muted"></i>
                    <p class="text-muted mt-3">No tienes acceso a ninguna empresa.</p>
                    <a href="<?=route('logout')?>" class="btn btn-outline-primary">
                        <i class="bi bi-box-arrow-left"></i> Cerrar Sesión
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($tenants) && count($tenants) > 0): ?>
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-auth">
                <i class="bi bi-check-circle-fill"></i>
                Continuar con la Empresa Seleccionada
            </button>
            
            <a href="<?=route('logout')?>" class="btn btn-outline-secondary">
                <i class="bi bi-box-arrow-left"></i> Cerrar Sesión
            </a>
        </div>
        <?php endif; ?>
    </form>
</div>

<style>
.tenant-option {
    border-radius: 10px !important;
    margin-bottom: 8px;
    border: 2px solid transparent;
    transition: all 0.3s ease;
    cursor: pointer;
}

.tenant-option:hover {
    border-color: var(--primary-color);
    background-color: #f8f9ff;
}

.tenant-option:has(input:checked) {
    border-color: var(--primary-color);
    background-color: #e8f4ff;
}

.form-check-input:checked {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit on tenant selection
    const tenantOptions = document.querySelectorAll('.tenant-option');
    tenantOptions.forEach(option => {
        option.addEventListener('click', function(e) {
            if (!e.target.matches('input[type="radio"]')) {
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
                
                // Auto-submit after short delay
                setTimeout(() => {
                    this.closest('form').submit();
                }, 300);
            }
        });
    });
});
</script>
<?php $this->stop() ?>