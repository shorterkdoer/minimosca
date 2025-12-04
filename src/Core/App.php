<?php
namespace Core;

use Database\Connection;
use Auth\Auth;
use Http\Router;
use Exception;

class App {
    private $db;
    private $auth;
    private $tenant;
    private $router;
    private $config;
    
    // Container de dependencias simple
    private $bindings = [];
    
    public function __construct() {
        $this->loadConfig();
        $this->initSession();
        $this->initErrorHandling();
        $this->initDatabase();
        $this->initAuth();
        $this->initTenancy();
        $this->initView();
        $this->registerBindings();
    }
    
    private function loadConfig() {
        // Cargar configuración de la aplicación
        $this->config = [
            'app' => require __DIR__ . '/../../config/app.php',
            'database' => require __DIR__ . '/../../config/database.php'
        ];
    }
    
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'name' => 'light_framework_session',
                'cookie_lifetime' => 86400, // 24 horas
                'cookie_secure' => isset($_SERVER['HTTPS']),
                'cookie_httponly' => true,
                'cookie_samesite' => 'Strict',
                'use_strict_mode' => true,
                'use_cookies' => true,
                'use_only_cookies' => true
            ]);
        }
    }
    
    private function initErrorHandling() {
        // Configurar manejo de errores según el entorno
        if ($this->isDevelopment()) {
            error_reporting(E_ALL);
            ini_set('display_errors', '1');
            ini_set('display_startup_errors', '1');
        } else {
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
            ini_set('display_errors', '0');
            ini_set('display_startup_errors', '0');
            ini_set('log_errors', '1');
            ini_set('error_log', __DIR__ . '/../../storage/logs/php_errors.log');
        }
        
        // Manejar excepciones no capturadas
        set_exception_handler([$this, 'handleException']);
        
        // Manejar errores fatales
        register_shutdown_function([$this, 'handleShutdown']);
    }
    
    private function initDatabase() {
        $dbConfig = $this->config['database']['default'];
        $this->db = new Connection($dbConfig);
        
        // Registrar la conexión en el container
        $this->bind('db', $this->db);
    }
    
    private function initAuth() {
        $this->auth = new Auth($this->db);
        $this->bind('auth', $this->auth);
    }
    
    private function initTenancy() {
        try {
            $this->tenant = TenancyManager::detectTenant();
            $this->bind('tenant', $this->tenant);
            
            // Si no hay tenant y no es una ruta pública, redirigir
            if (!$this->tenant && !$this->isPublicRoute()) {
                $this->handleNoTenant();
            }
            
        } catch (Exception $e) {
            $this->handleTenancyError($e);
        }
    }
    
    private function initView() {
        $sharedData = [
            'currentUser' => function() {
                return $this->auth->user();
            },
            'currentTenant' => function() {
                return $this->tenant;
            },
            'appName' => function() {
                return $this->config['app']['name'] ?? 'Light Framework';
            },
            'appVersion' => function() {
                return $this->config['app']['version'] ?? '1.0.0';
            }
        ];
        
        View::initialize(__DIR__ . '/../../views', $sharedData);
    }
    
    private function registerBindings() {
        // Registrar bindings básicos
        $this->bind('config', $this->config);
        $this->bind('app', $this);
        
        // Binding para router (se crea cuando se necesita)
        $this->bind('router', function() {
            return require __DIR__ . '/../../routes.php';
        });
    }
    
    public function run() {
        try {
            // Cargar y ejecutar el router
            $this->router = $this->make('router');
            
            if (!$this->router instanceof Router) {
                throw new Exception('Router no válido');
            }
            
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            
            // Limpiar URI (remover query string)
            $uri = parse_url($uri, PHP_URL_PATH);
            
            $this->router->dispatch($method, $uri);
            
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }
    
    /**
     * Container de dependencias simple
     */
    public function bind($key, $value) {
        $this->bindings[$key] = $value;
    }
    
    public function make($key) {
        if (!isset($this->bindings[$key])) {
            throw new Exception("Binding no encontrado: {$key}");
        }
        
        $binding = $this->bindings[$key];
        
        // Si es un closure, ejecutarlo
        if ($binding instanceof \Closure) {
            return $binding($this);
        }
        
        return $binding;
    }
    
    public function getDb() {
        // Retorna conexión del tenant actual o conexión principal
        if ($this->tenant) {
            return TenancyManager::getTenantConnection();
        }
        
        return $this->db;
    }
    
    public function getAuth() {
        return $this->auth;
    }
    
    public function getTenant() {
        return $this->tenant;
    }
    
    public function getConfig($key = null, $default = null) {
        if ($key === null) {
            return $this->config;
        }
        
        $keys = explode('.', $key);
        $value = $this->config;
        
        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }
        
        return $value;
    }
    
    /**
     * Verifica si es una ruta pública (no requiere autenticación)
     */
    private function isPublicRoute() {
        $publicRoutes = [
            '/login',
            '/logout', 
            '/auth',
            '/select-tenant',
            '/setup',
            '/health-check'
        ];
        
        $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        
        // Verificar si coincide exactamente o comienza con alguna ruta pública
        foreach ($publicRoutes as $route) {
            if ($currentPath === $route || strpos($currentPath, $route . '/') === 0) {
                return true;
            }
        }
        
        // Rutas de assets
        if (preg_match('#\.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2)$#', $currentPath)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Maneja la situación cuando no se detecta un tenant
     */
    private function handleNoTenant() {
        // Si el usuario está autenticado, redirigir a selección de tenant
        if ($this->auth->check()) {
            if ($this->isAjaxRequest()) {
                $this->sendJsonResponse(['error' => 'Tenant no seleccionado', 'redirect' => '/select-tenant'], 400);
            } else {
                header('Location: /select-tenant');
                exit;
            }
        }
        
        // Para usuarios no autenticados, permitir acceso a rutas públicas
        if (!$this->isPublicRoute()) {
            if ($this->isAjaxRequest()) {
                $this->sendJsonResponse(['error' => 'Acceso no autorizado'], 401);
            } else {
                header('Location: /login');
                exit;
            }
        }
    }
    
    /**
     * Maneja errores de tenancy
     */
    private function handleTenancyError(Exception $e) {
        error_log("Tenancy Error: " . $e->getMessage());
        
        if ($this->isAjaxRequest()) {
            $this->sendJsonResponse(['error' => 'Error de configuración del tenant'], 500);
        } else {
            // Mostrar página de error amigable
            $this->showErrorPage('Error de configuración', 500);
        }
    }
    
    /**
     * Maneja excepciones no capturadas
     */
    public function handleException(\Throwable $e) {
        error_log("Unhandled Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
        
        if ($this->isAjaxRequest()) {
            $this->sendJsonResponse([
                'error' => $this->isDevelopment() ? $e->getMessage() : 'Error interno del servidor'
            ], 500);
        } else {
            $this->showErrorPage(
                $this->isDevelopment() ? $e->getMessage() : 'Ha ocurrido un error inesperado',
                500
            );
        }
    }
    
    /**
     * Maneja el shutdown por errores fatales
     */
    public function handleShutdown() {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            error_log("Fatal Error: " . $error['message'] . " in " . $error['file'] . ":" . $error['line']);
            
            if ($this->isAjaxRequest()) {
                $this->sendJsonResponse([
                    'error' => $this->isDevelopment() ? $error['message'] : 'Error fatal del servidor'
                ], 500);
            } else {
                $this->showErrorPage(
                    $this->isDevelopment() ? $error['message'] : 'Error interno del servidor',
                    500
                );
            }
        }
    }
    
    /**
     * Muestra página de error
     */
    private function showErrorPage($message, $statusCode = 500) {
        http_response_code($statusCode);
        
        if ($this->isDevelopment()) {
            echo "<!DOCTYPE html>
            <html>
            <head>
                <title>Error {$statusCode} - {$this->config['app']['name']}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 40px; background: #f8f9fa; }
                    .error-container { background: white; padding: 20px; border-radius: 5px; border-left: 4px solid #dc3545; }
                    .error-title { color: #dc3545; margin-top: 0; }
                    .error-message { background: #f8f9fa; padding: 10px; border-radius: 3px; }
                </style>
            </head>
            <body>
                <div class='error-container'>
                    <h1 class='error-title'>Error {$statusCode}</h1>
                    <div class='error-message'>{$message}</div>
                    <p><a href='/'>Volver al inicio</a></p>
                </div>
            </body>
            </html>";
        } else {
            // En producción, mostrar página de error más genérica
            if (file_exists(__DIR__ . '/../../views/errors/' . $statusCode . '.php')) {
                View::render('errors/' . $statusCode, ['message' => $message]);
            } else {
                echo "<!DOCTYPE html>
                <html>
                <head>
                    <title>Error {$statusCode}</title>
                </head>
                <body>
                    <h1>Error {$statusCode}</h1>
                    <p>Lo sentimos, ha ocurrido un error.</p>
                    <p><a href='/'>Volver al inicio</a></p>
                </body>
                </html>";
            }
        }
        
        exit;
    }
    
    /**
     * Envía respuesta JSON
     */
    private function sendJsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    /**
     * Verifica si es un entorno de desarrollo
     */
    private function isDevelopment() {
        return ($_SERVER['APP_ENV'] ?? 'production') === 'development';
    }
    
    /**
     * Verifica si es una petición AJAX
     */
    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Método helper para usar globalmente
     */
    public static function getInstance() {
        static $instance = null;
        
        if ($instance === null) {
            $instance = new self();
        }
        
        return $instance;
    }
}

/**
 * Funciones helper globales
 */

function app($key = null) {
    $app = App::getInstance();
    
    if ($key === null) {
        return $app;
    }
    
    return $app->make($key);
}

function config($key = null, $default = null) {
    return app()->getConfig($key, $default);
}

function db() {
    return app('db');
}

function auth() {
    return app('auth');
}

function tenant() {
    return app('tenant');
}