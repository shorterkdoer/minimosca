<?php
namespace Models;

class Tenant extends BaseModel {
    protected $table = 'tenants';
    
    protected $fillable = [
        'name', 'domain', 'database_name', 'database_host', 
        'database_username', 'database_password', 'is_active', 'config'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'config' => 'array'
    ];
    
    /**
     * RELACIONES
     */
    
    public function userProfiles() {
        return $this->hasMany(UserProfile::class, 'tenant_id');
    }
    
    public function users() {
        $userIds = $this->userProfiles()->pluck('user_id');
        if (empty($userIds)) {
            return [];
        }
        return User::whereIn('id', $userIds)->get();
    }
    
    public function activeUsers() {
        $userIds = $this->userProfiles()
                       ->where('is_active', true)
                       ->pluck('user_id');
        
        if (empty($userIds)) {
            return [];
        }
        
        return User::whereIn('id', $userIds)
                  ->where('is_active', true)
                  ->get();
    }
    
    public function profiles() {
        return $this->hasMany(Profile::class, 'tenant_id');
    }
    
    public function activeProfiles() {
        return $this->profiles()->where('is_active', true);
    }
    
    public function activities() {
        return $this->hasMany(Activity::class, 'tenant_id');
    }
    
    public function activeActivities() {
        return $this->activities()->where('is_active', true);
    }
    
    /**
     * MÉTODOS DE GESTIÓN DE USUARIOS
     */
    
    public function hasUser($userId) {
        return $this->userProfiles()
                   ->where('user_id', $userId)
                   ->where('is_active', true)
                   ->exists();
    }
    
    public function addUser($userId, $profileId, $isActive = true) {
        $existing = UserProfile::where('user_id', $userId)
                              ->where('tenant_id', $this->id)
                              ->first();
        
        if ($existing) {
            $existing->update([
                'profile_id' => $profileId,
                'is_active' => $isActive
            ]);
            return $existing;
        }
        
        return UserProfile::create([
            'user_id' => $userId,
            'profile_id' => $profileId,
            'tenant_id' => $this->id,
            'is_active' => $isActive
        ]);
    }
    
    public function removeUser($userId) {
        return $this->userProfiles()
                   ->where('user_id', $userId)
                   ->delete();
    }
    
    public function deactivateUser($userId) {
        return $this->userProfiles()
                   ->where('user_id', $userId)
                   ->update(['is_active' => false]);
    }
    
    public function activateUser($userId) {
        return $this->userProfiles()
                   ->where('user_id', $userId)
                   ->update(['is_active' => true]);
    }
    
    /**
     * MÉTODOS DE ESTADÍSTICAS
     */
    
    public function getActiveUsersCount() {
        return $this->userProfiles()
                   ->where('is_active', true)
                   ->count();
    }
    
    public function getTotalUsersCount() {
        return $this->userProfiles()->count();
    }
    
    public function getActiveProfilesCount() {
        return $this->profiles()
                   ->where('is_active', true)
                   ->count();
    }
    
    /**
     * SCOPES
     */
    
    public function scopeActive($query) {
        return $query->where('is_active', true);
    }
    
    public function scopeSearch($query, $search) {
        return $query->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('domain', 'LIKE', "%{$search}%")
              ->orWhere('database_name', 'LIKE', "%{$search}%");
        });
    }
    
    public function scopeByDomain($query, $domain) {
        return $query->where('domain', $domain);
    }
    
    /**
     * MÉTODOS DE CONFIGURACIÓN
     */
    
    public function getConfig($key, $default = null) {
        return $this->config[$key] ?? $default;
    }
    
    public function setConfig($key, $value) {
        $config = $this->config ?? [];
        $config[$key] = $value;
        $this->config = $config;
        return $this;
    }
    
    public function removeConfig($key) {
        $config = $this->config ?? [];
        unset($config[$key]);
        $this->config = $config;
        return $this;
    }
    
    /**
     * MÉTODOS DE ESTADO
     */
    
    public function isActive() {
        return $this->is_active;
    }
    
    public function activate() {
        $this->is_active = true;
        return $this->save();
    }
    
    public function deactivate() {
        $this->is_active = false;
        return $this->save();
    }
    
    /**
     * MÉTODOS DE URL
     */
    
    public function getBaseUrl() {
        if ($this->domain === 'default') {
            return config('app.url', 'http://localhost');
        }
        
        $protocol = config('app.https', false) ? 'https://' : 'http://';
        return $protocol . $this->domain . '.' . config('app.domain', 'localhost');
    }
    
    /**
     * MÉTODOS DE BASE DE DATOS
     */
    
    public function createDatabase() {
        if (empty($this->database_name)) {
            return false;
        }

        try {
            $config = config('database.default');
            $tempConnection = new \Database\Connection($config);
            
            $sql = "CREATE DATABASE IF NOT EXISTS `{$this->database_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            $tempConnection->execute($sql);
            
            return true;
        } catch (\Exception $e) {
            error_log("Error creating database for tenant {$this->id}: " . $e->getMessage());
            return false;
        }
    }
    
    public function runMigrations() {
        return $this->createDatabase();
    }
    
    /**
     * MÉTODOS ESTÁTICOS
     */
    
    public static function findByDomain($domain) {
        return self::where('domain', $domain)->first();
    }
    
    public static function getDefaultTenant() {
        return self::where('domain', 'default')->first();
    }
}