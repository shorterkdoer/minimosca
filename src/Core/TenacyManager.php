<?php
namespace Core;

use Models\Tenant;
use Database\Connection;

class TenancyManager {
    private static $currentTenant;
    private static $tenantConnection;
    
    public static function detectTenant() {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $subdomain = self::extractSubdomain($host);
        
        if ($subdomain && $subdomain !== 'www' && $subdomain !== 'admin') {
            $tenant = Tenant::where('domain', $subdomain)->where('is_active', true)->first();
            if ($tenant) {
                self::$currentTenant = $tenant;
                self::initializeTenantConnection($tenant);
                return $tenant;
            }
        }
        return self::getTenantFromSession();
    }
    
    public static function getCurrentTenant() {
        if (!self::$currentTenant) {
            self::detectTenant();
        }
        return self::$currentTenant;
    }
    
    public static function getTenantConnection() {
        if (!self::$tenantConnection) {
            self::detectTenant();
        }
        return self::$tenantConnection;
    }
    
    public static function initializeTenantConnection(Tenant $tenant) {
        $config = [
            'host' => $tenant->database_host ?? config('database.host'),
            'database' => $tenant->database_name,
            'username' => $tenant->database_username ?? config('database.username'),
            'password' => $tenant->database_password ?? config('database.password'),
            'charset' => 'utf8mb4'
        ];
        self::$tenantConnection = new Connection($config);
    }
    
    private static function extractSubdomain($host) {
        $parts = explode('.', $host);
        return count($parts) > 2 ? $parts[0] : null;
    }
    
    private static function getTenantFromSession() {
        $tenantId = $_SESSION['current_tenant_id'] ?? null;
        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if ($tenant && $tenant->is_active) {
                self::$currentTenant = $tenant;
                self::initializeTenantConnection($tenant);
                return $tenant;
            }
        }
        return null;
    }
}