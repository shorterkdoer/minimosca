<?php

use Middlewares\AuthMiddleware;

$router->group(['middleware' => AuthMiddleware::class], function($router) {
    $router->get('/pacientes', 'PacientesController@index')->name('pacientes.index');
    $router->get('/pacientes/crear', 'PacientesController@create')->name('pacientes.create');
    $router->post('/pacientes', 'PacientesController@store')->name('pacientes.store');
    $router->get('/pacientes/{id}/editar', 'PacientesController@edit')->name('pacientes.edit');
    $router->post('/pacientes/{id}', 'PacientesController@update')->name('pacientes.update');
    $router->post('/pacientes/{id}/borrar', 'PacientesController@destroy')->name('pacientes.destroy');
});
