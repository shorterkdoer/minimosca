<?php $this->layout('layouts/app', ['title' => 'Configuración del Sistema - Minimosca']) ?>

<?php $this->start('content') ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3">
            <!-- Sidebar de grupos -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-sliders"></i>
                        Grupos de Configuración
                    </h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="?group=app" class="list-group-item list-group-item-action <?=$current_group == 'app' ? 'active' : ''?>">
                        <i class="bi bi-app"></i> Aplicación
                    </a>
                    <a href="?group=ui" class="list-group-item list-group-item-action <?=$current_group == 'ui' ? 'active' : ''?>">
                        <i class="bi bi-palette"></i> Interfaz
                    </a>
                    <a href="?group=security" class="list-group-item list-group-item-action <?=$current_group == 'security' ? 'active' : ''?>">
                        <i class="bi bi-shield-lock"></i> Seguridad
                    </a>
                    <a href="?group=multi_tenant" class="list-group-item list-group-item-action <?=$current_group == 'multi_tenant' ? 'active' : ''?>">
                        <i class="bi bi-building"></i> Multi-Tenant
                    </a>
                    <a href="?group=email" class="list-group-item list-group-item-action <?=$current_group == 'email' ? 'active' : ''?>">
                        <i class="bi bi-envelope"></i> Email
                    </a>
                    <a href="?group=database" class="list-group-item list-group-item-action <?=$current_group == 'database' ? 'active' : ''?>">
                        <i class="bi bi-database"></i> Base de Datos
                    </a>
                </div>
            </div>

            <!-- Información del sistema -->
            <div class="card mt-3">
                <div class="card-body">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i> 
                        Estas configuraciones afectan a todo el sistema Minimosca.
                    </small>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="bi bi-sliders"></i>
                        Configuración del Sistema
                        <small class="text-muted">- <?=ucfirst($current_group)?></small>
                    </h4>
                    <div class="btn-group">
                        <button type="button" class="btn btn-success" id="saveConfig">
                            <i class="bi bi-check-lg"></i> Guardar Cambios
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="resetForm">
                            <i class="bi bi-arrow-clockwise"></i> Restablecer
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <form id="systemConfigForm">
                        <?=$this->form()->csrf()?>
                        
                        <div class="row">
                            <?php foreach ($configs as $key => $config): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card config-item border-<?=$config['editable'] ? 'primary' : 'secondary'?>">
                                    <div class="card-body">
                                        <label class="form-label fw-bold">
                                            <?=ucfirst(str_replace(['.', '_'], ' ', $key))?>
                                            <?php if (!$config['editable']): ?>
                                                <span class="badge bg-secondary ms-1">Solo lectura</span>
                                            <?php endif; ?>
                                        </label>
                                        
                                        <?php if (is_bool($config['value'])): ?>
                                            <!-- Campo boolean -->
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" 
                                                       type="checkbox" 
                                                       name="config_<?=$key?>" 
                                                       value="1" 
                                                       <?=$config['value'] ? 'checked' : ''?>
                                                       <?=!$config['editable'] ? 'disabled' : ''?>>
                                                <label class="form-check-label">
                                                    <?=$config['value'] ? 'Habilitado' : 'Deshabilitado'?>
                                                </label>
                                            </div>
                                        <?php elseif (is_numeric($config['value'])): ?>
                                            <!-- Campo numérico -->
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="config_<?=$key?>" 
                                                   value="<?=$config['value']?>"
                                                   <?=!$config['editable'] ? 'readonly' : ''?>>
                                        <?php elseif (is_array($config['value'])): ?>
                                            <!-- Campo array (JSON) -->
                                            <textarea class="form-control font-monospace small" 
                                                      name="config_<?=$key?>" 
                                                      rows="3"
                                                      <?=!$config['editable'] ? 'readonly' : ''?>><?=json_encode($config['value'], JSON_PRETTY_PRINT)?></textarea>
                                            <small class="text-muted">Formato JSON</small>
                                        <?php else: ?>
                                            <!-- Campo texto -->
                                            <input type="text" 
                                                   class="form-control" 
                                                   name="config_<?=$key?>" 
                                                   value="<?=htmlspecialchars($config['value'])?>"
                                                   <?=!$config['editable'] ? 'readonly' : ''?>>
                                        <?php endif; ?>
                                        
                                        <small class="text-muted d-block mt-1">
                                            <i class="bi bi-layer-forward"></i> 
                                            Nivel: <span class="badge bg-info">Sistema</span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (empty($configs)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-sliders display-1 text-muted"></i>
                            <h5 class="text-muted mt-3">No hay configuraciones en este grupo</h5>
                            <p class="text-muted">Selecciona otro grupo del menú lateral.</p>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Estadísticas del sistema -->
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="bi bi-people"></i> Tenants
                            </h5>
                            <h2 class="mb-0" id="tenantsCount">-</h2>
                            <small>Empresas registradas</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="bi bi-person-check"></i> Usuarios
                            </h5>
                            <h2 class="mb-0" id="usersCount">-</h2>
                            <small>Usuarios activos</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="bi bi-database"></i> Configs
                            </h5>
                            <h2 class="mb-0" id="configsCount">-</h2>
                            <small>Configuraciones del sistema</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.config-item {
    transition: all 0.3s ease;
    height: 100%;
}

.config-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.config-item .card-body {
    padding: 1.25rem;
}

.form-check-input:checked {
    background-color: #198754;
    border-color: #198754;
}

.badge {
    font-size: 0.7em;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('systemConfigForm');
    const saveBtn = document.getElementById('saveConfig');
    const resetBtn = document.getElementById('resetForm');

    // Guardar configuración
    saveBtn.addEventListener('click', function() {
        const formData = new FormData(form);
        const submitBtn = this;
        const originalText = submitBtn.innerHTML;

        submitBtn.innerHTML = '<i class="bi bi-arrow-repeat spinner"></i> Guardando...';
        submitBtn.disabled = true;

        fetch('<?=route('admin.system.config')?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('success', data.message);
            } else {
                showAlert('danger', data.error || 'Error al guardar');
            }
        })
        .catch(error => {
            showAlert('danger', 'Error de conexión');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });

    // Restablecer formulario
    resetBtn.addEventListener('click', function() {
        if (confirm('¿Restablecer todos los cambios?')) {
            form.reset();
            showAlert('info', 'Formulario restablecido');
        }
    });

    // Cargar estadísticas
    loadSystemStats();

    function loadSystemStats() {
        // Simular carga de estadísticas (en una implementación real, harías una petición AJAX)
        setTimeout(() => {
            document.getElementById('tenantsCount').textContent = '12';
            document.getElementById('usersCount').textContent = '154';
            document.getElementById('configsCount').textContent = '<?=count($configs)?>';
        }, 500);
    }

    function showAlert(type, message) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const header = document.querySelector('.card-header');
        header.parentNode.insertBefore(alert, header.nextSibling);

        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }

    // Detectar cambios en el formulario
    let hasChanges = false;
    form.addEventListener('change', function() {
        if (!hasChanges) {
            hasChanges = true;
            saveBtn.classList.remove('btn-success');
            saveBtn.classList.add('btn-warning');
        }
    });

    // Prevenir envío accidental con Enter
    form.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });
});
</script>
<?php $this->stop() ?>