<?php
namespace Core;

use Database\Connection;
use Database\MigrationManager;

class MasterDetailGenerator {
    private $db;
    private $migrationManager;
    private $crudGenerator;
    
    public function __construct(Connection $db, MigrationManager $migrationManager) {
        $this->db = $db;
        $this->migrationManager = $migrationManager;
        $this->crudGenerator = new CRUDGenerator($db, $migrationManager);
    }
    
    public function generate($masterTable, $detailTables, $options = []) {
        $options = array_merge([
            'relationship_type' => 'one_to_many', // one_to_many o many_to_many
            'create_master' => true,
            'create_details' => true,
            'create_combined_views' => true
        ], $options);
        
        $results = [];
        
        // Generar CRUD del maestro
        if ($options['create_master']) {
            $results['master'] = $this->crudGenerator->generate($masterTable, $options);
        }
        
        // Generar CRUDs de los detalles
        $results['details'] = [];
        foreach ($detailTables as $detailTable => $detailConfig) {
            if ($options['create_details']) {
                $detailOptions = array_merge($options, $detailConfig['options'] ?? []);
                $results['details'][$detailTable] = $this->crudGenerator->generate($detailTable, $detailOptions);
            }
            
            // Crear migración para la relación
            $this->createRelationshipMigration($masterTable, $detailTable, $detailConfig, $options);
            
            // Crear vistas combinadas
            if ($options['create_combined_views']) {
                $this->createMasterDetailViews($masterTable, $detailTable, $detailConfig);
            }
        }
        
        // Crear controlador combinado
        $this->createMasterDetailController($masterTable, $detailTables, $options);
        
        // Agregar rutas específicas para Master-Detail
        $this->addMasterDetailRoutes($masterTable, $detailTables);
        
        return $results;
    }
    
    private function createRelationshipMigration($masterTable, $detailTable, $detailConfig, $options) {
        $migrationName = "create_{$masterTable}_{$detailTable}_relationship";
        $fileName = $this->migrationManager->create($migrationName);
        
        $filePath = $this->migrationManager->getMigrationsPath() . '/' . $fileName;
        $content = $this->getRelationshipMigrationTemplate($masterTable, $detailTable, $detailConfig, $options);
        
        file_put_contents($filePath, $content);
        return $fileName;
    }
    
    private function getRelationshipMigrationTemplate($masterTable, $detailTable, $detailConfig, $options) {
        $masterModel = $this->toStudlyCase($masterTable);
        $detailModel = $this->toStudlyCase($detailTable);
        $className = 'Migration_Create_' . $masterModel . '_' . $detailModel . '_Relationship';
        
        $relationshipType = $detailConfig['relationship_type'] ?? 'one_to_many';
        $foreignKey = $detailConfig['foreign_key'] ?? "{$masterTable}_id";
        $pivotTable = $detailConfig['pivot_table'] ?? "{$masterTable}_{$detailTable}";
        
        if ($relationshipType === 'one_to_many') {
            return "<?php
use Database\Migration;

class {$className} extends Migration {
    public function up() {
        // Agregar clave foránea a la tabla detalle
        \$this->alterTable('{$detailTable}', function(\$table) {
            \$table->bigInteger('{$foreignKey}')->unsigned()->nullable();
            \$table->foreign('{$foreignKey}')->references('{$masterTable}')->on('id')->onDelete('cascade');
            \$table->index('{$foreignKey}');
        });
        
        // Datos de ejemplo para la relación
        \$this->seedRelationshipData();
    }

    public function down() {
        \$this->alterTable('{$detailTable}', function(\$table) {
            \$table->dropForeign(['{$foreignKey}']);
            \$table->dropColumn('{$foreignKey}');
        });
    }
    
    private function seedRelationshipData() {
        // Insertar datos de ejemplo para desarrollo
        \$masterIds = \$this->connection->query(\"SELECT id FROM {$masterTable} LIMIT 3\");
        
        if (!empty(\$masterIds)) {
            foreach (\$masterIds as \$master) {
                \$this->connection->execute(
                    \"INSERT INTO {$detailTable} (name, {$foreignKey}, created_at, updated_at) VALUES (?, ?, NOW(), NOW())\",
                    ['Detalle para ' . \$master['id'], \$master['id']]
                );
            }
        }
    }
}";
        } else {
            // many_to_many relationship
            return "<?php
use Database\Migration;

class {$className} extends Migration {
    public function up() {
        // Crear tabla pivote
        \$this->createTable('{$pivotTable}', function(\$table) {
            \$table->id();
            \$table->bigInteger('{$masterTable}_id')->unsigned();
            \$table->bigInteger('{$detailTable}_id')->unsigned();
            \$table->timestamps();
            
            \$table->foreign('{$masterTable}_id')->references('{$masterTable}')->on('id')->onDelete('cascade');
            \$table->foreign('{$detailTable}_id')->references('{$detailTable}')->on('id')->onDelete('cascade');
            
            \$table->unique(['{$masterTable}_id', '{$detailTable}_id']);
        });
        
        // Datos de ejemplo para la relación
        \$this->seedRelationshipData();
    }

    public function down() {
        \$this->dropTable('{$pivotTable}');
    }
    
    private function seedRelationshipData() {
        // Insertar datos de ejemplo para desarrollo
        \$masterIds = \$this->connection->query(\"SELECT id FROM {$masterTable} LIMIT 2\");
        \$detailIds = \$this->connection->query(\"SELECT id FROM {$detailTable} LIMIT 3\");
        
        if (!empty(\$masterIds) && !empty(\$detailIds)) {
            foreach (\$masterIds as \$master) {
                foreach (\$detailIds as \$detail) {
                    \$this->connection->execute(
                        \"INSERT INTO {$pivotTable} ({$masterTable}_id, {$detailTable}_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())\",
                        [\$master['id'], \$detail['id']]
                    );
                }
            }
        }
    }
}";
        }
    }
    
    private function createMasterDetailViews($masterTable, $detailTable, $detailConfig) {
        $viewsDir = __DIR__ . '/../../views/' . $masterTable;
        if (!is_dir($viewsDir)) {
            mkdir($viewsDir, 0755, true);
        }
        
        $masterModel = $this->toStudlyCase($masterTable);
        $detailModel = $this->toStudlyCase($detailTable);
        $masterVar = lcfirst($masterModel);
        $detailVar = lcfirst($detailModel);
        
        // Vista de detalles integrada en el show del maestro
        $this->createIntegratedDetailView($viewsDir, $masterTable, $detailTable, $detailConfig);
        
        // Vista parcial para los detalles
        $this->createDetailPartialView($viewsDir, $masterTable, $detailTable, $detailConfig);
        
        // Modal para agregar/editar detalles
        $this->createDetailModalView($viewsDir, $masterTable, $detailTable, $detailConfig);
    }
    
    private function createIntegratedDetailView($viewsDir, $masterTable, $detailTable, $detailConfig) {
        $masterModel = $this->toStudlyCase($masterTable);
        $detailModel = $this->toStudlyCase($detailTable);
        $masterVar = lcfirst($masterModel);
        $detailVar = lcfirst($detailModel);
        
        $relationshipType = $detailConfig['relationship_type'] ?? 'one_to_many';
        $foreignKey = $detailConfig['foreign_key'] ?? "{$masterTable}_id";
        
        $content = "<?php \$this->layout('layouts/app', ['title' => 'Detalles de ' . {$masterVar}->name]) ?>

<?php \$this->start('content') ?>
<div class=\"row\">
    <div class=\"col-md-12\">
        <div class=\"d-flex justify-content-between align-items-center mb-4\">
            <h2>Detalles de <?={$masterVar}->name?></h2>
            <div>
                <a href=\"<?=route('{$masterTable}.index')?>\" class=\"btn btn-secondary\">
                    <i class=\"bi bi-arrow-left\"></i> Volver
                </a>
                <button class=\"btn btn-primary\" data-bs-toggle=\"modal\" data-bs-target=\"#add{$detailModel}Modal\">
                    <i class=\"bi bi-plus-circle\"></i> Agregar Detalle
                </button>
            </div>
        </div>
        
        <!-- Información del Maestro -->
        <div class=\"card mb-4\">
            <div class=\"card-header\">
                <h5 class=\"mb-0\">Información Principal</h5>
            </div>
            <div class=\"card-body\">
                <div class=\"row\">
                    <div class=\"col-md-6\">
                        <strong>Nombre:</strong> <?={$masterVar}->name?>
                    </div>
                    <div class=\"col-md-6\">
                        <strong>Creado:</strong> <?={$masterVar}->created_at?>
                    </div>
                </div>
                <?php if (!empty({$masterVar}->description)): ?>
                    <div class=\"row mt-2\">
                        <div class=\"col-12\">
                            <strong>Descripción:</strong> <?={$masterVar}->description?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Lista de Detalles -->
        <div class=\"card\">
            <div class=\"card-header\">
                <h5 class=\"mb-0\">Detalles Relacionados</h5>
            </div>
            <div class=\"card-body\">
                <div id=\"details-container\">
                    <?php if (!empty({$masterVar}->{$detailVar}s) && count({$masterVar}->{$detailVar}s) > 0): ?>
                        <div class=\"table-responsive\">
                            <table class=\"table table-striped\">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Descripción</th>
                                        <th>Creado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ({$masterVar}->{$detailVar}s as \${$detailVar}): ?>
                                        <tr>
                                            <td><?=\${$detailVar}->id?></td>
                                            <td><?=\${$detailVar}->name?></td>
                                            <td><?=\${$detailVar}->description ?? 'N/A'?></td>
                                            <td><?=\${$detailVar}->created_at?></td>
                                            <td>
                                                <button class=\"btn btn-sm btn-primary edit-detail\" 
                                                        data-id=\"<?=\${$detailVar}->id?>\" 
                                                        data-name=\"<?=\${$detailVar}->name?>\" 
                                                        data-description=\"<?=\${$detailVar}->description ?? ''?>\"
                                                        title=\"Editar\">
                                                    <i class=\"bi bi-pencil\"></i>
                                                </button>
                                                <button class=\"btn btn-sm btn-danger delete-detail\" 
                                                        data-id=\"<?=\${$detailVar}->id?>\" 
                                                        title=\"Eliminar\">
                                                    <i class=\"bi bi-trash\"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class=\"text-center py-4\">
                            <i class=\"bi bi-inbox display-1 text-muted\"></i>
                            <p class=\"text-muted\">No hay detalles registrados</p>
                            <button class=\"btn btn-primary\" data-bs-toggle=\"modal\" data-bs-target=\"#add{$detailModel}Modal\">
                                Agregar el primero
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para agregar/editar detalle -->
<?php include '_{$detailTable}_modal.php' ?>

<script>
// JavaScript para manejar los detalles
document.addEventListener('DOMContentLoaded', function() {
    // Editar detalle
    document.querySelectorAll('.edit-detail').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const description = this.getAttribute('data-description');
            
            document.getElementById('detail_id').value = id;
            document.getElementById('detail_name').value = name;
            document.getElementById('detail_description').value = description;
            
            document.getElementById('modalTitle').textContent = 'Editar Detalle';
            new bootstrap.Modal(document.getElementById('add{$detailModel}Modal')).show();
        });
    });
    
    // Eliminar detalle
    document.querySelectorAll('.delete-detail').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            if (confirm('¿Está seguro de que desea eliminar este detalle?')) {
                fetch(`<?=route('{$masterTable}.{$detailTable}.destroy', ['id' => ''])?>\${id}`, {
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
            }
        });
    });
    
    // Limpiar modal al cerrar
    document.getElementById('add{$detailModel}Modal').addEventListener('hidden.bs.modal', function() {
        document.getElementById('detailForm').reset();
        document.getElementById('detail_id').value = '';
        document.getElementById('modalTitle').textContent = 'Agregar Detalle';
    });
});
</script>
<?php \$this->stop() ?>";

        file_put_contents($viewsDir . "/{$detailTable}_integrated.php", $content);
    }
    
    private function createMasterDetailController($masterTable, $detailTables, $options) {
        $controllerName = $this->toStudlyCase($masterTable) . 'DetailController';
        $controllerPath = __DIR__ . '/../Controllers/' . $controllerName . '.php';
        
        $content = $this->getMasterDetailControllerTemplate($masterTable, $detailTables, $options);
        file_put_contents($controllerPath, $content);
    }
    
    private function getMasterDetailControllerTemplate($masterTable, $detailTables, $options) {
        $masterModel = $this->toStudlyCase($masterTable);
        $masterVar = lcfirst($masterModel);
        
        $methods = '';
        foreach ($detailTables as $detailTable => $detailConfig) {
            $detailModel = $this->toStudlyCase($detailTable);
            $detailVar = lcfirst($detailModel);
            $relationshipType = $detailConfig['relationship_type'] ?? 'one_to_many';
            
            $methods .= "
    public function {$detailTable}Index(Request \$request, Response \$response, \${$masterTable}Id) {
        \${$masterVar} = {$masterModel}::findOrFail(\${$masterTable}Id);
        \${$detailVar}s = \${$masterVar}->{$detailVar}s();
        
        return view('{$masterTable}.{$detailTable}_integrated', [
            '{$masterVar}' => \${$masterVar},
            '{$detailVar}s' => \${$detailVar}s
        ]);
    }
    
    public function {$detailTable}Store(Request \$request, Response \$response, \${$masterTable}Id) {
        \${$masterVar} = {$masterModel}::findOrFail(\${$masterTable}Id);
        \$data = \$request->post();
        \$data['{$masterTable}_id'] = \${$masterTable}Id;
        
        \${$detailVar} = {$detailModel}::create(\$data);
        
        return \$response->json([
            'success' => true,
            'message' => 'Detalle creado exitosamente',
            'data' => \${$detailVar}
        ]);
    }
    
    public function {$detailTable}Update(Request \$request, Response \$response, \${$masterTable}Id, \$id) {
        \${$detailVar} = {$detailModel}::findOrFail(\$id);
        \${$detailVar}->update(\$request->post());
        
        return \$response->json([
            'success' => true,
            'message' => 'Detalle actualizado exitosamente'
        ]);
    }
    
    public function {$detailTable}Destroy(Request \$request, Response \$response, \${$masterTable}Id, \$id) {
        \${$detailVar} = {$detailModel}::findOrFail(\$id);
        \${$detailVar}->delete();
        
        return \$response->json([
            'success' => true,
            'message' => 'Detalle eliminado exitosamente'
        ]);
    }
            ";
        }
        
        return "<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Models\\{$masterModel};
use Auth\Auth;

class {$controllerName} {
    private \$auth;
    
    public function __construct(Auth \$auth) {
        \$this->auth = \$auth;
    }
    {$methods}
}";
    }
    
    private function addMasterDetailRoutes($masterTable, $detailTables) {
        $routesFile = __DIR__ . '/../../routes.php';
        $content = file_get_contents($routesFile);
        
        $newRoutes = "\n// Master-Detail routes for {$masterTable}\n";
        $controllerName = $this->toStudlyCase($masterTable) . 'DetailController';
        
        foreach ($detailTables as $detailTable => $detailConfig) {
            $newRoutes .= "
// {$masterTable} - {$detailTable} routes
\$router->get('/{$masterTable}/{id}/{$detailTable}', '{$controllerName}@{$detailTable}Index')->name('{$masterTable}.{$detailTable}.index');
\$router->post('/{$masterTable}/{id}/{$detailTable}', '{$controllerName}@{$detailTable}Store')->name('{$masterTable}.{$detailTable}.store');
\$router->put('/{$masterTable}/{id}/{$detailTable}/{detailId}', '{$controllerName}@{$detailTable}Update')->name('{$masterTable}.{$detailTable}.update');
\$router->delete('/{$masterTable}/{id}/{$detailTable}/{detailId}', '{$controllerName}@{$detailTable}Destroy')->name('{$masterTable}.{$detailTable}.destroy');
            ";
        }
        
        file_put_contents($routesFile, $content . $newRoutes);
    }
    
    private function toStudlyCase($string) {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $string)));
    }
}