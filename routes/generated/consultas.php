<?php

use Middlewares\AuthMiddleware;

$router->group(['middleware' => AuthMiddleware::class], function($router) {
    $router->get('/consultas', 'ConsultasController@index')->name('consultas.index');
    $router->get('/consultas/crear', 'ConsultasController@create')->name('consultas.create');
    $router->post('/consultas', 'ConsultasController@store')->name('consultas.store');
    $router->get('/consultas/{id}/editar', 'ConsultasController@edit')->name('consultas.edit');
    $router->post('/consultas/{id}', 'ConsultasController@update')->name('consultas.update');
    $router->post('/consultas/{id}/borrar', 'ConsultasController@destroy')->name('consultas.destroy');
});
