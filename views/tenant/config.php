<?php $this->layout('layouts/app', ['title' => 'Configuración del Tenant - ' . ($currentTenant->name ?? 'Mi Empresa')]) ?>

<?php $this->start('content') ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3">
            <!-- Sidebar de grupos -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-building-gear"></i>
                        Configuración Empresa
                    </h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="?group=appearance" class="list-group-item list-group-item-action <?=$current_group == 'appearance' ? 'active' : ''?>">
                        <i class="bi bi-palette2"></i> Apariencia
                    </a>
                    <a href="?group=business" class="list-group-item list-group-item-action <?=$current_group == 'business' ? 'active' : ''?>">
                        <i class="bi bi-briefcase"></i> Negocio
                    </a>
                    <a href="?group=notifications" class="list-group-item list-group-item-action <?=$current_group == 'notifications' ? 'active' : ''?>">
                        <i class="bi bi-bell"></i> Notificaciones
                    </a>
                    <a href="?group=security" class="list-group-item list-group-item-action <?=$current_group == 'security' ? 'active' : ''?>">
                        <i class="bi bi-shield-check"></i> Seguridad
                    </a>
                </div>
            </div>

            <!-- Información del tenant -->
            <div class="card mt-3">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-building display-4 text-primary"></i>
                    </div>
                    <h6><?=$currentTenant->name ?? 'Mi Empresa'?></h6>
                    <small class="text-muted">
                        Dominio: <?=$currentTenant->domain ?? 'N/A'?>
                    </small>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="bi bi-building-gear"></i>
                        Configuración de la Empresa
                        <small class="text-muted">- <?=ucfirst($current_group)?></small>
                    </h4>
                    <button type="button" class="btn btn-primary" id="saveTenantConfig">
                        <i class="bi bi-check-lg"></i> Guardar
                    </button>
                </div>

                <div class="card-body">
                    <form id="tenantConfigForm">
                        <?=$this->form()->csrf()?>
                        
                        <!-- Grupo: Apariencia -->
                        <?php if ($current_group == 'appearance'): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Logo de la Empresa</label>
                                <div class="border rounded p-3 text-center">
                                    <div id="logoPreview" class="mb-2" style="height: 80px; background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                        <i class="bi bi-building display-4 text-muted"></i>
                                    </div>
                                    <input type="file" class="form-control" id="logoUpload" accept="image/*">
                                    <small class="text-muted">Formatos: JPG, PNG, SVG. Máx: 2MB</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Color Principal</label>
                                <input type="color" class="form-control form-control-color" name="config_theme.primary_color" value="<?=config('theme.primary_color', '#0d6efd')?>">
                                <small class="text-muted">Color principal de la marca</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Favicon</label>
                                <input type="file" class="form-control" accept=".ico,image/x-icon">
                                <small class="text-muted">Archivo .ico, 16x16 o 32x32 píxeles</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tema de Navegación</label>
                                <select class="form-select" name="config_ui.navigation_style">
                                    <option value="vertical" <?=config('ui.navigation_style', 'vertical') == 'vertical' ? 'selected' : ''?>>Vertical</option>
                                    <option value="horizontal" <?=config('ui.navigation_style') == 'horizontal' ? 'selected' : ''?>>Horizontal</option>
                                    <option value="compact" <?=config('ui.navigation_style') == 'compact' ? 'selected' : ''?>>Compacto</option>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Grupo: Negocio -->
                        <?php if ($current_group == 'business'): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Nombre Comercial</label>
                                <input type="text" class="form-control" name="config_business.trade_name" value="<?=config('business.trade_name', '')?>" placeholder="Nombre público de la empresa">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">RUC/CUIT</label>
                                <input type="text" class="form-control" name="config_business.tax_id" value="<?=config('business.tax_id', '')?>" placeholder="Número de identificación tributaria">
                            </div>
                            
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Dirección</label>
                                <textarea class="form-control" name="config_business.address" rows="2" placeholder="Dirección completa"><?=config('business.address', '')?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Teléfono</label>
                                <input type="text" class="form-control" name="config_business.phone" value="<?=config('business.phone', '')?>" placeholder="Teléfono de contacto">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Email de Contacto</label>
                                <input type="email" class="form-control" name="config_business.contact_email" value="<?=config('business.contact_email', '')?>" placeholder="email@empresa.com">
                            </div>
                            
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Horario de Atención</label>
                                <input type="text" class="form-control" name="config_business.business_hours" value="<?=config('business.business_hours', 'Lun-Vie 9:00-18:00')?>" placeholder="Ej: Lun-Vie 9:00-18:00">
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Grupo: Notificaciones -->
                        <?php if ($current_group == 'notifications'): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="mb-0">Notificaciones por Email</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" name="config_notifications.email_new_users" value="1" <?=config('notifications.email_new_users', true) ? 'checked' : ''?>>
                                            <label class="form-check-label">Nuevos usuarios registrados</label>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" name="config_notifications.email_system_alerts" value="1" <?=config('notifications.email_system_alerts', true) ? 'checked' : ''?>>
                                            <label class="form-check-label">Alertas del sistema</label>
                                        </div>
                                        
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="config_notifications.email_reports" value="1" <?=config('notifications.email_reports', false) ? 'checked' : ''?>>
                                            <label class="form-check-label">Reportes automáticos</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="mb-0">Notificaciones Internas</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" name="config_notifications.internal_updates" value="1" <?=config('notifications.internal_updates', true) ? 'checked' : ''?>>
                                            <label class="form-check-label">Actualizaciones del sistema</label>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" name="config_notifications.internal_activities" value="1" <?=config('notifications.internal_activities', true) ? 'checked' : ''?>>
                                            <label class="form-check-label">Actividades recientes</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label fw-bold">Email para Notificaciones</label>
                                <input type="email" class="form-control" name="config_notifications.admin_email" value="<?=config('notifications.admin_email', '')?>" placeholder="admin@empresa.com">
                                <small class="text-muted">Email que recibirá las notificaciones importantes</small>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Grupo: Seguridad -->
                        <?php if ($current_group == 'security'): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Duración de Sesión (minutos)</label>
                                <input type="number" class="form-control" name="config_security.session_lifetime" value="<?=config('security.session_lifetime', 120)?>" min="15" max="1440">
                                <small class="text-muted">Tiempo de inactividad antes de cerrar sesión</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Máximo de Intentos de Login</label>
                                <input type="number" class="form-control" name="config_security.max_login_attempts" value="<?=config('security.max_login_attempts', 5)?>" min="1" max="10">
                                <small class="text-muted">Intentos fallidos antes de bloquear cuenta</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tiempo de Bloqueo (minutos)</label>
                                <input type="number" class="form-control" name="config_security.lockout_duration" value="<?=config('security.lockout_duration', 30)?>" min="1" max="1440">
                                <small class="text-muted">Tiempo de bloqueo tras intentos fallidos</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Requerir Contraseña Fuerte</label>
                                <select class="form-select" name="config_security.strong_password">
                                    <option value="0" <?=!config('security.strong_password', true) ? 'selected' : ''?>>No</option>
                                    <option value="1" <?=config('security.strong_password', true) ? 'selected' : ''?>>Sí</option>
                                </select>
                                <small class="text-muted">Requerir mayúsculas, números y símbolos</small>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (empty($configs) && !in_array($current_group, ['appearance', 'business', 'notifications', 'security'])): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-gear display-1 text-muted"></i>
                            <h5 class="text-muted mt-3">No hay configuraciones en este grupo</h5>
                            <p class="text-muted">Las configuraciones se crearán automáticamente al guardar.</p>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Información de herencia -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6>
                        <i class="bi bi-info-circle text-primary"></i>
                        Información de Configuración
                    </h6>
                    <p class="mb-0 text-muted small">
                        Las configuraciones de empresa tienen prioridad sobre las configuraciones del sistema. 
                        Los usuarios pueden personalizar algunas de estas configuraciones a nivel individual.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('tenantConfigForm');
    const saveBtn = document.getElementById('saveTenantConfig');

    // Guardar configuración del tenant
    saveBtn.addEventListener('click', function() {
        const formData = new FormData(form);
        const submitBtn = this;
        const originalText = submitBtn.innerHTML;

        submitBtn.innerHTML = '<i class="bi bi-arrow-repeat spinner"></i> Guardando...';
        submitBtn.disabled = true;

        fetch('<?=route('tenant.config')?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('success', data.message);
                // Recargar para ver cambios
                setTimeout(() => location.reload(), 1000);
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

    // Preview de logo
    const logoUpload = document.getElementById('logoUpload');
    const logoPreview = document.getElementById('logoPreview');

    if (logoUpload && logoPreview) {
        logoUpload.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    logoPreview.innerHTML = `<img src="${e.target.result}" style="max-height: 80px; max-width: 100%;">`;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    function showAlert(type, message) {
        // Remover alertas existentes
        const existingAlerts = document.querySelectorAll('.alert');
        existingAlerts.forEach(alert => alert.remove());

        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show mt-3`;
        alert.innerHTML = `
            <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}-fill"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        form.parentNode.insertBefore(alert, form);
    }
});
</script>
<?php $this->stop() ?>