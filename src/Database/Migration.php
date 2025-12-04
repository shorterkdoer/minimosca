<?php
namespace Database;

abstract class Migration {
    protected $connection;
    protected $tableName;
    
    public function __construct(Connection $connection) {
        $this->connection = $connection;
    }
    
    abstract public function up();
    abstract public function down();
    
    protected function createTable($tableName, callable $blueprint) {
        $this->tableName = $tableName;
        $table = new TableBuilder($tableName);
        $blueprint($table);
        $sql = $table->buildCreateSql();
        echo "\n";
        echo "\n";
        echo $sql . "\n"; // Línea añadida para depuración
        echo "\n";
        echo "\n";
        $this->connection->execute($sql);
    }
    
    protected function alterTable($tableName, callable $blueprint) {
        $table = new TableBuilder($tableName, true);
        $blueprint($table);
        $sql = $table->buildAlterSql();
        $this->connection->execute($sql);
    }
    
    protected function dropTable($tableName) {
        $sql = "DROP TABLE IF EXISTS `{$tableName}`";
        $this->connection->execute($sql);
    }
    
    protected function executeSqlFile($filePath) {
        if (!file_exists($filePath)) {
            throw new \Exception("Archivo SQL no encontrado: {$filePath}");
        }
        $sql = file_get_contents($filePath);
        $this->connection->execute($sql);
    }
}