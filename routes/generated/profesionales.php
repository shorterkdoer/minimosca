<?php

use Middlewares\AuthMiddleware;

$router->group(['middleware' => AuthMiddleware::class], function($router) {
    $router->get('/profesionales', 'ProfesionalesController@index')->name('profesionales.index');
    $router->get('/profesionales/crear', 'ProfesionalesController@create')->name('profesionales.create');
    $router->post('/profesionales', 'ProfesionalesController@store')->name('profesionales.store');
    $router->get('/profesionales/{id}/editar', 'ProfesionalesController@edit')->name('profesionales.edit');
    $router->post('/profesionales/{id}', 'ProfesionalesController@update')->name('profesionales.update');
    $router->post('/profesionales/{id}/borrar', 'ProfesionalesController@destroy')->name('profesionales.destroy');
});
