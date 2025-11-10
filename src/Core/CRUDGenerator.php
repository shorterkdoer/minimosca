<?php
namespace Core;

use Database\Connection;
use Database\MigrationManager;

class CRUDGenerator {
    private $db;
    private $migrationManager;
    private $tableName;
    private $modelName;
    private $controllerName;
    
    public function __construct(Connection $db, MigrationManager $migrationManager) {
        $this->db = $db;
        $this->migrationManager = $migrationManager;
    }
    
    public function generate($tableName, $options = []) {
        $this->tableName = $tableName;
        $this->modelName = $this->toStudlyCase($tableName);
        $this->controllerName = $this->modelName . 'Controller';
        
        $options = array_merge([
            'soft_deletes' => true,
            'timestamps' => true,
            'create_migration' => true,
            'create_model' => true,
            'create_controller' => true,
            'create_views' => true,
            'create_buttons' => true
        ], $options);
        
        // Crear migración
        if ($options['create_migration']) {
            $this->createMigration();
        }
        
        // Crear modelo
        if ($options['create_model']) {
            $this->createModel($options);
        }
        
        // Crear controlador
        if ($options['create_controller']) {
            $this->createController();
        }
        
        // Crear vistas
        if ($options['create_views']) {
            $this->createViews();
        }
        
        // Crear archivos de botones y comandos
        if ($options['create_buttons']) {
            $this->createButtonFiles();
        }
        
        // Agregar rutas
        $this->addRoutes();
        
        return [
            'migration' => $this->getMigrationFileName(),
            'model' => $this->modelName,
            'controller' => $this->controllerName,
            'views' => $this->getViewPaths(),
            'buttons' => $this->getButtonFilePaths()
        ];
    }
    
    private function createMigration() {
        $migrationName = "create_{$this->tableName}_table";
        $fileName = $this->migrationManager->create($migrationName);
        
        // Personalizar el contenido de la migración
        $filePath = $this->migrationManager->getMigrationsPath() . '/' . $fileName;
        $content = $this->getMigrationTemplate();
        file_put_contents($filePath, $content);
        
        return $fileName;
    }
    
    private function getMigrationTemplate() {
        $className = 'Migration_' . str_replace(' ', '_', ucwords(str_replace('_', ' ', "create_{$this->tableName}_table")));
        
        return "<?php
use Database\Migration;

class {$className} extends Migration {
    public function up() {
        \$this->createTable('{$this->tableName}', function(\$table) {
            \$table->id();
            \$table->string('name');
            \$table->text('description')->nullable();
            \$table->boolean('is_active')->default(true);
            \$table->timestamps();
            \$table->softDeletes();
            
            // Agregar más columnas según necesites
            // \$table->string('email')->unique();
            // \$table->integer('category_id');
            // \$table->foreign('category_id')->references('categories')->on('id');
        });
        
        // Insertar datos iniciales si es necesario
        // \$this->seedInitialData();
    }

    public function down() {
        \$this->dropTable('{$this->tableName}');
    }
    
    private function seedInitialData() {
        \$data = [
            ['name' => 'Ejemplo 1', 'description' => 'Descripción 1', 'is_active' => true],
            ['name' => 'Ejemplo 2', 'description' => 'Descripción 2', 'is_active' => true]
        ];
        
        foreach (\$data as \$row) {
            \$this->connection->execute(
                \"INSERT INTO {$this->tableName} (name, description, is_active, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())\",
                [\$row['name'], \$row['description'], \$row['is_active']]
            );
        }
    }
}";
    }
    
    private function createModel($options) {
        $modelPath = __DIR__ . '/../Models/' . $this->modelName . '.php';
        $content = $this->getModelTemplate($options);
        
        file_put_contents($modelPath, $content);
    }
    
    private function getModelTemplate($options) {
        $softDeletes = $options['soft_deletes'] ? "\n    use Traits\SoftDeletes;" : '';
        $softDeletesUse = $options['soft_deletes'] ? "use Traits\SoftDeletes;\n" : '';
        
        return "<?php
namespace Models;

{$softDeletesUse}
class {$this->modelName} extends BaseModel {
    protected \$table = '{$this->tableName}';{$softDeletes}
    
    protected \$fillable = [
        'name', 'description', 'is_active'
    ];
    
    protected \$casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    // Relaciones pueden ir aquí
    // public function category() {
    //     return \$this->belongsTo(Category::class);
    // }
    
    // Scopes útiles
    public function scopeActive(\$query) {
        return \$query->where('is_active', true);
    }
    
    public function scopeSearch(\$query, \$search) {
        return \$query->where(function(\$q) use (\$search) {
            \$q->where('name', 'LIKE', \"%{\$search}%\")
              ->orWhere('description', 'LIKE', \"%{\$search}%\");
        });
    }
}";
    }
    
    private function createController() {
        $controllerPath = __DIR__ . '/../Controllers/' . $this->controllerName . '.php';
        $content = $this->getControllerTemplate();
        
        file_put_contents($controllerPath, $content);
    }
    
    private function getControllerTemplate() {
        $modelVar = lcfirst($this->modelName);
        
        return "<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Models\\{$this->modelName};
use Auth\Auth;

class {$this->controllerName} {
    private \$auth;
    
    public function __construct(Auth \$auth) {
        \$this->auth = \$auth;
    }
    
    public function index(Request \$request, Response \$response) {
        \$search = \$request->get('search');
        \$perPage = \$request->get('per_page', 10);
        
        \$query = {$this->modelName}::query();
        
        if (\$search) {
            \$query->search(\$search);
        }
        
        \${$modelVar}s = \$query->orderBy('created_at', 'DESC')->paginate(\$perPage);
        
        return view('{$this->tableName}.index', [
            '{$modelVar}s' => \${$modelVar}s,
            'search' => \$search,
            'title' => 'Gestión de " . $this->toHumanReadable($this->tableName) . "'
        ]);
    }
    
    public function create(Request \$request, Response \$response) {
        return view('{$this->tableName}.form', [
            'title' => 'Crear " . $this->toHumanReadable($this->tableName) . "',
            'action' => route('{$this->tableName}.store')
        ]);
    }
    
    public function store(Request \$request, Response \$response) {
        \$data = \$request->post();
        \$data['created_by'] = \$this->auth->id();
        
        \${$modelVar} = {$this->modelName}::create(\$data);
        
        return \$response->redirect(route('{$this->tableName}.index'))
                        ->with('success', '" . $this->toHumanReadable($this->tableName) . " creado exitosamente');
    }
    
    public function show(Request \$request, Response \$response, \$id) {
        \${$modelVar} = {$this->modelName}::findOrFail(\$id);
        
        return view('{$this->tableName}.show', [
            '{$modelVar}' => \${$modelVar},
            'title' => 'Ver " . $this->toHumanReadable($this->tableName) . "'
        ]);
    }
    
    public function edit(Request \$request, Response \$response, \$id) {
        \${$modelVar} = {$this->modelName}::findOrFail(\$id);
        
        return view('{$this->tableName}.form', [
            '{$modelVar}' => \${$modelVar},
            'title' => 'Editar " . $this->toHumanReadable($this->tableName) . "',
            'action' => route('{$this->tableName}.update', ['id' => \$id]),
            'method' => 'PUT'
        ]);
    }
    
    public function update(Request \$request, Response \$response, \$id) {
        \${$modelVar} = {$this->modelName}::findOrFail(\$id);
        
        \$data = \$request->post();
        \$data['updated_by'] = \$this->auth->id();
        
        \${$modelVar}->update(\$data);
        
        return \$response->redirect(route('{$this->tableName}.index'))
                        ->with('success', '" . $this->toHumanReadable($this->tableName) . " actualizado exitosamente');
    }
    
    public function destroy(Request \$request, Response \$response, \$id) {
        \${$modelVar} = {$this->modelName}::findOrFail(\$id);
        \${$modelVar}->delete();
        
        if (\$request->isJson()) {
            return \$response->json(['success' => true, 'message' => 'Registro eliminado']);
        }
        
        return \$response->redirect(route('{$this->tableName}.index'))
                        ->with('success', '" . $this->toHumanReadable($this->tableName) . " eliminado exitosamente');
    }
    
    public function export(Request \$request, Response \$response) {
        \${$modelVar}s = {$this->modelName}::all();
        
        // Implementar lógica de exportación (CSV, Excel, etc.)
        \$csvData = \$this->generateCSV(\${$modelVar}s);
        
        \$response->setHeader('Content-Type', 'text/csv')
                 ->setHeader('Content-Disposition', 'attachment; filename=\"{$this->tableName}_' . date('Y-m-d') . '.csv\"')
                 ->setContent(\$csvData);
        
        return \$response;
    }
    
    private function generateCSV(\$data) {
        \$output = fopen('php://output', 'w');
        ob_start();
        
        // Headers
        fputcsv(\$output, ['ID', 'Nombre', 'Descripción', 'Activo', 'Creado']);
        
        // Data
        foreach (\$data as \$item) {
            fputcsv(\$output, [
                \$item->id,
                \$item->name,
                \$item->description,
                \$item->is_active ? 'Sí' : 'No',
                \$item->created_at
            ]);
        }
        
        return ob_get_clean();
    }
}";
    }
    
    private function createViews() {
        $viewsDir = __DIR__ . '/../views/' . $this->tableName;
        if (!is_dir($viewsDir)) {
            mkdir($viewsDir, 0755, true);
        }
        
        $this->createIndexView($viewsDir);
        $this->createFormView($viewsDir);
        $this->createShowView($viewsDir);
    }
    
    private function createIndexView($viewsDir) {
        $modelVar = lcfirst($this->modelName);
        $humanName = $this->toHumanReadable($this->tableName);
        
        $content = <<<HTML
<?php \$this->layout('layouts/app', ['title' => \$title]) ?>

<?php \$this->start('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><?=\$title?></h2>
    <div>
        <?php if (file_exists(config_path("{$this->tableName}.comandos.php"))): ?>
            <?php \$comandos = include config_path("{$this->tableName}.comandos.php") ?>
            <?php foreach (\$comandos as \$comando): ?>
                <button class="btn btn-<?=\$comando['color']?> me-2" 
                        onclick="<?=\$comando['action']?>">
                    <i class="bi bi-<?=\$comando['icon']?>"></i>
                    <?=\$comando['text']?>
                </button>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <a href="<?=route('{$this->tableName}.create')?>" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nuevo
        </a>
    </div>
</div>

<!-- Buscador -->
<form method="GET" class="row mb-4">
    <div class="col-md-6">
        <div class="input-group">
            <input type="text" name="search" class="form-control" 
                   placeholder="Buscar..." value="<?=\$this->e(\$search ?? '')?>">
            <button class="btn btn-outline-secondary" type="submit">
                <i class="bi bi-search"></i>
            </button>
        </div>
    </div>
</form>

<!-- Grilla -->
<div class="card">
    <div class="card-body">
        <?php if (count(\${$modelVar}s) > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Activo</th>
                            <th>Creado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (\${$modelVar}s as \${$modelVar}): ?>
                            <tr>
                                <td><?=\${$modelVar}->id?></td>
                                <td><?=\$this->e(\${$modelVar}->name)?></td>
                                <td><?=\$this->e(\${$modelVar}->description)?></td>
                                <td>
                                    <span class="badge bg-<?=\${$modelVar}->is_active ? 'success' : 'danger'?>">
                                        <?=\${$modelVar}->is_active ? 'Sí' : 'No'?>
                                    </span>
                                </td>
                                <td><?=\${$modelVar}->created_at?></td>
                                <td>
                                    <?php if (file_exists(config_path("{$this->tableName}.botones.php"))): ?>
                                        <?php \$botones = include config_path("{$this->tableName}.botones.php") ?>
                                        <?php foreach (\$botones['actions'] as \$accion): ?>
                                            <button class="btn btn-sm btn-<?=\$accion['color']?> me-1"
                                                    onclick="executeAction('<?=\$accion['action']?>', <?=\${$modelVar}->id?>)"
                                                    title="<?=\$accion['text']?>">
                                                <i class="bi bi-<?=\$accion['icon']?>"></i>
                                            </button>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <!-- Botones por defecto -->
                                        <a href="<?=route('{$this->tableName}.edit', ['id' => \${$modelVar}->id])?>" 
                                           class="btn btn-sm btn-primary me-1" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button class="btn btn-sm btn-danger" 
                                                onclick="confirmDelete(<?=\${$modelVar}->id?>)" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Paginación -->
            <?php if (method_exists(\${$modelVar}s, 'links')): ?>
                <div class="d-flex justify-content-center">
                    <?=\${$modelVar}s->links()?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="bi bi-inbox display-1 text-muted"></i>
                <h4 class="text-muted">No hay registros</h4>
                <p class="text-muted">No se encontraron <?=\$this->e(\$humanName)?> en el sistema.</p>
                <a href="<?=route('{$this->tableName}.create')?>" class="btn btn-primary">
                    Crear el primero
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de confirmación -->
<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="modalMessage">¿Está seguro de que desea realizar esta acción?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmAction">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script>
function executeAction(action, id) {
    switch(action) {
        case 'edit':
            window.location.href = '<?=route('{$this->tableName}.edit', ['id' => ''])?>' + id;
            break;
        case 'delete':
            confirmDelete(id);
            break;
        case 'show':
            window.location.href = '<?=route('{$this->tableName}.show', ['id' => ''])?>' + id;
            break;
        // Agregar más acciones según necesites
    }
}

function confirmDelete(id) {
    const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
    const confirmBtn = document.getElementById('confirmAction');
    
    document.getElementById('modalMessage').textContent = 
        '¿Está seguro de que desea eliminar este registro? Esta acción no se puede deshacer.';
    
    confirmBtn.onclick = function() {
        fetch('<?=route('{$this->tableName}.destroy', ['id' => ''])?>' + id, {
            method: 'DELETE',
            headers: {
                'X-CSRF-Token': '<?=\$this->form()->csrf()?>',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    };
    
    modal.show();
}
</script>
<?php \$this->stop() ?>
HTML;

        file_put_contents($viewsDir . '/index.php', $content);
    }
    
    private function createFormView($viewsDir) {
        $modelVar = lcfirst($this->modelName);
        $humanName = $this->toHumanReadable($this->tableName);
        
        $content = <<<HTML
<?php \$this->layout('layouts/app', ['title' => \$title]) ?>

<?php \$this->start('content') ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0"><?=\$title?></h4>
            </div>
            <div class="card-body">
                <form action="<?=\$action?>" method="POST">
                    <?php if (isset(\$method)): ?>
                        <input type="hidden" name="_method" value="<?=\$method?>">
                    <?php endif; ?>
                    
                    <?=\$this->form()->csrf()?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?=isset(\${$modelVar}) ? \$this->e(\${$modelVar}->name) : ''?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Descripción</label>
                        <textarea class="form-control" id="description" name="description" 
                                  rows="3"><?=isset(\${$modelVar}) ? \$this->e(\${$modelVar}->description) : ''?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   value="1" <?=isset(\${$modelVar}) && \${$modelVar}->is_active ? 'checked' : ''?>>
                            <label class="form-check-label" for="is_active">Activo</label>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="<?=route('{$this->tableName}.index')?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php \$this->stop() ?>
HTML;

        file_put_contents($viewsDir . '/form.php', $content);
    }
    
    private function createShowView($viewsDir) {
        $modelVar = lcfirst($this->modelName);
        
        $content = <<<HTML
<?php \$this->layout('layouts/app', ['title' => \$title]) ?>

<?php \$this->start('content') ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><?=\$title?></h4>
                <a href="<?=route('{$this->tableName}.index')?>" class="btn btn-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-3">ID:</dt>
                    <dd class="col-sm-9"><?=\${$modelVar}->id?></dd>
                    
                    <dt class="col-sm-3">Nombre:</dt>
                    <dd class="col-sm-9"><?=\$this->e(\${$modelVar}->name)?></dd>
                    
                    <dt class="col-sm-3">Descripción:</dt>
                    <dd class="col-sm-9"><?=\$this->e(\${$modelVar}->description)?></dd>
                    
                    <dt class="col-sm-3">Activo:</dt>
                    <dd class="col-sm-9">
                        <span class="badge bg-<?=\${$modelVar}->is_active ? 'success' : 'danger'?>">
                            <?=\${$modelVar}->is_active ? 'Sí' : 'No'?>
                        </span>
                    </dd>
                    
                    <dt class="col-sm-3">Creado:</dt>
                    <dd class="col-sm-9"><?=\${$modelVar}->created_at?></dd>
                    
                    <dt class="col-sm-3">Actualizado:</dt>
                    <dd class="col-sm-9"><?=\${$modelVar}->updated_at?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
<?php \$this->stop() ?>
HTML;

        file_put_contents($viewsDir . '/show.php', $content);
    }
    
    private function createButtonFiles() {
        $configDir = __DIR__ . '/../config/crud';
        if (!is_dir($configDir)) {
            mkdir($configDir, 0755, true);
        }
        
        // Archivo de botones de acción
        $botones = [
            'actions' => [
                'edit' => [
                    'icon' => 'pencil',
                    'color' => 'primary',
                    'text' => 'Editar',
                    'action' => 'edit'
                ],
                'show' => [
                    'icon' => 'eye',
                    'color' => 'info',
                    'text' => 'Ver',
                    'action' => 'show'
                ],
                'delete' => [
                    'icon' => 'trash',
                    'color' => 'danger',
                    'text' => 'Eliminar',
                    'action' => 'delete'
                ]
            ]
        ];
        
        file_put_contents($configDir . "/{$this->tableName}.botones.php", "<?php\nreturn " . var_export($botones, true) . ";");
        
        // Archivo de comandos
        $comandos = [
            'export' => [
                'icon' => 'download',
                'color' => 'success',
                'text' => 'Exportar',
                'action' => "window.location.href = '" . route("{$this->tableName}.export") . "'"
            ],
            'import' => [
                'icon' => 'upload',
                'color' => 'warning',
                'text' => 'Importar',
                'action' => "alert('Funcionalidad de importación en desarrollo')"
            ]
        ];
        
        file_put_contents($configDir . "/{$this->tableName}.comandos.php", "<?php\nreturn " . var_export($comandos, true) . ";");
    }
    
    private function addRoutes() {
        $routesFile = __DIR__ . '/../routes.php';
        $routesContent = file_get_contents($routesFile);
        
        $newRoute = "\n// CRUD routes for {$this->tableName}\n";
        $newRoute .= "\$router->resource('/{$this->tableName}', '{$this->controllerName}');\n";
        $newRoute .= "\$router->get('/{$this->tableName}/export', '{$this->controllerName}@export')->name('{$this->tableName}.export');\n";
        
        // Buscar donde insertar (después del último grupo o al final)
        if (strpos($routesContent, '// Rutas de tenant específico') !== false) {
            $routesContent = str_replace(
                '// Rutas de tenant específico',
                "// Rutas de tenant específico\n{$newRoute}",
                $routesContent
            );
        } else {
            $routesContent .= $newRoute;
        }
        
        file_put_contents($routesFile, $routesContent);
    }
    
    private function toStudlyCase($string) {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $string)));
    }
    
    private function toHumanReadable($string) {
        return ucwords(str_replace('_', ' ', $string));
    }
    
    private function getMigrationFileName() {
        return "create_{$this->tableName}_table.php";
    }
    
    private function getViewPaths() {
        return [
            'index' => "views/{$this->tableName}/index.php",
            'form' => "views/{$this->tableName}/form.php",
            'show' => "views/{$this->tableName}/show.php"
        ];
    }
    
    private function getButtonFilePaths() {
        return [
            'botones' => "config/crud/{$this->tableName}.botones.php",
            'comandos' => "config/crud/{$this->tableName}.comandos.php"
        ];
    }
}