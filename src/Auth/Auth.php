<?php
namespace Auth;

use Models\User;
use Models\Tenant;
use Database\Connection;

class Auth {
    private $user;
    private $db;
    
    public function __construct(Connection $db) {
        $this->db = $db;
        $this->initSession();
        $this->loadUserFromSession();
    }
    
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_secure' => isset($_SERVER['HTTPS']),
                'cookie_httponly' => true,
                'use_strict_mode' => true
            ]);
        }
    }
    
    public function attempt($credentials, $remember = false) {
        $email = $credentials['email'] ?? '';
        $password = $credentials['password'] ?? '';
        
        $user = User::where('email', $email)
                   ->where('is_active', true)
                   ->first();
        
        if ($user && password_verify($password, $user->password)) {
            $this->login($user, $remember);
            return true;
        }
        
        return false;
    }
    
    public function login(User $user, $remember = false) {
        // Regenerar ID de sesión por seguridad
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_authenticated'] = true;
        $_SESSION['login_time'] = time();
        
        // Establecer tenant por defecto
        $tenants = $user->getAccessibleTenants();
        if ($tenants->count() > 0) {
            $_SESSION['current_tenant_id'] = $tenants->first()->id;
        }
        
        if ($remember) {
            $this->setRememberToken($user);
        }
        
        $this->user = $user;
        
        // Registrar login
        $this->logLogin($user);
        
        // Forzar escritura de sesión antes de cualquier redirect
        session_write_close();
        
        // Reiniciar sesión para que esté disponible después del redirect
        $this->initSession();
    }
    
    public function logout() {
        $this->clearRememberToken();
        
        session_unset();
        session_destroy();
        
        $this->user = null;
    }
    
    public function user() {
        return $this->user;
    }
    
    public function check() {
        return !is_null($this->user);
    }
    
    public function guest() {
        return !$this->check();
    }
    
    public function id() {
        return $this->user ? $this->user->id : null;
    }
    
    public function can($activityCode, $tenantId = null) {
        if (!$this->check()) {
            return false;
        }
        
        if ($this->user->is_super_admin) {
            return true;
        }
        
        $tenantId = $tenantId ?? $this->user->getCurrentTenantId();
        
        return $this->user->hasActivity($activityCode, $tenantId);
    }
    
    public function cannot($activityCode, $tenantId = null) {
        return !$this->can($activityCode, $tenantId);
    }
    
    private function loadUserFromSession() {
        if (isset($_SESSION['user_authenticated']) && $_SESSION['user_authenticated']) {
            $userId = $_SESSION['user_id'] ?? null;
            
            if ($userId) {
                $this->user = User::find($userId);
                
                if (!$this->user || !$this->user->is_active) {
                    $this->logout();
                }
            }
        } elseif ($this->validateRememberToken()) {
            // Auto-login desde remember token
        }
    }
    
    private function setRememberToken(User $user) {
        $token = bin2hex(random_bytes(32));
        $expires = time() + (30 * 24 * 60 * 60); // 30 días
        
        setcookie('remember_token', $token, $expires, '/', '', false, true);
        
        $user->update([
            'remember_token' => hash('sha256', $token),
            'remember_token_expires' => date('Y-m-d H:i:s', $expires)
        ]);
    }
    
    private function clearRememberToken() {
        setcookie('remember_token', '', time() - 3600, '/');
        
        if ($this->user) {
            $this->user->update([
                'remember_token' => null,
                'remember_token_expires' => null
            ]);
        }
    }
    
    private function validateRememberToken() {
        $token = $_COOKIE['remember_token'] ?? null;
        
        if (!$token) {
            return false;
        }
        
        $hashedToken = hash('sha256', $token);
        $user = User::where('remember_token', $hashedToken)
                   ->where('remember_token_expires', '>', date('Y-m-d H:i:s'))
                   ->where('is_active', true)
                   ->first();
        
        if ($user) {
            $this->login($user);
            return true;
        }
        
        return false;
    }
    
    private function logLogin(User $user) {
        $sql = "INSERT INTO login_logs (user_id, ip_address, user_agent, login_at) VALUES (?, ?, ?, NOW())";
        $this->db->execute($sql, [
            $user->id,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
    
    /**
     * Verifica si el usuario actual tiene un perfil específico
     */
    public function hasProfile($profileName, $tenantId = null) {
        if (!$this->check()) {
            return false;
        }
        
        $tenantId = $tenantId ?? $this->user->getCurrentTenantId();
        /*
        foreach ($this->user->profiles as $profile) {
            if ($profile->name === $profileName && $profile->tenant_id == $tenantId) {
                return true;
            }
        }
        return false;
        */
        return $this->user->userProfiles()
                ->whereHas('profile', function($query) use ($profileName) {
                    $query->where('name', $profileName);
                })
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->exists();
        
    }
    
    /**
     * Obtiene los tenants accesibles para el usuario actual
     */
    public function getAccessibleTenants() {
        if (!$this->check()) {
            return collect([]);
        }
        
        return $this->user->getAccessibleTenants();
    }
    
    /**
     * Cambia el tenant actual del usuario
     */
    public function switchTenant($tenantId) {
        if (!$this->check()) {
            return false;
        }
        
        return $this->user->switchTenant($tenantId);
    }
    
    /**
     * Obtiene el tenant actual
     */
    public function getCurrentTenant() {
        if (!$this->check()) {
            return null;
        }
        
        $tenantId = $this->user->getCurrentTenantId();
        return Tenant::find($tenantId);
    }
    
    /**
     * Verifica si el usuario es super administrador
     */
    public function isSuperAdmin() {
        return $this->check() && $this->user->is_super_admin;
    }
    
    /**
     * Actualiza los datos del usuario en sesión
     */
    public function refreshUser() {
        if ($this->check()) {
            $this->user = User::find($this->user->id);
        }
    }
}