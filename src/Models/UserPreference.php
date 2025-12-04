<?php
namespace Models;

class UserPreference extends BaseModel {
    protected $table = 'user_preferences';
    
    protected $fillable = [
        'user_id', 'key', 'value', 'type', 'category'
    ];
    
    protected $casts = [
        'value' => 'array'
    ];
    
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public static function getForUser($userId, $key, $default = null) {
        $pref = self::where('user_id', $userId)
                   ->where('key', $key)
                   ->first();
        return $pref ? $pref->value : $default;
    }
    
    public static function setForUser($userId, $key, $value, $type = 'string', $category = 'general') {
        $pref = self::where('user_id', $userId)
                   ->where('key', $key)
                   ->first();
        
        if (!$pref) {
            $pref = new self();
            $pref->user_id = $userId;
            $pref->key = $key;
            $pref->type = $type;
            $pref->category = $category;
        }
        
        $pref->value = $value;
        return $pref->save();
    }
}