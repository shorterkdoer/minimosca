<?php
namespace Models;

use Database\Connection;

class BaseModel {
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $hidden = [];
    protected $db;
    
    public function __construct(Connection $db = null) {
        $this->db = $db ?: app('db');
    }
    
    public static function query() {
        return new static();
    }
    
    public function where($column, $operator, $value = null) {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }
        // Implementación básica de WHERE
        return $this;
    }
    
    public function get() {
        $sql = "SELECT * FROM {$this->table}";
        $results = $this->db->query($sql);
        return $this->hydrate($results);
    }
    
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $results = $this->db->query($sql, [$id]);
        return isset($results[0]) ? $this->hydrate([$results[0]])[0] : null;
    }
    
    public function create($data) {
        $fillableData = array_intersect_key($data, array_flip($this->fillable));
        $columns = implode(', ', array_keys($fillableData));
        $placeholders = implode(', ', array_fill(0, count($fillableData), '?'));
        
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $this->db->execute($sql, array_values($fillableData));
        
        $id = $this->db->lastInsertId();
        return $this->find($id);
    }
    
    public function update($data) {
        $fillableData = array_intersect_key($data, array_flip($this->fillable));
        $setClause = implode(', ', array_map(function($col) {
            return "{$col} = ?";
        }, array_keys($fillableData)));
        
        $sql = "UPDATE {$this->table} SET {$setClause} WHERE {$this->primaryKey} = ?";
        $params = array_merge(array_values($fillableData), [$this->{$this->primaryKey}]);
        
        return $this->db->execute($sql, $params);
    }
    
    public function delete() {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->execute($sql, [$this->{$this->primaryKey}]);
    }
    
    protected function hydrate($results) {
        $instances = [];
        foreach ($results as $result) {
            $instance = new static($this->db);
            foreach ($result as $key => $value) {
                if (!in_array($key, $this->hidden)) {
                    $instance->$key = $value;
                }
            }
            $instances[] = $instance;
        }
        return $instances;
    }
    
    public function __get($name) {
        return $this->$name ?? null;
    }
    
    public function __set($name, $value) {
        $this->$name = $value;
    }
    
    public static function __callStatic($method, $parameters) {
        return (new static)->$method(...$parameters);
    }
	// En src/Models/BaseModel.php, agregar estos métodos:

	public function hasMany($related, $foreignKey = null, $localKey = null) {
		$foreignKey = $foreignKey ?: $this->getForeignKey();
		$localKey = $localKey ?: $this->primaryKey;
		
		return new HasManyRelationship($this, $related, $foreignKey, $localKey);
	}

	public function belongsTo($related, $foreignKey = null, $ownerKey = null) {
		$foreignKey = $foreignKey ?: $this->getForeignKey();
		$ownerKey = $ownerKey ?: 'id';
		
		return new BelongsToRelationship($this, $related, $foreignKey, $ownerKey);
	}

	public function belongsToMany($related, $table = null, $foreignPivotKey = null, $relatedPivotKey = null) {
		$table = $table ?: $this->getPivotTableName($related);
		$foreignPivotKey = $foreignPivotKey ?: $this->getForeignKey();
		$relatedPivotKey = $relatedPivotKey ?: $this->getRelatedForeignKey($related);
		
		return new BelongsToManyRelationship($this, $related, $table, $foreignPivotKey, $relatedPivotKey);
	}

	private function getForeignKey() {
		return strtolower($this->toStudlyCase($this->table)) . '_id';
	}

	private function getPivotTableName($related) {
		$models = [strtolower($this->table), strtolower((new $related)->table)];
		sort($models);
		return implode('_', $models);
	}

	private function getRelatedForeignKey($related) {
		return strtolower($this->toStudlyCase((new $related)->table)) . '_id';
	}

	private function toStudlyCase($string) {
		return str_replace(' ', '', ucwords(str_replace('_', ' ', $string)));
	}
}
