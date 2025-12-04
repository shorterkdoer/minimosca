<?php $this->layout('admin/layout', ['title' => $title]) ?>

<?php $this->start('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><?=$this->e($title)?></h2>
    <div>
        <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#createTenantModal">
            <i class="bi bi-plus-circle"></i> Nuevo Tenant
        </button>
        <a href="<?=route('admin.dashboard')?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<!-- Filtros y Búsqueda -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Buscar</label>
                <input type="text" class="form-control" id="search" name="search" 
                       value="<?=$this->e($search ?? '')?>" placeholder="Nombre, dominio...">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Estado</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Todos</option>
                    <option value="active" <?=($status ?? '') === 'active' ? 'selected' : ''?>>Activos</option>
                    <option value="inactive" <?=($status ?? '') === 'inactive' ? 'selected' : ''?>>Inactivos</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="sort" class="form-label">Ordenar por</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="newest" <?=($sort ?? '') === 'newest' ? 'selected' : ''?>>Más recientes</option>
                    <option value="oldest" <?=($sort ?? '') === 'oldest' ? 'selected' : ''?>>Más antiguos</option>
                    <option value="name" <?=($sort ?? '') === 'name' ? 'selected' : ''?>>Nombre A-Z</option>
                    <option value="users" <?=($sort ?? '') === 'users' ? 'selected' : ''?>>Más usuarios</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel"></i> Filtrar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Estadísticas Rápidas -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Total Tenants</h5>
                        <h2 class="mb-0"><?=number_format($stats['total'] ?? 0)?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-building display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Activos</h5>
                        <h2 class="mb-0"><?=number_format($stats['active'] ?? 0)?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-check-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Inactivos</h5>
                        <h2 class="mb-0"><?=number_format($stats['inactive'] ?? 0)?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-pause-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Total Usuarios</h5>
                        <h2 class="mb-0"><?=number_format($stats['total_users'] ?? 0)?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-people display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lista de Tenants -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Lista de Tenants</h5>
    </div>
    <div class="card-body">
        <?php if (count($tenants) > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th width="50">ID</th>
                            <th>Nombre</th>
                            <th>Dominio</th>
                            <th>Base de Datos</th>
                            <th>Usuarios</th>
                            <th>Estado</th>
                            <th>Creado</th>
                            <th width="150">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tenants as $tenant): ?>
                            <tr>
                                <td><?=$tenant->id?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <div class="tenant-avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px; font-size: 14px;">
                                                <?=strtoupper(substr($tenant->name, 0, 2))?>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <strong><?=$this->e($tenant->name)?></strong>
                                            <?php if ($tenant->deleted_at): ?>
                                                <br><small class="text-muted"><i class="bi bi-trash"></i> Eliminado</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code><?=$this->e($tenant->domain)?></code>
                                    <br>
                                    <small class="text-muted">
                                        <a href="http://<?=$this->e($tenant->domain)?>.<?=config('app.domain', 'localhost')?>" 
                                           target="_blank" class="text-decoration-none">
                                            <i class="bi bi-box-arrow-up-right"></i> Visitar
                                        </a>
                                    </small>
                                </td>
                                <td>
                                    <code><?=$this->e($tenant->database_name)?></code>
                                    <?php if ($tenant->database_host !== 'localhost'): ?>
                                        <br><small class="text-muted"><?=$this->e($tenant->database_host)?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?=$tenant->users_count ?? 0?> usuarios</span>
                                </td>
                                <td>
                                    <?php if ($tenant->deleted_at): ?>
                                        <span class="badge bg-danger">Eliminado</span>
                                    <?php elseif ($tenant->is_active): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?=date('d/m/Y', strtotime($tenant->created_at))?>
                                        <br>
                                        <?=date('H:i', strtotime($tenant->created_at))?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="<?=route('admin.tenant.detail', ['id' => $tenant->id])?>" 
                                           class="btn btn-outline-primary" title="Ver detalle">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        
                                        <?php if (!$tenant->deleted_at): ?>
                                            <button type="button" class="btn btn-outline-warning edit-tenant" 
                                                    data-tenant-id="<?=$tenant->id?>"
                                                    data-tenant-name="<?=$this->e($tenant->name)?>"
                                                    data-tenant-domain="<?=$this->e($tenant->domain)?>"
                                                    data-tenant-database="<?=$this->e($tenant->database_name)?>"
                                                    data-tenant-host="<?=$this->e($tenant->database_host)?>"
                                                    data-tenant-active="<?=$tenant->is_active ? '1' : '0'?>"
                                                    title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            
                                            <?php if ($tenant->is_active): ?>
                                                <button type="button" class="btn btn-outline-warning toggle-tenant" 
                                                        data-tenant-id="<?=$tenant->id?>" 
                                                        data-action="deactivate"
                                                        title="Desactivar">
                                                    <i class="bi bi-pause"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-outline-success toggle-tenant" 
                                                        data-tenant-id="<?=$tenant->id?>" 
                                                        data-action="activate"
                                                        title="Activar">
                                                    <i class="bi bi-play"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button type="button" class="btn btn-outline-danger delete-tenant" 
                                                    data-tenant-id="<?=$tenant->id?>" 
                                                    data-tenant-name="<?=$this->e($tenant->name)?>"
                                                    title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline-success restore-tenant" 
                                                    data-tenant-id="<?=$tenant->id?>" 
                                                    data-tenant-name="<?=$this->e($tenant->name)?>"
                                                    title="Restaurar">
                                                <i class="bi bi-arrow-clockwise"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
                <nav aria-label="Paginación de tenants">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['current_page'] > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?=$pagination['current_page'] - 1?><?=$queryString ?? ''?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?=$i == $pagination['current_page'] ? 'active' : ''?>">
                                <a class="page-link" href="?page=<?=$i?><?=$queryString ?? ''?>"><?=$i?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?=$pagination['current_page'] + 1?><?=$queryString ?? ''?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-building display-1 text-muted"></i>
                <h4 class="text-muted mt-3">No hay tenants registrados</h4>
                <p class="text-muted">Comienza creando el primer tenant del sistema.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTenantModal">
                    <i class="bi bi-plus-circle"></i> Crear Primer Tenant
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal para crear tenant -->
<div class="modal fade" id="createTenantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Crear Nuevo Tenant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createTenantForm" method="POST" action="<?=route('admin.tenants.store')?>">
                <div class="modal-body">
                    <?=$this->form()->csrf()?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tenant_name" class="form-label">Nombre del Tenant *</label>
                                <input type="text" class="form-control" id="tenant_name" name="name" required>
                                <div class="form-text">Nombre legible de la empresa/organización.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tenant_domain" class="form-label">Dominio *</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="tenant_domain" name="domain" required>
                                    <span class="input-group-text">.<?=config('app.domain', 'localhost')?></span>
                                </div>
                                <div class="form-text">Subdominio único para el tenant.</div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tenant_database" class="form-label">Base de Datos *</label>
                                <input type="text" class="form-control" id="tenant_database" name="database_name" required>
                                <div class="form-text">Nombre de la base de datos para este tenant.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tenant_host" class="form-label">Servidor de BD</label>
                                <input type="text" class="form-control" id="tenant_host" name="database_host" value="localhost">
                                <div class="form-text">Servidor de base de datos (localhost por defecto).</div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tenant_db_user" class="form-label">Usuario BD</label>
                                <input type="text" class="form-control" id="tenant_db_user" name="database_username">
                                <div class="form-text">Usuario específico para esta BD (opcional).</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tenant_db_pass" class="form-label">Contraseña BD</label>
                                <input type="password" class="form-control" id="tenant_db_pass" name="database_password">
                                <div class="form-text">Contraseña para el usuario de BD (opcional).</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="tenant_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="tenant_active">Tenant activo</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="tenant_config" class="form-label">Configuración Adicional</label>
                        <textarea class="form-control" id="tenant_config" name="config" rows="3" placeholder='{"theme": "light", "language": "es"}'></textarea>
                        <div class="form-text">Configuración adicional en formato JSON.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Crear Tenant
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para editar tenant -->
<div class="modal fade" id="editTenantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Tenant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editTenantForm" method="POST">
                <div class="modal-body">
                    <?=$this->form()->csrf()?>
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" id="edit_tenant_id" name="id">
                    
                    <!-- Los mismos campos que el modal de crear, pero con valores precargados -->
                    <div id="editTenantFormContent">
                        <!-- Se llena dinámicamente con JavaScript -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Generar automáticamente nombre de BD basado en el dominio
    const domainInput = document.getElementById('tenant_domain');
    const databaseInput = document.getElementById('tenant_database');
    
    if (domainInput && databaseInput) {
        domainInput.addEventListener('blur', function() {
            if (this.value && !databaseInput.value) {
                databaseInput.value = 'tenant_' + this.value.toLowerCase().replace(/[^a-z0-9]/g, '_');
            }
        });
    }

    // Editar tenant
    document.querySelectorAll('.edit-tenant').forEach(button => {
        button.addEventListener('click', function() {
            const tenantId = this.getAttribute('data-tenant-id');
            const tenantName = this.getAttribute('data-tenant-name');
            const tenantDomain = this.getAttribute('data-tenant-domain');
            const tenantDatabase = this.getAttribute('data-tenant-database');
            const tenantHost = this.getAttribute('data-tenant-host');
            const tenantActive = this.getAttribute('data-tenant-active');
            
            // Llenar formulario de edición
            document.getElementById('edit_tenant_id').value = tenantId;
            document.getElementById('editTenantForm').action = `<?=route('admin.tenants.update', ['id' => ''])?>${tenantId}`;
            
            // Crear contenido del formulario
            const formContent = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="edit_tenant_name" class="form-label">Nombre del Tenant *</label>
                            <input type="text" class="form-control" id="edit_tenant_name" name="name" value="${tenantName}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="edit_tenant_domain" class="form-label">Dominio *</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="edit_tenant_domain" name="domain" value="${tenantDomain}" required>
                                <span class="input-group-text">.<?=config('app.domain', 'localhost')?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="edit_tenant_database" class="form-label">Base de Datos *</label>
                            <input type="text" class="form-control" id="edit_tenant_database" name="database_name" value="${tenantDatabase}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="edit_tenant_host" class="form-label">Servidor de BD</label>
                            <input type="text" class="form-control" id="edit_tenant_host" name="database_host" value="${tenantHost}">
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="edit_tenant_active" name="is_active" value="1" ${tenantActive === '1' ? 'checked' : ''}>
                        <label class="form-check-label" for="edit_tenant_active">Tenant activo</label>
                    </div>
                </div>
            `;
            
            document.getElementById('editTenantFormContent').innerHTML = formContent;
            
            // Mostrar modal
            new bootstrap.Modal(document.getElementById('editTenantModal')).show();
        });
    });

    // Activar/Desactivar tenant
    document.querySelectorAll('.toggle-tenant').forEach(button => {
        button.addEventListener('click', function() {
            const tenantId = this.getAttribute('data-tenant-id');
            const action = this.getAttribute('data-action');
            const actionText = action === 'activate' ? 'activar' : 'desactivar';
            
            if (confirm(`¿Está seguro de que desea ${actionText} este tenant?`)) {
                fetch(`<?=route('admin.tenants.toggle', ['id' => ''])?>${tenantId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-Token': '<?=$this->form()->csrf()?>',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message || 'Error al realizar la acción');
                    }
                });
            }
        });
    });

    // Eliminar tenant
    document.querySelectorAll('.delete-tenant').forEach(button => {
        button.addEventListener('click', function() {
            const tenantId = this.getAttribute('data-tenant-id');
            const tenantName = this.getAttribute('data-tenant-name');
            
            if (confirm(`¿Está seguro de que desea eliminar el tenant "${tenantName}"? Esta acción no se puede deshacer.`)) {
                fetch(`<?=route('admin.tenants.destroy', ['id' => ''])?>${tenantId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-Token': '<?=$this->form()->csrf()?>',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message || 'Error al eliminar el tenant');
                    }
                });
            }
        });
    });

    // Restaurar tenant
    document.querySelectorAll('.restore-tenant').forEach(button => {
        button.addEventListener('click', function() {
            const tenantId = this.getAttribute('data-tenant-id');
            const tenantName = this.getAttribute('data-tenant-name');
            
            if (confirm(`¿Está seguro de que desea restaurar el tenant "${tenantName}"?`)) {
                fetch(`<?=route('admin.tenants.restore', ['id' => ''])?>${tenantId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-Token': '<?=$this->form()->csrf()?>',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message || 'Error al restaurar el tenant');
                    }
                });
            }
        });
    });
});
</script>

<style>
.tenant-avatar {
    font-weight: bold;
}
.table tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}
.btn-group .btn {
    border-radius: 0.375rem !important;
}
</style>
<?php $this->stop() ?>