<?php
use Http\Router;
use Middlewares\AuthMiddleware;
use Middlewares\PermissionMiddleware;

$router = new Router();

// Rutas públicas
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');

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

return $router;