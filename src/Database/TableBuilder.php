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

    // ==================== MÉTODOS PARA DEFINIR COLUMNAS ====================

    public function id($name = 'id') {
        return $this->bigIncrements($name);
    }

    public function bigIncrements($name) {
        return $this->addColumn($name, 'BIGINT', [
            'auto_increment' => true, 
            'primary' => true,
            'unsigned' => true
        ]);
    }

    public function increments($name) {
        return $this->addColumn($name, 'INT', [
            'auto_increment' => true, 
            'primary' => true,
            'unsigned' => true
        ]);
    }

    public function bigInteger($name) {
        return $this->addColumn($name, 'BIGINT');
    }

    public function integer($name) {
        return $this->addColumn($name, 'INT');
    }

    public function smallInteger($name) {
        return $this->addColumn($name, 'SMALLINT');
    }

    public function tinyInteger($name) {
        return $this->addColumn($name, 'TINYINT');
    }

    public function string($name, $length = 255) {
        return $this->addColumn($name, "VARCHAR($length)");
    }

    public function char($name, $length = 255) {
        return $this->addColumn($name, "CHAR($length)");
    }

    public function text($name) {
        return $this->addColumn($name, 'TEXT');
    }

    public function mediumText($name) {
        return $this->addColumn($name, 'MEDIUMTEXT');
    }

    public function longText($name) {
        return $this->addColumn($name, 'LONGTEXT');
    }

    public function boolean($name) {
        return $this->addColumn($name, 'TINYINT(1)');
    }

    public function decimal($name, $precision = 8, $scale = 2) {
        return $this->addColumn($name, "DECIMAL($precision,$scale)");
    }

    public function float($name, $precision = 8, $scale = 2) {
        return $this->addColumn($name, "FLOAT($precision,$scale)");
    }

    public function double($name, $precision = 8, $scale = 2) {
        return $this->addColumn($name, "DOUBLE($precision,$scale)");
    }

    public function date($name) {
        return $this->addColumn($name, 'DATE');
    }

    public function dateTime($name) {
        return $this->addColumn($name, 'DATETIME');
    }

    public function time($name) {
        return $this->addColumn($name, 'TIME');
    }

    public function timestamp($name) {
        return $this->addColumn($name, 'TIMESTAMP');
    }

    public function year($name) {
        return $this->addColumn($name, 'YEAR');
    }

    public function binary($name) {
        return $this->addColumn($name, 'BLOB');
    }

    public function json($name) {
        return $this->addColumn($name, 'JSON');
    }

    // ==================== MÉTODOS ESPECIALES ====================

    public function timestamps() {
        $this->timestamp('created_at')->nullable();
        $this->timestamp('updated_at')->nullable();
        return $this;
    }

    public function softDeletes() {
        $this->timestamp('deleted_at')->nullable();
        return $this;
    }

    public function rememberToken() {
        return $this->string('remember_token', 100)->nullable();
    }

    // ==================== MODIFICADORES DE COLUMNAS ====================

    public function nullable() {
        $column = &$this->getLastColumn();
        $column['nullable'] = true;
        return $this;
    }

    public function default($value) {
        $column = &$this->getLastColumn();
        $column['default'] = $value;
        return $this;
    }

    public function unsigned() {
        $column = &$this->getLastColumn();
        $column['unsigned'] = true;
        return $this;
    }

    public function autoIncrement() {
        $column = &$this->getLastColumn();
        $column['auto_increment'] = true;
        return $this;
    }

    public function primary() {
        $column = &$this->getLastColumn();
        $column['primary'] = true;
        return $this;
    }

    public function unique($columns = null, $indexName = null) {
        // If columns is provided as parameter, use it (for composite unique keys)
        if ($columns !== null) {
            $columns = is_array($columns) ? $columns : [$columns];
            $indexName = $indexName ?: "{$this->tableName}_" . implode('_', $columns) . "_unique";
        } else {
            // Otherwise, use the last column
            $column = &$this->getLastColumn();
            $columns = [$column['name']];
            $indexName = $indexName ?: "{$this->tableName}_{$column['name']}_unique";
        }
        
        $this->indexes[] = [
            'type' => 'UNIQUE',
            'name' => $indexName,
            'columns' => $columns
        ];
        return $this;
    }

    public function comment($comment) {
        $column = &$this->getLastColumn();
        $column['comment'] = $comment;
        return $this;
    }

    public function useCurrent() {
        $column = &$this->getLastColumn();
        $column['default'] = 'CURRENT_TIMESTAMP';
        return $this;
    }

    // ==================== MÉTODOS PARA ÍNDICES ====================

    public function index($columns, $indexName = null) {
        $columns = (array)$columns;
        $indexName = $indexName ?: "{$this->tableName}_" . implode('_', $columns) . "_index";
        
        $this->indexes[] = [
            'type' => 'INDEX',
            'name' => $indexName,
            'columns' => $columns
        ];
        return $this;
    }

    public function primaryKey($columns, $indexName = null) {
        $columns = (array)$columns;
        $indexName = $indexName ?: "PRIMARY";
        
        $this->indexes[] = [
            'type' => 'PRIMARY KEY',
            'name' => $indexName,
            'columns' => $columns
        ];
        return $this;
    }

    // ==================== MÉTODOS PARA CLAVES FORÁNEAS ====================

    public function foreign($column, $indexName = null) {
        $indexName = $indexName ?: "{$this->tableName}_{$column}_foreign";
        
        $foreignKey = [
            'column' => $column,
            'name' => $indexName
        ];
        
        $this->foreignKeys[] = &$foreignKey;
        return new ForeignKeyBuilder($foreignKey);
    }

    // ==================== MÉTODOS PARA ALTER TABLE ====================

    public function addColumn(string $name, string $type, array $options = []) {
        if ($this->isAlter) {
            $this->alterActions[] = [
                'type' => 'ADD_COLUMN',
                'name' => $name,
                'column_type' => $type,
                'options' => $options
            ];
        } else {
            $this->columns[] = array_merge([
                'name' => $name,
                'type' => $type,
                'nullable' => false,
                'default' => null,
                'auto_increment' => false,
                'primary' => false,
                'unsigned' => false,
                'comment' => null
            ], $options);
        }
        
        return $this;
    }

    public function dropColumn($name) {
        if ($this->isAlter) {
            $this->alterActions[] = [
                'type' => 'DROP_COLUMN',
                'name' => $name
            ];
        }
        return $this;
    }

    public function modifyColumn($name, $type, $options = []) {
        if ($this->isAlter) {
            $this->alterActions[] = [
                'type' => 'MODIFY_COLUMN',
                'name' => $name,
                'column_type' => $type,
                'options' => $options
            ];
        }
        return $this;
    }

    public function renameColumn($from, $to) {
        if ($this->isAlter) {
            $this->alterActions[] = [
                'type' => 'RENAME_COLUMN',
                'from' => $from,
                'to' => $to
            ];
        }
        return $this;
    }

    // ==================== CONSTRUCCIÓN DE SQL ====================

    public function buildCreateSql() {
        $sql = "CREATE TABLE `{$this->tableName}` (\n";
        
        // Columnas
        $columnDefinitions = [];
        $primaryKeyInColumn = false;
        
        foreach ($this->columns as $column) {
            $columnDefinitions[] = "    " . $this->buildColumnDefinition($column);
            // Check if PRIMARY KEY was already added in column definition
            if ($column['auto_increment'] && $column['primary']) {
                $primaryKeyInColumn = true;
            }
        }
        
        // Only add separate PRIMARY KEY constraint if not already in column definition
        if (!$primaryKeyInColumn) {
            // Clave primaria automática
            $hasExplicitPrimary = false;
            foreach ($this->columns as $column) {
                if ($column['primary']) {
                    $hasExplicitPrimary = true;
                    break;
                }
            }
            
            if (!$hasExplicitPrimary) {
                // Buscar columna id automática
                foreach ($this->columns as $column) {
                    if ($column['name'] === 'id' && $column['auto_increment']) {
                        $columnDefinitions[] = "    PRIMARY KEY (`{$column['name']}`)";
                        break;
                    }
                }
            }
        }
        
        // Índices
        foreach ($this->indexes as $index) {
            $columnDefinitions[] = "    " . $this->buildIndexDefinition($index);
        }
        
        // Claves foráneas
        foreach ($this->foreignKeys as $foreignKey) {
            $columnDefinitions[] = "    " . $this->buildForeignKeyDefinition($foreignKey);
        }
        
        $sql .= implode(",\n", $columnDefinitions) . "\n)";
        $sql .= " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        return $sql;
    }

    public function buildAlterSql() {
        $sql = "ALTER TABLE `{$this->tableName}`\n";
        $actions = [];
        
        foreach ($this->alterActions as $action) {
            switch ($action['type']) {
                case 'ADD_COLUMN':
                    $columnDef = $this->buildColumnDefinition(array_merge(
                        ['name' => $action['name'], 'type' => $action['column_type']],
                        $action['options']
                    ));
                    $actions[] = "ADD COLUMN {$columnDef}";
                    break;
                    
                case 'DROP_COLUMN':
                    $actions[] = "DROP COLUMN `{$action['name']}`";
                    break;
                    
                case 'MODIFY_COLUMN':
                    $columnDef = $this->buildColumnDefinition(array_merge(
                        ['name' => $action['name'], 'type' => $action['column_type']],
                        $action['options']
                    ));
                    $actions[] = "MODIFY COLUMN {$columnDef}";
                    break;
                    
                case 'RENAME_COLUMN':
                    $actions[] = "CHANGE `{$action['from']}` `{$action['to']}` ..."; // Nota: necesita tipo completo
                    break;
            }
        }
        
        $sql .= implode(",\n", $actions);
        return $sql;
    }

    private function buildColumnDefinition($column) {
        $definition = "`{$column['name']}` {$column['type']}";
        
        if ($column['unsigned']) {
            $definition .= " UNSIGNED";
        }
        
        if (!$column['nullable']) {
            $definition .= " NOT NULL";
        } else {
            $definition .= " NULL";
        }
        
        if ($column['default'] !== null) {
            if (is_bool($column['default'])) {
                $default = $column['default'] ? '1' : '0';
            } elseif (is_string($column['default']) && strtoupper($column['default']) !== 'CURRENT_TIMESTAMP') {
                $default = "'{$column['default']}'";
            } else {
                $default = $column['default'];
            }
            $definition .= " DEFAULT {$default}";
        }
        
        if ($column['auto_increment']) {
            $definition .= " AUTO_INCREMENT";
            // If auto_increment and primary, add PRIMARY KEY to column definition
            if ($column['primary']) {
                $definition .= " PRIMARY KEY";
            }
        }
        
        if ($column['comment']) {
            $definition .= " COMMENT '{$column['comment']}'";
        }
        
        return $definition;
    }

    private function buildIndexDefinition($index) {
        $columns = implode('`, `', $index['columns']);
        
        if ($index['type'] === 'PRIMARY KEY') {
            return "PRIMARY KEY (`{$columns}`)";
        } else {
            return "{$index['type']} `{$index['name']}` (`{$columns}`)";
        }
    }

    private function buildForeignKeyDefinition($foreignKey) {
        return "CONSTRAINT `{$foreignKey['name']}` FOREIGN KEY (`{$foreignKey['column']}`) " .
               "REFERENCES `{$foreignKey['on']}` (`{$foreignKey['references']}`) " .
               "ON DELETE {$foreignKey['onDelete']} ON UPDATE {$foreignKey['onUpdate']}";
    }

    // ==================== MÉTODOS AUXILIARES ====================

    private function &getLastColumn() {
        if ($this->isAlter && !empty($this->alterActions)) {
            $lastAction = end($this->alterActions);
            if ($lastAction['type'] === 'ADD_COLUMN') {
                return $lastAction['options'];
            }
        }
        
        if (!empty($this->columns)) {
            $lastIndex = count($this->columns) - 1;
            return $this->columns[$lastIndex];
        }
        
        throw new \Exception("No hay columnas definidas");
    }
}