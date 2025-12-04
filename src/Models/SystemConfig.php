<?php
namespace Models;

class SystemConfig extends BaseModel {
    protected $table = 'system_config';
    
    protected $fillable = [
        'key', 'value', 'type', 'group', 'description', 
        'is_public', 'is_editable', 'validation_rules'
    ];
    
    protected $casts = [
        'value' => 'array', // Para valores complejos
        'is_public' => 'boolean',
        'is_editable' => 'boolean',
        'validation_rules' => 'array'
    ];
    
    public static function get($key, $default = null) {
        $config = self::where('key', $key)->first();
        return $config ? $config->value : $default;
    }
    
    public static function set($key, $value, $type = 'string', $group = 'general') {
        $config = self::where('key', $key)->first();
        
        if (!$config) {
            $config = new self();
            $config->key = $key;
            $config->type = $type;
            $config->group = $group;
        }
        
        $config->value = $value;
        return $config->save();
    }
}