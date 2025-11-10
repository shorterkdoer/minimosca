<?php
namespace Middlewares;

use Http\Request;
use Http\Response;
use Auth\Auth;

class AuthMiddleware implements MiddlewareInterface {
    public function handle(Request $request, Response $response, callable $next) {
        $auth = app('auth');
        
        if ($auth->guest()) {
            if ($request->isJson()) {
                return $response->setStatusCode(401)->json(['error' => 'No autenticado']);
            }
            return $response->redirect('/login');
        }
        
        return $next($request, $response);
    }
}