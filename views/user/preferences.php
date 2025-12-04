<?php $this->layout('layouts/app', ['title' => 'Mis Preferencias']) ?>

<?php $this->start('content') ?>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-person-gear"></i>
                        Mis Preferencias Personales
                    </h4>
                </div>

                <div class="card-body">
                    <ul class="nav nav-tabs mb-4" id="preferencesTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                                <i class="bi bi-gear"></i> General
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ui-tab" data-bs-toggle="tab" data-bs-target="#ui" type="button" role="tab">
                                <i class="bi bi-palette"></i> Interfaz
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications" type="button" role="tab">
                                <i class="bi bi-bell"></i> Notificaciones
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="privacy-tab" data-bs-toggle="tab" data-bs-target="#privacy" type="button" role="tab">
                                <i class="bi bi-shield-lock"></i> Privacidad
                            </button>
                        </li>
                    </ul>

                    <form id="userPreferencesForm">
                        <?=$this->form()->csrf()?>
                        
                        <div class="tab-content" id="preferencesTabsContent">
                            <!-- Pestaña General -->
                            <div class="tab-pane fade show active" id="general" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Idioma</label>
                                        <select class="form-select" name="pref_language">
                                            <option value="es" <?=config('user.language', 'es') == 'es' ? 'selected' : ''?>>Español</option>
                                            <option value="en" <?=config('user.language') == 'en' ? 'selected' : ''?>>English</option>
                                            <option value="pt" <?=config('user.language') == 'pt' ? 'selected' : ''?>>Português</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Zona Horaria</label>
                                        <select class="form-select" name="pref_timezone">
                                            <option value="America/Argentina/Buenos_Aires" <?=config('user.timezone', 'America/Argentina/Buenos_Aires') == 'America/Argentina/Buenos_Aires' ? 'selected' : ''?>>Argentina (Buenos Aires)</option>
                                            <option value="America/Mexico_City" <?=config('user.timezone') == 'America/Mexico_City' ? 'selected' : ''?>>México (Ciudad de México)</option>
                                            <option value="America/Bogota" <?=config('user.timezone') == 'America/Bogota' ? 'selected' : ''?>>Colombia (Bogotá)</option>
                                            <option value="America/Lima" <?=config('user.timezone') == 'America/Lima' ? 'selected' : ''?>>Perú (Lima)</option>
                                            <option value="UTC" <?=config('user.timezone') == 'UTC' ? 'selected' : ''?>>UTC</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Formato de Fecha</label>
                                        <select class="form-select" name="pref_date_format">
                                            <option value="d/m/Y" <?=config('user.date_format', 'd/m/Y') == 'd/m/Y' ? 'selected' : ''?>>DD/MM/AAAA</option>
                                            <option value="m/d/Y" <?=config('user.date_format') == 'm/d/Y' ? 'selected' : ''?>>MM/DD/AAAA</option>
                                            <option value="Y-m-d" <?=config('user.date_format') == 'Y-m-d' ? 'selected' : ''?>>AAAA-MM-DD</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Registros por Página</label>
                                        <select class="form-select" name="pref_records_per_page">
                                            <option value="10" <?=config('ui.records_per_page', 25) == 10 ? 'selected' : ''?>>10</option>
                                            <option value="25" <?=config('ui.records_per_page', 25) == 25 ? 'selected' : ''?>>25</option>
                                            <option value="50" <?=config('ui.records_per_page') == 50 ? 'selected' : ''?>>50</option>
                                            <option value="100" <?=config('ui.records_per_page') == 100 ? 'selected' : ''?>>100</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Pestaña Interfaz -->
                            <div class="tab-pane fade" id="ui" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Tema de Color</label>
                                        <select class="form-select" name="pref_theme">
                                            <option value="default" <?=config('ui.theme', 'default') == 'default' ? 'selected' : ''?>>Por defecto</option>
                                            <option value="dark" <?=config('ui.theme') == 'dark' ? 'selected' : ''?>>Oscuro</option>
                                            <option value="light" <?=config('ui.theme') == 'light' ? 'selected' : ''?>>Claro</option>
                                            <option value="auto" <?=config('ui.theme') == 'auto' ? 'selected' : ''?>>Automático (sistema)</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Densidad de Interfaz</label>
                                        <select class="form-select" name="pref_ui_density">
                                            <option value="comfortable" <?=config('ui.density', 'comfortable') == 'comfortable' ? 'selected' : ''?>>Cómoda</option>
                                            <option value="compact" <?=config('ui.density') == 'compact' ? 'selected' : ''?>>Compacta</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <label class="form-label fw-bold">Animaciones</label>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="pref_animations" value="1" <?=config('ui.animations', true) ? 'checked' : ''?>>
                                            <label class="form-check-label">Habilitar animaciones y transiciones</label>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <label class="form-label fw-bold">Fuente</label>
                                        <select class="form-select" name="pref_font_size">
                                            <option value="small" <?=config('ui.font_size', 'medium') == 'small' ? 'selected' : ''?>>Pequeña</option>
                                            <option value="medium" <?=config('ui.font_size', 'medium') == 'medium' ? 'selected' : ''?>>Mediana</option>
                                            <option value="large" <?=config('ui.font_size') == 'large' ? 'selected' : ''?>>Grande</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Pestaña Notificaciones -->
                            <div class="tab-pane fade" id="notifications" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Notificaciones del Sistema</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="pref_notify_system" value="1" <?=config('notifications.system', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Alertas del sistema</label>
                                                </div>
                                                
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="pref_notify_updates" value="1" <?=config('notifications.updates', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Actualizaciones</label>
                                                </div>
                                                
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="pref_notify_security" value="1" <?=config('notifications.security', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Alertas de seguridad</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Notificaciones de Actividad</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="pref_notify_mentions" value="1" <?=config('notifications.mentions', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Menciones</label>
                                                </div>
                                                
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="pref_notify_comments" value="1" <?=config('notifications.comments', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Comentarios</label>
                                                </div>
                                                
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="pref_notify_assignments" value="1" <?=config('notifications.assignments', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Asignaciones</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <label class="form-label fw-bold">Frecuencia de Resumen</label>
                                        <select class="form-select" name="pref_digest_frequency">
                                            <option value="never" <?=config('notifications.digest_frequency', 'daily') == 'never' ? 'selected' : ''?>>Nunca</option>
                                            <option value="daily" <?=config('notifications.digest_frequency', 'daily') == 'daily' ? 'selected' : ''?>>Diario</option>
                                            <option value="weekly" <?=config('notifications.digest_frequency') == 'weekly' ? 'selected' : ''?>>Semanal</option>
                                        </select>
                                        <small class="text-muted">Resumen de notificaciones no leídas</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Pestaña Privacidad -->
                            <div class="tab-pane fade" id="privacy" role="tabpanel">
                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Visibilidad del Perfil</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="radio" name="pref_profile_visibility" value="public" <?=config('privacy.profile_visibility', 'team') == 'public' ? 'checked' : ''?>>
                                                    <label class="form-check-label">
                                                        <strong>Público</strong> - Todos los usuarios pueden ver mi perfil
                                                    </label>
                                                </div>
                                                
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="radio" name="pref_profile_visibility" value="team" <?=config('privacy.profile_visibility', 'team') == 'team' ? 'checked' : ''?>>
                                                    <label class="form-check-label">
                                                        <strong>Equipo</strong> - Solo miembros de mi empresa
                                                    </label>
                                                </div>
                                                
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="pref_profile_visibility" value="private" <?=config('privacy.profile_visibility') == 'private' ? 'checked' : ''?>>
                                                    <label class="form-check-label">
                                                        <strong>Privado</strong> - Solo administradores
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Actividad en Línea</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="pref_show_online_status" value="1" <?=config('privacy.show_online_status', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Mostrar mi estado en línea</label>
                                                </div>
                                                
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="pref_show_last_seen" value="1" <?=config('privacy.show_last_seen', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Mostrar última vez activo</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <div class="card border-warning">
                                            <div class="card-header bg-warning text-dark">
                                                <h6 class="mb-0">
                                                    <i class="bi bi-exclamation-triangle"></i>
                                                    Datos Personales
                                                </h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="pref_data_collection" value="1" <?=config('privacy.data_collection', true) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Permitir recolección de datos anónimos</label>
                                                </div>
                                                
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="pref_marketing_emails" value="1" <?=config('privacy.marketing_emails', false) ? 'checked' : ''?>>
                                                    <label class="form-check-label">Recibir emails de marketing</label>
                                                </div>
                                                
                                                <small class="text-muted mt-2 d-block">
                                                    Estos ajustes ayudan a mejorar Minimosca. Puedes cambiar tus preferencias en cualquier momento.
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary" id="resetPreferences">
                                <i class="bi bi-arrow-clockwise"></i> Restablecer
                            </button>
                            <button type="button" class="btn btn-primary" id="savePreferences">
                                <i class="bi bi-check-lg"></i> Guardar Preferencias
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Información de preferencias -->
            <div class="card mt-3">
                <div class="card-body text-center">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i>
                        Las preferencias personales tienen prioridad sobre las configuraciones de empresa y sistema.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('userPreferencesForm');
    const saveBtn = document.getElementById('savePreferences');
    const resetBtn = document.getElementById('resetPreferences');

    // Guardar preferencias
    saveBtn.addEventListener('click', function() {
        const formData = new FormData(form);
        const submitBtn = this;
        const originalText = submitBtn.innerHTML;

        submitBtn.innerHTML = '<i class="bi bi-arrow-repeat spinner"></i> Guardando...';
        submitBtn.disabled = true;

        fetch('<?=route('user.preferences')?>', {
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

    // Restablecer preferencias
    resetBtn.addEventListener('click', function() {
        if (confirm('¿Restablecer todas las preferencias a sus valores por defecto?')) {
            form.reset();
            showAlert('info', 'Preferencias restablecidas');
        }
    });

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
        
        const tabs = document.getElementById('preferencesTabs');
        tabs.parentNode.insertBefore(alert, tabs.nextSibling);

        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }

    // Cambiar pestaña automáticamente según URL hash
    const hash = window.location.hash;
    if (hash) {
        const tab = document.querySelector(`[data-bs-target="${hash}"]`);
        if (tab) {
            new bootstrap.Tab(tab).show();
        }
    }
});
</script>
<?php $this->stop() ?>