<?php
use Http\Router;
use Middlewares\AuthMiddleware;
use Middlewares\PermissionMiddleware;

$router = new Router();

// Rutas de autenticación
$router->get('/login', 'AuthController@showLogin')->name('login');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout')->name('logout');


// Admin routes
$router->group(['prefix' => '/admin', 'middleware' => AuthMiddleware::class], function($router) {
    $router->get('/dashboard', 'AdminController@dashboard');
    $router->get('/tenants', 'AdminController@tenants');
    $router->get('/tenants/{id}', 'AdminController@tenantDetail');
    $router->get('/users', 'AdminController@users');
    $router->get('/activities', 'AdminController@activities');
    $router->get('/logs', 'AdminController@systemLogs');
});

// Rutas protegidas
$router->group(['middleware' => AuthMiddleware::class], function($router) {
    $router->get('/dashboard', 'DashboardController@index');
    $router->get('/profile', 'ProfileController@index');
    
    // Ejemplo de CRUD automático
    $router->resource('/products', 'ProductController');
    $router->get('/products/export', 'ProductController@export');
});



// Sistema de configuración
$router->group(['prefix' => '/admin/system', 'middleware' => [AuthMiddleware::class]], function($router) {
    $router->get('/config', 'SystemConfigController@index')->name('admin.system.config');
    $router->post('/config', 'SystemConfigController@update');
});

$router->group(['prefix' => '/tenant/config', 'middleware' => [AuthMiddleware::class, PermissionMiddleware::class]], function($router) {
    $router->get('/', 'TenantConfigController@index')->name('tenant.config');
    $router->post('/', 'TenantConfigController@update');
});

$router->group(['prefix' => '/preferences', 'middleware' => [AuthMiddleware::class]], function($router) {
    $router->get('/', 'UserPreferencesController@index')->name('user.preferences');
    $router->post('/', 'UserPreferencesController@update');
});

// Tenant (Admin del tenant)
$router->group(['prefix' => '/tenant/config', 'middleware' => [AuthMiddleware::class, PermissionMiddleware::class]], function($router) {
    $router->get('/', 'TenantConfigController@index');
    $router->post('/', 'TenantConfigController@update');
});

// Usuario
$router->group(['prefix' => '/preferences', 'middleware' => [AuthMiddleware::class]], function($router) {
    $router->get('/', 'UserPreferencesController@index');
    $router->post('/', 'UserPreferencesController@update');
});

// Selección de tenant
$router->get('/select-tenant', 'AuthController@showSelectTenant')->name('tenant.select');
$router->post('/select-tenant', 'AuthController@selectTenant');

foreach (glob(__DIR__ . '/routes/generated/*.php') as $file) {
    require $file;
}

return $router;


