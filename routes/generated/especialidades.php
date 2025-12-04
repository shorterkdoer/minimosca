<?php

use Middlewares\AuthMiddleware;

$router->group(['middleware' => AuthMiddleware::class], function($router) {
    $router->get('/especialidades', 'EspecialidadesController@index')->name('especialidades.index');
    $router->get('/especialidades/crear', 'EspecialidadesController@create')->name('especialidades.create');
    $router->post('/especialidades', 'EspecialidadesController@store')->name('especialidades.store');
    $router->get('/especialidades/{id}/editar', 'EspecialidadesController@edit')->name('especialidades.edit');
    $router->post('/especialidades/{id}', 'EspecialidadesController@update')->name('especialidades.update');
    $router->post('/especialidades/{id}/borrar', 'EspecialidadesController@destroy')->name('especialidades.destroy');
});
