<?php
namespace Models;

class Profile extends BaseModel {
    protected $table = 'profiles';
    
    protected $fillable = [
        'name', 'description', 'is_active', 'tenant_id', 'is_super_admin'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'is_super_admin' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    /**
     * RELACIONES
     */
    
    public function userProfiles() {
        return $this->hasMany(UserProfile::class, 'profile_id');
    }
    
    public function users() {
        $userIds = $this->userProfiles()->pluck('user_id');
        if (empty($userIds)) {
            return [];
        }
        return User::whereIn('id', $userIds)->get();
    }
    
    public function activities() {
        $activityIds = ProfileActivity::where('profile_id', $this->id)->pluck('activity_id');
        if (empty($activityIds)) {
            return [];
        }
        return Activity::whereIn('id', $activityIds)->get();
    }
    
    public function tenant() {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
    
    /**
     * MÉTODOS DE GESTIÓN
     */
    
    public function assignActivity($activityId) {
        // Verificar si ya existe la relación
        $existing = ProfileActivity::where('profile_id', $this->id)
                                  ->where('activity_id', $activityId)
                                  ->first();
        
        if ($existing) {
            return $existing;
        }
        
        return ProfileActivity::create([
            'profile_id' => $this->id,
            'activity_id' => $activityId
        ]);
    }
    
    public function removeActivity($activityId) {
        return ProfileActivity::where('profile_id', $this->id)
                             ->where('activity_id', $activityId)
                             ->delete();
    }
    
    public function hasActivity($activityCode) {
        $activityIds = ProfileActivity::where('profile_id', $this->id)->pluck('activity_id');
        if (empty($activityIds)) {
            return false;
        }
        
        return Activity::whereIn('id', $activityIds)
                      ->where('code', $activityCode)
                      ->where('is_active', true)
                      ->exists();
    }
    
    /**
     * SCOPES
     */
    
    public function scopeActive($query) {
        return $query->where('is_active', true);
    }
    
    public function scopeSuperAdmin($query) {
        return $query->where('is_super_admin', true);
    }
    
    public function scopeForTenant($query, $tenantId) {
        return $query->where('tenant_id', $tenantId);
    }
    
    public function scopeSearch($query, $search) {
        return $query->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('description', 'LIKE', "%{$search}%");
        });
    }
    
    /**
     * MÉTODOS DE VERIFICACIÓN
     */
    
    public function isActive() {
        return $this->is_active;
    }
    
    public function isSuperAdmin() {
        return $this->is_super_admin;
    }
     
    /**
     * MÉTODOS ESTÁTICOS
     */
    
    public static function findByName($name, $tenantId = null) {
        $query = self::where('name', $name);
        if ($tenantId) {
            $query = $query->where('tenant_id', $tenantId);
        }
        return $query->first();
    }
    
    public static function getSuperAdminProfile($tenantId) {
        return self::where('tenant_id', $tenantId)
                  ->where('is_super_admin', true)
                  ->first();
    }
}