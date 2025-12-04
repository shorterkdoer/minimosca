<?php
namespace Models;

use Database\Connection;

class BaseModel {
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $hidden = [];
    protected $db;
    
    // Propiedades para construir queries
    protected $whereClause = '';
    protected $whereParams = [];
    
    public function __construct(?Connection $db = null) {
        // Only try to get from App if no db provided AND we're in a web context
        if ($db) {
            $this->db = $db;
        } else {
            // Try to get from global scope first (for CLI scripts)
            if (function_exists('app') && app('db') !== null) {
                $this->db = app('db');
            } else {
                // Fallback to App instance (for web context)
                try {
                    $this->db = \Core\App::getInstance()->make('db');
                } catch (\Exception $e) {
                    // If App is not initialized, throw a more helpful error
                    throw new \Exception("Database connection not available. Please provide a Connection instance or initialize the App.");
                }
            }
        }
    }
    
    /**
     * RELACIONES SIMPLIFICADAS
     */
    
    /**
     * Relación hasMany simplificada
     */
    public function hasMany($related, $foreignKey = null, $localKey = null) {
        $relatedInstance = new $related($this->db);
        $foreignKey = $foreignKey ?: $this->getForeignKey();
        $localKey = $localKey ?: $this->primaryKey;
        
        return $relatedInstance->where($foreignKey, $this->{$localKey});
    }
    
    /**
     * Relación belongsTo simplificada
     */
    public function belongsTo($related, $foreignKey = null, $ownerKey = null) {
        $relatedInstance = new $related($this->db);
        $foreignKey = $foreignKey ?: $relatedInstance->getForeignKey();
        $ownerKey = $ownerKey ?: $relatedInstance->primaryKey;
        
        return $relatedInstance->where($ownerKey, $this->{$foreignKey})->first();
    }
    
    /**
     * Relación belongsToMany simplificada (básica)
     */
    public function belongsToMany($related, $table = null, $foreignPivotKey = null, $relatedPivotKey = null) {
        // Para nuestra implementación actual, retornamos una colección vacía
        // ya que las relaciones muchos-a-muchos son complejas
        $relatedInstance = new $related($this->db);
        return $relatedInstance->where('1', '0'); // Query que no retorna resultados
    }
    
    /**
     * MÉTODOS DE CONSULTA
     */
    
    public static function query(?Connection $db = null) {
        return new static($db);
    }
    
    public static function all(?Connection $db = null) {
        return (new static($db))->get();
    }
    
    public function get() {
        $sql = "SELECT * FROM {$this->table}";
        
        if (!empty($this->whereClause)) {
            $sql .= " {$this->whereClause}";
        }
        
        $results = $this->db->query($sql, $this->whereParams ?? []);
        return $this->hydrate($results);
    }
    
    public static function find($id, ?Connection $db = null) {
        $instance = new static($db);
        $sql = "SELECT * FROM {$instance->table} WHERE {$instance->primaryKey} = ?";
        $results = $instance->db->query($sql, [$id]);
        return isset($results[0]) ? $instance->hydrate([$results[0]])[0] : null;
    }
    
    public static function findOrFail($id, ?Connection $db = null) {
        $result = self::find($id, $db);
        if (!$result) {
            throw new \Exception("Model not found with ID: {$id}");
        }
        return $result;
    }
    
    public static function create($data, ?Connection $db = null) {
        $instance = new static($db);
        $fillableData = array_intersect_key($data, array_flip($instance->fillable));
        
        if (empty($fillableData)) {
            throw new \Exception("No fillable attributes provided");
        }
        
        $columns = implode(', ', array_keys($fillableData));
        $placeholders = implode(', ', array_fill(0, count($fillableData), '?'));
        
        $sql = "INSERT INTO {$instance->table} ({$columns}) VALUES ({$placeholders})";
        $instance->db->execute($sql, array_values($fillableData));
        
        $id = $instance->db->lastInsertId();
        return self::find($id);
    }
    
    public function update($data) {
        $fillableData = array_intersect_key($data, array_flip($this->fillable));
        
        if (empty($fillableData)) {
            return $this;
        }
        
        $setClause = implode(', ', array_map(function($col) {
            return "{$col} = ?";
        }, array_keys($fillableData)));
        
        $sql = "UPDATE {$this->table} SET {$setClause} WHERE {$this->primaryKey} = ?";
        $params = array_merge(array_values($fillableData), [$this->{$this->primaryKey}]);
        
        $this->db->execute($sql, $params);
        
        // Recargar el modelo desde la base de datos
        $updated = self::find($this->{$this->primaryKey});
        foreach ($updated as $key => $value) {
            $this->$key = $value;
        }
        
        return $this;
    }
    
    public function save() {
        if (isset($this->{$this->primaryKey})) {
            // Update
            $data = [];
            foreach ($this->fillable as $field) {
                if (isset($this->$field)) {
                    $data[$field] = $this->$field;
                }
            }
            return $this->update($data);
        } else {
            // Create
            $data = [];
            foreach ($this->fillable as $field) {
                if (isset($this->$field)) {
                    $data[$field] = $this->$field;
                }
            }
            $newModel = self::create($data);
            $this->{$this->primaryKey} = $newModel->{$this->primaryKey};
            return $this;
        }
    }
    
    public function delete() {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->execute($sql, [$this->{$this->primaryKey}]);
    }
    
    public static function where($column, $value, ?Connection $db = null) {
        $instance = new static($db);
        $instance->whereClause = "WHERE {$column} = ?";
        $instance->whereParams = [$value];
        return $instance;
    }
    
    public function whereIn($column, $values) {
        if (empty($values)) {
            $this->whereClause = "WHERE 1 = 0"; // No results
            $this->whereParams = [];
            return $this;
        }
        
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->whereClause = "WHERE {$column} IN ({$placeholders})";
        $this->whereParams = $values;
        return $this;
    }
    
    public function first() {
        $sql = "SELECT * FROM {$this->table} {$this->whereClause} LIMIT 1";
        $results = $this->db->query($sql, $this->whereParams);
        $this->resetQuery(); // Reset after execution
        return isset($results[0]) ? $this->hydrate([$results[0]])[0] : null;
    }
    
    public function count() {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        
        if (!empty($this->whereClause)) {
            $sql .= " {$this->whereClause}";
        }
        
        $results = $this->db->query($sql, $this->whereParams ?? []);
        $this->resetQuery(); // Reset after execution
        return $results[0]['count'] ?? 0;
    }
    
    public function exists() {
        return $this->count() > 0;
    }
    
    public function pluck($column) {
        $sql = "SELECT {$column} FROM {$this->table}";
        
        if (!empty($this->whereClause)) {
            $sql .= " {$this->whereClause}";
        }
        
        $results = $this->db->query($sql, $this->whereParams ?? []);
        $this->resetQuery(); // Reset after execution
        return array_column($results, $column);
    }
    
    public function orderBy($column, $direction = 'ASC') {
        if (empty($this->whereClause)) {
            $this->whereClause = "ORDER BY {$column} {$direction}";
        } else {
            $this->whereClause .= " ORDER BY {$column} {$direction}";
        }
        return $this;
    }
    
    public function limit($limit) {
        if (empty($this->whereClause)) {
            $this->whereClause = "LIMIT {$limit}";
        } else {
            $this->whereClause .= " LIMIT {$limit}";
        }
        return $this;
    }
    
    /**
     * MÉTODOS PROTEGIDOS
     */
    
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
    
    protected function resetQuery() {
        $this->whereClause = '';
        $this->whereParams = [];
    }
    
    public function getForeignKey() {
        $className = basename(str_replace('\\', '/', get_class($this)));
        return strtolower($className) . '_id';
    }
    
    public function getTable() {
        return $this->table;
    }
    
    public function getDb() {
        return $this->db;
    }
    
    /**
     * MAGIC METHODS
     */
    
    public function __get($name) {
        return $this->$name ?? null;
    }
    
    public function __set($name, $value) {
        $this->$name = $value;
    }
    
    public static function __callStatic($method, $parameters) {
        $instance = new static;
        return $instance->$method(...$parameters);
    }
    
    public function __call($method, $parameters) {
        if (method_exists($this, 'scope' . ucfirst($method))) {
            return $this->{'scope' . ucfirst($method)}(...$parameters);
        }
        
        throw new \Exception("Method {$method} not found in " . get_class($this));
    }
}