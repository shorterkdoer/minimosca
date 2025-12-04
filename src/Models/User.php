<?php
namespace Models;

class User extends BaseModel {
    protected $table = 'users';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name', 'email', 'password', 'is_active', 'tenant_id', 
        'is_super_admin', 'remember_token', 'remember_token_expires'
    ];
    
    protected $hidden = [
        'password', 'remember_token'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'is_super_admin' => 'boolean',
        'remember_token_expires' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    public function __construct($db = null) {
        parent::__construct($db);
    }
    
    /**
     * RELACIONES
     */
    
    public function userProfiles() {
        return $this->hasMany(UserProfile::class, 'user_id');
    }
    
    public function profiles() {
        $profileIds = $this->userProfiles()->pluck('profile_id');
        if (empty($profileIds)) {
            return [];
        }
        return Profile::whereIn('id', $profileIds)->get();
    }
    
    public function tenants() {
        $tenantIds = $this->userProfiles()->pluck('tenant_id');
        if (empty($tenantIds)) {
            return [];
        }
        return Tenant::whereIn('id', $tenantIds)->get();
    }
    
    public function activities() {
        $profileIds = $this->userProfiles()->where('is_active', true)->pluck('profile_id');
        if (empty($profileIds)) {
            return [];
        }
        
        $activityIds = ProfileActivity::whereIn('profile_id', $profileIds)->pluck('activity_id');
        if (empty($activityIds)) {
            return [];
        }
        
        return Activity::whereIn('id', $activityIds)->where('is_active', true)->get();
    }
    
    /**
     * MÉTODOS DE NEGOCIO
     */
    
    public function hasActivity($activityCode, $tenantId = null) {
        if ($this->is_super_admin) {
            return true;
        }
        
        $profileIds = $this->userProfiles();
        if ($tenantId) {
            $profileIds = $profileIds->where('tenant_id', $tenantId);
        }
        $profileIds = $profileIds->where('is_active', true)->pluck('profile_id');
        
        if (empty($profileIds)) {
            return false;
        }
        
        $activityIds = ProfileActivity::whereIn('profile_id', $profileIds)->pluck('activity_id');
        if (empty($activityIds)) {
            return false;
        }
        
        return Activity::whereIn('id', $activityIds)
                      ->where('code', $activityCode)
                      ->where('is_active', true)
                      ->exists();
    }
    
    public function getCurrentTenantId() {
        return $_SESSION['current_tenant_id'] ?? $this->tenant_id;
    }
    
    public function getAccessibleTenants() {
        if ($this->is_super_admin) {
            return Tenant::where('is_active', true)->get();
        }
        
        $tenantIds = $this->userProfiles()
                         ->where('is_active', true)
                         ->pluck('tenant_id');
        
        if (empty($tenantIds)) {
            return [];
        }
        
        return Tenant::whereIn('id', $tenantIds)->where('is_active', true)->get();
    }
    
    public function switchTenant($tenantId) {
        $allowedTenants = $this->getAccessibleTenants();
        $allowedIds = array_map(function($tenant) {
            return $tenant->id;
        }, $allowedTenants);
        
        if (in_array($tenantId, $allowedIds)) {
            $_SESSION['current_tenant_id'] = $tenantId;
            return true;
        }
        
        return false;
    }
    
    public function getActivitiesForTenant($tenantId) {
        if ($this->is_super_admin) {
            return Activity::where('is_active', true)->get();
        }
        
        $profileIds = $this->userProfiles()
                          ->where('tenant_id', $tenantId)
                          ->where('is_active', true)
                          ->pluck('profile_id');
        
        if (empty($profileIds)) {
            return [];
        }
        
        $activityIds = ProfileActivity::whereIn('profile_id', $profileIds)->pluck('activity_id');
        if (empty($activityIds)) {
            return [];
        }
        
        return Activity::whereIn('id', $activityIds)->where('is_active', true)->get();
    }
    
    public function assignProfile($profileId, $tenantId, $isActive = true) {
        return UserProfile::create([
            'user_id' => $this->id,
            'profile_id' => $profileId,
            'tenant_id' => $tenantId,
            'is_active' => $isActive
        ]);
    }
    
    public function removeProfile($profileId, $tenantId) {
        return UserProfile::where('user_id', $this->id)
                         ->where('profile_id', $profileId)
                         ->where('tenant_id', $tenantId)
                         ->delete();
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
              ->orWhere('email', 'LIKE', "%{$search}%");
        });
    }
    
    public function scopeForTenant($query, $tenantId) {
        $userIds = UserProfile::where('tenant_id', $tenantId)->pluck('user_id');
        if (empty($userIds)) {
            return $query->where('1', '0'); // No results
        }
        return $query->whereIn('id', $userIds);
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
    
    public static function findByEmail($email) {
        return self::where('email', $email)->first();
    }
    
    public static function createUser($data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return self::create($data);
    }
    
    public function updatePassword($newPassword) {
        $this->password = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->save();
    }
    
    public function verifyPassword($password) {
        return password_verify($password, $this->password);
    }
}