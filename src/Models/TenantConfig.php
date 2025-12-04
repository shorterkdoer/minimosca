<?php
namespace Models;

class TenantConfig extends BaseModel {
    protected $table = 'tenant_config';
    
    protected $fillable = [
        'tenant_id', 'key', 'value', 'type', 'group', 
        'description', 'is_public', 'is_editable'
    ];
    
    protected $casts = [
        'value' => 'array',
        'is_public' => 'boolean',
        'is_editable' => 'boolean'
    ];
    
    public function tenant() {
        return $this->belongsTo(Tenant::class);
    }
    
    public static function getForTenant($tenantId, $key, $default = null) {
        $config = self::where('tenant_id', $tenantId)
                     ->where('key', $key)
                     ->first();
        return $config ? $config->value : $default;
    }
    
    public static function getForCurrentTenant($key, $default = null) {
        $tenantId = auth()->user()->getCurrentTenantId();
        return self::getForTenant($tenantId, $key, $default);
    }
}