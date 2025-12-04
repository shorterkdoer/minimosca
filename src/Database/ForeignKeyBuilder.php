<?php
namespace Database;

class ForeignKeyBuilder {
    private $foreignKey;

    public function __construct(&$foreignKey) {
        $this->foreignKey = &$foreignKey;
        
        // Valores por defecto
        $this->foreignKey['onDelete'] = 'RESTRICT';
        $this->foreignKey['onUpdate'] = 'RESTRICT';
    }

    public function references($column) {
        $this->foreignKey['references'] = $column;
        return $this;
    }

    public function on($table) {
        $this->foreignKey['on'] = $table;
        return $this;
    }

    public function onDelete($action = 'RESTRICT') {
        $this->foreignKey['onDelete'] = $this->validateAction($action);
        return $this;
    }

    public function onUpdate($action = 'RESTRICT') {
        $this->foreignKey['onUpdate'] = $this->validateAction($action);
        return $this;
    }

    private function validateAction($action) {
        $action = strtoupper($action);
        $validActions = ['RESTRICT', 'CASCADE', 'SET NULL', 'NO ACTION'];
        
        if (!in_array($action, $validActions)) {
            throw new \Exception("Acción de clave foránea no válida: {$action}");
        }
        
        return $action;
    }
}