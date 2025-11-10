<?php
namespace Core;

use League\Plates\Engine;

class View {
    private static $engine;
    
    public static function initialize($viewsPath, $sharedData = []) {
        self::$engine = new Engine($viewsPath);
        
        self::$engine->registerFunction('auth', function() {
            return app('auth');
        });
        
        self::$engine->registerFunction('asset', function($path) {
            return '/assets/' . ltrim($path, '/');
        });
        
        self::$engine->registerFunction('route', function($name, $params = []) {
            // Implementación básica - ajustar según router
            return '/' . $name;
        });
        
        foreach ($sharedData as $key => $value) {
            self::$engine->addData([$key => $value]);
        }
        
        self::registerExtensions();
    }
    
    private static function registerExtensions() {
        self::$engine->registerFunction('form', function() {
            return new FormHelper();
        });
    }
    
    public static function render($template, $data = []) {
        if (!self::$engine) {
            self::initialize(__DIR__ . '/../../views');
        }
        return self::$engine->render($template, $data);
    }
}

function view($template, $data = []) {
    return View::render($template, $data);
}