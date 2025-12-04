<?php
namespace Models;

class UserProfile extends BaseModel {
    protected $table = 'user_profiles';
    
    protected $fillable = [
        'user_id', 'profile_id', 'tenant_id', 'is_active'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    /**
     * RELACIONES
     */
    
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    public function profile() {
        return $this->belongsTo(Profile::class, 'profile_id');
    }
    
    public function tenant() {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
    
    /**
     * SCOPES
     */
    
    public function scopeActive($query) {
        return $query->where('is_active', true);
    }
    
    public function scopeForUser($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    public function scopeForTenant($query, $tenantId) {
        return $query->where('tenant_id', $tenantId);
    }
    
    public function scopeForProfile($query, $profileId) {
        return $query->where('profile_id', $profileId);
    }
    
    /**
     * MÉTODOS DE VERIFICACIÓN
     */
    
    public function isActive() {
        return $this->is_active && 
               $this->user && $this->user->is_active && 
               $this->profile && $this->profile->is_active &&
               $this->tenant && $this->tenant->is_active;
    }
    
    /**
     * MÉTODOS DE ACTIVIDADES
     */
    
    public function getActivities() {
        if (!$this->profile) {
            return [];
        }
        
        $activityIds = ProfileActivity::where('profile_id', $this->profile_id)->pluck('activity_id');
        if (empty($activityIds)) {
            return [];
        }
        
        return Activity::whereIn('id', $activityIds)->where('is_active', true)->get();
    }
    
    public function hasActivity($activityCode) {
        if (!$this->profile) {
            return false;
        }
        
        $activityIds = ProfileActivity::where('profile_id', $this->profile_id)->pluck('activity_id');
        if (empty($activityIds)) {
            return false;
        }
        
        return Activity::whereIn('id', $activityIds)
                      ->where('code', $activityCode)
                      ->where('is_active', true)
                      ->exists();
    }
    
    /**
     * MÉTODOS DE GESTIÓN
     */
    
    public function activate() {
        $this->is_active = true;
        return $this->save();
    }
    
    public function deactivate() {
        $this->is_active = false;
        return $this->save();
    }
    
    /**
     * MÉTODOS ESTÁTICOS
     */
    
    public static function findForUserAndTenant($userId, $tenantId) {
        return self::where('user_id', $userId)
                  ->where('tenant_id', $tenantId)
                  ->first();
    }
    
    public static function userHasAccessToTenant($userId, $tenantId) {
        return self::where('user_id', $userId)
                  ->where('tenant_id', $tenantId)
                  ->where('is_active', true)
                  ->exists();
    }
}