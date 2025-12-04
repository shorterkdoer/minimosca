<?php
namespace Database;

use Exception;
use PDO;

class MigrationManager {
    private $connection;
    private $migrationsPath;
    private $migrationsTable = 'migrations';

    public function __construct(Connection $connection, $migrationsPath) {
        $this->connection = $connection;
        $this->migrationsPath = $migrationsPath;
        $this->ensureMigrationsTable();
    }

    private function ensureMigrationsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->migrationsTable}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `migration` VARCHAR(255) NOT NULL,
            `batch` INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->connection->execute($sql);
    }

    public function migrate() {
        $executedMigrations = $this->getExecutedMigrations();
        $migrationFiles = $this->getMigrationFiles();
        
        $pendingMigrations = array_diff($migrationFiles, $executedMigrations);
        
        if (empty($pendingMigrations)) {
            echo "No hay migraciones pendientes.\n";
            return;
        }

        $batch = $this->getNextBatchNumber();
        
        foreach ($pendingMigrations as $migration) {
            echo "Migración: " . $migration . "\n";
        }

        foreach ($pendingMigrations as $migration) {
            $this->runMigration($migration, $batch);
        }

        
        echo "Migraciones completadas.\n";
    }

    public function rollback(int $steps = 1) {
        $batch = $this->getLastBatchNumber();
        $targetBatch = max(0, $batch - $steps);
        
        $migrationsToRollback = $this->getMigrationsByBatch($batch);
        
        foreach ($migrationsToRollback as $migration) {
            $this->rollbackMigration($migration);
        }
        
        echo "Rollback completado.\n";
    }

    public function reset() {
        $migrations = $this->getExecutedMigrations();
        rsort($migrations);
        
        foreach ($migrations as $migration) {
            $this->rollbackMigration($migration);
        }
        
        echo "Todas las migraciones fueron revertidas.\n";
    }

    public function create($name) {
        $timestamp = date('Y_m_d_His');
        $filename = "{$timestamp}_{$name}.php";
        $filepath = $this->migrationsPath . '/' . $filename;
        
        $template = $this->getMigrationTemplate($name);
        file_put_contents($filepath, $template);
        
        echo "Migración creada: {$filename}\n";
        return $filename;
    }

    private function runMigration($migrationName, $batch) {
        require_once $this->migrationsPath . '/' . $migrationName;
        
        $className = $this->getClassNameFromFileName($migrationName);
        $migration = new $className($this->connection);
        
        echo "Ejecutando migración: {$migrationName}\n";
        
        try {
            $this->connection->beginTransaction();
            $migration->up();
            $this->recordMigration($migrationName, $batch);
            $this->connection->commit();
            
            echo "✓ {$migrationName} completada\n";
        } catch (Exception $e) {
            $this->connection->rollBack();
            echo "✗ Error en {$migrationName}: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    private function rollbackMigration($migrationName) {
        require_once $this->migrationsPath . '/' . $migrationName;
        
        $className = $this->getClassNameFromFileName($migrationName);
        $migration = new $className($this->connection);
        
        echo "Revirtiendo migración: {$migrationName}\n";
        
        try {
            $this->connection->beginTransaction();
            $migration->down();
            $this->removeMigration($migrationName);
            $this->connection->commit();
            
            echo "✓ {$migrationName} revertida\n";
        } catch (Exception $e) {
            $this->connection->rollBack();
            echo "✗ Error revirtiendo {$migrationName}: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
 
    private function getMigrationTemplate($name) {
        $className = 'Migration_' . str_replace(' ', '_', ucwords(str_replace('_', ' ', $name)));
        
        return "<?php
use Database\Migration;

class {$className} extends Migration {
    public function up() {
        // Crear tabla desde código
        \$this->createTable('{$this->getTableNameFromMigration($name)}', function(\$table) {
            \$table->id();
            \$table->string('name');
            \$table->timestamps();
        });
        
        // O importar desde archivo SQL
        // \$this->executeSqlFile(__DIR__ . '/sql/{$name}.sql');
    }

    public function down() {
        \$this->dropTable('{$this->getTableNameFromMigration($name)}');
    }
}";
    }

    private function getTableNameFromMigration($migrationName) {
        return str_replace('create_', '', $migrationName);
    }

    private function getClassNameFromFileName($filename) {
        return 'Migration_' . pathinfo($filename, PATHINFO_FILENAME);
    }

    private function getExecutedMigrations() {
        $sql = "SELECT migration FROM {$this->migrationsTable} ORDER BY id";
        $result = $this->connection->query($sql);
        
        return array_column($result, 'migration');
    }

    private function getMigrationFiles() {
        $files = glob($this->migrationsPath . '/*.php');
        return array_map('basename', $files);
    }

    private function getNextBatchNumber() {
        $sql = "SELECT MAX(batch) as max_batch FROM {$this->migrationsTable}";
        $result = $this->connection->query($sql);
        return ($result[0]['max_batch'] ?? 0) + 1;
    }

    private function getLastBatchNumber() {
        $sql = "SELECT MAX(batch) as max_batch FROM {$this->migrationsTable}";
        $result = $this->connection->query($sql);
        return $result[0]['max_batch'] ?? 0;
    }

    private function getMigrationsByBatch($batch) {
        $sql = "SELECT migration FROM {$this->migrationsTable} WHERE batch = ? ORDER BY id DESC";
        $result = $this->connection->query($sql, [$batch]);
        return array_column($result, 'migration');
    }

    private function recordMigration($migration, $batch) {
        $sql = "INSERT INTO {$this->migrationsTable} (migration, batch) VALUES (?, ?)";
        $this->connection->execute($sql, [$migration, $batch]);
    }

    private function removeMigration($migration) {
        $sql = "DELETE FROM {$this->migrationsTable} WHERE migration = ?";
        $this->connection->execute($sql, [$migration]);
    }
}