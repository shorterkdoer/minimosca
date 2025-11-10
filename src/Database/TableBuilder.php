<?php
namespace Database;

class TableBuilder {
    private $tableName;
    private $columns = [];
    private $indexes = [];
    private $foreignKeys = [];
    private $isAlter = false;
    private $alterActions = [];

    public function __construct($tableName, $isAlter = false) {
        $this->tableName = $tableName;
        $this->isAlter = $isAlter;
    }

    public function id($name = 'id') { return $this->bigIncrements($name); }
    public function bigIncrements($name) { return $this->addColumn($name, 'BIGINT', ['auto_increment' => true, 'primary' => true]); }
    public function string($name, $length = 255) { return $this->addColumn($name, "VARCHAR($length)"); }
    public function text($name) { return $this->addColumn($name, 'TEXT'); }
    public function integer($name) { return $this->addColumn($name, 'INT'); }
    public function boolean($name) { return $this->addColumn($name, 'TINYINT(1)'); }
    public function date($name) { return $this->addColumn($name, 'DATE'); }
    public function dateTime($name) { return $this->addColumn($name, 'DATETIME'); }
    public function timestamp($name) { return $this->addColumn($name, 'TIMESTAMP'); }

    public function timestamps() {
        $this->timestamp('created_at')->nullable();
        $this->timestamp('updated_at')->nullable();
    }

    public function softDeletes() {
        $this->timestamp('deleted_at')->nullable();
    }

    public function nullable() {
        $this->getLastColumn()['nullable'] = true;
        return $this;
    }

    public function default($value) {
        $this->getLastColumn()['default'] = $value;
        return $this;
    }

    public function unique($indexName = null) {
        $column = $this->getLastColumn();
        $indexName = $indexName ?: "{$this->tableName}_{$column['name']}_unique";
        $this->indexes[] = [
            'type' => 'UNIQUE',
            'name' => $indexName,
            'columns' => [$column['name']]
        ];
        return $this;
    }

    public function buildCreateSql() {
        $sql = "CREATE TABLE `{$this->tableName}` (\n";
        $columnDefinitions = [];
        
        foreach ($this->columns as $column) {
            $columnDefinitions[] = $this->buildColumnDefinition($column);
        }
        
        $primaryKey = '';
        foreach ($this->columns as $column) {
            if ($column['primary']) {
                $primaryKey = "PRIMARY KEY (`{$column['name']}`)";
                break;
            }
        }
        
        if ($primaryKey) $columnDefinitions[] = $primaryKey;
        foreach ($this->indexes as $index) {
            $columnDefinitions[] = $this->buildIndexDefinition($index);
        }
        
        $sql .= "    " . implode(",\n    ", $columnDefinitions) . "\n)";
        $sql .= " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        return $sql;
    }

    private function buildColumnDefinition($column) {
        $definition = "`{$column['name']}` {$column['type']}";
        if (!$column['nullable']) $definition .= " NOT NULL";
        if ($column['default'] !== null) {
            $default = is_string($column['default']) ? "'{$column['default']}'" : $column['default'];
            $definition .= " DEFAULT {$default}";
        }
        if ($column['auto_increment']) $definition .= " AUTO_INCREMENT";
        return $definition;
    }

    private function buildIndexDefinition($index) {
        $columns = implode('`, `', $index['columns']);
        return "{$index['type']} `{$index['name']}` (`{$columns}`)";
    }

    private function addColumn($name, $type, $options = []) {
        if ($this->isAlter) {
            $this->alterActions[] = ['type' => 'ADD_COLUMN', 'name' => $name, 'column_type' => $type, 'options' => $options];
        } else {
            $this->columns[] = array_merge([
                'name' => $name, 'type' => $type, 'nullable' => false, 'default' => null,
                'auto_increment' => false, 'primary' => false, 'unsigned' => false
            ], $options);
        }
        return $this;
    }

    private function getLastColumn() {
        if ($this->isAlter) return end($this->alterActions)['options'];
        return end($this->columns);
    }
}