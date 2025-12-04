<?php
namespace Core;

use Models\SystemConfig;
use Models\TenantConfig;
use Models\UserPreference;
use Auth\Auth;

class ConfigHelper {
    private static $cache = [];
    
    /**
     * Obtiene configuración con herencia: Usuario > Tenant > Sistema
     */
    public static function get($key, $default = null) {
        // Verificar cache
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        
        $auth = app('auth');
        $value = $default;
        
        // 1. Preferencia de usuario (si está logueado)
        if ($auth->check()) {
            $userValue = UserPreference::getForUser($auth->id(), $key);
            if ($userValue !== null) {
                $value = $userValue;
                self::$cache[$key] = $value;
                return $value;
            }
        }
        
        // 2. Configuración de tenant (si hay tenant activo)
        if ($auth->check() && $auth->getCurrentTenant()) {
            $tenantValue = TenantConfig::getForCurrentTenant($key);
            if ($tenantValue !== null) {
                $value = $tenantValue;
                self::$cache[$key] = $value;
                return $value;
            }
        }
        
        // 3. Configuración global del sistema
        $systemValue = SystemConfig::get($key);
        if ($systemValue !== null) {
            $value = $systemValue;
        }
        
        self::$cache[$key] = $value;
        return $value;
    }
    
    /**
     * Obtiene configuración específica del sistema (ignora usuario/tenant)
     */
    public static function getSystem($key, $default = null) {
        return SystemConfig::get($key, $default);
    }
    
    /**
     * Obtiene configuración específica del tenant
     */
    public static function getTenant($key, $default = null) {
        $auth = app('auth');
        if ($auth->check() && $auth->getCurrentTenant()) {
            return TenantConfig::getForCurrentTenant($key, $default);
        }
        return $default;
    }
    
    /**
     * Obtiene preferencia específica del usuario
     */
    public static function getUser($key, $default = null) {
        $auth = app('auth');
        if ($auth->check()) {
            return UserPreference::getForUser($auth->id(), $key, $default);
        }
        return $default;
    }
    
    /**
     * Establece configuración del sistema
     */
    public static function setSystem($key, $value, $type = 'string', $group = 'general') {
        self::clearCache($key);
        return SystemConfig::set($key, $value, $type, $group);
    }
    
    /**
     * Establece configuración del tenant actual
     */
    public static function setTenant($key, $value, $type = 'string', $group = 'general') {
        self::clearCache($key);
        $auth = app('auth');
        if ($auth->check() && $auth->getCurrentTenant()) {
            $tenantId = $auth->getCurrentTenant()->id;
            
            $config = TenantConfig::where('tenant_id', $tenantId)
                                 ->where('key', $key)
                                 ->first();
            
            if (!$config) {
                $config = new TenantConfig();
                $config->tenant_id = $tenantId;
                $config->key = $key;
                $config->type = $type;
                $config->group = $group;
            }
            
            $config->value = $value;
            return $config->save();
        }
        return false;
    }
    
    /**
     * Establece preferencia del usuario actual
     */
    public static function setUser($key, $value, $type = 'string', $category = 'general') {
        self::clearCache($key);
        $auth = app('auth');
        if ($auth->check()) {
            return UserPreference::setForUser($auth->id(), $key, $value, $type, $category);
        }
        return false;
    }
    
    /**
     * Limpia cache de configuración
     */
    public static function clearCache($key = null) {
        if ($key) {
            unset(self::$cache[$key]);
        } else {
            self::$cache = [];
        }
    }
    
    /**
     * Obtiene todas las configuraciones de un grupo
     */
    public static function getGroup($group, $level = 'auto') {
        $configs = [];
        
        switch ($level) {
            case 'system':
                $configs = SystemConfig::where('group', $group)->get();
                break;
            case 'tenant':
                $auth = app('auth');
                if ($auth->check() && $auth->getCurrentTenant()) {
                    $configs = TenantConfig::where('tenant_id', $auth->getCurrentTenant()->id)
                                          ->where('group', $group)
                                          ->get();
                }
                break;
            case 'user':
                $auth = app('auth');
                if ($auth->check()) {
                    $configs = UserPreference::where('user_id', $auth->id())
                                            ->where('category', $group)
                                            ->get();
                }
                break;
            default: // auto - combina todos los niveles
                $configs = self::getMergedGroup($group);
                break;
        }
        
        return $configs;
    }
    
    private static function getMergedGroup($group) {
        $merged = [];
        
        // Sistema
        $systemConfigs = SystemConfig::where('group', $group)->get();
        foreach ($systemConfigs as $config) {
            $merged[$config->key] = [
                'value' => $config->value,
                'level' => 'system',
                'editable' => $config->is_editable
            ];
        }
        
        // Tenant
        $auth = app('auth');
        if ($auth->check() && $auth->getCurrentTenant()) {
            $tenantConfigs = TenantConfig::where('tenant_id', $auth->getCurrentTenant()->id)
                                        ->where('group', $group)
                                        ->get();
            foreach ($tenantConfigs as $config) {
                $merged[$config->key] = [
                    'value' => $config->value,
                    'level' => 'tenant',
                    'editable' => $config->is_editable
                ];
            }
        }
        
        // Usuario
        if ($auth->check()) {
            $userPrefs = UserPreference::where('user_id', $auth->id())
                                      ->where('category', $group)
                                      ->get();
            foreach ($userPrefs as $pref) {
                $merged[$pref->key] = [
                    'value' => $pref->value,
                    'level' => 'user',
                    'editable' => true
                ];
            }
        }
        
        return $merged;
    }
}

// Función helper global
function config($key, $default = null) {
    return ConfigHelper::get($key, $default);
}