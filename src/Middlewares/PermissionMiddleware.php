<?php
namespace Middlewares;

use Http\Request;
use Http\Response;
use Auth\Auth;

class PermissionMiddleware implements \Middlewares\MiddlewareInterface {
    private $activityCode;
    private $abortResponse;
    
    public function __construct($activityCode, $abortResponse = null) {
        $this->activityCode = $activityCode;
        $this->abortResponse = $abortResponse;
    }
    
    public function handle(Request $request, Response $response, callable $next) {
        $auth = app('auth');
        
        if ($auth->cannot($this->activityCode)) {
            if ($request->isJson()) {
                return $response->setStatusCode(403)->json([
                    'error' => 'No autorizado para esta acción'
                ]);
            }
            
            if ($this->abortResponse) {
                return $this->abortResponse;
            }
            
            return $response->setStatusCode(403)->setContent('Acceso denegado');
        }
        
        return $next($request, $response);
    }
}