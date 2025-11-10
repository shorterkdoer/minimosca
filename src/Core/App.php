<?php
namespace Core;

use Database\Connection;
use Auth\Auth;

class App {
    private $db;
    private $auth;
    private $tenant;
    
    public function __construct() {
        $this->initSession();
        $this->initView();
        $this->initDatabase();
        $this->initAuth();
        $this->initTenancy();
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
    
    private function initView() {
        View::initialize(__DIR__ . '/../../views', [
            'currentUser' => function() {
                return $this->auth ? $this->auth->user() : null;
            },
            'currentTenant' => function() {
                return $this->tenant;
            }
        ]);
    }
    
    private function initDatabase() {
        $config = require __DIR__ . '/../../config/database.php';
        $this->db = new Connection($config['default']);
    }
    
    private function initAuth() {
        $this->auth = new Auth($this->db);
    }
    
    private function initTenancy() {
        $this->tenant = TenancyManager::detectTenant();
        
        if (!$this->tenant && !$this->isAuthRoute()) {
            header('Location: /select-tenant');
            exit;
        }
    }
    
    private function isAuthRoute() {
        $publicRoutes = ['/login', '/logout', '/select-tenant', '/auth'];
        $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        return in_array($currentPath, $publicRoutes);
    }
    
    public function run() {
        $router = require __DIR__ . '/../../routes.php';
        $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
    }
    
    public function getDb() {
        if ($this->tenant) {
            return TenancyManager::getTenantConnection();
        }
        return $this->db;
    }
    
    public function getAuth() {
        return $this->auth;
    }
}